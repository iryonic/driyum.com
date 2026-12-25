/* ==========================================================================
   DRIYUM CHUNKY PRO JS - Global Core Logic
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    // Debug for prod issues
    if (typeof BASE_URL !== 'undefined') {
        console.log("BASE_URL Configured:", BASE_URL);
    }

    if (typeof updateCartIcon === 'function') updateCartIcon();
    initSearch();
});

/* --- PASSWORD LOGIC --- */
window.togglePasswordVisibility = function (inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
};

window.validatePassword = function (val) {
    const validator = document.getElementById('password-validator');
    const bar = document.getElementById('strength-bar');
    if (!validator || !bar) return;

    if (val.length > 0) validator.classList.remove('hidden');
    else {
        validator.classList.add('hidden');
        return;
    }

    const criteria = {
        length: val.length >= 8,
        upper: /[A-Z]/.test(val),
        number: /[0-9]/.test(val),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(val)
    };

    let score = 0;
    Object.keys(criteria).forEach(key => {
        const el = document.getElementById(`crit-${key}`);
        if (criteria[key]) {
            el.classList.replace('text-gray-400', 'text-[#24B25D]');
            el.querySelector('i').classList.replace('fa-circle', 'fa-check-circle');
            score++;
        } else {
            el.classList.replace('text-[#24B25D]', 'text-gray-400');
            el.querySelector('i').classList.replace('fa-check-circle', 'fa-circle');
        }
    });

    // Update Strength Bar
    const colors = ['bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-blue-500', 'bg-[#24B25D]'];
    bar.className = `h-full transition-all duration-500 ${colors[score]}`;
    bar.style.width = `${(score / 4) * 100}%`;
};

/* --- SEARCH LOGIC --- */
let searchAbortController = null;
let searchDebounceTimer = null;

function escapeSearchHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function resolveSearchImage(imagePath) {
    const clean = String(imagePath || '').replace(/^\.\//, '');
    if (!clean) return '';
    if (/^https?:\/\//i.test(clean)) return clean;
    if (clean.startsWith('assets/')) return `${BASE_URL}${clean}`;
    return `${BASE_URL}assets/images/products/${clean}`;
}

function setSearchLoading(isLoading) {
    const idleIcon = document.getElementById('search-icon-idle');
    const spinner = document.getElementById('search-loading-spinner');
    if (idleIcon) idleIcon.classList.toggle('hidden', isLoading);
    if (spinner) spinner.classList.toggle('hidden', !isLoading);
}

function syncSearchClearButton(val) {
    const clearBtn = document.getElementById('search-clear-btn');
    if (!clearBtn) return;
    if (val && val.length > 0) {
        clearBtn.classList.remove('hidden');
        clearBtn.classList.add('inline-flex');
    } else {
        clearBtn.classList.add('hidden');
        clearBtn.classList.remove('inline-flex');
    }
}

function showInitialSearchState() {
    const initial = document.getElementById('search-initial-state');
    const resultsContainer = document.getElementById('search-results');
    if (initial) initial.classList.remove('hidden');
    if (resultsContainer) {
        resultsContainer.classList.add('hidden');
        resultsContainer.innerHTML = '';
    }
    setSearchLoading(false);
}

async function performModalSearch(query) {
    const resultsContainer = document.getElementById('search-results');
    const initial = document.getElementById('search-initial-state');
    if (!resultsContainer) return;

    if (searchAbortController) searchAbortController.abort();
    searchAbortController = new AbortController();

    setSearchLoading(true);
    try {
        const response = await fetch(`${BASE_URL}api/search.php?q=${encodeURIComponent(query)}`, {
            signal: searchAbortController.signal
        });
        const data = await response.json();
        if (initial) initial.classList.add('hidden');
        resultsContainer.classList.remove('hidden');
        renderSearchResults(data.results || [], resultsContainer, query, data.total || 0);
    } catch (err) {
        if (err && err.name === 'AbortError') return;
        console.error('Search failed', err);
    } finally {
        setSearchLoading(false);
    }
}

window.quickSearch = function (term) {
    const input = document.getElementById('header-search-input');
    if (!input) return;
    input.value = term;
    syncSearchClearButton(term);
    clearTimeout(searchDebounceTimer);
    input.focus();
    performModalSearch(term);
};

window.clearModalSearch = function () {
    const input = document.getElementById('header-search-input');
    clearTimeout(searchDebounceTimer);
    if (searchAbortController) searchAbortController.abort();
    if (input) {
        input.value = '';
        input.focus();
    }
    syncSearchClearButton('');
    showInitialSearchState();
};

function initSearch() {
    const input = document.getElementById('header-search-input');
    const resultsContainer = document.getElementById('search-results');
    if (!input || !resultsContainer) return;

    input.addEventListener('input', (e) => {
        const raw = e.target.value;
        const query = raw.trim();
        syncSearchClearButton(raw);
        clearTimeout(searchDebounceTimer);

        if (query.length < 2) {
            if (searchAbortController) searchAbortController.abort();
            showInitialSearchState();
            return;
        }

        searchDebounceTimer = setTimeout(() => {
            performModalSearch(query);
        }, 250);
    });
}

function renderSearchResults(results, container, query = '', total = 0) {
    if (!container) return;
    const safeQuery = escapeSearchHtml(query);
    const shopSearchUrl = `${BASE_URL}shop?q=${encodeURIComponent(query)}`;

    if (!results || results.length === 0) {
        container.innerHTML = `
            <div class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center space-y-3">
                <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/70 text-slate-400 flex items-center justify-center mx-auto">
                    <i class="fas fa-magnifying-glass text-base" aria-hidden="true"></i>
                </div>
                <div class="font-heading font-bold text-base text-slate-900">No matches for "${safeQuery}"</div>
                <p class="text-xs text-slate-500 max-w-xs mx-auto">Try searching for apple chips, walnuts, apricots, hokh suin, or combos.</p>
                <div class="pt-1 flex flex-wrap justify-center gap-2">
                    <button type="button" onclick="quickSearch('apple')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#004F42] text-slate-700 hover:text-white text-xs font-semibold transition-colors cursor-pointer">Apple</button>
                    <button type="button" onclick="quickSearch('walnut')" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#004F42] text-slate-700 hover:text-white text-xs font-semibold transition-colors cursor-pointer">Walnuts</button>
                    <button type="button" onclick="clearModalSearch()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-slate-600 text-xs font-semibold transition-colors cursor-pointer">Reset search</button>
                </div>
            </div>`;
        return;
    }

    const totalCount = Math.max(Number(total) || results.length, results.length);
    const cardsHtml = results.map(product => {
        const name = escapeSearchHtml(product.name);
        const category = escapeSearchHtml(product.category_name || '');
        const slug = encodeURIComponent(product.slug || '');
        const price = Number(product.price || 0);
        const origPrice = Number(product.original_price || 0);
        const stock = Number(product.stock ?? 1);
        const discount = Number(product.discount_percentage || 0);
        const imgUrl = escapeSearchHtml(resolveSearchImage(product.image));
        const fallbackSvg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80'%3E%3Crect fill='%23f1f5f9' width='80' height='80'/%3E%3C/svg%3E";

        return `
            <a href="${BASE_URL}product/${slug}"
               class="flex items-center gap-3.5 p-3 rounded-2xl bg-white border border-slate-200/80 hover:border-[#004F42] transition-colors group">
                <div class="w-16 h-16 bg-slate-50 rounded-xl border border-slate-200/70 p-1.5 shrink-0 overflow-hidden">
                    <img src="${imgUrl || fallbackSvg}"
                         alt="${name}"
                         loading="lazy"
                         class="w-full h-full object-contain"
                         onerror="this.onerror=null;this.src='${fallbackSvg}'">
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-0.5">
                        ${category ? `<span class="text-[11px] font-medium text-slate-400 truncate">${category}</span>` : ''}
                        ${stock <= 0 ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold shrink-0">Sold out</span>` : ''}
                    </div>
                    <h4 class="font-heading font-bold text-sm text-slate-900 group-hover:text-[#004F42] transition-colors truncate">${name}</h4>
                    <div class="flex items-baseline gap-2 mt-1 tabular-nums">
                        <span class="text-sm font-bold text-[#004F42]">₹${price.toLocaleString('en-IN')}</span>
                        ${origPrice > price ? `<span class="text-xs text-slate-400 line-through">₹${origPrice.toLocaleString('en-IN')}</span>` : ''}
                        ${discount > 0 ? `<span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">${discount}% off</span>` : ''}
                    </div>
                </div>
                <span class="w-8 h-8 rounded-xl bg-slate-50 group-hover:bg-[#004F42] text-slate-400 group-hover:text-[#19DC7E] flex items-center justify-center transition-colors shrink-0">
                    <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
                </span>
            </a>
        `;
    }).join('');

    container.innerHTML = `
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-slate-500 tabular-nums">
                Showing ${results.length}${totalCount > results.length ? ` of ${totalCount}` : ''} matches for "${safeQuery}"
            </span>
            <a href="${shopSearchUrl}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#004F42] hover:underline shrink-0">
                <span>View all in Shop</span>
                <i class="fas fa-arrow-right text-[10px]" aria-hidden="true"></i>
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            ${cardsHtml}
        </div>`;
}

/* --- UI CONTROLLERS --- */


window.openCartSidebar = function () {
    const overlay = document.getElementById('cart-sidebar-overlay');
    const sidebar = document.getElementById('cart-sidebar');
    if (!overlay || !sidebar) return;

    overlay.classList.remove('hidden');
    setTimeout(() => {
        overlay.style.opacity = '1';
        sidebar.style.transform = 'translateX(0)';
    }, 10);
    document.body.style.overflow = 'hidden';
    if (typeof loadCartItems === 'function') loadCartItems();
};

window.closeCartSidebar = function () {
    const overlay = document.getElementById('cart-sidebar-overlay');
    const sidebar = document.getElementById('cart-sidebar');
    if (!overlay || !sidebar) return;

    overlay.style.opacity = '0';
    sidebar.style.transform = 'translateX(100%)';
    setTimeout(() => overlay.classList.add('hidden'), 300);
    document.body.style.overflow = '';
};

window.toggleSearch = function () {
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
        if (input) {
            setTimeout(() => {
                input.focus();
                input.select();
            }, 90);
        }
    } else {
        overlay.style.opacity = '0';
        modal.style.transform = 'translateY(-12px) scale(0.98)';
        setTimeout(() => overlay.classList.add('hidden'), 220);
        document.body.style.overflow = '';
    }
};

/* --- CONFETTI EFFECT --- */
function fireConfetti(element) {
    if (!element) return;
    const rect = element.getBoundingClientRect();
    const colors = ['#24B25D', '#FFD700', '#FF6B6B', '#4F46E5'];
    for (let i = 0; i < 12; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.left = rect.left + rect.width / 2 + 'px';
        particle.style.top = rect.top + rect.height / 2 + 'px';
        particle.style.width = Math.random() * 8 + 4 + 'px';
        particle.style.height = particle.style.width;
        particle.style.background = colors[Math.floor(Math.random() * colors.length)];
        particle.style.borderRadius = '50%';
        particle.style.zIndex = 9999;
        particle.style.pointerEvents = 'none';

        const angle = Math.random() * Math.PI * 2;
        const velocity = 3 + Math.random() * 5;
        const tx = Math.cos(angle) * 60 * velocity;
        const ty = Math.sin(angle) * 60 * velocity;
        const rot = Math.random() * 360;

        particle.animate([
            { transform: 'translate(0,0) rotate(0deg) scale(1)', opacity: 1 },
            { transform: `translate(${tx}px, ${ty}px) rotate(${rot}deg) scale(0)`, opacity: 0 }
        ], {
            duration: 800 + Math.random() * 400,
            easing: 'cubic-bezier(0, .9, .57, 1)'
        }).onfinish = () => particle.remove();
        document.body.appendChild(particle);
    }
}

/* --- CART ACTIONS --- */
window.addToCart = async function (productId, btnElement, quantity = 1) {
    if (!btnElement) {
        console.warn("addToCart: btnElement is null");
        return;
    }
    const originalText = btnElement.innerHTML;
    btnElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btnElement.disabled = true;

    try {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        const response = await fetch(`${BASE_URL}api/cart.php?action=add`, { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            btnElement.innerHTML = '<i class="fas fa-check"></i>';
            btnElement.classList.add('bg-[#24B25D]', 'text-white', 'border-transparent', 'scale-110');
            fireConfetti(btnElement);

            // Update all UI components
            await updateCartIcon();

            // Seamlessly open the sidebar to show the user the result
            openCartSidebar();

            setTimeout(() => {
                btnElement.innerHTML = originalText;
                btnElement.classList.remove('bg-[#24B25D]', 'text-white', 'border-transparent', 'scale-110');
                btnElement.disabled = false;
            }, 2000);
        } else {
            btnElement.innerHTML = originalText;
            btnElement.disabled = false;
            showToast(data.message || 'Error occurred', 'error');
        }
    } catch (error) {
        console.error('Cart Error:', error);
        btnElement.innerHTML = '<i class="fas fa-exclamation"></i>';
        btnElement.disabled = false;
        setTimeout(() => {
            btnElement.innerHTML = originalText;
        }, 2000);
    }
}

window.quickBuy = async function (productId, btnElement, quantity = 1) {
    if (!btnElement) return;
    const originalContent = btnElement.innerHTML;
    btnElement.innerHTML = '<i class="fas fa-bolt fa-spin"></i>';
    btnElement.disabled = true;

    try {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        const response = await fetch(`${BASE_URL}api/cart.php?action=add`, { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            window.location.href = `${BASE_URL}checkout`;
        } else {
            btnElement.innerHTML = originalContent;
            btnElement.disabled = false;
            showToast(data.message || 'Error occurred', 'error');
        }
    } catch (e) {
        console.error(e);
        btnElement.innerHTML = originalContent;
        btnElement.disabled = false;
        showToast('Could not quick buy. Try adding to cart.', 'error');
    }
};

window.updateCartQty = async function (productId, quantity) {
    const itemEl = document.getElementById(`cart-item-${productId}`);

    // OPTIMISTIC UI: If removing, hide immediately
    if (quantity === 0 && itemEl) {
        itemEl.style.transition = 'all 0.5s cubic-bezier(0.16, 1, 0.3, 1)';
        itemEl.style.opacity = '0';
        itemEl.style.transform = 'translateX(50px) scale(0.9)';
        itemEl.style.pointerEvents = 'none';
        // After animation, we'll reload anyway, but this makes it look instant
    }

    try {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        const response = await fetch(`${BASE_URL}api/cart.php?action=update`, { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            // Force both updates immediately
            await updateCartIcon();

            // If sidebar is open, reload it
            const sidebar = document.getElementById('cart-sidebar');
            const isSidebarOpen = sidebar && (
                sidebar.style.transform === 'translateX(0px)' ||
                sidebar.style.transform === 'translateX(0)' ||
                !sidebar.classList.contains('translate-x-full')
            );

            if (isSidebarOpen) {
                loadCartItems(true);
            }
        } else {
            // ROLLBACK if failed
            if (itemEl) {
                itemEl.style.opacity = '1';
                itemEl.style.transform = 'translateX(0) scale(1)';
                itemEl.style.pointerEvents = 'auto';
            }
            showToast(data.message || 'Update failed', 'error');
        }

    } catch (e) {
        console.error("Update failed", e);
        // ROLLBACK
        if (itemEl) {
            itemEl.style.opacity = '1';
            itemEl.style.transform = 'translateX(0) scale(1)';
            itemEl.style.pointerEvents = 'auto';
        }
    }
}

window.updateCartIcon = async function () {
    try {
        const response = await fetch(`${BASE_URL}api/cart.php?action=get_count`);
        const data = await response.json();
        if (data.success) {
            document.querySelectorAll('#cart-count, #mobile-cart-count, #dock-cart-count, #desktop-cart-count, #cart-drawer-count').forEach(el => {
                el.textContent = data.count;
            });
        }
    } catch (e) { }
}

/* --- SIDEBAR CART --- */
/* --- SIDEBAR CART --- */
window.loadCartItems = async function (isUpdate = false) {
    const container = document.getElementById('cart-items-container');
    if (!container) return;

    try {
        const response = await fetch(`${BASE_URL}api/cart.php?action=get_items`);
        const data = await response.json();

        if (data.success) {
            const totalEl = document.getElementById('cart-total');
            if (totalEl) totalEl.textContent = `₹${data.subtotal}`;

            // Update drawer item count badge
            const itemCount = data.count !== undefined ? data.count : (data.items ? data.items.reduce((acc, it) => acc + (it.quantity || 1), 0) : 0);
            document.querySelectorAll('#cart-drawer-count').forEach(el => {
                el.textContent = itemCount;
            });

            // --- FREE SHIPPING PROGRESS LOGIC ---
            const fsContainer = document.getElementById('free-shipping-progress-container');
            const fsMsg = document.getElementById('free-shipping-msg');
            const fsBar = document.getElementById('free-shipping-bar');
            const fsIcon = document.getElementById('free-shipping-icon');

            if (fsContainer && fsMsg && fsBar) {
                if (!data.items || data.items.length === 0) {
                    fsContainer.classList.add('hidden');
                } else {
                    fsContainer.classList.remove('hidden');
                    const subtotal = data.subtotal || 0;
                    const threshold = typeof FREE_SHIPPING_THRESHOLD !== 'undefined' ? FREE_SHIPPING_THRESHOLD : 499;

                    if (subtotal >= threshold) {
                        fsMsg.innerHTML = '<span class="text-[#00875A] font-extrabold flex items-center gap-1.5"><i class="fas fa-check-circle text-xs"></i> You unlocked FREE SHIPPING! 🎉</span>';
                        fsBar.style.width = '100%';
                        fsBar.classList.add('progress-shimmer');
                        if (fsIcon) fsIcon.textContent = '🚀';
                    } else {
                        const remaining = threshold - subtotal;
                        const percentage = Math.min(100, Math.max(8, (subtotal / threshold) * 100));
                        fsMsg.innerHTML = `<span class="text-gray-600 font-medium">Add <strong class="text-gray-900 font-extrabold">₹${remaining}</strong> for <strong class="text-[#00875A] font-extrabold">FREE SHIPPING</strong></span>`;
                        fsBar.style.width = `${percentage}%`;
                        fsBar.classList.remove('progress-shimmer');
                        if (fsIcon) fsIcon.textContent = '🚚';
                    }
                }
            }
            // ------------------------------------

            if (!data.items || data.items.length === 0) {
                container.innerHTML = `
                    <div class="flex flex-col items-center justify-center h-full min-h-[320px] px-6 py-10 text-center my-auto">
                        <div class="w-20 h-20 bg-emerald-50 text-[#00875A] rounded-2xl flex items-center justify-center text-3xl mb-4 border border-emerald-100/70 shadow-xs">
                            <i class="fa-solid fa-cart-shopping"></i>
                        </div>
                        <h3 class="text-xl font-heading font-black text-gray-900 mb-1.5">Your Bag is Empty</h3>
                        <p class="text-xs text-gray-500 max-w-xs mb-6 leading-relaxed">Looks like you haven't added any crunchy fruit snacks yet.</p>
                        <button onclick="closeCartSidebar(); window.location.href='${BASE_URL}shop'" class="inline-flex items-center justify-center gap-2 bg-gray-900 hover:bg-[#00875A] text-white px-6 py-3 rounded-xl font-bold text-xs uppercase tracking-wider transition-all shadow-md active:scale-95">
                            <span>Explore Snacks</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </button>
                    </div>`;
            } else {
                container.innerHTML = data.items.map((item, index) => {
                    const animationStyle = isUpdate ? '' : `animation: cartItemSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards; animation-delay: ${index * 40}ms; opacity: 0; transform: translateX(18px);`;
                    const weightText = item.weight 
                        ? (parseFloat(item.weight) < 10 ? (parseFloat(item.weight) * 1000) + 'g' : item.weight) 
                        : 'Standard Pack';

                    const cleanBase = (typeof BASE_URL !== 'undefined' ? BASE_URL : '/').replace(/\/+$/, '');
                    let imgSrc = (item.image || '').trim();
                    if (!imgSrc.startsWith('http://') && !imgSrc.startsWith('https://')) {
                        if (cleanBase && imgSrc.startsWith(cleanBase + '/')) {
                            // already prefixed
                        } else if (imgSrc.startsWith('/')) {
                            imgSrc = cleanBase ? (cleanBase + imgSrc) : imgSrc;
                        } else {
                            imgSrc = (cleanBase ? cleanBase + '/' : '/') + imgSrc;
                        }
                    }
                    const fallbackImg = (cleanBase ? cleanBase : '') + '/assets/images/placeholder.png';

                    return `
                    <div id="cart-item-${item.id}" 
                         class="cart-item-card group relative flex items-center gap-3 sm:gap-3.5 bg-white p-3 sm:p-3.5 rounded-2xl border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)] hover:border-gray-200 transition-all"
                         style="${animationStyle}">
                        <!-- Product Image -->
                        <a href="${BASE_URL}product/${item.id}" class="relative w-16 h-16 sm:w-20 sm:h-20 shrink-0 bg-[#F9FAFB] rounded-xl border border-gray-100 overflow-hidden flex items-center justify-center p-1.5 transition-transform group-hover:scale-[1.02]" title="${item.name}">
                            <img src="${imgSrc}" alt="${item.name}" class="w-full h-full object-contain" onerror="this.onerror=null; this.src='${fallbackImg}'; this.classList.add('p-2');">
                        </a>
                        
                        <!-- Content Details -->
                        <div class="flex-1 min-w-0 flex flex-col justify-between py-0.5 self-stretch">
                            <!-- Top: Title & Delete -->
                            <div class="flex items-start justify-between gap-2">
                                <a href="${BASE_URL}product/${item.id}" class="block min-w-0 flex-1" title="${item.name}">
                                    <h4 class="font-bold text-gray-900 text-sm sm:text-[15px] leading-snug truncate hover:text-[#00875A] transition-colors">${item.name}</h4>
                                    <div class="mt-0.5">
                                        <span class="inline-flex items-center text-[10px] sm:text-[11px] font-semibold text-gray-500 bg-gray-100 px-1.5 py-0.5 rounded">${weightText}</span>
                                    </div>
                                </a>
                                <button onclick="updateCartQty(${item.id}, 0)" 
                                        class="text-gray-400 hover:text-red-500 hover:bg-red-50 w-7 h-7 rounded-lg transition-colors flex items-center justify-center shrink-0 -mr-1 -mt-0.5" 
                                        title="Remove item" 
                                        aria-label="Remove ${item.name}">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </div>
                            
                            <!-- Bottom: Stepper & Price -->
                            <div class="mt-2.5 flex items-center justify-between gap-3">
                                <!-- Stepper Pill -->
                                <div class="inline-flex items-center bg-gray-50 border border-gray-200/80 rounded-lg p-0.5">
                                    <button onclick="updateCartQty(${item.id}, ${item.quantity - 1})" 
                                            class="w-6 h-6 sm:w-7 sm:h-7 rounded-md bg-white text-gray-600 hover:text-black hover:bg-gray-100 flex items-center justify-center text-xs transition active:scale-90 shadow-2xs"
                                            aria-label="Decrease quantity">
                                        <i class="fas fa-minus text-[9px]"></i>
                                    </button>
                                    <span class="w-6 sm:w-7 text-center text-xs sm:text-sm font-black text-gray-800 select-none">${item.quantity}</span>
                                    <button onclick="updateCartQty(${item.id}, ${item.quantity + 1})" 
                                            class="w-6 h-6 sm:w-7 sm:h-7 rounded-md bg-white text-gray-900 hover:bg-[#00875A] hover:text-white flex items-center justify-center text-xs transition active:scale-90 shadow-2xs"
                                            aria-label="Increase quantity">
                                        <i class="fas fa-plus text-[9px]"></i>
                                    </button>
                                </div>
                                
                                <!-- Price -->
                                <span class="font-black text-gray-900 text-base sm:text-lg font-heading tracking-tight">₹${item.total}</span>
                            </div>
                        </div>
                    </div>`;
                }).join('');
            }
        }
    } catch (e) {
        console.error(e);
    }
};

/* --- TOAST NOTIFICATIONS --- */
window.showToast = function (message, type = 'success', duration = 5000) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed bottom-6 right-6 z-[999999] flex flex-col gap-2 pointer-events-none';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast-premium ${type} p-4 flex items-center gap-4 mb-4 shadow-xl translate-x-12 opacity-0 transition-all duration-500`;

    const icons = {
        success: '<i class="fas fa-check-circle text-green-500"></i>',
        error: '<i class="fas fa-times-circle text-red-500"></i>',
        warning: '<i class="fas fa-exclamation-triangle text-yellow-500"></i>',
        info: '<i class="fas fa-info-circle text-blue-500"></i>'
    };

    toast.innerHTML = `
        <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm">${icons[type] || icons.info}</div>
        <div class="flex-1">
            <div class="text-gray-500 text-sm font-medium">${message}</div>
        </div>
    `;

    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.remove('translate-x-12', 'opacity-0');
    }, 10);

    setTimeout(() => {
        toast.classList.add('translate-x-12', 'opacity-0');
        setTimeout(() => toast.remove(), 500);
    }, duration);
}

/* --- WISHLIST --- */
window.toggleWishlist = async function (productId, btnElement) {
    if (!productId || !btnElement) return;
    const icon = btnElement.querySelector('i');
    if (!icon) return;
    const isAdding = !btnElement.classList.contains('active');

    try {
        const response = await fetch(`${BASE_URL}api/wishlist.php`, {
            method: 'POST',
            body: JSON.stringify({ action: isAdding ? 'add' : 'remove', product_id: productId })
        });
        const data = await response.json();

        if (data.success) {
            btnElement.classList.toggle('active');
            if (isAdding) {
                icon.className = 'fas fa-heart text-red-500 scale-125';
                showToast('Added to wishlist!');
            } else {
                icon.className = 'far fa-heart text-gray-300';
                showToast('Removed from wishlist!', 'info');
            }
        } else if (data.message === 'Login required') {
            showToast('Please login first!', 'warning');
            setTimeout(() => window.location.href = `${BASE_URL}login`, 1500);
        }
    } catch (e) {
        console.error(e);
    }
}

/* --- VIDEO MODAL --- */
window.openVideoModal = function (url) {
    if (!url || url === '#') return showToast("No video available!", "error");
    let content = '';
    if (typeof url === 'string' && url.match(/\.(mp4|webm|ogg|mov)$/i)) {
        content = `<video controls autoplay class="w-full h-full object-contain"><source src="${url}" type="video/mp4"></video>`;
    } else if (typeof url === 'string' && (url.includes('youtube.com') || url.includes('youtu.be'))) {
        const videoId = url.split('v=')[1] ? url.split('v=')[1].split('&')[0] : url.split('/').pop();
        content = `<iframe src="https://www.youtube.com/embed/${videoId}?autoplay=1" class="w-full h-full" frameborder="0" allowfullscreen></iframe>`;
    } else {
        content = `<iframe src="${url}" class="w-full h-full" frameborder="0" allowfullscreen></iframe>`;
    }

    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black/90 backdrop-blur-xl z-[200] flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="relative w-full max-w-6xl aspect-video bg-black rounded-[32px] overflow-hidden border border-white/10">
            <button onclick="this.closest('.fixed').remove()" class="absolute top-6 right-6 z-50 bg-white/10 hover:bg-white text-white hover:text-black w-12 h-12 rounded-full flex items-center justify-center transition-all"><i class="fas fa-times text-xl"></i></button>
            ${content}
        </div>
    `;
    document.body.appendChild(modal);
    modal.onclick = (e) => { if (e.target === modal) modal.remove(); };
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        if (typeof toggleSearch === 'function') {
            const overlay = document.getElementById('search-modal-overlay');
            if (overlay && !overlay.classList.contains('hidden')) toggleSearch();
        }
        if (typeof closeCartSidebar === 'function') closeCartSidebar();
        return;
    }

    if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
        const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
        const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || (document.activeElement && document.activeElement.isContentEditable);
        if (!isEditable && typeof toggleSearch === 'function') {
            const overlay = document.getElementById('search-modal-overlay');
            if (overlay && overlay.classList.contains('hidden')) {
                e.preventDefault();
                toggleSearch();
            }
        }
    }
});

/* ==========================================================================
   DRIYUM EXECUTIVE CUSTOM DIALOG SYSTEM (window.alert & window.confirm UI)
   ========================================================================== */
(function () {
    if (window.__DRIYUM_DIALOGS_INITIALIZED__) return;
    window.__DRIYUM_DIALOGS_INITIALIZED__ = true;

    // Inject dedicated styling
    const STYLES_ID = 'driyum-custom-dialog-styles';
    function ensureStyles() {
        if (document.getElementById(STYLES_ID)) return;
        const style = document.createElement('style');
        style.id = STYLES_ID;
        style.textContent = `
            @keyframes driyumDialogBackdropIn {
                from { opacity: 0; backdrop-filter: blur(0px); -webkit-backdrop-filter: blur(0px); }
                to { opacity: 1; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
            }
            @keyframes driyumDialogBackdropOut {
                from { opacity: 1; backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
                to { opacity: 0; backdrop-filter: blur(0px); -webkit-backdrop-filter: blur(0px); }
            }
            @keyframes driyumDialogCardIn {
                0% { opacity: 0; transform: scale(0.88) translateY(18px); }
                65% { transform: scale(1.02) translateY(-2px); }
                100% { opacity: 1; transform: scale(1) translateY(0); }
            }
            @keyframes driyumDialogCardOut {
                0% { opacity: 1; transform: scale(1) translateY(0); }
                100% { opacity: 0; transform: scale(0.92) translateY(12px); }
            }
            .driyum-dialog-backdrop {
                position: fixed;
                inset: 0;
                z-index: 9999999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.25rem;
                background-color: rgba(15, 23, 42, 0.65);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                animation: driyumDialogBackdropIn 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                font-family: 'Figtree', 'Montserrat', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }
            .driyum-dialog-backdrop.closing {
                animation: driyumDialogBackdropOut 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
            .driyum-dialog-card {
                position: relative;
                width: 100%;
                max-width: 440px;
                background: #ffffff;
                border-radius: 28px;
                padding: 34px 28px 28px 28px;
                text-align: center;
                box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.35), 0 0 0 1px rgba(15, 23, 42, 0.06);
                border: 1px solid rgba(226, 232, 240, 0.9);
                animation: driyumDialogCardIn 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
                box-sizing: border-box;
            }
            .driyum-dialog-backdrop.closing .driyum-dialog-card {
                animation: driyumDialogCardOut 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
            .driyum-dialog-close {
                position: absolute;
                top: 18px;
                right: 18px;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                color: #64748b;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s ease;
                outline: none;
                padding: 0;
            }
            .driyum-dialog-close:hover {
                background: #f1f5f9;
                color: #0f172a;
                transform: rotate(90deg);
            }
            .driyum-dialog-icon-wrapper {
                display: flex;
                justify-content: center;
                margin-bottom: 20px;
            }
            .driyum-dialog-icon-badge {
                width: 68px;
                height: 68px;
                border-radius: 22px;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            }
            .driyum-dialog-card:hover .driyum-dialog-icon-badge {
                transform: scale(1.06);
            }
            /* Danger */
            .driyum-dialog-danger .driyum-dialog-icon-badge {
                background: #fff1f2;
                color: #e11d48;
                border: 1px solid #ffe4e6;
                box-shadow: 0 10px 25px -5px rgba(225, 29, 72, 0.25), 0 0 0 8px rgba(254, 226, 226, 0.55);
            }
            /* Warning */
            .driyum-dialog-warning .driyum-dialog-icon-badge {
                background: #fffbeb;
                color: #d97706;
                border: 1px solid #fef3c7;
                box-shadow: 0 10px 25px -5px rgba(217, 119, 6, 0.25), 0 0 0 8px rgba(254, 243, 199, 0.55);
            }
            /* Success */
            .driyum-dialog-success .driyum-dialog-icon-badge {
                background: #ecfdf5;
                color: #24B25D;
                border: 1px solid #d1fae5;
                box-shadow: 0 10px 25px -5px rgba(36, 178, 93, 0.25), 0 0 0 8px rgba(209, 250, 229, 0.55);
            }
            /* Info */
            .driyum-dialog-info .driyum-dialog-icon-badge {
                background: #f0fdf4;
                color: #15803d;
                border: 1px solid #bbf7d0;
                box-shadow: 0 10px 25px -5px rgba(36, 178, 93, 0.2), 0 0 0 8px rgba(240, 253, 244, 0.7);
            }
            .driyum-dialog-title {
                font-size: 21px;
                font-weight: 800;
                color: #0f172a;
                margin: 0 0 10px 0;
                letter-spacing: -0.02em;
                line-height: 1.3;
            }
            .driyum-dialog-message {
                font-size: 14.5px;
                line-height: 1.6;
                color: #475569;
                margin: 0;
                font-weight: 500;
                white-space: pre-line;
                word-break: break-word;
                max-height: 50vh;
                overflow-y: auto;
            }
            .driyum-dialog-actions {
                display: flex;
                gap: 12px;
                margin-top: 28px;
                width: 100%;
            }
            .driyum-dialog-btn {
                position: relative;
                outline: none;
                cursor: pointer;
                border-radius: 16px;
                padding: 14px 20px;
                font-size: 13px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                box-sizing: border-box;
                font-family: inherit;
            }
            .driyum-dialog-btn:active {
                transform: scale(0.97);
            }
            .driyum-dialog-btn-cancel {
                flex: 1;
                background: #f1f5f9;
                color: #475569;
                border: 1px solid #e2e8f0;
            }
            .driyum-dialog-btn-cancel:hover {
                background: #e2e8f0;
                color: #0f172a;
            }
            .driyum-dialog-btn-confirm {
                flex: 1.25;
                border: none;
            }
            .driyum-dialog-danger .driyum-dialog-btn-confirm {
                background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
                color: #ffffff;
                box-shadow: 0 8px 22px -4px rgba(225, 29, 72, 0.4);
            }
            .driyum-dialog-danger .driyum-dialog-btn-confirm:hover {
                box-shadow: 0 12px 28px -4px rgba(225, 29, 72, 0.5);
                filter: brightness(1.08);
                transform: translateY(-1px);
            }
            .driyum-dialog-warning .driyum-dialog-btn-confirm {
                background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                color: #ffffff;
                box-shadow: 0 8px 22px -4px rgba(217, 119, 6, 0.35);
            }
            .driyum-dialog-warning .driyum-dialog-btn-confirm:hover {
                box-shadow: 0 12px 28px -4px rgba(217, 119, 6, 0.45);
                filter: brightness(1.06);
                transform: translateY(-1px);
            }
            .driyum-dialog-success .driyum-dialog-btn-confirm {
                background: linear-gradient(135deg, #24B25D 0%, #1ea153 100%);
                color: #000000;
                font-weight: 900;
                box-shadow: 0 8px 22px -4px rgba(36, 178, 93, 0.35);
            }
            .driyum-dialog-success .driyum-dialog-btn-confirm:hover {
                box-shadow: 0 12px 28px -4px rgba(36, 178, 93, 0.45);
                filter: brightness(1.06);
                transform: translateY(-1px);
            }
            .driyum-dialog-info .driyum-dialog-btn-confirm {
                background: #0f172a;
                color: #ffffff;
                box-shadow: 0 8px 22px -4px rgba(15, 23, 42, 0.25);
            }
            .driyum-dialog-info .driyum-dialog-btn-confirm:hover {
                background: #1e293b;
                transform: translateY(-1px);
            }
            /* Alert single action */
            .driyum-dialog-alert .driyum-dialog-btn-confirm {
                flex: 1;
                width: 100%;
            }
        `;
        document.head.appendChild(style);
    }

    const ICONS = {
        danger: `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18m-2 0v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6m3 0V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>`,
        warning: `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`,
        success: `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>`,
        info: `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>`
    };

    function escapeHtml(str) {
        if (typeof str !== 'string') return String(str || '');
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    let activeDialog = null;

    function renderDialog(config) {
        ensureStyles();
        return new Promise((resolve) => {
            if (activeDialog) {
                activeDialog.close(false);
            }

            const isConfirm = config.mode === 'confirm';
            const type = config.type || (isConfirm ? 'warning' : 'info');
            const iconSvg = ICONS[type] || ICONS.info;

            const backdrop = document.createElement('div');
            backdrop.className = `driyum-dialog-backdrop driyum-dialog-${type} ${isConfirm ? 'driyum-dialog-confirm' : 'driyum-dialog-alert'}`;
            backdrop.setAttribute('role', 'dialog');
            backdrop.setAttribute('aria-modal', 'true');

            backdrop.innerHTML = `
                <div class="driyum-dialog-card" id="driyum-active-card">
                    <button type="button" class="driyum-dialog-close" id="driyum-dlg-close" aria-label="Close">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none"><path d="M1 1L13 13M1 13L13 1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                    <div class="driyum-dialog-icon-wrapper">
                        <div class="driyum-dialog-icon-badge">
                            ${iconSvg}
                        </div>
                    </div>
                    <h3 class="driyum-dialog-title">${escapeHtml(config.title)}</h3>
                    <div class="driyum-dialog-message">${config.html ? config.message : escapeHtml(config.message)}</div>
                    <div class="driyum-dialog-actions">
                        ${isConfirm ? `<button type="button" class="driyum-dialog-btn driyum-dialog-btn-cancel" id="driyum-dlg-cancel">${escapeHtml(config.cancelText || 'Cancel')}</button>` : ''}
                        <button type="button" class="driyum-dialog-btn driyum-dialog-btn-confirm" id="driyum-dlg-confirm">${escapeHtml(config.confirmText || (isConfirm ? (type === 'danger' ? 'Delete' : 'Confirm') : 'OK'))}</button>
                    </div>
                </div>
            `;

            document.body.appendChild(backdrop);

            const confirmBtn = backdrop.querySelector('#driyum-dlg-confirm');
            const cancelBtn = backdrop.querySelector('#driyum-dlg-cancel');
            const closeBtn = backdrop.querySelector('#driyum-dlg-close');

            setTimeout(() => {
                if (confirmBtn) confirmBtn.focus();
            }, 50);

            let closed = false;
            function close(result) {
                if (closed) return;
                closed = true;
                document.removeEventListener('keydown', handleKey);
                backdrop.classList.add('closing');
                setTimeout(() => {
                    if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
                    if (activeDialog && activeDialog.element === backdrop) {
                        activeDialog = null;
                    }
                    resolve(result);
                }, 180);
            }

            function handleKey(e) {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    close(isConfirm ? false : true);
                } else if (e.key === 'Enter') {
                    if (document.activeElement !== cancelBtn) {
                        e.preventDefault();
                        close(true);
                    }
                }
            }
            document.addEventListener('keydown', handleKey);

            confirmBtn.addEventListener('click', () => close(true));
            if (cancelBtn) cancelBtn.addEventListener('click', () => close(false));
            if (closeBtn) closeBtn.addEventListener('click', () => close(isConfirm ? false : true));

            backdrop.addEventListener('click', (e) => {
                if (e.target === backdrop) {
                    close(isConfirm ? false : true);
                }
            });

            activeDialog = { element: backdrop, close };
        });
    }

    function autoDetectType(message, isConfirm) {
        const text = String(message || '').toLowerCase();
        if (/delete|erase|remove|nuke|danger|destroy|forever|trash/.test(text)) {
            return 'danger';
        }
        if (/warning|caution|alert|risk|irreversible/.test(text)) {
            return 'warning';
        }
        if (/success|congratulat|saved|updated|done/.test(text)) {
            return 'success';
        }
        if (/error|failed|failure|invalid|wrong|cannot/.test(text)) {
            return 'danger';
        }
        return isConfirm ? 'warning' : 'info';
    }

    function autoDetectTitle(type, isConfirm) {
        if (isConfirm) {
            if (type === 'danger') return 'Confirm Deletion';
            if (type === 'warning') return 'Are you sure?';
            if (type === 'success') return 'Confirm Action';
            return 'Please Confirm';
        } else {
            if (type === 'danger') return 'Attention';
            if (type === 'warning') return 'Notice';
            if (type === 'success') return 'Success';
            return 'Notice';
        }
    }

    // --- GLOBAL API ---
    window.showConfirm = function (message, options = {}) {
        if (typeof options === 'string') options = { title: options };
        const type = options.type || autoDetectType(message, true);
        const title = options.title || autoDetectTitle(type, true);
        const defaultConfirmText = type === 'danger' ? 'Confirm' : 'Confirm';
        return renderDialog({
            mode: 'confirm',
            message: String(message || ''),
            title: title,
            type: type,
            confirmText: options.confirmText || defaultConfirmText,
            cancelText: options.cancelText || 'Cancel',
            html: !!options.html
        });
    };
    window.customConfirm = window.showConfirm;

    window.showAlert = function (message, options = {}) {
        if (typeof options === 'string') options = { title: options };
        const type = options.type || autoDetectType(message, false);
        const title = options.title || autoDetectTitle(type, false);
        return renderDialog({
            mode: 'alert',
            message: String(message || ''),
            title: title,
            type: type,
            confirmText: options.confirmText || 'OK',
            html: !!options.html
        });
    };
    window.customAlert = window.showAlert;

    // --- OVERRIDE NATIVE ALERT & CONFIRM ---
    let _bypassConfirmValue = null;

    window.confirm = function (message) {
        if (_bypassConfirmValue !== null) {
            return _bypassConfirmValue;
        }
        return window.showConfirm(message);
    };

    window.alert = function (message) {
        return window.showAlert(message);
    };

    // --- INLINE HANDLER INTERCEPTORS ---
    document.addEventListener('click', async function (e) {
        const el = e.target.closest('a, button, input[type="submit"], [onclick*="confirm("], [data-confirm]');
        if (!el) return;

        if (el._dialogConfirmed) {
            delete el._dialogConfirmed;
            return;
        }

        const onclickAttr = el.getAttribute('onclick') || '';
        const dataConfirm = el.getAttribute('data-confirm');

        let message = null;
        if (dataConfirm) {
            message = dataConfirm;
        } else if (onclickAttr && /confirm\s*\(/.test(onclickAttr)) {
            const match = onclickAttr.match(/confirm\s*\(\s*(['"`])(.*?)\1\s*\)/s);
            if (match && match[2]) {
                message = match[2];
            } else {
                message = 'Are you sure you want to proceed?';
            }
        }

        if (!message) return;

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        const isDanger = /delete|erase|remove|nuke|danger|destroy|forever|trash/i.test(message);
        const confirmed = await window.showConfirm(message, {
            type: isDanger ? 'danger' : 'warning',
            confirmText: isDanger ? 'Yes, Delete' : 'Confirm'
        });

        if (confirmed) {
            el._dialogConfirmed = true;
            _bypassConfirmValue = true;

            // Direct link navigation
            if (el.tagName === 'A' && el.href && !el.href.startsWith('javascript:')) {
                if (/^\s*return\s+confirm\s*\(.*?\)\s*;?\s*$/.test(onclickAttr) || !onclickAttr) {
                    window.location.href = el.href;
                    _bypassConfirmValue = null;
                    return;
                }
            }

            // if(confirm(...)) window.location='...'
            const locMatch = onclickAttr.match(/window\.location\s*=\s*(['"`])(.*?)\1/);
            if (locMatch && locMatch[2]) {
                window.location.href = locMatch[2];
                _bypassConfirmValue = null;
                return;
            }

            // Form submit button
            if ((el.type === 'submit' || el.getAttribute('type') === 'submit') && el.form) {
                const preStatements = onclickAttr.replace(/return\s+confirm\s*\(.*?\)\s*;?/g, '').trim();
                if (preStatements) {
                    try { new Function(preStatements).call(el); } catch (err) { console.error(err); }
                }
                el.form._dialogConfirmed = true;
                if (el.name) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = el.name;
                    hidden.value = el.value || '1';
                    el.form.appendChild(hidden);
                }
                el.form.submit();
                _bypassConfirmValue = null;
                return;
            }

            // Re-trigger click with bypass
            el.click();
            setTimeout(() => {
                _bypassConfirmValue = null;
                delete el._dialogConfirmed;
            }, 50);
        }
    }, true);

    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form || !(form instanceof HTMLFormElement)) return;

        if (form._dialogConfirmed) {
            delete form._dialogConfirmed;
            return;
        }

        const onsubmitAttr = form.getAttribute('onsubmit') || '';
        const dataConfirm = form.getAttribute('data-confirm');

        let message = null;
        if (dataConfirm) {
            message = dataConfirm;
        } else if (onsubmitAttr && /confirm\s*\(/.test(onsubmitAttr)) {
            const match = onsubmitAttr.match(/confirm\s*\(\s*(['"`])(.*?)\1\s*\)/s);
            if (match && match[2]) {
                message = match[2];
            } else {
                message = 'Are you sure you want to submit this form?';
            }
        }

        if (!message) return;

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        const isDanger = /delete|erase|remove|nuke|danger|destroy|forever|trash/i.test(message);
        const confirmed = await window.showConfirm(message, {
            type: isDanger ? 'danger' : 'warning',
            confirmText: isDanger ? 'Yes, Proceed' : 'Confirm'
        });

        if (confirmed) {
            form._dialogConfirmed = true;
            _bypassConfirmValue = true;
            form.submit();
            setTimeout(() => {
                _bypassConfirmValue = null;
                delete form._dialogConfirmed;
            }, 50);
        }
    }, true);
})();

