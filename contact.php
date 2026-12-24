<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/legal_content.php';

$info = fetch_one("SELECT * FROM contact_info LIMIT 1") ?: [];

$success = '';
$error = '';
$form_name = '';
$form_email = '';
$form_subject = '';
$form_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $form_name = trim($_POST['name'] ?? '');
    $form_email = trim($_POST['email'] ?? '');
    $form_subject = trim($_POST['subject'] ?? '');
    $form_message = trim($_POST['message'] ?? '');

    if ($form_name === '' || $form_email === '' || $form_message === '') {
        $error = 'Please fill in your name, email address, and message.';
    } elseif (!filter_var($form_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $conn = get_db_connection();
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $form_name, $form_email, $form_subject, $form_message);
        if ($stmt->execute()) {
            $success = 'Your message has been sent. Our support team will get back to you soon.';
            $form_name = $form_email = $form_subject = $form_message = '';
        } else {
            $error = 'Unable to send your message right now. Please try again later.';
        }
    }
}

$hero_eyebrow = driyum_get_cms_text('contact_hero_eyebrow');
$hero_title = driyum_get_cms_text('contact_hero_title');
$hero_desc = driyum_get_cms_text('contact_hero_desc');
$support_hours = driyum_get_cms_text('contact_support_hours');
$response_time = driyum_get_cms_text('contact_response_time');

$address_text = trim($info['address'] ?? '');
$phone_text = trim($info['phone'] ?? '');
$email_text = trim($info['email'] ?? '');
$wa_digits = preg_replace('/\D+/', '', $info['whatsapp'] ?? '');

$normalize_social = static function (?string $val, string $base_url): string {
    $v = trim((string)$val);
    if ($v === '') return '';
    if (preg_match('#^https?://#i', $v)) return $v;
    return rtrim($base_url, '/') . '/' . ltrim($v, '@/');
};

