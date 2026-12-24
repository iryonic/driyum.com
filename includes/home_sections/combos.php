    <?php 
    // Fetch ONLY Combo products added from admin/product_sorting.php (is_combo = 1)
    $combos = fetch_all("SELECT * FROM products WHERE is_combo = 1 AND is_active = 1 ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, combo_sort_order ASC, id DESC");

    // Ensure in-stock items always appear before out-of-stock items, respecting custom combo sort order
    usort($combos, function($a, $b) {
        $a_in = ($a['stock'] > 0) ? 0 : 1;
        $b_in = ($b['stock'] > 0) ? 0 : 1;
        if ($a_in !== $b_in) return $a_in - $b_in;
        $a_sort = isset($a['combo_sort_order']) ? (int)$a['combo_sort_order'] : (int)$a['id'];
        $b_sort = isset($b['combo_sort_order']) ? (int)$b['combo_sort_order'] : (int)$b['id'];
        if ($a_sort !== $b_sort) return $a_sort - $b_sort;
        return $b['id'] - $a['id'];
    });
    ?>
    <?php if(!empty($combos)): ?>
    <!-- COMBO BUNDLES SECTION -->
    <section class="py-4 md:py-8 bg-white relative overflow-hidden anim-up">
        <div class="container mx-auto px-6  mb-12 md:mb-16 flex flex-col md:flex-row justify-between items-start md:items-end gap-6 md:gap-8">
            <div class="anim-reveal">
                <span class="text-[#24B25D] font-black tracking-[0.2em] uppercase text-[10px] mb-2 md:mb-3 block">Curated Value Droplets</span>
                <h2 class="text-4xl md:text-6xl font-heading font-black text-gray-900 leading-none tracking-tighter">Our <span class="text-[#24B25D]">Combos.</span></h2>
            </div>
            <div class="flex items-center gap-4 w-full md:w-auto justify-end">
                <div class="flex gap-2.5 md:gap-3">
                    <button onclick="document.getElementById('combo-slider-container').scrollBy({left: -350, behavior: 'smooth'})" class="w-12 h-12 md:w-14 md:h-14 rounded-2xl bg-white border-2 border-gray-100 flex items-center justify-center text-gray-400 hover:border-black hover:text-black transition-all shadow-sm active:scale-90">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <button onclick="document.getElementById('combo-slider-container').scrollBy({left: 350, behavior: 'smooth'})" class="w-12 h-12 md:w-14 md:h-14 rounded-2xl bg-black text-[#24B25D] flex items-center justify-center hover:scale-105 transition-all shadow-xl active:scale-90">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Combo Slider Wrapper -->
        <div class="w-full relative overflow-hidden">
            <div id="combo-slider-container" class="flex w-full overflow-x-auto gap-4 px-8  pb-12 hide-scrollbar scroll-smooth">
                <?php 
                $i = 0;
                $delay = 0;
                $default_colors = ['#E0F2FE', '#DCFCE7', '#FEF3C7', '#FEE2E2', '#F3E8FF', '#FFEDD5'];

                foreach($combos as $p): 
                    $color_raw = !empty($p['bg_color']) ? $p['bg_color'] : $default_colors[$i % count($default_colors)];
                    $i++;
                    $delay += 100;
                ?>
                <!-- Standardized Boutique Card -->
                <div class="flex-none flex-shrink-0 w-[82vw] sm:w-[48%] md:w-[32.5%] lg:w-[31%] xl:w-[24%] snap-start px-2 md:px-3 pb-8 h-full">
                    <a href="<?php echo product_url($p['slug']); ?>" class="block h-full group">
                        <!-- Outer Tinted Container (Alternating Brand Colors) -->
                        <div class="rounded-[2.5rem] p-2.5 md:p-3 transition-transform duration-500 group-hover:scale-[1.02] h-full flex flex-col anim-up shadow-sm border border-[#004F42]/5" style="background-color: <?php echo $color_raw; ?>; animation-delay: <?php echo $delay; ?>ms">
                            
                            <!-- Inner White Card -->
                            <div class="bg-white rounded-[2rem] p-4 px-6 flex flex-col flex-1 h-full shadow-sm">
                                
                                <!-- Product Image Area -->
                                <div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden mb-4 bg-gray-50/50">
                                    <img src="<?php echo get_product_image_url($p['image']); ?>" 
                                         onerror="this.src='<?php echo get_url('assets/images/placeholder.png'); ?>'; this.classList.add('p-6','object-contain');"
                                         loading="lazy"
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 <?php echo $p['stock'] <= 0 ? 'grayscale opacity-75' : ''; ?>">
                                    
                                    <!-- Premium Bundle Branding -->
                                    <div class="absolute top-4 left-4 flex flex-col gap-2 z-10">
                                        
                                        <?php if(isset($p['original_price']) && $p['original_price'] > $p['price']): 
                                            $savings = round((($p['original_price'] - $p['price']) / $p['original_price']) * 100);
                                        ?>
                                            <div class="bg-[#EDB02C] text-white text-[10px] font-black px-3 py-1.5 rounded-full shadow-2xl border border-white/20 anim-pulse-subtle">
                                                SAVE <?php echo $savings; ?>%
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Stock Status Badge -->
                                    <?php if($p['stock'] <= 0): ?>
                                        <div class="absolute inset-0 bg-white/40 backdrop-blur-[2px] flex items-center justify-center z-10">
                                            <span class="bg-white text-black text-[10px] font-black px-4 py-2 rounded-full shadow-xl uppercase tracking-widest border border-gray-100">Out of Stock</span>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Quick Discovery Arrow -->
                                    <div class="absolute top-4 right-4 w-10 h-10 rounded-2xl bg-white/95 backdrop-blur-sm flex items-center justify-center text-gray-900 shadow-xl group-hover:bg-[#24B25D] group-hover:text-white transition-all duration-500 scale-90 group-hover:scale-100 z-20 overflow-hidden">
                                         <i class="fas fa-arrow-right -rotate-45 group-hover:rotate-0 transition-transform duration-500 text-xs"></i>
                                    </div>
                                </div>

                                <!-- High-Quality Stars & Branding -->
                                <div class="flex gap-1 mb-2">
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]"></i>
                                    <i class="fas fa-star text-[#EDB12B] text-[10px]"></i>
                                </div>

                                <!-- Title & Specs -->
                                <div class="mb-3 lg:mb-5">
                                    <h3 class="text-base sm:text-lg lg:text-xl font-black text-[#004F42] leading-tight mb-1 truncate-1 group-hover:text-[#24B25D] transition-colors"><?php echo $p['name']; ?></h3>
                                </div>

                                <!-- Interactive Price Strip -->
                                <div class="flex items-center justify-between mb-5 mt-auto">
                                    <div class="flex flex-col">
                                        <?php if(isset($p['original_price']) && $p['original_price'] > $p['price']): ?>
                                            <span class="text-[10px] text-gray-400 font-bold line-through">MRP <?php echo format_price($p['original_price']); ?></span>
                                        <?php endif; ?>
                                        <span class="text-2xl lg:text-3xl font-black text-black leading-none tracking-tighter">
                                            <?php echo format_price($p['price']); ?>
                                        </span>
                                    </div>
                                    <div class="flex gap-1.5 md:gap-2">
                                        <button onclick="event.preventDefault(); event.stopPropagation(); toggleWishlist(<?php echo $p['id']; ?>, this)" class="w-9 h-9 md:w-11 md:h-11 bg-gray-50 text-gray-300 rounded-xl flex items-center justify-center hover:bg-white hover:text-red-500 transition-all border border-gray-100">
                                            <i class="far fa-heart text-[13px] md:text-[15px]"></i>
                                        </button>
                                        <?php if($p['stock'] <= 0): ?>
                                            <button disabled class="w-9 h-9 md:w-11 md:h-11 bg-gray-100 text-gray-300 rounded-xl flex items-center justify-center cursor-not-allowed">
                                                <i class="fas fa-ban text-[13px] md:text-[15px]"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="event.preventDefault(); event.stopPropagation(); addToCart(<?php echo $p['id']; ?>, this)" class="w-9 h-9 md:w-11 md:h-11 bg-black text-[#24B25D] rounded-xl flex items-center justify-center hover:bg-[#24B25D] hover:text-white transition-all shadow-md active:scale-90">
                                                <i class="fa-solid fa-cart-shopping text-white text-sm md:text-[15px]"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Full Action Button -->
                                <?php if($p['stock'] <= 0): ?>
                                    <button disabled 
                                        class="w-full bg-gray-100 text-gray-400 py-3 lg:py-4 rounded-xl font-black text-[14px] lg:text-[15px] xl:text-[17px] uppercase tracking-widest cursor-not-allowed flex items-center justify-center">
                                        <span>Out of Stock</span>
                                    </button>
                                <?php else: ?>
                                    <button onclick="event.preventDefault(); event.stopPropagation(); quickBuy(<?php echo $p['id']; ?>, this)" 
                                        class="w-full bg-[#24B25D] hover:bg-[#004F42] text-white py-3 lg:py-4 rounded-xl font-black text-[14px] lg:text-[15px] xl:text-[17px] uppercase tracking-widest transition-all shadow-md active:scale-95 group/buy flex items-center justify-center gap-2">
                                        <span>Quick Buy</span> <i class="fas fa-bolt group-hover/buy:animate-pulse"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

