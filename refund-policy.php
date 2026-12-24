<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/legal_content.php';

$legal_active_key = 'refund';
$legal_eyebrow = 'Cancellations & quality claims';
$legal_title = driyum_get_cms_text('legal_refund_title');
$legal_subtitle = driyum_get_cms_text('legal_refund_subtitle');
$legal_effective = driyum_get_cms_text('legal_refund_effective_date');

$refunds_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_returns_refunds'), 'refund');
$cancel_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_cancellation_policy'), 'cancel');
$process_parsed = driyum_render_legal_markdown(driyum_get_cms_text('legal_refund_process'), 'process');

$legal_sections = [$refunds_parsed, $cancel_parsed, $process_parsed];

$legal_highlights = [
    [
        'icon' => 'fas fa-video',
        'title' => '48-hour unboxing video',
        'desc' => 'Share a continuous unboxing video of your sealed parcel within 48 hours of delivery for transit damage or wrong items.',
    ],
    [
        'icon' => 'fas fa-ban',
        'title' => 'Pre-dispatch cancellation',
        'desc' => 'Orders can be cancelled before dispatch by contacting support with your Order ID prior to courier handover.',
    ],
    [
        'icon' => 'fas fa-clock-rotate-left',
        'title' => '5–7 business days refund',
        'desc' => 'Approved prepaid refunds return automatically to your original UPI, card, or bank account within 5–7 working days.',
    ],
];

$legal_cta_note = 'Received a damaged parcel or need to cancel before dispatch? Keep your Order ID and unboxing video ready.';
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
