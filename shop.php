<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Filter Logic from URL
$cat_slug = isset($_GET['cat']) ? trim((string)$_GET['cat']) : null;
if ($cat_slug === '') $cat_slug = null;
$search = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
if ($search === '') $search = null;
$sort = isset($_GET['sort']) ? trim((string)$_GET['sort']) : 'default';
if (!in_array($sort, ['default', 'newest', 'price_asc', 'price_desc'], true)) {
    $sort = 'default';
}
$only_deals = isset($_GET['deals']) && $_GET['deals'] === '1';
$only_in_stock = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] === '1';

// Pagination
$limit = 20;
$page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($page - 1) * $limit;

// Build Query
$sql_base = " FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             WHERE p.is_active = 1";

$where_clause = "";
$params = [];
$active_cat_row = null;

if ($cat_slug) {
    if ($cat_slug === 'best-sellers') {
        $where_clause .= " AND p.is_featured = 1";
    } else {
        $active_cat_row = fetch_one("SELECT id, name, slug FROM categories WHERE slug = ? AND is_active = 1", [$cat_slug]);
        if ($active_cat_row) {
            if ($cat_slug === 'combos') {
                $where_clause .= " AND (p.category_id = ? OR p.is_combo = 1)";
                $params[] = $active_cat_row['id'];
            } else {
                $where_clause .= " AND p.category_id = ?";
                $params[] = $active_cat_row['id'];
            }
        }
    }
}

if ($search) {
    $where_clause .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
}

if ($only_deals) {
    $where_clause .= " AND ((p.discount_percentage IS NOT NULL AND p.discount_percentage > 0) OR (p.original_price IS NOT NULL AND p.original_price > p.price))";
}

if ($only_in_stock) {
    $where_clause .= " AND p.stock > 0";
}

// Total Count for Pagination
$count_res = fetch_one("SELECT COUNT(*) as total" . $sql_base . $where_clause, $params);
$total_items = (int)($count_res['total'] ?? 0);
$total_pages = max(1, (int)ceil($total_items / $limit));
if ($page > $total_pages && $total_items > 0) {
    $page = $total_pages;
    $offset = ($page - 1) * $limit;
}

// Sorting
switch ($sort) {
    case 'price_asc': $order_by = " ORDER BY CASE WHEN p.stock > 0 THEN 0 ELSE 1 END ASC, p.price ASC"; break;
    case 'price_desc': $order_by = " ORDER BY CASE WHEN p.stock > 0 THEN 0 ELSE 1 END ASC, p.price DESC"; break;
    case 'newest': $order_by = " ORDER BY CASE WHEN p.stock > 0 THEN 0 ELSE 1 END ASC, p.created_at DESC"; break;
    default: $order_by = " ORDER BY CASE WHEN p.stock > 0 THEN 0 ELSE 1 END ASC, p.sort_order ASC, p.id DESC"; break;
}

$sql = "SELECT p.*, c.name as category_name" . $sql_base . $where_clause . $order_by . " LIMIT $limit OFFSET $offset";
$products = fetch_all($sql, $params);

// Category & Quick Filter Counts + Real/Selected Thumbnails
$all_active_res = fetch_one("SELECT COUNT(*) AS cnt FROM products WHERE is_active = 1");
$all_active_count = (int)($all_active_res['cnt'] ?? 0);

$featured_res = fetch_one("SELECT COUNT(*) AS cnt FROM products WHERE is_active = 1 AND is_featured = 1");
$featured_count = (int)($featured_res['cnt'] ?? 0);
$featured_prod = $featured_count > 0
    ? fetch_one("SELECT image FROM products WHERE is_active = 1 AND is_featured = 1 AND image IS NOT NULL AND image != '' ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, sort_order ASC LIMIT 1")
    : null;
$featured_thumb = $featured_prod ? get_product_image_url($featured_prod['image']) : get_url('assets/images/logoicon.png');

$combos_extra_res = fetch_one("SELECT COUNT(*) AS cnt FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active = 1 AND (c.slug = 'combos' OR p.is_combo = 1)");
$combos_total_count = (int)($combos_extra_res['cnt'] ?? 0);

$categories = fetch_all(
    "SELECT c.*, COUNT(p.id) AS item_count,
            (SELECT p2.image FROM products p2
             WHERE p2.is_active = 1
               AND p2.image IS NOT NULL AND p2.image != ''
               AND (p2.category_id = c.id OR (c.slug = 'combos' AND p2.is_combo = 1))
             ORDER BY CASE WHEN p2.stock > 0 THEN 0 ELSE 1 END ASC, p2.sort_order ASC, p2.id DESC
             LIMIT 1) AS fallback_image
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
     WHERE c.is_active = 1
     GROUP BY c.id
     ORDER BY c.sort_order ASC"
);

