<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/home_sections.php';
$featured = get_featured_products();

// Fetch Wishlist IDs for active states
$wishlist_ids = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_res = fetch_all("SELECT product_id FROM wishlist WHERE user_id = ?", [$_SESSION['user_id']]);
    $wishlist_ids = array_column($wishlist_res, 'product_id');
}

// Fetch Partners for "Available At" section
$partners = fetch_all("SELECT * FROM partners WHERE is_active = 1 ORDER BY sort_order ASC", []);

// Initialize Hero Variants early for global head access
$slides_data = get_hero_slides();
if(!empty($slides_data)) {
    $hero_variants = [];
    foreach($slides_data as $s) {
        $pid = $s['product_id'] ?? 0;
        $pslug = $s['product_slug'] ?? '';

        $hero_variants[] = [
            'id' => $s['id'],
            'product_id' => $pid,
            'slug' => $pslug,
            'name' => $s['title'] ?? '',
            'price' => isset($s['price']) && $s['price'] > 0 ? $s['price'] : '249',
            'image' => $s['image'] ?? '',
            'image_tablet' => $s['image_tablet'] ?? null,
            'image_mobile' => $s['image_mobile'] ?? null,
            'bg' => $s['accent_color'] ?? '#24B25D',
            'v1' => $s['v_text_1'] ?? 'SNACKING',
            'v2' => $s['v_text_2'] ?? 'REIMAGINED',
            'tagline' => $s['badge_text'] ?? 'Your New Healthy Habit',
            'cta_link' => $s['cta_link'] ?? '',
            'cta_text' => $s['cta_text'] ?? 'ORDER NOW',
            'alt_text' => $s['alt_text'] ?? '',
            'show_title' => isset($s['show_title']) ? (int)$s['show_title'] : 1,
            'show_subtitle' => isset($s['show_subtitle']) ? (int)$s['show_subtitle'] : 1,
            'show_cta' => isset($s['show_cta']) ? (int)$s['show_cta'] : 1
        ];
    }
} else {
    // Fallback to featured products
    $hero_variants = [];
    $featured_subset = array_slice($featured, 0, 4);
    foreach($featured_subset as $f) {
        $hero_variants[] = [
            'id' => $f['id'],
            'product_id' => $f['id'],
            'slug' => $f['slug'],
            'name' => $f['name'],
            'price' => $f['price'],
            'image' => $f['image'],
            'image_tablet' => null,
            'image_mobile' => null,
            'bg' => '#24B25D',
            'v1' => 'ORGANIC',
            'v2' => 'HARVEST',
            'tagline' => 'Your New Healthy Habit',
            'cta_link' => 'product/' . $f['slug'],
            'cta_text' => 'ORDER NOW',
            'alt_text' => $f['name'],
            'show_title' => 1,
            'show_subtitle' => 1,
            'show_cta' => 1
        ];
    }
}

// Global High-End Fallback if still empty
if(empty($hero_variants)) {
    $hero_variants = [
        ['id'=>1, 'product_id'=>1, 'slug'=>'signature-almonds', 'name'=>'Signature Almonds', 'price'=>249, 'image'=>'assets/images/nuts/almonds.png', 'image_tablet'=>null, 'image_mobile'=>null, 'bg'=>'#24B25D', 'v1'=>'PURE', 'v2'=>'ENERGY', 'tagline'=>'Your New Healthy Habit', 'cta_link'=>'shop', 'cta_text'=>'ORDER NOW', 'alt_text'=>'Signature Almonds', 'show_title'=>1, 'show_subtitle'=>1, 'show_cta'=>1],
        ['id'=>2, 'product_id'=>2, 'slug'=>'crispy-apple-chips', 'name'=>'Crispy Apple Chips', 'price'=>199, 'image'=>'assets/images/chips/apple.png', 'image_tablet'=>null, 'image_mobile'=>null, 'bg'=>'#24B25D', 'v1'=>'NATURE\'S', 'v2'=>'SWEET', 'tagline'=>'Your New Healthy Habit', 'cta_link'=>'shop', 'cta_text'=>'ORDER NOW', 'alt_text'=>'Crispy Apple Chips', 'show_title'=>1, 'show_subtitle'=>1, 'show_cta'=>1],
        ['id'=>3, 'product_id'=>3, 'slug'=>'spiced-walnuts', 'name'=>'Spiced Walnuts', 'price'=>299, 'image'=>'assets/images/nuts/walnut.png', 'image_tablet'=>null, 'image_mobile'=>null, 'bg'=>'#24B25D', 'v1'=>'BOLD', 'v2'=>'CRUNCH', 'tagline'=>'Your New Healthy Habit', 'cta_link'=>'shop', 'cta_text'=>'ORDER NOW', 'alt_text'=>'Spiced Walnuts', 'show_title'=>1, 'show_subtitle'=>1, 'show_cta'=>1],
        ['id'=>4, 'product_id'=>4, 'slug'=>'sweet-berries', 'name'=>'Sweet Berries', 'price'=>349, 'image'=>'assets/images/berries.png', 'image_tablet'=>null, 'image_mobile'=>null, 'bg'=>'#24B25D', 'v1'=>'WILD', 'v2'=>'PICKED', 'tagline'=>'Your New Healthy Habit', 'cta_link'=>'shop', 'cta_text'=>'ORDER NOW', 'alt_text'=>'Sweet Berries', 'show_title'=>1, 'show_subtitle'=>1, 'show_cta'=>1]
    ];
}

