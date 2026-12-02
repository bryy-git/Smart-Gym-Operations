@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
    @include('dashboards.partials.operations-overview', ['routePrefix' => 'admin'])
@endsection
