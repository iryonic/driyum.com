<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/legal_content.php';

$legal_active_key = 'terms';
$legal_eyebrow = 'Storefront terms & food disclosures';
$legal_title = driyum_get_cms_text('legal_terms_title');
$legal_subtitle = driyum_get_cms_text('legal_terms_subtitle');
$legal_effective = driyum_get_cms_text('legal_terms_effective_date');

$terms_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_terms_conditions'), 'terms');
$disclaimer_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_disclaimer'), 'disclaimer');
$disclaimer_parsed['badge'] = 'Food & agricultural notice';

$legal_sections = [$terms_parsed, $disclaimer_parsed];

$legal_highlights = [
    [
        'icon' => 'fas fa-utensils',
        'title' => 'Fruits vs. Hokh Suin',
        'desc' => 'Dehydrated fruits are ready-to-eat snacks, while dehydrated vegetables (Hokh Suin) are meant to be soaked and cooked.',
    ],
    [
        'icon' => 'fas fa-receipt',
        'title' => 'Transparent INR pricing',
        'desc' => 'Taxes, discounts, and courier shipping fees are shown clearly before payment confirmation at checkout.',
    ],
    [
        'icon' => 'fas fa-scale-balanced',
        'title' => 'Srinagar jurisdiction',
        'desc' => 'All orders and storefront terms are governed by applicable Indian consumer and commerce laws.',
    ],
];

$legal_cta_note = 'Need help understanding product preparation instructions, bulk terms, or invoice billing? Write to us.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = $legal_title;
    $page_description = $legal_subtitle;
    include 'includes/head.php';
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

<?php include 'includes/header.php'; ?>

<?php include 'includes/legal_layout.php'; ?>

<?php include 'includes/footer.php'; ?>
</body>
</html>
