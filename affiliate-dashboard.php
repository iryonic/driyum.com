<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Auth Check
if (!isset($_SESSION['user_id'])) {
    header("Location: " . get_url('login.php?redirect=affiliate-dashboard.php'));
    exit;
}

// Affiliate Check
$aff = fetch_one("SELECT * FROM affiliates WHERE user_id = ?", [$_SESSION['user_id']]);

if (!$aff) {
    header("Location: " . get_url('index.php'));
    exit;
}

if ($aff['is_approved'] == 0) {
    // Waiting approval
    echo "<script>alert('Your creator account is pending approval.'); window.location.href='" . get_url('index.php') . "';</script>";
    exit;
}

if ($aff['status'] != 'active') {
    die("Your affiliate account is suspended.");
}

// Fetch Stats
$query_orders = "SELECT * FROM orders WHERE affiliate_id = ? ORDER BY created_at DESC";
$pagination = get_pagination_data($query_orders, [$aff['id']], 10);
$orders = $pagination['records'];

$total_earned = $aff['total_earnings'];
$total_orders = $pagination['total_records'];

// Fetch all for commission calculation
$all_aff_orders = fetch_all("SELECT affiliate_commission, order_status FROM orders WHERE affiliate_id = ?", [$aff['id']]);

// Calculate pending vs paid (mock logic for now, using order status)
$pending_comm = 0;
foreach($all_aff_orders as $o) {
    if($o['order_status'] == 'pending' || $o['order_status'] == 'shipped') {
        $pending_comm += $o['affiliate_commission'];
    }
}

$referral_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/" . $aff['code'];

$page_title = 'Creator Dashboard';
$active_user_tab = 'affiliate';
$portal_is_affiliate = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

<?php include 'includes/header.php'; ?>

