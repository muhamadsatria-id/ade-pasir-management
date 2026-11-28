@props([
    'type' => 'info',
    'dismissible' => true,
    'timeout' => 5000,
])
@php
    $tones = [
        'success' => ['class' => 'bg-primary/10 border-primary text-primary', 'icon' => 'check_circle'],
        'error' => ['class' => 'bg-error/10 border-error text-error', 'icon' => 'warning'],
        'warning' => ['class' => 'bg-warning-container border-warning text-on-warning-container', 'icon' => 'warning'],
        'info' => ['class' => 'bg-secondary-container border-secondary text-on-secondary-container', 'icon' => 'info'],
    ];
    $tone = $tones[$type] ?? $tones['info'];
@endphp
<div data-alert data-alert-timeout="{{ $timeout }}" data-alert-dismissible="{{ $dismissible ? 'true' : 'false' }}" role="alert" {{ $attributes->merge(['class' => 'flex items-start gap-2 px-4 py-3 rounded-md border transition-all duration-300 ' . $tone['class']]) }}>
    <span class="material-symbols-outlined shrink-0" aria-hidden="true">{{ $tone['icon'] }}</span>
    <div class="flex-1 font-body-md text-body-md">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" data-alert-close aria-label="Tutup notifikasi" class="ml-auto -mr-1 -mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm text-current opacity-60 transition-opacity hover:opacity-100 focus:outline-none">
            <span aria-hidden="true">×</span>
        </button>
    @endif
</div>
