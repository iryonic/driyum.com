<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . get_url('login?redirect=wishlist'));
    exit;
}

$user_id = $_SESSION['user_id'];
$products = fetch_all(
    "SELECT p.*, c.name as category_name
     FROM products p
     JOIN wishlist w ON p.id = w.product_id
     JOIN categories c ON p.category_id = c.id
     WHERE w.user_id = ? AND p.is_active = 1
     ORDER BY w.created_at DESC",
    [$user_id]
);

$saved_count = count($products);
$page_title = 'Saved Wishlist';
$active_user_tab = 'wishlist';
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

            <!-- Portal Header Banner -->
            <section class="bg-[#004F42] rounded-2xl p-6 sm:p-8 text-white">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold text-[#19DC7E]">Saved collection</p>
                        <h1 class="!text-2xl sm:!text-3xl font-heading font-bold text-white mt-1">My Wishlist</h1>
                        <p class="text-sm text-emerald-100/80 mt-1.5 tabular-nums">
                            <?php echo $saved_count; ?> <?php echo $saved_count === 1 ? 'item' : 'items'; ?> saved for your next order
                        </p>
                    </div>
                    <a href="<?php echo get_url('shop'); ?>"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold text-white transition-colors shrink-0">
                        <i class="fas fa-store text-[11px] text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Browse Store</span>
                    </a>
                </div>
            </section>

            <?php if (empty($products)): ?>
                <section class="bg-white rounded-2xl border border-slate-200/80 p-10 sm:p-14 text-center shadow-sm">
                    <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mx-auto mb-5">
                        <i class="far fa-heart text-xl" aria-hidden="true"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-slate-900 mb-2">Your wishlist is empty</h3>
                    <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
                        Save your favourite dried fruits and snacks while browsing so you can come back and order them anytime.
                    </p>
                    <a href="<?php echo get_url('shop'); ?>"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                        <span>Explore Snacks</span>
                        <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                    </a>
                </section>
            <?php else: ?>
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    <?php foreach ($products as $p):
                        $price = (float)($p['price'] ?? 0);
                        $original_price = (float)($p['original_price'] ?? 0);
                        $discount = (int)($p['discount_percentage'] ?? 0);
                        $stock = (int)($p['stock'] ?? 0);
                        $product_url = get_url('product/' . $p['slug']);
                    ?>
                        <article class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:border-slate-300 transition-colors flex flex-col">
                            <div class="relative aspect-[4/3] bg-slate-50 overflow-hidden group">
                                <a href="<?php echo htmlspecialchars($product_url); ?>" class="block w-full h-full">
                                    <img src="<?php echo htmlspecialchars(get_url('assets/images/products/' . $p['image'])); ?>"
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         loading="lazy"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                </a>

                                <?php if ($discount > 0 || $stock <= 0): ?>
                                    <div class="absolute top-3 left-3 flex flex-col gap-1.5 pointer-events-none">
                                        <?php if ($discount > 0): ?>
                                            <span class="px-2.5 py-1 rounded-lg bg-[#004F42] text-[#19DC7E] text-[11px] font-bold tabular-nums">
                                                <?php echo $discount; ?>% off
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($stock <= 0): ?>
                                            <span class="px-2.5 py-1 rounded-lg bg-slate-900/85 text-white text-[11px] font-semibold">
                                                Sold out
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <button type="button"
                                        onclick="toggleWishlist(<?php echo (int)$p['id']; ?>, this)"
                                        aria-label="Remove <?php echo htmlspecialchars($p['name']); ?> from wishlist"
                                        class="wishlist-btn active absolute top-3 right-3 w-9 h-9 rounded-xl bg-white/95 border border-slate-200/80 flex items-center justify-center shadow-sm hover:bg-rose-50 transition-colors cursor-pointer">
                                    <i class="fas fa-heart text-rose-500 text-sm" aria-hidden="true"></i>
                                </button>
                            </div>

                            <div class="p-5 flex-1 flex flex-col">
                                <p class="text-xs font-medium text-slate-500 mb-1 truncate">
                                    <?php echo htmlspecialchars($p['category_name']); ?>
                                </p>
                                <a href="<?php echo htmlspecialchars($product_url); ?>" class="block mb-4">
                                    <h3 class="font-heading font-bold text-base text-slate-900 hover:text-[#004F42] transition-colors line-clamp-2">
                                        <?php echo htmlspecialchars($p['name']); ?>
                                    </h3>
                                </a>

                                <div class="mt-auto pt-3.5 border-t border-slate-100 flex items-center justify-between gap-3">
                                    <div class="flex items-baseline gap-2 tabular-nums">
                                        <span class="text-lg font-heading font-bold text-slate-900">
                                            ₹<?php echo number_format($price); ?>
                                        </span>
                                        <?php if ($original_price > $price): ?>
                                            <span class="text-xs text-slate-400 line-through">
                                                ₹<?php echo number_format($original_price); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($stock > 0): ?>
                                        <button type="button"
                                                onclick="addToCart(<?php echo (int)$p['id']; ?>, this)"
                                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs font-semibold transition-colors cursor-pointer shrink-0">
                                            <i class="fas fa-bag-shopping text-[11px]" aria-hidden="true"></i>
                                            <span>Add to Cart</span>
                                        </button>
                                    <?php else: ?>
                                        <span class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400 text-xs font-semibold shrink-0">
                                            Out of stock
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
