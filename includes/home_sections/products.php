    <?php if (!empty($featured)): ?>
    <!-- UNIFIED PRODUCT GRID (Exactly Like Combo Section) -->
    <section class="py-16 md:py-24 bg-[#f8f9fa] relative overflow-hidden border-t border-gray-100/50">
        <div class="container mx-auto px-6  mb-10 md:mb-16 flex flex-col md:flex-row justify-between items-start md:items-end gap-6 md:gap-8">
            <div class="anim-reveal">
                <span class="text-[#24B25D] font-black tracking-[0.2em] uppercase text-[10px] mb-2 md:mb-3 block">Fresh From The Farm</span>
                <h2 class="text-4xl md:text-6xl font-heading font-black text-gray-900 leading-none tracking-tighter">Our <span class="text-[#24B25D]">Products.</span></h2>
            </div>
            <div class="flex items-center gap-4 w-full md:w-auto justify-end">
                <div class="flex gap-2.5 md:gap-3">
                    <button onclick="document.getElementById('product-slider-container').scrollBy({left: -350, behavior: 'smooth'})" class="w-12 h-12 md:w-14 md:h-14 rounded-2xl bg-white border-2 border-gray-100 flex items-center justify-center text-gray-400 hover:border-black hover:text-black transition-all shadow-sm active:scale-90">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <button onclick="document.getElementById('product-slider-container').scrollBy({left: 350, behavior: 'smooth'})" class="w-12 h-12 md:w-14 md:h-14 rounded-2xl bg-black flex items-center justify-center text-[#24B25D] hover:bg-[#24B25D] hover:text-black transition-all shadow-xl shadow-[#24B25D]/20 active:scale-90">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>
            
            <!-- Constrained Product Slider Wrapper -->
            <div class="w-full relative overflow-hidden">
                <div id="product-slider-container" class="flex flex-row flex-nowrap w-full gap-4 overflow-x-auto hide-scrollbar scroll-smooth px-2 pb-12 snap-x mandatory">
                <?php 
                $delay = 0;
                $default_bg_colors = ['#E0F2FE', '#DCFCE7', '#FEF3C7', '#FEE2E2', '#F3E8FF', '#FFEDD5'];
                $i = 0;
                foreach ($featured as $p): 
                    $db_color = !empty($p['bg_color']) ? $p['bg_color'] : null;
                    $color_raw = $db_color ?: $default_bg_colors[$i % count($default_bg_colors)];
                    $card_bg = adjust_brightness($color_raw, -15);
                    $i++;
                    $delay += 100;              
                ?>
                <!-- "The Boutique Collective" Reference Card -->
                <div class="flex-none flex-shrink-0 w-[82vw] sm:w-[48%] md:w-[32%] lg:w-[24%] snap-start px-2 md:px-3 pb-8 h-full">
                    <!-- Outer Tinted Container (Alternating Brand Colors) -->
                    <a href="<?php echo product_url($p['slug']); ?>" class="block h-full group">
                        <div class="rounded-[2.5rem] p-2.5 md:p-3 transition-transform duration-500 group-hover:scale-[1.02] h-full flex flex-col anim-up shadow-sm border border-[#004F42]/5" style="background-color: <?php echo $color_raw; ?>; animation-delay: <?php echo $delay; ?>ms">
                            
                            <!-- Inner White Card -->
                            <div class="bg-white rounded-[2rem] p-4  flex flex-col flex-1 h-full shadow-sm">
                                
                                <!-- Product Image (Reference Corners) -->
                                <div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden mb-4 bg-gray-50/50">
                                    <img src="<?php echo get_product_image_url($p['image']); ?>" 
                                         onerror="this.src='<?php echo get_url('assets/images/placeholder.png'); ?>'; this.classList.add('p-6','object-contain');"
                                         loading="lazy"
                                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 <?php echo $p['stock'] <= 0 ? 'grayscale opacity-75' : ''; ?>">
                                    
                                    <!-- Premium Savings Badge -->
                                    <?php if(isset($p['original_price']) && $p['original_price'] > $p['price']): 
                                        $savings = round((($p['original_price'] - $p['price']) / $p['original_price']) * 100);
                                    ?>
                                        <div class="absolute top-4 left-4 bg-[#EDB02C] text-white text-[9px] font-black px-2.5 py-1 rounded-full shadow-lg border border-white/10 backdrop-blur-sm">
                                            -<?php echo $savings; ?>% OFF
                                        </div>
                                    <?php endif; ?>

                                    <!-- Stock Status Badge -->
                                    <?php if($p['stock'] <= 0): ?>
                                        <div class="absolute inset-0 bg-white/40 backdrop-blur-[2px] flex items-center justify-center z-10">
                                            <span class="bg-white text-black text-[10px] font-black px-4 py-2 rounded-full shadow-xl uppercase tracking-widest border border-gray-100">Out of Stock</span>
                                        </div>
                                    <?php endif; ?>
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
                                <div class="mb-5">
                                    <h3 class="text-xl font-black text-[#004F42] leading-tight mb-1 truncate-1 group-hover:text-[#24B25D] transition-colors"><?php echo $p['name']; ?></h3>
                                    <p class="text-gray-400 text-[10px] font-bold uppercase tracking-widest">
                                        <?php echo !empty($p['tagline']) ? $p['tagline'] : ''; ?>
                                    </p>
                                </div>

                                <!-- Interactive Price Strip (Reference Layout) -->
                                <div class="flex items-center justify-between mb-5 mt-auto">
                                    <div class="flex flex-col">
                                        <?php if(isset($p['original_price']) && $p['original_price'] > $p['price']): ?>
                                            <span class="text-[10px] text-gray-400 font-bold line-through">MRP <?php echo format_price($p['original_price']); ?></span>
                                        <?php endif; ?>
                                        <span class="text-3xl font-black text-black leading-none">
                                            <?php echo format_price($p['price']); ?>
                                        </span>
                                    </div>
                                    <!-- Cart Icon Pill -->
                                    <?php if($p['stock'] <= 0): ?>
                                        <button disabled class="w-12 h-12 bg-gray-100 text-gray-300 rounded-xl flex items-center justify-center cursor-not-allowed z-10" title="Out of stock">
                                            <i class="fas fa-ban text-sm"></i>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="event.preventDefault(); event.stopPropagation(); addToCart(<?php echo $p['id']; ?>, this)" class="w-11 h-11 bg-[#212121] text-white rounded-xl flex items-center justify-center hover:bg-[#24B25D] hover:scale-110 transition-all shadow-md active:scale-95 z-10">
                                            <i class="fas fa-shopping-cart text-sm"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <!-- "Buy Now" Action -->
                                <?php if($p['stock'] <= 0): ?>
                                    <button disabled 
                                        class="w-full bg-gray-100 text-gray-400 py-4 rounded-2xl font-black text-[18px] cursor-not-allowed z-10">
                                        OUT OF STOCK
                                    </button>
                                <?php else: ?>
                                    <button onclick="event.preventDefault(); event.stopPropagation(); quickBuy(<?php echo $p['id']; ?>, this)" 
                                        class="w-full bg-[#24B25D] hover:bg-[#004F42] text-white py-4 rounded-2xl font-black text-[18px] transition-all shadow-md active:scale-95 z-10">
                                        BUY NOW <i class="fas fa-bolt ml-1 group-hover/buy:animate-pulse"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
            
            <div class="text-center mt-16">
                <a href="<?php echo get_url('shop'); ?>" class="btn  rounded-xl hover:bg-[#f67e42] hover:text-white btn-outline px-12 py-4 text-lg border-2">View All Products</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