foreach ($categories as &$cat_item) {
    if (($cat_item['slug'] ?? '') === 'combos') {
        $cat_item['item_count'] = $combos_total_count;
    } else {
        $cat_item['item_count'] = (int)($cat_item['item_count'] ?? 0);
    }
    $resolved_cat_img = !empty($cat_item['image']) ? get_product_image_url($cat_item['image']) : '';
    if ($resolved_cat_img !== '' && strpos($resolved_cat_img, 'placeholder.png') === false) {
        $cat_item['thumb_url'] = $resolved_cat_img;
    } else {
        $cat_item['thumb_url'] = !empty($cat_item['fallback_image'])
            ? get_product_image_url($cat_item['fallback_image'])
            : get_url('assets/images/logoicon.png');
    }
}
unset($cat_item);

// Fetch Wishlist IDs for active states
$wishlist_ids = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_res = fetch_all("SELECT product_id FROM wishlist WHERE user_id = ?", [$_SESSION['user_id']]);
    $wishlist_ids = array_column($wishlist_res, 'product_id');
}

// Clean Shop URL Builder preserving active filters (never includes ajax=1)
function build_shop_url(array $overrides = []): string {
    global $cat_slug, $search, $sort, $only_deals, $only_in_stock;
    $next_cat = array_key_exists('cat', $overrides) ? $overrides['cat'] : $cat_slug;
    $next_q = array_key_exists('q', $overrides) ? $overrides['q'] : $search;
    $next_sort = array_key_exists('sort', $overrides) ? $overrides['sort'] : $sort;
    $next_deals = array_key_exists('deals', $overrides) ? $overrides['deals'] : ($only_deals ? 1 : null);
    $next_stock = array_key_exists('in_stock', $overrides) ? $overrides['in_stock'] : ($only_in_stock ? 1 : null);
    $next_p = array_key_exists('p', $overrides) ? (int)$overrides['p'] : 1;

    $base = !empty($next_cat) ? category_url($next_cat) : get_url('shop');
    $query = [];
    if (!empty($next_q)) $query['q'] = $next_q;
    if (!empty($next_sort) && $next_sort !== 'default') $query['sort'] = $next_sort;
    if (!empty($next_deals)) $query['deals'] = 1;
    if (!empty($next_stock)) $query['in_stock'] = 1;
    if ($next_p > 1) $query['p'] = $next_p;

    return $base . (!empty($query) ? '?' . http_build_query($query) : '');
}

$active_cat_title = null;
if ($cat_slug === 'best-sellers') {
    $active_cat_title = 'Best Sellers';
} elseif ($active_cat_row) {
    $active_cat_title = $active_cat_row['name'];
} elseif ($cat_slug) {
    $active_cat_title = ucwords(str_replace('-', ' ', $cat_slug));
}

$has_active_filters = ($cat_slug !== null || $search !== null || $sort !== 'default' || $only_deals || $only_in_stock);

$page_title = 'The Snack Shop';
if ($search) $page_title = "Searching for '$search'";
elseif ($active_cat_title) $page_title = $active_cat_title . " Collection";

// Fragment Generators (shared across SSR and AJAX responses)
function render_shop_heading_html(?string $search, ?string $active_cat_title): string {
    if ($search) return '&ldquo;' . htmlspecialchars($search) . '&rdquo;';
    if ($active_cat_title) return htmlspecialchars($active_cat_title);
    return 'Shop';
}

