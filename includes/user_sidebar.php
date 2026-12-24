<?php
/**
 * Shared Customer Portal Navigation (Mobile/Tablet header card + Desktop sticky sidebar)
 * Expects $active_user_tab ('account' | 'settings' | 'wishlist' | 'track' | 'affiliate')
 * and optionally $user (array from users table).
 */
if (!isset($user) && isset($_SESSION['user_id'])) {
    $user = fetch_one("SELECT id, name, email, created_at FROM users WHERE id = ?", [$_SESSION['user_id']]);
}

$active_user_tab = $active_user_tab ?? basename($_SERVER['PHP_SELF'], '.php');
$portal_user_name = trim($user['name'] ?? ($_SESSION['user_name'] ?? 'Customer'));
$portal_user_email = trim($user['email'] ?? '');
$portal_char = $portal_user_name !== '' ? $portal_user_name : 'D';
$portal_initial = strtoupper(function_exists('mb_substr') ? mb_substr($portal_char, 0, 1, 'UTF-8') : substr($portal_char, 0, 1));

if (!isset($portal_is_affiliate) && isset($_SESSION['user_id'])) {
    try {
        $portal_is_affiliate = (bool)fetch_one(
            "SELECT id FROM affiliates WHERE user_id = ? AND status = 'active' AND is_approved = 1",
            [$_SESSION['user_id']]
        );
    } catch (Throwable $e) {
        $portal_is_affiliate = false;
    }
}

$portal_nav_items = [
    [
        'key' => 'account',
        'label' => 'Orders',
        'href' => get_url('account'),
        'icon' => 'fas fa-box-open',
    ],
    [
        'key' => 'settings',
        'label' => 'Settings',
        'href' => get_url('settings'),
        'icon' => 'fas fa-sliders-h',
    ],
    [
        'key' => 'wishlist',
        'label' => 'Wishlist',
        'href' => get_url('wishlist'),
        'icon' => 'fas fa-heart',
    ],
    [
        'key' => 'track',
        'label' => 'Track Order',
        'href' => get_url('track'),
        'icon' => 'fas fa-truck-fast',
    ],
];

if (!empty($portal_is_affiliate)) {
    $portal_nav_items[] = [
        'key' => 'affiliate',
        'label' => 'Creator Hub',
        'href' => get_url('affiliate-dashboard.php'),
        'icon' => 'fas fa-bolt',
    ];
}

$portal_nav_count = count($portal_nav_items);
$portal_mobile_grid_cols = $portal_nav_count === 5 ? 'grid-cols-2 sm:grid-cols-5' : 'grid-cols-2 sm:grid-cols-4';
?>

