<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (empty($_SESSION['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

$conn = get_db_connection();

// Calculate Subtotal and Validate Stock
$subtotal = 0;
$total_qty = 0;
$has_stock_error = false;
$ids_arr = array_keys($_SESSION['cart']);

if (empty($ids_arr)) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
    exit;
}

$ids = implode(',', array_map('intval', $ids_arr));
$products_result = $conn->query("SELECT * FROM products WHERE id IN ($ids)");
$products_data = [];
$items_html = '';

while($row = $products_result->fetch_assoc()) {
    $requested_qty = $_SESSION['cart'][$row['id']];
    $stock = (int)$row['stock'];
    $qty = $requested_qty;
    $stock_warning = '';

    if ($requested_qty > $stock) {
        $qty = $stock;
        $_SESSION['cart'][$row['id']] = $qty; // Auto-adjust to available stock
        if ($qty <= 0) {
            unset($_SESSION['cart'][$row['id']]);
            continue; // Skip item if out of stock
        }
        $stock_warning = '<p class="text-[11px] font-semibold text-amber-600 mt-0.5"><i class="fas fa-circle-exclamation mr-1" aria-hidden="true"></i>Only ' . $stock . ' left</p>';
        $has_stock_error = true;
    }

    $row['quantity'] = $qty;
    $row['line_subtotal'] = $row['price'] * $qty;
    $products_data[$row['id']] = $row;
    $subtotal += $row['line_subtotal'];
    $total_qty += $qty;

    $img_src = htmlspecialchars(get_product_image_url($row['image']), ENT_QUOTES, 'UTF-8');
    $fallback_src = htmlspecialchars(get_url('assets/images/placeholder.png'), ENT_QUOTES, 'UTF-8');
    $safe_name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');

    // Generate HTML for each item
    $items_html .= '
    <div class="flex gap-3.5 items-center py-3 first:pt-0 last:pb-0">
        <div class="w-14 h-14 bg-slate-50 rounded-xl border border-slate-200/70 p-1 flex-shrink-0 overflow-hidden">
            <img src="' . $img_src . '" loading="lazy" decoding="async" width="56" height="56" onerror="this.src=\'' . $fallback_src . '\'" class="w-full h-full object-contain rounded-lg" alt="' . $safe_name . '">
        </div>
        <div class="flex-1 min-w-0">
            <h4 class="font-heading font-semibold text-xs sm:text-sm text-slate-900 truncate">' . $safe_name . '</h4>
            <div class="flex items-center gap-2 mt-1.5">
                <div class="inline-flex items-center bg-slate-50 rounded-lg border border-slate-200/80 overflow-hidden">
                    <button type="button" onclick="updateCheckoutQty(' . (int)$row['id'] . ', ' . ($qty - 1) . ')" class="w-6 h-6 flex items-center justify-center text-xs text-slate-500 hover:bg-slate-200/70 hover:text-slate-900 transition-colors cursor-pointer" aria-label="Decrease quantity">-</button>
                    <span class="text-xs font-bold text-slate-800 w-6 text-center tabular-nums">' . (int)$qty . '</span>
                    <button type="button" onclick="updateCheckoutQty(' . (int)$row['id'] . ', ' . ($qty + 1) . ')" class="w-6 h-6 flex items-center justify-center text-xs text-slate-500 hover:bg-slate-200/70 hover:text-slate-900 transition-colors cursor-pointer" aria-label="Increase quantity">+</button>
                </div>
                <span class="text-[11px] text-slate-400 tabular-nums">@ ₹' . number_format((float)$row['price']) . '</span>
            </div>
            ' . $stock_warning . '
        </div>
        <div class="text-right shrink-0">
            <span class="font-heading font-bold text-slate-900 text-sm block tabular-nums">₹' . number_format((float)$row['line_subtotal']) . '</span>
            <button type="button" onclick="updateCheckoutQty(' . (int)$row['id'] . ', 0)" class="text-[11px] font-medium text-rose-500 hover:text-rose-700 mt-0.5 cursor-pointer">Remove</button>
        </div>
    </div>';
}

// Coupon Logic
$coupon_discount = 0;
$coupon_code = '';
if (isset($_SESSION['coupon'])) {
    $coupon_val = validate_coupon($_SESSION['coupon']['code'], $subtotal);
    if ($coupon_val['valid']) {
        $coupon_discount = $coupon_val['discount'];
        $coupon_code = $_SESSION['coupon']['code'];
        $_SESSION['coupon']['discount'] = $coupon_discount;
    } else {
        unset($_SESSION['coupon']);
    }
}

// Affiliate Logic
$affiliate_discount = 0;
$affiliate_code = '';
if (isset($_SESSION['affiliate'])) {
    $aff_data = $_SESSION['affiliate'];
    $affiliate_code = $aff_data['code'];
    $affiliate_discount = floor($subtotal * ($aff_data['discount'] / 100));
}

// Shipping
sync_shipping_cost($subtotal);
$shipping = $_SESSION['shipping_cost'] ?? 0;

// Totals Calculation (matching checkout.php central logic)
$tax_perc = (float)get_setting('tax_percentage', 5);
$tax_rate = $tax_perc / 100;

$total_discount = $coupon_discount + $affiliate_discount;
$taxable_amount = max(0, $subtotal - $total_discount + $shipping);
$tax = ceil($taxable_amount * $tax_rate);
$total = ($subtotal - $total_discount) + $shipping + $tax;

echo json_encode([
    'success' => true,
    'data' => [
        'subtotal' => $subtotal,
        'coupon_discount' => $coupon_discount,
        'coupon_code' => $coupon_code,
        'affiliate_discount' => $affiliate_discount,
        'affiliate_code' => $affiliate_code,
        'shipping' => $shipping,
        'shipping_method_id' => $_SESSION['shipping_method_id'] ?? 0,
        'tax' => $tax,
        'tax_perc' => $tax_perc,
        'total' => $total,
        'total_qty' => $total_qty,
        'items_html' => $items_html,
        'has_stock_error' => $has_stock_error,
        'stock_message' => $has_stock_error ? 'Some items have limited stock. We have adjusted your cart.' : ''
    ]
]);