function render_shop_filter_pills_html(string $sort, bool $only_deals, bool $only_in_stock, ?string $search): string {
    ob_start(); ?>
    <!-- Sort Dropdown Pill -->
    <div class="relative shrink-0">
        <select id="shop-sort-select"
                onchange="navigateShopUrl(this.value)"
                aria-label="Sort products"
                class="appearance-none rounded-full border pl-3.5 pr-8 py-1.5 text-xs font-semibold outline-none transition-colors cursor-pointer <?php echo $sort !== 'default' ? 'bg-[#004F42] border-[#004F42] text-white' : 'bg-white border-slate-200 text-slate-700 hover:border-[#004F42]'; ?>">
            <option value="<?php echo htmlspecialchars(build_shop_url(['sort' => 'default', 'p' => 1])); ?>" <?php echo $sort === 'default' ? 'selected' : ''; ?> class="bg-white text-slate-800">Sort: Featured</option>
            <option value="<?php echo htmlspecialchars(build_shop_url(['sort' => 'newest', 'p' => 1])); ?>" <?php echo $sort === 'newest' ? 'selected' : ''; ?> class="bg-white text-slate-800">Sort: Newest</option>
            <option value="<?php echo htmlspecialchars(build_shop_url(['sort' => 'price_asc', 'p' => 1])); ?>" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?> class="bg-white text-slate-800">Price: Low–High</option>
            <option value="<?php echo htmlspecialchars(build_shop_url(['sort' => 'price_desc', 'p' => 1])); ?>" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?> class="bg-white text-slate-800">Price: High–Low</option>
        </select>
        <i class="fas fa-chevron-down text-[9px] absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none <?php echo $sort !== 'default' ? 'text-[#19DC7E]' : 'text-slate-400'; ?>" aria-hidden="true"></i>
    </div>

    <!-- Offers / Deals Pill -->
    <a href="<?php echo htmlspecialchars(build_shop_url(['deals' => $only_deals ? null : 1, 'p' => 1])); ?>"
       class="shop-ajax-link inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-semibold whitespace-nowrap transition-colors shrink-0 <?php echo $only_deals ? 'bg-[#004F42] border-[#004F42] text-white' : 'bg-white border-slate-200 text-slate-700 hover:border-[#004F42]'; ?>">
        <i class="fas fa-tag text-[10px] <?php echo $only_deals ? 'text-[#19DC7E]' : 'text-[#004F42]'; ?>" aria-hidden="true"></i>
        <span>Offers</span>
    </a>

    <!-- In Stock Pill -->
    <a href="<?php echo htmlspecialchars(build_shop_url(['in_stock' => $only_in_stock ? null : 1, 'p' => 1])); ?>"
       class="shop-ajax-link inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-semibold whitespace-nowrap transition-colors shrink-0 <?php echo $only_in_stock ? 'bg-[#004F42] border-[#004F42] text-white' : 'bg-white border-slate-200 text-slate-700 hover:border-[#004F42]'; ?>">
        <i class="fas fa-circle-check text-[10px] <?php echo $only_in_stock ? 'text-[#19DC7E]' : 'text-slate-400'; ?>" aria-hidden="true"></i>
        <span>In Stock</span>
    </a>

    <?php if ($search): ?>
        <a href="<?php echo htmlspecialchars(build_shop_url(['q' => null, 'p' => 1])); ?>"
           class="shop-ajax-link inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-[#004F42] text-xs font-semibold whitespace-nowrap shrink-0">
            <span>&ldquo;<?php echo htmlspecialchars($search); ?>&rdquo;</span>
            <i class="fas fa-times text-[10px]" aria-hidden="true"></i>
        </a>
    <?php endif; ?>
    <?php return ob_get_clean();
}

function render_mobile_cats_inner_html(?string $cat_slug, int $featured_count, string $featured_thumb, array $categories): string {
    ob_start(); ?>
    <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => null, 'p' => 1])); ?>"
       data-cat-tile="<?php echo !$cat_slug ? '1' : '0'; ?>"
       class="shop-ajax-link relative flex flex-col items-center w-[72px] shrink-0 pb-2.5 text-center group">
        <div class="w-12 h-12 rounded-2xl flex items-center justify-center transition-colors <?php echo !$cat_slug ? 'bg-[#004F42] text-[#19DC7E] shadow-sm' : 'bg-[#f6f7f5] border border-slate-200/70 text-[#004F42]'; ?>">
            <i class="fas fa-grip text-base" aria-hidden="true"></i>
        </div>
        <span class="text-[11px] mt-1.5 leading-tight truncate w-full <?php echo !$cat_slug ? 'font-bold text-[#004F42]' : 'font-medium text-slate-600'; ?>">All</span>
        <?php if (!$cat_slug): ?>
            <span class="absolute bottom-0 inset-x-2 h-[3px] rounded-t-full bg-[#004F42]"></span>
        <?php endif; ?>
    </a>

    <?php if ($featured_count > 0): ?>
        <?php $is_best = ($cat_slug === 'best-sellers'); ?>
        <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => 'best-sellers', 'p' => 1])); ?>"
           data-cat-tile="<?php echo $is_best ? '1' : '0'; ?>"
           class="shop-ajax-link relative flex flex-col items-center w-[72px] shrink-0 pb-2.5 text-center group">
            <div class="w-12 h-12 rounded-2xl p-1 flex items-center justify-center overflow-hidden transition-colors <?php echo $is_best ? 'bg-emerald-50 border-2 border-[#004F42]' : 'bg-[#f6f7f5] border border-slate-200/70'; ?>">
                <img src="<?php echo htmlspecialchars($featured_thumb); ?>" loading="lazy" alt="Best Sellers" class="w-full h-full object-contain">
            </div>
            <span class="text-[11px] mt-1.5 leading-tight truncate w-full <?php echo $is_best ? 'font-bold text-[#004F42]' : 'font-medium text-slate-600'; ?>">Best Sellers</span>
            <?php if ($is_best): ?>
                <span class="absolute bottom-0 inset-x-2 h-[3px] rounded-t-full bg-[#004F42]"></span>
            <?php endif; ?>
        </a>
    <?php endif; ?>

    <?php foreach ($categories as $c): ?>
        <?php $is_active_cat = ($cat_slug === $c['slug']); ?>
        <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => $c['slug'], 'p' => 1])); ?>"
           data-cat-tile="<?php echo $is_active_cat ? '1' : '0'; ?>"
           class="shop-ajax-link relative flex flex-col items-center w-[72px] shrink-0 pb-2.5 text-center group">
            <div class="w-12 h-12 rounded-2xl p-1 flex items-center justify-center overflow-hidden transition-colors <?php echo $is_active_cat ? 'bg-emerald-50 border-2 border-[#004F42]' : 'bg-[#f6f7f5] border border-slate-200/70'; ?>">
                <img src="<?php echo htmlspecialchars($c['thumb_url']); ?>" loading="lazy" alt="<?php echo htmlspecialchars($c['name']); ?>" class="w-full h-full object-contain">
            </div>
            <span class="text-[11px] mt-1.5 leading-tight truncate w-full <?php echo $is_active_cat ? 'font-bold text-[#004F42]' : 'font-medium text-slate-600'; ?>"><?php echo htmlspecialchars($c['name']); ?></span>
            <?php if ($is_active_cat): ?>
                <span class="absolute bottom-0 inset-x-2 h-[3px] rounded-t-full bg-[#004F42]"></span>
            <?php endif; ?>
        </a>
    <?php endforeach;
    return ob_get_clean();
}

