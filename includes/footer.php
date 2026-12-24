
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

<!-- MOBILE NAV - CHUNKY PREMIUM - V2 Modern -->
<style>
    /* Modern iOS-Style Floating Dock */
    #driyum-mobile-dock-v2 {
        display: none;
        position: fixed;
        bottom: 10px;
        left: 0;
        right: 0;
        justify-content: center;
        z-index: 999; /* Higher than page content, below modals (1000+) */
        pointer-events: none; /* Container is passthrough */
    }

    @media screen and (max-width: 768px) {
        #driyum-mobile-dock-v2 {
            display: flex;
            animation: dock-pop-up 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes dock-pop-up {
            from { transform: translateY(100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        #driyum-mobile-dock-inner-v2 {
            pointer-events: auto;
            background: rgba(5, 5, 5, 0.98); /* Slate 900 Glass */  
            backdrop-filter: blur(24px) saturate(140%);
            -webkit-backdrop-filter: blur(24px) saturate(140%);
            
            border: 1px solid rgba(27, 26, 26, 0.04);
            box-shadow: 
                0 20px 40px -5px rgba(0, 0, 0, 0.4),
                0 10px 10px -5px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.15); /* Top highlight */
            
            border-radius: 10px;
            padding: 0 28px;
            height: 60px;
            width: 650px;
            min-width: 320px;
            max-width: 95%;
            
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        @keyframes dot-fade {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .dock-item-v2 {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #fafbfbff; /* Slate 400 */
            text-decoration: none;
            background: transparent;
            border: none;
            padding: 0;
            width: 60px;
            height: 100%;
            position: relative;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            gap: 4px;
        }
        
        .dock-label-v2 {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-family: 'Figtree', sans-serif;
            opacity: 0.7;
            transition: all 0.3s ease;
            pointer-events: none;
        }

        /* Hover/Active Effects */
        .dock-item-v2 i {
            font-size: 18px;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.2s;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .dock-item-v2.active i {
            color: #24B25D;
            transform: translateY(-1px) scale(1.05);
            filter: drop-shadow(0 0 12px rgba(25, 220, 126, 0.4));
        }

        .dock-item-v2.active .dock-label-v2 {
            color: #24B25D;
            opacity: 1;
            transform: translateY(-1px);
        }

        .dock-item-v2.active::after {
            content: '';
            position: absolute;
            bottom: 6px;
            width: 4px;
            height: 4px;
            background: #24B25D;
            border-radius: 50%;
            box-shadow: 0 0 12px rgba(25, 220, 126, 0.8);
            animation: dot-fade 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        /* FAB (Cart) Button */
        .dock-fab-wrapper-v2 {
            position: relative;
            width: 76px;
            height: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            transform: translateY(-34px);
            z-index: 10;
        }

        .dock-fab-v2 {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #24B25D 0%, #059669 100%);
            border: 6px solid #0f172a; /* Slate 900 to match background */
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #022c22;
            box-shadow: 
                0 15px 30px -5px rgba(25, 220, 126, 0.5),
                inset 0 2px 4px rgba(255, 255, 255, 0.3);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            cursor: pointer;
        }

        .dock-fab-v2:active {
            transform: scale(0.9);
        }

        .dock-fab-v2 i {
            font-size: 28px;
        }

        .dock-badge-v2 {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #EF4444;
            color: white;
            font-size: 10px;
            font-weight: 900;
            min-width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 99px;
            border: 3px solid #0f172a;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            animation: dock-pop-up 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
    }
</style>

<script>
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

            if (bottomNavBtn) {
                bottomNavBtn.classList.add('active');
                const icon = bottomNavBtn.querySelector('i');
                const label = bottomNavBtn.querySelector('span');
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

            if (bottomNavBtn) {
                bottomNavBtn.classList.remove('active');
                const icon = bottomNavBtn.querySelector('i');
                const label = bottomNavBtn.querySelector('span');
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
</script>

<div id="driyum-mobile-dock-v2">
    <div id="driyum-mobile-dock-inner-v2">
        <!-- Home -->
        <a href="<?php echo get_url(''); ?>" class="dock-item-v2 <?php echo in_array(basename($_SERVER['PHP_SELF']), ['index.php', '']) ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span class="dock-label-v2">Home</span>
        </a>

        <!-- Shop -->
        <a href="<?php echo get_url('shop'); ?>" class="dock-item-v2 <?php echo basename($_SERVER['PHP_SELF'])=='shop.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-bag-shopping"></i>
            <span class="dock-label-v2">Shop</span>
        </a>

        <!-- Cart FAB (Center) -->
        <div class="dock-fab-wrapper-v2">
            <a href="#" onclick="openCartSidebar(); return false;" class="dock-fab-v2">
                <i class="fas fa-shopping-cart"></i>
                <span class="dock-badge-v2" id="mobile-cart-count">0</span>
            </a>
        </div>

        <!-- Track -->
        <a href="<?php echo get_url('track'); ?>" class="dock-item-v2 <?php echo basename($_SERVER['PHP_SELF'])=='track.php' ? 'active' : ''; ?>">
            <i class="fas fa-map-location-dot"></i>
            <span class="dock-label-v2">Track</span>
        </a>

        <!-- Menu (Hamburger) -->
        <button id="mobile-menu-trigger-btn" onclick="toggleMobileMenuDrawer(); return false;" class="dock-item-v2">
            <i class="fas fa-bars"></i>
            <span class="dock-label-v2">Menu</span>
        </button>
    </div>
</div>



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


