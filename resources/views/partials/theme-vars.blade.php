{{--
    Brand colours from config/company.php, validated as hex so nothing else can be injected into the page.
    Bootstrap's primary colour is pointed at the brand colour, so .btn-primary, .text-primary, .bg-primary,
    links, checkboxes and pagination all follow the company palette. Dark mode uses a lighter tint for contrast.
--}}
@php
    $toRgb = function ($hex, string $fallback): array {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            $hex = $fallback;
        }
        return array_map('hexdec', str_split($hex, 2));
    };
    $tint = fn (array $rgb, float $amount) => array_map(fn ($c) => (int) round($c + (255 - $c) * $amount), $rgb);

    $brandRgb = $toRgb(config('company.primary_color'), '1E3A5F');
    $accentRgb = $toRgb(config('company.accent_color'), 'B8923B');
    $rgb = fn (array $c) => implode(', ', $c);
@endphp
<style>
    :root {
        --brand-rgb: {{ $rgb($brandRgb) }};
        --accent-rgb: {{ $rgb($accentRgb) }};
    }

    [data-bs-theme="dark"] {
        /* Text and links need a light tint to read on dark surfaces; filled buttons a milder one */
        --brand-ui-rgb: {{ $rgb($tint($brandRgb, 0.5)) }};
        --brand-btn-rgb: {{ $rgb($tint($brandRgb, 0.18)) }};
    }
</style>
