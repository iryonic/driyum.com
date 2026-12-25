<?php 
include 'includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg = '';
$err = '';
$conn = get_db_connection();

// Handle Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name'] ?? '');
    $desc = trim((string)($_POST['description'] ?? ''));
    $active = (int)($_POST['is_active'] ?? 1);
    $sort = (int)($_POST['sort_order'] ?? 0);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

    $image_path = trim((string)($_POST['current_image'] ?? ''));
    $selected_product_image = trim((string)($_POST['selected_product_image'] ?? ''));
    $clear_image = ($_POST['clear_image'] ?? '0') === '1';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $upload_dir = '../assets/images/categories/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
        if (in_array($ext, $allowed, true)) {
            $filename = uniqid('cat_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image_path = 'assets/images/categories/' . $filename;
                if (function_exists('backup_image_to_db')) {
                    backup_image_to_db($image_path);
                }
            }
        } else {
            $err = "Invalid image file format. Allowed formats: " . implode(', ', $allowed);
        }
    } elseif ($selected_product_image !== '') {
        // Verify selected path belongs to an existing product record
        $matched_prod = fetch_one("SELECT image FROM products WHERE image = ? LIMIT 1", [$selected_product_image]);
        if ($matched_prod && !empty($matched_prod['image'])) {
            $image_path = $matched_prod['image'];
        }
    } elseif ($clear_image) {
        $image_path = '';
    }

    if ($err === '') {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE categories SET name=?, slug=?, description=?, is_active=?, sort_order=?, image=? WHERE id=?");
            $stmt->bind_param("sssiisi", $name, $slug, $desc, $active, $sort, $image_path, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name, slug, description, is_active, sort_order, image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiis", $name, $slug, $desc, $active, $sort, $image_path);
        }

        if ($stmt->execute()) {
            $_SESSION['success'] = "Category saved successfully!";
            header("Location: categories.php");
            exit;
        } else {
            $err = "Error: " . $stmt->error;
        }
    }
}

// Fetch Data
$cat = ['name' => '', 'description' => '', 'is_active' => 1, 'sort_order' => 0, 'image' => ''];
if ($id) {
    $fetched_cat = fetch_one("SELECT * FROM categories WHERE id = ?", [$id]);
    if ($fetched_cat) $cat = $fetched_cat;
}

// Fetch active products with images for the product-icon picker (current category products first)
$picker_products = fetch_all(
    "SELECT p.id, p.name, p.image, p.category_id, c.name AS cat_name
     FROM products p
     LEFT JOIN categories c ON p.category_id = c.id
     WHERE p.image IS NOT NULL AND p.image != ''
     ORDER BY CASE WHEN p.category_id = ? THEN 0 ELSE 1 END ASC, p.is_active DESC, p.sort_order ASC, p.id DESC",
    [$id]
);

$current_img_raw = (string)($cat['image'] ?? '');
$current_preview_url = $current_img_raw !== '' ? get_product_image_url($current_img_raw) : '';
$has_preview = ($current_preview_url !== '' && strpos($current_preview_url, 'placeholder.png') === false);
$is_product_img = ($current_img_raw !== '' && strpos($current_img_raw, 'assets/images/products/') === 0);
?>

