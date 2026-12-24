<?php
require_once 'includes/header.php';
require_once '../includes/legal_content.php';

$success = "";
$error = "";

// Handle Page Content Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_pages'])) {
    $keys = [
        'about_hero_title', 'about_hero_subtitle', 'about_hero_desc',
        'about_story_title', 'about_story_text', 'about_story_quote',
        'about_tradition_title', 'about_tradition_text', 'about_twist_title', 
        'about_twist_text', 'about_tip_title', 'about_tip_text',
        'about_mission', 'about_vision',
        'contact_hero_eyebrow', 'contact_hero_title', 'contact_hero_desc', 'contact_support_hours', 'contact_response_time',
        'legal_privacy_title', 'legal_privacy_subtitle', 'legal_privacy_effective_date', 'legal_privacy_policy',
        'legal_terms_title', 'legal_terms_subtitle', 'legal_terms_effective_date', 'legal_terms_conditions', 'legal_disclaimer',
        'legal_refund_title', 'legal_refund_subtitle', 'legal_refund_effective_date', 'legal_returns_refunds', 'legal_cancellation_policy', 'legal_refund_process'
    ];

    foreach ($keys as $key) {
        if (isset($_POST[$key])) {
            update_setting($key, $_POST[$key]);
        }
    }

    // Handle Image Uploads
    $image_fields = ['about_story_image', 'about_tradition_image'];
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    foreach ($image_fields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed_exts)) {
                $target_dir = "../assets/images/uploads/";
                if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                
                $filename = "page_" . uniqid() . "." . $ext;
                if (move_uploaded_file($_FILES[$field]["tmp_name"], $target_dir . $filename)) {
                    $path = "assets/images/uploads/" . $filename;
                    
                    $old_path = get_setting($field, '');
                    if (!empty($old_path) && strpos($old_path, 'assets/images/uploads/') === 0) {
                        if (file_exists("../" . $old_path)) @unlink("../" . $old_path);
                    }
                    
                    update_setting($field, $path);
                }
            } else {
                $error = "Invalid file type for $field. Allowed types: " . implode(', ', $allowed_exts);
            }
        }
    }

    $success = "Page contents and visual assets updated successfully!";
}

