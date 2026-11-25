@props(['title', 'description' => null])

<div {{ $attributes->class('record-directory') }}>
    <header class="record-directory-heading">
        <div>
            <h1>{{ $title }}</h1>
            @if ($description)
                <p>{{ $description }}</p>
            @endif
        </div>
        {{ $actions ?? '' }}
    </header>
    {{ $slot }}
</div>
