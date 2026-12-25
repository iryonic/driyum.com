
<!-- MASTER FOOTER -->
<footer class="bg-black text-white pt-16 md:pt-24 pb-32 md:pb-40 relative overflow-hidden mt-10 md:mt-20 rounded-t-[40px] md:rounded-t-[50px]">
    <!-- Background Gradients -->
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full max-w-[1200px] h-[500px] bg-[#24B25D] rounded-full blur-[150px] opacity-10 pointer-events-none"></div>

    <div class="container mx-auto px-6 relative z-10">
        <div class="grid grid-cols-2 md:grid-cols-12 gap-y-12 gap-x-8 border-b border-white/10 pb-16">
            
            <!-- BRAND COLUMN -->
            <div class="col-span-2 md:col-span-12 xl:col-span-5 space-y-6 md:space-y-8 text-center xl:text-left">
                <a href="<?php echo get_url(''); ?>" class="inline-block group pb-2">
                    <img src="<?php echo get_url('assets/images/logo.png'); ?>" alt="<?php echo get_setting('store_name', 'DRIYUM'); ?> Logo" loading="lazy" class="w-28 md:w-32 lg:w-40 inline-block group-hover:scale-105 transition-transform duration-300">
                </a>
                <p class="text-base md:text-xl text-gray-400 font-sans max-w-2xl md:max-w-md mx-auto xl:mx-0 leading-relaxed">
                    <?php echo get_setting('footer_description', 'Redefining the art of snacking with premium, indulgence. Naturally sweet, unapologetically bold.'); ?>
                </p>
                <div class="flex flex-wrap justify-center xl:justify-start gap-3 md:gap-4 pt-4">
                    <?php if($insta = get_setting('instagram_url')): ?>
                    <a href="<?php echo $insta; ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#E4405F] hover:border-[#E4405F] hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-instagram text-lg md:text-xl group-hover:scale-110 transition p-1"></i>
                    </a>
                    <?php endif; ?>

                    <?php if($wa = get_setting('whatsapp_number')): ?>
                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $wa); ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#25D366] hover:border-[#25D366] hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-whatsapp text-lg md:text-xl group-hover:scale-110 transition p-1"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php if($fb = get_setting('facebook_url')): ?>
                    <a href="<?php echo $fb; ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#1877F2] hover:border-[#1877F2] hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-facebook-f text-lg md:text-xl group-hover:scale-110 transition"></i>
                    </a>
                    <?php endif; ?>

                    <?php if($tw = get_setting('twitter_url')): ?>
                    <a href="<?php echo $tw; ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#000000] hover:border-[#000000] hover:border-white hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-twitter text-lg md:text-xl group-hover:scale-110 transition hover:border-white"></i>
                    </a>
                    <?php endif; ?>

                    <?php if($yt = get_setting('youtube_url')): ?>
                    <a href="<?php echo $yt; ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#FF0000] hover:border-[#FF0000] hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-youtube text-lg md:text-xl group-hover:scale-110 transition"></i>
                    </a>
                    <?php endif; ?>

                    <?php if($pin = get_setting('pinterest_url')): ?>
                    <a href="<?php echo $pin; ?>" target="_blank" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 flex items-center justify-center hover:bg-[#BD081C] hover:border-[#BD081C] hover:text-white transition-all duration-300 group shadow-lg">
                        <i class="fab fa-pinterest-p text-lg md:text-xl group-hover:scale-110 transition"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- LINKS (Shop) -->
            <div class="col-span-1 md:col-span-4 xl:col-span-2 space-y-6 pt-4 text-center md:text-left">
                <h4 class="text-base md:text-lg font-bold font-heading text-[#24B25D] uppercase tracking-widest">Shop</h4>
                <ul class="space-y-4 font-sans text-gray-400">
                    <li><a href="<?php echo get_url('shop'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">All Snacks</a></li>
                    <li><a href="<?php echo get_url('shop?filter=new'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">New Drops</a></li>
                    <li><a href="<?php echo get_url('shop?filter=best'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Bestsellers</a></li>
                </ul>
            </div>

            <!-- LINKS (Support) -->
            <div class="col-span-1 md:col-span-4 xl:col-span-2 space-y-6 pt-4 text-center md:text-left">
                <h4 class="text-base md:text-lg font-bold font-heading text-[#24B25D] uppercase tracking-widest">Support</h4>
                <ul class="space-y-4 font-sans text-gray-400">
                    <li><a href="<?php echo get_url('about'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Our Story</a></li>
                    <li><a href="<?php echo get_url('track'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Track Order</a></li>
                    <li><a href="<?php echo get_url('contact'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Contact Us</a></li>
                    <li><a href="<?php echo get_url('privacy-policy'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Privacy Policy</a></li>
                    <li><a href="<?php echo get_url('terms-conditions'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Terms & Conditions</a></li>
                    <li><a href="<?php echo get_url('refund-policy'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">Refund Policy</a></li>
                    <li><a href="<?php echo get_url('account'); ?>" class="hover:text-white hover:translate-x-2 transition-transform inline-block">My Account</a></li>
                </ul>
            </div>

            <!-- NEWSLETTER -->
            <div class="col-span-2 md:col-span-4 xl:col-span-3 space-y-6 pt-4 text-center md:text-left">
                <h4 class="text-base md:text-lg font-bold font-heading text-[#24B25D] uppercase tracking-widest">Stay Fresh</h4>
                <p class="text-gray-400 font-sans">Join the club for distinct drops and exclusive deals.</p>
                <form class="relative group" id="newsletter-form" onsubmit="subscribeNewsletter(event)">
                    <input type="email" name="email" required placeholder="Your email..." class="w-full bg-white/5 border border-white/10 rounded-full py-4 pl-6 pr-14 text-white placeholder-gray-500 focus:outline-none focus:border-[#24B25D] focus:bg-white/10 transition-all">
                    <button type="submit" class="absolute top-1/2 right-2 -translate-y-1/2 w-10 h-10 bg-[#24B25D] rounded-full flex items-center justify-center text-black hover:scale-110 transition shadow-lg shadow-green-900/50" aria-label="Subscribe to newsletter">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- COPYRIGHT -->
        <div class="pt-8 flex flex-col md:flex-row justify-between items-center text-gray-500 text-sm font-sans">
            <p>&copy; <?php echo date('Y'); ?> <?php echo get_setting('store_name', 'DRIYUM'); ?>. All rights reserved.</p>
            <?php 
            $footer_powered_enabled = get_setting('footer_powered_by_enabled', 'on');
            $footer_powered_text = get_setting('footer_powered_by_text', 'Powered By');
            $footer_powered_name = get_setting('footer_powered_by_name', 'Saastify');
            $footer_powered_url = get_setting('footer_powered_by_url', 'https://saastify.fmmedianetwork.com/');
            
            if ($footer_powered_enabled === 'on' && !empty($footer_powered_name)):
            ?>
            <p><?php echo htmlspecialchars($footer_powered_text); ?> <?php if (!empty($footer_powered_url)): ?><a href="<?php echo htmlspecialchars($footer_powered_url); ?>" target="_blank" rel="noopener noreferrer" class="text-[#24B25D] hover:underline transition"><?php echo htmlspecialchars($footer_powered_name); ?></a><?php else: ?><span class="text-[#24B25D]"><?php echo htmlspecialchars($footer_powered_name); ?></span><?php endif; ?></p>
            <?php endif; ?>
            <div class="flex gap-6 mt-4 md:mt-0 opacity-50 grayscale hover:grayscale-0 transition-all duration-500">
                <i class="fab fa-cc-visa text-2xl"></i>
                <i class="fab fa-cc-mastercard text-2xl"></i>
                <i class="fa-brands fa-google-pay text-2xl"></i>
            </div>
        </div>
    </div>
</footer>

<!-- MOBILE IPHONE GLASS DOCK -->
<style>
    @media screen and (min-width: 768px) {
        #driyum-mobile-dock-v2 {
            display: none !important;
        }
    }

    @media screen and (max-width: 767px) {
        #driyum-mobile-dock-v2 {
            display: flex;
            justify-content: center;
            position: fixed;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            left: 0;
            right: 0;
            padding: 0 12px;
            z-index: 999;
            pointer-events: none;
            view-transition-name: driyum-mobile-dock;
        }

        #driyum-mobile-dock-inner-v2 {
            pointer-events: auto;
            position: relative;
            width: 100%;
            max-width: 404px;
            height: 62px;
            padding: 5px;
            border-radius: 9999px;
            background-color: rgba(255, 255, 255, 0.48);
            backdrop-filter: blur(22px) saturate(200%);
            -webkit-backdrop-filter: blur(22px) saturate(200%);
            border: 1px solid rgba(255, 255, 255, 0.78);
            box-shadow:
                0 16px 38px -8px rgba(0, 42, 35, 0.2),
                0 4px 12px rgba(15, 23, 42, 0.08),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.94),
                inset 0 -1.5px 2px rgba(0, 79, 66, 0.08);
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            align-items: center;
            transition: background-color 0.38s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.38s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Specular top glass dome highlight */
        #driyum-mobile-dock-inner-v2::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 0;
            background: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.56) 0%,
                rgba(255, 255, 255, 0.08) 42%,
                rgba(255, 255, 255, 0) 62%
            );
            transition: opacity 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Smooth crossfaded dark obsidian glass overlay (avoids gradient snap) */
        #driyum-mobile-dock-inner-v2::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            pointer-events: none;
            z-index: 0;
            opacity: 0;
            background: linear-gradient(
                135deg,
                rgba(18, 30, 26, 0.72) 0%,
                rgba(9, 18, 15, 0.56) 50%,
                rgba(20, 32, 28, 0.68) 100%
            );
            transition: opacity 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        #dock-sliding-pill {
            position: absolute;
            top: 5px;
            bottom: 5px;
            left: 0;
            width: 0;
            border-radius: 9999px;
            background-color: rgba(255, 255, 255, 0.84);
            border: 1px solid rgba(255, 255, 255, 0.95);
            box-shadow:
                0 3px 10px rgba(0, 79, 66, 0.11),
                inset 0 1.5px 1px rgba(255, 255, 255, 1),
                inset 0 -1px 1px rgba(0, 79, 66, 0.06);
            pointer-events: none;
            z-index: 1;
            opacity: 0;
            overflow: hidden;
            will-change: transform, width, opacity;
            transition:
                transform 0.42s cubic-bezier(0.22, 1.18, 0.36, 1),
                width 0.36s cubic-bezier(0.22, 1.18, 0.36, 1),
                opacity 0.2s ease,
                background-color 0.38s cubic-bezier(0.22, 1, 0.36, 1),
                border-color 0.38s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        #dock-sliding-pill::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            opacity: 0;
            background: linear-gradient(
                180deg,
                rgba(25, 220, 126, 0.28) 0%,
                rgba(25, 220, 126, 0.12) 100%
            );
            transition: opacity 0.38s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Instant SSR initial position (zero opacity-0 flash on page render) */
        #driyum-mobile-dock-v2[data-base-idx="0"] #dock-sliding-pill {
            opacity: 1;
            width: calc(20% - 8px);
            left: 8px;
        }
        #driyum-mobile-dock-v2[data-base-idx="1"] #dock-sliding-pill {
            opacity: 1;
            width: calc(20% - 8px);
            left: calc(20% + 6px);
        }
        #driyum-mobile-dock-v2[data-base-idx="3"] #dock-sliding-pill {
            opacity: 1;
            width: calc(20% - 8px);
            left: calc(60% + 2px);
        }

        .dock-item-v2 {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2.5px;
            background: transparent;
            border: none;
            padding: 0;
            text-decoration: none;
            color: #1e293b;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.45);
            cursor: pointer;
            transition: color 0.34s ease, text-shadow 0.34s ease, transform 0.14s ease;
            -webkit-tap-highlight-color: transparent;
        }

        .dock-item-v2:active {
            transform: scale(0.92);
        }

        .dock-icon-pill {
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s cubic-bezier(0.22, 1.25, 0.36, 1), color 0.34s ease;
        }

        .dock-icon-pill i {
            font-size: 16px;
        }

        .dock-label-v2 {
            font-family: 'Figtree', sans-serif;
            font-size: 10.5px;
            line-height: 1.1;
            font-weight: 600;
            color: inherit;
            transition: color 0.34s ease;
        }

        .dock-item-v2.active {
            color: #004F42;
        }

        .dock-item-v2.active .dock-icon-pill {
            transform: translateY(-1px) scale(1.06);
            color: #004F42;
        }

        .dock-item-v2.active .dock-label-v2 {
            font-weight: 700;
            color: #004F42;
        }

        .dock-bag-slot {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .dock-bag-btn {
            position: relative;
            width: 52px;
            height: 48px;
            border-radius: 9999px;
            background: rgba(0, 79, 66, 0.94);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.24);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.24),
                0 6px 16px rgba(0, 79, 66, 0.28);
            cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.34s ease, box-shadow 0.34s ease, transform 0.16s cubic-bezier(0.22, 1.25, 0.36, 1);
            -webkit-tap-highlight-color: transparent;
        }

        .dock-bag-btn:active {
            transform: scale(0.92);
            background: #003b31;
        }

        .dock-bag-btn i {
            font-size: 17px;
            color: #19DC7E;
        }

        .dock-badge-v2 {
            position: absolute;
            top: -4px;
            right: -4px;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            background: #19DC7E;
            color: #002A23;
            border: 2px solid rgba(255, 255, 255, 0.96);
            font-family: 'Figtree', sans-serif;
            font-size: 10px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
            transition: border-color 0.34s ease;
        }

        /* Adaptive Dark Backdrop Mode (crossfaded via opacity for seamless transition) */
        #driyum-mobile-dock-v2.dock-on-dark #driyum-mobile-dock-inner-v2 {
            background-color: rgba(12, 22, 19, 0.45);
            border-color: rgba(255, 255, 255, 0.22);
            box-shadow:
                0 18px 40px -8px rgba(0, 0, 0, 0.55),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.26),
                inset 0 -1px 2px rgba(0, 0, 0, 0.32);
        }

        #driyum-mobile-dock-v2.dock-on-dark #driyum-mobile-dock-inner-v2::before {
            opacity: 0.32;
        }

        #driyum-mobile-dock-v2.dock-on-dark #driyum-mobile-dock-inner-v2::after {
            opacity: 1;
        }

        #driyum-mobile-dock-v2.dock-on-dark #dock-sliding-pill {
            background-color: rgba(14, 28, 24, 0.32);
            border-color: rgba(25, 220, 126, 0.4);
            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.28),
                inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }

        #driyum-mobile-dock-v2.dock-on-dark #dock-sliding-pill::after {
            opacity: 1;
        }

        #driyum-mobile-dock-v2.dock-on-dark .dock-item-v2 {
            color: rgba(241, 245, 249, 0.9);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
        }

        #driyum-mobile-dock-v2.dock-on-dark .dock-item-v2.active,
        #driyum-mobile-dock-v2.dock-on-dark .dock-item-v2.active .dock-icon-pill,
        #driyum-mobile-dock-v2.dock-on-dark .dock-item-v2.active .dock-label-v2 {
            color: #19DC7E;
            text-shadow: none;
        }

        #driyum-mobile-dock-v2.dock-on-dark .dock-bag-btn {
            border-color: rgba(25, 220, 126, 0.45);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.22),
                0 6px 18px rgba(0, 0, 0, 0.45);
        }

        #driyum-mobile-dock-v2.dock-on-dark .dock-badge-v2 {
            border-color: #0b1613;
        }

        @media (prefers-reduced-motion: reduce) {
            #dock-sliding-pill, #dock-sliding-pill::after, .dock-icon-pill, .dock-item-v2, .dock-bag-btn,
            #driyum-mobile-dock-inner-v2, #driyum-mobile-dock-inner-v2::before, #driyum-mobile-dock-inner-v2::after {
                transition: none !important;
            }
        }
    }
