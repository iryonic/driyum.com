<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$query = sanitize_input($_GET['id'] ?? '');
$contact = sanitize_input($_GET['contact'] ?? '');
$order = null;
$items = [];
$history = [];

if ($query) {
    // If contact is provided, use it to verify
    if ($contact) {
        $order = fetch_one("SELECT * FROM orders WHERE (id = ? OR order_number = ?)", [$query, $query]);
        if ($order) {
            $shipping_addr = json_decode($order['shipping_address'], true);
            $order_email = $shipping_addr['email'] ?? '';
            $order_phone = $shipping_addr['phone'] ?? '';
            
            // Verify match (case insensitive for email)
            if (strtolower(trim($contact)) !== strtolower(trim($order_email)) && trim($contact) !== trim($order_phone)) {
                $order = null;
                $error = "Verification failed. Please check your contact details.";
            }
        }
    } else {
        // Search by ID/Number but check if user is logged in and owns it
        $order = fetch_one("SELECT * FROM orders WHERE (id = ? OR order_number = ?)", [$query, $query]);
        
        if ($order) {
           // Verification skip: If admin or if user is logged in and it's their order
           $is_owner = is_logged_in() && $order['user_id'] == $_SESSION['user_id'];
           $is_just_placed = isset($_SESSION['last_order_id']) && $_SESSION['last_order_id'] == $order['id'];
           
           if (!is_admin() && !$is_owner && !$is_just_placed) {
               $order = null;
               $needs_verify = true;
           }
        }
    }

    if ($order) {
        $items = fetch_all("SELECT oi.*, COALESCE(p.name, 'Archived Item') as name, COALESCE(p.image, 'assets/images/placeholder.png') as image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?", [$order['id']]);
        $history = fetch_all("SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at DESC", [$order['id']]);
        $shipping_addr = json_decode($order['shipping_address'], true);
        
        $shipping_method = null;
        if (!empty($order['shipping_method_id'])) {
            $shipping_method = fetch_one("SELECT * FROM shipping_methods WHERE id = ?", [$order['shipping_method_id']]);
        }
    }
}
$page_title = 'Track Your Order';
$page_description = "Track your DRIYUM shipment and watch your order journey from our store to your doorstep.";
$active_user_tab = 'track';
$viewer_logged_in = is_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head.php'; ?>
    <style>
        .timeline-item::before {
            content: '';
            position: absolute;
            left: 13px;
            top: 28px;
            bottom: -16px;
            width: 2px;
            background: #e2e8f0;
        }
        .timeline-item:last-child::before {
            display: none;
        }
    </style>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

<?php include 'includes/header.php'; ?>

