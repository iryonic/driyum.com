<?php
/**
 * Shared Layout Template for Driyum Legal Pages
 * (Privacy Policy, Terms & Conditions, Refund & Cancellation Policy)
 *
 * Expects before include:
 *   $legal_active_key  ('privacy' | 'terms' | 'refund')
 *   $legal_title       (string)
 *   $legal_subtitle    (string)
 *   $legal_effective   (string)
 *   $legal_eyebrow     (string)
 *   $legal_sections    (array of ['toc' => [...], 'html' => '...'] blocks)
 *   $legal_highlights  (optional array of ['icon'=>..., 'title'=>..., 'desc'=>...])
 *   $legal_cta_note    (optional string)
 */

$legal_nav = [
    'privacy' => [
        'label' => 'Privacy Policy',
        'href' => get_url('privacy-policy'),
        'icon' => 'fas fa-shield-halved',
    ],
    'terms' => [
        'label' => 'Terms & Conditions',
        'href' => get_url('terms-conditions'),
        'icon' => 'fas fa-file-contract',
    ],
    'refund' => [
        'label' => 'Refund Policy',
        'href' => get_url('refund-policy'),
        'icon' => 'fas fa-rotate-left',
    ],
];

$all_toc = [];
foreach ($legal_sections as $sec) {
    if (!empty($sec['toc'])) {
        foreach ($sec['toc'] as $item) {
            $all_toc[] = $item;
        }
    }
}

$support_email = get_setting('support_email', 'contact@driyum.com');
$support_phone = get_setting('support_phone', '+91 9419809801');
?>

<main class="bg-[#f6f7f5] min-h-[75vh]">
    <!-- Editorial Forest-Green Header -->
    <section class="bg-[#004F42] text-white">
        <div class="container mx-auto px-4 lg:px-8 py-10 sm:py-14 max-w-6xl">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold text-[#19DC7E] mb-2">
                        <?php echo htmlspecialchars($legal_eyebrow ?? 'Legal & compliance'); ?>
                    </p>
                    <h1 class="!text-2xl sm:!text-4xl font-heading font-bold text-white leading-tight">
                        <?php echo htmlspecialchars($legal_title); ?>
                    </h1>
                    <p class="text-sm sm:text-base text-emerald-100/80 mt-2.5 leading-relaxed">
                        <?php echo htmlspecialchars($legal_subtitle); ?>
                    </p>
                </div>

                <?php if (!empty($legal_effective)): ?>
                    <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 border border-white/15 text-xs font-semibold text-white shrink-0 self-start lg:self-auto tabular-nums">
                        <i class="far fa-calendar-check text-[#19DC7E]" aria-hidden="true"></i>
                        <span>Updated <?php echo htmlspecialchars($legal_effective); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mobile & Desktop Policy Switcher Tabs -->
            <nav class="mt-8 pt-5 border-t border-white/15 flex flex-wrap gap-2" aria-label="Legal documents">
                <?php foreach ($legal_nav as $k => $item):
                    $is_curr = ($legal_active_key === $k);
                ?>
                    <a href="<?php echo htmlspecialchars($item['href']); ?>"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold border transition-colors <?php echo $is_curr ? 'bg-white text-[#004F42] border-white' : 'bg-white/10 text-emerald-50 border-white/15 hover:bg-white/15'; ?>">
                        <i class="<?php echo $item['icon']; ?> text-[11px] <?php echo $is_curr ? 'text-[#004F42]' : 'text-[#19DC7E]'; ?>" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($item['label']); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <div class="container mx-auto px-4 lg:px-8 py-8 lg:py-12 max-w-6xl">
        <?php if (!empty($legal_highlights)): ?>
            <section class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
                <?php foreach ($legal_highlights as $hl): ?>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-[#004F42] flex items-center justify-center mb-3">
                            <i class="<?php echo htmlspecialchars($hl['icon']); ?> text-sm" aria-hidden="true"></i>
                        </div>
                        <div class="font-heading font-bold text-sm text-slate-900 mb-1">
                            <?php echo htmlspecialchars($hl['title']); ?>
                        </div>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            <?php echo htmlspecialchars($hl['desc']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            <!-- Left Sidebar: On This Page + Help Card -->
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                <?php if (!empty($all_toc)): ?>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                        <div class="text-xs font-semibold text-slate-500 mb-3">On this page</div>
                        <nav class="space-y-1" aria-label="Section index">
                            <?php foreach ($all_toc as $toc_item): ?>
                                <a href="#<?php echo htmlspecialchars($toc_item['id']); ?>"
                                   class="block px-3 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-[#004F42] hover:bg-emerald-50/60 transition-colors">
                                    <?php echo htmlspecialchars($toc_item['title']); ?>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-[#004F42] text-[#19DC7E] flex items-center justify-center shrink-0">
                            <i class="fas fa-headset text-xs" aria-hidden="true"></i>
                        </div>
                        <div class="font-heading font-bold text-sm text-slate-900">Need clarification?</div>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        <?php echo htmlspecialchars($legal_cta_note ?? 'Our Srinagar customer support team is happy to clarify any policy detail or order inquiry.'); ?>
                    </p>
                    <div class="pt-1 space-y-1.5 text-xs text-slate-700">
                        <div class="flex items-center gap-2">
                            <i class="fas fa-envelope text-slate-400 w-4 text-center" aria-hidden="true"></i>
                            <a href="mailto:<?php echo htmlspecialchars($support_email); ?>" class="font-medium hover:text-[#004F42] truncate">
                                <?php echo htmlspecialchars($support_email); ?>
                            </a>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-phone text-slate-400 w-4 text-center" aria-hidden="true"></i>
                            <a href="tel:<?php echo htmlspecialchars(preg_replace('/\s+/', '', $support_phone)); ?>" class="font-medium hover:text-[#004F42] tabular-nums">
                                <?php echo htmlspecialchars($support_phone); ?>
                            </a>
                        </div>
                    </div>
                    <div class="pt-2 flex flex-wrap gap-2">
                        <a href="<?php echo get_url('contact'); ?>"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#004F42] hover:bg-[#003b31] text-white text-xs font-semibold transition-colors">
                            <span>Contact Support</span>
                            <i class="fas fa-arrow-right text-[10px] text-[#19DC7E]" aria-hidden="true"></i>
                        </a>
                        <?php if ($legal_active_key === 'refund'): ?>
                            <a href="<?php echo get_url('track'); ?>"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 text-slate-700 text-xs font-semibold transition-colors">
                                <i class="fas fa-truck-fast text-[10px]" aria-hidden="true"></i>
                                <span>Track Order</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

            <!-- Main Policy Document Column -->
            <div class="lg:col-span-8 space-y-6">
                <?php foreach ($legal_sections as $sec): ?>
                    <article class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 lg:p-10 shadow-sm">
                        <?php if (!empty($sec['badge'])): ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-semibold mb-4">
                                <i class="fas fa-circle-info text-[11px]" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($sec['badge']); ?></span>
                            </span>
                        <?php endif; ?>

                        <div class="max-w-none">
                            <?php echo $sec['html']; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</main>
