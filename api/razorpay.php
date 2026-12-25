<?php
session_start();
require_once '../config/database.php';
require_once '../config/payment.php';
require_once '../vendor/autoload.php';

use Razorpay\Api\Api;

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'create_order') {
    // Recalculate Total on Server to prevent tampering
    require_once '../includes/functions.php';
    require_once '../includes/checkout_validation.php';
    $conn = get_db_connection();

    $val_res = driyum_validate_shipping_data($_POST);
    if (!$val_res['valid']) {
        echo json_encode([
            'success' => false,
            'message' => $val_res['summary_error'] ?: 'Please complete all required shipping fields accurately.',
            'errors' => $val_res['errors'],
        ]);
        exit;
    }
    $clean_ship = $val_res['clean'];
    
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }

    $subtotal = 0;
    $cart_ids = array_map('intval', array_keys($_SESSION['cart']));
    if (empty($cart_ids)) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }
    $ids = implode(',', $cart_ids);
    $products = fetch_all("SELECT id, price FROM products WHERE id IN ($ids)");
    foreach($products as $p) {
        $subtotal += $p['price'] * $_SESSION['cart'][$p['id']];
    }

    $coupon_discount = 0;
    if (isset($_SESSION['coupon'])) {
        $coupon_val = validate_coupon($_SESSION['coupon']['code'], $subtotal);
        if ($coupon_val['valid']) {
            $coupon_discount = $coupon_val['discount'];
        }
    }

    $shipping = (float)($_POST['shipping_cost'] ?? 0);
    $tax_perc = (float)get_setting('tax_percentage', 5);
    $tax_rate = $tax_perc / 100;
    
    $taxable_amount = max(0, $subtotal - $coupon_discount + $shipping);
    $tax = ceil($taxable_amount * $tax_rate);
    $final_total = ($subtotal - $coupon_discount) + $shipping + $tax;

    $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

    try {
        $first_name = sanitize_input($clean_ship['first_name']);
        $last_name = sanitize_input($clean_ship['last_name']);
        $email = sanitize_input($clean_ship['email']);
        $phone = sanitize_input($clean_ship['phone']);
        $address = sanitize_input($clean_ship['address']);
        $city = sanitize_input($clean_ship['city']);
        $state = sanitize_input($clean_ship['state']);
        $zip_code = sanitize_input($clean_ship['zip']);
        $shipping_method_id = (int)($_POST['shipping_method_id'] ?? 0);

        $order_number = 'ORD-' . strtoupper(uniqid());
        $user_id = is_logged_in() ? $_SESSION['user_id'] : null;

        $shipping_details = json_encode([
            'name' => $first_name . ' ' . $last_name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'zip' => $zip_code
        ]);

        $final_affiliate_id = null;
        $final_affiliate_commission = 0;
        $final_affiliate_discount = 0;
        if (isset($_SESSION['affiliate'])) {
            $aff_data = $_SESSION['affiliate'];
            $final_affiliate_id = $aff_data['id'];
            $final_affiliate_discount = floor($subtotal * ($aff_data['discount'] / 100));
            $d_subtotal = $subtotal - $final_affiliate_discount - $coupon_discount;
            $final_affiliate_commission = floor(max(0, $d_subtotal) * ($aff_data['commission'] / 100));
        }

        $total_discount_db = $coupon_discount + $final_affiliate_discount;

        $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, affiliate_id, subtotal, discount, affiliate_commission, shipping_cost, total, payment_method, order_status, shipping_address, shipping_method_id, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'razorpay', 'pending_payment', ?, ?, 'pending')");
        $stmt->bind_param("siidddddsi", $order_number, $user_id, $final_affiliate_id, $subtotal, $total_discount_db, $final_affiliate_commission, $shipping, $final_total, $shipping_details, $shipping_method_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Draft order creation failed: " . $stmt->error);
        }
        $internal_order_id = $stmt->insert_id;

        // Insert Items
        foreach($products as $p) {
            $pid = $p['id'];
            $qty = $_SESSION['cart'][$pid];
            $price = $p['price'];
            $line_subtotal = $price * $qty;
            execute_query("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)", [$internal_order_id, $pid, $qty, $price, $line_subtotal]);
        }

        $orderData = [
            'receipt'         => $order_number,
            'amount'          => round($final_total * 100),
            'currency'        => RAZORPAY_CURRENCY,
            'payment_capture' => 1,
            'notes'           => [
                'internal_order_id' => $internal_order_id,
                'order_number' => $order_number
            ]
        ];

        $razorpayOrder = $api->order->create($orderData);

        $_SESSION['checkout_guest_form'] = $clean_ship;
        $_SESSION['last_payment_issue'] = [
            'order_id' => $internal_order_id,
            'order_number' => $order_number,
            'amount' => $final_total,
            'status' => 'cancelled',
            'reason' => '',
            'created_at' => date('Y-m-d H:i:s'),
        ];

        echo json_encode([
            'success' => true,
            'order_id' => $razorpayOrder['id'],
            'internal_id' => $internal_order_id,
            'order_number' => $order_number,
            'amount' => $orderData['amount'],
            'currency' => RAZORPAY_CURRENCY,
            'key' => RAZORPAY_KEY_ID,
            'name' => RAZORPAY_COMPANY_NAME,
            'description' => RAZORPAY_DESCRIPTION,
            'color' => RAZORPAY_THEME_COLOR
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} elseif ($action === 'verify_payment') {
    $api = new Api(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

    $success = true;
    $error = "Payment Verification Failed";

    if (empty($_POST['razorpay_payment_id']) === false) {
        try {
            $attributes = [
                'razorpay_order_id' => $_POST['razorpay_order_id'],
                'razorpay_payment_id' => $_POST['razorpay_payment_id'],
                'razorpay_signature' => $_POST['razorpay_signature']
            ];

            $api->utility->verifyPaymentSignature($attributes);
        } catch(Exception $e) {
            $success = false;
            $error = 'Razorpay Error : ' . $e->getMessage();
        }
    } else {
        $success = false;
    }

    if ($success) {
        $_SESSION['payment_verified'] = true;
        $_SESSION['razorpay_payment_id'] = $_POST['razorpay_payment_id'];
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $error]);
    }
} elseif ($action === 'mark_failed') {
    require_once '../includes/functions.php';
    $conn = get_db_connection();

    $internal_id = (int)($_POST['internal_id'] ?? 0);
    $status = strtolower(trim((string)($_POST['status'] ?? 'cancelled')));
    if (!in_array($status, ['cancelled', 'failed', 'verification_failed'], true)) {
        $status = 'cancelled';
    }
    $reason = trim(substr(sanitize_input($_POST['reason'] ?? ''), 0, 250));
    $error_code = trim(substr(sanitize_input($_POST['error_code'] ?? ''), 0, 80));
    $failed_payment_id = trim(substr(sanitize_input($_POST['razorpay_payment_id'] ?? ''), 0, 120));

    $session_issue = $_SESSION['last_payment_issue'] ?? null;
    $order_number = is_array($session_issue) ? ($session_issue['order_number'] ?? '') : '';
    $amount = is_array($session_issue) ? ($session_issue['amount'] ?? null) : null;

    if ($internal_id > 0) {
        $order = fetch_one("SELECT id, user_id, order_number, total, order_status, payment_status FROM orders WHERE id = ?", [$internal_id]);
        if ($order) {
            $is_session_owner = is_array($session_issue) && ((int)($session_issue['order_id'] ?? 0) === $internal_id);
            $is_user_owner = is_logged_in() && !empty($order['user_id']) && ((int)$order['user_id'] === (int)$_SESSION['user_id']);

            if (($is_session_owner || $is_user_owner || is_admin()) && $order['order_status'] === 'pending_payment' && $order['payment_status'] !== 'paid') {
                $db_pay_status = ($status === 'cancelled') ? 'cancelled' : 'failed';
                $stmt_upd = $conn->prepare("UPDATE orders SET payment_status = ? WHERE id = ? AND order_status = 'pending_payment'");
                $stmt_upd->bind_param("si", $db_pay_status, $internal_id);
                $stmt_upd->execute();

                $history_note = ($status === 'cancelled')
                    ? 'Payment window closed before completion by customer.'
                    : ('Online payment incomplete: ' . ($reason !== '' ? $reason : 'Gateway declined or interrupted'));
                if ($error_code !== '') {
                    $history_note .= " [$error_code]";
                }
                if ($failed_payment_id !== '') {
                    $history_note .= " (Ref: $failed_payment_id)";
                }
                execute_query("INSERT INTO order_status_history (order_id, status, notes) VALUES (?, 'pending_payment', ?)", [$internal_id, $history_note]);

                $order_number = $order['order_number'];
                $amount = $order['total'];
            }
        }
    }

    $_SESSION['last_payment_issue'] = [
        'order_id' => $internal_id,
        'order_number' => $order_number,
        'amount' => $amount,
        'status' => $status,
        'reason' => $reason,
        'error_code' => $error_code,
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $redirect_url = get_url('payment-failed') . '?status=' . urlencode($status);
    if ($internal_id > 0) {
        $redirect_url .= '&id=' . $internal_id;
    }
    if ($order_number !== '') {
        $redirect_url .= '&num=' . urlencode($order_number);
    }

    echo json_encode([
        'success' => true,
        'redirect_url' => $redirect_url,
    ]);
}
?>


