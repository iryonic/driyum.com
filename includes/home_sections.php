<?php
/**
 * Homepage Section Placement Registry & Persistence
 * Stores configurable order and visibility in `settings` (`homepage_sections_layout`).
 */

function driyum_home_sections_catalog(): array {
    return [
        'partners' => [
            'key' => 'partners',
            'title' => 'Retail Partners ("Available At")',
            'description' => 'Horizontal store availability marquee showcasing retail stockists.',
            'icon' => 'fas fa-store',
            'badge_bg' => 'bg-emerald-50 text-emerald-700',
            'manage_label' => 'Manage Partners',
            'manage_url' => 'manage_partners.php',
        ],
        'combos' => [
            'key' => 'combos',
            'title' => 'Our Combos',
            'description' => 'Curated combo value packs horizontal product slider.',
            'icon' => 'fas fa-cubes',
            'badge_bg' => 'bg-amber-50 text-amber-700',
            'manage_label' => 'Sort Combos',
            'manage_url' => 'product_sorting.php?tab=combos',
        ],
        'comparison' => [
            'key' => 'comparison',
            'title' => 'The Driyum Difference (Comparison)',
            'description' => 'Split billboard comparing fried/oily snacks vs. naturally dehydrated Driyum packs.',
            'icon' => 'fas fa-scale-balanced',
            'badge_bg' => 'bg-sky-50 text-sky-700',
            'manage_label' => null,
            'manage_url' => null,
        ],
        'products' => [
            'key' => 'products',
            'title' => 'Our Products',
            'description' => 'Featured ("Fresh From The Farm") product slider with quick-buy actions.',
            'icon' => 'fas fa-bag-shopping',
            'badge_bg' => 'bg-emerald-50 text-emerald-800',
            'manage_label' => 'Sort Featured',
            'manage_url' => 'product_sorting.php?tab=featured',
        ],
        'craft' => [
            'key' => 'craft',
            'title' => 'The Craft Journey',
            'description' => '3-stage visual storyboard (Selection, Precision Dehydration, Boutique Packing).',
            'icon' => 'fas fa-wand-magic-sparkles',
            'badge_bg' => 'bg-slate-100 text-slate-700',
            'manage_label' => null,
            'manage_url' => null,
        ],
        'badges' => [
            'key' => 'badges',
            'title' => 'Trust & Quality Pledge Marquee',
            'description' => 'Animated ticker highlighting purity, lab testing, and FSSAI trust badges.',
            'icon' => 'fas fa-award',
            'badge_bg' => 'bg-teal-50 text-teal-700',
            'manage_label' => 'Edit Badges',
            'manage_url' => 'manage_home.php?tab=badges',
        ],
        'reels' => [
            'key' => 'reels',
            'title' => 'Brand Shorts & Reels',
            'description' => 'Shoppable vertical video reels carousel and fullscreen player modal.',
            'icon' => 'fas fa-play-circle',
            'badge_bg' => 'bg-rose-50 text-rose-700',
            'manage_label' => 'Manage Reels',
            'manage_url' => 'reels.php',
        ],
        'testimonials' => [
            'key' => 'testimonials',
            'title' => 'Customer Testimonials ("Wall of Love")',
            'description' => 'Dark spotlight review carousel showcasing customer ratings and quotes.',
            'icon' => 'fas fa-comment-dots',
            'badge_bg' => 'bg-indigo-50 text-indigo-700',
            'manage_label' => 'Edit Testimonials',
            'manage_url' => 'manage_testimonials.php',
        ],
    ];
}

function driyum_get_home_sections_layout(): array {
    $catalog = driyum_home_sections_catalog();
    $saved_raw = function_exists('get_setting') ? get_setting('homepage_sections_layout', '') : '';
    $saved = $saved_raw !== '' ? json_decode($saved_raw, true) : null;

    $ordered = [];
    $seen = [];

    if (is_array($saved)) {
        foreach ($saved as $entry) {
            if (!is_array($entry)) continue;
            $key = $entry['key'] ?? '';
            if (!isset($catalog[$key]) || isset($seen[$key])) continue;
            $seen[$key] = true;
            $item = $catalog[$key];
            $item['visible'] = isset($entry['visible']) ? (bool)$entry['visible'] : true;
            $ordered[] = $item;
        }
    }

    // Append any sections not yet present in saved layout in canonical default order
    foreach ($catalog as $key => $meta) {
        if (!isset($seen[$key])) {
            $meta['visible'] = true;
            $ordered[] = $meta;
        }
    }

    return $ordered;
}

function driyum_save_home_sections_layout(array $items): array {
    $catalog = driyum_home_sections_catalog();
    $clean = [];
    $seen = [];

    foreach ($items as $entry) {
        if (!is_array($entry)) continue;
        $key = (string)($entry['key'] ?? '');
        if (!isset($catalog[$key]) || isset($seen[$key])) continue;
        $seen[$key] = true;
        $clean[] = [
            'key' => $key,
            'visible' => isset($entry['visible']) ? (bool)$entry['visible'] : true,
        ];
    }

    // Keep any omitted known sections enabled at the end so nothing gets lost
    foreach ($catalog as $key => $_meta) {
        if (!isset($seen[$key])) {
            $clean[] = [
                'key' => $key,
                'visible' => true,
            ];
        }
    }

    if (function_exists('update_setting')) {
        update_setting('homepage_sections_layout', json_encode($clean));
    }

    return $clean;
}
