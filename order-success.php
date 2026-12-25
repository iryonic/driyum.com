<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$req_id = (int)($_GET['id'] ?? 0);
$req_num = sanitize_input($_GET['num'] ?? '');

$order = null;
if ($req_id > 0) {
    $order = fetch_one("SELECT * FROM orders WHERE id = ?", [$req_id]);
} elseif ($req_num !== '') {
    $order = fetch_one("SELECT * FROM orders WHERE order_number = ?", [$req_num]);
}

$shipping_method = null;
$order_items = [];

if ($order) {
    if (!empty($order['shipping_method_id'])) {
        $shipping_method = fetch_one("SELECT * FROM shipping_methods WHERE id = ?", [$order['shipping_method_id']]);
    }
    $order_items = fetch_all(
        "SELECT oi.*, COALESCE(p.name, 'Driyum Pack') AS product_name, p.image
         FROM order_items oi
         LEFT JOIN products p ON oi.product_id = p.id
         WHERE oi.order_id = ?",
        [$order['id']]
    );
}

$order_display_num = $order['order_number'] ?? ($req_num !== '' && $req_num !== 'N/A' ? $req_num : '');
$track_target = $order_display_num !== '' ? $order_display_num : ($req_id > 0 ? (string)$req_id : '');
$track_url = get_url('track') . ($track_target !== '' ? '?id=' . urlencode($track_target) : '');

// Estimated Delivery Window
$created_at = $order && !empty($order['created_at']) ? strtotime($order['created_at']) : time();
$min_days = 4;
$max_days = 6;

if ($order) {
    $address_data = json_decode((string)($order['shipping_address'] ?? ''), true);
    $pincode = is_array($address_data) ? ($address_data['zip'] ?? '') : '';
    $zone = $pincode !== '' ? get_shipping_zone($pincode) : null;

    if ($zone && ((int)($zone['min_days'] ?? 0) > 0 || (int)($zone['max_days'] ?? 0) > 0)) {
        $min_days = (int)($zone['min_days'] ?: 4);
        $max_days = (int)($zone['max_days'] ?: 6);
    } elseif ($shipping_method) {
        $min_days = (int)($shipping_method['min_days'] ?: 4);
        $max_days = (int)($shipping_method['max_days'] ?: 6);
    }
}

$min_date = date('M j', strtotime("+$min_days days", $created_at));
$max_date = date('M j', strtotime("+$max_days days", $created_at));
$eta_label = ($min_date === $max_date) ? $min_date : "$min_date – $max_date";

$is_cod = $order && strtolower((string)($order['payment_method'] ?? '')) === 'cod';
$payment_label = $is_cod ? 'Cash on Delivery' : 'Paid Online';

