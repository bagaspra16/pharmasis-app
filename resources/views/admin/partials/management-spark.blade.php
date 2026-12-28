@php $peak=max(1,max(array_column($series,'count'))); @endphp
<strong class="management-number">{{ number_format(array_sum(array_column($series,'count'))) }}</strong>
<div class="management-spark" aria-label="{{ __('auth_ui.dashboard_last_week') }}">@foreach($series as $point)<div class="management-spark-column" title="{{ $point['date'] }}: {{ $point['count'] }}"><div class="management-spark-area"><span class="management-spark-fill" style="height:{{ max(5,$point['count']/$peak*100) }}%;opacity:{{ $point['count'] ? 1 : .28 }}"></span></div><span>{{ \Carbon\Carbon::parse($point['date'])->format('d') }}</span><span class="sr-only">{{ $point['date'] }}: {{ $point['count'] }}</span></div>@endforeach</div>
<small class="management-label">{{ __('auth_ui.dashboard_last_week') }}</small>