// Fetch Current Settings
$p = [
    'about_hero_title' => get_setting('about_hero_title', 'Born from <span class="text-[#24B25D]">Frustration</span>,<br>Dried to <span class="text-amber-500">Perfection</span>.'),
    'about_hero_subtitle' => get_setting('about_hero_subtitle', 'The Driyum Journey'),
    'about_hero_desc' => get_setting('about_hero_desc', "We're on a mission to prove that healthy snacking shouldn't cost the earth or your health."),
    
    'about_story_title' => get_setting('about_story_title', 'The "Aha!" Moment'),
    'about_story_text' => get_setting('about_story_text', "Our whole journey started with a simple frustration: why were all the truly healthy snacks so expensive, while the cheap ones were loaded with processed ingredients?\n\nIt felt like we were filling our bodies with chemical experiments and guilt rather than a snack. We realized the market was missing something. So, we took matters into our own hands, deciding to create the perfect alternative."),
    'about_story_quote' => get_setting('about_story_quote', '"We simply select the best fruit and gently dehydrate it. That\'s it!"'),
    
    'about_tradition_title' => get_setting('about_tradition_title', 'HOKH SUIN'),
    'about_tradition_text' => get_setting('about_tradition_text', "With long, harsh winters and limited access to fresh produce, families would preserve vegetables during summer so the warmth and flavour of the season could be carried into winter meals. What was once an everyday practice has now become a delicacy — a way to taste tradition, history, and memory.\n\nAs modern lifestyles take over, this practice is slowly fading. \"Hokh suin by Driyum\" is our effort to revive this tradition and make it accessible again."),
    'about_twist_title' => get_setting('about_twist_title', 'Modern Twist on Ancient Traditions'),
    'about_twist_text' => get_setting('about_twist_text', 'Prepared from fresh vegetables, Hokh suin is traditionally dried, but unlike earlier times, it is handled with modern hygiene standards and packed carefully to ensure safety, quality, and convenience.'),
    'about_tip_title' => get_setting('about_tip_title', 'A Quick Tip for the Perfect Meal'),
    'about_tip_text' => get_setting('about_tip_text', 'In dried form, the vegetables may feel hard or chewy, which is natural. Once soaked or cooked, they soften and become ready for use in rice dishes, curries, and traditional meals. It is not just dehydrated vegetables — it is a piece of Kashmiri heritage, thoughtfully prepared and delivered to your doorstep.'),
    
    'about_mission' => get_setting('about_mission', 'Our mission is to make healthy snacking affordable, accessible, and convenient for everyone.'),
    'about_vision' => get_setting('about_vision', 'To build Driyum into one of India’s leading healthy snacking brands, starting from Kashmir and reaching across the country.'),
    
    'contact_hero_eyebrow' => driyum_get_cms_text('contact_hero_eyebrow'),
    'contact_hero_title' => driyum_get_cms_text('contact_hero_title'),
    'contact_hero_desc' => driyum_get_cms_text('contact_hero_desc'),
    'contact_support_hours' => driyum_get_cms_text('contact_support_hours'),
    'contact_response_time' => driyum_get_cms_text('contact_response_time'),

    'legal_privacy_title' => driyum_get_cms_text('legal_privacy_title'),
    'legal_privacy_subtitle' => driyum_get_cms_text('legal_privacy_subtitle'),
    'legal_privacy_effective_date' => driyum_get_cms_text('legal_privacy_effective_date'),
    'legal_privacy_policy' => driyum_get_cms_text('legal_privacy_policy'),

    'legal_terms_title' => driyum_get_cms_text('legal_terms_title'),
    'legal_terms_subtitle' => driyum_get_cms_text('legal_terms_subtitle'),
    'legal_terms_effective_date' => driyum_get_cms_text('legal_terms_effective_date'),
    'legal_terms_conditions' => driyum_get_cms_text('legal_terms_conditions'),
    'legal_disclaimer' => driyum_get_cms_text('legal_disclaimer'),

    'legal_refund_title' => driyum_get_cms_text('legal_refund_title'),
    'legal_refund_subtitle' => driyum_get_cms_text('legal_refund_subtitle'),
    'legal_refund_effective_date' => driyum_get_cms_text('legal_refund_effective_date'),
    'legal_returns_refunds' => driyum_get_cms_text('legal_returns_refunds'),
    'legal_cancellation_policy' => driyum_get_cms_text('legal_cancellation_policy'),
    'legal_refund_process' => driyum_get_cms_text('legal_refund_process'),
    'about_story_image' => get_setting('about_story_image', 'assets/images/about_story.jpg'),
    'about_tradition_image' => get_setting('about_tradition_image', 'assets/images/tradition.jpg')
];

