<?php
/**
 * DRIYUM - Global Header Meta & Assets
 * This file centralizes all CSS, JS config, and Meta tags.
 */

// SEO Variables (Defaults if not set)
$page_title = $page_title ?? '';
$page_description = $page_description ?? 'Redefining the art of snacking with premium, indulgence. Naturally sweet, unapologetically bold.';
$page_image = $page_image ?? 'assets/images/og-image.jpg';

// In some files, description might be passed via local variables - we try to detect
if (!isset($page_title) && isset($title)) $page_title = $title;
if (!isset($page_description) && isset($description)) $page_description = $description;

require_once __DIR__ . '/activity_tracker.php';

$load_swiper = $load_swiper ?? true;
$load_gsap = $load_gsap ?? true;
$load_storefront_js = $load_storefront_js ?? true;
$load_chunky_css = $load_chunky_css ?? true;
$minimal_fonts = $minimal_fonts ?? false;
$preconnect_razorpay = $preconnect_razorpay ?? false;
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="<?php echo get_url('assets/images/logoicon.png'); ?>">
<link rel="apple-touch-icon" href="<?php echo get_url('assets/images/logoicon.png'); ?>">

<!-- Critical Resource Preconnects -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdnjs.cloudflare.com">
<?php if ($preconnect_razorpay): ?>
<link rel="dns-prefetch" href="https://checkout.razorpay.com">
<link rel="preconnect" href="https://checkout.razorpay.com" crossorigin>
<?php endif; ?>
<?php if ($minimal_fonts): ?>
<link rel="preload" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet"></noscript>
<?php else: ?>
<link rel="preload" href="https://fonts.googleapis.com/css2?family=Delius&family=Figtree:wght@300..900&family=Montserrat:wght@100..900&family=Outfit:wght@100..900&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Delius&family=Figtree:wght@300..900&family=Montserrat:wght@100..900&family=Outfit:wght@100..900&display=swap" rel="stylesheet"></noscript>
<?php endif; ?>

<script>
    window.APP_CONFIG = {
        baseUrl: '<?php echo get_url(''); ?>',
        isLoggedIn: <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>,
        userId: <?php echo $_SESSION['user_id'] ?? 'null'; ?>
    };
</script>

<?php 
if (function_exists('render_seo_tags')) {
    $page_type = $page_type ?? 'website';
    render_seo_tags($page_title, $page_description, $page_image, $page_type);
} else {
    echo "<title>" . ($page_title ? "$page_title | DRIYUM" : "DRIYUM") . "</title>";
}
?>

<link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

<?php if ($load_chunky_css): ?>
<link rel="stylesheet" href="<?php echo get_url('assets/css/chunky.css'); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/css/chunky.css') ?: 1; ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?php echo get_url('assets/css/tailwind.min.css'); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/css/tailwind.min.css') ?: 1; ?>">
<?php if ($load_swiper): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<?php endif; ?>

<?php if ($load_gsap): ?>
<!-- GSAP Animation Engine -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<?php endif; ?>

<!-- JS Config & Core Logic -->
<script>
    const BASE_URL = "<?php echo get_url(''); ?>";
    const FREE_SHIPPING_THRESHOLD = <?php echo get_setting('free_shipping_threshold', 499); ?>;
</script>
<?php if ($load_storefront_js): ?>
<style>
    @view-transition {
        navigation: auto;
    }
    ::view-transition-old(root),
    ::view-transition-new(root) {
        animation-duration: 0.16s;
    }
    ::view-transition-group(driyum-mobile-dock),
    ::view-transition-old(driyum-mobile-dock),
    ::view-transition-new(driyum-mobile-dock) {
        animation: none !important;
        z-index: 9999;
    }
    @media (prefers-reduced-motion: reduce) {
        ::view-transition-group(*),
        ::view-transition-old(*),
        ::view-transition-new(*) {
            animation: none !important;
        }
    }
</style>
<script type="speculationrules">
{
    "prerender": [
        {
            "source": "document",
            "where": {
                "and": [
                    { "selector_matches": "#driyum-mobile-dock-v2 a[href]" },
                    { "not": { "href_matches": "/*logout*" } }
                ]
            },
            "eagerness": "moderate"
        }
    ]
}
</script>
<script src="<?php echo get_url('assets/js/dialogs.js'); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/js/dialogs.js') ?: 1; ?>" defer></script>
<script src="<?php echo get_url('assets/js/chunky.js'); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/js/chunky.js') ?: 1; ?>" defer></script>
<?php endif; ?>


