@php $daily = $days ?? []; $max = max(1, ...array_column($daily, 'count')); @endphp
<div class="billing-daily" data-billing-daily role="group" aria-label="{{ __('billing.admin_usage_7d') }}">
    @foreach($daily as $day)
        <div class="billing-day" data-billing-day="{{ $day['date'] }}">
            <strong>{{ number_format($day['count']) }}</strong>
            <div class="billing-day-track" aria-hidden="true"><span style="--height:{{ $day['count'] / $max * 100 }}%"></span></div>
            <small>{{ $day['label'] }}</small>
        </div>
    @endforeach
</div>
