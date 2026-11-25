@props(['label' => null])

<td {{ $attributes->merge(['role' => 'cell']) }}>
    @if ($label)
        <span class="record-directory-mobile-label" aria-hidden="true">{{ $label }}</span>
    @endif
    {{ $slot }}
</td>
