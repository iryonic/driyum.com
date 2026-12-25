<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/checkout_validation.php';

// If cart is empty, redirect
if (empty($_SESSION['cart'])) {
    // Attempt to restore from snapshot (Post-payment recovery)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['cart_snapshot'])) {
        $snapshot = json_decode($_POST['cart_snapshot'], true);
        if ($snapshot && !empty($snapshot['cart'])) {
            $_SESSION['cart'] = $snapshot['cart'];
            if (isset($snapshot['coupon'])) $_SESSION['coupon'] = $snapshot['coupon'];
            if (isset($snapshot['affiliate'])) $_SESSION['affiliate'] = $snapshot['affiliate'];
            if (isset($snapshot['shipping_cost'])) $_SESSION['shipping_cost'] = $snapshot['shipping_cost'];
            if (isset($snapshot['shipping_method_id'])) $_SESSION['shipping_method_id'] = $snapshot['shipping_method_id'];
        } else {
            header("Location: " . get_url('shop.php'));
            exit;
        }
    } else {
        header("Location: " . get_url('shop.php'));
        exit;
    }
}

// Optional Guest Checkout Logic
if (isset($_GET['mode']) && $_GET['mode'] === 'guest') {
    $_SESSION['checkout_mode'] = 'guest';
}

// If user is not logged in and not explicitly in guest mode via URL, 
// and not submitting an order, reset choice to force choice modal.
if (!is_logged_in() && !isset($_GET['mode']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    unset($_SESSION['checkout_mode']);
}

// Require Login or Choice
$show_choice_modal = !is_logged_in() && !isset($_SESSION['checkout_mode']);
// require_login(); // Removed for Guest Checkout

$conn = get_db_connection();
$error = "";
$field_errors = [];

// Calculate Totals and Filter Cart
$subtotal = 0;
$cart_keys = array_keys($_SESSION['cart']);

if (!empty($cart_keys)) {
    // Secure against SQL Injection by using prepared statements with ? placeholders
    $placeholders = implode(',', array_fill(0, count($cart_keys), '?'));
    $sql = "SELECT * FROM products WHERE id IN ($placeholders)";
    $products_data_raw = fetch_all($sql, array_values($cart_keys));
    
    $products_data = [];
    $valid_pids = [];
    
    foreach ($products_data_raw as $row) {
        $products_data[$row['id']] = $row;
        $subtotal += $row['price'] * $_SESSION['cart'][$row['id']];
        $valid_pids[] = $row['id'];
    }

    // Remove invalid products from cart to prevent crashes later
    foreach ($_SESSION['cart'] as $pid => $qty) {
        if (!in_array($pid, $valid_pids)) {
            unset($_SESSION['cart'][$pid]);
        }
    }

    // Re-check if cart is now empty
    if (empty($_SESSION['cart'])) {
        header("Location: " . get_url('shop.php'));
        exit;
    }
} else {
    header("Location: " . get_url('shop.php'));
    exit;
}

// Coupon Logic
$coupon_discount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon_val = validate_coupon($_SESSION['coupon']['code'], $subtotal);
    if ($coupon_val['valid']) {
        $coupon_discount = $coupon_val['discount'];
        $_SESSION['coupon']['discount'] = $coupon_discount; // Update discounted amount
    } else {
        unset($_SESSION['coupon']);
        $error = "Coupon removed: " . $coupon_val['message'];
    }
}

// Affiliate Logic
$affiliate_discount = 0;
$affiliate_id = null;
$affiliate_commission = 0;

if (isset($_SESSION['affiliate'])) {
    $aff_data = $_SESSION['affiliate'];
    $affiliate_id = $aff_data['id'];
    
    // Calculate 10% discount on subtotal
    $affiliate_discount = floor($subtotal * ($aff_data['discount'] / 100));
    
    // Calculate 10% commission on (subtotal - discount)
    // Commission is based on final sale price of items, usually excluding shipping/tax
    // For simplicity, commission is calculated on the discounted subtotal
    $discounted_subtotal = $subtotal - $affiliate_discount - $coupon_discount; // Stack with coupon if any
    $affiliate_commission = floor(max(0, $discounted_subtotal) * ($aff_data['commission'] / 100));
}

// Zip persistence
$zip = $_POST['zip'] ?? $_SESSION['shipping_zip'] ?? '';

$shipping = $_SESSION['shipping_cost'] ?? 0;
$shipping_method_id = $_SESSION['shipping_method_id'] ?? 0;

// Centralized Calculation Logic
function calculate_order_totals($subtotal, $discount, $aff_discount, $shipping) {
    $tax_perc = (float)get_setting('tax_percentage', 5);
    $tax_rate = $tax_perc / 100;
    
    $total_discount = $discount + $aff_discount;
    $taxable_amount = max(0, $subtotal - $total_discount + $shipping);
    $tax = ceil($taxable_amount * $tax_rate);
    $total = ($subtotal - $total_discount) + $shipping + $tax;
    return ['tax' => $tax, 'total' => $total, 'tax_rate' => $tax_perc];
}

$totals = calculate_order_totals($subtotal, $coupon_discount, $affiliate_discount, $shipping);
$tax = $totals['tax'];
$total = $totals['total'];
$tax_perc = $totals['tax_rate'];

// Magic Checkout: Fetch Saved Data
$user_id = is_logged_in() ? $_SESSION['user_id'] : null;
$user_data = $user_id ? fetch_one("SELECT * FROM users WHERE id = ?", [$user_id]) : null;
$saved_address = is_logged_in() ? get_user_default_address($user_id) : null;

// Form pre-fill logic
$form = [
    'email' => $user_data['email'] ?? '',
    'phone' => '',
    'first_name' => '',
    'last_name' => '',
    'address' => '',
    'city' => '',
    'state' => '',
    'zip' => $zip
];

if (!empty($_SESSION['checkout_guest_form']) && is_array($_SESSION['checkout_guest_form'])) {
    foreach (array_keys($form) as $fk) {
        if (!empty($_SESSION['checkout_guest_form'][$fk])) {
            $form[$fk] = $_SESSION['checkout_guest_form'][$fk];
        }
    }
    if (empty($zip) && !empty($form['zip'])) {
        $zip = $form['zip'];
    }
}

if ($saved_address) {
    $name_parts = explode(' ', $saved_address['name'], 2);
    $form['first_name'] = $name_parts[0] ?? '';
    $form['last_name'] = $name_parts[1] ?? '';
    $form['phone'] = $saved_address['phone'];
    $form['address'] = $saved_address['address_line1'];
    $form['city'] = $saved_address['city'];
    $form['state'] = $saved_address['state'];
    if (empty($zip)) {
        $zip = $saved_address['pincode'];
        $form['zip'] = $zip;
    }
}

