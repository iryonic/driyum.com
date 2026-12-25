<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$req_id = (int)($_GET['id'] ?? 0);
$req_num = sanitize_input($_GET['num'] ?? '');
$req_status = strtolower(trim((string)($_GET['status'] ?? 'cancelled')));
if (!in_array($req_status, ['cancelled', 'failed', 'verification_failed', 'init_failed'], true)) {
    $req_status = 'cancelled';
}

$session_issue = $_SESSION['last_payment_issue'] ?? null;
$order = null;

if ($req_id > 0) {
    $fetched = fetch_one("SELECT id, user_id, order_number, total, order_status, payment_status FROM orders WHERE id = ?", [$req_id]);
    if ($fetched) {
        $is_session_match = is_array($session_issue) && ((int)($session_issue['order_id'] ?? 0) === (int)$fetched['id']);
        $is_owner = is_logged_in() && !empty($fetched['user_id']) && ((int)$fetched['user_id'] === (int)$_SESSION['user_id']);

        if ($is_session_match || $is_owner || is_admin()) {
            // If webhook or verification already confirmed payment, forward to confirmation page
            if (($fetched['payment_status'] ?? '') === 'paid' && ($fetched['order_status'] ?? '') !== 'pending_payment') {
                unset($_SESSION['last_payment_issue'], $_SESSION['checkout_guest_form'], $_SESSION['cart'], $_SESSION['coupon']);
                header("Location: " . get_url('order-success') . "?id=" . (int)$fetched['id'] . "&num=" . urlencode($fetched['order_number']));
                exit;
            }
            $order = $fetched;
        }
    }
}

$display_order_num = $order['order_number'] ?? ($session_issue['order_number'] ?? ($req_num !== '' ? $req_num : ''));
if (is_array($session_issue) && !empty($session_issue['status']) && !isset($_GET['status'])) {
    $req_status = (string)$session_issue['status'];
}

$is_gateway_failure = in_array($req_status, ['failed', 'verification_failed', 'init_failed'], true);
$headline = $is_gateway_failure ? 'Payment Failed' : 'Payment Cancelled';

$has_cart = !empty($_SESSION['cart']);
$cod_enabled = get_setting('payment_cod_enabled', 'on') === 'on';
$online_enabled = get_setting('payment_online_enabled', 'on') === 'on';

$guest_suffix = !is_logged_in() ? 'mode=guest&' : '';
$retry_online_url = get_url('checkout') . '?' . $guest_suffix . 'step=payment&retry_method=razorpay';
$retry_cod_url = get_url('checkout') . '?' . $guest_suffix . 'step=payment&retry_method=cod';

$emblem_ring_color = $is_gateway_failure ? '#F43F5E' : '#F59E0B';
$emblem_fill_color = $is_gateway_failure ? '#E11D48' : '#D97706';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = $headline;
    $page_description = 'Your payment was not completed. Retry payment or choose Cash on Delivery.';
    $load_swiper = false;
    $load_gsap = false;
    $load_storefront_js = false;
    $load_chunky_css = false;
    $minimal_fonts = true;
    include 'includes/head.php';
    ?>
    <style>
        @keyframes card-enter {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes draw-ring {
            from { stroke-dashoffset: 100; }
            to { stroke-dashoffset: 0; }
        }
        @keyframes fill-emblem {
            0% { transform: scale(0.84); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes draw-cross {
            0% { stroke-dashoffset: 100; }
            100% { stroke-dashoffset: 0; }
        }
        @keyframes settle-emblem {
            0% { transform: scale(1); }
            45% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
        .fail-enter {
            animation: card-enter 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .cross-emblem {
            animation: settle-emblem 0.4s cubic-bezier(0.22, 1, 0.36, 1) 1.12s both;
        }
        .cross-ring {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: draw-ring 0.55s cubic-bezier(0.65, 0, 0.35, 1) 0.15s forwards;
        }
        .cross-fill {
            transform-box: fill-box;
            transform-origin: center;
            animation: fill-emblem 0.35s cubic-bezier(0.22, 1, 0.36, 1) 0.52s both;
        }
        .cross-line-1 {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: draw-cross 0.28s cubic-bezier(0.22, 1, 0.36, 1) 0.68s forwards;
        }
        .cross-line-2 {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: draw-cross 0.28s cubic-bezier(0.22, 1, 0.36, 1) 0.90s forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            .fail-enter, .cross-emblem, .cross-ring, .cross-fill, .cross-line-1, .cross-line-2 {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
                stroke-dashoffset: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6">

    <main class="w-full max-w-md flex flex-col items-center">
        <a href="<?php echo get_url(''); ?>" class="mb-6" aria-label="Driyum Home">
            <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="w-24">
        </a>

        <section class="fail-enter w-full bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 text-center shadow-sm">
            <!-- Animated Cross Emblem -->
            <div class="cross-emblem w-20 h-20 mx-auto mb-5 flex items-center justify-center" role="img" aria-label="<?php echo htmlspecialchars($headline); ?>">
                <svg class="w-20 h-20" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                    <circle cx="32" cy="32" r="28" stroke="<?php echo $emblem_ring_color; ?>" stroke-opacity="0.22" stroke-width="3"/>
                    <circle class="cross-fill" cx="32" cy="32" r="25" fill="<?php echo $emblem_fill_color; ?>"/>
                    <circle class="cross-ring" cx="32" cy="32" r="28" pathLength="100" transform="rotate(-90 32 32)" stroke="<?php echo $emblem_ring_color; ?>" stroke-width="3" stroke-linecap="round"/>
                    <path class="cross-line-1" d="M23 23L41 41" pathLength="100" stroke="#FFFFFF" stroke-width="4.2" stroke-linecap="round"/>
                    <path class="cross-line-2" d="M41 23L23 41" pathLength="100" stroke="#FFFFFF" stroke-width="4.2" stroke-linecap="round"/>
                </svg>
            </div>

            <!-- Concise Message -->
            <h1 class="!text-2xl font-heading font-bold text-slate-900">
                <?php echo htmlspecialchars($headline); ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1.5">
                <?php if ($display_order_num !== ''): ?>
                    Order <span class="font-mono font-semibold text-slate-700">#<?php echo htmlspecialchars($display_order_num); ?></span> was not completed.
                <?php else: ?>
                    Your payment was not completed.
                <?php endif; ?>
            </p>

            <!-- Action Buttons -->
            <div class="mt-7 space-y-3">
                <?php if ($has_cart && $online_enabled): ?>
                    <a href="<?php echo htmlspecialchars($retry_online_url); ?>"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                        <i class="fas fa-rotate-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Retry Payment</span>
                    </a>
                <?php endif; ?>

                <?php if ($has_cart && $cod_enabled): ?>
                    <a href="<?php echo htmlspecialchars($retry_cod_url); ?>"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-900 border border-slate-300 text-sm font-semibold transition-colors">
                        <i class="fas fa-truck-fast text-xs text-[#004F42]" aria-hidden="true"></i>
                        <span>Pay via Cash on Delivery</span>
                    </a>
                <?php endif; ?>

                <?php if (!$has_cart || (!$online_enabled && !$cod_enabled)): ?>
                    <a href="<?php echo get_url('shop'); ?>"
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                        <span>Return to Store</span>
                        <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($has_cart): ?>
                <div class="mt-6 pt-5 border-t border-slate-100">
                    <a href="<?php echo get_url('cart'); ?>" class="text-xs font-semibold text-slate-400 hover:text-[#004F42] transition-colors">
                        Back to Shopping Bag
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>
