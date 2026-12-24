<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/home_sections.php';

// Strict Admin Check
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    if (isset($_GET['action'])) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    header("Location: ../login.php");
    exit;
}

// AJAX Actions
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    if ($action === 'save_layout') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!empty($input['items']) && is_array($input['items'])) {
            $saved = driyum_save_home_sections_layout($input['items']);
            echo json_encode(['success' => true, 'layout' => $saved]);
            exit;
        }
        echo json_encode(['success' => false, 'message' => 'Invalid layout payload']);
        exit;
    }

    if ($action === 'reset_default') {
        $defaults = [];
        foreach (driyum_home_sections_catalog() as $key => $_meta) {
            $defaults[] = ['key' => $key, 'visible' => true];
        }
        $saved = driyum_save_home_sections_layout($defaults);
        echo json_encode(['success' => true, 'layout' => driyum_get_home_sections_layout(), 'raw' => $saved]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

// Gather lightweight live status counts per section
$stats = [
    'partners' => (int)(fetch_one("SELECT COUNT(*) AS c FROM partners WHERE is_active = 1")['c'] ?? 0),
    'combos' => (int)(fetch_one("SELECT COUNT(*) AS c FROM products WHERE is_combo = 1 AND is_active = 1")['c'] ?? 0),
    'products' => (int)(fetch_one("SELECT COUNT(*) AS c FROM products WHERE is_featured = 1 AND is_active = 1")['c'] ?? 0),
    'badges' => (int)(fetch_one("SELECT COUNT(*) AS c FROM trust_badges WHERE is_active = 1")['c'] ?? 0),
    'testimonials' => (int)(fetch_one("SELECT COUNT(*) AS c FROM testimonials WHERE is_active = 1")['c'] ?? 0),
    'reels' => 0,
    'reels_enabled' => (get_setting('reels_section_enabled', '1') == '1'),
];

try {
    if (function_exists('ensure_reels_table')) {
        ensure_reels_table();
    }
    $stats['reels'] = (int)(fetch_one("SELECT COUNT(*) AS c FROM reels WHERE is_active = 1")['c'] ?? 0);
} catch (Throwable $e) {
    $stats['reels'] = 0;
}

$section_meta_notes = [
    'partners' => $stats['partners'] > 0 ? $stats['partners'] . ' active partners' : 'Default partner names',
    'combos' => $stats['combos'] . ' active combos',
    'comparison' => '2-pillar static comparison',
    'products' => $stats['products'] . ' featured items',
    'craft' => '3-stage visual storyboard',
    'badges' => $stats['badges'] . ' active badges',
    'reels' => $stats['reels'] . ' active shorts' . (!$stats['reels_enabled'] ? ' (module off in Reels)' : ''),
    'testimonials' => $stats['testimonials'] > 0 ? $stats['testimonials'] . ' reviews' : '3 default reviews',
];

$sections = driyum_get_home_sections_layout();

require_once 'includes/header.php';
?>

<!-- Sortable.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<style>
.drag-handle {
    touch-action: none;
    -webkit-user-select: none;
    user-select: none;
}
.section-sortable-ghost {
    opacity: 0.55;
    background-color: #ecfdf5 !important;
    border-color: #10b981 !important;
}
</style>

<div class="space-y-6 max-w-5xl">

    <!-- Toast Notification -->
    <div id="toast" class="fixed top-20 right-6 z-[9999] hidden items-center gap-2.5 px-4 py-3 rounded-xl text-white font-medium text-xs shadow-xl transition-all duration-200"></div>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Homepage Layout Order</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Drag and drop sections or use arrows to arrange how sections appear on your homepage. Changes save automatically.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="../index.php" target="_blank" class="btn-admin btn-admin-secondary text-xs">
                <i class="fas fa-external-link-alt text-slate-400"></i> Preview Storefront
            </a>
            <a href="manage_home.php" class="btn-admin btn-admin-secondary text-xs">
                <i class="fas fa-sliders-h text-slate-400"></i> Content Settings
            </a>
            <button type="button" onclick="resetDefaultLayout()" class="btn-admin btn-admin-secondary text-xs text-rose-600 hover:bg-rose-50 hover:border-rose-200">
                <i class="fas fa-rotate-left"></i> Reset Default
            </button>
        </div>
    </div>

    <!-- Status Strip -->
    <div class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-2.5 text-xs text-slate-600">
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-[#004f42] flex items-center justify-center shrink-0">
                <i class="fas fa-grip-vertical text-xs"></i>
            </span>
            <span>Drag using the grip handle or tap arrows to move a section higher or lower. Toggle visibility to temporarily hide a section.</span>
        </div>
        <span id="save-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-[#004f42] border border-emerald-200/80 text-[11px] font-semibold shrink-0">
            <i class="fas fa-check-circle text-emerald-600 text-[10px]"></i>
            <span>Synced with homepage</span>
        </span>
    </div>

    <!-- Pinned Top Anchor -->
    <div class="bg-slate-100/80 rounded-xl border border-dashed border-slate-300 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-7 h-7 rounded-lg bg-slate-200 text-slate-600 flex items-center justify-center text-xs shrink-0">
                <i class="fas fa-thumbtack"></i>
            </span>
            <div>
                <div class="text-xs font-bold text-slate-800">Fixed Top: Flash Sale Ticker & Hero Banner Slider</div>
                <div class="text-[11px] text-slate-500">Always rendered first above configurable sections</div>
            </div>
        </div>
        <a href="hero_slides.php" class="text-xs font-semibold text-[#004f42] hover:underline inline-flex items-center gap-1">
            <span>Manage Hero Slides</span>
            <i class="fas fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Sortable Sections List -->
    <div id="sortable-sections" class="space-y-3">
        <?php foreach ($sections as $idx => $sec):
            $is_vis = !empty($sec['visible']);
            $key = $sec['key'];
            $meta_note = $section_meta_notes[$key] ?? '';
        ?>
            <div class="section-row bg-white rounded-2xl border border-slate-200 hover:border-slate-300 p-4 sm:p-5 shadow-xs transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?php echo $is_vis ? '' : 'opacity-65 bg-slate-50/70'; ?>"
                 data-key="<?php echo htmlspecialchars($key); ?>">

                <!-- Left: Drag Handle, Rank, Icon & Info -->
                <div class="flex items-start sm:items-center gap-3.5 min-w-0 flex-1">
                    <div class="drag-handle inline-flex items-center gap-2 px-2.5 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-400 hover:text-slate-700 cursor-grab active:cursor-grabbing shrink-0"
                         title="Drag to reorder">
                        <i class="fas fa-grip-vertical text-xs"></i>
                        <span class="sort-rank font-heading font-bold text-xs text-slate-700 tabular-nums min-w-[1.25rem] text-center">
                            #<?php echo $idx + 1; ?>
                        </span>
                    </div>

                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm shrink-0 <?php echo htmlspecialchars($sec['badge_bg']); ?>">
                        <i class="<?php echo htmlspecialchars($sec['icon']); ?>"></i>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-heading font-bold text-sm text-slate-900 truncate">
                                <?php echo htmlspecialchars($sec['title']); ?>
                            </h3>
                            <span class="visibility-pill px-2 py-0.5 rounded-full text-[10px] font-semibold <?php echo $is_vis ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-slate-200/80 text-slate-600 border border-slate-300/70'; ?>">
                                <?php echo $is_vis ? 'Visible' : 'Hidden'; ?>
                            </span>
                            <?php if ($meta_note !== ''): ?>
                                <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                                    &bull; <?php echo htmlspecialchars($meta_note); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                            <?php echo htmlspecialchars($sec['description']); ?>
                        </p>
                    </div>
                </div>

                <!-- Right: Move Arrows, Edit Content Link, Visibility Switch -->
                <div class="flex items-center justify-between sm:justify-end gap-2.5 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 shrink-0">
                    <?php if (!empty($sec['manage_url']) && !empty($sec['manage_label'])): ?>
                        <a href="<?php echo htmlspecialchars($sec['manage_url']); ?>"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 hover:text-slate-900 text-[11px] font-semibold transition-colors">
                            <i class="fas fa-pen text-[10px]"></i>
                            <span><?php echo htmlspecialchars($sec['manage_label']); ?></span>
                        </a>
                    <?php endif; ?>

                    <!-- Quick Up / Down Buttons -->
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden">
                        <button type="button"
                                onclick="moveSection(this, -1)"
                                title="Move higher"
                                aria-label="Move section higher"
                                class="btn-move-up px-2.5 py-1.5 text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-900 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                            <i class="fas fa-arrow-up"></i>
                        </button>
                        <div class="w-px h-4 bg-slate-200"></div>
                        <button type="button"
                                onclick="moveSection(this, 1)"
                                title="Move lower"
                                aria-label="Move section lower"
                                class="btn-move-down px-2.5 py-1.5 text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-900 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                            <i class="fas fa-arrow-down"></i>
                        </button>
                    </div>

                    <!-- Show/Hide Switch -->
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none pl-1" title="Show or hide on homepage">
                        <input type="checkbox"
                               class="section-visible-toggle sr-only peer"
                               <?php echo $is_vis ? 'checked' : ''; ?>
                               onchange="onToggleSectionVisibility(this)">
                        <div class="w-10 h-5.5 h-[22px] bg-slate-300 peer-checked:bg-[#004f42] rounded-full relative transition-colors after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:transition-all peer-checked:after:translate-x-[18px] shadow-inner"></div>
                    </label>
                </div>

            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pinned Bottom Anchor -->
    <div class="bg-slate-100/80 rounded-xl border border-dashed border-slate-300 px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-lg bg-slate-200 text-slate-600 flex items-center justify-center text-xs shrink-0">
            <i class="fas fa-lock"></i>
        </span>
        <div>
            <div class="text-xs font-bold text-slate-800">Fixed Bottom: Store Footer & Newsletter</div>
            <div class="text-[11px] text-slate-500">Always anchored below the homepage sections</div>
        </div>
    </div>

</div>

<script>
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.className = `fixed top-20 right-6 z-[9999] flex items-center gap-2 px-4 py-3 rounded-xl text-white font-medium text-xs shadow-xl transition-all duration-200 ${
        type === 'success' ? 'bg-[#004f42] border border-emerald-400/30' : 'bg-rose-600'
    }`;
    toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle text-emerald-400' : 'fa-exclamation-circle'} text-sm shrink-0"></i><span>${message}</span>`;
    toast.classList.remove('hidden');
    clearTimeout(window.__hsToastTimer);
    window.__hsToastTimer = setTimeout(() => {
        toast.classList.add('hidden');
    }, 2400);
}

function setSaveBadge(state) {
    const badge = document.getElementById('save-status-badge');
    if (!badge) return;
    if (state === 'saving') {
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold shrink-0';
        badge.innerHTML = '<i class="fas fa-spinner fa-spin text-[10px]"></i><span>Saving layout...</span>';
    } else if (state === 'error') {
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-semibold shrink-0';
        badge.innerHTML = '<i class="fas fa-exclamation-circle text-[10px]"></i><span>Save failed</span>';
    } else {
        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-[#004f42] border border-emerald-200/80 text-[11px] font-semibold shrink-0';
        badge.innerHTML = '<i class="fas fa-check-circle text-emerald-600 text-[10px]"></i><span>Synced with homepage</span>';
    }
}

function refreshRowControls() {
    const rows = Array.from(document.querySelectorAll('#sortable-sections .section-row'));
    rows.forEach((row, index) => {
        const rank = row.querySelector('.sort-rank');
        if (rank) rank.textContent = '#' + (index + 1);
        const upBtn = row.querySelector('.btn-move-up');
        const downBtn = row.querySelector('.btn-move-down');
        if (upBtn) upBtn.disabled = (index === 0);
        if (downBtn) downBtn.disabled = (index === rows.length - 1);
    });
}

function collectLayoutPayload() {
    const rows = Array.from(document.querySelectorAll('#sortable-sections .section-row'));
    return rows.map((row) => {
        const toggle = row.querySelector('.section-visible-toggle');
        return {
            key: row.getAttribute('data-key'),
            visible: toggle ? Boolean(toggle.checked) : true
        };
    });
}

async function saveLayout() {
    refreshRowControls();
    setSaveBadge('saving');
    try {
        const res = await fetch('homepage_sorting.php?action=save_layout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ items: collectLayoutPayload() })
        });
        const data = await res.json();
        if (data.success) {
            setSaveBadge('saved');
            showToast('Homepage section order saved!');
        } else {
            setSaveBadge('error');
            showToast(data.message || 'Could not save homepage layout', 'error');
        }
    } catch (e) {
        setSaveBadge('error');
        showToast('Network error saving layout', 'error');
    }
}

function onToggleSectionVisibility(checkbox) {
    const row = checkbox.closest('.section-row');
    if (row) {
        const vis = checkbox.checked;
        row.classList.toggle('opacity-65', !vis);
        row.classList.toggle('bg-slate-50/70', !vis);
        const pill = row.querySelector('.visibility-pill');
        if (pill) {
            pill.textContent = vis ? 'Visible' : 'Hidden';
            pill.className = 'visibility-pill px-2 py-0.5 rounded-full text-[10px] font-semibold ' + (vis
                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80'
                : 'bg-slate-200/80 text-slate-600 border border-slate-300/70');
        }
    }
    saveLayout();
}

function moveSection(btn, delta) {
    const row = btn.closest('.section-row');
    const container = document.getElementById('sortable-sections');
    if (!row || !container) return;

    if (delta < 0 && row.previousElementSibling) {
        container.insertBefore(row, row.previousElementSibling);
        saveLayout();
    } else if (delta > 0 && row.nextElementSibling) {
        container.insertBefore(row.nextElementSibling, row);
        saveLayout();
    }
}

async function resetDefaultLayout() {
    const confirmed = typeof window.showConfirm === 'function'
        ? await window.showConfirm('Restore all homepage sections to their default order and visibility?', {
            title: 'Reset Homepage Layout',
            confirmText: 'Reset Layout'
        })
        : confirm('Restore all homepage sections to their default order and visibility?');
    if (!confirmed) return;

    setSaveBadge('saving');
    try {
        const res = await fetch('homepage_sorting.php?action=reset_default', { method: 'POST' });
        const data = await res.json();
        if (data.success && Array.isArray(data.layout)) {
            const container = document.getElementById('sortable-sections');
            data.layout.forEach((item) => {
                const row = container.querySelector(`.section-row[data-key="${item.key}"]`);
                if (row) {
                    const toggle = row.querySelector('.section-visible-toggle');
                    if (toggle) {
                        toggle.checked = true;
                        row.classList.remove('opacity-65', 'bg-slate-50/70');
                        const pill = row.querySelector('.visibility-pill');
                        if (pill) {
                            pill.textContent = 'Visible';
                            pill.className = 'visibility-pill px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80';
                        }
                    }
                    container.appendChild(row);
                }
            });
            refreshRowControls();
            setSaveBadge('saved');
            showToast('Default section order restored!');
        } else {
            setSaveBadge('error');
            showToast('Failed to restore default order', 'error');
        }
    } catch (e) {
        setSaveBadge('error');
        showToast('Network error resetting layout', 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    refreshRowControls();
    const listEl = document.getElementById('sortable-sections');
    if (listEl && typeof Sortable !== 'undefined') {
        new Sortable(listEl, {
            handle: '.drag-handle',
            animation: 180,
            ghostClass: 'section-sortable-ghost',
            delay: 90,
            delayOnTouchOnly: true,
            touchStartThreshold: 5,
            direction: 'vertical',
            onEnd: () => saveLayout()
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>
