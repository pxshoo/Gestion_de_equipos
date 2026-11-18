@props(['name', 'class' => 'h-5 w-5'])
@php
    $icons = [
        'document' => 'file-text', 'upload' => 'upload', 'check' => 'check',
        'close' => 'x', 'briefcase' => 'briefcase-business', 'users' => 'users',
        'sparkles' => 'sparkles', 'chevron' => 'chevron-down', 'search' => 'search',
        'filter' => 'sliders-horizontal', 'download' => 'download', 'refresh' => 'refresh-cw',
        'clock' => 'clock-3', 'shield' => 'shield-check', 'arrow' => 'arrow-right',
        'education' => 'graduation-cap', 'chart' => 'chart-column',
        'dashboard' => 'layout-dashboard', 'equipment' => 'monitor', 'theme' => 'sun-moon',
        'user' => 'user-round', 'logout' => 'log-out', 'menu' => 'menu',
        'mail' => 'mail', 'phone' => 'phone', 'calendar' => 'calendar-days',
        'technical' => 'code-xml', 'people' => 'handshake', 'certificate' => 'badge-check',
        'trash' => 'trash-2', 'external' => 'arrow-up-right', 'loading' => 'loader-circle',
        'eye' => 'eye', 'eye-off' => 'eye-off',
    ];
    $icon = $icons[$name] ?? 'circle-help';
@endphp
<x-dynamic-component :component="'lucide-'.$icon" {{ $attributes->class($class)->merge(['aria-hidden' => 'true', 'focusable' => 'false', 'stroke-width' => '1.75']) }}/>