$instagram_url = $normalize_social($info['instagram'] ?? '', 'https://instagram.com');
$facebook_url = $normalize_social($info['facebook'] ?? '', 'https://facebook.com');
$map_iframe = trim($info['map_iframe'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-T3LPLX64');</script>
    <!-- End Google Tag Manager -->

    <?php
    $page_title = 'Contact Support & Enquiries';
    $page_description = 'Get in touch with Driyum for orders, support, or business enquiries. We are here to help from Srinagar, Kashmir.';
    include 'includes/head.php';
    ?>
</head>
<body class="bg-[#f6f7f5] text-slate-900 font-sans antialiased">

    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-T3LPLX64"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <?php include 'includes/header.php'; ?>

    <main class="min-h-[75vh]">
        <!-- Editorial Header -->
        <section class="bg-[#004F42] text-white">
            <div class="container mx-auto px-4 lg:px-8 py-10 sm:py-14 max-w-6xl">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold text-[#19DC7E] mb-2">
                            <?php echo htmlspecialchars($hero_eyebrow); ?>
                        </p>
                        <h1 class="!text-2xl sm:!text-4xl font-heading font-bold text-white leading-tight">
                            <?php echo htmlspecialchars($hero_title); ?>
                        </h1>
                        <p class="text-sm sm:text-base text-emerald-100/80 mt-2.5 leading-relaxed">
                            <?php echo htmlspecialchars($hero_desc); ?>
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2.5 shrink-0">
                        <?php if ($support_hours !== ''): ?>
                            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-xs font-semibold text-white">
                                <i class="far fa-clock text-[#19DC7E]" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($support_hours); ?></span>
                            </span>
                        <?php endif; ?>
                        <?php if ($response_time !== ''): ?>
                            <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-xs font-semibold text-emerald-100">
                                <i class="fas fa-bolt text-[#19DC7E]" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($response_time); ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Contact Grid -->
        <section class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 max-w-6xl space-y-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                <!-- Left Column: Direct Channels & Facility Info -->
                <div class="lg:col-span-5 space-y-5">

                    <?php if ($phone_text !== '' || $email_text !== ''): ?>
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#004F42] flex items-center justify-center shrink-0">
                                    <i class="fas fa-phone-volume text-sm" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h3 class="font-heading font-bold text-base text-slate-900">Direct Support</h3>
                                    <p class="text-xs text-slate-500">Order assistance, wholesale & feedback</p>
                                </div>
                            </div>

                            <div class="space-y-3 pt-2 border-t border-slate-100">
                                <?php if ($phone_text !== ''): ?>
                                    <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $phone_text)); ?>"
                                       class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50/80 hover:bg-emerald-50/70 border border-slate-200/70 transition-colors group">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <i class="fas fa-phone text-xs text-[#004F42] shrink-0" aria-hidden="true"></i>
                                            <span class="text-sm font-semibold text-slate-900 tabular-nums truncate">
                                                <?php echo htmlspecialchars($phone_text); ?>
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#004F42] shrink-0">Call</span>
                                    </a>
                                <?php endif; ?>

                                <?php if ($email_text !== ''): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($email_text); ?>"
                                       class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50/80 hover:bg-emerald-50/70 border border-slate-200/70 transition-colors group">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <i class="fas fa-envelope text-xs text-[#004F42] shrink-0" aria-hidden="true"></i>
                                            <span class="text-sm font-semibold text-slate-900 truncate">
                                                <?php echo htmlspecialchars($email_text); ?>
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-semibold text-[#004F42] shrink-0">Email</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($address_text !== ''): ?>
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 text-[#004F42] flex items-center justify-center shrink-0">
                                    <i class="fas fa-location-dot text-sm" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h3 class="font-heading font-bold text-base text-slate-900">Office & Facility</h3>
                                    <p class="text-xs text-slate-500">Srinagar, Jammu & Kashmir</p>
                                </div>
                            </div>
                            <p class="text-sm text-slate-600 leading-relaxed pt-2 border-t border-slate-100">
                                <?php echo nl2br(htmlspecialchars($address_text)); ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Quick Actions & Social Card -->
                    <div class="bg-[#004F42] text-white rounded-2xl p-6 shadow-sm space-y-4">
                        <div>
                            <h3 class="font-heading font-bold text-base text-white">Fast Messaging & Self-Service</h3>
                            <p class="text-xs text-emerald-100/80 mt-1">
                                Connect on WhatsApp for unboxing video claims, order tracking, or bulk inquiries.
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2.5">
                            <?php if ($wa_digits !== ''): ?>
                                <a href="https://wa.me/<?php echo htmlspecialchars($wa_digits); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#19DC7E] hover:bg-[#15c56f] text-[#003b31] text-xs font-bold transition-colors">
                                    <i class="fab fa-whatsapp text-sm" aria-hidden="true"></i>
                                    <span>Chat on WhatsApp</span>
                                </a>
                            <?php endif; ?>

                            <?php if ($instagram_url !== ''): ?>
                                <a href="<?php echo htmlspecialchars($instagram_url); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   aria-label="Driyum on Instagram"
                                   class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 flex items-center justify-center text-white transition-colors">
                                    <i class="fab fa-instagram text-sm" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>

                            <?php if ($facebook_url !== ''): ?>
                                <a href="<?php echo htmlspecialchars($facebook_url); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   aria-label="Driyum on Facebook"
                                   class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 flex items-center justify-center text-white transition-colors">
                                    <i class="fab fa-facebook-f text-sm" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="pt-3 border-t border-white/15 flex flex-wrap gap-4 text-xs font-semibold text-emerald-100">
                            <a href="<?php echo get_url('track'); ?>" class="hover:text-[#19DC7E] transition-colors inline-flex items-center gap-1.5">
                                <i class="fas fa-truck-fast text-[11px]" aria-hidden="true"></i>
                                <span>Track an Order</span>
                            </a>
                            <a href="<?php echo get_url('refund-policy'); ?>" class="hover:text-[#19DC7E] transition-colors inline-flex items-center gap-1.5">
                                <i class="fas fa-rotate-left text-[11px]" aria-hidden="true"></i>
                                <span>Refund Policy</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Message Form -->
                <div class="lg:col-span-7">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
                        <div class="pb-5 mb-6 border-b border-slate-100">
                            <h3 class="text-xl font-heading font-bold text-slate-900">Send a Message</h3>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Fill out the form below and include your Order ID if writing about an existing shipment.
                            </p>
                        </div>

                        <?php if ($success !== ''): ?>
                            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-3">
                                <i class="fas fa-circle-check text-emerald-600 text-base shrink-0" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($success); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($error !== ''): ?>
                            <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-700 text-xs sm:text-sm font-semibold flex items-center gap-3">
                                <i class="fas fa-circle-exclamation text-rose-600 text-base shrink-0" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="contact-name" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                        Full name <span class="text-[#004F42]">*</span>
                                    </label>
                                    <input id="contact-name"
                                           type="text"
                                           name="name"
                                           required
                                           value="<?php echo htmlspecialchars($form_name); ?>"
                                           placeholder="Your full name"
                                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                </div>

                                <div>
                                    <label for="contact-email" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                        Email address <span class="text-[#004F42]">*</span>
                                    </label>
                                    <input id="contact-email"
                                           type="email"
                                           name="email"
                                           required
                                           value="<?php echo htmlspecialchars($form_email); ?>"
                                           placeholder="you@example.com"
                                           class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                                </div>
                            </div>

                            <div>
                                <label for="contact-subject" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                    Subject
                                </label>
                                <input id="contact-subject"
                                       type="text"
                                       name="subject"
                                       value="<?php echo htmlspecialchars($form_subject); ?>"
                                       placeholder="Order inquiry, bulk wholesale, product question"
                                       class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all">
                            </div>

                            <div>
                                <label for="contact-message" class="block text-xs font-semibold text-slate-600 mb-1.5">
                                    Message <span class="text-[#004F42]">*</span>
                                </label>
                                <textarea id="contact-message"
                                          name="message"
                                          required
                                          rows="5"
                                          placeholder="Tell us how we can help..."
                                          class="w-full bg-slate-50 border border-slate-200 focus:border-[#004F42] focus:bg-white focus:ring-2 focus:ring-[#004F42]/10 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 outline-none transition-all resize-y"><?php echo htmlspecialchars($form_message); ?></textarea>
                            </div>

                            <div class="pt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <p class="text-xs text-slate-400">
                                    We keep your details private per our <a href="<?php echo get_url('privacy-policy'); ?>" class="text-[#004F42] font-medium hover:underline">Privacy Policy</a>.
                                </p>
                                <button type="submit"
                                        name="send_message"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-sm font-semibold transition-colors cursor-pointer shrink-0">
                                    <span>Send Message</span>
                                    <i class="fas fa-paper-plane text-xs text-[#19DC7E]" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Map Card -->
            <?php if ($map_iframe !== ''): ?>
                <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5">
                            <i class="fas fa-map-location-dot text-[#004F42] text-sm" aria-hidden="true"></i>
                            <span class="font-heading font-bold text-sm text-slate-900">Our Location</span>
                        </div>
                        <span class="text-xs text-slate-500">Srinagar, Jammu & Kashmir</span>
                    </div>
                    <div class="h-[300px] sm:h-[380px] bg-slate-100 [&>iframe]:w-full [&>iframe]:h-full [&>iframe]:border-0">
                        <?php echo $map_iframe; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