function render_desktop_cats_inner_html(?string $cat_slug, int $all_active_count, int $featured_count, string $featured_thumb, array $categories): string {
    ob_start(); ?>
    <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => null, 'p' => 1])); ?>"
       class="shop-ajax-link relative flex flex-col lg:flex-row items-center gap-1.5 lg:gap-3.5 px-2 py-3 lg:px-4 lg:py-3 text-center lg:text-left transition-colors group <?php echo !$cat_slug ? 'bg-[#004F42]/[0.06]' : 'hover:bg-slate-50'; ?>">
        <?php if (!$cat_slug): ?>
            <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#004F42]"></span>
        <?php endif; ?>
        <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105 <?php echo !$cat_slug ? 'bg-[#004F42] text-[#19DC7E]' : 'bg-[#f6f7f5] border border-slate-200/70 text-[#004F42]'; ?>">
            <i class="fas fa-grip text-sm" aria-hidden="true"></i>
        </div>
        <div class="flex-1 min-w-0">
            <span class="block text-[11px] lg:text-sm leading-tight truncate <?php echo !$cat_slug ? 'font-bold text-[#004F42]' : 'font-semibold text-slate-700 group-hover:text-[#004F42]'; ?>">All</span>
        </div>
        <span class="hidden lg:inline-block text-xs font-semibold tabular-nums shrink-0 <?php echo !$cat_slug ? 'text-[#004F42]' : 'text-slate-400'; ?>"><?php echo $all_active_count; ?></span>
    </a>

    <?php if ($featured_count > 0): ?>
        <?php $is_best = ($cat_slug === 'best-sellers'); ?>
        <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => 'best-sellers', 'p' => 1])); ?>"
           class="shop-ajax-link relative flex flex-col lg:flex-row items-center gap-1.5 lg:gap-3.5 px-2 py-3 lg:px-4 lg:py-3 text-center lg:text-left transition-colors group <?php echo $is_best ? 'bg-[#004F42]/[0.06]' : 'hover:bg-slate-50'; ?>">
            <?php if ($is_best): ?>
                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#004F42]"></span>
            <?php endif; ?>
            <div class="w-11 h-11 rounded-xl p-1 flex items-center justify-center shrink-0 overflow-hidden transition-transform group-hover:scale-105 <?php echo $is_best ? 'bg-emerald-50 border border-[#004F42]/30' : 'bg-[#f6f7f5] border border-slate-200/70'; ?>">
                <img src="<?php echo htmlspecialchars($featured_thumb); ?>" loading="lazy" alt="Best Sellers" class="w-full h-full object-contain">
            </div>
            <div class="flex-1 min-w-0">
                <span class="block text-[11px] lg:text-sm leading-tight truncate <?php echo $is_best ? 'font-bold text-[#004F42]' : 'font-semibold text-slate-700 group-hover:text-[#004F42]'; ?>">Best Sellers</span>
            </div>
            <span class="hidden lg:inline-block text-xs font-semibold tabular-nums shrink-0 <?php echo $is_best ? 'text-[#004F42]' : 'text-slate-400'; ?>"><?php echo $featured_count; ?></span>
        </a>
    <?php endif; ?>

    <?php foreach ($categories as $c): ?>
        <?php $is_active_cat = ($cat_slug === $c['slug']); ?>
        <a href="<?php echo htmlspecialchars(build_shop_url(['cat' => $c['slug'], 'p' => 1])); ?>"
           class="shop-ajax-link relative flex flex-col lg:flex-row items-center gap-1.5 lg:gap-3.5 px-2 py-3 lg:px-4 lg:py-3 text-center lg:text-left transition-colors group <?php echo $is_active_cat ? 'bg-[#004F42]/[0.06]' : 'hover:bg-slate-50'; ?>">
            <?php if ($is_active_cat): ?>
                <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#004F42]"></span>
            <?php endif; ?>
            <div class="w-11 h-11 rounded-xl p-1 flex items-center justify-center shrink-0 overflow-hidden transition-transform group-hover:scale-105 <?php echo $is_active_cat ? 'bg-emerald-50 border border-[#004F42]/30' : 'bg-[#f6f7f5] border border-slate-200/70'; ?>">
                <img src="<?php echo htmlspecialchars($c['thumb_url']); ?>" loading="lazy" alt="<?php echo htmlspecialchars($c['name']); ?>" class="w-full h-full object-contain">
            </div>
            <div class="flex-1 min-w-0">
                <span class="block text-[11px] lg:text-sm leading-tight truncate <?php echo $is_active_cat ? 'font-bold text-[#004F42]' : 'font-semibold text-slate-700 group-hover:text-[#004F42]'; ?>"><?php echo htmlspecialchars($c['name']); ?></span>
            </div>
            <span class="hidden lg:inline-block text-xs font-semibold tabular-nums shrink-0 <?php echo $is_active_cat ? 'text-[#004F42]' : 'text-slate-400'; ?>"><?php echo (int)$c['item_count']; ?></span>
        </a>
    <?php endforeach;
    return ob_get_clean();
}

