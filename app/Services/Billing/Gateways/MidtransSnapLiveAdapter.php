<?php

namespace App\Services\Billing\Gateways;

use App\Models\Billing\PaymentOrder;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\Http;

/**
 * Production-only hosted Snap checkout. All monetary authority lives on the
 * server. A callback signature authenticates notification fields but does NOT
 * attest the unbound transaction_status: GET Status is always authoritative.
 * See https://docs.midtrans.com/docs/snap-snap-integration-guide and
 * https://docs.midtrans.com/reference/handle-notifications.
 */
final class MidtransSnapLiveAdapter implements PaymentGatewayInterface
{
    public function providerCode(): string { return 'midtrans_snap'; }

    private function setting(string $key): string
    {
        return trim((string) config('pharmasis_billing.payment.midtrans.'.$key));
    }

    public function isLiveConfigured(): bool
    {
        return app()->environment('production')
            && config('app.env') === 'production'
            && config('app.debug') === false
            && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https'
            && config('pharmasis_billing.payment.mode') === 'production'
            && config('pharmasis_billing.payment.live_enabled') === true
            && config('pharmasis_billing.payment.midtrans.enabled') === true
            && config('pharmasis_billing.payment.midtrans.is_production') === true
            && str_starts_with($this->setting('server_key'), 'Mid-server-')
            && str_starts_with($this->setting('client_key'), 'Mid-client-')
            && strlen($this->setting('signature_secret_key')) >= 16
            && !str_starts_with($this->setting('signature_secret_key'), 'SB-');
    }

    public function deploymentReady(): bool
    {
        return $this->isLiveConfigured()
            && config('pharmasis_billing.payment.merchant_approved') === true
            && config('pharmasis_billing.payment.webhook_configured') === true
            && config('pharmasis_billing.purchases_enabled') === true
            && config('pharmasis_billing.enforcement_enabled') === true
            && config('pharmasis_billing.guest_trial_enabled') === true
            && (int)collect(config('pharmasis_billing.plans'))->firstWhere('code','free')['monthly_credit_allowance'] === 5;
    }

    public function canStartCheckout(): bool
    {
        return $this->deploymentReady() && app(\App\Services\Billing\SalesControlService::class)->isEnabled();
    }

    // Read-only authenticated status lookup. No checkout/order or actual payment is created.
    public function verifyProviderAccess(): bool
    {
        if (!$this->deploymentReady()) return false;
        try {
            $probe='pharmasis-readiness-'.bin2hex(random_bytes(20));
            $response=$this->client()->get('https://api.midtrans.com/v2/'.$probe.'/status');
            return ($response->status()===404 || $response->successful())
                && (string)$response->json('status_code')==='404';
        } catch(\Throwable) { return false; }
    }

    public function clientKey(): string
    {
        return $this->canStartCheckout() ? $this->setting('client_key') : '';
    }

