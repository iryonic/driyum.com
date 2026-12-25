<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Handle Quantity Updates
if (isset($_POST['update_qty'])) {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);
    if ($pid > 0) {
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $_SESSION['cart'][$pid] = $qty;
        }
    }
    header("Location: " . get_url('cart'));
    exit;
}

// Handle Remove
if (isset($_GET['remove'])) {
    $pid = (int)$_GET['remove'];
    unset($_SESSION['cart'][$pid]);
    header("Location: " . get_url('cart'));
    exit;
}

// Fetch Cart Data
$products = [];
$subtotal = 0;
$total_items = 0;
if (!empty($_SESSION['cart'])) {
    $cart_keys = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($cart_keys), '?'));
    $sql = "SELECT * FROM products WHERE id IN ($placeholders)";
    $fetched_products = fetch_all($sql, array_values($cart_keys));
    $valid_ids = [];
    foreach ($fetched_products as $fp) {
        $q = (int)($_SESSION['cart'][$fp['id']] ?? 0);
        if ($q > 0) {
            $products[] = $fp;
            $valid_ids[] = $fp['id'];
            $subtotal += (float)$fp['price'] * $q;
            $total_items += $q;
        }
    }
    // Clean any invalid/zero keys cleanly
    foreach (array_keys($_SESSION['cart']) as $cid) {
        if (!in_array($cid, $valid_ids, true)) {
            unset($_SESSION['cart'][$cid]);
        }
    }
}

// Free Shipping Logic
$shipping_threshold = (float)get_setting('free_shipping_threshold', 499);
$progress = $shipping_threshold > 0 ? min(100, ($subtotal / $shipping_threshold) * 100) : 100;
$remaining = max(0, $shipping_threshold - $subtotal);

// Coupon Logic
$coupon_discount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon_val = validate_coupon($_SESSION['coupon']['code'], $subtotal);
    if ($coupon_val['valid']) {
        $coupon_discount = (float)$coupon_val['discount'];
        $_SESSION['coupon']['discount'] = $coupon_discount;
    } else {
        unset($_SESSION['coupon']);
    }
}

