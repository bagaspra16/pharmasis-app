<?php

namespace App\Services\Billing\Gateways;

use App\Models\Billing\PaymentOrder;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\Http;

/** Restricted local sandbox integration; cannot create live payments or grant entitlements. */
final class MidtransSnapSandboxAdapter implements PaymentGatewayInterface
{
    public const METHODS = ['qris' => ['other_qris'], 'bank' => ['bank_transfer'], 'card' => ['credit_card']];

    public function providerCode(): string { return 'midtrans_snap'; }

    public function isLiveConfigured(): bool { return false; }

    public function isSandboxConfigured(): bool
    {
        return app()->environment(['local','testing'])
            && config('pharmasis_billing.payment.mode') === 'sandbox'
            && config('pharmasis_billing.payment.midtrans.enabled') === true
            && config('pharmasis_billing.payment.midtrans.is_production') === false
            && str_starts_with($this->serverKey(), 'SB-')
            && trim((string)config('pharmasis_billing.payment.midtrans.client_key')) !== ''
            && trim((string)config('pharmasis_billing.payment.midtrans.signature_secret_key')) !== '';
    }

    /** Public browser credential, never expose production-format keys. */
    public function sandboxClientKey(): string
    {
        $key=trim((string)config('pharmasis_billing.payment.midtrans.client_key'));
        return $this->isSandboxConfigured() && str_starts_with($key,'SB-') ? $key : '';
    }

    private function serverKey(): string { return trim((string)config('pharmasis_billing.payment.midtrans.server_key')); }

    private function assertTestOrder(PaymentOrder $order): void
    {
        if (!$this->isSandboxConfigured() || !$order->is_sandbox || !$order->is_synthetic
            || $order->provider !== $this->providerCode()
            || !preg_match('/^pharmasis-sandbox-[a-z0-9]{16,40}$/D', $order->merchant_order_id)
            || $order->currency !== 'IDR' || !in_array($order->amount_minor,array_column(config('pharmasis_billing.sandbox_packages',[]),'amount_minor'),true)) {
            throw new DomainException('Sandbox checkout not available.');
        }
    }

    private function client()
    {
        return Http::withBasicAuth($this->serverKey(), '')->acceptJson()->asJson()
            ->connectTimeout(5)->timeout(12)->withOptions(['allow_redirects'=>false]);
    }

    public function createCheckout(PaymentOrder $order, array $context=[]): array
    {
        $this->assertTestOrder($order);
        $method=$context['method']??null;
        if (!is_string($method) || !isset(self::METHODS[$method])) throw new DomainException('Unsupported sandbox method.');
        $payload=[
            'transaction_details'=>['order_id'=>$order->merchant_order_id,'gross_amount'=>$order->amount_minor],
            'item_details'=>[['id'=>'sandbox-preview','price'=>$order->amount_minor,'quantity'=>1,'name'=>'Pharmasis Sandbox Test']],
            'enabled_payments'=>self::METHODS[$method],
        ];
        if($method==='card') $payload['credit_card']=['secure'=>true];
        $r=$this->client()->post('https://app.sandbox.midtrans.com/snap/v1/transactions',$payload);
        $token=$r->json('token');$url=$r->json('redirect_url');
        if (!$r->successful() || !is_string($token) || $token==='' || !is_string($url)
            || parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_HOST)!=='app.sandbox.midtrans.com'
            || parse_url($url,PHP_URL_PORT)!==null || parse_url($url,PHP_URL_USER)!==null
            || !str_starts_with((string)parse_url($url,PHP_URL_PATH),'/snap/')) {
            throw new DomainException('Sandbox provider rejected checkout.');
        }
        return ['mode'=>'sandbox','provider'=>$this->providerCode(),'merchant_order_id'=>$order->merchant_order_id,
            'redirect_url'=>$url,'snap_token'=>$token,'expires_at'=>$order->expires_at?->toIso8601String()];
    }

    public function verifyWebhook(array $headers,string $rawBody,array $payload): array
    {
        // Separate signing secret, not the API authorization key; no public webhook yet.
        if(!$this->isSandboxConfigured()) return ['valid'=>false,'event_id'=>null,'merchant_order_id'=>null,'provider_transaction_id'=>null,'status'=>null,'amount_minor'=>null,'currency'=>null,'error_code'=>'gateway_unconfigured'];
        return (new MidtransSnapStubAdapter((string)config('pharmasis_billing.payment.midtrans.signature_secret_key'),false))->verifyWebhook($headers,$rawBody,$payload);
    }

    public function queryStatus(PaymentOrder $order): array
    {
        $this->assertTestOrder($order);
        $r=$this->client()->get('https://api.sandbox.midtrans.com/v2/'.rawurlencode($order->merchant_order_id).'/status');
        $data=$r->json();
        $pending=['mode'=>'sandbox','provider'=>$this->providerCode(),'merchant_order_id'=>$order->merchant_order_id,
            'status'=>PaymentOrder::STATUS_PENDING,'amount_minor'=>$order->amount_minor,'currency'=>'IDR','provider_transaction_id'=>null];
        // Snap creates the payment transaction only after a method is initiated.
        if(($r->status()===404 || $r->successful()) && (string)($data['status_code']??'')==='404') return $pending;
        if(!$r->successful() || !is_array($data) || ($data['order_id']??null)!==$order->merchant_order_id
            || !preg_match('/^'.preg_quote((string)$order->amount_minor,'/').'(?:\.00?)?$/D',(string)($data['gross_amount']??''))
            || strtoupper((string)($data['currency']??'IDR'))!=='IDR') throw new DomainException('Sandbox status could not be verified.');
        $status=match((string)($data['transaction_status']??'')){
            'settlement'=>PaymentOrder::STATUS_PAID,
            'capture'=>($data['fraud_status']??'')==='accept'?PaymentOrder::STATUS_PAID:PaymentOrder::STATUS_PENDING,
            'pending','authorize'=>PaymentOrder::STATUS_PENDING,
            'deny','failure'=>PaymentOrder::STATUS_FAILED,
            'cancel'=>PaymentOrder::STATUS_CANCELED,
            'expire'=>PaymentOrder::STATUS_EXPIRED,
            'refund','partial_refund'=>PaymentOrder::STATUS_REFUNDED,
            'chargeback','partial_chargeback'=>PaymentOrder::STATUS_CHARGEBACK,
            default=>throw new DomainException('Unknown sandbox transaction status.'),
        };
        return array_replace($pending,['status'=>$status,'provider_transaction_id'=>is_string($data['transaction_id']??null)?substr($data['transaction_id'],0,128):null]);
    }

    public function requestRefund(PaymentOrder $order,int $amountMinor,string $reason): array
    { return ['mode'=>'sandbox','accepted'=>false,'status'=>'disabled_dual_control_required','provider_refund_id'=>null]; }

    public function reconcile(CarbonInterface $from,CarbonInterface $to): array
    { return ['mode'=>'sandbox','provider'=>$this->providerCode(),'from'=>$from->toIso8601String(),'to'=>$to->toIso8601String(),'matched'=>0,'discrepancies'=>[]]; }
}
