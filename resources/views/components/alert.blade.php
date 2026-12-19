@props(['type' => 'success'])

@php
    $styles = $type === 'error'
        ? 'border-red-200 bg-red-50 text-red-800'
        : 'border-green-200 bg-green-50 text-green-800';
@endphp

@if(session($type))
    <div class="mb-6 rounded-lg border px-4 py-3 text-sm font-medium {{ $styles }}" role="alert">
        {{ session($type) }}
    </div>
@endif