<!-- Mobile & Tablet Compact Portal Card (Full-width inside flex-col items-start) -->
<section class="lg:hidden w-full min-w-0 bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-sm space-y-3" aria-label="Account portal navigation">
    <!-- Top Identity & Quick Utility Actions -->
    <div class="flex items-center justify-between gap-2.5 pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <div class="w-9 h-9 rounded-xl bg-[#004F42] text-[#19DC7E] flex items-center justify-center font-heading font-bold text-sm shrink-0">
                <?php echo htmlspecialchars($portal_initial); ?>
            </div>
            <div class="min-w-0 flex-1">
                <div class="font-heading font-bold text-sm text-slate-900 truncate leading-tight">
                    <?php echo htmlspecialchars($portal_user_name); ?>
                </div>
                <div class="text-[11px] text-slate-500 truncate mt-0.5">
                    <?php echo $portal_user_email !== '' ? htmlspecialchars($portal_user_email) : 'Customer Portal'; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <?php if (is_admin()): ?>
                <a href="<?php echo get_url('admin/'); ?>"
                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100/80 text-[#004F42] border border-emerald-200/80 text-[11px] font-semibold transition-colors">
                    <i class="fas fa-crown text-[10px]" aria-hidden="true"></i>
                    <span>Admin</span>
                </a>
            <?php endif; ?>

            <a href="<?php echo get_url('logout'); ?>"
               class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-rose-50/70 hover:bg-rose-100/70 text-rose-600 border border-rose-200/80 text-[11px] font-semibold transition-colors">
                <i class="fas fa-sign-out-alt text-[10px]" aria-hidden="true"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- Responsive Non-Clipping Navigation Grid -->
    <nav class="grid <?php echo $portal_mobile_grid_cols; ?> gap-2" aria-label="Account sections">
        <?php foreach ($portal_nav_items as $idx => $item):
            $is_active = ($active_user_tab === $item['key']);
            $span_last = ($portal_nav_count % 2 === 1 && $idx === $portal_nav_count - 1) ? 'col-span-2 sm:col-span-1' : '';
        ?>
            <a href="<?php echo $item['href']; ?>"
               class="flex items-center justify-center sm:justify-start gap-2 px-3 py-2.5 rounded-xl text-xs font-semibold border transition-colors min-w-0 <?php echo $span_last; ?> <?php echo $is_active ? 'bg-[#004F42] text-white border-[#004F42]' : 'bg-slate-50/80 text-slate-700 border-slate-200/70 hover:bg-slate-100/80 hover:text-slate-900'; ?>">
                <i class="<?php echo $item['icon']; ?> text-[11px] shrink-0 <?php echo $is_active ? 'text-[#19DC7E]' : 'text-slate-400'; ?>" aria-hidden="true"></i>
                <span class="truncate"><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</section>

<!-- Desktop Sticky Portal Sidebar -->
<aside class="hidden lg:block w-72 shrink-0 lg:sticky lg:top-24 space-y-4">
    <!-- User Identity Card -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-[#004F42] text-[#19DC7E] flex items-center justify-center font-heading font-bold text-lg shrink-0">
                <?php echo htmlspecialchars($portal_initial); ?>
            </div>
            <div class="min-w-0 flex-1">
                <div class="font-heading font-bold text-base text-slate-900 truncate"><?php echo htmlspecialchars($portal_user_name); ?></div>
                <?php if ($portal_user_email !== ''): ?>
                    <div class="text-xs text-slate-500 truncate"><?php echo htmlspecialchars($portal_user_email); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-wrap items-center gap-2">
            <?php if (!empty($user['created_at'])): ?>
                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/70 text-[11px] font-medium text-slate-600 tabular-nums">
                    Since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                </span>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-[11px] font-semibold text-[#004F42]">
                    Admin
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Portal Navigation Card -->
    <nav class="bg-white rounded-2xl p-2.5 border border-slate-200/80 shadow-sm space-y-1" aria-label="Account navigation">
        <?php foreach ($portal_nav_items as $item):
            $is_active = ($active_user_tab === $item['key']);
        ?>
            <a href="<?php echo $item['href']; ?>"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors <?php echo $is_active ? 'bg-[#004F42] text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'; ?>">
                <span class="w-5 text-center <?php echo $is_active ? 'text-[#19DC7E]' : 'text-slate-400'; ?>">
                    <i class="<?php echo $item['icon']; ?> text-xs" aria-hidden="true"></i>
                </span>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>

        <div class="h-px bg-slate-100 my-2 mx-2"></div>

        <a href="<?php echo get_url('shop'); ?>"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">
            <span class="w-5 text-center text-slate-400">
                <i class="fas fa-shopping-bag text-xs" aria-hidden="true"></i>
            </span>
            <span>Continue Shopping</span>
        </a>

        <?php if (is_admin()): ?>
            <a href="<?php echo get_url('admin/'); ?>"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-[#004F42] bg-emerald-50/70 hover:bg-emerald-100/70 transition-colors">
                <span class="w-5 text-center">
                    <i class="fas fa-crown text-xs" aria-hidden="true"></i>
                </span>
                <span>Admin Panel</span>
            </a>
        <?php endif; ?>

        <a href="<?php echo get_url('logout'); ?>"
           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
            <span class="w-5 text-center text-rose-400">
                <i class="fas fa-sign-out-alt text-xs" aria-hidden="true"></i>
            </span>
            <span>Logout</span>
        </a>
    </nav>
</aside>