$tax_perc = (float)get_setting('tax_percentage', 5);
$shipping_cost = ($remaining <= 0 ? 0 : 50);
$taxable_amount = max(0, $subtotal - $coupon_discount + $shipping_cost);
$tax_amount = ceil($taxable_amount * ($tax_perc / 100));
$grand_total = ($subtotal - $coupon_discount) + $shipping_cost + $tax_amount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Shopping Bag';
    $page_description = "Review your selected Driyum packs, check delivery estimates, apply promo codes, and proceed to secure checkout.";
    include 'includes/head.php';
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

    <?php include 'includes/header.php'; ?>

    <main class="min-h-[75vh]">
        <!-- Editorial Banner -->
        <section class="bg-[#004F42] text-white">
            <div class="container mx-auto px-4 lg:px-8 py-8 sm:py-10 max-w-6xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-[#19DC7E] mb-1">Review bag</p>
                        <div class="flex items-center gap-3 flex-wrap">
                            <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white">Your Shopping Bag</h1>
                            <?php if ($total_items > 0): ?>
                                <span class="px-2.5 py-0.5 rounded-lg bg-white/10 border border-white/15 text-xs font-semibold text-[#19DC7E] tabular-nums">
                                    <?php echo $total_items; ?> <?php echo $total_items === 1 ? 'item' : 'items'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <a href="<?php echo get_url('shop'); ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold text-white transition-colors shrink-0 self-start sm:self-auto">
                        <i class="fas fa-arrow-left text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Continue Shopping</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 max-w-6xl">
            <?php if (empty($products)): ?>
                <div class="max-w-lg mx-auto bg-white rounded-2xl border border-slate-200/80 p-10 sm:p-14 text-center shadow-sm">
                    <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mx-auto mb-5">
                        <i class="fas fa-bag-shopping text-xl" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-slate-900 mb-2">Your shopping bag is empty</h3>
                    <p class="text-sm text-slate-500 mb-6">
                        Explore our naturally dehydrated fruit crisps, Kashmiri Hokh Suin vegetables, and value combos.
                    </p>
                    <a href="<?php echo get_url('shop'); ?>"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                        <span>Browse Collection</span>
                        <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                    <!-- Left Column: Shipping Progress & Bag Items -->
                    <div class="lg:col-span-8 space-y-4">

                        <!-- Free Shipping Progress Tracker -->
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-900">
                                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-[#004F42] flex items-center justify-center shrink-0">
                                        <i class="fas <?php echo $remaining > 0 ? 'fa-truck-fast' : 'fa-circle-check'; ?> text-xs" aria-hidden="true"></i>
                                    </span>
                                    <?php if ($remaining > 0): ?>
                                        <span class="tabular-nums">Add <strong class="text-[#004F42]">₹<?php echo number_format($remaining); ?></strong> more to unlock Free Shipping</span>
                                    <?php else: ?>
                                        <span class="text-[#004F42]">You have unlocked Free Shipping on this order</span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-xs font-semibold text-slate-500 tabular-nums shrink-0">
                                    <?php echo round($progress); ?>%
                                </span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-[#004F42] rounded-full transition-all duration-500"
                                     style="width: <?php echo round($progress, 1); ?>%;"></div>
                            </div>
                        </div>

                        <!-- Cart Item Rows -->
                        <div class="space-y-3">
                            <?php foreach ($products as $p):
                                $pid = (int)$p['id'];
                                $qty = (int)$_SESSION['cart'][$pid];
                                $unit_price = (float)$p['price'];
                                $line_total = $unit_price * $qty;
                                $stock = (int)($p['stock'] ?? 0);
                                $weight_label = '';
                                if (!empty($p['weight'])) {
                                    $weight_label = (is_numeric($p['weight']) && $p['weight'] < 10)
                                        ? ($p['weight'] * 1000) . 'g'
                                        : (string)$p['weight'];
                                }
                            ?>
                                <article class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm hover:border-slate-300 transition-colors flex flex-col sm:flex-row sm:items-center gap-4">
                                    <div class="flex items-center gap-4 flex-1 min-w-0">
                                        <a href="<?php echo htmlspecialchars(product_url($p['slug'])); ?>"
                                           class="w-20 h-20 sm:w-24 sm:h-24 bg-slate-50 rounded-xl border border-slate-200/70 p-1.5 flex-shrink-0 overflow-hidden block">
                                            <img src="<?php echo htmlspecialchars(get_product_image_url($p['image'])); ?>"
                                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(get_url('assets/images/placeholder.png')); ?>';"
                                                 class="w-full h-full object-contain rounded-lg"
                                                 alt="<?php echo htmlspecialchars($p['name']); ?>">
                                        </a>

                                        <div class="min-w-0 flex-1">
                                            <a href="<?php echo htmlspecialchars(product_url($p['slug'])); ?>"
                                               class="font-heading font-bold text-base sm:text-lg text-slate-900 hover:text-[#004F42] transition-colors line-clamp-1 block">
                                                <?php echo htmlspecialchars($p['name']); ?>
                                            </a>
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-slate-500 tabular-nums">
                                                <?php if ($weight_label !== ''): ?>
                                                    <span>Pack: <?php echo htmlspecialchars($weight_label); ?></span>
                                                <?php endif; ?>
                                                <span>Unit price: ₹<?php echo number_format($unit_price); ?></span>
                                            </div>
                                            <?php if ($stock <= 0): ?>
                                                <p class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/80 text-[11px] font-semibold">
                                                    <i class="fas fa-circle-exclamation text-[10px]" aria-hidden="true"></i>
                                                    <span>Currently out of stock</span>
                                                </p>
                                            <?php elseif ($stock < $qty): ?>
                                                <p class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/80 text-[11px] font-semibold tabular-nums">
                                                    <i class="fas fa-circle-exclamation text-[10px]" aria-hidden="true"></i>
                                                    <span>Only <?php echo $stock; ?> left in stock</span>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Controls & Line Price -->
                                    <div class="flex items-center justify-between sm:justify-end gap-4 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 shrink-0">
                                        <form action="" method="POST" class="inline-flex items-center bg-slate-50 rounded-xl border border-slate-200/80 overflow-hidden">
                                            <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                                            <input type="hidden" name="update_qty" value="1">
                                            <button type="submit"
                                                    name="quantity"
                                                    value="<?php echo $qty - 1; ?>"
                                                    aria-label="Decrease quantity"
                                                    class="w-9 h-9 flex items-center justify-center text-xs text-slate-600 hover:bg-white hover:text-slate-900 transition-colors cursor-pointer">
                                                <i class="fas fa-minus" aria-hidden="true"></i>
                                            </button>
                                            <span class="font-heading font-bold text-sm text-slate-900 w-9 text-center tabular-nums">
                                                <?php echo $qty; ?>
                                            </span>
                                            <button type="submit"
                                                    name="quantity"
                                                    value="<?php echo $qty + 1; ?>"
                                                    aria-label="Increase quantity"
                                                    class="w-9 h-9 flex items-center justify-center text-xs text-slate-600 hover:bg-white hover:text-slate-900 transition-colors cursor-pointer">
                                                <i class="fas fa-plus" aria-hidden="true"></i>
                                            </button>
                                        </form>

                                        <div class="text-right min-w-[82px]">
                                            <div class="font-heading font-bold text-lg text-slate-900 tabular-nums">
                                                ₹<?php echo number_format($line_total); ?>
                                            </div>
                                            <a href="?remove=<?php echo $pid; ?>"
                                               class="inline-flex items-center gap-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700 mt-0.5">
                                                <i class="fas fa-trash-alt text-[10px]" aria-hidden="true"></i>
                                                <span>Remove</span>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Right Column: Summary Sidebar -->
                    <aside class="lg:col-span-4 lg:sticky lg:top-24">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-5">
                            <div class="pb-4 border-b border-slate-100">
                                <h3 class="font-heading font-bold text-lg text-slate-900">Order Summary</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Apply promo code or check PIN delivery options</p>
                            </div>

                            <!-- Coupon -->
                            <div>
                                <?php if (isset($_SESSION['coupon'])): ?>
                                    <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-xl px-4 py-3 flex items-center justify-between gap-3">
                                        <div>
                                            <p class="text-[11px] font-semibold text-[#004F42]">Coupon applied</p>
                                            <div class="font-heading font-bold text-sm text-slate-900">
                                                <?php echo htmlspecialchars($_SESSION['coupon']['code']); ?>
                                            </div>
                                        </div>
                                        <button type="button"
                                                onclick="removeCoupon()"
                                                aria-label="Remove coupon"
                                                class="w-8 h-8 bg-white hover:bg-rose-50 text-rose-600 border border-slate-200/80 rounded-lg flex items-center justify-center transition-colors cursor-pointer">
                                            <i class="fas fa-times text-xs" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <div class="flex gap-2">
                                        <input type="text"
                                               id="coupon-code"
                                               placeholder="Promo code"
                                               onkeydown="if(event.key==='Enter'){event.preventDefault();applyCoupon();}"
                                               class="flex-1 min-w-0 bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white rounded-xl px-3.5 py-2.5 outline-none transition-all font-medium text-xs sm:text-sm text-slate-900 uppercase placeholder:normal-case placeholder:text-slate-400">
                                        <button type="button"
                                                onclick="applyCoupon()"
                                                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-[#004F42] text-white text-xs font-semibold transition-colors cursor-pointer shrink-0">
                                            Apply
                                        </button>
                                    </div>
                                    <div id="coupon-message" class="text-xs font-semibold mt-2"></div>
                                <?php endif; ?>
                            </div>

                            <!-- Pincode Delivery Checker -->
                            <div class="pt-4 border-t border-slate-100">
                                <label for="cart_pincode" class="block text-xs font-semibold text-slate-600 mb-2">
                                    Check delivery by PIN code
                                </label>
                                <div class="flex gap-2">
                                    <input type="text"
                                           id="cart_pincode"
                                           maxlength="6"
                                           placeholder="6-digit PIN"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                           onkeydown="if(event.key==='Enter'){event.preventDefault();checkCartShipping();}"
                                           class="flex-1 min-w-0 bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white rounded-xl px-3.5 py-2.5 outline-none text-xs sm:text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 tabular-nums">
                                    <button type="button"
                                            onclick="checkCartShipping()"
                                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-[#004F42] text-slate-700 hover:text-white border border-slate-200/80 text-xs font-semibold transition-colors cursor-pointer shrink-0">
                                        Check
                                    </button>
                                </div>
                                <div id="cart_shipping_result" class="mt-3 hidden space-y-2"></div>
                            </div>

                            <!-- Price Breakdown -->
                            <div class="space-y-2.5 pt-4 border-t border-slate-100 text-sm tabular-nums">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Subtotal</span>
                                    <span class="font-semibold text-slate-900">₹<?php echo number_format($subtotal); ?></span>
                                </div>

                                <?php if ($coupon_discount > 0): ?>
                                    <div class="flex justify-between text-emerald-700 font-medium">
                                        <span>Discount (<?php echo htmlspecialchars($_SESSION['coupon']['code']); ?>)</span>
                                        <span class="font-semibold">- ₹<?php echo number_format($coupon_discount); ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex justify-between">
                                    <span class="text-slate-500">Estimated shipping</span>
                                    <span class="font-semibold <?php echo $remaining <= 0 ? 'text-emerald-700' : 'text-slate-900'; ?>">
                                        <?php echo $remaining <= 0 ? 'Free' : '₹50'; ?>
                                    </span>
                                </div>

                                <div class="flex justify-between">
                                    <span class="text-slate-500">Tax (<?php echo $tax_perc; ?>%)</span>
                                    <span class="font-semibold text-slate-900">₹<?php echo number_format($tax_amount); ?></span>
                                </div>
                            </div>

                            <!-- Grand Total -->
                            <div class="pt-4 border-t border-dashed border-slate-200 flex items-baseline justify-between">
                                <div>
                                    <span class="text-sm font-semibold text-slate-700 block">Estimated Total</span>
                                    <span class="text-[11px] text-slate-400">Including applicable taxes</span>
                                </div>
                                <span id="cart-total-display" class="text-2xl sm:text-3xl font-bold font-heading text-[#004F42] tabular-nums">
                                    ₹<?php echo number_format($grand_total); ?>
                                </span>
                            </div>

                            <a href="<?php echo get_url('checkout'); ?>"
                               class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                                <span>Proceed to Checkout</span>
                                <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                            </a>

                            <div class="pt-2 flex flex-col items-center gap-2.5 text-center border-t border-slate-100">
                                <p class="text-xs text-slate-400 flex items-center gap-1.5">
                                    <i class="fas fa-shield-halved text-[#004F42]" aria-hidden="true"></i>
                                    <span>256-bit Encrypted Checkout</span>
                                </p>
                                <img src="<?php echo htmlspecialchars(get_url('assets/images/razorpay-icon.png')); ?>" alt="Razorpay" class="h-8 w-auto opacity-65">
                            </div>
                        </div>
                    </aside>

                </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
    function escapeCartHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function applyCoupon() {
        const input = document.getElementById('coupon-code');
        const messageEl = document.getElementById('coupon-message');
        const code = input ? input.value.trim() : '';
        const total = <?php echo (float)$subtotal; ?>;

        if (!code) return;

        messageEl.className = "text-xs font-semibold mt-2 text-slate-400";
        messageEl.textContent = "Validating...";

        const formData = new FormData();
        formData.append('code', code);
        formData.append('total', total);

        try {
            const res = await fetch('<?php echo get_url('api/validate_coupon.php'); ?>', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                messageEl.className = "text-xs font-semibold mt-2 text-emerald-700";
                messageEl.textContent = data.message;
                setTimeout(() => location.reload(), 650);
            } else {
                messageEl.className = "text-xs font-semibold mt-2 text-rose-600";
                messageEl.textContent = data.message;
            }
        } catch (e) {
            messageEl.className = "text-xs font-semibold mt-2 text-rose-600";
            messageEl.textContent = "Error applying coupon";
        }
    }

    async function removeCoupon() {
        await fetch('<?php echo get_url('api/cart.php'); ?>?action=remove_coupon', { method: 'POST' });
        location.reload();
    }

    async function checkCartShipping() {
        const pincodeInput = document.getElementById('cart_pincode');
        const pincode = pincodeInput ? pincodeInput.value.trim() : '';
        const resultDiv = document.getElementById('cart_shipping_result');

        if (!pincode || pincode.length < 6) {
            if (typeof showToast === 'function') showToast('Please enter a valid 6-digit PIN code', 'warning');
            return;
        }

        resultDiv.innerHTML = '<div class="flex items-center gap-2 text-xs text-slate-500 font-medium py-2"><i class="fas fa-spinner fa-spin text-[#004F42]"></i><span>Checking delivery rates...</span></div>';
        resultDiv.classList.remove('hidden');

        try {
            const response = await fetch(`<?php echo get_url('api/shipping.php'); ?>?pincode=${encodeURIComponent(pincode)}`);
            const data = await response.json();

            if (data.success && data.methods && data.methods.length > 0) {
                let html = '<div class="space-y-2 pt-2 border-t border-slate-100">';
                data.methods.forEach(m => {
                    const costLabel = Number(m.cost) === 0 ? '<span class="text-emerald-700">Free</span>' : '₹' + Number(m.cost).toLocaleString('en-IN');
                    html += `
                        <div class="bg-emerald-50/70 p-3 rounded-xl border border-emerald-200/70 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-heading font-bold text-xs text-slate-900">${escapeCartHtml(m.display_name)}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">Delivered in ${parseInt(m.min_days, 10)}-${parseInt(m.max_days, 10)} days</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="font-heading font-bold text-sm text-[#004F42] tabular-nums">${costLabel}</p>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                resultDiv.innerHTML = html;
            } else {
                resultDiv.innerHTML = `<div class="p-3 bg-rose-50 text-rose-700 border border-rose-200/80 rounded-xl text-xs font-semibold flex items-center gap-2"><i class="fas fa-circle-exclamation shrink-0"></i><span>${escapeCartHtml(data.message || 'Delivery not available for this PIN code.')}</span></div>`;
            }
        } catch (e) {
            resultDiv.innerHTML = '<div class="p-3 bg-rose-50 text-rose-700 border border-rose-200/80 rounded-xl text-xs font-semibold">Error checking delivery options.</div>';
        }
    }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
