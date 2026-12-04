@props(['id', 'title'])

<button type="button" class="admin-chart-data-trigger" data-chart-data-trigger aria-controls="{{ $id }}" aria-haspopup="dialog">
    {{ $title }}
</button>
<dialog id="{{ $id }}" class="admin-chart-data-dialog" aria-labelledby="{{ $id }}-title">
    <div class="admin-chart-data-content">
        <header class="admin-chart-data-heading">
            <h4 id="{{ $id }}-title">{{ $title }}</h4>
            <button type="button" class="admin-chart-data-close" data-chart-data-close autofocus>Close</button>
        </header>
        <div class="admin-chart-data-scroll" role="region" aria-labelledby="{{ $id }}-title" tabindex="0">
            <dl class="admin-overview-chart-values">
                {{ $slot }}
            </dl>
        </div>
    </div>
</dialog>