function render_shop_products_section_html(array $products, array $wishlist_ids, int $total_pages, int $page, ?string $search): string {
    ob_start();
    if (count($products) > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
            <?php 
            $i = 0;
            $default_colors = ['#E0F2FE', '#DCFCE7', '#FEF3C7', '#FEE2E2', '#F3E8FF', '#FFEDD5'];
            foreach ($products as $p): 
                $db_color = !empty($p['bg_color']) ? $p['bg_color'] : null;
                $color_raw = $db_color ?: $default_colors[$i % count($default_colors)];
                $savings = 0;
                if (isset($p['discount_percentage']) && (int)$p['discount_percentage'] > 0) {
                    $savings = (int)$p['discount_percentage'];
                } elseif (isset($p['original_price']) && $p['original_price'] > $p['price']) {
                    $savings = (int)round((($p['original_price'] - $p['price']) / $p['original_price']) * 100);
                }
                $subtitle_text = !empty($p['tagline']) ? $p['tagline'] : (!empty($p['category_name']) ? $p['category_name'] : 'Premium Natural Selection');
                $i++;
            ?>
                <!-- Refined Boutique Card (Matching Index Card Proportions) -->
                <div class="group relative anim-up" style="animation-delay: <?php echo min($i * 40, 280); ?>ms">
                    <a href="<?php echo product_url($p['slug']); ?>" class="block h-full group/card">
                        <!-- Outer Tinted Container -->
                        <div class="rounded-[2.5rem] p-2.5 md:p-3 h-full flex flex-col shadow-sm border border-[#004F42]/5 transition-all duration-500 group-hover/card:scale-[1.02] group-hover/card:shadow-xl" style="background-color: <?php echo htmlspecialchars($color_raw); ?>;">
                            
                            <!-- Inner White Card -->
                            <div class="bg-white rounded-[2rem] p-4 sm:p-5 flex flex-col flex-1 h-full shadow-sm">
                                
                                <!-- Product Image -->
                                <div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden mb-4 bg-gray-50/50">
                                    <img src="<?php echo get_product_image_url($p['image']); ?>" 
                                         onerror="this.src='<?php echo get_url('assets/images/placeholder.png'); ?>'; this.classList.add('p-6','object-contain');"
                                         loading="lazy"
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="w-full h-full object-cover group-hover/card:scale-105 transition-transform duration-700 <?php echo $p['stock'] <= 0 ? 'grayscale opacity-75' : ''; ?>">
                                    
                                    <!-- Savings Badge -->
                                    <?php if ($savings > 0): ?>
                                        <div class="absolute top-3 left-3 bg-[#EDB02C] text-white text-[9px] font-black px-2.5 py-1 rounded-full shadow-md border border-white/20 backdrop-blur-sm z-10">
                                            -<?php echo $savings; ?>% OFF
                                        </div>
                                    <?php endif; ?>

                                    <!-- Quick Discovery Arrow -->
                                    <div class="absolute top-3 right-3 w-9 h-9 rounded-xl bg-white/95 backdrop-blur-sm flex items-center justify-center text-gray-900 shadow-md group-hover/card:bg-[#24B25D] group-hover/card:text-white transition-all duration-300 scale-90 group-hover/card:scale-100 z-10">
                                        <i class="fas fa-arrow-right -rotate-45 group-hover/card:rotate-0 transition-transform duration-300 text-xs" aria-hidden="true"></i>
                                    </div>

                                    <!-- Stock Status -->
                                    <?php if ($p['stock'] <= 0): ?>
                                        <div class="absolute inset-0 bg-white/45 backdrop-blur-[2px] flex items-center justify-center z-10">
                                            <span class="bg-white text-black text-[10px] font-black px-4 py-2 rounded-full shadow-xl uppercase tracking-widest border border-gray-100">Out of Stock</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Stars -->
                                <div class="flex gap-1 mb-2">
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]" aria-hidden="true"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]" aria-hidden="true"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]" aria-hidden="true"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]" aria-hidden="true"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]" aria-hidden="true"></i>
                                </div>

                                <!-- Title & Category/Tagline -->
                                <div class="mb-4">
                                    <h3 class="text-lg sm:text-xl font-black text-[#004F42] leading-tight mb-1 truncate group-hover/card:text-[#24B25D] transition-colors"><?php echo htmlspecialchars($p['name']); ?></h3>
                                    <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest truncate">
                                        <?php echo htmlspecialchars($subtitle_text); ?>
                                    </p>
                                </div>

                                <!-- Interactive Price Strip -->
                                <div class="flex items-center justify-between gap-2 mb-4 mt-auto">
                                    <div class="flex flex-col tabular-nums">
                                        <?php if (isset($p['original_price']) && $p['original_price'] > $p['price']): ?>
                                            <span class="text-[11px] text-gray-400 font-bold line-through">MRP <?php echo format_price($p['original_price']); ?></span>
                                        <?php endif; ?>
                                        <span class="text-2xl sm:text-3xl font-black text-black leading-none tracking-tight">
                                            <?php echo format_price($p['price']); ?>
                                        </span>
                                    </div>
                                    <!-- Quick Actions -->
                                    <div class="flex gap-1.5 sm:gap-2 shrink-0">
                                        <button onclick="event.preventDefault(); event.stopPropagation(); toggleWishlist(<?php echo (int)$p['id']; ?>, this)" class="w-10 h-10 sm:w-11 sm:h-11 bg-gray-50 text-gray-400 rounded-xl flex items-center justify-center hover:bg-white hover:text-red-500 transition-all border border-gray-100" aria-label="Wishlist">
                                            <i class="<?php echo in_array($p['id'], $wishlist_ids) ? 'fas text-red-500' : 'far'; ?> fa-heart text-sm" aria-hidden="true"></i>
                                        </button>
                                        <?php if ($p['stock'] <= 0): ?>
                                            <button disabled class="w-10 h-10 sm:w-11 sm:h-11 bg-gray-100 text-gray-300 rounded-xl flex items-center justify-center cursor-not-allowed" title="Out of stock" aria-label="Out of stock">
                                                <i class="fas fa-ban text-sm" aria-hidden="true"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="event.preventDefault(); event.stopPropagation(); addToCart(<?php echo (int)$p['id']; ?>, this)" class="w-10 h-10 sm:w-11 sm:h-11 bg-[#212121] text-white rounded-xl flex items-center justify-center hover:bg-[#24B25D] hover:scale-105 transition-all shadow-md active:scale-95" aria-label="Add to bag">
                                                <i class="fas fa-cart-shopping text-sm" aria-hidden="true"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Buy Now Action -->
                                <?php if ($p['stock'] <= 0): ?>
                                    <button disabled 
                                        class="w-full bg-gray-100 text-gray-400 py-3.5 rounded-2xl font-black text-xs sm:text-sm uppercase tracking-wider cursor-not-allowed">
                                        Out of Stock
                                    </button>
                                <?php else: ?>
                                    <button onclick="event.preventDefault(); event.stopPropagation(); quickBuy(<?php echo (int)$p['id']; ?>, this)" 
                                        class="w-full bg-[#24B25D] hover:bg-[#004F42] text-white py-3.5 rounded-2xl font-black text-xs sm:text-sm uppercase tracking-wider transition-all shadow-md active:scale-95 group/buy flex items-center justify-center gap-2">
                                        <span>Quick Buy</span>
                                        <i class="fas fa-bolt group-hover/buy:animate-pulse" aria-hidden="true"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION (Column-wise bottom of Product Grid) -->
        <?php if ($total_pages > 1): ?>
            <nav class="w-full mt-10 pt-6 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4" aria-label="Pagination">
                <div class="text-xs font-medium text-slate-500 tabular-nums">
                    Page <span class="font-bold text-slate-800"><?php echo $page; ?></span> of <span class="font-bold text-slate-800"><?php echo $total_pages; ?></span>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars(build_shop_url(['p' => $page - 1])); ?>"
                           class="shop-ajax-link w-10 h-10 rounded-xl bg-white border border-slate-200/90 flex items-center justify-center text-slate-700 hover:border-[#004F42] hover:text-[#004F42] transition-colors"
                           aria-label="Previous page">
                            <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                        </a>
                    <?php else: ?>
                        <span class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/70 flex items-center justify-center text-slate-300 cursor-not-allowed" aria-disabled="true">
                            <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                        </span>
                    <?php endif; ?>

                    <?php for ($pg = 1; $pg <= $total_pages; $pg++): ?>
                        <a href="<?php echo htmlspecialchars(build_shop_url(['p' => $pg])); ?>"
                           <?php echo $page === $pg ? 'aria-current="page"' : ''; ?>
                           class="shop-ajax-link w-10 h-10 rounded-xl flex items-center justify-center text-sm font-bold tabular-nums transition-colors <?php echo $page === $pg ? 'bg-[#004F42] text-white shadow-sm' : 'bg-white border border-slate-200/90 text-slate-600 hover:border-[#004F42] hover:text-[#004F42]'; ?>">
                            <?php echo $pg; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo htmlspecialchars(build_shop_url(['p' => $page + 1])); ?>"
                           class="shop-ajax-link w-10 h-10 rounded-xl bg-white border border-slate-200/90 flex items-center justify-center text-slate-700 hover:border-[#004F42] hover:text-[#004F42] transition-colors"
                           aria-label="Next page">
                            <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                        </a>
                    <?php else: ?>
                        <span class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/70 flex items-center justify-center text-slate-300 cursor-not-allowed" aria-disabled="true">
                            <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                        </span>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-10 sm:p-14 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-[#004F42] flex items-center justify-center mx-auto mb-4">
                <i class="fas <?php echo $search ? 'fa-magnifying-glass' : 'fa-bag-shopping'; ?> text-xl" aria-hidden="true"></i>
            </div>
            <h3 class="text-xl font-heading font-bold text-slate-900">No products found</h3>
            <p class="text-sm text-slate-500 mt-1.5 mb-6 max-w-md mx-auto">Try switching categories or clearing quick filters.</p>
            <a href="<?php echo get_url('shop'); ?>"
               class="shop-ajax-link inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors">
                <span>View All</span>
                <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
            </a>
        </div>
    <?php endif;
    return ob_get_clean();
}

