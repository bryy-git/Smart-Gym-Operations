@extends('layouts.staff')

@section('title', 'Staff Dashboard')

@section('content')
    @include('dashboards.partials.operations-overview', ['routePrefix' => 'staff'])
@endsection
