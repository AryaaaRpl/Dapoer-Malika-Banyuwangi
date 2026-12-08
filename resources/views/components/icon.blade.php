@props([
    'name',
    'class' => 'h-4 w-4',
])

@php
    static $iconCache = [];

    $safeName = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $name));
    if (! isset($iconCache[$safeName])) {
        $path = base_path("node_modules/lucide-static/icons/{$safeName}.svg");
        $raw = is_file($path) ? (string) file_get_contents($path) : '';
        // Strip XML/comment headers if any
        $raw = preg_replace('/<!--.*?-->/s', '', $raw) ?? $raw;
        $iconCache[$safeName] = trim($raw);
    }

    $svg = $iconCache[$safeName];
    if ($svg !== '') {
        $extraClass = trim($class . ' ' . (string) $attributes->get('class', ''));
        $svg = preg_replace('/\s(width|height)="[^"]*"/', '', $svg) ?? $svg;
        $svg = preg_replace('/\sclass="[^"]*"/', '', $svg, 1) ?? $svg;
        $svg = preg_replace(
            '/<svg\b/',
            '<svg aria-hidden="true" focusable="false" class="' . e($extraClass) . '"',
            $svg,
            1
        ) ?? $svg;
    }
@endphp

{!! $svg !!}