// Override with POST data if validation failed previously
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['email'] = sanitize_input($_POST['email'] ?? $form['email']);
    $form['phone'] = sanitize_input($_POST['phone'] ?? $form['phone']);
    $form['first_name'] = sanitize_input($_POST['first_name'] ?? $form['first_name']);
    $form['last_name'] = sanitize_input($_POST['last_name'] ?? $form['last_name']);
    $form['address'] = sanitize_input($_POST['address'] ?? $form['address']);
    $form['city'] = sanitize_input($_POST['city'] ?? $form['city']);
    $form['state'] = sanitize_input($_POST['state'] ?? $form['state']);
    $form['zip'] = sanitize_input($_POST['zip'] ?? $form['zip']);
}

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    try {
        $conn->begin_transaction();

        $user_id = is_logged_in() ? $_SESSION['user_id'] : null;
        $method = $_POST['payment_method'] ?? 'cod';

        // Validate Payment Method Status
        if ($method === 'cod' && get_setting('payment_cod_enabled', 'on') !== 'on') {
            throw new Exception("Cash on Delivery is currently disabled. Please choose another method.");
        }
        if ($method === 'razorpay' && get_setting('payment_online_enabled', 'on') !== 'on') {
            throw new Exception("Online payment is currently disabled. Please choose another method.");
        }

        $status = 'pending';
        $order_number = 'ORD-' . strtoupper(uniqid());

        // Server-side Shipping Validation
        $ship_val = driyum_validate_shipping_data($_POST);
        if (!$ship_val['valid']) {
            $field_errors = $ship_val['errors'];
            throw new Exception($ship_val['summary_error'] ?: 'Please check your shipping address details.');
        }
        $clean_ship = $ship_val['clean'];

        // Prepare Shipping Details
        $first_name = sanitize_input($clean_ship['first_name']);
        $last_name = sanitize_input($clean_ship['last_name']);
        $email = sanitize_input($clean_ship['email']);
        $phone = sanitize_input($clean_ship['phone']);
        $address = sanitize_input($clean_ship['address']);
        $city = sanitize_input($clean_ship['city']);
        $state = sanitize_input($clean_ship['state']);
        $zip_code = sanitize_input($clean_ship['zip']);

        $shipping_details = json_encode([
            'name' => $first_name . ' ' . $last_name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'zip' => $zip_code
        ]);

        // Magic Checkout: Save Address for logged in users
        if ($user_id) {
            save_user_address($user_id, [
                'name' => $first_name . ' ' . $last_name,
                'phone' => $phone,
                'address_line1' => $address,
                'address_line2' => '',
                'city' => $city,
                'state' => $state,
                'pincode' => $zip_code
            ]);
        }

        // Final Coupon Re-validation before order
        $final_coupon_discount = 0;
        if (isset($_SESSION['coupon'])) {
            $coupon_id = $_SESSION['coupon']['id'];
            $coupon_val = validate_coupon($_SESSION['coupon']['code'], $subtotal);
            if ($coupon_val['valid']) {
                $final_coupon_discount = $coupon_val['discount'];
            } else {
                throw new Exception("Coupon is no longer valid: " . $coupon_val['message']);
            }
        }
        
        // Re-calculate Affiliate in POST
        $final_affiliate_discount = 0;
        $final_affiliate_commission = 0;
        $final_affiliate_id = null;
        
        if (isset($_SESSION['affiliate'])) {
            $aff_data = $_SESSION['affiliate'];
            $final_affiliate_id = $aff_data['id'];
            $final_affiliate_discount = floor($subtotal * ($aff_data['discount'] / 100));
            
            $d_subtotal = $subtotal - $final_affiliate_discount - $final_coupon_discount;
            $final_affiliate_commission = floor(max(0, $d_subtotal) * ($aff_data['commission'] / 100));
            
            // Update Affiliate Total Earnings (Pending until order completed ideally, but simplest is tracking it now or via status changes)
            // For now, let's just record it in the order.
            if ($final_affiliate_id) {
                $stmt_aff = $conn->prepare("UPDATE affiliates SET total_earnings = total_earnings + ? WHERE id = ?");
                $stmt_aff->bind_param("di", $final_affiliate_commission, $final_affiliate_id);
                $stmt_aff->execute();
            }
        }

        $shipping = (float)($_POST['shipping_cost'] ?? 0);
        $shipping_method_id = $_POST['shipping_method_id'] ?? null;
        
        // Recalculate everything on server to prevent tampering
        $final_totals = calculate_order_totals($subtotal, $final_coupon_discount, $final_affiliate_discount, $shipping);
        $tax = $final_totals['tax'];
        $total = $final_totals['total'];
        
        // Persist zip to session for convenience
        $_SESSION['shipping_zip'] = sanitize_input($_POST['zip']);
        $_SESSION['shipping_cost'] = $shipping;
        $_SESSION['shipping_method_id'] = $shipping_method_id;

        $razorpay_payment_id = sanitize_input($_POST['razorpay_payment_id'] ?? null);
        $payment_status = ($method === 'razorpay') ? 'paid' : 'pending';
        
        // Final Total Discount for DB
        $total_discount_db = $final_coupon_discount + $final_affiliate_discount;

        $existing_order_id = $_POST['existing_order_id'] ?? null;
        $already_finalized = false;
        if ($existing_order_id) {
            $existing_check = fetch_one("SELECT order_status, payment_status, order_number FROM orders WHERE id = ?", [$existing_order_id]);
            if ($existing_check && $existing_check['payment_status'] === 'paid' && $existing_check['order_status'] !== 'pending_payment') {
                $already_finalized = true;
            }
            // Update Existing Draft Order
            $stmt = $conn->prepare("UPDATE orders SET razorpay_payment_id = ?, payment_status = ?, order_status = ?, created_at = CURRENT_TIMESTAMP WHERE id = ?");
            $paid_status = 'paid';
            $pending_status = 'pending';
            $stmt->bind_param("sssi", $razorpay_payment_id, $paid_status, $pending_status, $existing_order_id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to update order: " . $stmt->error);
            }
            $order_id = $existing_order_id;
            
            // Re-fetch order number for redirect
            $order_info = fetch_one("SELECT order_number FROM orders WHERE id = ?", [$order_id]);
            $order_number = $order_info['order_number'];
        } else {
            // Insert New Order (COD or fallback)
            $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, affiliate_id, subtotal, discount, affiliate_commission, shipping_cost, total, payment_method, order_status, shipping_address, shipping_method_id, razorpay_payment_id, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("siidddddsssiss", $order_number, $user_id, $final_affiliate_id, $subtotal, $total_discount_db, $final_affiliate_commission, $shipping, $total, $method, $status, $shipping_details, $shipping_method_id, $razorpay_payment_id, $payment_status);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to insert order: " . $stmt->error);
            }
            $order_id = $stmt->insert_id;

            // Insert Order Items (Only for New Orders)
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($_SESSION['cart'] as $pid => $qty) {
                if (!isset($products_data[$pid])) continue; // Skip deleted items
                $price = $products_data[$pid]['price'];
                $line_subtotal = $price * $qty;
                $stmt_item->bind_param("iiidd", $order_id, $pid, $qty, $price, $line_subtotal);
                $stmt_item->execute();
            }
        }

        // Notify Admin of New Order
        create_admin_notification(
            "New Order #$order_number received from " . ($user_id ? $user_data['name'] : 'Guest') . " - ₹" . number_format($total, 2),
            "order",
            "orders.php?id=$order_id"
        );

        // Update product stock with race condition prevention
        if (!$already_finalized) {
            $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            foreach ($_SESSION['cart'] as $pid => $qty) {
                if (!isset($products_data[$pid])) continue;
                $qty_int = (int)$qty;
                $pid_int = (int)$pid;
                $stmt_stock->bind_param("iii", $qty_int, $pid_int, $qty_int);
                $stmt_stock->execute();
                if ($stmt_stock->affected_rows === 0) {
                    $p_name = $products_data[$pid]['name'] ?? "Product #$pid";
                    throw new Exception("Sorry, '$p_name' is sold out or insufficient quantity is available.");
                }
            }
        }

        // Update Coupon Usage
        if (isset($_SESSION['coupon']) && !empty($coupon_id)) {
            $stmt_cpn = $conn->prepare("UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?");
            $stmt_cpn->bind_param("i", $coupon_id);
            $stmt_cpn->execute();
        }

        // Add to Status History
        $sql_hist = "INSERT INTO order_status_history (order_id, status, notes) VALUES (?, 'pending', 'Order placed successfully')";
        execute_query($sql_hist, [$order_id]);

        $conn->commit();
        
        // Send Order Confirmation Email (non-blocking try-catch to protect user order flow)
        try {
            send_order_confirmation($order_id);
        } catch (Throwable $mail_err) {
            error_log("Order confirmation email failed for order #$order_id: " . $mail_err->getMessage());
        }

        // Success - Clear Cart and Coupon and Redirect
        if (is_logged_in()) {
            clear_abandoned_cart($_SESSION['user_id']);
        }
        unset($_SESSION['cart']);
        unset($_SESSION['coupon']);
        unset($_SESSION['checkout_guest_form']);
        unset($_SESSION['last_payment_issue']);
        header("Location: order-success.php?id=" . $order_id . "&num=" . $order_number);
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $error = "Order failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Secure Checkout';
    $load_swiper = false;
    $load_gsap = false;
    $load_storefront_js = false;
    $load_chunky_css = $show_choice_modal;
    $minimal_fonts = true;
    $preconnect_razorpay = true;
    include 'includes/head.php';
    ?>
    <style>
        .checkout-step { display: none; }
        .checkout-step.active { display: block; }
        .payment-radio:focus-visible + .payment-card {
            outline: 2px solid #004F42;
            outline-offset: 2px;
        }
        .payment-radio:checked + .payment-card {
            border-color: #004F42;
            background-color: #f3faf6;
            box-shadow: 0 2px 8px rgba(0, 79, 66, 0.07), 0 0 0 1px #004F42;
        }
        .payment-radio:checked + .payment-card .pay-icon-box {
            background-color: #004F42;
            border-color: #004F42;
            color: #19DC7E;
            transform: scale(1.04);
        }
        .payment-radio:checked + .payment-card .pay-radio-ring {
            border-color: #004F42;
        }
        .payment-radio:checked + .payment-card .check-dot {
            opacity: 1;
            transform: scale(1);
        }
        .check-dot {
            opacity: 0;
            transform: scale(0);
            transition: opacity 0.18s ease, transform 0.18s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .anim-slide { animation: slideIn 0.25s ease-out forwards; }
    </style>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased min-h-screen">

    <!-- Minimal Secure Header -->
    <header class="bg-white border-b border-slate-200/80 sticky top-0 z-50">
        <div class="container mx-auto px-4 lg:px-8 h-16 sm:h-18 flex items-center justify-between gap-4 max-w-6xl">
            <div class="flex items-center gap-4">
                <a href="<?php echo get_url('cart'); ?>"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-[#004F42] transition-colors">
                    <i class="fas fa-arrow-left text-[11px]" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Back to Bag</span>
                </a>
                <span class="hidden sm:inline-block h-4 w-px bg-slate-200"></span>
                <a href="<?php echo get_url(''); ?>" class="flex items-center" aria-label="Driyum Home">
                    <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="w-20">
                </a>
            </div>
            <div class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50/80 border border-emerald-200/80 text-[#004F42] text-xs font-semibold">
                <i class="fas fa-shield-halved text-[11px] text-[#004F42]" aria-hidden="true"></i>
                <span class="hidden sm:inline">Secure 256-bit SSL Checkout</span>
                <span class="sm:hidden">Secure Checkout</span>
            </div>
        </div>
    </header>

    <?php $initial_item_count = array_sum(array_map('intval', $_SESSION['cart'] ?? [])); ?>

    <main class="container mx-auto px-4 lg:px-8 py-6 sm:py-10 max-w-6xl">

        <!-- Mobile Quick Summary Strip -->
        <div class="lg:hidden mb-5">
            <a href="#checkout-summary-card"
               class="flex items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/80 px-4 py-3.5 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-[#004F42] text-[#19DC7E] flex items-center justify-center text-xs">
                        <i class="fas fa-bag-shopping" aria-hidden="true"></i>
                    </span>
                    <div>
                        <div class="text-xs font-heading font-bold text-slate-900">Order Summary</div>
                        <div class="text-[11px] text-slate-500 tabular-nums">
                            <span id="mobile-count-mirror"><?php echo (int)$initial_item_count; ?></span> <?php echo $initial_item_count === 1 ? 'item' : 'items'; ?> &bull; View bag or coupon
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span id="mobile-total-mirror" class="font-heading font-bold text-base text-[#004F42] tabular-nums">₹<?php echo number_format((float)$total); ?></span>
                    <i class="fas fa-chevron-down text-[10px] text-slate-400" aria-hidden="true"></i>
                </div>
            </a>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-rose-50 border border-rose-200/80 text-rose-700 rounded-2xl flex items-center gap-3 text-xs sm:text-sm font-semibold anim-slide">
                <i class="fas fa-circle-exclamation text-rose-600 text-base shrink-0" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">

            <!-- LEFT: CHECKOUT FLOW -->
            <div class="w-full lg:flex-1 min-w-0">

                <!-- 2-Step Checkout Progress Bar -->
                <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3.5 sm:px-6 mb-6 shadow-sm flex items-center justify-between gap-3">
                    <button type="button" onclick="goToStep(1)" class="flex items-center gap-2.5 text-left cursor-pointer" id="indicator-1">
                        <span class="step-badge w-8 h-8 rounded-lg bg-[#004F42] text-[#19DC7E] flex items-center justify-center text-xs font-bold tabular-nums">1</span>
                        <div>
                            <div class="step-label font-heading font-bold text-xs sm:text-sm text-slate-900">Shipping & Delivery</div>
                            <div class="text-[11px] text-slate-400 hidden sm:block">Contact & address details</div>
                        </div>
                    </button>

                    <div class="h-0.5 flex-1 max-w-[80px] bg-slate-200 rounded-full transition-colors" id="line-1"></div>

                    <button type="button" onclick="goToStep(2)" class="flex items-center gap-2.5 text-left cursor-pointer" id="indicator-2">
                        <span class="step-badge w-8 h-8 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center text-xs font-bold tabular-nums transition-colors">2</span>
                        <div>
                            <div class="step-label font-heading font-bold text-xs sm:text-sm text-slate-400 transition-colors">Payment & Confirm</div>
                            <div class="text-[11px] text-slate-400 hidden sm:block">UPI, card or Cash on Delivery</div>
                        </div>
                    </button>
                </div>

                <form method="POST" id="checkout-form">
                    <input type="hidden" name="place_order" value="1">
                    <input type="hidden" name="cart_snapshot" value='<?php echo htmlspecialchars(json_encode([
                        "cart" => $_SESSION["cart"],
                        "coupon" => $_SESSION["coupon"] ?? null,
                        "affiliate" => $_SESSION["affiliate"] ?? null,
                        "shipping_cost" => $_SESSION["shipping_cost"] ?? 0,
                        "shipping_method_id" => $_SESSION["shipping_method_id"] ?? 0
                    ]), ENT_QUOTES, "UTF-8"); ?>'>

                    <!-- STEP 1: SHIPPING -->
                    <div id="step-1" class="checkout-step active anim-slide">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-8 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-5 mb-6 border-b border-slate-100">
                                <div>
                                    <h3 class="text-xl font-heading font-bold text-slate-900">Shipping Address</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Complete contact and delivery details for courier dispatch.</p>
                                </div>
                                <?php if ($saved_address): ?>
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-[11px] font-semibold text-[#004F42]">
                                        <i class="fas fa-bookmark mr-1 text-[10px]" aria-hidden="true"></i>Saved address loaded
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div id="step1-validation-banner" class="hidden mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-700 text-xs font-semibold flex items-center gap-2.5" role="alert">
                                <i class="fas fa-circle-exclamation text-rose-600 shrink-0" aria-hidden="true"></i>
                                <span id="step1-validation-banner-text">Please fix the highlighted shipping fields below before continuing.</span>
                            </div>

                            <!-- Group 1: Contact Details -->
                            <div class="space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-700 flex items-center gap-2">
                                        <i class="fas fa-envelope text-[#004F42] text-[11px]" aria-hidden="true"></i>
                                        <span>1. Contact Details</span>
                                    </span>
                                    <span class="text-[11px] text-slate-400">For invoice &amp; live delivery SMS</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="checkout-email" class="block text-xs font-semibold text-slate-600 mb-1.5">Email address <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-email" type="email" name="email" required autocomplete="email" maxlength="150" placeholder="you@example.com" value="<?php echo htmlspecialchars($form['email']); ?>" data-field="email" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-email" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-email" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div>
                                        <label for="checkout-phone" class="block text-xs font-semibold text-slate-600 mb-1.5">Mobile number <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-phone" type="tel" name="phone" required autocomplete="tel" inputmode="tel" maxlength="16" placeholder="+91 98765 43210" value="<?php echo htmlspecialchars($form['phone']); ?>" data-field="phone" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all tabular-nums">
                                            <span id="valid-phone" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 mt-1">10-digit Indian mobile number (with or without +91)</p>
                                        <p id="err-phone" class="hidden text-xs font-medium text-rose-600 mt-1" role="alert"></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Group 2: Delivery Destination -->
                            <div class="mt-6 pt-6 border-t border-slate-100 space-y-4">
                                <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <i class="fas fa-location-dot text-[#004F42] text-[11px]" aria-hidden="true"></i>
                                    <span>2. Delivery Destination</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="checkout-first-name" class="block text-xs font-semibold text-slate-600 mb-1.5">First name <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-first-name" type="text" name="first_name" required autocomplete="given-name" maxlength="60" placeholder="First name" value="<?php echo htmlspecialchars($form['first_name']); ?>" data-field="first_name" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-first_name" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-first_name" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div>
                                        <label for="checkout-last-name" class="block text-xs font-semibold text-slate-600 mb-1.5">Last name <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-last-name" type="text" name="last_name" required autocomplete="family-name" maxlength="60" placeholder="Last name" value="<?php echo htmlspecialchars($form['last_name']); ?>" data-field="last_name" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-last_name" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-last_name" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="checkout-address" class="block text-xs font-semibold text-slate-600 mb-1.5">Street address, flat/house no. &amp; landmark <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-address" type="text" name="address" required autocomplete="street-address" maxlength="250" placeholder="e.g. House 14, Lane 3, Near Dal Gate" value="<?php echo htmlspecialchars($form['address']); ?>" data-field="address" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-address" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-address" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div>
                                        <label for="checkout-city" class="block text-xs font-semibold text-slate-600 mb-1.5">City / Town <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-city" type="text" name="city" required autocomplete="address-level2" maxlength="80" placeholder="e.g. Srinagar" value="<?php echo htmlspecialchars($form['city']); ?>" data-field="city" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-city" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-city" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div>
                                        <label for="checkout-state" class="block text-xs font-semibold text-slate-600 mb-1.5">State / UT <span class="text-[#004F42]">*</span></label>
                                        <div class="relative">
                                            <input id="checkout-state" type="text" name="state" required list="indian-states-list" autocomplete="address-level1" maxlength="80" placeholder="Select or type State / UT" value="<?php echo htmlspecialchars($form['state']); ?>" data-field="state" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                            <span id="valid-state" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <datalist id="indian-states-list">
                                            <?php foreach (driyum_indian_states_list() as $st_opt): ?>
                                                <option value="<?php echo htmlspecialchars($st_opt); ?>"></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                        <p id="err-state" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <label for="zip_input" class="block text-xs font-semibold text-slate-600">
                                                6-digit PIN code <span class="text-[#004F42]">*</span>
                                            </label>
                                            <span id="pin-service-status" class="text-[11px] font-semibold"></span>
                                        </div>
                                        <div class="relative sm:max-w-xs">
                                            <input type="text" name="zip" id="zip_input" required autocomplete="postal-code" inputmode="numeric" placeholder="190001" value="<?php echo htmlspecialchars($form['zip']); ?>" maxlength="6" data-field="zip" class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 pr-9 text-sm font-semibold text-slate-900 placeholder:text-slate-400 outline-none transition-all tabular-nums">
                                            <span id="valid-zip" class="hidden pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
                                        </div>
                                        <p id="err-zip" class="hidden text-xs font-medium text-rose-600 mt-1.5" role="alert"></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Group 3: Delivery Method -->
                            <div class="mt-6 pt-6 border-t border-slate-100 space-y-3" id="shipping-methods-container">
                                <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
                                    <i class="fas fa-truck-fast text-[#004F42] text-[11px]" aria-hidden="true"></i>
                                    <span>3. Delivery Method</span>
                                </div>
                                <div id="shipping-methods-list" class="space-y-2.5">
                                    <div class="p-3.5 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500 flex items-center gap-2.5">
                                        <i class="fas fa-circle-info text-slate-400 shrink-0" aria-hidden="true"></i>
                                        <span>Enter your 6-digit PIN code above to check courier availability and delivery rates.</span>
                                    </div>
                                </div>
                                <input type="hidden" name="shipping_method_id" id="shipping_method_id_input" value="<?php echo htmlspecialchars((string)$shipping_method_id); ?>">
                                <input type="hidden" name="shipping_cost" id="shipping_cost_input" value="<?php echo htmlspecialchars((string)$shipping); ?>">
                                <input type="hidden" name="tax" id="tax_input" value="<?php echo htmlspecialchars((string)$tax); ?>">
                            </div>

                            <div class="mt-8 pt-6 border-t border-slate-100 flex justify-end">
                                <button type="button" onclick="goToStep(2)" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer">
                                    <span>Continue to Payment</span>
                                    <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 2: PAYMENT -->
                    <div id="step-2" class="checkout-step anim-slide">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-8 shadow-sm space-y-5">
                            <div class="flex items-start justify-between gap-3 pb-5 border-b border-slate-100">
                                <div>
                                    <h3 class="text-xl font-heading font-bold text-slate-900">Payment Method</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">One last tap before we start packing your Driyum crunch.</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/70 text-[11px] font-semibold text-[#004F42] shrink-0">
                                    <i class="fas fa-lock text-[10px]" aria-hidden="true"></i>
                                    <span>Encrypted</span>
                                </span>
                            </div>

                            <!-- Compact Address Confirmation Strip -->
                            <div id="step2-address-preview" class="p-3.5 sm:p-4 rounded-xl bg-[#f6f7f5] border border-slate-200/80 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 border border-emerald-200/70 text-[#004F42] flex items-center justify-center shrink-0">
                                        <i class="fas fa-location-dot text-xs" aria-hidden="true"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-medium text-slate-400">Delivering to</div>
                                        <div class="text-xs font-semibold text-slate-900 truncate" id="preview-ship-name">Recipient</div>
                                        <div class="text-xs text-slate-500 truncate" id="preview-ship-line">Address summary</div>
                                    </div>
                                </div>
                                <button type="button" onclick="goToStep(1)" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 text-xs font-semibold text-[#004F42] transition-colors shrink-0 cursor-pointer">Edit</button>
                            </div>

                            <?php
                            $cod_enabled = get_setting('payment_cod_enabled', 'on') === 'on';
                            $online_enabled = get_setting('payment_online_enabled', 'on') === 'on';
                            $retry_method = strtolower(trim((string)($_GET['retry_method'] ?? '')));
                            $default_method = $cod_enabled ? 'cod' : ($online_enabled ? 'razorpay' : '');
                            if ($retry_method === 'razorpay' && $online_enabled) {
                                $default_method = 'razorpay';
                            } elseif ($retry_method === 'cod' && $cod_enabled) {
                                $default_method = 'cod';
                            }

                            if (!$cod_enabled && !$online_enabled): ?>
                                <div class="p-6 bg-rose-50 rounded-2xl border border-rose-200/80 text-center space-y-2">
                                    <div class="w-11 h-11 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                                        <i class="fas fa-triangle-exclamation text-lg" aria-hidden="true"></i>
                                    </div>
                                    <h4 class="font-heading font-bold text-slate-900 text-base">No payment methods available</h4>
                                    <p class="text-xs text-slate-600">Please contact support or try again shortly.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <?php if ($online_enabled): ?>
                                    <div class="relative">
                                        <input type="radio" name="payment_method" value="razorpay" id="pay-razorpay" <?php echo $default_method === 'razorpay' ? 'checked' : ''; ?> class="sr-only payment-radio">
                                        <label for="pay-razorpay" class="payment-card border border-slate-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3.5 sm:gap-4 cursor-pointer transition-[border-color,background-color,box-shadow] duration-200 hover:border-[#004F42]/50">
                                            <div class="pay-icon-box w-11 h-11 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-center text-slate-600 shrink-0 transition-[background-color,border-color,color,transform] duration-200">
                                                <i class="fas fa-credit-card text-base" aria-hidden="true"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <h4 class="font-heading font-bold text-slate-900 text-sm sm:text-base">Pay Online</h4>
                                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/70 text-[#004F42] text-[10px] font-semibold">Instant</span>
                                                </div>
                                                <p class="text-xs text-slate-500 mt-0.5">Pay smoothly with UPI, debit/credit cards, or NetBanking.</p>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
                                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200/90 text-[10px] font-semibold text-slate-600">UPI / QR</span>
                                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200/90 text-[10px] font-semibold text-slate-600">GPay &bull; PhonePe</span>
                                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200/90 text-[10px] font-semibold text-slate-600">Cards</span>
                                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200/90 text-[10px] font-semibold text-slate-600">NetBanking</span>
                                                </div>
                                            </div>
                                            <div class="pay-radio-ring w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 mt-0.5 transition-colors">
                                                <div class="w-2.5 h-2.5 bg-[#004F42] rounded-full check-dot"></div>
                                            </div>
                                        </label>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($cod_enabled): ?>
                                    <div class="relative">
                                        <input type="radio" name="payment_method" value="cod" id="pay-cod" <?php echo $default_method === 'cod' ? 'checked' : ''; ?> class="sr-only payment-radio">
                                        <label for="pay-cod" class="payment-card border border-slate-200 rounded-2xl p-4 sm:p-5 flex items-start gap-3.5 sm:gap-4 cursor-pointer transition-[border-color,background-color,box-shadow] duration-200 hover:border-[#004F42]/50">
                                            <div class="pay-icon-box w-11 h-11 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-center text-slate-600 shrink-0 transition-[background-color,border-color,color,transform] duration-200">
                                                <i class="fas fa-truck-fast text-base" aria-hidden="true"></i>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <h4 class="font-heading font-bold text-slate-900 text-sm sm:text-base">Cash on Delivery</h4>
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-semibold">Doorstep</span>
                                                </div>
                                                <p class="text-xs text-slate-500 mt-0.5">Pay with cash or scan UPI when your snack box arrives.</p>
                                            </div>
                                            <div class="pay-radio-ring w-5 h-5 rounded-full border-2 border-slate-300 flex items-center justify-center shrink-0 mt-0.5 transition-colors">
                                                <div class="w-2.5 h-2.5 bg-[#004F42] rounded-full check-dot"></div>
                                            </div>
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <div id="payment-helper-note" class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center gap-2.5 text-xs text-slate-600">
                                    <i id="payment-helper-icon" class="fas <?php echo $default_method === 'razorpay' ? 'fa-shield-halved' : 'fa-box-open'; ?> text-[#004F42] shrink-0" aria-hidden="true"></i>
                                    <span id="payment-helper-text"><?php echo $default_method === 'razorpay' ? 'Instant checkout via Razorpay — UPI apps open directly on mobile.' : 'Almost yours — just keep cash or UPI ready when your snack box knocks.'; ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-4 border-t border-slate-100">
                                <button type="button" onclick="goToStep(1)" class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs sm:text-sm font-semibold transition-colors cursor-pointer">
                                    <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
                                    <span>Back to Shipping</span>
                                </button>
                                <button type="submit" <?php echo (!$cod_enabled && !$online_enabled) ? 'disabled' : ''; ?> class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] active:scale-[0.99] disabled:opacity-50 text-white text-sm font-semibold transition-[background-color,transform] cursor-pointer tabular-nums">
                                    <span id="pay-cta-label"><?php echo $default_method === 'razorpay' ? 'Pay Now' : 'Confirm COD Order'; ?></span>
                                    <span>&bull;</span>
                                    <span id="btn-total-mirror">₹<?php echo number_format((float)$total); ?></span>
                                    <i id="pay-cta-icon" class="fas <?php echo $default_method === 'razorpay' ? 'fa-lock' : 'fa-check-circle'; ?> text-xs text-[#19DC7E]" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- RIGHT: ORDER SUMMARY -->
            <aside id="checkout-summary-card" class="w-full lg:w-[400px] shrink-0 lg:sticky lg:top-24 scroll-mt-24">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="font-heading font-bold text-base sm:text-lg text-slate-900">Order Summary</h3>
                            <p class="text-xs text-slate-500">Review quantities or add extras</p>
                        </div>
                        <button type="button" onclick="openBrowseMoreModal()" id="btn-browse-more" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-[#004F42] text-[#004F42] hover:text-white border border-emerald-200/80 text-xs font-semibold transition-colors cursor-pointer shrink-0">
                            <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                            <span>Add Snacks</span>
                        </button>
                    </div>

                    <div id="order-items-container" class="divide-y divide-slate-100 max-h-[260px] overflow-y-auto pr-1 custom-scrollbar">
                        <?php foreach ($products_data as $id => $p):
                            $qty = (int)$_SESSION['cart'][$id];
                            $line_sub = (float)$p['price'] * $qty;
                        ?>
                        <div class="flex gap-3.5 items-center py-3 first:pt-0 last:pb-0">
                            <div class="w-14 h-14 bg-slate-50 rounded-xl border border-slate-200/70 p-1 flex-shrink-0 overflow-hidden">
                                <img src="<?php echo htmlspecialchars(get_product_image_url($p['image'])); ?>" loading="lazy" decoding="async" width="56" height="56" onerror="this.src='<?php echo htmlspecialchars(get_url('assets/images/placeholder.png')); ?>';" class="w-full h-full object-contain rounded-lg" alt="<?php echo htmlspecialchars($p['name']); ?>">
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-heading font-semibold text-xs sm:text-sm text-slate-900 truncate"><?php echo htmlspecialchars($p['name']); ?></h4>
                                <div class="flex items-center gap-2 mt-1.5">
                                    <div class="inline-flex items-center bg-slate-50 rounded-lg border border-slate-200/80 overflow-hidden">
                                        <button type="button" onclick="updateCheckoutQty(<?php echo (int)$id; ?>, <?php echo $qty - 1; ?>)" class="w-6 h-6 flex items-center justify-center text-xs text-slate-500 hover:bg-slate-200/70 hover:text-slate-900 transition-colors cursor-pointer" aria-label="Decrease quantity">-</button>
                                        <span class="text-xs font-bold text-slate-800 w-6 text-center tabular-nums"><?php echo $qty; ?></span>
                                        <button type="button" onclick="updateCheckoutQty(<?php echo (int)$id; ?>, <?php echo $qty + 1; ?>)" class="w-6 h-6 flex items-center justify-center text-xs text-slate-500 hover:bg-slate-200/70 hover:text-slate-900 transition-colors cursor-pointer" aria-label="Increase quantity">+</button>
                                    </div>
                                    <span class="text-[11px] text-slate-400 tabular-nums">@ ₹<?php echo number_format((float)$p['price']); ?></span>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-heading font-bold text-slate-900 text-sm block tabular-nums">₹<?php echo number_format($line_sub); ?></span>
                                <button type="button" onclick="updateCheckoutQty(<?php echo (int)$id; ?>, 0)" class="text-[11px] font-medium text-rose-500 hover:text-rose-700 mt-0.5 cursor-pointer">Remove</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Coupon Section -->
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex gap-2">
                            <input type="text" id="coupon-code" placeholder="Promo code" value="<?php echo htmlspecialchars($_SESSION['coupon']['code'] ?? ''); ?>" class="flex-1 min-w-0 bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white rounded-xl px-3.5 py-2.5 outline-none transition-all font-medium text-xs sm:text-sm text-slate-900 uppercase placeholder:normal-case placeholder:text-slate-400">
                            <button type="button" onclick="applyCoupon()" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-[#004F42] text-white text-xs font-semibold transition-colors cursor-pointer shrink-0">Apply</button>
                        </div>
                        <div id="coupon-message" class="text-xs font-semibold mt-2"></div>
                    </div>

                    <!-- Price Breakdown -->
                    <div class="space-y-2.5 pt-4 border-t border-slate-100 text-sm tabular-nums">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500">Packs subtotal</span>
                            <span class="text-slate-900 font-semibold" id="subtotal_display">₹<?php echo number_format((float)$subtotal); ?></span>
                        </div>
                        <div id="discounts-container" class="space-y-2">
                            <?php if ($coupon_discount > 0): ?>
                                <div class="flex justify-between items-center text-emerald-700 font-medium">
                                    <span>Coupon (<?php echo htmlspecialchars($_SESSION['coupon']['code']); ?>)</span>
                                    <span class="font-semibold">- ₹<?php echo number_format((float)$coupon_discount); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($affiliate_discount > 0): ?>
                                <div class="flex justify-between items-center text-emerald-700 font-medium">
                                    <span class="inline-flex items-center gap-1"><i class="fas fa-bolt text-[10px]" aria-hidden="true"></i> Creator Discount (@<?php echo htmlspecialchars($_SESSION['affiliate']['code']); ?>)</span>
                                    <span class="font-semibold">- ₹<?php echo number_format((float)$affiliate_discount); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500">Shipping</span>
                            <span class="text-slate-900 font-semibold" id="shipping_display">
                                <?php 
                                if ($shipping_method_id > 0) {
                                    echo $shipping == 0 ? '<span class="text-emerald-700 font-semibold">Free</span>' : '₹' . number_format((float)$shipping);
                                } else {
                                    echo '<span class="text-slate-400 font-normal text-xs">Enter PIN code</span>';
                                }
                                ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500" id="tax_perc_label">Processing tax (<?php echo $tax_perc; ?>%)</span>
                            <span class="text-slate-900 font-semibold" id="tax_display">₹<?php echo number_format((float)$tax); ?></span>
                        </div>
                    </div>

                    <div class="flex justify-between items-baseline pt-4 border-t border-dashed border-slate-200">
                        <span class="text-slate-600 font-semibold text-sm">Grand Total</span>
                        <span class="text-2xl sm:text-3xl font-bold font-heading text-[#004F42] tabular-nums" id="grand_total_display">₹<?php echo number_format((float)$total); ?></span>
                    </div>

                    <div class="p-3.5 bg-emerald-50/70 rounded-xl border border-emerald-200/70 flex items-start gap-2.5">
                        <i class="fas fa-shield-halved text-[#004F42] mt-0.5 text-xs shrink-0" aria-hidden="true"></i>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Encrypted checkout backed by our freshness guarantee and clear unboxing protection.
                        </p>
                    </div>

                    <div class="text-center pt-1">
                        <a href="<?php echo get_url('cart'); ?>" class="text-xs font-semibold text-slate-500 hover:text-[#004F42] transition-colors inline-flex items-center gap-1.5">
                            <i class="fas fa-shopping-bag text-[11px]" aria-hidden="true"></i>
                            <span>Edit Shopping Bag</span>
                        </a>
                    </div>
                </div>
            </aside>

        </div>
    </main>

    <!-- GHOST CHECKOUT CHOICE MODAL -->
    <?php if($show_choice_modal): ?>
    <div id="checkout-choice-overlay" class="fixed inset-0 z-[200] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/65 backdrop-blur-sm"></div>
        
        <div class="relative bg-white rounded-[32px] md:rounded-[50px] w-full max-w-4xl max-h-[90vh] md:max-h-auto overflow-y-auto shadow-2xl anim-slide border-4 border-white no-scrollbar">
            <!-- Close Button (Back to Cart) -->
            <a href="<?php echo get_url('cart'); ?>" class="absolute top-4 right-5 md:top-8 md:right-8 text-gray-300 hover:text-black transition text-xl z-50 p-2">
                <i class="fas fa-times"></i>
            </a>

            <div class="flex flex-col md:flex-row min-h-full">
                
                <!-- Section 1: Member Benefit -->
                <div class="flex-1 p-6 sm:p-10 md:p-14 bg-gray-50 flex flex-col justify-center border-b md:border-b-0 md:border-r border-gray-100 text-center md:text-left">
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-[#24B25D] rounded-2xl md:rounded-3xl flex items-center justify-center text-white text-xl sm:text-3xl shadow-lg mb-4 sm:mb-8 rotate-3 mx-auto md:mx-0">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <h2 class="text-2xl sm:text-4xl font-heading font-black text-gray-900 mb-2 sm:mb-4 uppercase tracking-tight leading-none">The Member<br>Club.</h2>
                    <p class="text-gray-500 font-bold text-[10px] sm:text-sm mb-6 sm:mb-10 leading-relaxed max-w-[280px] mx-auto md:mx-0">
                        Save addresses, track every crunch, and earn 10% cash-back on every order.
                    </p>
                    
                    <div class="space-y-2 sm:space-y-4">
                        <a href="<?php echo get_url('login.php?redirect=checkout'); ?>" class="btn-chunky bg-black text-white w-full py-3 sm:py-4 text-center block hover:scale-105 transition text-[10px] sm:text-sm">
                            Login to Account
                        </a>
                        <a href="<?php echo get_url('register.php?redirect=checkout'); ?>" class="btn-chunky border-2 border-gray-200 text-gray-400 w-full py-3 sm:py-4 text-center block hover:border-black hover:text-black transition text-[10px] sm:text-sm">
                            Create New Account
                        </a>
                    </div>
                </div>

                <!-- Section 2: Guest Checkout -->
                <div class="flex-1 p-6 sm:p-10 md:p-14 bg-white flex flex-col justify-center relative overflow-hidden text-center md:text-left">
                    
                    <div class="w-12 h-12 sm:w-16 sm:h-16 bg-white border-2 border-gray-100 rounded-2xl md:rounded-3xl flex items-center justify-center text-gray-400 text-xl sm:text-3xl shadow-sm mb-4 sm:mb-8 -rotate-3 mx-auto md:mx-0">
                        <i class="fas fa-ghost"></i>
                    </div>
                    <h2 class="text-2xl sm:text-4xl font-heading font-black text-gray-900 mb-2 sm:mb-4 uppercase tracking-tight leading-none">Ghost<br>Checkout.</h2>
                    <p class="text-gray-500 font-bold text-[10px] sm:text-sm mb-6 sm:mb-10 leading-relaxed max-w-[280px] mx-auto md:mx-0">
                        In a hurry? Checkout as a guest. You can always create an account later.
                    </p>
                    
                    <a href="?mode=guest" class="btn-chunky bg-[#24B25D] text-white w-full py-4 sm:py-6 text-center block shadow-xl hover:rotate-2 hover:scale-105 transition-all text-xs sm:text-lg border-none">
                        Continue as Guest <i class="fas fa-arrow-right ml-2 text-sm opacity-50"></i>
                    </a>
                </div>

            </div>
        </div>
    </div>
    <style>
        body { overflow: <?php echo $show_choice_modal ? 'hidden' : 'auto'; ?>; } /* Lock scroll when choice is active */
    </style>
    <?php endif; ?>

    <!-- PROCESSING OVERLAY -->
    <div id="processing-overlay" class="fixed inset-0 bg-white/95 backdrop-blur-sm z-[100] hidden flex-col items-center justify-center text-center p-6">
        <div class="relative mb-6">
            <div class="w-16 h-16 border-4 border-slate-200 border-t-[#004F42] rounded-full animate-spin"></div>
            <div class="absolute inset-0 flex items-center justify-center text-[#004F42]">
                <i class="fas fa-shield-halved text-lg" aria-hidden="true"></i>
            </div>
        </div>
        <h3 class="text-2xl font-bold font-heading text-slate-900 mb-2">Securing Your Order</h3>
        <p class="text-slate-500 text-xs sm:text-sm">Communicating with payment gateway. Please do not close this tab.</p>
    </div>

    <!-- BROWSE MORE MODAL -->
    <div id="browse-more-modal" class="fixed inset-0 z-[110] hidden">
        <div class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm transition-opacity duration-300" onclick="closeBrowseMoreModal()"></div>
        <div class="absolute inset-0 flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 w-full max-w-4xl h-[86vh] sm:h-auto sm:max-h-[85vh] overflow-hidden flex flex-col shadow-2xl anim-slide relative">

                <!-- Header -->
                <div class="bg-[#004F42] px-5 py-4 sm:px-6 text-white flex items-center justify-between gap-4 shrink-0">
                    <div>
                        <p class="text-[11px] font-semibold text-[#19DC7E]">Add to your order</p>
                        <h3 class="text-lg sm:text-xl font-heading font-bold text-white">Recommended Snacks</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="hidden sm:flex items-center gap-1.5 mr-2">
                            <button type="button" onclick="scrollSuggestions('left')" aria-label="Scroll left" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer">
                                <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i>
                            </button>
                            <button type="button" onclick="scrollSuggestions('right')" aria-label="Scroll right" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer">
                                <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                        <button type="button" onclick="closeBrowseMoreModal()" aria-label="Close suggestions" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer">
                            <i class="fas fa-times text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <!-- Slider Container -->
                <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-6 bg-[#f6f7f5]">
                    <div id="suggestions-slider" class="flex gap-3.5 sm:gap-4 overflow-x-auto hide-scrollbar scroll-smooth snap-x pb-2">
                        <!-- Suggestions injected dynamically -->
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 py-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between bg-white gap-3 shrink-0">
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <i class="fas fa-circle-info text-[#004F42]" aria-hidden="true"></i>
                        <span>Adding items updates your checkout summary automatically.</span>
                    </div>
                    <button type="button" onclick="closeBrowseMoreModal()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer">
                        <span>Done</span>
                        <i class="fas fa-check text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="toast-container" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[200] flex flex-col gap-2.5 pointer-events-none"></div>

    <script>
        function escapeCheckoutHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            const colors = {
                success: 'bg-[#004F42] text-white border border-emerald-400/30',
                error: 'bg-rose-600 text-white',
                warning: 'bg-amber-600 text-white',
                info: 'bg-slate-900 text-white'
            };
            const icon = {
                success: 'fa-check-circle text-[#19DC7E]',
                error: 'fa-exclamation-circle',
                warning: 'fa-exclamation-triangle',
                info: 'fa-info-circle text-[#19DC7E]'
            };

            toast.className = `${colors[type] || colors.info} px-4 py-3 rounded-xl shadow-xl flex items-center gap-2.5 pointer-events-auto font-semibold text-xs sm:text-sm min-w-[260px] max-w-[90vw] transition-all duration-300`;
            toast.innerHTML = `<i class="fas ${icon[type] || icon.info}" aria-hidden="true"></i><span>${escapeCheckoutHtml(message)}</span>`;

            container.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-4');
                setTimeout(() => toast.remove(), 300);
            }, 2800);
        }

        async function applyCoupon() {
            const code = document.getElementById('coupon-code').value.trim();
            const messageEl = document.getElementById('coupon-message');
            const subEl = document.getElementById('subtotal_display');
            const liveSubtotal = subEl ? parseFloat(subEl.textContent.replace(/[^0-9.]/g, '')) : <?php echo (float)$subtotal; ?>;

            if (!code) return;

            const formData = new FormData();
            formData.append('code', code);
            formData.append('total', isNaN(liveSubtotal) ? <?php echo (float)$subtotal; ?> : liveSubtotal);

            const res = await fetch(BASE_URL + 'api/validate_coupon.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                messageEl.className = 'text-xs font-semibold mt-2 text-emerald-700';
                messageEl.textContent = data.message;
                refreshCheckoutSummary();
            } else {
                messageEl.className = 'text-xs font-semibold mt-2 text-rose-600';
                messageEl.textContent = data.message;
            }
        }

        const SERVER_FIELD_ERRORS = <?php echo json_encode($field_errors, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

        const shippingState = {
            zip: '',
            serviceable: false,
            loading: false,
            error: ''
        };
        let shippingAbortController = null;

        function normalizeIndianPhoneDigits(raw) {
            const d = String(raw || '').replace(/\D+/g, '');
            if (d.length === 12 && d.startsWith('91')) return d.slice(2);
            if (d.length === 11 && d.startsWith('0')) return d.slice(1);
            return d;
        }

        function countAlphaChars(str) {
            const m = String(str || '').match(/[a-zA-Z\u00C0-\u024F\u0900-\u097F]/g);
            return m ? m.length : 0;
        }

        const SHIPPING_VALIDATORS = {
            email(v) {
                const s = v.trim();
                if (!s) return 'Email address is required for order updates and invoices.';
                if (s.length > 150 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(s)) {
                    return 'Enter a valid email address (e.g. name@example.com).';
                }
                return '';
            },
            phone(v) {
                const raw = v.trim();
                if (!raw) return 'Mobile number is required for courier delivery.';
                const d = normalizeIndianPhoneDigits(raw);
                if (!/^[6-9][0-9]{9}$/.test(d) || /^(\d)\1{9}$/.test(d)) {
                    return 'Enter a valid 10-digit Indian mobile number starting with 6–9.';
                }
                return '';
            },
            first_name(v) {
                const s = v.trim().replace(/\s+/g, ' ');
                if (!s) return 'First name is required.';
                if (s.length < 2 || countAlphaChars(s) < 2 || /[0-9]/.test(s)) {
                    return 'Enter a valid first name (letters only, at least 2 characters).';
                }
                return '';
            },
            last_name(v) {
                const s = v.trim().replace(/\s+/g, ' ');
                if (!s) return 'Last name is required.';
                if (s.length < 2 || countAlphaChars(s) < 2 || /[0-9]/.test(s)) {
                    return 'Enter a valid last name (letters only, at least 2 characters).';
                }
                return '';
            },
            address(v) {
                const s = v.trim().replace(/\s+/g, ' ');
                if (!s) return 'Street address is required.';
                if (s.length < 8 || countAlphaChars(s) < 2) {
                    return 'Enter a complete address (house/flat no., street & locality, min 8 characters).';
                }
                return '';
            },
            city(v) {
                const s = v.trim().replace(/\s+/g, ' ');
                if (!s) return 'City or town is required.';
                if (s.length < 2 || countAlphaChars(s) < 2 || /[0-9]/.test(s)) {
                    return 'Enter a valid city or town name.';
                }
                return '';
            },
            state(v) {
                const s = v.trim().replace(/\s+/g, ' ');
                if (!s) return 'State or Union Territory is required.';
                if (s.length < 2 || countAlphaChars(s) < 2 || /[0-9]/.test(s)) {
                    return 'Enter a valid State or Union Territory.';
                }
                return '';
            },
            zip(v) {
                const s = v.trim();
                if (!s) return '6-digit PIN code is required to calculate delivery.';
                if (!/^[1-9][0-9]{5}$/.test(s)) {
                    return 'Enter a valid 6-digit Indian PIN code (first digit 1–9).';
                }
                if (shippingState.zip === s && !shippingState.loading && shippingState.error) {
                    return shippingState.error;
                }
                return '';
            }
        };

        function setFieldVisualState(fieldKey, input, errorMsg, showErrors) {
            const errEl = document.getElementById('err-' + fieldKey);
            const validEl = document.getElementById('valid-' + fieldKey);
            const hasVal = input.value.trim() !== '';

            if (errorMsg && showErrors) {
                input.classList.remove('border-slate-200', 'focus:border-[#004F42]', 'focus:ring-[#004F42]/10');
                input.classList.add('border-rose-400', 'bg-rose-50/40', 'focus:border-rose-500', 'focus:ring-rose-500/15');
                input.setAttribute('aria-invalid', 'true');
                if (errEl) {
                    errEl.textContent = errorMsg;
                    errEl.classList.remove('hidden');
                }
                if (validEl) validEl.classList.add('hidden');
            } else {
                input.classList.remove('border-rose-400', 'bg-rose-50/40', 'focus:border-rose-500', 'focus:ring-rose-500/15');
                input.classList.add('border-slate-200', 'focus:border-[#004F42]', 'focus:ring-[#004F42]/10');
                input.removeAttribute('aria-invalid');
                if (errEl) {
                    errEl.textContent = '';
                    errEl.classList.add('hidden');
                }
                if (validEl) {
                    if (!errorMsg && hasVal) validEl.classList.remove('hidden');
                    else validEl.classList.add('hidden');
                }
            }
        }

        function validateCheckoutField(fieldKey, forceShow = false) {
            const input = document.querySelector(`#step-1 [data-field="${fieldKey}"]`);
            if (!input || !SHIPPING_VALIDATORS[fieldKey]) return true;
            const err = SHIPPING_VALIDATORS[fieldKey](input.value);
            const touched = input.dataset.touched === '1';
            setFieldVisualState(fieldKey, input, err, forceShow || touched);
            return err === '';
        }

        function validateAllStep1(markTouched = true) {
            const keys = ['email', 'phone', 'first_name', 'last_name', 'address', 'city', 'state', 'zip'];
            let firstInvalidInput = null;
            let invalidCount = 0;

            keys.forEach((key) => {
                const input = document.querySelector(`#step-1 [data-field="${key}"]`);
                if (!input) return;
                if (markTouched) input.dataset.touched = '1';
                const ok = validateCheckoutField(key, markTouched);
                if (!ok) {
                    invalidCount++;
                    if (!firstInvalidInput) firstInvalidInput = input;
                }
            });

            const banner = document.getElementById('step1-validation-banner');
            const bannerText = document.getElementById('step1-validation-banner-text');
            if (banner && bannerText) {
                if (invalidCount > 0 && markTouched) {
                    bannerText.textContent = invalidCount === 1
                        ? 'Please fix the highlighted shipping field before continuing.'
                        : `Please fix ${invalidCount} highlighted shipping fields before continuing.`;
                    banner.classList.remove('hidden');
                } else {
                    banner.classList.add('hidden');
                }
            }

            return { valid: invalidCount === 0, firstInvalidInput };
        }

        function updateStep2AddressPreview() {
            const form = document.getElementById('checkout-form');
            const nameEl = document.getElementById('preview-ship-name');
            const lineEl = document.getElementById('preview-ship-line');
            if (!form || !nameEl || !lineEl) return;

            const fullName = `${form.first_name.value.trim()} ${form.last_name.value.trim()}`.trim();
            const phone = form.phone.value.trim();
            nameEl.textContent = fullName + (phone ? ` (${phone})` : '');
            lineEl.textContent = [form.address.value.trim(), form.city.value.trim(), form.state.value.trim(), form.zip.value.trim()]
                .filter(Boolean)
                .join(', ');
        }

        let razorpaySdkPromise = null;
        function loadRazorpaySdk() {
            if (typeof window.Razorpay !== 'undefined') {
                return Promise.resolve();
            }
            if (razorpaySdkPromise) {
                return razorpaySdkPromise;
            }
            razorpaySdkPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://checkout.razorpay.com/v1/checkout.js';
                script.async = true;
                script.onload = () => resolve();
                script.onerror = () => {
                    razorpaySdkPromise = null;
                    reject(new Error('Unable to load Razorpay SDK.'));
                };
                document.head.appendChild(script);
            });
            return razorpaySdkPromise;
        }

        function goToStep(n) {
            if (n === 2) {
                const check = validateAllStep1(true);
                if (!check.valid) {
                    if (check.firstInvalidInput) {
                        check.firstInvalidInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => check.firstInvalidInput.focus(), 180);
                    }
                    return;
                }
                const zip = document.getElementById('zip_input').value.trim();
                if (shippingState.loading && shippingState.zip === zip) {
                    showToast('Checking courier availability for your PIN code...', 'info');
                    return;
                }
                if (shippingState.zip === zip && !shippingState.serviceable) {
                    validateCheckoutField('zip', true);
                    document.getElementById('zip_input').focus();
                    return;
                }
                updateStep2AddressPreview();
                if (document.getElementById('pay-razorpay')) {
                    loadRazorpaySdk().catch(() => {});
                }
            }

            document.querySelectorAll('.checkout-step').forEach(s => s.classList.remove('active'));
            document.getElementById('step-' + n).classList.add('active');

            const ind2Badge = document.querySelector('#indicator-2 .step-badge');
            const ind2Label = document.querySelector('#indicator-2 .step-label');
            const line1 = document.getElementById('line-1');

            if (n === 2) {
                if (ind2Badge) {
                    ind2Badge.className = 'step-badge w-8 h-8 rounded-lg bg-[#004F42] text-[#19DC7E] flex items-center justify-center text-xs font-bold tabular-nums transition-colors';
                }
                if (ind2Label) {
                    ind2Label.className = 'step-label font-heading font-bold text-xs sm:text-sm text-slate-900 transition-colors';
                }
                if (line1) line1.className = 'h-0.5 flex-1 max-w-[80px] bg-[#004F42] rounded-full transition-colors';
            } else {
                if (ind2Badge) {
                    ind2Badge.className = 'step-badge w-8 h-8 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center text-xs font-bold tabular-nums transition-colors';
                }
                if (ind2Label) {
                    ind2Label.className = 'step-label font-heading font-bold text-xs sm:text-sm text-slate-400 transition-colors';
                }
                if (line1) line1.className = 'h-0.5 flex-1 max-w-[80px] bg-slate-200 rounded-full transition-colors';
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Flag to prevent multiple submissions
        let isProcessing = false;

        document.getElementById('checkout-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const check = validateAllStep1(true);
            if (!check.valid) {
                goToStep(1);
                return;
            }
            
            if (isProcessing) return;
            isProcessing = true;

            const form = this;
            const method = form.payment_method ? form.payment_method.value : 'cod';

            // Show Overlay
            const overlay = document.getElementById('processing-overlay');
            overlay.classList.remove('hidden');
            overlay.classList.add('flex');

            if (method === 'razorpay') {
                async function redirectPaymentIncomplete(internalId, orderNum, status, reason, errorCode = '', paymentId = '') {
                    try {
                        const failFd = new FormData();
                        failFd.append('internal_id', internalId || '');
                        failFd.append('status', status || 'cancelled');
                        failFd.append('reason', reason || '');
                        failFd.append('error_code', errorCode || '');
                        failFd.append('razorpay_payment_id', paymentId || '');

                        const fRes = await fetch(BASE_URL + 'api/razorpay.php?action=mark_failed', { method: 'POST', body: failFd });
                        const fData = await fRes.json();
                        if (fData && fData.redirect_url) {
                            window.location.href = fData.redirect_url;
                            return;
                        }
                    } catch (err) {
                        console.error('Failed to record incomplete payment:', err);
                    }
                    let fallbackUrl = BASE_URL + 'payment-failed?status=' + encodeURIComponent(status || 'cancelled');
                    if (internalId) fallbackUrl += '&id=' + encodeURIComponent(internalId);
                    if (orderNum) fallbackUrl += '&num=' + encodeURIComponent(orderNum);
                    window.location.href = fallbackUrl;
                }

                try {
                    const fd = new FormData(form);
                    fd.append('shipping_cost', document.getElementById('shipping_cost_input').value);

                    const [, res] = await Promise.all([
                        loadRazorpaySdk(),
                        fetch(BASE_URL + 'api/razorpay.php?action=create_order', { method: 'POST', body: fd })
                    ]);
                    const rData = await res.json();

                    if (!rData.success) {
                        showToast("Razorpay Error: " + (rData.message || 'Unable to initialize payment'), 'error');
                        overlay.classList.add('hidden');
                        overlay.classList.remove('flex');
                        isProcessing = false;
                        return false;
                    }

                    let paymentCompleted = false;
                    let gatewayFailure = null;

                    const options = {
                        "key": rData.key,
                        "amount": rData.amount,
                        "currency": rData.currency || "INR",
                        "name": rData.name,
                        "description": rData.description,
                        "image": BASE_URL + "assets/images/logo.svg",
                        "order_id": rData.order_id,
                        "handler": async function (response) {
                            paymentCompleted = true;
                            const vfd = new FormData();
                            vfd.append('razorpay_order_id', response.razorpay_order_id);
                            vfd.append('razorpay_payment_id', response.razorpay_payment_id);
                            vfd.append('razorpay_signature', response.razorpay_signature);

                            try {
                                const vRes = await fetch(BASE_URL + 'api/razorpay.php?action=verify_payment', { method: 'POST', body: vfd });
                                const vData = await vRes.json();

                                if (vData.success) {
                                    const payIdInput = document.createElement('input');
                                    payIdInput.type = 'hidden';
                                    payIdInput.name = 'razorpay_payment_id';
                                    payIdInput.value = response.razorpay_payment_id;
                                    form.appendChild(payIdInput);

                                    const internalIdInput = document.createElement('input');
                                    internalIdInput.type = 'hidden';
                                    internalIdInput.name = 'existing_order_id';
                                    internalIdInput.value = rData.internal_id;
                                    form.appendChild(internalIdInput);

                                    form.submit();
                                } else {
                                    await redirectPaymentIncomplete(
                                        rData.internal_id,
                                        rData.order_number,
                                        'verification_failed',
                                        vData.message || 'Payment signature verification failed.',
                                        '',
                                        response.razorpay_payment_id || ''
                                    );
                                }
                            } catch (verifyErr) {
                                await redirectPaymentIncomplete(
                                    rData.internal_id,
                                    rData.order_number,
                                    'verification_failed',
                                    'Network error while verifying payment.',
                                    '',
                                    response.razorpay_payment_id || ''
                                );
                            }
                        },
                        "prefill": {
                            "name": form.first_name.value + ' ' + form.last_name.value,
                            "email": form.email.value,
                            "contact": form.phone.value
                        },
                        "theme": { "color": rData.color || "#004F42" },
                        "modal": {
                            "ondismiss": async function() {
                                if (paymentCompleted) return;
                                const failStatus = gatewayFailure ? 'failed' : 'cancelled';
                                const failReason = gatewayFailure
                                    ? gatewayFailure.reason
                                    : 'Payment window was closed before completing payment.';
                                await redirectPaymentIncomplete(
                                    rData.internal_id,
                                    rData.order_number,
                                    failStatus,
                                    failReason,
                                    gatewayFailure ? gatewayFailure.code : '',
                                    gatewayFailure ? gatewayFailure.payment_id : ''
                                );
                            }
                        }
                    };
                    const rzp = new Razorpay(options);
                    rzp.on('payment.failed', function (response) {
                        const errObj = response && response.error ? response.error : {};
                        gatewayFailure = {
                            reason: errObj.description || errObj.reason || 'Payment failed at gateway.',
                            code: errObj.code || errObj.reason || '',
                            payment_id: (errObj.metadata && errObj.metadata.payment_id) ? errObj.metadata.payment_id : ''
                        };
                    });
                    rzp.open();
                    return false;
                } catch (err) {
                    console.error(err);
                    showToast("Unable to connect to Razorpay. Please try again.", 'error');
                    overlay.classList.add('hidden');
                    overlay.classList.remove('flex');
                    isProcessing = false;
                    return false;
                }
            } else {
                form.submit();
            }
        });

        // Sync payment CTA wording and helper tip with selected method
        function syncPaymentSelectionUI() {
            const checked = document.querySelector('.payment-radio:checked');
            if (!checked) return;
            const isOnline = checked.value === 'razorpay';
            const ctaLabel = document.getElementById('pay-cta-label');
            const ctaIcon = document.getElementById('pay-cta-icon');
            const helperIcon = document.getElementById('payment-helper-icon');
            const helperText = document.getElementById('payment-helper-text');

            if (ctaLabel) ctaLabel.textContent = isOnline ? 'Pay Now' : 'Confirm COD Order';
            if (ctaIcon) ctaIcon.className = 'fas ' + (isOnline ? 'fa-lock' : 'fa-check-circle') + ' text-xs text-[#19DC7E]';
            if (helperIcon) helperIcon.className = 'fas ' + (isOnline ? 'fa-shield-halved' : 'fa-box-open') + ' text-[#004F42] shrink-0';
            if (helperText) {
                helperText.textContent = isOnline
                    ? 'Instant checkout via Razorpay — UPI apps open directly on mobile.'
                    : 'Almost yours — just keep cash or UPI ready when your snack box knocks.';
            }
        }

        document.querySelectorAll('.payment-radio').forEach(radio => {
            radio.addEventListener('change', () => {
                syncPaymentSelectionUI();
                if (radio.checked && radio.value === 'razorpay') {
                    loadRazorpaySdk().catch(() => {});
                }
            });
        });
        syncPaymentSelectionUI();

        function setPinStatusBadge(type, text) {
            const el = document.getElementById('pin-service-status');
            if (!el) return;
            if (!text) {
                el.textContent = '';
                el.className = 'text-[11px] font-semibold';
                return;
            }
            const styles = {
                loading: 'text-[11px] font-semibold text-slate-500',
                ok: 'text-[11px] font-semibold text-emerald-700',
                error: 'text-[11px] font-semibold text-rose-600'
            };
            el.className = styles[type] || styles.loading;
            el.innerHTML = type === 'ok'
                ? `<i class="fas fa-circle-check mr-1" aria-hidden="true"></i>${escapeCheckoutHtml(text)}`
                : (type === 'error'
                    ? `<i class="fas fa-circle-exclamation mr-1" aria-hidden="true"></i>${escapeCheckoutHtml(text)}`
                    : `<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>${escapeCheckoutHtml(text)}`);
        }

        async function fetchShippingMethods() {
            const zipInput = document.getElementById('zip_input');
            const zip = zipInput ? zipInput.value.trim() : '';
            const list = document.getElementById('shipping-methods-list');

            if (!list) return;

            if (shippingAbortController) shippingAbortController.abort();

            if (!/^[1-9][0-9]{5}$/.test(zip)) {
                shippingState.zip = zip;
                shippingState.serviceable = false;
                shippingState.loading = false;
                shippingState.error = '';
                setPinStatusBadge('', '');
                list.innerHTML = `<div class="p-3.5 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-xs text-slate-500 flex items-center gap-2.5">
                    <i class="fas fa-circle-info text-slate-400 shrink-0" aria-hidden="true"></i>
                    <span>Enter your 6-digit PIN code above to check courier availability and delivery rates.</span>
                </div>`;
                return;
            }

            shippingAbortController = new AbortController();
            shippingState.zip = zip;
            shippingState.serviceable = false;
            shippingState.loading = true;
            shippingState.error = '';
            setPinStatusBadge('loading', 'Checking PIN...');
            list.innerHTML = '<div class="p-3.5 text-center text-xs text-slate-500 font-medium bg-slate-50 rounded-xl border border-slate-200/70"><i class="fas fa-spinner fa-spin mr-2 text-[#004F42]"></i>Calculating shipping options...</div>';

            const formData = new FormData();
            formData.append('pincode', zip);

            try {
                const res = await fetch(BASE_URL + 'api/shipping.php', {
                    method: 'POST',
                    body: formData,
                    signal: shippingAbortController.signal
                });
                const data = await res.json();

                shippingState.loading = false;

                if (data.success && data.methods && data.methods.length > 0) {
                    shippingState.serviceable = true;
                    shippingState.error = '';
                    setPinStatusBadge('ok', 'Delivery available');

                    let html = '';
                    data.methods.forEach((m, idx) => {
                        html += `
                            <div class="relative">
                                <input type="radio" name="ship_method_radio" value="${m.id}" id="ship-${m.id}" ${idx === 0 ? 'checked' : ''}
                                    onchange="selectShippingMethod(${m.id}, ${m.cost})" class="hidden peer">
                                <label for="ship-${m.id}" class="flex items-center justify-between gap-3 p-3.5 sm:p-4 bg-slate-50 rounded-xl border border-slate-200 peer-checked:border-[#004F42] peer-checked:bg-emerald-50/60 transition-colors cursor-pointer hover:bg-slate-100/70">
                                    <div>
                                        <p class="font-heading font-bold text-xs sm:text-sm text-slate-900">${escapeCheckoutHtml(m.display_name)}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">Estimated delivery in ${m.min_days}-${m.max_days} days</p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-heading font-bold text-sm sm:text-base text-slate-900 tabular-nums">${m.cost == 0 ? '<span class="text-emerald-700">Free</span>' : '₹' + Number(m.cost).toLocaleString('en-IN')}</p>
                                    </div>
                                </label>
                            </div>
                        `;
                    });
                    list.innerHTML = html;
                    selectShippingMethod(data.methods[0].id, data.methods[0].cost);
                    validateCheckoutField('zip', false);
                } else {
                    shippingState.serviceable = false;
                    shippingState.error = data.message || 'Delivery is not available for this PIN code.';
                    setPinStatusBadge('error', 'Not serviceable');
                    list.innerHTML = `<div class="p-3.5 bg-rose-50 text-rose-700 border border-rose-200/80 rounded-xl font-semibold text-xs flex items-center gap-2">
                        <i class="fas fa-circle-exclamation shrink-0"></i><span>${escapeCheckoutHtml(shippingState.error)}</span>
                    </div>`;
                    validateCheckoutField('zip', true);
                }
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                shippingState.loading = false;
                shippingState.serviceable = false;
                shippingState.error = 'Unable to verify delivery for this PIN code. Please retry.';
                setPinStatusBadge('error', 'Lookup failed');
                list.innerHTML = '<div class="p-3.5 bg-rose-50 text-rose-700 border border-rose-200/80 rounded-xl font-semibold text-xs">Unable to load shipping methods.</div>';
            }
        }

        async function selectShippingMethod(id, cost) {
            // Update session via API
            const formData = new FormData();
            formData.append('cost', cost);
            formData.append('id', id);
            
            try {
                await fetch(BASE_URL + 'api/cart.php?action=set_shipping', { method: 'POST', body: formData });
                // Now refresh the entire summary which will pull the new shipping as well
                refreshCheckoutSummary();
                
                // Keep the inputs in sync for the final form submit
                document.getElementById('shipping_method_id_input').value = id;
                document.getElementById('shipping_cost_input').value = cost;
            } catch (e) {
                console.error("Shipping update failed", e);
            }
        }

        async function updateCheckoutQty(pid, qty) {
            const formData = new FormData();
            formData.append('product_id', pid);
            formData.append('quantity', qty);
            
            try {
                const res = await fetch(BASE_URL + 'api/cart.php?action=update', { method: 'POST', body: formData });
                const data = await res.json();
                if(data.success) {
                    refreshCheckoutSummary();
                }
            } catch(e) {
                console.error("Update failed", e);
            }
        }

        async function refreshCheckoutSummary() {
            try {
                const res = await fetch(BASE_URL + 'api/get_checkout_data.php');
                const result = await res.json();
                
                if (result.success) {
                    const d = result.data;
                    document.getElementById('order-items-container').innerHTML = d.items_html;
                    document.getElementById('subtotal_display').textContent = '₹' + Number(d.subtotal).toLocaleString('en-IN');
                    document.getElementById('tax_display').textContent = '₹' + Number(d.tax).toLocaleString('en-IN');
                    document.getElementById('grand_total_display').textContent = '₹' + Number(d.total).toLocaleString('en-IN');
                    const mobTotal = document.getElementById('mobile-total-mirror');
                    if (mobTotal) mobTotal.textContent = '₹' + Number(d.total).toLocaleString('en-IN');
                    const btnTotal = document.getElementById('btn-total-mirror');
                    if (btnTotal) btnTotal.textContent = '₹' + Number(d.total).toLocaleString('en-IN');
                    const mobCount = document.getElementById('mobile-count-mirror');
                    if (mobCount && typeof d.total_qty !== 'undefined') mobCount.textContent = d.total_qty;
                    document.getElementById('tax_perc_label').textContent = `Processing tax (${d.tax_perc}%)`;

                    const shipEl = document.getElementById('shipping_display');
                    if (d.shipping_method_id > 0) {
                        shipEl.innerHTML = d.shipping == 0 ? '<span class="text-emerald-700 font-semibold">Free</span>' : '₹' + Number(d.shipping).toLocaleString('en-IN');
                    } else {
                        shipEl.innerHTML = '<span class="text-slate-400 font-normal text-xs">Enter PIN code</span>';
                    }

                    let discountsHtml = '';
                    if (d.coupon_discount > 0) {
                        discountsHtml += `
                            <div class="flex justify-between items-center text-emerald-700 font-medium">
                                <span>Coupon (${escapeCheckoutHtml(d.coupon_code)})</span>
                                <span class="font-semibold">- ₹${Number(d.coupon_discount).toLocaleString('en-IN')}</span>
                            </div>`;
                    }
                    if (d.affiliate_discount > 0) {
                        discountsHtml += `
                            <div class="flex justify-between items-center text-emerald-700 font-medium">
                                <span class="inline-flex items-center gap-1"><i class="fas fa-bolt text-[10px]" aria-hidden="true"></i> Creator Discount (@${escapeCheckoutHtml(d.affiliate_code)})</span>
                                <span class="font-semibold">- ₹${Number(d.affiliate_discount).toLocaleString('en-IN')}</span>
                            </div>`;
                    }
                    document.getElementById('discounts-container').innerHTML = discountsHtml;

                    if (d.has_stock_error) {
                        showToast(d.stock_message, 'warning');
                    }

                    fetchSuggestions();
                } else if (result.message === 'Cart is empty') {
                    window.location.href = BASE_URL + 'shop';
                }
            } catch (e) {
                console.error("Summary refresh failed", e);
            }
        }

        function openBrowseMoreModal() {
            const modal = document.getElementById('browse-more-modal');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            fetchSuggestions();
        }

        function closeBrowseMoreModal() {
            const modal = document.getElementById('browse-more-modal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function scrollSuggestions(direction) {
            const slider = document.getElementById('suggestions-slider');
            const card = slider.querySelector('.flex-none');
            if(!card) return;
            const scrollAmount = direction === 'left' ? -card.offsetWidth * 2 : card.offsetWidth * 2;
            slider.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }

        async function fetchSuggestions() {
            const slider = document.getElementById('suggestions-slider');
            if(!slider) return;
            slider.innerHTML = '<div class="w-full py-14 text-center"><i class="fas fa-spinner fa-spin text-2xl text-[#004F42]"></i></div>';
            
            try {
                const res = await fetch(BASE_URL + 'api/get_suggestions.php');
                if (!res.ok) throw new Error('API request failed');
                const data = await res.json();
                
                if (data.success && data.products && data.products.length > 0) {
                    let html = '';
                    data.products.forEach(p => {
                        const isOutOfStock = parseInt(p.stock || 0) <= 0;
                        const isLowStock = parseInt(p.stock || 0) > 0 && parseInt(p.stock || 0) < 5;
                        const cleanName = escapeCheckoutHtml(p.name);
                        const imgSrc = escapeCheckoutHtml(BASE_URL + String(p.image || '').replace(/^(\.\/|\/)/, ''));
                        const fallbackSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Crect fill='%23f1f5f9' width='160' height='160'/%3E%3C/svg%3E";
                        html += `
                            <div class="flex-none w-[160px] sm:w-[175px] snap-start bg-white rounded-2xl p-3 border border-slate-200/80 hover:border-[#004F42] shadow-sm transition-colors flex flex-col">
                                <div class="aspect-square bg-slate-50 rounded-xl mb-3 overflow-hidden relative ${isOutOfStock ? 'grayscale opacity-60' : ''}">
                                    <img src="${imgSrc}" loading="lazy" decoding="async" class="w-full h-full object-contain p-1.5" onerror="this.onerror=null;this.src='${fallbackSvg}'" alt="${cleanName}">
                                    ${isOutOfStock ? '<div class="absolute inset-0 bg-white/70 flex items-center justify-center font-bold text-xs text-rose-600">Sold out</div>' : ''}
                                    ${isLowStock ? '<span class="absolute top-2 left-2 bg-amber-500 text-white text-[10px] font-semibold px-2 py-0.5 rounded-md tabular-nums">Only ' + parseInt(p.stock, 10) + ' left</span>' : ''}
                                </div>
                                <h4 class="font-heading font-bold text-xs sm:text-sm text-slate-900 mb-2 line-clamp-1">${cleanName}</h4>
                                <div class="mt-auto flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                    <span class="font-heading font-bold text-sm text-[#004F42] tabular-nums">₹${Number(p.price).toLocaleString('en-IN')}</span>
                                    <button type="button"
                                        onclick="addToCartFromModal(${parseInt(p.id, 10)}, this)"
                                        ${isOutOfStock ? 'disabled' : ''}
                                        aria-label="Add ${cleanName}"
                                        class="w-8 h-8 rounded-lg ${isOutOfStock ? 'bg-slate-100 text-slate-300 cursor-not-allowed' : 'bg-[#004F42] hover:bg-[#003b31] text-white cursor-pointer'} transition-colors flex items-center justify-center shrink-0">
                                        <i class="fas fa-plus text-[11px]" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        `;
                    });
                    slider.innerHTML = html;
                } else {
                    slider.innerHTML = '<div class="w-full py-14 text-center text-slate-400 text-xs font-medium">No suggestions right now.</div>';
                }
            } catch (e) {
                console.error("Fetch suggestions failed", e);
                slider.innerHTML = '<div class="w-full py-14 text-center"><p class="text-rose-600 font-semibold text-xs mb-2">Error loading suggestions</p><button type="button" onclick="fetchSuggestions()" class="text-xs font-semibold text-[#004F42] hover:underline">Retry</button></div>';
            }
        }

        async function addToCartFromModal(pid, btn) {
            const icon = btn.querySelector('i');
            const originalClass = icon.className;
            icon.className = 'fas fa-spinner fa-spin text-[11px]';
            btn.disabled = true;

            const formData = new FormData();
            formData.append('product_id', pid);
            formData.append('quantity', 1);

            try {
                const res = await fetch(BASE_URL + 'api/cart.php?action=add', { method: 'POST', body: formData });
                const data = await res.json();

                if (data.success) {
                    icon.className = 'fas fa-check text-[11px]';
                    btn.classList.remove('bg-[#004F42]', 'hover:bg-[#003b31]');
                    btn.classList.add('bg-emerald-600');
                    refreshCheckoutSummary();

                    setTimeout(() => {
                        icon.className = 'fas fa-plus text-[11px]';
                        btn.classList.remove('bg-emerald-600');
                        btn.classList.add('bg-[#004F42]', 'hover:bg-[#003b31]');
                        btn.disabled = false;
                    }, 1500);
                } else {
                    icon.className = originalClass;
                    btn.disabled = false;
                    showToast(data.message || 'Unable to add item', 'error');
                }
            } catch (e) {
                icon.className = originalClass;
                btn.disabled = false;
                showToast("System error. Please try again.", 'error');
                console.error("Add failed", e);
            }
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const fields = document.querySelectorAll('#step-1 [data-field]');
            fields.forEach((input) => {
                const key = input.getAttribute('data-field');
                if (!key) return;

                input.addEventListener('input', () => {
                    if (key === 'phone') {
                        input.value = input.value.replace(/[^0-9+\s\-]/g, '');
                    } else if (key === 'zip') {
                        input.value = input.value.replace(/[^0-9]/g, '').slice(0, 6);
                        fetchShippingMethods();
                    }
                    validateCheckoutField(key, false);
                });

                input.addEventListener('blur', () => {
                    if (key === 'email') {
                        input.value = input.value.trim().toLowerCase();
                    } else if (key !== 'zip') {
                        input.value = input.value.trim().replace(/\s+/g, ' ');
                    }
                    input.dataset.touched = '1';
                    validateCheckoutField(key, true);
                });

                // Show green check quietly on valid pre-filled Magic Checkout values
                if (input.value.trim() !== '') {
                    validateCheckoutField(key, false);
                }
            });

            // Re-hydrate any server-returned validation errors
            const hasServerErrors = SERVER_FIELD_ERRORS && typeof SERVER_FIELD_ERRORS === 'object' && Object.keys(SERVER_FIELD_ERRORS).length > 0;
            if (hasServerErrors) {
                Object.keys(SERVER_FIELD_ERRORS).forEach((k) => {
                    const input = document.querySelector(`#step-1 [data-field="${k}"]`);
                    if (input) {
                        input.dataset.touched = '1';
                        setFieldVisualState(k, input, SERVER_FIELD_ERRORS[k], true);
                    }
                });
                const banner = document.getElementById('step1-validation-banner');
                if (banner) banner.classList.remove('hidden');
            }

            const zipInput = document.getElementById('zip_input');
            const urlParams = new URLSearchParams(window.location.search);
            const wantsPaymentStep = urlParams.get('step') === 'payment' && !hasServerErrors;

            if (zipInput && zipInput.value.trim().length === 6) {
                if (wantsPaymentStep) {
                    await fetchShippingMethods();
                } else {
                    fetchShippingMethods();
                }
            }

            if (wantsPaymentStep) {
                const step1Res = validateAllStep1(false);
                const zipReady = !zipInput || shippingState.serviceable;
                if (step1Res && step1Res.valid && zipReady && typeof goToStep === 'function') {
                    goToStep(2);
                }
            }
        });
    </script>

</body>
</html>