</style>

<?php
$curr_dock_page = basename($_SERVER['PHP_SELF'] ?? '');
$dock_is_home = in_array($curr_dock_page, ['index.php', ''], true);
$dock_is_shop = in_array($curr_dock_page, ['shop.php', 'product.php'], true);
$dock_is_track = ($curr_dock_page === 'track.php');
$dock_base_idx = $dock_is_home ? '0' : ($dock_is_shop ? '1' : ($dock_is_track ? '3' : ''));
$dock_cart_count = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum(array_map('intval', $_SESSION['cart'])) : 0;
?>
<nav id="driyum-mobile-dock-v2" class="md:hidden" aria-label="Mobile Bottom Navigation" data-base-idx="<?php echo htmlspecialchars($dock_base_idx); ?>">
    <div id="driyum-mobile-dock-inner-v2">
        <span id="dock-sliding-pill" aria-hidden="true"></span>

        <!-- Home -->
        <a href="<?php echo get_url(''); ?>" data-dock-idx="0" class="dock-item-v2 <?php echo $dock_is_home ? 'active' : ''; ?>">
            <div class="dock-icon-pill"><i class="fas fa-house" aria-hidden="true"></i></div>
            <span class="dock-label-v2">Home</span>
        </a>

        <!-- Shop -->
        <a href="<?php echo get_url('shop'); ?>" data-dock-idx="1" class="dock-item-v2 <?php echo $dock_is_shop ? 'active' : ''; ?>">
            <div class="dock-icon-pill"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></div>
            <span class="dock-label-v2">Shop</span>
        </a>

        <!-- Center Bag Action -->
        <div class="dock-bag-slot">
            <button type="button" onclick="openCartSidebar()" class="dock-bag-btn" aria-label="Open shopping bag">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                <span class="dock-badge-v2" id="dock-cart-count"><?php echo (int)$dock_cart_count; ?></span>
            </button>
        </div>

        <!-- Track -->
        <a href="<?php echo get_url('track'); ?>" data-dock-idx="3" class="dock-item-v2 <?php echo $dock_is_track ? 'active' : ''; ?>">
            <div class="dock-icon-pill"><i class="fas fa-truck-fast" aria-hidden="true"></i></div>
            <span class="dock-label-v2">Track</span>
        </a>

        <!-- Menu -->
        <button id="mobile-menu-trigger-btn" type="button" data-dock-idx="4" onclick="toggleMobileMenuDrawer()" class="dock-item-v2" aria-expanded="false" aria-label="Toggle menu">
            <div class="dock-icon-pill"><i class="fas fa-bars" aria-hidden="true"></i></div>
            <span class="dock-label-v2">Menu</span>
        </button>
    </div>
