    <?php
    // Functionality checks
    require_once 'includes/affiliate_tracker.php'; // Affiliate Tracking
    $is_logged_in = isset($_SESSION['user_id']); // Assuming session format

    try {
        // Maintenance Mode Check
        $maintenance = get_setting('maintenance_mode', 'off');
        if ($maintenance === 'on' && !isset($_SESSION['is_admin']) && basename($_SERVER['PHP_SELF']) !== 'maintenance.php' && strpos($_SERVER['PHP_SELF'], 'admin/') === false) {
            header("Location: " . get_url('maintenance.php'));
            exit;
        }

        // Fetch Dynamic Settings
        $store_name = get_setting('store_name', 'DRIYUM');
        $announcement_raw = get_setting('announcement_text', '🚀 Free Shipping on All Orders Over ₹499 • 🌿 100% Organic & Natural');
        $announcement_bg = get_setting('announcement_bg_color', '#004f42');
        
        // Convert popular emojis to FA icons for premium feel
        $announcement_raw = str_replace(
            ['🚀', '🌿', '✨', '⚡', '📦'], 
            ['<i class="fas fa-bolt text-[#19DC7E] mr-2"></i>', '<i class="fas fa-leaf text-[#19DC7E] mr-2"></i>', '<i class="fas fa-star text-[#19DC7E] mr-2"></i>', '<i class="fas fa-bolt text-[#19DC7E] mr-2"></i>', '<i class="fas fa-box text-[#19DC7E] mr-2"></i>'], 
            $announcement_raw
        );
        
        $announcement_parts = explode('•', $announcement_raw);

        // Support & Social Settings
        $support_phone = get_setting('support_phone', '+91 9419809801');
        $support_email = get_setting('support_email', 'contact@driyum.com');
        // Run periodic tasks (Abandoned cart reminders, etc)
        run_crons();
    } catch (Throwable $e) {
        // Silence DB errors in header and use safe defaults
        $store_name = 'DRIYUM';
        $announcement_parts = ['🚀 Welcome to Driyum • 🌿 All Organic Goodness'];
        $support_phone = '+91 9419809801';
        $support_email = 'contact@driyum.com';
    }
    ?>

    <!-- Global SEO tags are handled in head.php -->
    <?php
    // Header specific logic if needed
    $show_preloader = empty($_SESSION['driyum_preloader_shown']);
    if ($show_preloader && session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['driyum_preloader_shown'] = true;
    }
    ?>

    <?php if ($show_preloader): ?>
    <!-- ULTRA FUN PREMIUM PRELOADER (Once Per Session) -->
    <style>
        #premium-preloader {
            position: fixed;
            inset: 0;
            background-color: #FFFBEB;
            z-index: 200000;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.6s cubic-bezier(0.85, 0, 0.15, 1);
            overflow: hidden;
        }
        #premium-preloader.hide {
            opacity: 0;
            visibility: hidden;
            transform: scale(1.2); /* Zoom reveal effect */
        }
        .loader-content {
            text-align: center;
            animation: loader-enter 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            position: relative;
            z-index: 10;
        }
        
        /* Sparkle Background */
        .loader-bg-sparkles {
            position: absolute;
            inset: 0;
            z-index: 1;
            opacity: 0.4;
        }
        
        .loader-logo-wrap {
            position: relative;
            display: inline-block;
            margin-bottom: 25px;
        }
        .loader-logo-main {
            width: 110px;
            animation: loader-bounce 0.8s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite alternate;
            z-index: 2;
            position: relative;
        }
        .loader-logo-shadow {
            width: 60px;
            height: 6px;
            background: rgba(0,0,0,0.05);
            border-radius: 50%;
            margin: -10px auto 0;
            animation: shadow-pulse 0.8s ease-in-out infinite alternate;
        }
        
        /* Fun Floating Emojis */
        .floating-emoji {
            position: absolute;
            font-size: 28px;
            opacity: 0;
            pointer-events: none;
            animation: emoji-float-pro 4s ease-in-out infinite;
        }
        @keyframes emoji-float-pro {
            0% { transform: translate(0, 0) scale(0.5) rotate(0deg); opacity: 0; }
            20% { opacity: 0.8; transform: translate(var(--tw-x1), var(--tw-y1)) scale(1.2) rotate(10deg); }
            80% { opacity: 0.8; transform: translate(var(--tw-x2), var(--tw-y2)) scale(1) rotate(-10deg); }
            100% { transform: translate(var(--tw-x3), var(--tw-y3)) scale(0.5) rotate(0deg); opacity: 0; }
        }

        @keyframes loader-bounce {
            from { transform: translateY(0); }
            to { transform: translateY(-30px); }
        }
        @keyframes shadow-pulse {
            from { transform: scale(1); opacity: 0.2; }
            to { transform: scale(1.5); opacity: 0.05; }
        }

        .loader-funny-text {
            font-family: 'Delius', cursive;
            font-weight: 700;
            color: #111827;
            font-size: 15px;
            margin-bottom: 20px;
            height: 24px;
            display: block;
            transition: all 0.3s;
            filter: blur(0px);
        }
        .loader-funny-text.blur {
            filter: blur(4px);
            opacity: 0;
            transform: translateY(-5px);
        }

        .chunky-loader-bar-wrap {
            width: 160px;
            height: 8px;
            background: #f1f5f9;
            border-radius: 20px;
            margin: 0 auto;
            overflow: hidden;
            border: 2px solid white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .chunky-loader-fill {
            height: 100%;
            background: #19DC7E;
            box-shadow: 0 0 15px rgba(25, 220, 126, 0.5);
            animation: progress-shimmer 1.5s infinite linear;
            width: 100%;
            transform-origin: left;
        }
    </style>

    <div id="premium-preloader">
        <div class="loader-bg-sparkles" id="sparkle-wrap"></div>
        
        <div class="loader-content">
            <!-- Floating icons for fun (No emojis for premium feel) -->
            <span class="floating-emoji text-[#19DC7E]" style="--tw-x1:-60px; --tw-y1:-80px; --tw-x2:-80px; --tw-y2:-140px; --tw-x3:-100px; --tw-y3:-200px; left:0; top:0; animation-delay:0s;"><i class="fas fa-seedling"></i></span>
            <span class="floating-emoji text-pink-400" style="--tw-x1:60px; --tw-y1:-70px; --tw-x2:90px; --tw-y2:-120px; --tw-x3:120px; --tw-y3:-180px; right:0; top:10px; animation-delay:0.5s;"><i class="fas fa-apple-whole"></i></span>
            <span class="floating-emoji text-amber-500" style="--tw-x1:-50px; --tw-y1:60px; --tw-x2:-70px; --tw-y2:110px; --tw-x3:-90px; --tw-y3:160px; left:20px; bottom:20px; animation-delay:1s;"><i class="fas fa-cookie-bite"></i></span>
            <span class="floating-emoji text-emerald-400" style="--tw-x1:50px; --tw-y1:50px; --tw-x2:70px; --tw-y2:100px; --tw-x3:90px; --tw-y3:150px; right:20px; bottom:0px; animation-delay:1.5s;"><i class="fas fa-leaf"></i></span>
            
            <div class="loader-logo-wrap">
                <img src="<?php echo get_url('assets/images/logoicon.png'); ?>" alt="Loading..." class="loader-logo-main">
                <div class="loader-logo-shadow"></div>
            </div>
            
            <span class="loader-funny-text" id="loader-msg">Getting the flavor ready...</span>
            
            <div class="chunky-loader-bar-wrap">
                <div class="chunky-loader-fill"></div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const preloader = document.getElementById('premium-preloader');
            try {
                if (sessionStorage.getItem('driyum_preloader_seen') === '1') {
                    if (preloader) preloader.remove();
                    return;
                }
                sessionStorage.setItem('driyum_preloader_seen', '1');
            } catch (e) {}

            const messages = [
                "Waking up the fruits...",
                "Measuring the crunch level...",
                "Adding a pinch of Kashmir...",
                "Testing for deliciousness...",
                "Almost flavor-ready!"
            ];
            let msgIndex = 0;
            const msgEl = document.getElementById('loader-msg');

            const cycleText = setInterval(() => {
                if (msgEl) {
                    msgEl.classList.add('blur');
                    setTimeout(() => {
                        msgIndex = (msgIndex + 1) % messages.length;
                        msgEl.innerText = messages[msgIndex];
                        msgEl.classList.remove('blur');
                    }, 300);
                }
            }, 1200);

            // Create subtle sparkles
            const sparkleWrap = document.getElementById('sparkle-wrap');
            if (sparkleWrap) {
                for (let i = 0; i < 30; i++) {
                    const sparkle = document.createElement('div');
                    sparkle.style.position = 'absolute';
                    sparkle.style.width = '2px';
                    sparkle.style.height = '2px';
                    sparkle.style.background = '#19DC7E';
                    sparkle.style.borderRadius = '50%';
                    sparkle.style.left = Math.random() * 100 + '%';
                    sparkle.style.top = Math.random() * 100 + '%';
                    sparkle.style.opacity = Math.random();
                    sparkle.style.animation = `pulse ${1 + Math.random() * 2}s infinite alternate`;
                    sparkleWrap.appendChild(sparkle);
                }
            }

            function hidePreloader() {
                if (preloader && !preloader.dataset.hidden) {
                    clearInterval(cycleText);
                    preloader.dataset.hidden = '1';
                    preloader.classList.add('hide');
                    setTimeout(() => preloader.remove(), 700);
                }
            }

            window.addEventListener('load', hidePreloader);
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) hidePreloader();
            });
            setTimeout(hidePreloader, 4500);
        })();
    </script>
    <?php endif; ?>

    <!-- INFINITE MARQUEE -->
    <div class="text-white overflow-hidden py-1.5 md:py-2.5 relative z-[40] border-b border-[#19DC7E]/30 font-cute" style="background-color: <?php echo $announcement_bg; ?>;">
        

        <div class="flex whitespace-nowrap animate-[marquee_20s_linear_infinite] hover:[animation-play-state:paused] items-center">
            <?php for($i=0; $i<10; $i++): ?>
                <?php foreach($announcement_parts as $msg): ?>
                    <div class="flex items-center gap-3 mx-6">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#19DC7E] animate-pulse"></span>
                        <span class="font-heading font-bold text-xs tracking-widest uppercase text-white">
                            <?php echo trim($msg); ?>
                        </span>
                        <i class="fas fa-star text-[8px] text-[#19DC7E]/50 ml-3"></i>
                    </div>
                <?php endforeach; ?>
            <?php endfor; ?>
        </div>
    </div>

    <style>
    @keyframes marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
    </style>

    <!-- DESKTOP HEADER -->
    <header class="hidden md:block sticky top-0 z-[100] bg-white/80 backdrop-blur-xl border-b border-gray-100 transition-all shadow-sm">
        <div class="container mx-auto px-4 lg:px-8 h-20 lg:h-20 flex items-center justify-between">
            
            <!-- Logo -->
            <a href="<?php echo get_url(''); ?>" class="flex items-center gap-2 group shrink-0" aria-label="<?php echo $store_name; ?> - Home">
                <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="<?php echo $store_name; ?> Logo" width="100" height="100" class="w-20 lg:w-24">
            </a>

            <!-- Navigation with Mega Menu -->
            <nav class="h-full flex items-center gap-4 lg:gap-7" aria-label="Desktop Navigation">
                
                <a href="<?php echo get_url('shop'); ?>" class="font-heading font-semibold text-black hover:text-[#004F42] transition whitespace-nowrap text-sm">Shop</a>
                
                <?php
                $all_header_cats = [];
                try {
                    $all_header_cats = get_all_categories();
                } catch (Throwable $e) {
                    $all_header_cats = [];
                }
                ?>
                <!-- MEGA MENU TRIGGER -->
                <div class="mega-menu-trigger h-full flex items-center cursor-pointer group" id="desktop-categories-trigger">
                    <a href="<?php echo get_url('shop'); ?>" class="font-heading font-semibold text-black group-hover:text-[#004F42] transition py-2 whitespace-nowrap text-sm inline-flex items-center gap-1.5" aria-haspopup="true" aria-expanded="false">
                        <span>Categories</span>
                        <i class="fas fa-chevron-down text-[10px] opacity-60 transition-transform duration-200 group-hover:rotate-180" aria-hidden="true"></i>
                    </a>
                    
                    <!-- MEGA MENU CONTENT -->
                    <div class="mega-menu">
                        <div class="max-w-7xl mx-auto px-5 py-6 lg:px-8 lg:py-7">
                            <?php 
                            try {
                                $header_cats = array_slice($all_header_cats, 0, 3);
                                $extra_cats = array_slice($all_header_cats, 3);
                                $highlight = fetch_one("SELECT id, name, slug, image, price FROM products WHERE is_active = 1 AND is_featured = 1 ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, RAND() LIMIT 1");
                                if (!$highlight) {
                                    $highlight = fetch_one("SELECT id, name, slug, image, price FROM products WHERE is_active = 1 ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, created_at DESC LIMIT 1");
                                }
                            ?>
                            <div class="grid grid-cols-12 gap-5 lg:gap-7 items-stretch">
                                <!-- Left: Categories Columns -->
                                <div class="col-span-12 md:col-span-8 flex flex-col justify-between gap-4">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Browse by Category</span>
                                        <a href="<?php echo get_url('shop'); ?>" class="text-xs font-semibold text-[#004F42] hover:text-[#24B25D] transition-colors inline-flex items-center gap-1">
                                            <span>All Packs (<?php echo count($all_header_cats); ?>)</span>
                                            <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    </div>

                                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 lg:gap-4">
                                        <?php foreach ($header_cats as $cat): 
                                            $cat_prods = fetch_all("SELECT id, name, slug FROM products WHERE category_id = ? AND is_active = 1 ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, created_at DESC LIMIT 3", [$cat['id']]);
                                        ?>
                                        <div class="rounded-2xl p-3.5 bg-slate-50/75 hover:bg-emerald-50/45 border border-slate-100 hover:border-emerald-200/80 transition-colors flex flex-col justify-between">
                                            <div>
                                                <a href="<?php echo get_url('category/' . $cat['slug']); ?>" class="flex items-center justify-between gap-2 mb-2.5 group/cat">
                                                    <h4 class="text-sm font-heading font-bold text-[#004F42] group-hover/cat:text-[#24B25D] transition-colors truncate"><?php echo htmlspecialchars($cat['name']); ?></h4>
                                                    <?php if (isset($cat['product_count'])): ?>
                                                    <span class="text-[11px] font-semibold text-slate-500 bg-white border border-slate-200/80 px-1.5 py-0.5 rounded-md shrink-0 tabular-nums"><?php echo (int)$cat['product_count']; ?></span>
                                                    <?php endif; ?>
                                                </a>
                                                <ul class="space-y-1.5 font-sans">
                                                    <?php if (empty($cat_prods)): ?>
                                                        <li class="text-xs text-slate-400 italic">Coming soon</li>
                                                    <?php else: ?>
                                                        <?php foreach ($cat_prods as $cp): ?>
                                                        <li>
                                                            <a href="<?php echo get_url('product/' . $cp['slug']); ?>" class="flex items-center gap-1.5 text-[13px] text-slate-600 hover:text-[#004F42] hover:translate-x-0.5 transition-all truncate py-0.5">
                                                                <span class="w-1 h-1 rounded-full bg-emerald-400 shrink-0"></span>
                                                                <span class="truncate"><?php echo htmlspecialchars($cp['name']); ?></span>
                                                            </a>
                                                        </li>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                            <a href="<?php echo get_url('category/' . $cat['slug']); ?>" class="mt-3 pt-2 border-t border-slate-200/60 inline-flex items-center justify-between text-[11px] font-bold text-[#004F42] hover:text-[#24B25D] transition-colors">
                                                <span>Explore collection</span>
                                                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (!empty($extra_cats)): ?>
                                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                                        <span class="text-[11px] font-semibold text-slate-400 mr-1">More:</span>
                                        <?php foreach ($extra_cats as $ec): ?>
                                            <a href="<?php echo get_url('category/' . $ec['slug']); ?>" class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-[#004F42] text-slate-700 hover:text-white border border-slate-200/80 text-xs font-medium transition-colors">
                                                <?php echo htmlspecialchars($ec['name']); ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Right: Featured Product Spotlight -->
                                <?php if ($highlight): ?>
                                <div class="col-span-12 md:col-span-4">
                                    <a href="<?php echo get_url('product/' . $highlight['slug']); ?>" class="h-full rounded-2xl p-4 lg:p-5 bg-[#f4f7f5] hover:bg-emerald-50/70 border border-emerald-900/10 transition-colors flex flex-col justify-between gap-4 group/feat">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="px-2.5 py-1 rounded-full bg-[#004F42] text-white text-[10px] font-bold uppercase tracking-wider">Featured</span>
                                            <?php if (!empty($highlight['price'])): ?>
                                            <span class="text-sm font-bold text-[#004F42] tabular-nums">₹<?php echo number_format((float)$highlight['price'], 0); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center gap-3.5 lg:gap-4">
                                            <div class="w-20 h-20 lg:w-24 lg:h-24 rounded-xl bg-white border border-slate-200/70 p-2 flex items-center justify-center shrink-0 overflow-hidden">
                                                <img src="<?php echo get_url(ltrim($highlight['image'], './')); ?>" alt="<?php echo htmlspecialchars($highlight['name']); ?>" width="88" height="88" class="w-full h-full object-contain group-hover/feat:scale-105 transition-transform duration-300">
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <h3 class="text-sm lg:text-base font-heading font-bold text-slate-900 line-clamp-2 leading-snug mb-1.5 group-hover/feat:text-[#004F42] transition-colors"><?php echo htmlspecialchars($highlight['name']); ?></h3>
                                                <span class="text-xs font-medium text-slate-500">Fresh Kashmir harvest</span>
                                            </div>
                                        </div>
                                        <div class="w-full py-2.5 px-4 rounded-xl bg-white group-hover/feat:bg-[#004F42] text-[#004F42] group-hover/feat:text-white border border-emerald-900/15 text-xs font-bold text-center transition-colors flex items-center justify-center gap-2">
                                            <span>Shop Now</span>
                                            <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                        </div>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php } catch (Throwable $e) { ?>
                                <div class="py-8 text-center text-gray-400 font-bold uppercase tracking-widest text-xs">
                                    <i class="fa-solid fa-cart-shopping mb-3 text-2xl block text-[#19DC7E]/30"></i>
                                    Ready to Browse? <br>
                                    <a href="<?php echo get_url('shop'); ?>" class="text-[#19DC7E] underline hover:text-black">Enter Driyum Shop</a>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <a href="<?php echo get_url('about'); ?>" class="font-heading font-semibold text-black hover:text-[#19DC7E] transition whitespace-nowrap text-sm ">Story</a>
                <a href="<?php echo get_url('track'); ?>" class="font-heading font-semibold text-black hover:text-[#19DC7E] transition whitespace-nowrap text-sm  hidden xl:block">Track Order</a>
                <a href="<?php echo get_url('contact'); ?>" class="font-heading font-semibold text-black hover:text-[#19DC7E] transition whitespace-nowrap text-sm  hidden xl:block">Contact</a>
            </nav>

            <!-- Actions -->
            <div class="flex items-center gap-2 lg:gap-4 shrink-0">
                <button onclick="toggleSearch()" class="w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-white border-2 border-gray-100 flex items-center justify-center text-black hover:border-[#19DC7E] hover:text-[#19DC7E] transition" aria-label="Open search">
                    <i class="fas fa-search text-sm "></i>
                </button>
                <a href="<?php echo get_url('wishlist'); ?>" class="w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-white border-2 border-gray-100 flex items-center justify-center text-black hover:border-[#19DC7E] hover:text-red-500 transition" aria-label="View Favorites">
                    <i class="far fa-heart text-sm "></i>
                </a>

                <!-- Account Dropdown -->
                <div class="relative group">
                    <button class="w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-white border-2 border-gray-100 flex items-center justify-center text-black hover:border-[#19DC7E] hover:text-[#19DC7E] transition" aria-label="Account menu">
                        <i class="fas fa-user text-sm "></i>
                    </button>
                    <div class="absolute right-0 top-full mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-100 p-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all transform z-50">
                        <?php if ($is_logged_in): ?>
                            <div class="px-4 py-2 border-b border-gray-100 mb-2">
                                <div class="text-xs text-gray-400 font-bold uppercase">Hello</div>
                                <div class="font-bold text-gray-900"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div> 
                            </div>
                            <a href="<?php echo get_url('account'); ?>" class="block px-4 py-2 hover:bg-gray-50 rounded-lg text-sm"><i class="fas fa-boxes mr-2" aria-hidden="true"></i>My Account</a>
                            <a href="<?php echo get_url('settings'); ?>" class="block px-4 py-2 hover:bg-gray-50 rounded-lg text-sm"><i class="fas fa-cog mr-2" aria-hidden="true"></i>Settings</a>
                            <?php if($_SESSION['is_admin'] == 1) { ?>
                            <a href="<?php echo get_url('admin/'); ?>" class="block px-4 py-2 hover:bg-gray-50 rounded-lg text-sm"> <i class="fas fa-crown mr-2" aria-hidden="true"></i>Admin Panel</a>
                            <?php } ?>  
                            <a href="<?php echo get_url('logout'); ?>" class="block px-4 py-2 hover:bg-red-50 text-red-500 rounded-lg text-sm"><i class="fas fa-sign-out-alt mr-2" aria-hidden="true"></i>Logout</a>
                        <?php else: ?>
                            <a href="<?php echo get_url('login'); ?>" class="block px-4 py-2 hover:bg-gray-50 rounded-lg text-sm text-gray-700 font-bold">Login</a>
                            <a href="<?php echo get_url('register'); ?>" class="block px-4 py-2 hover:bg-[#19DC7E]/10 rounded-lg text-sm text-[#19DC7E] font-bold">Create Account</a>
                            <div class="border-t border-gray-100 my-2"></div>
                            <a href="<?php echo get_url('track'); ?>" class="block px-4 py-2 hover:bg-gray-50 rounded-lg text-sm text-gray-500">Track Order</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Cart Trigger -->
                <button onclick="openCartSidebar()" class="relative w-9 h-9 lg:w-10 lg:h-10 rounded-full bg-white border-2 border-gray-100 flex items-center justify-center text-black hover:border-[#19DC7E] hover:text-[#19DC7E] transition" aria-label="Open shopping bag">
                    <i class="fa-solid fa-cart-shopping text-sm"></i>
                    <span id="cart-count" class="absolute -top-1 -right-1 bg-[#19DC7E] text-[#002A23] text-[9px] font-black rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center shadow-sm">0</span>
                </button>
            </div>
        </div>
    </header>

    <!-- MOBILE TOP BAR -->
    <header class="md:hidden sticky top-0 z-[100] bg-white/90 backdrop-blur-xl border-b border-slate-200/70 h-16 flex items-center justify-between px-4 shadow-2xs">
        <div class="flex items-center gap-1.5">
            <button id="mobile-top-menu-btn" type="button" onclick="toggleMobileMenuDrawer()" class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-center text-slate-800 hover:bg-slate-100 active:scale-95 transition" aria-label="Open menu" aria-expanded="false">
                <i class="fas fa-bars text-base" aria-hidden="true"></i>
            </button>
            <button id="mobile-search-trigger" type="button" onclick="toggleSearch()" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-700 hover:bg-slate-50 hover:text-black active:scale-95 transition" aria-label="Search">
                <i class="fas fa-search text-sm" aria-hidden="true"></i>
            </button>
        </div>
        <a href="<?php echo get_url(''); ?>" class="flex items-center" aria-label="<?php echo htmlspecialchars($store_name); ?> - Home">
            <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="<?php echo htmlspecialchars($store_name); ?>" class="w-20 sm:w-24">
        </a>
        <div class="flex items-center gap-1.5">
            <a href="<?php echo get_url('wishlist'); ?>" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-700 hover:bg-slate-50 hover:text-rose-500 active:scale-95 transition" aria-label="Wishlist">
                <i class="far fa-heart text-sm" aria-hidden="true"></i>
            </a>
            <button type="button" onclick="openCartSidebar()" class="w-10 h-10 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-center text-slate-800 relative hover:bg-slate-100 active:scale-95 transition" aria-label="Open Shopping Bag">
                <i class="fa-solid fa-cart-shopping text-sm" aria-hidden="true"></i>
                <span id="mobile-cart-count" class="absolute -top-1 -right-1 bg-[#19DC7E] text-[#002A23] text-[9px] font-black rounded-full min-w-[17px] h-[17px] px-1 flex items-center justify-center shadow-sm">0</span>
            </button>
        </div>
    </header>

    <?php
    $curr_pub_page = basename($_SERVER['PHP_SELF']);
    $mob_nav_links = [
        ['href' => get_url(''), 'label' => 'Home', 'icon' => 'fas fa-home', 'active' => in_array($curr_pub_page, ['index.php', ''])],
        ['href' => get_url('shop'), 'label' => 'Shop Packs', 'icon' => 'fa-solid fa-bag-shopping', 'active' => $curr_pub_page === 'shop.php'],
        ['href' => get_url('track'), 'label' => 'Track Order', 'icon' => 'fas fa-truck-fast', 'active' => $curr_pub_page === 'track.php'],
        ['href' => get_url('about'), 'label' => 'Our Story', 'icon' => 'fas fa-leaf', 'active' => $curr_pub_page === 'about.php'],
        ['href' => get_url('wishlist'), 'label' => 'Wishlist', 'icon' => 'fas fa-heart', 'active' => $curr_pub_page === 'wishlist.php'],
        ['href' => get_url('contact'), 'label' => 'Support', 'icon' => 'fas fa-headset', 'active' => $curr_pub_page === 'contact.php'],
    ];
    ?>

    <!-- MOBILE MENU DRAWER -->
    <div id="mobile-menu-overlay" onclick="toggleMobileMenuDrawer()" class="fixed inset-0 bg-slate-900/55 z-[3000] hidden opacity-0 transition-opacity duration-300 backdrop-blur-xs"></div>
    <aside id="mobile-menu-drawer" aria-label="Mobile Navigation" class="fixed top-0 left-0 h-full w-[86vw] max-w-[340px] bg-white z-[3001] transform -translate-x-full transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] flex flex-col shadow-2xl border-r border-slate-100">
        
        <!-- Drawer Header -->
        <div class="px-5 py-4 flex justify-between items-center border-b border-slate-100 shrink-0">
            <a href="<?php echo get_url(''); ?>" class="flex items-center">
                <img src="<?php echo get_url('assets/images/logo.svg'); ?>" alt="<?php echo htmlspecialchars($store_name); ?>" class="w-20">
            </a>
            <button type="button" onclick="toggleMobileMenuDrawer()" class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 text-slate-500 hover:text-slate-900 hover:bg-slate-200 transition active:scale-95" aria-label="Close Mobile Menu">
                <i class="fas fa-times text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <!-- Inline Quick Search Trigger -->
        <div class="px-5 pt-4 pb-2 shrink-0">
            <button type="button" onclick="toggleMobileMenuDrawer(); setTimeout(toggleSearch, 180);" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-left text-slate-400 hover:border-[#004F42]/40 transition">
                <i class="fas fa-search text-xs text-slate-400" aria-hidden="true"></i>
                <span class="text-xs font-medium text-slate-500">Search snacks, walnuts, gift packs...</span>
            </button>
        </div>

        <!-- Drawer Content -->
        <div class="flex-1 overflow-y-auto px-5 py-3 space-y-6 no-scrollbar" style="padding-bottom: calc(24px + env(safe-area-inset-bottom, 0px));">
            
            <!-- Navigation Section -->
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5 block px-1">Explore</span>
                <ul class="space-y-1">
                    <?php foreach ($mob_nav_links as $nav): ?>
                    <li>
                        <a href="<?php echo $nav['href']; ?>" class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl transition-colors <?php echo $nav['active'] ? 'bg-[#f0fdf4] text-[#004F42]' : 'text-slate-700 hover:bg-slate-50'; ?>">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs shrink-0 <?php echo $nav['active'] ? 'bg-[#004F42] text-white' : 'bg-slate-100 text-slate-500'; ?>">
                                    <i class="<?php echo $nav['icon']; ?>" aria-hidden="true"></i>
                                </div>
                                <span class="text-sm font-heading font-semibold truncate"><?php echo $nav['label']; ?></span>
                            </div>
                            <i class="fas fa-chevron-right text-[10px] <?php echo $nav['active'] ? 'text-[#004F42]' : 'text-slate-300'; ?>" aria-hidden="true"></i>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Categories Section -->
            <?php if (!empty($all_header_cats)): ?>
            <div>
                <div class="flex items-center justify-between mb-2.5 px-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Categories</span>
                    <a href="<?php echo get_url('shop'); ?>" class="text-xs font-semibold text-[#004F42] hover:underline">View all</a>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <?php foreach ($all_header_cats as $cat): ?>
                        <a href="<?php echo get_url('category/' . $cat['slug']); ?>" class="px-3 py-2.5 bg-slate-50 hover:bg-emerald-50/70 border border-slate-200/70 hover:border-emerald-300 rounded-xl flex items-center justify-between gap-1.5 transition-colors">
                            <span class="text-xs font-semibold text-slate-800 truncate"><?php echo htmlspecialchars($cat['name']); ?></span>
                            <?php if (isset($cat['product_count'])): ?>
                                <span class="text-[10px] font-semibold text-slate-400 tabular-nums shrink-0"><?php echo (int)$cat['product_count']; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Account Card -->
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5 block px-1">Account</span>
                <div class="bg-[#004F42] rounded-2xl p-4 text-white border border-emerald-900/20">
                    <?php if ($is_logged_in): ?>
                        <div class="flex items-center gap-3 mb-3.5 pb-3 border-b border-white/15">
                            <div class="w-9 h-9 rounded-full bg-[#19DC7E] flex items-center justify-center text-[#002A23] font-bold uppercase text-sm shrink-0">
                                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] text-emerald-200/80">Signed in as</div>
                                <div class="text-sm font-heading font-bold leading-tight truncate"><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <a href="<?php echo get_url('account'); ?>" class="flex items-center justify-center gap-2 px-3 py-2 bg-white/10 hover:bg-white/20 rounded-xl text-xs font-semibold transition-colors">
                                <i class="fas fa-user-circle text-emerald-300" aria-hidden="true"></i>
                                <span>Account</span>
                            </a>
                            <a href="<?php echo get_url('settings'); ?>" class="flex items-center justify-center gap-2 px-3 py-2 bg-white/10 hover:bg-white/20 rounded-xl text-xs font-semibold transition-colors">
                                <i class="fas fa-cog text-emerald-300" aria-hidden="true"></i>
                                <span>Settings</span>
                            </a>
                            <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                                <a href="<?php echo get_url('admin/'); ?>" class="col-span-2 flex items-center justify-center gap-2 px-3 py-2 bg-[#19DC7E] text-[#002A23] rounded-xl text-xs font-bold transition-colors">
                                    <i class="fas fa-crown" aria-hidden="true"></i>
                                    <span>Admin Panel</span>
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo get_url('logout'); ?>" class="col-span-2 flex items-center justify-center gap-2 px-3 py-2 bg-rose-500/20 hover:bg-rose-500/30 text-rose-100 rounded-xl text-xs font-semibold transition-colors">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    <?php else: ?>
                        <div>
                            <div class="text-sm font-heading font-bold mb-1">Welcome to Driyum</div>
                            <p class="text-xs text-emerald-100/80 mb-3.5">Sign in to track orders, save favorites, and earn rewards.</p>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="<?php echo get_url('login'); ?>" class="bg-white text-[#004F42] text-center py-2.5 rounded-xl font-bold text-xs hover:bg-emerald-50 transition-colors">Login</a>
                                <a href="<?php echo get_url('register'); ?>" class="bg-[#19DC7E] text-[#002A23] text-center py-2.5 rounded-xl font-bold text-xs hover:brightness-105 transition">Create Account</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Support Info & Socials -->
            <div class="pt-2 border-t border-slate-100 space-y-3">
                <div class="flex flex-col gap-2">
                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $support_phone)); ?>" class="flex items-center gap-2.5 text-slate-600 hover:text-[#004F42] text-xs font-medium py-1">
                        <i class="fas fa-phone-alt text-slate-400 w-4 text-center" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($support_phone); ?></span>
                    </a>
                    <a href="mailto:<?php echo htmlspecialchars($support_email); ?>" class="flex items-center gap-2.5 text-slate-600 hover:text-[#004F42] text-xs font-medium py-1">
                        <i class="fas fa-envelope text-slate-400 w-4 text-center" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($support_email); ?></span>
                    </a>
                </div>

                <div class="flex gap-2.5">
                    <?php if($url = get_setting('instagram_url')): ?>
                    <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-[#E1306C] hover:text-white transition-colors" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if($url = get_setting('facebook_url')): ?>
                    <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-[#1877F2] hover:text-white transition-colors" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if($url = get_setting('twitter_url')): ?>
                    <a href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-[#1DA1F2] hover:text-white transition-colors" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </aside>

<?php
$search_popular = [];
try {
    $search_popular = fetch_all(
        "SELECT p.id, p.name, p.slug, p.price, p.original_price, p.stock, p.discount_percentage, p.image, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE p.is_active = 1 AND p.stock > 0
         ORDER BY p.is_featured DESC, p.created_at DESC
         LIMIT 4"
    );
} catch (Throwable $e) {
    $search_popular = [];
}
$trending_queries = [
    ['label' => 'Apple Chips', 'query' => 'apple'],
    ['label' => 'Walnuts', 'query' => 'walnut'],
    ['label' => 'Apricots', 'query' => 'apricot'],
    ['label' => 'Combos', 'query' => 'combo'],
    ['label' => 'Gift Packs', 'query' => 'gift'],
];
?>
<!-- SEARCH MODAL -->
<div id="search-modal-overlay"
     onclick="toggleSearch()"
     class="fixed inset-0 bg-slate-900/55 z-[2000] hidden opacity-0 transition-opacity duration-200 flex items-start justify-center p-3 pt-4 sm:p-6 sm:pt-14 md:pt-20 backdrop-blur-sm">
    <div id="search-modal"
         role="dialog"
         aria-modal="true"
         aria-label="Search store"
         onclick="event.stopPropagation()"
         style="transform: translateY(-12px) scale(0.98);"
         class="w-full max-w-3xl bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 shadow-2xl flex flex-col max-h-[88vh] sm:max-h-[82vh] overflow-hidden">

        <!-- Modal Header -->
        <div class="bg-[#004F42] px-4 py-3 sm:px-6 sm:py-3.5 text-white flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-white/10 border border-white/15 text-[#19DC7E] flex items-center justify-center shrink-0">
                    <i class="fas fa-magnifying-glass text-xs" aria-hidden="true"></i>
                </span>
                <span class="font-heading font-bold text-sm sm:text-base">Search Driyum</span>
            </div>
            <div class="flex items-center gap-2">
                <kbd class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md bg-white/10 border border-white/15 text-[10px] font-mono text-emerald-100">ESC</kbd>
                <button type="button"
                        onclick="toggleSearch()"
                        aria-label="Close Search"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer">
                    <i class="fas fa-times text-xs" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Search Input Form -->
        <div class="p-3.5 sm:p-5 bg-white border-b border-slate-100 shrink-0">
            <form action="<?php echo get_url('shop'); ?>" method="GET" class="flex items-center gap-2.5">
                <div class="relative flex-1 min-w-0">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <i id="search-icon-idle" class="fas fa-search text-sm" aria-hidden="true"></i>
                        <i id="search-loading-spinner" class="fas fa-spinner fa-spin text-sm text-[#004F42] hidden" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           name="q"
                           id="header-search-input"
                           autocomplete="off"
                           placeholder="Search apples, walnuts, hokh suin, combos..."
                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl pl-10 pr-10 py-3 text-sm sm:text-base font-semibold text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                    <button type="button"
                            id="search-clear-btn"
                            onclick="clearModalSearch()"
                            aria-label="Clear search query"
                            class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 items-center justify-center transition-colors cursor-pointer">
                        <i class="fas fa-times text-xs" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="submit"
                        aria-label="Submit search"
                        class="inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer shrink-0">
                    <span class="hidden sm:inline">Search</span>
                    <i class="fas fa-arrow-right text-xs text-[#19DC7E]" aria-hidden="true"></i>
                </button>
            </form>
        </div>

        <!-- Scrollable Body: Initial Discovery & Live Results -->
        <div class="flex-1 overflow-y-auto bg-[#f6f7f5] p-4 sm:p-6 space-y-6">

            <!-- Default Discovery State (visible when query < 2 chars) -->
            <div id="search-initial-state" class="space-y-6">
                <!-- Popular Searches -->
                <div>
                    <div class="text-xs font-semibold text-slate-500 mb-2.5">Popular searches</div>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($trending_queries as $tq): ?>
                            <button type="button"
                                    onclick="quickSearch('<?php echo htmlspecialchars($tq['query'], ENT_QUOTES, 'UTF-8'); ?>')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-[#004F42] text-slate-700 hover:text-white border border-slate-200/80 hover:border-[#004F42] text-xs font-semibold transition-colors cursor-pointer">
                                <i class="fas fa-magnifying-glass text-[10px] opacity-60" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($tq['label']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Browse Categories -->
                <?php if (!empty($all_header_cats)): ?>
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-xs font-semibold text-slate-500">Browse categories</span>
                            <a href="<?php echo get_url('shop'); ?>" class="text-xs font-semibold text-[#004F42] hover:underline">
                                View full store
                            </a>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <?php foreach ($all_header_cats as $cat): ?>
                                <a href="<?php echo get_url('category/' . $cat['slug']); ?>"
                                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/80 hover:border-[#004F42] hover:bg-emerald-50/40 transition-colors">
                                    <span class="text-xs sm:text-sm font-semibold text-slate-800 truncate">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </span>
                                    <?php if (isset($cat['product_count'])): ?>
                                        <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md tabular-nums shrink-0">
                                            <?php echo (int)$cat['product_count']; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Featured In-Stock Picks -->
                <?php if (!empty($search_popular)): ?>
                    <div>
                        <div class="text-xs font-semibold text-slate-500 mb-2.5">Featured picks</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <?php foreach ($search_popular as $sp):
                                $sp_img = ltrim((string)$sp['image'], './');
                                if (strpos($sp_img, 'assets/') !== 0) {
                                    $sp_img = 'assets/images/products/' . $sp_img;
                                }
                                $sp_price = (float)$sp['price'];
                                $sp_orig = (float)($sp['original_price'] ?? 0);
                            ?>
                                <a href="<?php echo htmlspecialchars(get_url('product/' . $sp['slug'])); ?>"
                                   class="flex items-center gap-3.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-[#004F42] transition-colors group">
                                    <div class="w-14 h-14 rounded-xl bg-slate-50 border border-slate-200/70 p-1 shrink-0 overflow-hidden">
                                        <img src="<?php echo htmlspecialchars(get_url($sp_img)); ?>"
                                             alt="<?php echo htmlspecialchars($sp['name']); ?>"
                                             loading="lazy"
                                             class="w-full h-full object-contain">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <?php if (!empty($sp['category_name'])): ?>
                                            <div class="text-[11px] font-medium text-slate-400 truncate">
                                                <?php echo htmlspecialchars($sp['category_name']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="font-heading font-bold text-sm text-slate-900 group-hover:text-[#004F42] transition-colors truncate">
                                            <?php echo htmlspecialchars($sp['name']); ?>
                                        </div>
                                        <div class="flex items-baseline gap-2 mt-0.5 tabular-nums">
                                            <span class="text-sm font-bold text-[#004F42]">₹<?php echo number_format($sp_price); ?></span>
                                            <?php if ($sp_orig > $sp_price): ?>
                                                <span class="text-xs text-slate-400 line-through">₹<?php echo number_format($sp_orig); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-[10px] text-slate-300 group-hover:text-[#004F42] shrink-0" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Live Search Results Container -->
            <div id="search-results" class="hidden space-y-3">
                <!-- Populated dynamically by chunky.js -->
            </div>
        </div>

        <!-- Subtle Keyboard Footer -->
        <div class="hidden sm:flex items-center justify-between px-6 py-2.5 bg-white border-t border-slate-100 text-[11px] text-slate-400 shrink-0">
            <span>Press <kbd class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]">Enter</kbd> to see all results in shop</span>
            <span><kbd class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]">/</kbd> to focus &bull; <kbd class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]">Esc</kbd> to close</span>
        </div>
    </div>
</div>

<!-- SIDEBAR CART -->
<div id="cart-sidebar-overlay" onclick="closeCartSidebar()" class="fixed inset-0 bg-black/60 z-[2000] hidden opacity-0 transition-opacity duration-300 backdrop-blur-sm"></div>
<div id="cart-sidebar" class="cart-drawer-enhanced fixed top-0 right-0 h-full w-[92%] sm:w-[440px] md:w-[460px] max-w-[460px] bg-[#f8fafc] z-[2001] transform translate-x-full transition-transform duration-300 flex flex-col shadow-2xl">
    <!-- Header -->
    <div class="px-5 sm:px-6 py-4 sm:py-5 flex justify-between items-center bg-white border-b border-gray-100 shrink-0">
        <div>
            <span class="text-[10px] font-black uppercase tracking-[0.25em] text-[#00875A] block leading-tight">Your Stash</span>
            <h2 class="text-xl sm:text-2xl font-black text-gray-900 flex items-center gap-2 mt-0.5 font-heading">
                <span>Shopping Bag</span>
                <span id="cart-drawer-count" class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 text-[11px] font-black bg-emerald-50 text-[#00875A] rounded-full border border-emerald-100/80">0</span>
            </h2>
        </div>
        <button onclick="closeCartSidebar()" class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-400 hover:text-gray-900 transition-colors" aria-label="Close Shopping Bag">
            <i class="fas fa-times text-sm"></i>
        </button>
    </div>
    
    <!-- Free Shipping Progress Bar -->
    <div id="free-shipping-progress-container" class="px-5 sm:px-6 py-3 bg-gradient-to-r from-emerald-50/80 via-teal-50/40 to-emerald-50/80 border-b border-emerald-100/60 hidden shrink-0 transition-all">
        <div class="flex justify-between items-center mb-1.5 text-xs font-semibold text-gray-700">
            <span id="free-shipping-msg" class="flex items-center gap-1.5 leading-tight"></span>
            <span id="free-shipping-icon" class="text-base select-none shrink-0 ml-2"><i class="fa-regular fa-truck text-[#00875A]"></i></span>
        </div>
        <div class="h-2 w-full bg-emerald-100/80 rounded-full overflow-hidden p-[1px]">
            <div id="free-shipping-bar" class="h-full bg-gradient-to-r from-emerald-500 to-[#19DC7E] rounded-full w-0 transition-all duration-700 shadow-xs"></div>
        </div>
    </div>
    
    <!-- Items Container -->
    <div id="cart-items-container" class="flex-1 overflow-y-auto px-4 sm:px-5 py-4 space-y-3 cart-items-scroll">
        <!-- populated by chunky.js -->
    </div>
    
    <!-- Footer -->
    <div class="px-5 sm:px-6 py-4 sm:py-5 bg-white border-t border-gray-100 shadow-[0_-8px_30px_rgba(0,0,0,0.04)] relative z-20 shrink-0">
        <div class="space-y-1 mb-4">
            <div class="flex justify-between items-baseline">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Subtotal</span>
                <span id="cart-total" class="text-2xl sm:text-3xl font-black text-gray-900 font-heading tracking-tight">₹0</span>
            </div>
            <p class="text-[11px] text-gray-400 font-medium">Taxes included • Shipping calculated at checkout</p>
        </div>
        
        <a href="<?php echo get_url('checkout'); ?>" class="w-full flex items-center justify-between bg-gray-900 hover:bg-[#00875A] text-white px-5 sm:px-6 py-3.5 sm:py-4 rounded-xl sm:rounded-2xl transition-all duration-200 group shadow-lg shadow-gray-900/10 hover:shadow-emerald-500/20 active:scale-[0.99]">
            <span class="text-base font-black tracking-wide">Proceed to Checkout</span>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-gray-300 group-hover:text-white transition-colors">Fast Pay</span>
                <div class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center group-hover:bg-white group-hover:text-[#00875A] transition-all">
                    <i class="fas fa-arrow-right text-xs transition-transform group-hover:translate-x-0.5"></i>
                </div>
            </div>
        </a>
        
        <div class="mt-3 flex items-center justify-center gap-4 text-[11px] text-gray-400 font-medium select-none">
            <span class="flex items-center gap-1.5"><i class="fas fa-shield-alt text-[#00875A]"></i> 256-bit Secure</span>
            <span>•</span>
            <span class="flex items-center gap-1.5"><i class="fas fa-bolt text-amber-500"></i> Fast Dispatch</span>
        </div>
    </div>
</div>

<script>
    // CRITICAL UI FUNCTIONS - INLINED FOR RELIABILITY
    // These run immediately, ensuring buttons work even if chunky.js is slow/blocked

    // 1. Search Toggle
    if (!window.toggleSearch) {
        window.toggleSearch = function() {
            const overlay = document.getElementById('search-modal-overlay');
            const modal = document.getElementById('search-modal');
            const input = document.getElementById('header-search-input');

            if (!overlay || !modal) return;

            const isHidden = overlay.classList.contains('hidden');
            if (isHidden) {
                overlay.classList.remove('hidden');
                void overlay.offsetWidth;
                overlay.style.opacity = '1';
                modal.style.transform = 'translateY(0) scale(1)';
                document.body.style.overflow = 'hidden';
                if (input) setTimeout(() => { input.focus(); input.select(); }, 90);
            } else {
                overlay.style.opacity = '0';
                modal.style.transform = 'translateY(-12px) scale(0.98)';
                setTimeout(() => overlay.classList.add('hidden'), 220);
                document.body.style.overflow = '';
            }
        };
    }



    // 3. Cart Sidebar Toggle
    if (!window.openCartSidebar) {
        window.openCartSidebar = function() {
            const overlay = document.getElementById('cart-sidebar-overlay');
            const sidebar = document.getElementById('cart-sidebar');
            if (!overlay || !sidebar) return;

            overlay.classList.remove('hidden');
            void overlay.offsetWidth;
            overlay.style.opacity = '1';
            sidebar.style.transform = 'translateX(0)';
            document.body.style.overflow = 'hidden';
            
            // Try to load items if function exists, or dispatch event
            if (typeof loadCartItems === 'function') {
                loadCartItems();
            } else {
                // Dispatch event for chunky.js to catch later
                document.dispatchEvent(new CustomEvent('cart:open'));
            }
        };
    }

    if (!window.closeCartSidebar) {
        window.closeCartSidebar = function() {
            const overlay = document.getElementById('cart-sidebar-overlay');
            const sidebar = document.getElementById('cart-sidebar');
            if (!overlay || !sidebar) return;

            overlay.style.opacity = '0';
            sidebar.style.transform = 'translateX(100%)';
            setTimeout(() => overlay.classList.add('hidden'), 300);
            document.body.style.overflow = '';
        };
    }

    // BIND EVENTS MANUALLY JUST IN CASE
    document.addEventListener('DOMContentLoaded', function() {
        const searchBtn = document.getElementById('mobile-search-trigger');
        if(searchBtn) searchBtn.onclick = function(e) { e.preventDefault(); window.toggleSearch(); };
    });

    <?php 
    $flash = get_flash_message();
    if ($flash): ?>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof showToast === 'function') {
                showToast("<?php echo addslashes($flash['message']); ?>", "<?php echo $flash['type']; ?>");
            }
        });
    <?php endif; ?>
</script>