    public static function trustedCheckoutUrl(string $url): bool
    {
        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_HOST) === 'app.midtrans.com'
            && parse_url($url, PHP_URL_PORT) === null
            && parse_url($url, PHP_URL_USER) === null
            && parse_url($url, PHP_URL_PASS) === null
            && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/snap/');
    }

    private function assertLiveOrder(PaymentOrder $order): void
    {
        if (!$this->isLiveConfigured() || $order->is_sandbox || $order->is_synthetic
            || $order->provider !== $this->providerCode()
            || !preg_match('/^pharmasis-live-[a-z0-9]{24,40}$/D', (string) $order->merchant_order_id)
            || $order->currency !== 'IDR' || $order->amount_minor < 1) {
            throw new DomainException('Live payment is unavailable.');
        }
    }

    private function client()
    {
        return Http::withBasicAuth($this->setting('server_key'), '')->acceptJson()->asJson()
            ->connectTimeout(3)->timeout(8)->withOptions(['allow_redirects'=>false]);
    }

    public function createCheckout(PaymentOrder $order, array $context=[]): array
    {
        $this->assertLiveOrder($order);
        $package = config('pharmasis_billing.live_packages.'.$order->plan?->code);
        if (!$this->canStartCheckout() || !$package || $order->plan?->price_minor !== $order->amount_minor
            || (int) $package['amount_minor'] !== $order->amount_minor
            || (int) $package['credits'] !== $order->plan?->monthly_credit_allowance || $order->status !== PaymentOrder::STATUS_DRAFT) {
            throw new DomainException('Live checkout is unavailable.');
        }
        // Midtrans shows only configured/approved payment methods. No medicinal,
        // patient, identity or card data is transmitted from Pharmasis.
        $payload = [
            'transaction_details'=>['order_id'=>$order->merchant_order_id,'gross_amount'=>$order->amount_minor],
            'item_details'=>[['id'=>$order->plan->code,'price'=>$order->amount_minor,'quantity'=>1,
                'name'=>$order->plan->code === 'plus_max' ? 'Pharmasis Plus Max' : 'Pharmasis Plus']],
            'credit_card'=>['secure'=>true],
            'callbacks'=>['finish'=>rtrim((string) config('app.url'),'/').'/account/billing/live?'.http_build_query(['plan'=>$order->plan->code])],
            'expiry'=>['start_time'=>$order->created_at->copy()->utc()->format('Y-m-d H:i:s O'),
                'unit'=>'minutes','duration'=>max(1,(int)config('pharmasis_billing.payment.order_ttl_minutes',60))],
        ];
        $response = $this->client()->post('https://app.midtrans.com/snap/v1/transactions', $payload);
        $token=$response->json('token'); $url=$response->json('redirect_url');
        if (!$response->successful() || !is_string($token) || $token === '' || strlen($token)>256
            || !is_string($url) || !self::trustedCheckoutUrl($url)) {
            throw new DomainException('Provider did not confirm checkout creation.');
        }
        return ['mode'=>'production','provider'=>$this->providerCode(),'merchant_order_id'=>$order->merchant_order_id,
            'redirect_url'=>$url,'snap_token'=>$token,'expires_at'=>$order->expires_at?->toIso8601String()];
    }

    public function verifyWebhook(array $headers,string $rawBody,array $payload): array
    {
        $invalid = ['valid'=>false,'event_id'=>null,'merchant_order_id'=>null,'provider_transaction_id'=>null,
            'status'=>null,'amount_minor'=>null,'currency'=>null,'error_code'=>'invalid_notification'];
        if (!$this->isLiveConfigured() || strlen($rawBody)>16384) return $invalid;
        // Use the original JSON, not form/body data transformed by middleware.
        $data=json_decode($rawBody,true);
        if (!is_array($data)) return $invalid;
        $id=$data['order_id']??null; $code=$data['status_code']??null;
        $gross=$data['gross_amount']??null; $signature=$data['signature_key']??null;
        if (!is_string($id) || !preg_match('/^pharmasis-live-[a-z0-9]{24,40}$/D',$id)
            || !is_string($code) || !preg_match('/^\d{3}$/D',$code)
            || !is_string($gross) || !preg_match('/^[1-9]\d{0,10}(?:\.00?)?$/D',$gross)
            || !is_string($signature) || !preg_match('/^[a-f0-9]{128}$/Di',$signature)
            || !hash_equals(hash('sha512',$id.$code.$gross.$this->setting('signature_secret_key')),strtolower($signature))) {
            return $invalid;
        }
        return array_replace($invalid,['valid'=>true,'event_id'=>hash('sha256',$rawBody),'merchant_order_id'=>$id,
            'amount_minor'=>(int)$gross,'currency'=>'IDR','error_code'=>null]);
    }

    public function queryStatus(PaymentOrder $order): array
    {
        $this->assertLiveOrder($order);
        $response=$this->client()->get('https://api.midtrans.com/v2/'.rawurlencode($order->merchant_order_id).'/status');
        $data=$response->json();
        if (!is_array($data)) throw new DomainException('Provider status not verified.');
        $base=['mode'=>'production','provider'=>$this->providerCode(),'merchant_order_id'=>$order->merchant_order_id,
            'amount_minor'=>$order->amount_minor,'currency'=>'IDR','provider_transaction_id'=>null];
        // A Snap token may exist without any Core transaction yet. This is NOT
        // proof of failure/expiry and must not allow a second payable checkout.
        if (($response->status()===404 || $response->successful()) && (string)($data['status_code']??'')==='404') {
            return $base+['status'=>PaymentOrder::STATUS_PENDING];
        }
        $transactionId=$data['transaction_id']??null;
        if (!$response->successful() || ($data['order_id']??null)!==$order->merchant_order_id
            || !is_string($data['gross_amount']??null)
            || !preg_match('/^'.preg_quote((string)$order->amount_minor,'/').'(?:\.00?)?$/D',$data['gross_amount'])
            || ($data['currency']??null)!=='IDR' || !is_string($transactionId)
            || !preg_match('/^[A-Za-z0-9_-]{1,128}$/D',$transactionId)) {
            throw new DomainException('Provider status order, amount or currency does not match.');
        }
        $status=match((string)($data['transaction_status']??'')) {
            'settlement'=>PaymentOrder::STATUS_PAID,
            'capture'=>($data['fraud_status']??'')==='accept'?PaymentOrder::STATUS_PAID:PaymentOrder::STATUS_PENDING,
            'pending','authorize'=>PaymentOrder::STATUS_PENDING,
            'deny','failure'=>PaymentOrder::STATUS_FAILED,
            'cancel'=>PaymentOrder::STATUS_CANCELED,
            'expire'=>PaymentOrder::STATUS_EXPIRED,
            'refund','partial_refund'=>PaymentOrder::STATUS_REFUNDED,
            'chargeback','partial_chargeback'=>PaymentOrder::STATUS_CHARGEBACK,
            default=>throw new DomainException('Unknown provider transaction status.'),
        };
        if ($status===PaymentOrder::STATUS_PAID
            && ((string)($data['status_code']??'') !== '200' || in_array($data['fraud_status']??null,['challenge','deny'],true))) {
            throw new DomainException('Provider settlement not verified.');
        }
        return array_replace($base,['status'=>$status,'provider_transaction_id'=>$transactionId]);
    }

    public function requestRefund(PaymentOrder $order,int $amountMinor,string $reason): array
    { return ['mode'=>'production','accepted'=>false,'status'=>'disabled_manual_dual_control','provider_refund_id'=>null]; }

    public function reconcile(CarbonInterface $from,CarbonInterface $to): array
    {
        // No fabricated reconciliation success: use the bounded operational
        // reconciliation command; settlement/payout reconciliation remains manual.
        return ['mode'=>'production','provider'=>$this->providerCode(),'from'=>$from->toIso8601String(),
            'to'=>$to->toIso8601String(),'matched'=>0,'discrepancies'=>[['reason'=>'use_order_reconciliation_command']]];
    }
}