$support_email = get_setting('support_email', 'contact@driyum.com');
$first_name = '';
$can_personalize = $order && (
    ($req_num !== '' && strcasecmp($req_num, (string)$order['order_number']) === 0) ||
    (is_logged_in() && !empty($order['user_id']) && (int)$order['user_id'] === (int)$_SESSION['user_id'])
);
if ($can_personalize && !empty($order['shipping_address'])) {
    $addr = json_decode((string)$order['shipping_address'], true);
    if (is_array($addr) && !empty($addr['first_name'])) {
        $first_name = trim((string)$addr['first_name']);
    }
}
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

    <?php
    $page_title = 'Order Confirmed';
    $page_description = 'Your Driyum order is confirmed and being packed fresh.';
    $load_swiper = false;
    $load_gsap = false;
    $load_storefront_js = false;
    $load_chunky_css = false;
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
        @keyframes draw-check {
            0% { stroke-dashoffset: 100; }
            100% { stroke-dashoffset: 0; }
        }
        @keyframes settle-emblem {
            0% { transform: scale(1); }
            45% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
        .success-enter {
            animation: card-enter 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        .check-emblem {
            animation: settle-emblem 0.4s cubic-bezier(0.22, 1, 0.36, 1) 1.05s both;
        }
        .check-ring {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: draw-ring 0.55s cubic-bezier(0.65, 0, 0.35, 1) 0.15s forwards;
        }
        .check-fill {
            transform-box: fill-box;
            transform-origin: center;
            animation: fill-emblem 0.35s cubic-bezier(0.22, 1, 0.36, 1) 0.52s both;
        }
        .check-stroke {
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            animation: draw-check 0.48s cubic-bezier(0.22, 1, 0.36, 1) 0.68s forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            .success-enter, .check-emblem, .check-ring, .check-fill, .check-stroke {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
                stroke-dashoffset: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-[#FAF9F2] text-slate-900 font-sans antialiased min-h-screen flex items-center justify-center p-4 sm:p-6">

<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-T3LPLX64"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

    <main class="w-full max-w-lg flex flex-col items-center">
        <!-- Brand Anchor -->
        <a href="<?php echo get_url(''); ?>" class="mb-6" aria-label="Driyum Home">
            <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="Driyum" class="w-24">
        </a>

        <!-- Confirmation Card -->
        <section class="success-enter w-full bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">

            <!-- Celebration Header -->
            <div class="text-center">
                <div class="check-emblem w-20 h-20 mx-auto mb-5 flex items-center justify-center" role="img" aria-label="Order confirmed">
                    <svg class="w-20 h-20" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <circle cx="32" cy="32" r="28" stroke="#19DC7E" stroke-opacity="0.22" stroke-width="3"/>
                        <circle class="check-fill" cx="32" cy="32" r="25" fill="#004F42"/>
                        <circle class="check-ring" cx="32" cy="32" r="28" pathLength="100" transform="rotate(-90 32 32)" stroke="#19DC7E" stroke-width="3" stroke-linecap="round"/>
                        <path class="check-stroke" d="M21 33.5L28.5 41L44 24.5" pathLength="100" stroke="#19DC7E" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <h1 class="!text-2xl sm:!text-3xl font-cute font-bold text-slate-900 tracking-tight">
                    <?php echo $first_name !== '' ? 'Yay, ' . htmlspecialchars($first_name) . ' — Order Confirmed' : 'Yay, Order Confirmed'; ?>
                </h1>

                <p class="text-sm text-slate-500 mt-1.5">
                    Your Driyum goodies are queued for fresh packing.
                </p>

                <?php if ($order_display_num !== ''): ?>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <button type="button"
                                onclick="copyOrderNumber(this)"
                                data-order="<?php echo htmlspecialchars($order_display_num); ?>"
                                class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-[#f6f7f5] hover:bg-emerald-50 border border-slate-200/80 text-xs font-mono font-bold text-slate-800 transition-colors cursor-pointer">
                            <span>#<?php echo htmlspecialchars($order_display_num); ?></span>
                            <i class="fas fa-copy text-[11px] text-slate-400" aria-hidden="true"></i>
                        </button>
                        <?php if ($order): ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200/70 text-xs font-semibold text-[#004F42] tabular-nums">
                                <i class="fas <?php echo $is_cod ? 'fa-truck-fast' : 'fa-circle-check'; ?> text-[11px]" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($payment_label); ?> &middot; ₹<?php echo number_format((float)$order['total']); ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Delivery Journey Strip -->
            <div class="mt-7 p-4 sm:p-5 rounded-xl bg-[#f6f7f5] border border-slate-200/80">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="block text-xs font-medium text-slate-500">Estimated Delivery</span>
                        <span class="text-base sm:text-lg font-heading font-bold text-slate-900 tabular-nums"><?php echo htmlspecialchars($eta_label); ?></span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200/80 text-xs font-semibold text-[#004F42]">
                        <i class="fas fa-box-open text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Order Placed</span>
                    </span>
                </div>

                <!-- 4-Step Track -->
                <div class="relative pt-1">
                    <div class="grid grid-cols-4 gap-2 text-center relative z-10">
                        <div class="flex flex-col items-center gap-1.5">
                            <span class="w-7 h-7 rounded-full bg-[#004F42] text-[#19DC7E] flex items-center justify-center text-[11px]">
                                <i class="fas fa-check" aria-hidden="true"></i>
                            </span>
                            <span class="text-[11px] font-semibold text-[#004F42]">Placed</span>
                        </div>
                        <div class="flex flex-col items-center gap-1.5">
                            <span class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-400 flex items-center justify-center text-[11px]">
                                <i class="fas fa-box" aria-hidden="true"></i>
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">Packing</span>
                        </div>
                        <div class="flex flex-col items-center gap-1.5">
                            <span class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-400 flex items-center justify-center text-[11px]">
                                <i class="fas fa-truck-fast" aria-hidden="true"></i>
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">Shipped</span>
                        </div>
                        <div class="flex flex-col items-center gap-1.5">
                            <span class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-400 flex items-center justify-center text-[11px]">
                                <i class="fas fa-face-smile" aria-hidden="true"></i>
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">Delivered</span>
                        </div>
                    </div>
                    <div class="absolute top-[18px] left-[12.5%] right-[12.5%] h-0.5 bg-slate-200 -z-0">
                        <div class="h-full w-[16%] bg-[#19DC7E] rounded-full"></div>
                    </div>
                </div>
            </div>

            <!-- Ordered Snacks Chips (when order items loaded) -->
            <?php if (!empty($order_items)): ?>
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <?php foreach (array_slice($order_items, 0, 4) as $oi): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-xs text-slate-700">
                                <span class="font-medium truncate max-w-[150px]"><?php echo htmlspecialchars($oi['product_name']); ?></span>
                                <span class="text-slate-400 tabular-nums">&times;<?php echo (int)$oi['quantity']; ?></span>
                            </span>
                        <?php endforeach; ?>
                        <?php if (count($order_items) > 4): ?>
                            <span class="text-xs font-semibold text-slate-400">+<?php echo count($order_items) - 4; ?> more</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <a href="<?php echo htmlspecialchars($track_url); ?>"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                    <i class="fas fa-location-dot text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    <span>Track Order</span>
                </a>
                <a href="<?php echo get_url('shop'); ?>"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-900 border border-slate-300 text-sm font-semibold transition-colors">
                    <i class="fas fa-bag-shopping text-xs text-[#004F42]" aria-hidden="true"></i>
                    <span>Keep Shopping</span>
                </a>
            </div>
        </section>

        <!-- Quiet Footer Line -->
        <div class="mt-6 text-center text-xs text-slate-500">
            <span>Need help? <a href="mailto:<?php echo htmlspecialchars($support_email); ?>" class="font-semibold text-slate-700 hover:text-[#004F42] underline"><?php echo htmlspecialchars($support_email); ?></a></span>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script>
        function burstConfetti() {
            if (typeof confetti === 'undefined') return;
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const colors = ['#004F42', '#19DC7E', '#F67E42', '#FBBF24'];
            confetti({
                particleCount: 75,
                spread: 68,
                origin: { y: 0.58 },
                colors,
                zIndex: 1000
            });
            setTimeout(() => {
                confetti({
                    particleCount: 36,
                    angle: 60,
                    spread: 50,
                    origin: { x: 0.1, y: 0.65 },
                    colors,
                    zIndex: 1000
                });
                confetti({
                    particleCount: 36,
                    angle: 120,
                    spread: 50,
                    origin: { x: 0.9, y: 0.65 },
                    colors,
                    zIndex: 1000
                });
            }, 220);
        }

        function copyOrderNumber(btn) {
            const num = btn.getAttribute('data-order');
            if (!num || !navigator.clipboard) return;
            navigator.clipboard.writeText('#' + num).then(() => {
                const icon = btn.querySelector('i');
                if (!icon) return;
                icon.className = 'fas fa-check text-[11px] text-[#004F42]';
                setTimeout(() => {
                    icon.className = 'fas fa-copy text-[11px] text-slate-400';
                }, 1500);
            }).catch(() => {});
        }

        window.addEventListener('load', () => {
            <?php if ($order && !empty($order_items)): ?>
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({ ecommerce: null });
            window.dataLayer.push({
                event: 'purchase',
                ecommerce: {
                    transaction_id: <?php echo json_encode((string)$order['order_number']); ?>,
                    value: <?php echo (float)$order['total']; ?>,
                    tax: 0,
                    shipping: <?php echo (float)($order['shipping_cost'] ?? 0); ?>,
                    currency: 'INR',
                    items: [
                        <?php foreach ($order_items as $item): ?>
                        {
                            item_id: <?php echo json_encode((string)$item['product_id']); ?>,
                            item_name: <?php echo json_encode((string)$item['product_name']); ?>,
                            price: <?php echo (float)$item['price']; ?>,
                            quantity: <?php echo (int)$item['quantity']; ?>
                        },
                        <?php endforeach; ?>
                    ]
                }
            });
            <?php endif; ?>

            setTimeout(burstConfetti, 650);
        });
    </script>

</body>
</html>
