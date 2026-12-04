<div class="gym-occupancy" data-gym-occupancy
    data-live-url="{{ route($routePrefix.'.gym-occupancy.live') }}">
    @include('occupancy.summary', ['dashboard' => true])
</div>
