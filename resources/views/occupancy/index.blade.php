@extends($layout)

@section('title', 'Gym Occupancy')

@section('content')
<div class="gym-occupancy gym-occupancy-page" data-gym-occupancy
    data-live-refresh-interval="3000"
    data-live-url="{{ route($routePrefix.'.gym-occupancy.live') }}">
    <header class="gym-occupancy-page-heading">
        <h1>Gym Occupancy</h1>
        <p>Live occupancy. All times are Philippine time.</p>
    </header>

    @include('occupancy.summary', ['dashboard' => false])

    <noscript><p>Enable JavaScript to view live occupancy.</p></noscript>
</div>
@endsection
