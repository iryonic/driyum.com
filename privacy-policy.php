<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/legal_content.php';

$legal_active_key = 'privacy';
$legal_eyebrow = 'Data protection & trust';
$legal_title = driyum_get_cms_text('legal_privacy_title');
$legal_subtitle = driyum_get_cms_text('legal_privacy_subtitle');
$legal_effective = driyum_get_cms_text('legal_privacy_effective_date');

$privacy_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_privacy_policy'), 'privacy');
$legal_sections = [$privacy_parsed];

$legal_highlights = [
    [
        'icon' => 'fas fa-lock',
        'title' => 'Zero card storage',
        'desc' => 'Payments process over encrypted third-party gateways. Card, UPI PIN, and bank details never touch our servers.',
    ],
    [
        'icon' => 'fas fa-user-shield',
        'title' => 'No data selling',
        'desc' => 'Your contact details are never sold or rented, and are shared only with delivery and payment partners fulfilling your order.',
    ],
    [
        'icon' => 'fas fa-sliders-h',
        'title' => 'Account transparency',
        'desc' => 'Update profile details anytime in Account Settings or contact support to correct or remove your stored information.',
    ],
];

$legal_cta_note = 'Questions about how your personal data or checkout information is handled? Contact our privacy desk anytime.';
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