<div class="max-w-3xl mx-auto pb-12">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="categories.php" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-center text-slate-500 hover:text-slate-900 transition-colors" title="Back to categories">
                <i class="fas fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                    <?php echo $id ? 'Edit Category' : 'New Category'; ?>
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">Configure store grouping and shop rail thumbnail icon</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="categories.php" class="btn-admin btn-admin-secondary text-xs">Cancel</a>
            <button type="submit" form="cat-form" class="btn-admin btn-admin-primary text-xs">
                <i class="fas fa-save text-xs"></i> Save Category
            </button>
        </div>
    </div>

    <?php if ($err): ?>
        <div class="mb-6 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-medium flex items-center gap-2">
            <i class="fas fa-exclamation-circle text-rose-600"></i>
            <span><?php echo htmlspecialchars($err); ?></span>
        </div>
    <?php endif; ?>

    <form id="cat-form" method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded-xl border border-slate-200 shadow-xs space-y-6">
        <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($current_img_raw); ?>">
        <input type="hidden" name="selected_product_image" id="selected_product_image" value="<?php echo htmlspecialchars($is_product_img ? $current_img_raw : ''); ?>">
        <input type="hidden" name="clear_image" id="clear_image_input" value="0">

        <div>
            <label class="admin-label">Category Name <span class="text-rose-500">*</span></label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($cat['name']); ?>" required class="admin-input font-bold text-sm" placeholder="e.g. Exotic Fruits">
        </div>

        <div>
            <label class="admin-label">Description</label>
            <textarea name="description" rows="2" class="admin-textarea text-xs" placeholder="Brief explanation of snacks in this category..."><?php echo htmlspecialchars($cat['description']); ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="admin-label">Sort Order</label>
                <input type="number" name="sort_order" value="<?php echo (int)$cat['sort_order']; ?>" class="admin-input">
                <span class="text-[11px] text-slate-400 mt-0.5 block">Lower numbers appear first</span>
            </div>
            <div>
                <label class="admin-label">Status</label>
                <select name="is_active" class="admin-select font-semibold">
                    <option value="1" <?php echo $cat['is_active'] ? 'selected' : ''; ?>>Active (Visible)</option>
                    <option value="0" <?php echo !$cat['is_active'] ? 'selected' : ''; ?>>Hidden (Draft)</option>
                </select>
            </div>
        </div>

        <!-- Category Icon Picker & Uploader -->
        <div class="pt-2 border-t border-slate-100 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <label class="admin-label !mb-0">Category Icon (Shop Rail Thumbnail)</label>
                    <p class="text-[11px] text-slate-400 mt-0.5">Select any product photo below or upload a custom icon.</p>
                </div>

                <!-- Live Selected Icon Preview -->
                <div class="flex items-center gap-3 bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2">
                    <div class="w-11 h-11 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden p-1 shrink-0">
                        <img id="cat-preview" src="<?php echo htmlspecialchars($has_preview ? $current_preview_url : ''); ?>" class="w-full h-full object-contain <?php echo $has_preview ? '' : 'hidden'; ?>" alt="Preview">
                        <i id="cat-placeholder" class="fas fa-shapes text-slate-300 text-base <?php echo $has_preview ? 'hidden' : ''; ?>"></i>
                    </div>
                    <div class="text-xs min-w-0 max-w-[160px]">
                        <span class="block font-semibold text-slate-800 truncate" id="cat-source-label">
                            <?php echo $has_preview ? ($is_product_img ? 'Product Image' : 'Custom Icon') : 'Auto Fallback'; ?>
                        </span>
                        <button type="button" id="btn-clear-icon" onclick="clearCategoryIcon()" class="text-[11px] font-semibold text-rose-600 hover:underline <?php echo $has_preview ? '' : 'hidden'; ?>">
                            Remove icon
                        </button>
                    </div>
                </div>
            </div>

            <!-- Source Mode Tabs -->
            <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70 gap-1">
                <button type="button" id="tab-pick-product" onclick="switchIconMode('product')" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors bg-white text-[#004f42] shadow-2xs cursor-pointer">
                    <i class="fas fa-cube mr-1.5 text-[11px]"></i>Pick Product Image
                </button>
                <button type="button" id="tab-upload-custom" onclick="switchIconMode('upload')" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:text-slate-900 cursor-pointer">
                    <i class="fas fa-upload mr-1.5 text-[11px]"></i>Upload Custom Icon
                </button>
            </div>

            <!-- Mode A: Visual Product Image Picker -->
            <div id="panel-pick-product" class="space-y-3">
                <div class="relative">
                    <i class="fas fa-search text-slate-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="prod-icon-search" oninput="filterProductIcons(this.value)" placeholder="Filter products by name or category..." class="admin-input !pl-9 text-xs">
                </div>

                <?php if (empty($picker_products)): ?>
                    <p class="text-xs text-slate-500 py-4 text-center bg-slate-50 rounded-xl border border-slate-200">No product images available yet.</p>
                <?php else: ?>
                    <div id="prod-icon-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 max-h-72 overflow-y-auto p-1">
                        <?php foreach ($picker_products as $pp):
                            $pp_url = get_product_image_url($pp['image']);
                            $is_selected = ($current_img_raw === $pp['image']);
                            $in_this_cat = ($id > 0 && (int)$pp['category_id'] === $id);
                        ?>
                        <button type="button"
                                onclick="selectProductIcon(this)"
                                data-image="<?php echo htmlspecialchars($pp['image']); ?>"
                                data-preview="<?php echo htmlspecialchars($pp_url); ?>"
                                data-name="<?php echo htmlspecialchars($pp['name']); ?>"
                                data-search="<?php echo htmlspecialchars(strtolower($pp['name'] . ' ' . ($pp['cat_name'] ?? ''))); ?>"
                                class="prod-icon-option relative text-left p-2 rounded-xl border transition-all cursor-pointer flex flex-col bg-white hover:border-[#004f42] <?php echo $is_selected ? 'border-[#004f42] bg-emerald-50/60 ring-2 ring-[#004f42]/20' : 'border-slate-200'; ?>">
                            <span class="prod-check absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-[#004f42] text-[#19DC7E] flex items-center justify-center text-[10px] <?php echo $is_selected ? '' : 'hidden'; ?>">
                                <i class="fas fa-check"></i>
                            </span>
                            <div class="w-full h-16 rounded-lg bg-slate-50 p-1 flex items-center justify-center overflow-hidden">
                                <img src="<?php echo htmlspecialchars($pp_url); ?>" loading="lazy" alt="<?php echo htmlspecialchars($pp['name']); ?>" class="w-full h-full object-contain">
                            </div>
                            <span class="text-[11px] font-semibold text-slate-800 truncate mt-1.5 w-full"><?php echo htmlspecialchars($pp['name']); ?></span>
                            <span class="text-[10px] truncate w-full <?php echo $in_this_cat ? 'font-semibold text-[#004f42]' : 'text-slate-400'; ?>">
                                <?php echo $in_this_cat ? 'In this category' : htmlspecialchars($pp['cat_name'] ?? 'Uncategorized'); ?>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mode B: Custom File Upload -->
            <div id="panel-upload-custom" class="hidden">
                <div class="border-2 border-dashed border-slate-200 hover:border-[#004f42] rounded-xl p-6 text-center bg-slate-50/50 hover:bg-slate-50 transition-colors relative group">
                    <div class="flex flex-col items-center gap-2">
                        <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400">
                            <i class="fas fa-cloud-arrow-up text-base"></i>
                        </div>
                        <p class="text-xs font-semibold text-slate-700" id="custom-file-name">Click or drop custom icon file</p>
                        <p class="text-[11px] text-slate-400">PNG, JPG, WebP, or SVG</p>
                    </div>
                    <input type="file" id="custom-icon-file" name="image" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewUploadedFile(this)">
                </div>
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button type="submit" class="btn-admin btn-admin-primary text-xs">
                <i class="fas fa-save text-xs"></i> Save Category
            </button>
        </div>
    </form>
</div>

<script>
function switchIconMode(mode) {
    const pickPanel = document.getElementById('panel-pick-product');
    const uploadPanel = document.getElementById('panel-upload-custom');
    const tabPick = document.getElementById('tab-pick-product');
    const tabUpload = document.getElementById('tab-upload-custom');

    const activeCls = ['bg-white', 'text-[#004f42]', 'shadow-2xs'];
    const inactiveCls = ['text-slate-600', 'hover:text-slate-900'];

    if (mode === 'upload') {
        pickPanel.classList.add('hidden');
        uploadPanel.classList.remove('hidden');
        tabUpload.classList.add(...activeCls);
        tabUpload.classList.remove(...inactiveCls);
        tabPick.classList.remove(...activeCls);
        tabPick.classList.add(...inactiveCls);
    } else {
        uploadPanel.classList.add('hidden');
        pickPanel.classList.remove('hidden');
        tabPick.classList.add(...activeCls);
        tabPick.classList.remove(...inactiveCls);
        tabUpload.classList.remove(...activeCls);
        tabUpload.classList.add(...inactiveCls);
    }
}

function setPreviewState(src, label) {
    const preview = document.getElementById('cat-preview');
    const placeholder = document.getElementById('cat-placeholder');
    const sourceLabel = document.getElementById('cat-source-label');
    const clearBtn = document.getElementById('btn-clear-icon');

    if (src) {
        preview.src = src;
        preview.classList.remove('hidden');
        if (placeholder) placeholder.classList.add('hidden');
        if (sourceLabel) sourceLabel.textContent = label || 'Selected';
        if (clearBtn) clearBtn.classList.remove('hidden');
    } else {
        preview.src = '';
        preview.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');
        if (sourceLabel) sourceLabel.textContent = 'Auto Fallback';
        if (clearBtn) clearBtn.classList.add('hidden');
    }
}

function selectProductIcon(btn) {
    const imgPath = btn.getAttribute('data-image') || '';
    const previewUrl = btn.getAttribute('data-preview') || '';
    const prodName = btn.getAttribute('data-name') || 'Product Image';

    document.getElementById('selected_product_image').value = imgPath;
    document.getElementById('clear_image_input').value = '0';
    const fileInput = document.getElementById('custom-icon-file');
    if (fileInput) fileInput.value = '';
    const fileText = document.getElementById('custom-file-name');
    if (fileText) fileText.textContent = 'Click or drop custom icon file';

    document.querySelectorAll('.prod-icon-option').forEach((el) => {
        el.classList.remove('border-[#004f42]', 'bg-emerald-50/60', 'ring-2', 'ring-[#004f42]/20');
        el.classList.add('border-slate-200');
        const chk = el.querySelector('.prod-check');
        if (chk) chk.classList.add('hidden');
    });

    btn.classList.remove('border-slate-200');
    btn.classList.add('border-[#004f42]', 'bg-emerald-50/60', 'ring-2', 'ring-[#004f42]/20');
    const activeChk = btn.querySelector('.prod-check');
    if (activeChk) activeChk.classList.remove('hidden');

    setPreviewState(previewUrl, prodName);
}

function previewUploadedFile(input) {
    if (input.files && input.files[0]) {
        document.getElementById('selected_product_image').value = '';
        document.getElementById('clear_image_input').value = '0';
        document.querySelectorAll('.prod-icon-option').forEach((el) => {
            el.classList.remove('border-[#004f42]', 'bg-emerald-50/60', 'ring-2', 'ring-[#004f42]/20');
            el.classList.add('border-slate-200');
            const chk = el.querySelector('.prod-check');
            if (chk) chk.classList.add('hidden');
        });

        const fileText = document.getElementById('custom-file-name');
        if (fileText) fileText.textContent = input.files[0].name;

        const reader = new FileReader();
        reader.onload = function(e) {
            setPreviewState(e.target.result, 'Custom Upload');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function clearCategoryIcon() {
    document.getElementById('selected_product_image').value = '';
    document.getElementById('clear_image_input').value = '1';
    const fileInput = document.getElementById('custom-icon-file');
    if (fileInput) fileInput.value = '';
    const fileText = document.getElementById('custom-file-name');
    if (fileText) fileText.textContent = 'Click or drop custom icon file';

    document.querySelectorAll('.prod-icon-option').forEach((el) => {
        el.classList.remove('border-[#004f42]', 'bg-emerald-50/60', 'ring-2', 'ring-[#004f42]/20');
        el.classList.add('border-slate-200');
        const chk = el.querySelector('.prod-check');
        if (chk) chk.classList.add('hidden');
    });

    setPreviewState('', '');
}

function filterProductIcons(term) {
    const q = String(term || '').trim().toLowerCase();
    document.querySelectorAll('.prod-icon-option').forEach((el) => {
        const hay = el.getAttribute('data-search') || '';
        el.classList.toggle('hidden', q !== '' && !hay.includes(q));
    });
}
</script>

<?php include 'includes/footer.php'; ?>
