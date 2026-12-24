<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!is_admin()) die("Unauthorized access.");

$order_number = sanitize_input($_GET['id'] ?? '');
if (!$order_number) die("Order number required.");

$order = fetch_one("SELECT o.*, u.name as user_name, u.phone as user_phone 
                   FROM orders o 
                   LEFT JOIN users u ON u.id = o.user_id 
                   WHERE o.order_number = ?", [$order_number]);

if (!$order) die("Order not found.");
$address = json_decode($order['shipping_address'] ?? '{}', true) ?: [];
$is_cod = (strtoupper($order['payment_method'] ?? '') === 'COD');
$recipient_name = trim($address['name'] ?? ($order['user_name'] ?? 'N/A'));
$recipient_city = trim($address['city'] ?? '');
$recipient_state = trim($address['state'] ?? '');
$recipient_zip = trim($address['zip'] ?? '');
$recipient_phone = trim($address['phone'] ?? ($order['user_phone'] ?? ''));

$label_filename = 'Label_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $order['order_number']) . '.pdf';
$print_helper_ver = file_exists(__DIR__ . '/../assets/js/print_helper.js') ? filemtime(__DIR__ . '/../assets/js/print_helper.js') : time();
$print_desk_ver = file_exists(__DIR__ . '/../assets/css/print_desk.css') ? filemtime(__DIR__ . '/../assets/css/print_desk.css') : time();
?>
<!DOCTYPE html>
<html lang="en">
<head>

<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-T3LPLX64');</script>
<!-- End Google Tag Manager -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label_<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/print_desk.css?v=<?php echo $print_desk_ver; ?>">
    <script src="../assets/js/print_helper.js?v=<?php echo $print_helper_ver; ?>"></script>
    <style>
        .label-preview-wrap {
            max-width: 8.27in;
            margin: 0 auto;
            display: flex;
            justify-content: center;
        }
        .label-sheet-frame {
            width: 4in;
            min-height: 6in;
            background: #ffffff;
            padding: 0.1in;
            border: 1px dashed #cbd5e1;
            box-shadow: 0 2px 8px rgba(17, 24, 39, 0.06);
        }
        .label-container {
            width: 3.8in;
            height: 5.8in;
            border: 2px solid #000;
            display: flex;
            flex-direction: column;
            background: #fff;
            font-family: Arial, sans-serif;
            color: #000;
        }
        .section { border-bottom: 1px solid #000; padding: 10px; }
        .last-section { border-bottom: none; }
        .header { display: flex; justify-content: space-between; font-weight: bold; border-bottom: 2px solid #000; background: #f8fafc; }
        .small-text { font-size: 8px; text-transform: uppercase; margin-bottom: 2px; color: #64748b; font-weight: 700; letter-spacing: 0.05em; }
        .recipient { flex: 1; padding: 15px; }
        .recipient h1 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .recipient p { margin: 5px 0; font-size: 14px; line-height: 1.4; }
        .cod-box { background: #000; color: #fff; padding: 10px; text-align: center; font-size: 18px; font-weight: bold; margin: 10px 0; }
        .prepaid-box { border: 2px solid #000; padding: 10px; text-align: center; font-size: 18px; font-weight: bold; margin: 10px 0; }
        .barcode-area { text-align: center; padding: 10px 0; border-top: 2px solid #000; }
        .barcode-area svg { max-width: 100%; height: auto; }
        .order-num { font-size: 14px; font-weight: bold; margin-top: -5px; }

        @media screen and (max-width: 768px) {
            .label-sheet-frame {
                width: min(4in, 100%);
                min-height: 0;
                padding: 8px;
            }
            .label-container {
                width: 100%;
                height: auto;
                min-height: 430px;
            }
            .header img { width: 86px; }
            .recipient { padding: 12px; }
            .recipient h1 { font-size: 17px; }
            .recipient p { font-size: 13px; }
            .cod-box, .prepaid-box { font-size: 16px; padding: 8px; }
        }

        @media print {
            @page { size: 4in 6in; margin: 0; }
            .label-preview-wrap { display: block; max-width: none; margin: 0; }
            .label-sheet-frame { width: 4in; height: 6in; min-height: 0; padding: 0.1in; border: none; box-shadow: none; margin: 0; }
            .label-container { width: 3.8in; height: 5.8in; margin: 0; }
        }
    </style>
</head>
<body class="desk-body">

<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-T3LPLX64"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

<div class="desk-shell">
    <aside class="desk-sidebar no-print">
        <div class="desk-topbar">
            <button type="button" class="desk-back-link" onclick="DriyumPrint.closeOrBack('orders.php')">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span>Back to orders</span>
            </button>
            <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="desk-logo-mark">
        </div>

        <div class="desk-title-block">
            <h1>Shipping label</h1>
            <p class="tabular">#<?php echo htmlspecialchars($order['order_number']); ?> · 4×6 thermal</p>
        </div>

        <div class="desk-stats tabular">
            <div class="desk-stat-item">
                <span class="desk-stat-label">Order date</span>
                <span class="desk-stat-value"><?php echo date('M d', strtotime($order['created_at'])); ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">Payment</span>
                <span class="desk-stat-value"><?php echo $is_cod ? 'COD' : 'Prepaid'; ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">Amount</span>
                <span class="desk-stat-value">₹<?php echo number_format($order['total'], 0); ?></span>
            </div>
        </div>

        <div class="desk-actions">
            <div class="desk-actions-row">
                <button type="button" class="action-btn-primary" onclick="DriyumPrint.print({ pdfConfig: labelPdfConfig, noticeContainer: '.desk-actions' })">
                    <span class="btn-icon-slot"><i class="fas fa-print" aria-hidden="true"></i></span>
                    <span>Print</span>
                </button>
                <button type="button" class="action-btn-secondary" onclick="DriyumPrint.downloadPdf(Object.assign({ buttonEl: this, noticeContainer: '.desk-actions' }, labelPdfConfig))">
                    <span class="btn-icon-slot"><i class="fas fa-file-pdf" aria-hidden="true"></i></span>
                    <span>Download PDF</span>
                </button>
                <button type="button" id="label-share-btn" class="action-btn-share" onclick="DriyumPrint.downloadPdf(Object.assign({ share: true, buttonEl: this, noticeContainer: '.desk-actions' }, labelPdfConfig))" aria-label="Share PDF">
                    <span class="btn-icon-slot"><i class="fas fa-share-alt" aria-hidden="true"></i></span>
                    <span>Share</span>
                </button>
            </div>
        </div>

        <div>
            <p class="desk-section-label">Order documents</p>
            <div class="segmented-control cols-2" role="navigation" aria-label="Order documents">
                <a href="generate_label.php?id=<?php echo urlencode($order['order_number']); ?>" class="seg-btn active">Label</a>
                <a href="../invoice.php?id=<?php echo urlencode($order['order_number']); ?>" class="seg-btn">Invoice</a>
            </div>
            <a href="generate_batch_shipments.php?ids=<?php echo (int)$order['id']; ?>" class="desk-inline-link">
                <i class="fas fa-layer-group" aria-hidden="true"></i>
                <span>Open both in batch desk</span>
            </a>
        </div>

        <div class="desk-info-card hide-on-mobile">
            <p class="desk-section-label" style="margin: 0;">Recipient</p>
            <div class="desk-info-row">
                <span class="desk-info-title"><?php echo htmlspecialchars($recipient_name); ?></span>
                <?php if ($recipient_city || $recipient_state || $recipient_zip): ?>
                    <span class="desk-info-sub"><?php echo htmlspecialchars(trim($recipient_city . ($recipient_state ? ', ' . $recipient_state : '') . ($recipient_zip ? ' - ' . $recipient_zip : ''))); ?></span>
                <?php endif; ?>
                <?php if ($recipient_phone): ?>
                    <span class="desk-info-sub tabular"><?php echo htmlspecialchars($recipient_phone); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </aside>

    <main class="desk-canvas">
        <header class="canvas-header no-print">
            <div class="canvas-meta tabular">
                <span class="canvas-meta-dot"></span>
                <span>Thermal 4×6 preview · #<?php echo htmlspecialchars($order['order_number']); ?></span>
            </div>
            <div class="canvas-shortcuts">
                <span>Print</span><span class="kbd">Ctrl+P</span>
                <span>Cancel PDF</span><span class="kbd">Esc</span>
            </div>
        </header>

        <div class="label-preview-wrap">
            <div class="label-sheet-frame">
                <div class="label-container">
                    <div class="section header">
                        <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="DRIYUM" width="100">
                        <span></span>
                    </div>

                    <div class="recipient" style="border-bottom: 1px solid #000;">
                        <div class="small-text">Deliver To:</div>
                        <h1><?php echo htmlspecialchars($address['name'] ?? 'N/A'); ?></h1>
                        <p>
                            <?php echo htmlspecialchars($address['address'] ?? ''); ?><br>
                            <?php echo htmlspecialchars($address['city'] ?? ''); ?>, <?php echo htmlspecialchars($address['state'] ?? ''); ?> - <?php echo htmlspecialchars($address['zip'] ?? ''); ?><br>
                            <strong>Phone: <?php echo htmlspecialchars($address['phone'] ?? ''); ?></strong>
                        </p>
                    </div>

                    <div class="section">
                        <div class="small-text">Ship From:</div>
                        <div style="font-size: 10px; font-weight: bold;">
                            DRIYUM <br>
                            BAGHI MEHTAB SRINAGAR, J&K 190019 <br>
                            PHONE  : 9419809801
                        </div>
                    </div>

                    <div class="section last-section" style="margin-top: auto;">
                        <?php if ($is_cod): ?>
                            <div class="cod-box">COD: ₹<?php echo number_format($order['total'], 0); ?></div>
                        <?php else: ?>
                            <div class="prepaid-box">PREPAID</div>
                        <?php endif; ?>

                        <div class="barcode-area">
                            <svg id="barcode" data-value="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?>"></svg>
                            <div class="order-num"><?php echo htmlspecialchars($order['order_number']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    const labelPdfConfig = {
        mode: 'label',
        selector: '.label-container',
        filename: <?php echo json_encode($label_filename); ?>,
        noticeContainer: '.desk-actions'
    };

    document.addEventListener('DOMContentLoaded', function() {
        DriyumPrint.initBarcodes('#barcode', {
            format: 'CODE128',
            width: 2,
            height: 60,
            displayValue: false
        });

        if (DriyumPrint.canShareFiles()) {
            const shareBtn = document.getElementById('label-share-btn');
            if (shareBtn) shareBtn.style.display = 'inline-flex';
        }
    });
</script>

</body>
</html>
