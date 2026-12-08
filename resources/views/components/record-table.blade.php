@props(['id', 'heading', 'records', 'columns', 'noun', 'filtered' => false, 'empty', 'paginationView' => null])

<section {{ $attributes->class('record-directory-panel') }} aria-labelledby="{{ $id }}">
    <div class="record-directory-toolbar">
        <div class="record-directory-list-heading">
            <h2 id="{{ $id }}">{{ $heading }}</h2>
            <span>{{ number_format($records->total()) }} {{ Str::plural($noun, $records->total()) }}{{ $filtered ? ' found' : '' }}</span>
        </div>
        {{ $filters ?? '' }}
    </div>
    {{ $summary ?? '' }}
    @if ($records->isEmpty())
        <div class="record-directory-empty">
            @if ($records->total() > 0)
                <p><strong>No records on this page.</strong></p>
                <a href="{{ $records->url(1) }}">Go to the first page</a>
            @else
                <p><strong>{{ $empty }}</strong></p>
            @endif
        </div>
    @else
        <table class="record-directory-table" role="table" aria-labelledby="{{ $id }}">
            <thead role="rowgroup">
                <tr role="row">
                    @foreach ($columns as $column)
                        <th scope="col" role="columnheader">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody role="rowgroup">
                {{ $slot }}
            </tbody>
        </table>
        @if ($records->hasPages())
            <div class="record-directory-pagination">{{ $records->links($paginationView) }}</div>
        @endif
    @endif
</section>
