@extends($layout)

@section('title', 'Gym Occupancy')

@section('content')
<div class="gym-occupancy gym-occupancy-page" data-gym-occupancy
    data-live-refresh-interval="3000"
    data-live-url="{{ route($routePrefix.'.gym-occupancy.live') }}">
    <header class="gym-occupancy-page-heading">
        <h1>Gym Occupancy</h1>
        <p>Live occupancy and weekly crowd patterns. All times are Philippine time.</p>
    </header>

    @include('occupancy.summary', ['dashboard' => false])

    @include('occupancy.heatmap')
    <noscript><p>Enable JavaScript to view live occupancy and the weekly heatmap.</p></noscript>
</div>
@endsection
