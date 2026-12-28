@php $maximum = max(1, collect($rows)->max('count')); @endphp
<div class="admin-chart" data-daily-chart="{{ $chartKey }}" role="img" aria-label="{{ __('auth_ui.'.$labelKey) }}: {{ collect($rows)->map(fn($day)=>$day['date'].': '.$day['count'])->implode(', ') }}">
    @foreach($rows as $day)
        <div class="admin-chart-col">
            <span class="admin-chart-value">{{ $day['count'] }}</span>
            <span class="admin-chart-bar" style="height:{{ max(2,($day['count']/$maximum)*85) }}px"></span>
        </div>
    @endforeach
</div>
<div class="admin-chart-labels" data-daily-labels="{{ $chartKey }}">@foreach($rows as $day)<span>{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D') }}</span>@endforeach</div>
