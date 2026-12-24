<?php
/**
 * Shared Customer Portal Navigation (Mobile horizontal pills + Desktop sidebar)
 * Expects $active_user_tab ('account' | 'settings' | 'wishlist' | 'track' | 'affiliate')
 * and optionally $user (array from users table).
 */
if (!isset($user) && isset($_SESSION['user_id'])) {
    $user = fetch_one("SELECT id, name, email, created_at FROM users WHERE id = ?", [$_SESSION['user_id']]);
}

$active_user_tab = $active_user_tab ?? basename($_SERVER['PHP_SELF'], '.php');
$portal_user_name = trim($user['name'] ?? ($_SESSION['user_name'] ?? 'Customer'));
$portal_user_email = trim($user['email'] ?? '');
$portal_initial = strtoupper(substr($portal_user_name !== '' ? $portal_user_name : 'D', 0, 1));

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
?>

<!-- Mobile & Tablet Compact Account Nav -->
<div class="lg:hidden -mx-4 px-4 mb-6 overflow-x-auto no-scrollbar">
    <nav class="flex items-center gap-2 min-w-max pb-1" aria-label="Account sections">
        <?php foreach ($portal_nav_items as $item):
            $is_active = ($active_user_tab === $item['key']);
        ?>
            <a href="<?php echo $item['href']; ?>"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors <?php echo $is_active ? 'bg-[#004F42] text-white border-[#004F42]' : 'bg-white text-slate-600 border-slate-200/80 hover:text-slate-900'; ?>">
                <i class="<?php echo $item['icon']; ?> text-[11px] <?php echo $is_active ? 'text-[#19DC7E]' : 'text-slate-400'; ?>" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>

        <?php if (is_admin()): ?>
            <a href="<?php echo get_url('admin/'); ?>"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-emerald-50 text-[#004F42] border border-emerald-200/80">
                <i class="fas fa-crown text-[11px]" aria-hidden="true"></i>
                <span>Admin</span>
            </a>
        <?php endif; ?>

        <a href="<?php echo get_url('logout'); ?>"
           class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white text-rose-600 border border-rose-200/70">
            <i class="fas fa-sign-out-alt text-[11px]" aria-hidden="true"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>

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
