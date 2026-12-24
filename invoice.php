<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$order_number = sanitize_input($_GET['id'] ?? '');
if (!$order_number) die("Order number required.");

$order = fetch_one("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                   FROM orders o 
                   LEFT JOIN users u ON u.id = o.user_id 
                   WHERE o.order_number = ?", [$order_number]);

if (!$order) die("Order not found.");

// Authorization Logic
$can_view = false;
$viewer_is_admin = is_admin();

if ($viewer_is_admin) {
    $can_view = true;
} elseif (isset($_SESSION['user_id']) && !empty($order['user_id']) && $order['user_id'] == $_SESSION['user_id']) {
    $can_view = true;
} elseif (isset($_GET['contact']) && trim($_GET['contact']) !== '') {
    $contact = trim(sanitize_input($_GET['contact']));
    $address = json_decode($order['shipping_address'] ?? '{}', true);
    $order_email = trim($address['email'] ?? ($order['user_email'] ?? ''));
    $order_phone = trim($address['phone'] ?? ($order['user_phone'] ?? ''));
    
    if (($order_email !== '' && strtolower($contact) === strtolower($order_email)) || 
        ($order_phone !== '' && $contact === $order_phone)) {
        $can_view = true;
    }
}

if (!$can_view) {
    die("Access denied. Please login or provide verification contact.");
}

// Invoices are available for any active/completed order, unless explicitly cancelled
if (!$viewer_is_admin && $order['order_status'] === 'cancelled') {
    die("This order has been cancelled. Invoice is not available.");
}

$items = fetch_all("SELECT oi.*, COALESCE(p.name, 'Archived Item') as name, COALESCE(p.sku, 'N/A') as sku FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?", [$order['id']]);
$address = json_decode($order['shipping_address'] ?? '{}', true) ?: [];
$is_cod = (strtoupper($order['payment_method'] ?? '') === 'COD');
$item_units = array_reduce($items, function ($sum, $it) {
    return $sum + (int)($it['quantity'] ?? 0);
}, 0);
$customer_name = trim($order['user_name'] ?: ($address['name'] ?? 'Guest Customer'));
$customer_city = trim($address['city'] ?? '');
$customer_state = trim($address['state'] ?? '');
$customer_zip = trim($address['zip'] ?? '');

$invoice_filename = 'Invoice_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $order['order_number']) . '.pdf';
$print_helper_ver = file_exists(__DIR__ . '/assets/js/print_helper.js') ? filemtime(__DIR__ . '/assets/js/print_helper.js') : time();
$print_desk_ver = file_exists(__DIR__ . '/assets/css/print_desk.css') ? filemtime(__DIR__ . '/assets/css/print_desk.css') : time();
$close_fallback = $viewer_is_admin ? get_url('admin/orders.php') : get_url('track.php?id=' . urlencode($order['order_number']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice_<?php echo htmlspecialchars($order['order_number']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo get_url('assets/css/print_desk.css'); ?>?v=<?php echo $print_desk_ver; ?>">
    <script src="<?php echo get_url('assets/js/print_helper.js'); ?>?v=<?php echo $print_helper_ver; ?>"></script>
    <style>
        .invoice-box {
            width: 100%;
            max-width: 8.27in;
            min-height: 11.69in;
            margin: 0 auto;
            padding: 40px;
            border: 1px solid var(--desk-hairline);
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(17, 24, 39, 0.06);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            line-height: 1.6;
        }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 20px; margin-bottom: 30px; gap: 16px; }
        .header h1 { margin: 0; font-size: 24px; color: #000; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 30px; }
        .details-grid h3 { font-size: 12px; text-transform: uppercase; color: #64748b; margin: 0 0 10px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        .details-grid p { margin: 0; font-size: 14px; }
        .table-wrap { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table th { background: #f8fafc; border-bottom: 2px solid #e2e8f0; padding: 12px; font-size: 12px; text-align: left; text-transform: uppercase; color: #64748b; }
        table td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .totals { float: right; width: 300px; }
        .total-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px; }
        .total-row.grand-total { border-top: 2px solid #0f172a; margin-top: 10px; padding-top: 10px; font-weight: bold; font-size: 18px; }
        .footer { margin-top: 80px; text-align: center; font-size: 12px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 20px; }

        @media screen and (max-width: 1120px) {
            .invoice-box { min-height: auto; padding: 24px 20px; }
        }

        @media screen and (max-width: 768px) {
            .invoice-box { padding: 16px 14px; border-radius: 10px; }
            .header { flex-direction: column; align-items: flex-start; gap: 10px; padding-bottom: 14px; margin-bottom: 18px; }
            .header img { width: 84px; }
            .header > div:last-child { text-align: left !important; }
            .details-grid { grid-template-columns: 1fr; gap: 14px; margin-bottom: 18px; }
            .totals { float: none; width: 100%; }
            .footer { margin-top: 28px; padding-top: 14px; }
            table { margin-bottom: 18px; }
            table th, table td { padding: 8px 6px; font-size: 12px; }
        }

        @media print {
            @page { size: A4; margin: 10mm; }
            .invoice-box { width: 100%; max-width: none; min-height: 0; border: none; box-shadow: none; padding: 0; margin: 0; }
        }
    </style>
</head>
<body class="desk-body">

<div class="desk-shell">
    <aside class="desk-sidebar no-print">
        <div class="desk-topbar">
            <button type="button" class="desk-back-link" onclick="DriyumPrint.closeOrBack(<?php echo json_encode($close_fallback); ?>)">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                <span><?php echo $viewer_is_admin ? 'Back to orders' : 'Back to order'; ?></span>
            </button>
            <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="desk-logo-mark">
        </div>

        <div class="desk-title-block">
            <h1>Tax invoice</h1>
            <p class="tabular">#<?php echo htmlspecialchars($order['order_number']); ?> · A4 document</p>
        </div>

        <div class="desk-stats tabular">
            <div class="desk-stat-item">
                <span class="desk-stat-label">Items</span>
                <span class="desk-stat-value"><?php echo $item_units; ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">Payment</span>
                <span class="desk-stat-value"><?php echo $is_cod ? 'COD' : 'Prepaid'; ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">Total</span>
                <span class="desk-stat-value">₹<?php echo number_format($order['total'], 0); ?></span>
            </div>
        </div>

        <div class="desk-actions">
            <div class="desk-actions-row">
                <button type="button" class="action-btn-primary" onclick="DriyumPrint.print({ pdfConfig: invoicePdfConfig, noticeContainer: '.desk-actions' })">
                    <span class="btn-icon-slot"><i class="fas fa-print" aria-hidden="true"></i></span>
                    <span>Print</span>
                </button>
                <button type="button" class="action-btn-secondary" onclick="DriyumPrint.downloadPdf(Object.assign({ buttonEl: this, noticeContainer: '.desk-actions' }, invoicePdfConfig))">
                    <span class="btn-icon-slot"><i class="fas fa-file-pdf" aria-hidden="true"></i></span>
                    <span>Download PDF</span>
                </button>
                <button type="button" id="invoice-share-btn" class="action-btn-share" onclick="DriyumPrint.downloadPdf(Object.assign({ share: true, buttonEl: this, noticeContainer: '.desk-actions' }, invoicePdfConfig))" aria-label="Share PDF">
                    <span class="btn-icon-slot"><i class="fas fa-share-alt" aria-hidden="true"></i></span>
                    <span>Share</span>
                </button>
            </div>
        </div>

        <?php if ($viewer_is_admin): ?>
        <div>
            <p class="desk-section-label">Order documents</p>
            <div class="segmented-control cols-2" role="navigation" aria-label="Order documents">
                <a href="<?php echo get_url('admin/generate_label.php?id=' . urlencode($order['order_number'])); ?>" class="seg-btn">Label</a>
                <a href="<?php echo get_url('invoice.php?id=' . urlencode($order['order_number'])); ?>" class="seg-btn active">Invoice</a>
            </div>
            <a href="<?php echo get_url('admin/generate_batch_shipments.php?ids=' . (int)$order['id']); ?>" class="desk-inline-link">
                <i class="fas fa-layer-group" aria-hidden="true"></i>
                <span>Open both in batch desk</span>
            </a>
        </div>
        <?php endif; ?>

        <div class="desk-info-card hide-on-mobile">
            <p class="desk-section-label" style="margin: 0;">Customer</p>
            <div class="desk-info-row">
                <span class="desk-info-title"><?php echo htmlspecialchars($customer_name); ?></span>
                <?php if ($customer_city || $customer_state || $customer_zip): ?>
                    <span class="desk-info-sub"><?php echo htmlspecialchars(trim($customer_city . ($customer_state ? ', ' . $customer_state : '') . ($customer_zip ? ' - ' . $customer_zip : ''))); ?></span>
                <?php endif; ?>
                <span class="desk-info-sub tabular">Date: <?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
            </div>
        </div>
    </aside>

    <main class="desk-canvas">
        <header class="canvas-header no-print">
            <div class="canvas-meta tabular">
                <span class="canvas-meta-dot"></span>
                <span>Print preview · Tax invoice · #<?php echo htmlspecialchars($order['order_number']); ?></span>
            </div>
            <div class="canvas-shortcuts">
                <span>Print</span><span class="kbd">Ctrl+P</span>
                <span>Cancel PDF</span><span class="kbd">Esc</span>
            </div>
        </header>

        <div class="invoice-box">
            <div class="header">
                <div>
                    <h1><img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="DRIYUM" width="100"></h1>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">
                        BAGHI MEHTAB SRINAGAR, J&K 190019<br>
                        Fssai number : 21025419000871
                    </p>
                </div>
                <div style="text-align: right;">
                    <h2 style="margin: 0; font-size: 20px;">INVOICE</h2>
                    <p style="font-size: 14px; margin: 5px 0;">#<?php echo htmlspecialchars($order['order_number']); ?></p>
                    <p style="font-size: 12px; color: #666;">Date: <?php echo date('Y-m-d', strtotime($order['created_at'])); ?></p>
                </div>
            </div>

            <div class="details-grid">
                <div>
                    <h3>Billed To:</h3>
                    <p><strong><?php echo htmlspecialchars($order['user_name'] ?: ($address['name'] ?? 'Guest')); ?></strong></p>
                    <p><?php echo htmlspecialchars($order['user_email'] ?: ($address['email'] ?? '')); ?></p>
                    <p><?php echo htmlspecialchars($order['user_phone'] ?: ($address['phone'] ?? '')); ?></p>
                </div>
                <div>
                    <h3>Shipped To:</h3>
                    <p><strong><?php echo htmlspecialchars($address['name'] ?? 'N/A'); ?></strong></p>
                    <p><?php echo htmlspecialchars($address['address'] ?? ''); ?></p>
                    <p><?php echo htmlspecialchars($address['city'] ?? ''); ?>, <?php echo htmlspecialchars($address['state'] ?? ''); ?> - <?php echo htmlspecialchars($address['zip'] ?? ''); ?></p>
                    <p>Phone: <?php echo htmlspecialchars($address['phone'] ?? ''); ?></p>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th style="text-align: center;">Qty</th>
                            <th style="text-align: right;">Unit Price</th>
                            <th style="text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                <span style="font-size: 11px; color: #888;">SKU: <?php echo htmlspecialchars($item['sku'] ?: 'N/A'); ?></span>
                            </td>
                            <td style="text-align: center;"><?php echo (int)$item['quantity']; ?></td>
                            <td style="text-align: right;">₹<?php echo number_format($item['price'], 2); ?></td>
                            <td style="text-align: right;">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="overflow: hidden;">
                <div class="totals">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span>₹<?php echo number_format($order['subtotal'], 2); ?></span>
                    </div>
                    <?php if ($order['discount'] > 0): ?>
                    <div class="total-row" style="color: #d32f2f;">
                        <span>Discount:</span>
                        <span>- ₹<?php echo number_format($order['discount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row">
                        <span>Shipping:</span>
                        <span>₹<?php echo number_format($order['shipping_cost'], 2); ?></span>
                    </div>
                    <?php 
                    $tax = $order['total'] - ($order['subtotal'] - $order['discount'] + $order['shipping_cost']);
                    if ($tax > 0): 
                    ?>
                    <div class="total-row">
                        <span>Processing Tax:</span>
                        <span>₹<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row grand-total">
                        <span>Total:</span>
                        <span>₹<?php echo number_format($order['total'], 2); ?></span>
                    </div>
                </div>
            </div>

            <div class="footer">
                <p>Thank you for your business!</p>
                <p>This is a computer generated document.</p>
            </div>
        </div>
    </main>
</div>

<script>
    const invoicePdfConfig = {
        mode: 'invoice',
        selector: '.invoice-box',
        filename: <?php echo json_encode($invoice_filename); ?>,
        noticeContainer: '.desk-actions'
    };

    document.addEventListener('DOMContentLoaded', function() {
        if (DriyumPrint.canShareFiles()) {
            const shareBtn = document.getElementById('invoice-share-btn');
            if (shareBtn) shareBtn.style.display = 'inline-flex';
        }
    });
</script>

</body>
</html>
