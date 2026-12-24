<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!is_admin()) {
    header("Location: ../login.php");
    exit;
}

$ids = trim($_GET['ids'] ?? '');
$all = isset($_GET['all']) ? (int)$_GET['all'] : 0;
$q = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
$status_filter = isset($_GET['status_filter']) ? sanitize_input($_GET['status_filter']) : '';
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$type = $_GET['type'] ?? 'all'; // labels, invoices, all
if (!in_array($type, ['labels', 'invoices', 'all'], true)) {
    $type = 'all';
}

$orders = [];
$base_query_params = [];

if ($ids !== '') {
    $ids_array = array_values(array_filter(array_map('intval', explode(',', $ids)), function ($id) {
        return $id > 0;
    }));
    if (empty($ids_array)) {
        die("Valid Order IDs required.");
    }
    $ids_str = implode(',', $ids_array);
    $orders = fetch_all("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                        FROM orders o 
                        LEFT JOIN users u ON u.id = o.user_id 
                        WHERE o.id IN ($ids_str)
                        ORDER BY FIELD(o.id, $ids_str)");
    $base_query_params['ids'] = $ids_str;
} elseif ($all === 1) {
    $where_clause = "WHERE 1=1";
    $params = [];
    if ($q !== '') {
        $where_clause .= " AND (o.order_number LIKE ? OR o.shipping_address LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
        $base_query_params['q'] = $q;
    }
    if ($status_filter !== '') {
        $where_clause .= " AND o.order_status = ?";
        $params[] = $status_filter;
        $base_query_params['status_filter'] = $status_filter;
    }
    if ($user_id > 0) {
        $where_clause .= " AND o.user_id = ?";
        $params[] = $user_id;
        $base_query_params['user_id'] = $user_id;
    }
    $base_query_params['all'] = 1;
    $orders = fetch_all("SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone 
                        FROM orders o 
                        LEFT JOIN users u ON u.id = o.user_id 
                        $where_clause
                        ORDER BY o.created_at DESC", $params);
} else {
    die("Order IDs required.");
}

if (empty($orders)) die("No orders found.");

$prepared_orders = [];
$cod_count = 0;
$prepaid_count = 0;
$batch_total_value = 0.0;
$need_items = ($type === 'all' || $type === 'invoices');

foreach ($orders as $order) {
    $address = json_decode($order['shipping_address'] ?? '{}', true) ?: [];
    $is_cod = (strtoupper($order['payment_method'] ?? '') === 'COD');
    if ($is_cod) $cod_count++;
    else $prepaid_count++;
    $batch_total_value += (float)($order['total'] ?? 0);

    $items = [];
    if ($need_items) {
        $items = fetch_all(
            "SELECT oi.*, COALESCE(p.name, 'Archived Item') as name, COALESCE(p.sku, 'N/A') as sku
             FROM order_items oi
             LEFT JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?",
            [$order['id']]
        );
    }

    $prepared_orders[] = [
        'order' => $order,
        'address' => $address,
        'is_cod' => $is_cod,
        'items' => $items,
    ];
}

$filter_url = function ($target_type) use ($base_query_params) {
    return '?' . http_build_query(array_merge($base_query_params, ['type' => $target_type]));
};

$order_count = count($prepared_orders);
$mode_summary = $type === 'labels'
    ? ($order_count . ' label' . ($order_count === 1 ? '' : 's') . ' · 4 per A4 sheet')
    : ($type === 'invoices'
        ? ($order_count . ' invoice' . ($order_count === 1 ? '' : 's') . ' · 1 per A4 page')
        : ($order_count . ' label' . ($order_count === 1 ? '' : 's') . ' & ' . $order_count . ' invoice' . ($order_count === 1 ? '' : 's')));
$batch_filename = 'Batch_' . ucfirst($type) . '_' . date('Ymd_His') . '.pdf';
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
    <title>Batch_<?php echo ucfirst($type); ?>_<?php echo date('Ymd_His'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/print_desk.css?v=<?php echo $print_desk_ver; ?>">
    <script src="../assets/js/print_helper.js?v=<?php echo $print_helper_ver; ?>"></script>
    <style>
        .print-area {
            max-width: 8.27in;
            margin: 0 auto;
        }
        .print-area.mode-labels {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 4in));
            justify-content: center;
            gap: 24px;
        }

        /* Order divider strip above invoices / mixed bundles */
        .order-strip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 28px 0 12px;
            padding: 8px 12px;
            background: var(--desk-surface);
            border: 1px solid var(--desk-hairline);
            border-radius: 10px;
        }
        .order-strip:first-child { margin-top: 0; }
        .order-strip-info {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            font-size: 13px;
        }
        .order-strip-index { font-size: 12px; color: var(--desk-muted); }
        .order-strip-title {
            font-weight: 600;
            color: var(--desk-text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .order-strip-links { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .order-strip-link {
            font-size: 12px;
            font-weight: 500;
            color: var(--desk-secondary);
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid var(--desk-hairline);
            background: var(--desk-bg);
            transition: background-color 150ms var(--ease), color 150ms var(--ease);
        }
        .order-strip-link:hover { background: var(--desk-raised); color: var(--desk-text); }

        /* Thermal Label Styles (4x6) */
        .label-page {
            width: 4in;
            height: 6in;
            background: #ffffff;
            margin: 0 auto 20px;
            padding: 0.1in;
            border: 1px dashed #cbd5e1;
            box-shadow: 0 2px 8px rgba(17, 24, 39, 0.06);
            vertical-align: top;
        }
        .print-area.mode-labels .label-page { margin: 0; }
        .label-container { width: 3.8in; height: 5.8in; border: 2px solid #000; display: flex; flex-direction: column; }
        .label-section { border-bottom: 1px solid #000; padding: 10px; }
        .label-header { display: flex; justify-content: space-between; font-weight: bold; border-bottom: 2px solid #000; background: #f8fafc; }
        .label-recipient { flex: 1; padding: 15px; }
        .label-recipient h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .label-recipient p { margin: 8px 0; font-size: 13px; line-height: 1.4; }
        .cod-box { background: #000; color: #fff; padding: 10px; text-align: center; font-size: 18px; font-weight: bold; margin: 10px 0; }
        .prepaid-box { border: 2px solid #000; padding: 10px; text-align: center; font-size: 18px; font-weight: bold; margin: 10px 0; }
        .barcode-area { text-align: center; padding: 10px 0; border-top: 2px solid #000; margin-top: auto; }
        .barcode-area svg { max-width: 100%; height: auto; }

        /* Invoice Styles (A4 scale) */
        .invoice-page {
            width: 8.27in;
            min-height: 11.69in;
            padding: 40px;
            margin: 0 auto 24px;
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(17, 24, 39, 0.06);
            border: 1px solid var(--desk-hairline);
        }
        .invoice-header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 20px; margin-bottom: 30px; gap: 16px; }
        .invoice-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 30px; }
        .invoice-table-wrap { width: 100%; overflow-x: auto; }
        .invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .invoice-table th { background: #f8fafc; border-bottom: 2px solid #e2e8f0; padding: 12px; font-size: 12px; text-align: left; text-transform: uppercase; font-weight: 700; color: #64748b; }
        .invoice-table td { padding: 12px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .invoice-totals { float: right; width: 300px; }
        .total-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px; }
        .grand-total { border-top: 2px solid #0f172a; margin-top: 10px; padding-top: 10px; font-weight: 700; font-size: 18px; }
        .small-text { font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: 700; letter-spacing: 0.05em; }

        @media screen and (max-width: 1120px) {
            .invoice-page { width: 100%; min-height: auto; padding: 24px 20px; }
            .print-area.mode-labels { grid-template-columns: repeat(auto-fit, minmax(280px, 4in)); gap: 16px; }
        }

        @media screen and (max-width: 768px) {
            .print-area.mode-labels { grid-template-columns: 1fr; gap: 12px; }
            .invoice-page { width: 100%; min-height: auto; padding: 16px 14px; margin: 0 auto 16px; border-radius: 10px; }
            .invoice-header { flex-direction: column; align-items: flex-start; padding-bottom: 14px; margin-bottom: 18px; gap: 10px; }
            .invoice-header img { width: 84px; }
            .invoice-header h2 { font-size: 18px !important; }
            .invoice-header > div:last-child { text-align: left !important; }
            .invoice-grid { grid-template-columns: 1fr; gap: 14px; margin-bottom: 18px; }
            .invoice-table { margin-bottom: 18px; }
            .invoice-table th, .invoice-table td { padding: 8px 6px; font-size: 12px; }
            .invoice-totals { float: none; width: 100%; }
            .invoice-footer-block { margin-top: 28px !important; padding-top: 14px !important; }
            .label-page { width: min(4in, 100%); height: auto; min-height: 0; padding: 8px; margin: 0 auto 12px; }
            .label-container { width: 100%; height: auto; min-height: 430px; }
            .label-header img { width: 86px; }
            .label-recipient { padding: 12px; }
            .label-recipient h1 { font-size: 16px; }
            .label-recipient p { font-size: 12.5px; }
            .cod-box, .prepaid-box { font-size: 16px; padding: 8px; }
            .order-strip { flex-direction: column; align-items: flex-start; margin: 16px 0 8px; padding: 10px 12px; gap: 8px; }
            .order-strip-info { flex-wrap: wrap; gap: 6px; }
            .order-strip-title { white-space: normal; line-height: 1.35; }
            .order-strip-links { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
            .order-strip-link { min-height: 34px; display: inline-flex; align-items: center; justify-content: center; text-align: center; }
        }

        /* Print Layout (A4 Sheet) */
        @media print {
            @page { size: A4; margin: 5mm; }
            .print-area, .print-area.mode-labels { display: block; max-width: none; margin: 0; font-size: 0; }
            .invoice-page { width: 100%; height: auto; min-height: 0; margin: 0; border: none; box-shadow: none; display: block; font-size: 14px; }
            .label-page ~ .invoice-page, .invoice-page ~ .invoice-page { page-break-before: always; break-before: page; }
            .invoice-page:not(:last-of-type) { page-break-after: always; break-after: page; }
            .label-page {
                width: 50%; height: 14.3cm; margin: 0; padding: 1mm; border: 0.5px solid #eee; box-shadow: none;
                page-break-inside: avoid; break-inside: avoid; page-break-after: auto;
                display: inline-block; vertical-align: top; font-size: 14px;
            }
            .label-container { width: 100%; height: 100%; border: 2px solid #000; display: flex; flex-direction: column; padding: 0; margin: 0; }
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
            <img src="../assets/images/logo.svg" alt="Driyum" class="desk-logo-mark">
        </div>

        <div class="desk-title-block">
            <h1>Batch shipping</h1>
            <p class="tabular"><?php echo htmlspecialchars($mode_summary); ?></p>
        </div>

        <div class="desk-stats tabular">
            <div class="desk-stat-item">
                <span class="desk-stat-label">Orders</span>
                <span class="desk-stat-value"><?php echo $order_count; ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">COD / Paid</span>
                <span class="desk-stat-value"><?php echo $cod_count; ?> / <?php echo $prepaid_count; ?></span>
            </div>
            <div class="desk-stat-item">
                <span class="desk-stat-label">Batch value</span>
                <span class="desk-stat-value">₹<?php echo number_format($batch_total_value, 0); ?></span>
            </div>
        </div>

        <div class="desk-actions">
            <div class="desk-actions-row">
                <button type="button" id="batch-print-btn" class="action-btn-primary" onclick="DriyumPrint.print({ pdfConfig: batchPdfConfig, noticeContainer: '.desk-actions' })">
                    <span class="btn-icon-slot"><i class="fas fa-print" aria-hidden="true"></i></span>
                    <span>Print</span>
                </button>

                <button type="button" id="batch-pdf-btn" class="action-btn-secondary" onclick="DriyumPrint.downloadPdf(Object.assign({ buttonEl: this, noticeContainer: '.desk-actions' }, batchPdfConfig))">
                    <span class="btn-icon-slot"><i class="fas fa-file-pdf" aria-hidden="true"></i></span>
                    <span>Download PDF</span>
                </button>

                <button type="button" id="batch-share-btn" class="action-btn-share" onclick="DriyumPrint.downloadPdf(Object.assign({ share: true, buttonEl: this, noticeContainer: '.desk-actions' }, batchPdfConfig))" aria-label="Share PDF">
                    <span class="btn-icon-slot"><i class="fas fa-share-alt" aria-hidden="true"></i></span>
                    <span>Share</span>
                </button>
            </div>
        </div>

        <div>
            <p class="desk-section-label">Documents</p>
            <div class="segmented-control" role="tablist" aria-label="Document type">
                <a href="<?php echo htmlspecialchars($filter_url('all'), ENT_QUOTES, 'UTF-8'); ?>" class="seg-btn <?php echo $type === 'all' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $type === 'all' ? 'true' : 'false'; ?>">Both</a>
                <a href="<?php echo htmlspecialchars($filter_url('labels'), ENT_QUOTES, 'UTF-8'); ?>" class="seg-btn <?php echo $type === 'labels' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $type === 'labels' ? 'true' : 'false'; ?>">Labels</a>
                <a href="<?php echo htmlspecialchars($filter_url('invoices'), ENT_QUOTES, 'UTF-8'); ?>" class="seg-btn <?php echo $type === 'invoices' ? 'active' : ''; ?>" role="tab" aria-selected="<?php echo $type === 'invoices' ? 'true' : 'false'; ?>">Invoices</a>
            </div>
        </div>

        <div class="manifest-wrap">
            <div class="manifest-header">
                <span class="desk-section-label" style="margin: 0;">Order queue (<?php echo $order_count; ?>)</span>
                <button type="button" class="manifest-toggle-mob" id="manifest-toggle-btn" aria-expanded="false">
                    <span>Show list</span>
                    <i class="fas fa-chevron-down" style="font-size: 10px;" aria-hidden="true"></i>
                </button>
            </div>
            <div class="manifest-list" id="manifest-list">
                <?php foreach ($prepared_orders as $idx => $entry):
                    $o = $entry['order'];
                    $addr = $entry['address'];
                    $cust_name = trim($addr['name'] ?? ($o['user_name'] ?? 'Guest Customer'));
                    $anchor_id = 'order-doc-' . (int)$o['id'];
                ?>
                <a href="#<?php echo $anchor_id; ?>" class="manifest-item <?php echo $idx === 0 ? 'is-active' : ''; ?>" data-jump-target="<?php echo $anchor_id; ?>">
                    <div class="manifest-item-left">
                        <span class="manifest-dot <?php echo $entry['is_cod'] ? 'is-cod' : 'is-prepaid'; ?>"></span>
                        <div style="min-width: 0;">
                            <div class="manifest-order-num tabular">#<?php echo htmlspecialchars($o['order_number']); ?></div>
                            <div class="manifest-customer"><?php echo htmlspecialchars($cust_name); ?></div>
                        </div>
                    </div>
                    <div class="manifest-item-right tabular">
                        <div class="manifest-amount">₹<?php echo number_format($o['total'], 0); ?></div>
                        <div class="manifest-pay"><?php echo $entry['is_cod'] ? 'COD' : 'Prepaid'; ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>

    <main class="desk-canvas">
        <header class="canvas-header no-print">
            <div class="canvas-meta tabular">
                <span class="canvas-meta-dot"></span>
                <span>Print preview · <?php echo htmlspecialchars($mode_summary); ?></span>
            </div>
            <div class="canvas-shortcuts">
                <span>Print</span><span class="kbd">Ctrl+P</span>
                <span>Cancel PDF</span><span class="kbd">Esc</span>
            </div>
        </header>

        <div class="print-area <?php echo 'mode-' . htmlspecialchars($type); ?>">
        <?php foreach ($prepared_orders as $idx => $entry):
            $order = $entry['order'];
            $address = $entry['address'];
            $items = $entry['items'];
            $anchor_id = 'order-doc-' . (int)$order['id'];
            $cust_display = trim($address['name'] ?? ($order['user_name'] ?? 'Guest Customer'));
            $city_display = trim($address['city'] ?? '');
        ?>
            <?php if ($type !== 'labels'): ?>
            <section class="order-strip no-print" id="<?php echo $anchor_id; ?>">
                <div class="order-strip-info">
                    <span class="order-strip-index tabular"><?php echo ($idx + 1) . ' / ' . $order_count; ?></span>
                    <span class="order-strip-title tabular">#<?php echo htmlspecialchars($order['order_number']); ?> · <?php echo htmlspecialchars($cust_display); ?><?php echo $city_display ? ' · ' . htmlspecialchars($city_display) : ''; ?></span>
                </div>
                <div class="order-strip-links">
                    <a href="generate_label.php?id=<?php echo urlencode($order['order_number']); ?>" target="_blank" class="order-strip-link">Single label</a>
                    <a href="../invoice.php?id=<?php echo urlencode($order['order_number']); ?>" target="_blank" class="order-strip-link">Single invoice</a>
                </div>
            </section>
            <?php endif; ?>

            <!-- Thermal Label -->
            <?php if ($type === 'all' || $type === 'labels'): ?>
            <article class="label-page" <?php echo $type === 'labels' ? 'id="' . $anchor_id . '"' : ''; ?>>
                <div class="label-container">
                    <div class="label-section label-header">
                        <span class="small-text"><img src="../assets/images/logo.svg" alt="logo" width="100"></span>
                        <span class="small-text"></span>
                    </div>
                    <div class="label-recipient" style="border-bottom: 1px solid #000;">
                        <div class="small-text">Deliver To:</div>
                        <h1><?php echo htmlspecialchars($address['name'] ?? 'N/A'); ?></h1>
                        <p>
                            <?php echo htmlspecialchars($address['address'] ?? ''); ?><br>
                            <?php echo htmlspecialchars($address['city'] ?? ''); ?>, <?php echo htmlspecialchars($address['state'] ?? ''); ?> - <?php echo htmlspecialchars($address['zip'] ?? ''); ?><br>
                            <strong style="display: block; margin-top: 5px;">Phone: <?php echo htmlspecialchars($address['phone'] ?? ''); ?></strong>
                        </p>
                    </div>
                    <div class="label-section">
                        <div class="small-text">Ship From:</div>
                        <div style="font-size: 9px; font-weight: bold;">
                            DRIYUM <br>
                            BAGHI MEHTAB SRINAGAR, J&K 190019 <br>
                            PHONE : 9419809801
                        </div>
                    </div>
                    <div class="label-section" style="margin-top: auto; border-bottom: none;">
                        <?php if ($entry['is_cod']): ?>
                            <div class="cod-box">COD: ₹<?php echo number_format($order['total'], 0); ?></div>
                        <?php else: ?>
                            <div class="prepaid-box">PREPAID</div>
                        <?php endif; ?>
                        <div class="barcode-area">
                            <svg class="barcode" data-value="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?>"></svg>
                            <div style="font-size: 12px; font-weight: 900; margin-top: -5px;"><?php echo htmlspecialchars($order['order_number']); ?></div>
                        </div>
                    </div>
                </div>
            </article>
            <?php endif; ?>

            <!-- Invoice -->
            <?php if ($type === 'all' || $type === 'invoices'): ?>
            <div class="invoice-page">
                <div class="invoice-header">
                    <div>
                        <h1 style="margin: 0; font-size: 32px; font-weight: 900; color: #000; letter-spacing: -1px;"><img src="../assets/images/logo.svg" alt="logo" width="100"></h1>
                        <p class="small-text" style="margin-top: 5px; font-size: 10px;">BAGHI MEHTAB SRINAGAR, J&K 190019 • Fssai number : 21025419000871 </p>
                    </div>
                    <div style="text-align: right;">
                        <h2 style="margin: 0; font-size: 24px; font-weight: 900;">TAX INVOICE</h2>
                        <p style="font-size: 14px; font-weight: 700; margin: 5px 0;">#<?php echo htmlspecialchars($order['order_number']); ?></p>
                        <p class="small-text">Date: <?php echo date('Y-m-d', strtotime($order['created_at'])); ?></p>
                    </div>
                </div>

                <div class="invoice-grid">
                    <div>
                        <h3 class="small-text">Billed To:</h3>
                        <p style="font-weight: 900; font-size: 16px;"><?php echo htmlspecialchars($order['user_name'] ?: ($address['name'] ?? 'Guest Customer')); ?></p>
                        <p style="font-size: 13px; color: #64748b;"><?php echo htmlspecialchars($order['user_email'] ?: ($address['email'] ?? '-')); ?></p>
                        <p style="font-size: 13px; color: #64748b;"><?php echo htmlspecialchars($order['user_phone'] ?: ($address['phone'] ?? '-')); ?></p>
                    </div>
                    <div>
                        <h3 class="small-text">Shipped To:</h3>
                        <p style="font-weight: 900; font-size: 16px;"><?php echo htmlspecialchars($address['name'] ?? 'N/A'); ?></p>
                        <p style="font-size: 13px; color: #64748b;"><?php echo htmlspecialchars($address['address'] ?? ''); ?></p>
                        <p style="font-size: 13px; color: #64748b;"><?php echo htmlspecialchars($address['city'] ?? ''); ?>, <?php echo htmlspecialchars($address['state'] ?? ''); ?> - <?php echo htmlspecialchars($address['zip'] ?? ''); ?></p>
                    </div>
                </div>

                <div class="invoice-table-wrap">
                    <table class="invoice-table">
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
                                    <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="small-text">SKU: <?php echo htmlspecialchars($item['sku'] ?: 'N/A'); ?></div>
                                </td>
                                <td style="text-align: center; font-weight: 700;"><?php echo (int)$item['quantity']; ?></td>
                                <td style="text-align: right;">₹<?php echo number_format($item['price'], 2); ?></td>
                                <td style="text-align: right; font-weight: 700;">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="overflow: hidden;">
                    <div class="invoice-totals">
                        <div class="total-row">
                            <span style="color: #64748b;">Subtotal:</span>
                            <span style="font-weight: 700;">₹<?php echo number_format($order['subtotal'], 2); ?></span>
                        </div>
                        <?php if ($order['discount'] > 0): ?>
                        <div class="total-row" style="color: #ef4444;">
                            <span style="font-weight: 700;">Discount:</span>
                            <span style="font-weight: 700;">- ₹<?php echo number_format($order['discount'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="total-row">
                            <span style="color: #64748b;">Shipping:</span>
                            <span style="font-weight: 700;">₹<?php echo number_format($order['shipping_cost'], 2); ?></span>
                        </div>
                        <?php 
                        $tax = $order['total'] - ($order['subtotal'] - $order['discount'] + $order['shipping_cost']);
                        if ($tax > 0): 
                        ?>
                        <div class="total-row">
                            <span style="color: #64748b;">Processing Tax:</span>
                            <span style="font-weight: 700;">₹<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="total-row grand-total">
                            <span>Total:</span>
                            <span>₹<?php echo number_format($order['total'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <div class="invoice-footer-block" style="margin-top: 100px; text-align: center; border-top: 1px solid #f1f5f9; padding-top: 20px;">
                    <p style="font-size: 12px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.1em;">Thank you for snacking with Driyum!</p>
                </div>
            </div>
            <?php endif; ?>

        <?php endforeach; ?>
        </div>
    </main>
</div>

<script>
    const batchPdfConfig = {
        mode: 'batch',
        filename: <?php echo json_encode($batch_filename); ?>,
        noticeContainer: '.desk-actions'
    };

    document.addEventListener('DOMContentLoaded', function() {
        DriyumPrint.initBarcodes('.barcode', {
            format: 'CODE128',
            width: 2,
            height: 50,
            displayValue: false
        });

        if (DriyumPrint.canShareFiles()) {
            const shareBtn = document.getElementById('batch-share-btn');
            if (shareBtn) shareBtn.style.display = 'inline-flex';
        }

        // Mobile queue toggle
        const toggleBtn = document.getElementById('manifest-toggle-btn');
        const manifestList = document.getElementById('manifest-list');
        if (toggleBtn && manifestList) {
            toggleBtn.addEventListener('click', function() {
                const isOpen = manifestList.classList.toggle('is-open');
                toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                toggleBtn.querySelector('span').textContent = isOpen ? 'Hide list' : 'Show list';
            });
        }

        // Smooth scroll to order document + active highlight
        document.querySelectorAll('.manifest-item').forEach(function(link) {
            link.addEventListener('click', function(e) {
                const id = link.getAttribute('data-jump-target');
                const target = id ? document.getElementById(id) : null;
                if (!target) return;
                e.preventDefault();
                document.querySelectorAll('.manifest-item').forEach(function(el) { el.classList.remove('is-active'); });
                link.classList.add('is-active');
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (manifestList && window.innerWidth <= 1120) {
                    manifestList.classList.remove('is-open');
                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-expanded', 'false');
                        toggleBtn.querySelector('span').textContent = 'Show list';
                    }
                }
            });
        });

        // Strip target="_blank" in restricted WebViews on single doc links
        if (DriyumPrint.isLikelyInAppWebView()) {
            document.querySelectorAll('.order-strip-link').forEach(function(a) {
                a.removeAttribute('target');
            });
        }
    });
</script>
</body>
</html>
