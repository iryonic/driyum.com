<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$about_hero_subtitle = get_setting('about_hero_subtitle', 'The Driyum Journey');
$about_hero_title = get_setting('about_hero_title', 'Born from <span class="text-[#19DC7E]">Frustration</span>,<br>Dried to <span class="text-amber-500">Perfection</span>.');
$about_hero_desc = get_setting('about_hero_desc', "We're on a mission to prove that healthy snacking shouldn't cost the earth or your health.");

$about_story_title = get_setting('about_story_title', 'The "Aha!" Moment');
$about_story_text = get_setting('about_story_text', "Our whole journey started with a simple frustration: why were all the truly healthy snacks so expensive, while the cheap ones were loaded with processed ingredients?\n\nIt felt like we were filling our bodies with chemical experiments and guilt rather than a snack. We realized the market was missing something. So, we took matters into our own hands, deciding to create the perfect alternative.");
$about_story_quote = get_setting('about_story_quote', '"We simply select the best fruit and gently dehydrate it. That\'s it!"');
$about_story_image = ltrim((string)get_setting('about_story_image', 'assets/images/about_story.jpg'), './');

$about_tradition_title = get_setting('about_tradition_title', 'HOKH SUIN');
$about_tradition_text = get_setting('about_tradition_text', "With long, harsh winters and limited access to fresh produce, families would preserve vegetables during summer so the warmth and flavour of the season could be carried into winter meals. What was once an everyday practice has now become a delicacy — a way to taste tradition, history, and memory.\n\nAs modern lifestyles take over, this practice is slowly fading. \"Hokh suin by Driyum\" is our effort to revive this tradition and make it accessible again.");
$about_twist_title = get_setting('about_twist_title', 'Modern Twist on Ancient Traditions');
$about_twist_text = get_setting('about_twist_text', 'Prepared from fresh vegetables, Hokh suin is traditionally dehydrated, but unlike earlier times, it is handled with modern hygiene standards and packed carefully to ensure safety, quality, and convenience.');
$about_tip_title = get_setting('about_tip_title', 'A Quick Tip for the Perfect Meal');
$about_tip_text = get_setting('about_tip_text', 'In dried form, the vegetables may feel hard or chewy, which is natural. Once soaked or cooked, they soften and become ready for use in rice dishes, curries, and traditional meals. It is not just dehydrated vegetables — it is a piece of Kashmiri heritage, thoughtfully prepared and delivered to your doorstep.');
$about_tradition_image = ltrim((string)get_setting('about_tradition_image', 'assets/images/tradition.jpg'), './');

$about_mission = get_setting('about_mission', 'Our mission is to make healthy snacking affordable, accessible, and convenient for everyone.');
$about_vision = get_setting('about_vision', 'To build Driyum into one of India’s leading healthy snacking brands, starting from Kashmir and reaching across the country.');