$active_tab = isset($_GET['tab']) ? sanitize_input($_GET['tab']) : 'about';
if (!in_array($active_tab, ['about', 'contact', 'legal'])) {
    $active_tab = 'about';
}
$legal_defaults_json = json_encode(driyum_legal_defaults(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div class="space-y-6">
    <form method="POST" action="manage_pages.php?tab=<?php echo urlencode($active_tab); ?>" enctype="multipart/form-data">
        <input type="hidden" name="update_pages" value="1">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Content Management (CMS)</h1>
                <p class="text-sm text-slate-500 mt-0.5">Edit About story, Contact page copy, Privacy Policy, Terms & Conditions, and Refund Policy.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="flex p-1 bg-slate-100 rounded-xl text-xs font-medium">
                    <a href="manage_pages.php?tab=about" id="btn-about" class="px-3.5 py-1.5 rounded-lg transition-all <?php echo $active_tab === 'about' ? 'bg-white text-slate-900 font-semibold shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
                        About Story
                    </a>
                    <a href="manage_pages.php?tab=contact" id="btn-contact" class="px-3.5 py-1.5 rounded-lg transition-all <?php echo $active_tab === 'contact' ? 'bg-white text-slate-900 font-semibold shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
                        Contact Page
                    </a>
                    <a href="manage_pages.php?tab=legal" id="btn-legal" class="px-3.5 py-1.5 rounded-lg transition-all <?php echo $active_tab === 'legal' ? 'bg-white text-slate-900 font-semibold shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
                        Legal & Policies
                    </a>
                </div>

                <button type="submit" name="update_pages" class="btn-admin btn-admin-primary text-xs">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="mt-4 p-3.5 bg-emerald-50 text-emerald-800 rounded-xl border border-emerald-200 text-xs font-medium flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fas fa-times text-xs"></i></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mt-4 p-3.5 bg-rose-50 text-rose-800 rounded-xl border border-rose-200 text-xs font-medium flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-exclamation-circle text-rose-600"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700"><i class="fas fa-times text-xs"></i></button>
            </div>
        <?php endif; ?>

        <!-- ABOUT TAB -->
        <div id="tab-about" class="tab-content space-y-6 mt-6 <?php echo $active_tab === 'about' ? '' : 'hidden'; ?>">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Hero Section -->
                <div class="admin-card p-5">
                    <h3 class="text-sm font-bold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <i class="fas fa-heading text-amber-500"></i> Hero Section
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subtitle Tagline</label>
                            <input type="text" name="about_hero_subtitle" value="<?php echo htmlspecialchars($p['about_hero_subtitle']); ?>" class="admin-input text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Hero Headline (HTML Allowed)</label>
                            <textarea name="about_hero_title" rows="2" class="admin-input text-xs resize-none font-bold"><?php echo htmlspecialchars($p['about_hero_title']); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Short Intro Description</label>
                            <textarea name="about_hero_desc" rows="3" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_hero_desc']); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Brand Story -->
                <div class="admin-card p-5">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-book-open text-primary"></i> Brand Story
                        </h3>
                        <label class="btn-admin btn-admin-secondary text-xs cursor-pointer py-1 px-2.5">
                            <i class="fas fa-camera mr-1"></i> Change Photo
                            <input type="file" name="about_story_image" class="hidden" accept="image/*">
                        </label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2 space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Story Headline</label>
                                <input type="text" name="about_story_title" value="<?php echo htmlspecialchars($p['about_story_title']); ?>" class="admin-input text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Story Narrative</label>
                                <textarea name="about_story_text" rows="5" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_story_text']); ?></textarea>
                            </div>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 mb-1.5">Current Visual</span>
                            <div class="aspect-square rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                <img src="../<?php echo htmlspecialchars($p['about_story_image']); ?>" class="w-full h-full object-cover">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tradition & Heritage -->
                <div class="admin-card p-5 lg:col-span-2">
                    <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="fas fa-landmark text-indigo-500"></i> Tradition & Kashmiri Heritage
                        </h3>
                        <label class="btn-admin btn-admin-secondary text-xs cursor-pointer py-1 px-2.5">
                            <i class="fas fa-camera mr-1"></i> Change Photo
                            <input type="file" name="about_tradition_image" class="hidden" accept="image/*">
                        </label>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div>
                            <span class="block text-xs font-semibold text-slate-700 mb-1.5">Heritage Visual</span>
                            <div class="aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-100 mb-3">
                                <img src="../<?php echo htmlspecialchars($p['about_tradition_image']); ?>" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Section Title</label>
                                <input type="text" name="about_tradition_title" value="<?php echo htmlspecialchars($p['about_tradition_title']); ?>" class="admin-input text-xs font-bold">
                            </div>
                        </div>
                        <div class="lg:col-span-2 space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Main Tradition Narrative</label>
                                <textarea name="about_tradition_text" rows="4" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_tradition_text']); ?></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Modern Twist Heading</label>
                                    <input type="text" name="about_twist_title" value="<?php echo htmlspecialchars($p['about_twist_title']); ?>" class="admin-input text-xs font-bold mb-2">
                                    <textarea name="about_twist_text" rows="3" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_twist_text']); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Culinary Tip Heading</label>
                                    <input type="text" name="about_tip_title" value="<?php echo htmlspecialchars($p['about_tip_title']); ?>" class="admin-input text-xs font-bold mb-2">
                                    <textarea name="about_tip_text" rows="3" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_tip_text']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mission & Vision -->
                <div class="admin-card p-5">
                    <h3 class="text-sm font-bold text-slate-900 mb-3 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <i class="fas fa-bullseye text-purple-500"></i> Brand Mission
                    </h3>
                    <textarea name="about_mission" rows="4" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_mission']); ?></textarea>
                </div>

                <div class="admin-card p-5">
                    <h3 class="text-sm font-bold text-slate-900 mb-3 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <i class="fas fa-eye text-rose-500"></i> Brand Vision
                    </h3>
                    <textarea name="about_vision" rows="4" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['about_vision']); ?></textarea>
                </div>
            </div>
        </div>

        <!-- CONTACT PAGE COPY TAB -->
        <div id="tab-contact" class="tab-content space-y-6 mt-6 <?php echo $active_tab === 'contact' ? '' : 'hidden'; ?>">
            <div class="admin-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/70">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Contact Page Headline & Support Availability</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Customize the hero intro and support timings shown on <code class="px-1 py-0.5 bg-white rounded border border-slate-200">/contact</code>. Phone, email, address, WhatsApp, and map are managed in Contact Messages & Channels.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="../contact.php" target="_blank" class="btn-admin btn-admin-secondary text-xs">
                        <i class="fas fa-external-link-alt mr-1"></i> Live Contact Page
                    </a>
                    <a href="manage_contact.php?tab=channels" class="btn-admin btn-admin-secondary text-xs">
                        <i class="fas fa-address-book mr-1"></i> Phone, Map & Socials
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="admin-card p-5 space-y-4">
                    <h3 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100 flex items-center gap-2">
                        <i class="fas fa-heading text-emerald-600"></i> Hero Intro Copy
                    </h3>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Eyebrow Label</label>
                        <input type="text" name="contact_hero_eyebrow" value="<?php echo htmlspecialchars($p['contact_hero_eyebrow']); ?>" class="admin-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Main Heading</label>
                        <input type="text" name="contact_hero_title" value="<?php echo htmlspecialchars($p['contact_hero_title']); ?>" class="admin-input text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subheading Description</label>
                        <textarea name="contact_hero_desc" rows="3" class="admin-input text-xs resize-none"><?php echo htmlspecialchars($p['contact_hero_desc']); ?></textarea>
                    </div>
                </div>

                <div class="admin-card p-5 space-y-4">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="far fa-clock text-emerald-600"></i> Support Schedule & SLA
                        </h3>
                        <button type="button" onclick="restoreFieldGroup(['contact_hero_eyebrow','contact_hero_title','contact_hero_desc','contact_support_hours','contact_response_time'])" class="text-[11px] font-semibold text-emerald-700 hover:underline">
                            Restore Defaults
                        </button>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Support Hours Pill</label>
                        <input type="text" name="contact_support_hours" value="<?php echo htmlspecialchars($p['contact_support_hours']); ?>" class="admin-input text-xs" placeholder="Monday – Saturday, 10:00 AM to 6:30 PM IST">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Response Time Pill</label>
                        <input type="text" name="contact_response_time" value="<?php echo htmlspecialchars($p['contact_response_time']); ?>" class="admin-input text-xs" placeholder="Typically replies within 24 business hours">
                    </div>
                </div>
            </div>
        </div>

        <!-- LEGAL TAB -->
        <div id="tab-legal" class="tab-content space-y-6 mt-6 <?php echo $active_tab === 'legal' ? '' : 'hidden'; ?>">
            <!-- Quick Toolbar & Formatting Guide -->
            <div class="admin-card p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50/70">
                <div class="text-xs text-slate-600 flex items-start sm:items-center gap-2">
                    <i class="fas fa-circle-info text-emerald-700 mt-0.5 sm:mt-0"></i>
                    <span>
                        Formatting guide: start headings with <code class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px]">## Section Title</code> (builds the sidebar index) and list items with <code class="px-1.5 py-0.5 bg-white border border-slate-200 rounded font-mono text-[11px]">- Item</code>. Click <strong>Save Changes</strong> to publish.
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="../privacy-policy" target="_blank" class="btn-admin btn-admin-secondary text-[11px] py-1 px-2.5">
                        <i class="fas fa-external-link-alt mr-1 text-[10px]"></i> Privacy Policy
                    </a>
                    <a href="../terms-conditions" target="_blank" class="btn-admin btn-admin-secondary text-[11px] py-1 px-2.5">
                        <i class="fas fa-external-link-alt mr-1 text-[10px]"></i> Terms
                    </a>
                    <a href="../refund-policy" target="_blank" class="btn-admin btn-admin-secondary text-[11px] py-1 px-2.5">
                        <i class="fas fa-external-link-alt mr-1 text-[10px]"></i> Refund Policy
                    </a>
                </div>
            </div>

            <!-- 1. Privacy Policy Card -->
            <div class="admin-card p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fas fa-shield-halved text-emerald-700"></i> Privacy Policy (<code class="text-[11px] font-normal text-slate-500">/privacy-policy</code>)
                    </h3>
                    <button type="button" onclick="restoreFieldGroup(['legal_privacy_title','legal_privacy_subtitle','legal_privacy_effective_date','legal_privacy_policy'])" class="text-[11px] font-semibold text-emerald-700 hover:underline self-start sm:self-auto">
                        Load Recommended Template
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Page Title</label>
                        <input type="text" name="legal_privacy_title" value="<?php echo htmlspecialchars($p['legal_privacy_title']); ?>" class="admin-input text-xs font-semibold">
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subtitle</label>
                        <input type="text" name="legal_privacy_subtitle" value="<?php echo htmlspecialchars($p['legal_privacy_subtitle']); ?>" class="admin-input text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Updated Label</label>
                        <input type="text" name="legal_privacy_effective_date" value="<?php echo htmlspecialchars($p['legal_privacy_effective_date']); ?>" class="admin-input text-xs" placeholder="December 2026">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Privacy Policy Body</label>
                    <textarea name="legal_privacy_policy" rows="12" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_privacy_policy']); ?></textarea>
                </div>
            </div>

            <!-- 2. Terms & Conditions + Disclaimer Card -->
            <div class="admin-card p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fas fa-file-contract text-indigo-600"></i> Terms & Conditions & Disclaimer (<code class="text-[11px] font-normal text-slate-500">/terms-conditions</code>)
                    </h3>
                    <button type="button" onclick="restoreFieldGroup(['legal_terms_title','legal_terms_subtitle','legal_terms_effective_date','legal_terms_conditions','legal_disclaimer'])" class="text-[11px] font-semibold text-emerald-700 hover:underline self-start sm:self-auto">
                        Load Recommended Template
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Page Title</label>
                        <input type="text" name="legal_terms_title" value="<?php echo htmlspecialchars($p['legal_terms_title']); ?>" class="admin-input text-xs font-semibold">
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subtitle</label>
                        <input type="text" name="legal_terms_subtitle" value="<?php echo htmlspecialchars($p['legal_terms_subtitle']); ?>" class="admin-input text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Updated Label</label>
                        <input type="text" name="legal_terms_effective_date" value="<?php echo htmlspecialchars($p['legal_terms_effective_date']); ?>" class="admin-input text-xs" placeholder="December 2026">
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-7">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Terms & Conditions Body</label>
                        <textarea name="legal_terms_conditions" rows="12" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_terms_conditions']); ?></textarea>
                    </div>
                    <div class="lg:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Food, Allergen & Agricultural Disclaimer</label>
                        <textarea name="legal_disclaimer" rows="12" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_disclaimer']); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- 3. Refund & Cancellation Policy Card -->
            <div class="admin-card p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fas fa-rotate-left text-amber-600"></i> Refund & Cancellation Policy (<code class="text-[11px] font-normal text-slate-500">/refund-policy</code>)
                    </h3>
                    <button type="button" onclick="restoreFieldGroup(['legal_refund_title','legal_refund_subtitle','legal_refund_effective_date','legal_returns_refunds','legal_cancellation_policy','legal_refund_process'])" class="text-[11px] font-semibold text-emerald-700 hover:underline self-start sm:self-auto">
                        Load Recommended Template
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Page Title</label>
                        <input type="text" name="legal_refund_title" value="<?php echo htmlspecialchars($p['legal_refund_title']); ?>" class="admin-input text-xs font-semibold">
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Subtitle</label>
                        <input type="text" name="legal_refund_subtitle" value="<?php echo htmlspecialchars($p['legal_refund_subtitle']); ?>" class="admin-input text-xs">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Updated Label</label>
                        <input type="text" name="legal_refund_effective_date" value="<?php echo htmlspecialchars($p['legal_refund_effective_date']); ?>" class="admin-input text-xs" placeholder="December 2026">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Returns, Eligibility & Unboxing Proof Rules</label>
                    <textarea name="legal_returns_refunds" rows="9" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_returns_refunds']); ?></textarea>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Order Cancellation Policy</label>
                        <textarea name="legal_cancellation_policy" rows="7" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_cancellation_policy']); ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Refund Review & Payout Timelines</label>
                        <textarea name="legal_refund_process" rows="7" class="admin-input text-xs leading-relaxed font-mono"><?php echo htmlspecialchars($p['legal_refund_process']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const LEGAL_CMS_DEFAULTS = <?php echo $legal_defaults_json; ?>;

function switchTab(tab) {
    window.location.href = 'manage_pages.php?tab=' + encodeURIComponent(tab);
}

function restoreFieldGroup(keys) {
    keys.forEach((key) => {
        const el = document.querySelector(`[name="${key}"]`);
        if (el && Object.prototype.hasOwnProperty.call(LEGAL_CMS_DEFAULTS, key)) {
            el.value = LEGAL_CMS_DEFAULTS[key];
        }
    });
    if (typeof showToast === 'function') {
        showToast('Template loaded into editor. Click "Save Changes" to publish.', 'info');
    }
}
</script>

<?php include 'includes/footer.php'; ?>
