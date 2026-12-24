<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . get_url('login.php'));
    exit;
}

$user = fetch_one("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

$query_orders = "SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count 
                 FROM orders o 
                 WHERE o.user_id = ? 
                 ORDER BY o.created_at DESC";

$pagination = get_pagination_data($query_orders, [$_SESSION['user_id']], 5);
$orders = $pagination['records'];

// Fetch all for stats
$all_orders = fetch_all("SELECT total, order_status FROM orders WHERE user_id = ?", [$_SESSION['user_id']]);
$total_spent = 0;
$active_orders_count = 0;
foreach ($all_orders as $o) {
    if ($o['order_status'] != 'cancelled') {
        $total_spent += $o['total'];
    }
    if (in_array($o['order_status'], ['pending', 'confirmed', 'shipped', 'out_for_delivery'], true)) {
        $active_orders_count++;
    }
}

$active_user_tab = 'account';
$first_name = explode(' ', trim($user['name'] ?? 'Friend'))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'My Account';
    $page_description = 'Manage your DRIYUM profile, view order history, and track your active snack shipments.';
    include 'includes/head.php'; 
    ?>
</head>
<body class="bg-[#f6f7f5] font-sans text-slate-900">

    <?php include 'includes/header.php'; ?>

    <main class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 min-h-[75vh]">
        
        <!-- ACCOUNT HEADER BANNER -->
        <section class="bg-[#004F42] rounded-2xl md:rounded-3xl p-6 md:p-8 text-white mb-6 lg:mb-8 border border-emerald-950/20 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-center gap-4 md:gap-5">
                    <div class="w-14 h-14 md:w-16 md:h-16 bg-[#19DC7E] rounded-2xl flex items-center justify-center text-[#002A23] font-heading font-bold text-2xl shrink-0">
                        <?php echo htmlspecialchars(strtoupper(substr($user['name'] ?? 'D', 0, 1))); ?>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-2xl md:text-3xl font-heading font-bold text-white leading-tight truncate">
                            Hello, <?php echo htmlspecialchars($first_name); ?>
                        </h1>
                        <p class="text-emerald-100/80 text-xs md:text-sm mt-1 tabular-nums">
                            Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                        </p>
                    </div>
                </div>
                
                <div class="grid grid-cols-3 gap-3 md:gap-4 w-full md:w-auto pt-4 md:pt-0 border-t md:border-t-0 border-white/15 tabular-nums">
                    <div class="bg-white/10 rounded-xl px-3.5 py-2.5 md:px-5 md:py-3">
                        <div class="text-[11px] text-emerald-100/75 font-medium">Total Spent</div>
                        <div class="text-lg md:text-xl font-heading font-bold text-white mt-0.5">₹<?php echo number_format($total_spent); ?></div>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3.5 py-2.5 md:px-5 md:py-3">
                        <div class="text-[11px] text-emerald-100/75 font-medium">Orders</div>
                        <div class="text-lg md:text-xl font-heading font-bold text-white mt-0.5"><?php echo count($all_orders); ?></div>
                    </div>
                    <div class="bg-white/10 rounded-xl px-3.5 py-2.5 md:px-5 md:py-3">
                        <div class="text-[11px] text-emerald-100/75 font-medium">Active</div>
                        <div class="text-lg md:text-xl font-heading font-bold text-[#19DC7E] mt-0.5"><?php echo $active_orders_count; ?></div>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">
            
            <?php include 'includes/user_sidebar.php'; ?>

            <!-- MAIN CONTENT -->
            <div class="flex-1 min-w-0 w-full space-y-6">
                
                <!-- RECENT ORDERS -->
                <section>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-lg md:text-xl font-heading font-bold text-slate-900">Your Orders</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Recent shipments, invoices, and order status updates</p>
                        </div>
                        <a href="<?php echo get_url('shop'); ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-[#004F42] hover:underline self-start sm:self-auto">
                            <i class="fas fa-plus text-[10px]" aria-hidden="true"></i>
                            <span>New Order</span>
                        </a>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="bg-white rounded-2xl p-10 md:p-14 text-center border border-slate-200/80 shadow-2xs">
                            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-[#004F42] flex items-center justify-center mx-auto mb-4 text-xl border border-emerald-100">
                                <i class="fas fa-box-open" aria-hidden="true"></i>
                            </div>
                            <h3 class="text-lg font-heading font-bold text-slate-900 mb-1.5">No orders yet</h3>
                            <p class="text-slate-500 text-sm mb-6 max-w-sm mx-auto">Your order history is empty. Explore our fresh dry fruits and snacks to place your first order.</p>
                            <a href="<?php echo get_url('shop'); ?>" class="inline-flex items-center justify-center gap-2 bg-[#004F42] hover:bg-[#003a31] text-white px-6 py-3 rounded-xl text-sm font-semibold transition-colors">
                                <span>Browse Shop</span>
                                <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3.5">
                            <?php foreach ($orders as $order): 
                                $can_invoice = is_admin() || in_array($order['order_status'], ['confirmed', 'shipped', 'delivered'], true);
                            ?>
                            <article class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 hover:border-[#004F42]/35 shadow-2xs transition-colors">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-center text-[#004F42] shrink-0">
                                            <i class="fas fa-box text-sm" aria-hidden="true"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                                <span class="text-sm sm:text-base font-heading font-bold text-slate-900 tabular-nums">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                                                <span class="text-xs text-slate-400 tabular-nums"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize <?php echo get_status_color($order['order_status']); ?>">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-80"></span>
                                                    <?php echo htmlspecialchars(str_replace('_', ' ', $order['order_status'])); ?>
                                                </span>
                                                <span class="text-xs text-slate-500 tabular-nums">
                                                    <?php echo (int)$order['item_count']; ?> item<?php echo $order['item_count'] > 1 ? 's' : ''; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center justify-between sm:justify-end gap-4 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                                        <div class="sm:text-right">
                                            <div class="text-[11px] text-slate-400 font-medium">Total</div>
                                            <div class="text-lg font-heading font-bold text-slate-900 tabular-nums">₹<?php echo number_format($order['total']); ?></div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <?php if ($can_invoice): ?>
                                                <a href="<?php echo get_url('invoice.php?id=' . urlencode($order['order_number'])); ?>" target="_blank" class="px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors inline-flex items-center gap-1.5" title="View Invoice">
                                                    <i class="fas fa-file-invoice text-[11px]" aria-hidden="true"></i>
                                                    <span class="hidden sm:inline">Invoice</span>
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?php echo get_url('track.php?id=' . urlencode($order['order_number'])); ?>" class="px-4 py-2 rounded-xl bg-[#004F42] hover:bg-[#003a31] text-white text-xs font-semibold transition-colors inline-flex items-center gap-1.5 whitespace-nowrap">
                                                <span>Track</span>
                                                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-6">
                            <?php echo render_pagination($pagination['total_pages'], $pagination['current_page']); ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- ACCOUNT QUICK CARD -->
                <section class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#004F42] flex items-center justify-center shrink-0 border border-emerald-100">
                            <i class="fas fa-shield-alt text-sm" aria-hidden="true"></i>
                        </div>
                        <div>
                            <div class="font-heading font-bold text-sm text-slate-900">Account Details & Security</div>
                            <p class="text-xs text-slate-500 mt-0.5">Signed in as <span class="font-medium text-slate-700"><?php echo htmlspecialchars($user['email']); ?></span>. Update your name or password anytime.</p>
                        </div>
                    </div>
                    <a href="<?php echo get_url('settings'); ?>" class="px-4 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-800 text-xs font-semibold transition-colors inline-flex items-center justify-center gap-2 shrink-0">
                        <span>Account Settings</span>
                        <i class="fas fa-chevron-right text-[10px]" aria-hidden="true"></i>
                    </a>
                </section>

            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