$pillars = [
    ['icon' => 'fas fa-bolt', 'title' => 'Clean Energy', 'desc' => 'Naturally sustained fuel without refined sugars or heavy frying oils.'],
    ['icon' => 'fas fa-leaf', 'title' => 'Real Ingredients', 'desc' => 'Single-origin fruits and vegetables harvested and gently dehydrated.'],
    ['icon' => 'fas fa-seedling', 'title' => 'Smart Snacking', 'desc' => 'Balanced textures suited for desks, backpacks, and active routines.'],
    ['icon' => 'fas fa-mountain', 'title' => 'Kashmiri Origins', 'desc' => 'Crafted in Srinagar, bringing Valley culinary traditions to modern homes.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php
    $page_title = 'Our Story & Heritage';
    $page_description = "Discover the heritage of Kashmiri Hokh Suin and our mission to redefine snacking with real ingredients from Srinagar, Kashmir.";
    include 'includes/head.php';
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

<?php include 'includes/header.php'; ?>

<main class="min-h-[75vh]">

    <!-- Editorial Story Hero Banner -->
    <section class="bg-[#004F42] text-white">
        <div class="container mx-auto px-4 lg:px-8 py-12 sm:py-16 lg:py-20 max-w-6xl">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold text-[#19DC7E] mb-3">
                    <?php echo htmlspecialchars($about_hero_subtitle); ?>
                </p>
                <h1 class="!text-3xl sm:!text-4xl lg:!text-5xl font-heading font-bold text-white leading-tight">
                    <?php echo $about_hero_title; ?>
                </h1>
                <p class="text-sm sm:text-base lg:text-lg text-emerald-100/85 mt-4 leading-relaxed max-w-2xl">
                    <?php echo htmlspecialchars($about_hero_desc); ?>
                </p>
            </div>

            <div class="mt-8 pt-6 border-t border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-emerald-100/90">
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 border border-white/15">
                        <i class="fas fa-location-dot text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Crafted in Srinagar, Kashmir</span>
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 border border-white/15">
                        <i class="fas fa-check text-[#19DC7E]" aria-hidden="true"></i>
                        <span>100% Real Produce</span>
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/10 border border-white/15">
                        <i class="fas fa-ban text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Zero Refined Sugar</span>
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="<?php echo get_url('shop'); ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#19DC7E] hover:bg-[#15c56f] text-[#003b31] text-xs font-bold transition-colors">
                        <span>Shop Collection</span>
                        <i class="fas fa-arrow-right text-[11px]" aria-hidden="true"></i>
                    </a>
                    <a href="#tradition"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-semibold text-white transition-colors">
                        <span>Hokh Suin Heritage</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Brand Story Split Section -->
    <section class="container mx-auto px-4 lg:px-8 py-12 lg:py-16 max-w-6xl">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-2.5 shadow-sm">
                    <div class="aspect-[4/3] sm:aspect-[5/4] lg:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100">
                        <img src="<?php echo htmlspecialchars(get_url($about_story_image)); ?>"
                             alt="<?php echo htmlspecialchars($about_story_title); ?>"
                             onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(get_url('assets/images/about_story.jpg')); ?>'"
                             class="w-full h-full object-cover">
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 space-y-5">
                <div>
                    <p class="text-xs font-semibold text-[#004F42] mb-1.5">Why we started</p>
                    <h3 class="text-2xl sm:text-3xl font-heading font-bold text-slate-900 leading-tight">
                        <?php echo htmlspecialchars($about_story_title); ?>
                    </h3>
                </div>

                <div class="text-sm sm:text-base text-slate-600 leading-relaxed space-y-4">
                    <?php echo nl2br(htmlspecialchars($about_story_text)); ?>
                </div>

                <?php if (trim($about_story_quote) !== ''): ?>
                    <blockquote class="bg-white rounded-2xl border border-slate-200/80 border-l-4 border-l-[#004F42] p-5 text-sm sm:text-base font-medium text-slate-800 shadow-sm">
                        <?php echo htmlspecialchars($about_story_quote); ?>
                    </blockquote>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Heritage Section: Hokh Suin -->
    <section id="tradition" class="bg-white border-y border-slate-200/80 py-12 lg:py-16 scroll-mt-20">
        <div class="container mx-auto px-4 lg:px-8 max-w-6xl space-y-10">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold text-[#004F42] mb-1.5">A piece of Kashmiri heritage</p>
                <h3 class="text-2xl sm:text-3xl lg:text-4xl font-heading font-bold text-slate-900 tracking-tight">
                    <?php echo htmlspecialchars($about_tradition_title); ?>
                </h3>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7 space-y-6 order-2 lg:order-1">
                    <div class="text-sm sm:text-base text-slate-600 leading-relaxed space-y-4">
                        <?php echo nl2br(htmlspecialchars($about_tradition_text)); ?>
                    </div>

                    <div class="bg-[#f6f7f5] rounded-2xl border border-slate-200/80 p-5 sm:p-6 space-y-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-[#004F42] text-[#19DC7E] flex items-center justify-center shrink-0">
                                <i class="fas fa-wand-magic-sparkles text-xs" aria-hidden="true"></i>
                            </span>
                            <h4 class="font-heading font-bold text-base text-slate-900">
                                <?php echo htmlspecialchars($about_twist_title); ?>
                            </h4>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed">
                            <?php echo htmlspecialchars($about_twist_text); ?>
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-5 order-1 lg:order-2">
                    <div class="bg-[#f6f7f5] rounded-2xl border border-slate-200/80 p-2.5 shadow-sm">
                        <div class="aspect-[4/3] sm:aspect-[5/4] lg:aspect-[4/5] rounded-xl overflow-hidden bg-slate-100">
                            <img src="<?php echo htmlspecialchars(get_url($about_tradition_image)); ?>"
                                 alt="<?php echo htmlspecialchars($about_tradition_title); ?>"
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(get_url('assets/images/tradition.jpg')); ?>'"
                                 class="w-full h-full object-cover">
                        </div>
                        <div class="px-3 py-2.5 flex items-center justify-between text-xs">
                            <span class="font-heading font-bold text-slate-800">Tradition Revived</span>
                            <span class="text-slate-500 font-medium">Hygiene-checked &bull; Valley harvest</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Culinary Tip Banner -->
            <div class="bg-[#004F42] text-white rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center gap-5">
                <div class="w-12 h-12 rounded-xl bg-white/10 border border-white/15 text-[#19DC7E] flex items-center justify-center shrink-0">
                    <i class="fas fa-utensils text-lg" aria-hidden="true"></i>
                </div>
                <div class="space-y-1.5">
                    <h4 class="text-lg sm:text-xl font-heading font-bold text-white">
                        <?php echo htmlspecialchars($about_tip_title); ?>
                    </h4>
                    <p class="text-sm text-emerald-100/85 leading-relaxed max-w-4xl">
                        <?php echo htmlspecialchars($about_tip_text); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission, Vision & Pillars -->
    <section class="container mx-auto px-4 lg:px-8 py-12 lg:py-16 max-w-6xl space-y-10">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Mission Card -->
            <article class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#004F42] flex items-center justify-center">
                    <i class="fas fa-bullseye text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 class="text-xl sm:text-2xl font-heading font-bold text-slate-900 mb-2">Our Mission</h3>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
                        <?php echo htmlspecialchars($about_mission); ?>
                    </p>
                </div>
            </article>

            <!-- Vision Card -->
            <article class="bg-[#004F42] text-white rounded-2xl p-6 sm:p-8 shadow-sm space-y-4">
                <div class="w-11 h-11 rounded-xl bg-white/10 border border-white/15 text-[#19DC7E] flex items-center justify-center">
                    <i class="fas fa-eye text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 class="text-xl sm:text-2xl font-heading font-bold text-white mb-2">Our Vision</h3>
                    <p class="text-sm sm:text-base text-emerald-100/85 leading-relaxed">
                        <?php echo htmlspecialchars($about_vision); ?>
                    </p>
                </div>
            </article>
        </div>

        <!-- 4 Pillars Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ($pillars as $pl): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-2.5">
                    <div class="w-9 h-9 rounded-xl bg-slate-50 border border-slate-200/70 text-[#004F42] flex items-center justify-center">
                        <i class="<?php echo htmlspecialchars($pl['icon']); ?> text-sm" aria-hidden="true"></i>
                    </div>
                    <div class="font-heading font-bold text-sm text-slate-900">
                        <?php echo htmlspecialchars($pl['title']); ?>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        <?php echo htmlspecialchars($pl['desc']); ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="text-sm sm:text-base text-slate-500 text-center max-w-3xl mx-auto leading-relaxed">
            We promote healthier eating habits by replacing overly processed snacks with honest alternatives designed for everyday snacking, travel, trekking, and post-workout nutrition.
        </p>

        <!-- Bottom Store CTA -->
        <div class="bg-[#004F42] text-white rounded-2xl p-6 sm:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="max-w-xl">
                <p class="text-xs font-semibold text-[#19DC7E] mb-1.5">Taste the difference</p>
                <h3 class="text-2xl sm:text-3xl font-heading font-bold text-white">Ready to snack better?</h3>
                <p class="text-sm text-emerald-100/80 mt-1.5">
                    Explore dehydrated fruit crisps, traditional Hokh Suin vegetables, and curated value combos.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="<?php echo get_url('shop'); ?>"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#19DC7E] hover:bg-[#15c56f] text-[#003b31] text-sm font-bold transition-colors">
                    <span>Explore Collection</span>
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
                <a href="<?php echo get_url('contact'); ?>"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-sm font-semibold transition-colors">
                    <span>Contact Us</span>
                </a>
            </div>
        </div>
    </section>

</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