<main class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 min-h-[75vh]">
    <?php if ($viewer_logged_in): ?>
        <div class="flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">
            <?php include 'includes/user_sidebar.php'; ?>
            <div class="flex-1 min-w-0 w-full space-y-6">
    <?php else: ?>
        <div class="max-w-5xl mx-auto space-y-6">
    <?php endif; ?>

            <!-- Search Banner & Form -->
            <section class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm">
                <div class="bg-[#004F42] px-6 py-6 sm:px-8 sm:py-7 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-[#19DC7E]">Shipment tracker</p>
                        <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white mt-1">Track Order</h1>
                        <p class="text-sm text-emerald-100/80 mt-1">
                            <?php echo $viewer_logged_in ? 'Enter an order number to view live fulfillment and courier updates.' : 'Enter your order number along with the checkout email or phone to view live updates.'; ?>
                        </p>
                    </div>
                    <?php if ($viewer_logged_in): ?>
                        <a href="<?php echo get_url('account'); ?>"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold text-white transition-colors shrink-0 self-start sm:self-auto">
                            <i class="fas fa-box-open text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                            <span>View All Orders</span>
                        </a>
                    <?php endif; ?>
                </div>

                <form action="<?php echo htmlspecialchars(get_url('track')); ?>" method="GET" class="p-6 sm:p-8 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                        <div class="<?php echo $viewer_logged_in ? 'md:col-span-5' : 'md:col-span-5'; ?>">
                            <label for="track-order-id" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                Order ID or number
                            </label>
                            <input id="track-order-id"
                                   type="text"
                                   name="id"
                                   value="<?php echo htmlspecialchars($query); ?>"
                                   required
                                   placeholder="e.g. ORD-123"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-semibold text-slate-900 placeholder:text-slate-400 outline-none transition-all tabular-nums">
                        </div>

                        <div class="<?php echo $viewer_logged_in ? 'md:col-span-4' : 'md:col-span-4'; ?>">
                            <label for="track-contact" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                Email or phone <?php echo $viewer_logged_in ? '<span class="font-normal text-slate-400">(if checking guest order)</span>' : '<span class="text-[#004F42]">*</span>'; ?>
                            </label>
                            <input id="track-contact"
                                   type="text"
                                   name="contact"
                                   value="<?php echo htmlspecialchars($contact); ?>"
                                   <?php echo $viewer_logged_in ? '' : 'required'; ?>
                                   placeholder="Email or mobile used at checkout"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-semibold text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                        </div>

                        <div class="md:col-span-3">
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer">
                                <i class="fas fa-magnifying-glass text-xs text-[#19DC7E]" aria-hidden="true"></i>
                                <span>Track Package</span>
                            </button>
                        </div>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="flex items-center gap-2.5 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-700 text-xs font-semibold">
                            <i class="fas fa-circle-exclamation shrink-0" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>
                </form>
            </section>

            <?php if ($order):
                $status_key = strtolower($order['order_status'] ?? 'pending');
                $is_cancelled = in_array($status_key, ['cancelled', 'failed'], true);
                $status_badge_class = match ($status_key) {
                    'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                    'confirmed' => 'bg-teal-50 text-teal-700 border-teal-200/80',
                    'shipped', 'out_for_delivery' => 'bg-sky-50 text-sky-700 border-sky-200/80',
                    'cancelled', 'failed' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                    default => 'bg-amber-50 text-amber-700 border-amber-200/80',
                };
                $steps = ['pending' => 1, 'confirmed' => 2, 'shipped' => 3, 'out_for_delivery' => 3, 'delivered' => 4];
                $current_step = $steps[$status_key] ?? 1;
                $progress_pct = match ($current_step) {
                    1 => 0,
                    2 => 33.33,
                    3 => $status_key === 'out_for_delivery' ? 82 : 66.66,
                    4 => 100,
                    default => 0,
                };
                $invoice_allowed = is_admin() || in_array($status_key, ['confirmed', 'shipped', 'delivered'], true);
                $invoice_url = get_url('invoice.php?id=' . $order['order_number']);
                if ($contact) {
                    $invoice_url .= '&contact=' . urlencode($contact);
                }
            ?>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- Left Column: Progress, Contents & Journey -->
                    <div class="lg:col-span-8 space-y-6">

                        <!-- Order Status & Progress Card -->
                        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-6 border-b border-slate-100">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2.5 mb-2">
                                        <span class="font-mono text-xs font-bold text-slate-500 tabular-nums">
                                            Order #<?php echo htmlspecialchars($order['order_number']); ?>
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border capitalize <?php echo $status_badge_class; ?>">
                                            <?php echo htmlspecialchars(str_replace('_', ' ', $status_key)); ?>
                                        </span>
                                    </div>
                                    <h3 class="text-xl sm:text-2xl font-heading font-bold text-slate-900">
                                        <?php echo $is_cancelled ? 'Order ' . ucfirst(str_replace('_', ' ', $status_key)) : 'Status: ' . ucwords(str_replace('_', ' ', $status_key)); ?>
                                    </h3>
                                    <?php if (!empty($order['created_at'])): ?>
                                        <p class="text-xs text-slate-500 mt-1 tabular-nums">
                                            Placed on <?php echo date('M d, Y \a\t h:i A', strtotime($order['created_at'])); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <?php if ($invoice_allowed): ?>
                                    <a href="<?php echo htmlspecialchars($invoice_url); ?>"
                                       target="_blank"
                                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs font-semibold transition-colors shrink-0">
                                        <i class="fas fa-file-invoice text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                                        <span>View Invoice</span>
                                    </a>
                                <?php else: ?>
                                    <div class="flex flex-col items-start sm:items-end shrink-0">
                                        <button type="button"
                                                onclick="if(typeof showToast==='function') showToast('Invoice is available once the order is confirmed.', 'info');"
                                                title="Order not confirmed yet."
                                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs font-semibold cursor-pointer">
                                            <i class="fas fa-lock text-[11px]" aria-hidden="true"></i>
                                            <span>Invoice Locked</span>
                                        </button>
                                        <span class="text-[11px] text-slate-400 mt-1">Available after confirmation</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($shipping_method && $status_key !== 'delivered' && !$is_cancelled):
                                $created_at = strtotime($order['created_at']);
                                $min_arrival = date('M d', strtotime("+{$shipping_method['min_days']} days", $created_at));
                                $max_arrival = date('M d', strtotime("+{$shipping_method['max_days']} days", $created_at));
                            ?>
                                <div class="p-4 sm:p-5 rounded-xl bg-emerald-50/70 border border-emerald-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-[#004F42] text-[#19DC7E] flex items-center justify-center shrink-0">
                                            <i class="fas fa-calendar-check text-sm" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs font-semibold text-[#004F42]">Estimated delivery window</p>
                                            <p class="text-base font-heading font-bold text-slate-900 tabular-nums">
                                                <?php echo htmlspecialchars("$min_arrival - $max_arrival"); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="sm:text-right pl-13 sm:pl-0">
                                        <p class="text-xs text-slate-500">Shipping method</p>
                                        <p class="text-sm font-semibold text-slate-900">
                                            <?php echo htmlspecialchars($shipping_method['display_name']); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($is_cancelled): ?>
                                <div class="p-4 sm:p-5 rounded-xl bg-rose-50 border border-rose-200/80 flex items-start gap-3.5">
                                    <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="fas fa-ban text-sm" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-heading font-bold text-rose-900">
                                            This order was <?php echo htmlspecialchars(str_replace('_', ' ', $status_key)); ?>
                                        </div>
                                        <p class="text-xs text-rose-700 mt-1">
                                            Check the journey history below or contact support if you need assistance with a refund or replacement.
                                        </p>
                                    </div>
                                </div>
                            <?php else:
                                $step_defs = [
                                    ['num' => 1, 'label' => 'Placed', 'icon' => 'fas fa-check'],
                                    ['num' => 2, 'label' => 'Confirmed', 'icon' => 'fas fa-thumbs-up'],
                                    ['num' => 3, 'label' => ($status_key === 'out_for_delivery' ? 'Out for Delivery' : 'Shipped'), 'icon' => 'fas fa-truck-fast'],
                                    ['num' => 4, 'label' => 'Delivered', 'icon' => 'fas fa-house-chimney-user'],
                                ];
                            ?>
                                <!-- Responsive 4-Step Progress Stepper -->
                                <div class="pt-2 pb-1">
                                    <div class="relative">
                                        <div class="absolute top-4 left-[12.5%] right-[12.5%] h-1 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-[#004F42] rounded-full transition-all duration-700"
                                                 style="width: <?php echo $progress_pct; ?>%;"></div>
                                        </div>

                                        <div class="relative z-10 grid grid-cols-4 gap-2">
                                            <?php foreach ($step_defs as $st):
                                                $done = $current_step >= $st['num'];
                                            ?>
                                                <div class="flex flex-col items-center text-center">
                                                    <div class="w-8 h-8 rounded-full border-2 border-white shadow-sm flex items-center justify-center text-[11px] transition-colors <?php echo $done ? 'bg-[#004F42] text-[#19DC7E]' : 'bg-slate-100 text-slate-400'; ?>">
                                                        <i class="<?php echo $st['icon']; ?>" aria-hidden="true"></i>
                                                    </div>
                                                    <span class="mt-2 text-[11px] font-semibold leading-tight <?php echo $done ? 'text-slate-900' : 'text-slate-400'; ?>">
                                                        <?php echo htmlspecialchars($st['label']); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Shipment Contents -->
                            <div class="pt-6 border-t border-slate-100">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-base font-heading font-bold text-slate-900">Shipment Contents</h3>
                                    <span class="text-xs text-slate-500 tabular-nums">
                                        <?php echo count($items); ?> <?php echo count($items) === 1 ? 'item' : 'items'; ?>
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <?php foreach ($items as $item): ?>
                                        <div class="flex items-center gap-3.5 bg-slate-50/80 p-3.5 rounded-xl border border-slate-200/70">
                                            <div class="w-14 h-14 bg-white rounded-xl border border-slate-200/70 p-1.5 shrink-0 overflow-hidden">
                                                <img src="<?php echo htmlspecialchars(get_url(ltrim($item['image'], './'))); ?>"
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                     class="w-full h-full object-contain">
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="font-heading font-semibold text-sm text-slate-900 truncate">
                                                    <?php echo htmlspecialchars($item['name']); ?>
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5 tabular-nums">
                                                    Qty: <?php echo (int)$item['quantity']; ?>
                                                </div>
                                            </div>
                                            <span class="font-heading font-bold text-sm text-slate-900 tabular-nums shrink-0">
                                                ₹<?php echo number_format((float)$item['price'] * (int)$item['quantity']); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </section>

                        <!-- Journey History Timeline -->
                        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
                            <h3 class="text-base font-heading font-bold text-slate-900 mb-6">Journey History</h3>
                            <?php if (empty($history)): ?>
                                <p class="text-sm text-slate-400">No status updates recorded yet.</p>
                            <?php else: ?>
                                <div class="space-y-6">
                                    <?php foreach ($history as $idx => $event): ?>
                                        <div class="relative pl-10 timeline-item">
                                            <div class="absolute left-0 top-0.5 w-7 h-7 rounded-full border-2 border-white shadow-sm flex items-center justify-center text-[10px] z-10 <?php echo $idx === 0 ? 'bg-[#004F42] text-[#19DC7E]' : 'bg-slate-100 text-slate-400'; ?>">
                                                <i class="fas fa-circle text-[6px]" aria-hidden="true"></i>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-1">
                                                <span class="font-heading font-bold text-sm text-slate-900 capitalize">
                                                    <?php echo htmlspecialchars(str_replace('_', ' ', $event['status'])); ?>
                                                </span>
                                                <span class="text-xs text-slate-400 tabular-nums">
                                                    <?php echo date('M d, h:i A', strtotime($event['created_at'])); ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($event['notes'])): ?>
                                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                                    <?php echo htmlspecialchars($event['notes']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- Right Column: Payment Summary, Destination & AWB -->
                    <aside class="lg:col-span-4 space-y-6">

                        <!-- Payment Summary -->
                        <div class="bg-[#004F42] text-white rounded-2xl p-6 shadow-sm">
                            <h3 class="text-xs font-semibold text-[#19DC7E] mb-4">Payment summary</h3>
                            <div class="space-y-3 text-sm tabular-nums">
                                <div class="flex justify-between">
                                    <span class="text-emerald-100/75">Subtotal</span>
                                    <span class="font-semibold">₹<?php echo number_format((float)$order['subtotal']); ?></span>
                                </div>
                                <?php if ((float)$order['discount'] > 0): ?>
                                    <div class="flex justify-between text-[#19DC7E]">
                                        <span>Discount</span>
                                        <span class="font-semibold">- ₹<?php echo number_format((float)$order['discount']); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="flex justify-between">
                                    <span class="text-emerald-100/75">Shipping</span>
                                    <span class="font-semibold">
                                        <?php echo (float)$order['shipping_cost'] == 0 ? 'Free' : '₹' . number_format((float)$order['shipping_cost']); ?>
                                    </span>
                                </div>
                                <?php
                                $tax = (float)$order['total'] - ((float)$order['subtotal'] - (float)$order['discount'] + (float)$order['shipping_cost']);
                                if ($tax > 0.01):
                                ?>
                                    <div class="flex justify-between">
                                        <span class="text-emerald-100/75">Processing fee</span>
                                        <span class="font-semibold">₹<?php echo number_format($tax, 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="flex justify-between items-baseline pt-4 border-t border-white/15">
                                    <span class="text-emerald-100/80 font-medium">Total paid</span>
                                    <span class="text-2xl font-heading font-bold text-[#19DC7E]">
                                        ₹<?php echo number_format((float)$order['total']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="mt-5 pt-4 border-t border-white/15 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-xs text-[#19DC7E]">
                                    <i class="fas fa-credit-card" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <p class="text-[11px] text-emerald-100/70">Payment method</p>
                                    <p class="text-xs font-semibold uppercase tracking-wide">
                                        <?php echo htmlspecialchars($order['payment_method']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Destination -->
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                            <h3 class="text-base font-heading font-bold text-slate-900 mb-4 flex items-center gap-2">
                                <i class="fas fa-location-dot text-[#004F42] text-sm" aria-hidden="true"></i>
                                <span>Shipping To</span>
                            </h3>
                            <div class="space-y-3">
                                <div>
                                    <div class="font-semibold text-sm text-slate-900">
                                        <?php echo htmlspecialchars($shipping_addr['name'] ?? 'N/A'); ?>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed mt-1.5">
                                        <?php echo htmlspecialchars($shipping_addr['address'] ?? ''); ?><br>
                                        <?php echo htmlspecialchars($shipping_addr['city'] ?? ''); ?>, <?php echo htmlspecialchars($shipping_addr['state'] ?? ''); ?> <?php echo htmlspecialchars($shipping_addr['zip'] ?? ''); ?>
                                    </p>
                                </div>
                                <?php if (!empty($shipping_addr['phone'])): ?>
                                    <div class="pt-3 border-t border-slate-100">
                                        <p class="text-xs text-slate-400">Contact phone</p>
                                        <p class="text-xs font-semibold text-slate-800 mt-0.5 tabular-nums">
                                            <?php echo htmlspecialchars($shipping_addr['phone']); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($order['tracking_number'])): ?>
                            <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-6 shadow-sm">
                                <div class="flex items-center gap-2 text-xs font-semibold text-[#004F42] mb-2">
                                    <i class="fas fa-barcode" aria-hidden="true"></i>
                                    <span>AWB tracking number</span>
                                </div>
                                <p class="text-xl font-heading font-bold text-slate-900 font-mono break-all tabular-nums">
                                    <?php echo htmlspecialchars($order['tracking_number']); ?>
                                </p>
                                <p class="text-xs text-slate-600 mt-1.5">
                                    Courier: <strong class="text-slate-800"><?php echo htmlspecialchars($shipping_method['carrier_name'] ?? 'India Post'); ?></strong>
                                </p>

                                <?php if (!empty($order['tracking_note'])): ?>
                                    <div class="mt-4 p-3.5 bg-white rounded-xl border border-emerald-200/70">
                                        <p class="text-[11px] font-semibold text-[#004F42] mb-1 flex items-center gap-1.5">
                                            <i class="fas fa-circle-info" aria-hidden="true"></i>
                                            <span>Courier update</span>
                                        </p>
                                        <p class="text-xs text-slate-700 leading-relaxed">
                                            <?php echo nl2br(htmlspecialchars($order['tracking_note'])); ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($order['dispatch_date'])): ?>
                                    <p class="text-xs text-slate-500 mt-4 tabular-nums">
                                        Dispatched on <?php echo date('M d, Y', strtotime($order['dispatch_date'])); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                    </aside>
                </div>

            <?php elseif ($query): ?>
                <section class="bg-white rounded-2xl border border-slate-200/80 p-10 sm:p-14 text-center shadow-sm">
                    <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mx-auto mb-5">
                        <i class="fas <?php echo isset($needs_verify) ? 'fa-shield-halved' : 'fa-magnifying-glass'; ?> text-xl" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-slate-900 mb-2">
                        <?php echo isset($needs_verify) ? 'Verification required' : 'Order not found'; ?>
                    </h3>
                    <?php if (isset($needs_verify)): ?>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                            For privacy, please enter the <span class="font-semibold text-slate-800">Email or Phone number</span> used during checkout in the verification field above.
                        </p>
                    <?php else: ?>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                            We could not locate an order matching <span class="font-mono font-semibold text-slate-800">"<?php echo htmlspecialchars($query); ?>"</span>.
                        </p>
                    <?php endif; ?>
                    <a href="<?php echo get_url('track'); ?>"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                        <i class="fas fa-rotate-left text-xs text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Try Another Search</span>
                    </a>
                </section>
            <?php endif; ?>

        </div>
    <?php if ($viewer_logged_in): ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>


