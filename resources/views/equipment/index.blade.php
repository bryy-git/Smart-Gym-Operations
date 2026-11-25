@extends($routePrefix === 'staff.' ? 'layouts.staff' : 'layouts.admin')

@section('title', 'Equipment')

@section('content')
@php
    $filtered = $search !== '' || $status !== '' || $alertsOnly;
@endphp
<x-record-page title="Equipment" description="Track availability, usage, and maintenance issues.">
    <x-slot:actions>
        <a class="record-directory-button record-directory-primary" href="{{ route($routePrefix.'equipment.create') }}">Add equipment</a>
    </x-slot:actions>
    @if ($alertCount > 0)
        <p class="record-directory-callout"><a href="{{ route($routePrefix.'equipment.index', ['alerts' => 1]) }}">{{ number_format($alertCount) }} {{ Str::plural('item', $alertCount) }} {{ $alertCount === 1 ? 'requires' : 'require' }} attention</a></p>
    @endif
    <x-record-table id="equipment-records" heading="Equipment inventory" noun="item" :records="$equipment" :filtered="$filtered"
        class="admin-wide-table" :columns="['Equipment', 'Status', 'Usage since maintenance', 'Threshold', 'Attention', 'Actions']"
        :empty="$filtered ? 'No equipment matches these filters.' : 'No equipment has been added yet.'">
        <x-slot:filters>
            <form class="record-directory-filters js-loading-form" method="GET" action="{{ route($routePrefix.'equipment.index') }}" aria-label="Filter equipment">
                <div class="record-directory-search">
                    <label for="search">Search equipment</label>
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Equipment name">
                </div>
                <div>
                    <label for="status">Equipment status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        @foreach (['Available', 'Under Maintenance', 'Unavailable'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="record-directory-check"><input type="checkbox" name="alerts" value="1" @checked($alertsOnly)> Alerts only</label>
                <div class="record-directory-filter-actions">
                    <button class="record-directory-button" type="submit">Apply filters</button>
                    @if ($filtered)
                        <a href="{{ route($routePrefix.'equipment.index') }}">Clear filters</a>
                    @endif
                </div>
            </form>
        </x-slot:filters>
        @foreach ($equipment as $item)
            @php
                $thresholdReached = $item->usage_threshold !== null && (int) $item->usage_since_maintenance >= $item->usage_threshold;
                $needsAttention = $item->equipment_status !== 'Available' || $item->maintenanceRecords->isNotEmpty() || $thresholdReached;
            @endphp
            <tr role="row">
                <th scope="row" role="rowheader" class="record-directory-identity"><a href="{{ route($routePrefix.'equipment.show', $item) }}">{{ $item->equipment_name }}</a></th>
                <x-record-cell label="Status"><span @class(['record-directory-status', 'record-directory-status-active' => $item->equipment_status === 'Available'])>{{ $item->equipment_status }}</span></x-record-cell>
                <x-record-cell label="Usage since maintenance">{{ number_format((int) $item->usage_since_maintenance) }}</x-record-cell>
                <x-record-cell label="Threshold">{{ $item->usage_threshold === null ? 'N/A' : number_format($item->usage_threshold) }}</x-record-cell>
                <x-record-cell label="Attention">
                    @if ($needsAttention)
                        <span class="record-directory-status record-directory-status-attention">Attention required</span>
                    @else
                        No alert
                    @endif
                </x-record-cell>
                <x-record-cell class="record-directory-row-actions"><div><a href="{{ route($routePrefix.'equipment.show', $item) }}" aria-label="View {{ $item->equipment_name }}">View</a></div></x-record-cell>
            </tr>
        @endforeach
    </x-record-table>
</x-record-page>
@endsection