<main class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 min-h-[75vh]">
    <div class="flex flex-col lg:flex-row gap-6 lg:gap-8 items-start">

        <?php include 'includes/user_sidebar.php'; ?>

        <div class="flex-1 min-w-0 w-full space-y-6">

            <!-- Portal Header & Referral Link -->
            <section class="bg-[#004F42] rounded-2xl p-6 sm:p-8 text-white space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-[#19DC7E]">Creator partner</p>
                        <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white mt-1">Creator Hub</h1>
                        <p class="text-sm text-emerald-100/80 mt-1.5">
                            Share your referral link and track commissions on every delivered order.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-xs font-semibold text-white shrink-0 self-start sm:self-auto tabular-nums">
                        <i class="fas fa-tag text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Code: <?php echo htmlspecialchars($aff['code']); ?></span>
                    </span>
                </div>

                <!-- Copy Referral Link Bar -->
                <div class="bg-white/10 border border-white/15 rounded-xl p-2 pl-3.5 flex flex-col sm:flex-row sm:items-center gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <span class="text-xs font-semibold text-[#19DC7E] shrink-0">Your link</span>
                        <input type="text"
                               readonly
                               value="<?php echo htmlspecialchars($referral_link, ENT_QUOTES, 'UTF-8'); ?>"
                               onclick="this.select();"
                               aria-label="Your referral link"
                               class="w-full min-w-0 bg-transparent text-xs sm:text-sm font-mono text-white/95 focus:outline-none truncate">
                    </div>
                    <button type="button"
                            id="copy-ref-btn"
                            onclick="copyReferralLink(this)"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-[#19DC7E] hover:bg-[#15c56f] text-[#003b31] text-xs font-bold transition-colors cursor-pointer shrink-0">
                        <i class="fas fa-copy text-[11px]" aria-hidden="true"></i>
                        <span>Copy Link</span>
                    </button>
                </div>
            </section>

            <!-- KPI Cards -->
            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <span class="text-xs font-semibold text-slate-500">Total earnings</span>
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-[#004F42] flex items-center justify-center">
                            <i class="fas fa-indian-rupee-sign text-xs" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="text-3xl font-heading font-bold text-slate-900 tabular-nums">
                        ₹<?php echo number_format((float)$total_earned); ?>
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5 tabular-nums">
                        ₹<?php echo number_format((float)$pending_comm); ?> pending payout
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <span class="text-xs font-semibold text-slate-500">Referred orders</span>
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                            <i class="fas fa-bag-shopping text-xs" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="text-3xl font-heading font-bold text-slate-900 tabular-nums">
                        <?php echo number_format((int)$total_orders); ?>
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Lifetime attributed orders
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <span class="text-xs font-semibold text-slate-500">Commission rate</span>
                        <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                            <i class="fas fa-percent text-xs" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="text-3xl font-heading font-bold text-[#004F42] tabular-nums">
                        <?php echo floatval($aff['commission_rate']); ?>%
                    </div>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Active code: <span class="font-mono font-semibold text-slate-700"><?php echo htmlspecialchars($aff['code']); ?></span>
                    </p>
                </div>
            </section>

            <!-- Recent Referrals -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-heading font-bold text-slate-900">Recent Referrals</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Order attribution and commission breakdown</p>
                    </div>
                    <span class="text-xs font-medium text-slate-500 tabular-nums">
                        <?php echo number_format((int)$total_orders); ?> total
                    </span>
                </div>

                <?php if (empty($orders)): ?>
                    <div class="px-6 py-14 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-share-nodes text-lg" aria-hidden="true"></i>
                        </div>
                        <h4 class="text-base font-heading font-bold text-slate-900 mb-1">No referrals yet</h4>
                        <p class="text-sm text-slate-500 max-w-sm mx-auto">
                            Copy your link above and share it with your audience to start earning commissions.
                        </p>
                    </div>
                <?php else: ?>
                    <!-- Mobile Referral Cards -->
                    <div class="md:hidden divide-y divide-slate-100">
                        <?php foreach ($orders as $o):
                            $status_key = strtolower($o['order_status'] ?? 'pending');
                            $status_class = match ($status_key) {
                                'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                'confirmed' => 'bg-teal-50 text-teal-700 border-teal-200/80',
                                'shipped', 'out_for_delivery' => 'bg-sky-50 text-sky-700 border-sky-200/80',
                                'cancelled', 'failed' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                                default => 'bg-amber-50 text-amber-700 border-amber-200/80',
                            };
                        ?>
                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-bold text-slate-900 tabular-nums">
                                        #<?php echo htmlspecialchars($o['order_number']); ?>
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border capitalize <?php echo $status_class; ?>">
                                        <?php echo htmlspecialchars(str_replace('_', ' ', $status_key)); ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between text-xs text-slate-500 tabular-nums">
                                    <span><?php echo date('M d, Y', strtotime($o['created_at'])); ?></span>
                                    <span>Sale: <strong class="text-slate-800">₹<?php echo number_format((float)$o['total']); ?></strong></span>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs tabular-nums">
                                    <span class="text-slate-500">Your commission</span>
                                    <span class="font-heading font-bold text-[#004F42] text-sm">₹<?php echo number_format((float)$o['affiliate_commission']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="text-xs font-semibold text-slate-500 bg-slate-50/70 border-b border-slate-100">
                                    <th class="py-3.5 pl-6 pr-4">Date</th>
                                    <th class="py-3.5 px-4">Order ID</th>
                                    <th class="py-3.5 px-4">Order Total</th>
                                    <th class="py-3.5 px-4">Commission</th>
                                    <th class="py-3.5 pl-4 pr-6 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php foreach ($orders as $o):
                                    $status_key = strtolower($o['order_status'] ?? 'pending');
                                    $status_class = match ($status_key) {
                                        'delivered' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                        'confirmed' => 'bg-teal-50 text-teal-700 border-teal-200/80',
                                        'shipped', 'out_for_delivery' => 'bg-sky-50 text-sky-700 border-sky-200/80',
                                        'cancelled', 'failed' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                                        default => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                    };
                                ?>
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-4 pl-6 pr-4 text-slate-600 tabular-nums">
                                            <?php echo date('M d, Y', strtotime($o['created_at'])); ?>
                                        </td>
                                        <td class="py-4 px-4 font-mono font-semibold text-slate-900 tabular-nums">
                                            #<?php echo htmlspecialchars($o['order_number']); ?>
                                        </td>
                                        <td class="py-4 px-4 font-semibold text-slate-900 tabular-nums">
                                            ₹<?php echo number_format((float)$o['total']); ?>
                                        </td>
                                        <td class="py-4 px-4 font-bold text-[#004F42] tabular-nums">
                                            ₹<?php echo number_format((float)$o['affiliate_commission']); ?>
                                        </td>
                                        <td class="py-4 pl-4 pr-6 text-right">
                                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold border capitalize <?php echo $status_class; ?>">
                                                <?php echo htmlspecialchars(str_replace('_', ' ', $status_key)); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                        <div class="px-6 py-4 border-t border-slate-100">
                            <?php echo render_pagination($pagination['total_pages'], $pagination['current_page']); ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>

        </div>
    </div>
</main>

<script>
function copyReferralLink(btn) {
    const link = <?php echo json_encode($referral_link); ?>;
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(link).then(() => {
        if (typeof showToast === 'function') {
            showToast('Referral link copied!', 'success');
        }
        if (btn) {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check text-[11px]" aria-hidden="true"></i><span>Copied</span>';
            setTimeout(() => { btn.innerHTML = orig; }, 1800);
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>