$wishlist_json = json_encode($wishlist_ids);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
    $page_title = 'Your New Healthy Habit';
    $page_description = "Experience 100% natural, premium healthy snacks from the heart of Kashmir. No added sugar, no guilt—just pure indulgence delivered to your door.";
    include 'includes/head.php'; 
    ?>
    <!-- Custom Scroll Styles -->       
    <style>
        html { overflow-x: clip; }
        body { position: relative; overflow-x: clip; min-height: 100vh; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .snap-x-mandatory { scroll-snap-type: x mandatory; }
        .snap-center { scroll-snap-align: center; }

        /* Industry-Level Partners Infinite Marquee */
        .partners-marquee-wrapper {
            position: relative;
            width: 100%;
            overflow: hidden;
            mask-image: linear-gradient(to right, transparent 0%, black 48px, black calc(100% - 48px), transparent 100%);
            -webkit-mask-image: linear-gradient(to right, transparent 0%, black 48px, black calc(100% - 48px), transparent 100%);
            user-select: none;
            cursor: default;
        }

        @media (max-width: 640px) {
            .partners-marquee-wrapper {
                mask-image: linear-gradient(to right, transparent 0%, black 20px, black calc(100% - 20px), transparent 100%);
                -webkit-mask-image: linear-gradient(to right, transparent 0%, black 20px, black calc(100% - 20px), transparent 100%);
            }
        }

        .partners-marquee-track {
            display: flex;
            align-items: center;
            width: max-content;
            will-change: transform;
            animation: partners-scroll 28s linear infinite;
        }

        .partners-marquee-wrapper:hover .partners-marquee-track,
        .partners-marquee-wrapper:focus-within .partners-marquee-track {
            animation-play-state: paused;
        }

        @keyframes partners-scroll {
            0% {
                transform: translate3d(0, 0, 0);
            }
            100% {
                transform: translate3d(-50%, 0, 0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .partners-marquee-track {
                animation: none;
                overflow-x: auto;
            }
        }

     
    </style>
</head>
<body class="bg-[#FFFEDC]">

    <?php include 'includes/header.php'; ?>

    <?php
    // Fetch stats for the hero overlay
    $show_stats = get_setting('show_hero_stats', 'on');
    $total_reviews = fetch_one("SELECT COUNT(*) as c FROM reviews")['c'] ?? 5231;
    $active_sale = fetch_one("SELECT * FROM sale_countdowns WHERE is_active = 1 AND end_date > NOW() LIMIT 1");
    
    // Fetch trust badges for the marquee
    $trust_badges = fetch_all("SELECT * FROM trust_badges WHERE is_active = 1 ORDER BY sort_order ASC");
    ?>

    <?php if($active_sale): ?>
    <!-- PREMIUM FLASH SALE TICKER -->
    <div class="bg-[#19DC7E] py-2 lg:py-3 relative z-[50] overflow-hidden">
        <!-- Animated Background Pulse -->
        <div class="absolute inset-0 bg-white/10 animate-pulse"></div>
        
        <div class="container mx-auto px-4 sm:px-6 relative z-10 flex flex-col md:flex-row items-center justify-between gap-3 md:gap-4">
            <div class="flex items-center gap-3 md:gap-4">
                <div class="hidden lg:flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#002A23] animate-ping"></span>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-[#002A23]/60 italic">Live Sale</span>
                </div>
                <h3 class="text-xs md:text-sm lg:text-base font-black text-[#002A23] uppercase tracking-tighter text-center md:text-left font-heading">
                    <?php echo htmlspecialchars($active_sale['title']); ?>
                </h3>
            </div>

            <!-- THE COUNTDOWN -->
            <div class="hero-sale-timer-row flex items-center gap-2.5 sm:gap-4 lg:gap-4 bg-[#002A23] px-4 sm:px-5 py-1 sm:py-1.5 rounded-full shadow-lg" data-end="<?php echo $active_sale['end_date']; ?>">
                <div class="flex items-center gap-2 sm:gap-3">
                    <div class="flex flex-col items-center">
                        <span class="hero-days text-xs sm:text-sm lg:text-base font-black text-[#19DC7E] leading-none">00</span>
                        <span class="text-[6px] sm:text-[7px] font-bold text-white/40 uppercase">Days</span>
                    </div>
                    <span class="text-[#19DC7E]/30 font-black text-[10px] sm:text-xs">:</span>
                    <div class="flex flex-col items-center">
                        <span class="hero-hours text-xs sm:text-sm lg:text-base font-black text-[#19DC7E] leading-none">00</span>
                        <span class="text-[6px] sm:text-[7px] font-bold text-white/40 uppercase">Hrs</span>
                    </div>
                    <span class="text-[#19DC7E]/30 font-black text-[10px] sm:text-xs">:</span>
                    <div class="flex flex-col items-center">
                        <span class="hero-mins text-xs sm:text-sm lg:text-base font-black text-[#19DC7E] leading-none">00</span>
                        <span class="text-[6px] sm:text-[7px] font-bold text-white/40 uppercase">Min</span>
                    </div>
                    <span class="text-[#19DC7E]/30 font-black text-[10px] sm:text-xs">:</span>
                    <div class="flex flex-col items-center">
                        <span class="hero-secs text-xs sm:text-sm lg:text-base font-black text-[#19DC7E] leading-none">00</span>
                        <span class="text-[6px] sm:text-[7px] font-bold text-white/40 uppercase">Sec</span>
                    </div>
                </div>
                <!-- Action Link (Optional) -->
                <a href="shop" class="hidden md:flex items-center gap-2 group">
                    <span class="text-[9px] font-black text-white uppercase tracking-widest group-hover:text-[#19DC7E] transition-colors">Shop Now</span>
                    <i class="fas fa-arrow-right text-[8px] text-[#19DC7E] group-hover:translate-x-1 transition-transform"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>    <!-- MODERN BRANDED HERO SLIDER -->
    <style>
        .hero-banner-container {
            width: 100%;
            aspect-ratio: 1350 / 620;
            max-height: 80vh;
        }
        @media (max-width: 991px) {
            .hero-banner-container {
                aspect-ratio: 1024 / 640;
                max-height: 75vh;
            }
        }
        @media (max-width: 576px) {
            .hero-banner-container {
                aspect-ratio: 1 / 1;
                max-height: 85vh;
            }
        }
        .banner-slide {
            transition: opacity 0.8s cubic-bezier(0.4, 0, 0.2, 1), transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: opacity, transform;
        }
        .banner-slide.active {
            opacity: 1 !important;
            z-index: 10;
            transform: scale(1) translateZ(0) !important;
            pointer-events: auto;
        }
        .banner-slide.inactive {
            opacity: 0 !important;
            z-index: 0;
            transform: scale(1.02) translateZ(0) !important;
            pointer-events: none;
            position: absolute !important;
            top: 0; left: 0; width: 100%; height: 100%;
        }
        .slider-dot {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>

    <section id="hero-slider-section" class="relative hero-banner-container mx-auto overflow-hidden bg-[#0A1A17] select-none group">
        <div class="relative w-full h-full">
            <?php foreach($hero_variants as $index => $slide): 
                $slide_target = trim($slide['cta_link'] ?? '');
                if(empty($slide_target) && !empty($slide['slug'])) {
                    $slide_target = 'product/' . $slide['slug'];
                }
                if(!empty($slide_target)) {
                    if(strpos($slide_target, 'http://') === 0 || strpos($slide_target, 'https://') === 0) {
                        $slide_href = $slide_target;
                    } else {
                        $slide_href = get_url(ltrim($slide_target, '/'));
                    }
                } else {
                    $slide_href = '';
                }
                
                $desktop_img = $slide['image'] ?? '';
                $tablet_img = $slide['image_tablet'] ?? '';
                $mobile_img = $slide['image_mobile'] ?? '';
                $fallback_img = $desktop_img ?: ($tablet_img ?: $mobile_img);
                $alt_text = htmlspecialchars($slide['alt_text'] ?: ($slide['name'] ?: 'Driyum Special Offer Banner'));

                // Reliable fallback if upload was wiped or file missing
                $safe_default_banner = 'assets/images/uploads/slide_desk_6ac7359093fdc.png';
                if (!file_exists($safe_default_banner) && !file_exists(__DIR__ . '/' . $safe_default_banner)) {
                    $safe_default_banner = 'assets/images/hero.jpg';
                }
                if (!empty($fallback_img) && !file_exists($fallback_img) && !file_exists(__DIR__ . '/' . ltrim($fallback_img, '/'))) {
                    $fallback_img = $safe_default_banner;
                }
                if (!empty($mobile_img) && !file_exists($mobile_img) && !file_exists(__DIR__ . '/' . ltrim($mobile_img, '/'))) {
                    $safe_mob = 'assets/images/uploads/slide_mob_6ac7359094441.png';
                    $mobile_img = (file_exists($safe_mob) || file_exists(__DIR__ . '/' . $safe_mob)) ? $safe_mob : $fallback_img;
                }
                if (!empty($tablet_img) && !file_exists($tablet_img) && !file_exists(__DIR__ . '/' . ltrim($tablet_img, '/'))) {
                    $safe_tab = 'assets/images/uploads/slide_tab_6ac73590941c2.png';
                    $tablet_img = (file_exists($safe_tab) || file_exists(__DIR__ . '/' . $safe_tab)) ? $safe_tab : $fallback_img;
                }
            ?>
            <div class="banner-slide <?php echo $index === 0 ? 'active' : 'inactive'; ?> absolute inset-0 w-full h-full" data-index="<?php echo $index; ?>">
                <?php if(!empty($slide_href)): ?>
                <!-- Whole Banner Click Target -->
                <a href="<?php echo htmlspecialchars($slide_href); ?>" class="absolute inset-0 z-10 w-full h-full" aria-label="<?php echo $alt_text; ?>"></a>
                <?php endif; ?>

                <!-- Clean Responsive Picture Banner (No Text Overlay) -->
                <div class="absolute inset-0 w-full h-full overflow-hidden select-none">
                    <picture>
                        <?php if(!empty($mobile_img)): ?>
                            <source media="(max-width: 576px)" srcset="<?php echo get_url($mobile_img); ?>">
                        <?php endif; ?>
                        <?php if(!empty($tablet_img)): ?>
                            <source media="(max-width: 991px)" srcset="<?php echo get_url($tablet_img); ?>">
                        <?php endif; ?>
                        <img src="<?php echo get_url($fallback_img); ?>" 
                             onerror="this.src='<?php echo get_url($safe_default_banner); ?>';"
                             class="w-full h-full object-cover object-center" 
                             alt="<?php echo $alt_text; ?>"
                             loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>"
                             <?php if($index === 0): ?>fetchpriority="high"<?php endif; ?>>
                    </picture>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if(count($hero_variants) > 1): ?>
            <!-- Side Arrows (Visible on Hover / Desktop) -->
            <div class="absolute inset-y-0 left-3 md:left-6 z-30 flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                <button type="button" onclick="event.stopPropagation(); prevSlide();" aria-label="Previous Slide" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 bg-black/40 backdrop-blur-md text-white hover:bg-[#24B25D] hover:border-[#24B25D] transition-all flex items-center justify-center shadow-lg cursor-pointer">
                    <i class="fas fa-chevron-left text-xs md:text-sm"></i>
                </button>
            </div>
            <div class="absolute inset-y-0 right-3 md:right-6 z-30 flex items-center opacity-0 group-hover:opacity-100 transition-opacity">
                <button type="button" onclick="event.stopPropagation(); nextSlide();" aria-label="Next Slide" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-white/20 bg-black/40 backdrop-blur-md text-white hover:bg-[#24B25D] hover:border-[#24B25D] transition-all flex items-center justify-center shadow-lg cursor-pointer">
                    <i class="fas fa-chevron-right text-xs md:text-sm"></i>
                </button>
            </div>

            <!-- Centered Bottom Dots -->
            <div class="absolute bottom-3 md:bottom-5 left-1/2 -translate-x-1/2 flex items-center gap-2 z-[30]" style="z-index: 30;">
                <?php foreach($hero_variants as $i => $v): ?>
                    <button type="button" onclick="event.stopPropagation(); goToSlide(<?php echo $i; ?>);" aria-label="Slide <?php echo $i + 1; ?>" class="h-1.5 rounded-full transition-all slider-dot cursor-pointer <?php echo $i === 0 ? 'bg-[#24B25D] w-8 md:w-12' : 'bg-white/40 hover:bg-white/70 w-3 md:w-4'; ?>"></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php 
            $hero_wave = get_hero_wave_data(); 
            ?>
            <!-- Organic Wavy Divider with Creamy Accent Border (Dynamic Admin Manageable) -->
            <div class="absolute bottom-0 left-0 w-full pointer-events-none select-none leading-none z-[25] translate-y-[14px]" style="z-index: 25;">
                <svg class="w-full h-[38px] sm:h-[56px] md:h-[76px] lg:h-[94px] block" viewBox="0 0 1440 320" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <!-- Depth Drop Shadow -->
                        <filter id="heroWaveShadow" x="-5%" y="-35%" width="110%" height="170%" filterUnits="userSpaceOnUse">
                            <feDropShadow dx="0" dy="-4" stdDeviation="5" flood-color="#000000" flood-opacity="0.14" />
                        </filter>
                    </defs>
                    <?php if ($hero_wave['intensity'] > 0): ?>
                    <!-- Creamy Flowing Back Accent Border (Depth & Fun Vibe) -->
                    <path d="<?php echo htmlspecialchars($hero_wave['cream_path']); ?>" 
                          fill="#FFFEDC" 
                          fill-opacity="0.95" 
                          filter="url(#heroWaveShadow)"></path>
                    <?php endif; ?>
                    <!-- Main White Organic Wave -->
                    <path d="<?php echo htmlspecialchars($hero_wave['white_path']); ?>" 
                          fill="#FFFFFF"></path>
                </svg>
            </div>
        </div>
    </section>

    <!-- HERO SLIDER LOGIC -->
    <script>
        let currentSlide = 0;
        const totalSlides = <?php echo count($hero_variants); ?>;
        let slideTimer = null;
        const slideDelay = 5000;

        function showSlide(index) {
            const slides = document.querySelectorAll('.banner-slide');
            const dots = document.querySelectorAll('.slider-dot');

            if(!slides.length) return;

            // Safe wrap index
            index = (index + slides.length) % slides.length;

            slides.forEach((slide, i) => {
                if(i === index) {
                    slide.classList.remove('inactive');
                    slide.classList.add('active');
                } else {
                    slide.classList.remove('active');
                    slide.classList.add('inactive');
                }
            });

            dots.forEach((d, i) => {
                if(i === index) {
                    d.classList.remove('bg-white/40', 'w-3', 'md:w-4');
                    d.classList.add('bg-[#24B25D]', 'w-8', 'md:w-12');
                } else {
                    d.classList.remove('bg-[#24B25D]', 'w-8', 'md:w-12');
                    d.classList.add('bg-white/40', 'w-3', 'md:w-4');
                }
            });

            currentSlide = index;
        }

        function nextSlide() {
            showSlide(currentSlide + 1);
            resetTimer();
        }

        function prevSlide() {
            showSlide(currentSlide - 1);
            resetTimer();
        }

        function goToSlide(index) {
            showSlide(index);
            resetTimer();
        }

        function startTimer() {
            if(totalSlides > 1) {
                stopTimer();
                slideTimer = setInterval(nextSlide, slideDelay);
            }
        }

        function stopTimer() {
            if(slideTimer) {
                clearInterval(slideTimer);
                slideTimer = null;
            }
        }

        function resetTimer() {
            stopTimer();
            startTimer();
        }

        document.addEventListener('DOMContentLoaded', () => {
            const sliderSection = document.getElementById('hero-slider-section');
            if(sliderSection && totalSlides > 1) {
                // Pause autoplay when hovering over slider
                sliderSection.addEventListener('mouseenter', stopTimer);
                sliderSection.addEventListener('mouseleave', startTimer);

                // Touch Swipe for mobile/tablet
                let touchstartX = 0;
                let touchstartY = 0;
                let touchendX = 0;
                let touchendY = 0;

                sliderSection.addEventListener('touchstart', e => {
                    touchstartX = e.changedTouches[0].screenX;
                    touchstartY = e.changedTouches[0].screenY;
                }, {passive: true});

                sliderSection.addEventListener('touchend', e => {
                    touchendX = e.changedTouches[0].screenX;
                    touchendY = e.changedTouches[0].screenY;
                    const diffX = touchendX - touchstartX;
                    const diffY = touchendY - touchstartY;
                    if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
                        if (diffX < 0) nextSlide();
                        else prevSlide();
                    }
                }, {passive: true});
            }

            if(totalSlides > 0) {
                showSlide(0);
                startTimer();
            }

            // Expose globally
            window.nextSlide = nextSlide;
            window.prevSlide = prevSlide;
            window.goToSlide = goToSlide;
        });
    </script>









    <script>
    (function() {
        // Find all timer rows
        const timerRows = document.querySelectorAll('.hero-sale-timer-row');
        if(timerRows.length === 0) return;
        
        // Use the first row to determine the end time
        const rawDate = timerRows[0].getAttribute('data-end');
        if(!rawDate) return;

        // universal format: YYYY/MM/DD HH:MM:SS
        const dateStr = rawDate.replace(/-/g, "/");
        const endDate = new Date(dateStr).getTime();
        
        if (isNaN(endDate)) {
            console.error("Invalid sale end date:", rawDate);
            return;
        }

        const updateTimer = () => {
            const now = new Date().getTime();
            const distance = endDate - now;
            
            timerRows.forEach(row => {
                if (distance < 0) {
                    // Find the main banner container to hide
                    const ticker = row.closest('.bg-\\[\\#19DC7E\\]') || row.parentElement.parentElement;
                    if (ticker) ticker.style.display = 'none';
                    row.style.display = 'none';
                    return;
                }

                const d = Math.floor(distance / (1000 * 60 * 60 * 24));
                const h = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const m = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const s = Math.floor((distance % (1000 * 60)) / 1000);

                const elDays = row.querySelector('.hero-days');
                const elHours = row.querySelector('.hero-hours');
                const elMin = row.querySelector('.hero-mins');
                const elSec = row.querySelector('.hero-secs');

                if(elDays) elDays.innerText = d.toString().padStart(2, '0');
                if(elHours) elHours.innerText = h.toString().padStart(2, '0');
                if(elMin) elMin.innerText = m.toString().padStart(2, '0');
                if(elSec) elSec.innerText = s.toString().padStart(2, '0');
            });
        };

        // Run immediately and then every second
        updateTimer();
        setInterval(updateTimer, 1000);
    })();
    </script>


    <?php
    $homepage_sections_order = function_exists('driyum_get_home_sections_layout')
        ? driyum_get_home_sections_layout()
        : [];
    foreach ($homepage_sections_order as $home_sec) {
        if (empty($home_sec['visible'])) {
            continue;
        }
        $partial_file = __DIR__ . '/includes/home_sections/' . basename($home_sec['key']) . '.php';
        if (is_file($partial_file)) {
            include $partial_file;
        }
    }
    ?>

    <?php include 'includes/footer.php'; ?>
   
    
    <!-- Header Scripts -->
    <!-- CORE INTERACTIVITY SCRIPTS -->
    <script>
        function scrollProducts(direction) {
            const container = document.getElementById('product-slider-container');
            if(!container) return;
            const card = container.querySelector('.flex-none');
            if(!card) return;
            
            if (direction === 'right') {
                // If we are at the end, loop back to start
                if (Math.ceil(container.scrollLeft + container.clientWidth) >= container.scrollWidth) {
                    container.scrollTo({ left: 0, behavior: 'smooth' });
                    return;
                }
            }
            
            const scrollAmount = direction === 'left' ? -card.offsetWidth * 1.1 : card.offsetWidth * 1.1;
            container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }

        // Auto-Slide Hot Drops
        let productInterval;
        function startProductAutoSlide() {
            productInterval = setInterval(() => {
                scrollProducts('right');
            }, 3000); // Every 3 seconds
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            const productContainer = document.getElementById('product-slider-container');
            if (productContainer) {
                startProductAutoSlide();
                // Pause on hover
                productContainer.addEventListener('mouseenter', () => clearInterval(productInterval));
                productContainer.addEventListener('mouseleave', startProductAutoSlide);
            }
        });

        function scrollCategories(direction) {
            const container = document.getElementById('category-slider-container');
            if(!container) return;
            const card = container.querySelector('.flex-none');
            if(!card) return;
            const scrollAmount = direction === 'left' ? -card.offsetWidth * 1.5 : card.offsetWidth * 1.5;
            container.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }
    </script>

    <script>
        window.addEventListener('load', () => {
            if (typeof ScrollTrigger !== 'undefined') {
                ScrollTrigger.refresh();
            }
        });
    </script>
</body>
</html>


