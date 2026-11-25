@extends('layouts.admin')

@section('title', 'Operating Schedule')

@section('content')
@php
    $weekdaySample = $schedules->get(1, collect())->first() ?? $schedules->flatten()->first();
    $scheduleRows = [
        ['label' => 'Monday to Friday', 'schedule' => $weekdaySample, 'action' => route('admin.operating-schedules.weekdays.update')],
        ['label' => 'Saturday', 'schedule' => $schedules->get(6, collect())->first()],
        ['label' => 'Sunday', 'schedule' => $schedules->get(7, collect())->first()],
    ];
@endphp
<x-record-page title="Operating Schedule" description="Set the regular opening and closing hours for the gym.">
    <x-slot:actions>
        <a class="record-directory-button record-directory-primary" href="{{ route('admin.gym-closures.index') }}">Manage closures</a>
    </x-slot:actions>

    <section class="record-directory-panel" aria-labelledby="weekly-hours">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading"><h2 id="weekly-hours">Weekly gym hours</h2></div>
        </div>
        @foreach ($scheduleRows as $row)
            @php
                $schedule = $row['schedule'];
                $rowId = 'hours-'.$loop->index;
            @endphp
            @if ($schedule)
                <form class="record-directory-entry js-loading-form" method="POST" action="{{ $row['action'] ?? route('admin.operating-schedules.update', $schedule) }}" aria-labelledby="{{ $rowId }}">
                    @csrf
                    @method('PUT')
                    <div class="record-directory-list-heading">
                        <h3 id="{{ $rowId }}">{{ $row['label'] }}</h3>
                        <span class="record-directory-status">{{ $schedule->is_open ? 'Open' : 'Closed' }}</span>
                    </div>
                    <div class="record-directory-filters">
                        <div>
                            <label for="{{ $rowId }}-open">Opens at</label>
                            <input id="{{ $rowId }}-open" name="opening_time" type="time" value="{{ substr($schedule->opening_time, 0, 5) }}" required>
                        </div>
                        <div>
                            <label for="{{ $rowId }}-close">Closes at</label>
                            <input id="{{ $rowId }}-close" name="closing_time" type="time" value="{{ substr($schedule->closing_time, 0, 5) }}" required>
                        </div>
                        <label class="record-directory-check"><input type="checkbox" name="closed" value="1" @checked(! $schedule->is_open)> Closed</label>
                        <input type="hidden" name="is_open" value="1">
                        <button class="record-directory-button" type="submit" data-loading-label="Saving...">Save hours</button>
                    </div>
                </form>
            @endif
        @endforeach
    </section>
</x-record-page>
@endsection