// Fast JSON response path for zero-reload category & filter transitions
if ($is_ajax) {
    header('Content-Type: application/json; charset=UTF-8');
    $store_name = get_setting('store_name', 'DRIYUM');
    echo json_encode([
        'success' => true,
        'url' => build_shop_url(['p' => $page]),
        'doc_title' => $page_title . ' | ' . $store_name,
        'heading_html' => render_shop_heading_html($search, $active_cat_title),
        'count_label' => $total_items . ' ' . ($total_items === 1 ? 'item' : 'items'),
        'has_active_filters' => $has_active_filters,
        'filter_pills_html' => render_shop_filter_pills_html($sort, $only_deals, $only_in_stock, $search),
        'mobile_cats_html' => render_mobile_cats_inner_html($cat_slug, $featured_count, $featured_thumb, $categories),
        'desktop_cats_html' => render_desktop_cats_inner_html($cat_slug, $all_active_count, $featured_count, $featured_thumb, $categories),
        'products_html' => render_shop_products_section_html($products, $wishlist_ids, $total_pages, $page, $search),
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_description = "Browse our collection of premium, healthy snacks. Fresh from the valley, 100% organic snacks delivered to your doorstep.";
    if ($active_cat_title) $page_description = "Explore our " . $active_cat_title . " collection. Hand-picked and gently dehydrated Kashmiri delicacies.";

    $load_swiper = false;
    $load_gsap = false;
    include 'includes/head.php'; 
    ?>

    <style>
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: var(--color-bg); }
        ::-webkit-scrollbar-thumb { background: var(--color-primary); border-radius: 10px; border: 3px solid var(--color-bg); }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        .card-color-1 { background-color: #E0F2FE; border-color: #BAE6FD !important; }
        .card-color-2 { background-color: #DCFCE7; border-color: #BBF7D0 !important; }
        .card-color-3 { background-color: #FEF9C3; border-color: #FEF08A !important; }
        .card-color-4 { background-color: #FFEDD5; border-color: #FED7AA !important; }
        .card-color-5 { background-color: #F3E8FF; border-color: #E9D5FF !important; }
        .card-color-6 { background-color: #FFE4E6; border-color: #FECDD3 !important; }
    </style>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

    <?php include 'includes/header.php'; ?>

    <!-- SWIGGY-STYLE STOREFRONT BAR & QUICK FILTER PILLS -->
    <div class="bg-white border-b border-slate-200/80">
        <div class="container mx-auto px-4 lg:px-8 max-w-8xl py-3.5 sm:py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <h1 id="shop-heading-title" class="!text-xl sm:!text-2xl font-heading font-bold text-slate-900 tracking-tight truncate">
                    Sna<span style="color: var(--color-primary);">c</span>ks
                    </h1>
                  
                </div>

                <a id="shop-reset-link" href="<?php echo get_url('shop'); ?>" class="shop-ajax-link text-xs font-semibold text-[#004F42] hover:underline shrink-0 <?php echo $has_active_filters ? '' : 'hidden'; ?>">
                    Reset filters
                </a>
            </div>

            <!-- Horizontal Quick-Filter Pills -->
            <div id="shop-filter-pills" class="mt-3 flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <?php echo render_shop_filter_pills_html($sort, $only_deals, $only_in_stock, $search); ?>
            </div>
        </div>
    </div>

    <!-- MOBILE SWIGGY VISUAL CATEGORY THUMBNAIL STRIP -->
    <div class="md:hidden sticky top-16 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-2xs">
        <nav id="shop-mobile-cats-nav" class="flex items-stretch gap-2.5 px-4 pt-2.5 overflow-x-auto no-scrollbar" aria-label="Categories">
            <?php echo render_mobile_cats_inner_html($cat_slug, $featured_count, $featured_thumb, $categories); ?>
        </nav>
    </div>

    <main class="container mx-auto px-4 lg:px-8 py-6 sm:py-8 pb-20 max-w-7xl">
        <div class="flex flex-col md:flex-row gap-6 lg:gap-8 items-start">

            <!-- DESKTOP & TABLET SWIGGY VISUAL CATEGORY RAIL -->
            <aside class="w-24 lg:w-64 shrink-0 hidden md:block">
                <nav id="shop-desktop-cats-nav" class="sticky top-24 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden divide-y divide-slate-100" aria-label="Collections">
                    <?php echo render_desktop_cats_inner_html($cat_slug, $all_active_count, $featured_count, $featured_thumb, $categories); ?>
                </nav>
            </aside>

            <!-- PRODUCT GRID COLUMN -->
            <div id="shop-results-wrap" class="flex-1 min-w-0 w-full flex flex-col transition-opacity duration-150">
                <?php echo render_shop_products_section_html($products, $wishlist_ids, $total_pages, $page, $search); ?>
            </div>

        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        (function () {
            let shopFetchController = null;

            async function navigateShopUrl(rawUrl, pushHistory = true) {
                if (!rawUrl) return;
                const cleanUrlObj = new URL(rawUrl, window.location.href);
                cleanUrlObj.searchParams.delete('ajax');
                const cleanUrl = cleanUrlObj.toString();

                const ajaxUrlObj = new URL(cleanUrl);
                ajaxUrlObj.searchParams.set('ajax', '1');

                if (shopFetchController) {
                    shopFetchController.abort();
                }
                shopFetchController = new AbortController();

                const resultsWrap = document.getElementById('shop-results-wrap');
                if (resultsWrap) {
                    resultsWrap.classList.add('opacity-50', 'pointer-events-none');
                }

                try {
                    const res = await fetch(ajaxUrlObj.toString(), {
                        signal: shopFetchController.signal,
                        headers: { 'X-Requested-With': 'fetch' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (!data || !data.success) throw new Error('Invalid shop payload');

                    const headingEl = document.getElementById('shop-heading-title');
                    const countEl = document.getElementById('shop-count-badge');
                    const resetEl = document.getElementById('shop-reset-link');
                    const pillsEl = document.getElementById('shop-filter-pills');
                    const mobCatsEl = document.getElementById('shop-mobile-cats-nav');
                    const deskCatsEl = document.getElementById('shop-desktop-cats-nav');

                    if (headingEl) headingEl.innerHTML = data.heading_html;
                    if (countEl) countEl.textContent = data.count_label;
                    if (resetEl) resetEl.classList.toggle('hidden', !data.has_active_filters);
                    if (pillsEl) pillsEl.innerHTML = data.filter_pills_html;
                    if (mobCatsEl) mobCatsEl.innerHTML = data.mobile_cats_html;
                    if (deskCatsEl) deskCatsEl.innerHTML = data.desktop_cats_html;
                    if (resultsWrap) resultsWrap.innerHTML = data.products_html;

                    if (data.doc_title) {
                        document.title = data.doc_title;
                    }

                    if (pushHistory && window.location.href !== cleanUrl) {
                        history.pushState({ shopUrl: cleanUrl }, '', cleanUrl);
                    }

                    // Keep active mobile category tile centered cleanly
                    if (mobCatsEl) {
                        const activeTile = mobCatsEl.querySelector('[data-cat-tile="1"]');
                        if (activeTile && typeof activeTile.scrollIntoView === 'function') {
                            activeTile.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                        }
                    }

                    // Scroll gently if scrolled deep into products/pagination
                    if (resultsWrap) {
                        const rectTop = resultsWrap.getBoundingClientRect().top + window.scrollY;
                        const stickyOffset = window.innerWidth < 768 ? 148 : 104;
                        if (window.scrollY > rectTop - stickyOffset) {
                            window.scrollTo({ top: Math.max(0, rectTop - stickyOffset), behavior: 'smooth' });
                        }
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = cleanUrl;
                } finally {
                    if (resultsWrap) {
                        resultsWrap.classList.remove('opacity-50', 'pointer-events-none');
                    }
                }
            }

            window.navigateShopUrl = navigateShopUrl;

            document.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                const link = e.target.closest('a.shop-ajax-link');
                if (!link || !link.href) return;
                e.preventDefault();
                navigateShopUrl(link.href, true);
            });

            window.addEventListener('popstate', () => {
                navigateShopUrl(window.location.href, false);
            });
        })();
    </script>

</body>
</html>