</nav>

<script>
    (function () {
        const dock = document.getElementById('driyum-mobile-dock-v2');
        const inner = document.getElementById('driyum-mobile-dock-inner-v2');
        const pill = document.getElementById('dock-sliding-pill');

        function moveDockPillTo(el, animate) {
            if (!dock || !inner || !pill) return;
            if (!el || inner.offsetWidth === 0) {
                pill.style.opacity = '0';
                return;
            }
            const inset = 3;
            const targetW = Math.max(36, el.offsetWidth - inset * 2);
            const targetX = el.offsetLeft + inset;

            if (!animate) {
                pill.style.transition = 'none';
            }
            pill.style.left = '0';
            pill.style.width = targetW + 'px';
            pill.style.transform = 'translate3d(' + targetX + 'px, 0, 0)';
            pill.style.opacity = '1';

            if (!animate) {
                void pill.offsetWidth;
                pill.style.transition = '';
            }
        }

        function setDockActiveTab(idx, animate) {
            if (!dock) return;
            dock.querySelectorAll('.dock-item-v2').forEach((item) => item.classList.remove('active'));
            const target = idx !== '' && idx !== null
                ? dock.querySelector('.dock-item-v2[data-dock-idx="' + idx + '"]')
                : null;
            if (target) {
                target.classList.add('active');
                moveDockPillTo(target, animate);
            } else {
                moveDockPillTo(null, animate);
            }
        }

        // Restore backdrop polarity + run pill handoff cleanly with zero visual jump
        if (dock && inner && pill) {
            let prevIdx = null;
            try {
                if (sessionStorage.getItem('driyum_dock_dark') === '1') {
                    dock.classList.add('dock-on-dark');
                }
                prevIdx = sessionStorage.getItem('driyum_dock_prev');
                sessionStorage.removeItem('driyum_dock_prev');
            } catch (e) {}

            const baseIdx = dock.getAttribute('data-base-idx') || '';
            const currentEl = baseIdx !== '' ? dock.querySelector('.dock-item-v2[data-dock-idx="' + baseIdx + '"]') : null;
            const prevEl = prevIdx !== null ? dock.querySelector('.dock-item-v2[data-dock-idx="' + prevIdx + '"]') : null;

            if (currentEl && prevEl && prevEl !== currentEl && inner.offsetWidth > 0) {
                moveDockPillTo(prevEl, false);
                requestAnimationFrame(() => moveDockPillTo(currentEl, true));
            }
            // Note: When prevEl === currentEl or no prevIdx, pure CSS already positions #dock-sliding-pill accurately at t=0 without touching style.

            // Record previous tab index + start sliding immediately on tap
            dock.querySelectorAll('a.dock-item-v2[data-dock-idx]').forEach((link) => {
                link.addEventListener('click', (e) => {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    const activeNow = dock.querySelector('.dock-item-v2.active');
                    const outgoingIdx = activeNow ? activeNow.getAttribute('data-dock-idx') : baseIdx;
                    const nextIdx = link.getAttribute('data-dock-idx');
                    try {
                        if (outgoingIdx !== null && outgoingIdx !== '') {
                            sessionStorage.setItem('driyum_dock_prev', outgoingIdx);
                        }
                    } catch (err) {}
                    if (nextIdx) setDockActiveTab(nextIdx, true);
                });
            });

            window.addEventListener('resize', () => {
                const activeEl = dock.querySelector('.dock-item-v2.active');
                moveDockPillTo(activeEl, false);
                scheduleDockPolarity();
            });

            function parseDockRgba(bg) {
                if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') return null;
                const m = bg.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i);
                if (!m) return null;
                const a = m[4] !== undefined ? parseFloat(m[4]) : 1;
                return { r: +m[1], g: +m[2], b: +m[3], a };
            }

            let dockPolarityRaf = 0;
            function updateDockBackdropPolarity() {
                dockPolarityRaf = 0;
                if (!inner || inner.offsetWidth === 0 || !document.elementsFromPoint) return;
                const rect = inner.getBoundingClientRect();
                const y = Math.min(window.innerHeight - 2, Math.max(2, rect.top + rect.height / 2));
                const xs = [rect.left + rect.width * 0.22, rect.left + rect.width * 0.5, rect.left + rect.width * 0.78];

                let lumSum = 0;
                for (let s = 0; s < xs.length; s++) {
                    const stack = document.elementsFromPoint(xs[s], y);
                    let lum = 246;
                    for (let k = 0; k < stack.length; k++) {
                        const el = stack[k];
                        if (!el || dock.contains(el)) continue;
                        const tag = el.tagName;
                        // Ignore narrow UI controls/buttons so passing a dark cart button never flickers the dock
                        if ((tag === 'BUTTON' || tag === 'A' || tag === 'I' || tag === 'SPAN' || tag === 'SVG') && el.offsetWidth < inner.offsetWidth * 0.7) {
                            continue;
                        }
                        const st = getComputedStyle(el);
                        if (parseFloat(st.opacity) < 0.45) continue;
                        const c = parseDockRgba(st.backgroundColor);
                        if (c && c.a >= 0.35) {
                            lum = 0.2126 * c.r + 0.7152 * c.g + 0.0722 * c.b;
                            break;
                        }
                    }
                    lumSum += lum;
                }

                const avgLum = lumSum / xs.length;
                const currentlyDark = dock.classList.contains('dock-on-dark');
                // 30-unit hysteresis band prevents edge flicker when scrolling near boundaries
                const isDark = currentlyDark ? (avgLum <= 145) : (avgLum < 115);
                if (isDark !== currentlyDark) {
                    dock.classList.toggle('dock-on-dark', isDark);
                }
                try {
                    sessionStorage.setItem('driyum_dock_dark', isDark ? '1' : '0');
                } catch (e) {}
            }

            function scheduleDockPolarity() {
                if (dockPolarityRaf) return;
                dockPolarityRaf = requestAnimationFrame(updateDockBackdropPolarity);
            }

            window.addEventListener('scroll', scheduleDockPolarity, { passive: true });
            window.addEventListener('load', updateDockBackdropPolarity);
            window.addEventListener('pageshow', (e) => {
                if (!e.persisted) return;
                const baseEl = baseIdx !== '' ? dock.querySelector('.dock-item-v2[data-dock-idx="' + baseIdx + '"]') : null;
                setDockActiveTab(baseIdx !== '' ? baseIdx : null, false);
                if (!baseEl) moveDockPillTo(null, false);
                updateDockBackdropPolarity();
            });
            updateDockBackdropPolarity();
        }

        // DEFINE TOGGLE FUNCTION IMMEDIATELY FOR DOCK & TOPBAR RELIABILITY
        window.toggleMobileMenuDrawer = function(forceOpen) {
            const overlay = document.getElementById('mobile-menu-overlay');
            const drawer = document.getElementById('mobile-menu-drawer');
            const bottomNavBtn = document.getElementById('mobile-menu-trigger-btn');
            const topNavBtn = document.getElementById('mobile-top-menu-btn');

            if (!overlay || !drawer) return;

            const isHidden = overlay.classList.contains('hidden');
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : isHidden;

            if (shouldOpen && isHidden) {
                overlay.classList.remove('hidden');
                void overlay.offsetWidth;
                overlay.style.opacity = '1';
                drawer.style.transform = 'translateX(0)';
                document.body.style.overflow = 'hidden';

                setDockActiveTab('4', true);
                if (bottomNavBtn) {
                    bottomNavBtn.setAttribute('aria-expanded', 'true');
                    const icon = bottomNavBtn.querySelector('i');
                    const label = bottomNavBtn.querySelector('.dock-label-v2');
                    if (icon) icon.className = 'fas fa-times';
                    if (label) label.textContent = 'Close';
                }
                if (topNavBtn) {
                    topNavBtn.setAttribute('aria-expanded', 'true');
                    const topIcon = topNavBtn.querySelector('i');
                    if (topIcon) topIcon.className = 'fas fa-times text-base';
                }
            } else if (!shouldOpen && !isHidden) {
                overlay.style.opacity = '0';
                drawer.style.transform = 'translateX(-100%)';
                setTimeout(() => overlay.classList.add('hidden'), 300);
                document.body.style.overflow = '';

                const baseIdx = dock ? (dock.getAttribute('data-base-idx') || '') : '';
                setDockActiveTab(baseIdx !== '' ? baseIdx : null, true);
                if (bottomNavBtn) {
                    bottomNavBtn.setAttribute('aria-expanded', 'false');
                    const icon = bottomNavBtn.querySelector('i');
                    const label = bottomNavBtn.querySelector('.dock-label-v2');
                    if (icon) icon.className = 'fas fa-bars';
                    if (label) label.textContent = 'Menu';
                }
                if (topNavBtn) {
                    topNavBtn.setAttribute('aria-expanded', 'false');
                    const topIcon = topNavBtn.querySelector('i');
                    if (topIcon) topIcon.className = 'fas fa-bars text-base';
                }
            }
        };

        // Close drawer with Escape and support touch-tap toggle for Categories mega-menu on tablets
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const overlay = document.getElementById('mobile-menu-overlay');
                    if (overlay && !overlay.classList.contains('hidden')) {
                        window.toggleMobileMenuDrawer(false);
                    }
                    const mega = document.getElementById('desktop-categories-trigger');
                    if (mega) mega.classList.remove('is-open');
                }
            });

            const megaTrigger = document.getElementById('desktop-categories-trigger');
            if (megaTrigger) {
                const triggerLink = megaTrigger.querySelector('a');
                if (triggerLink && window.matchMedia && window.matchMedia('(hover: none)').matches) {
                    triggerLink.addEventListener('click', function(e) {
                        if (!megaTrigger.classList.contains('is-open')) {
                            e.preventDefault();
                            megaTrigger.classList.add('is-open');
                        }
                    });
                }
                document.addEventListener('click', function(e) {
                    if (!megaTrigger.contains(e.target)) {
                        megaTrigger.classList.remove('is-open');
                    }
                });
            }
        });
    })();
</script>



<!-- Toast Container for Notifications -->
<div id="toast-container" class="fixed bottom-24 right-4 z-[9999] md:bottom-4"></div>

<script>
function subscribeNewsletter(e) {
    e.preventDefault();
    const form = document.getElementById('newsletter-form');
    // ... existing logic ...
    const formData = new FormData(form);
    const btn = form.querySelector('button');
    const icon = btn.querySelector('i');
    
    icon.className = 'fas fa-spinner fa-spin';
    
    fetch('<?php echo get_url('api/subscribe.php'); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(typeof showToast === 'function') showToast(data.message, data.success ? 'success' : 'error');
        if(data.success) form.reset();
    })
    .catch(error => { console.error('Error:', error); })
    .finally(() => { icon.className = 'fas fa-arrow-right'; });
}
</script>


