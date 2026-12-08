@extends($layout)

@section('title', 'Online applications')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Online applications</h1>
            <p>Review applications for a SmartGym member account.</p>
        </div>
        <a class="button secondary" href="{{ route($routePrefix.'members.index') }}">Back to members</a>
    </div>
    <section class="card">
        @if ($applications->isEmpty())
            <p>No online applications found.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">Applicant</th>
                        <th scope="col">Email</th>
                        <th scope="col">Submitted</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($applications as $application)
                        <tr>
                            <td>{{ $application->first_name }} {{ $application->last_name }}</td>
                            <td>{{ $application->email }}</td>
                            <td>{{ $application->submitted_at->format('M j, Y') }}</td>
                            <td>{{ $application->display_status }}</td>
                            <td><a href="{{ route($routePrefix.'applications.review', $application) }}">View application</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $applications->links() }}
        @endif
    </section>
@endsection
