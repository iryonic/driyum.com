    <!-- THE DRIYUM DIFFERENCE (Full Width Direct Comparison) -->
    <section class="h-auto md:h-[50vh] lg:h-screen bg-white w-full relative overflow-hidden flex flex-col justify-center p-0 m-0">
        <!-- Full Width Comparison Grid (Breakout for perfect edge-to-edge) -->
        <div class="flex flex-col md:flex-row gap-0 w-screen relative left-1/2 -translate-x-1/2 h-full md:h-full shadow-2xl border-y border-gray-100/50 bg-black overflow-hidden" id="comparison-trigger">
            
            <!-- Pillar: The "Oily" Junk Choice -->
            <div class="w-full md:w-1/2 relative group overflow-hidden bg-gray-100 flex flex-col py-16 md:py-8 will-change-transform" id="junk-pillar">
                <!-- Junk Snacking Background -->
                <div class="absolute inset-0 z-0">
                    <img src="<?php echo get_url('assets/images/unhealthy_junk.png'); ?>" alt="Unhealthy Junk Snacking" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-[10000ms] grayscale-40">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/95 via-black/40 to-transparent"></div>
                </div>
                <!-- Simple Language Content -->
                <div class="relative z-10 p-10 md:p-24 flex flex-col h-full text-white">
                        <div class="flex items-center gap-4 mb-10">
                            <div class="w-12 h-12 rounded-2xl bg-red-500/20 backdrop-blur-md flex items-center justify-center text-red-400 border border-red-500/20">
                                <i class="fas fa-burger text-xl"></i>
                            </div>
                            <h3 class="text-2xl font-black uppercase tracking-widest text-white/80">Oily Junk</h3>
                        </div>

                        <ul class="space-y-8 mb-12">
                            <li class="flex items-start gap-4">
                                <div class="mt-1 w-6 h-6 rounded-full bg-red-500 flex items-center justify-center shrink-0 shadow-lg shadow-red-500/30">
                                    <i class="fas fa-times text-white text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">Fried in Oil</p>
                                    <p class="text-white/60 text-sm font-bold leading-relaxed">Most snacks are deep-fried and greasy.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <div class="mt-1 w-6 h-6 rounded-full bg-red-500 flex items-center justify-center shrink-0 shadow-lg shadow-red-500/30">
                                    <i class="fas fa-times text-white text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">Added Chemicals</p>
                                    <p class="text-white/60 text-sm font-bold leading-relaxed">Made with powders and fake colors.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <div class="mt-1 w-6 h-6 rounded-full bg-red-500 flex items-center justify-center shrink-0 shadow-lg shadow-red-500/30">
                                    <i class="fas fa-times text-white text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">Too Much Salt/Sugar</p>
                                    <p class="text-white/60 text-sm font-bold leading-relaxed">Added sugar and syrups make you heavy.</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Pillar: The Driyum Choice -->
                <div class="w-full md:w-1/2 relative group overflow-hidden bg-[#002A23] flex flex-col py-16 md:py-8 will-change-transform" id="driyum-pillar">
                    <!-- Healthy Driyum Background (User Provided Image) -->
                    <div class="absolute inset-0 z-0">
                        <img src="<?php echo get_url('assets/images/driyumchoice.jpeg'); ?>" alt="Healthy Driyum Choice" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-[10000ms]">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#002A23]/95 via-[#002A23]/60 to-transparent"></div>
                    </div>

                    <!-- Simple Language Content -->
                    <div class="relative z-10 p-10 md:p-24 flex flex-col h-full text-white">
                        <div class="flex items-center gap-4 mb-10">
                            <div class="w-12 h-12 rounded-2xl bg-[#24B25D] flex items-center justify-center text-[#002A23] shadow-lg shadow-[#24B25D]/30 border-2 border-white/10">
                                <i class="fas fa-leaf text-xl text-[#002A23] font-black"></i>
                            </div>
                            <h3 class=" font-black uppercase tracking-widest text-[#24B25D]"><img src="./assets/images/logo.png" alt="" class="w-32 "></h3>
                        </div>

                        <ul class="space-y-8 mb-12">
                            <li class="flex items-start gap-4 transform transition-transform hover:translate-x-1 duration-300">
                                <div class="mt-1 w-6 h-6 rounded-full bg-[#19DC7E] flex items-center justify-center shrink-0 shadow-lg shadow-[#19DC7E]/40">
                                    <i class="fas fa-check text-[#002A23] text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">No Oil</p>
                                    <p class="text-[#19DC7E]/80 text-sm font-bold leading-relaxed">Not fried. No grease. Only dry fruits.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4 transform transition-transform hover:translate-x-1 duration-300">
                                <div class="mt-1 w-6 h-6 rounded-full bg-[#19DC7E] flex items-center justify-center shrink-0 shadow-lg shadow-[#19DC7E]/40">
                                    <i class="fas fa-check text-[#002A23] text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">Pure Raw Nature</p>
                                    <p class="text-[#19DC7E]/80 text-sm font-bold leading-relaxed">No chemicals. Pure fruits from the farm.</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4 transform transition-transform hover:translate-x-1 duration-300">
                                <div class="mt-1 w-6 h-6 rounded-full bg-[#19DC7E] flex items-center justify-center shrink-0 shadow-lg shadow-[#19DC7E]/40">
                                    <i class="fas fa-check text-[#002A23] text-[10px] font-black"></i>
                                </div>
                                <div>
                                    <p class="font-black text-white text-lg leading-none mb-1">Natural Sweetness</p>
                                    <p class="text-[#19DC7E]/80 text-sm font-bold leading-relaxed">Energy from nature that keeps you active.</p>
                                </div>
                            </li>
                        </ul>

                        <!-- Trust Statement -->
                        <div class="mt-auto pt-10 border-t border-white/10 flex items-center justify-between">
                            <span class="text-[9px] font-black uppercase tracking-[0.2em] text-[#24B25D]">The Better Choice</span>
                            <div class="flex items-center gap-3">
                                <div class="h-1.5 w-1.5 rounded-full bg-[#24B25D] animate-pulse"></div>
                                <span class="text-[9px] font-black text-white/40 uppercase">Healthy Everyday</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- GSAP Comparison Animation Engine -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof gsap === 'undefined') {
                console.warn('GSAP not loaded. Animation fallback to static.');
                return;
            }
            
            gsap.registerPlugin(ScrollTrigger);
            
            const trigger = document.getElementById('comparison-trigger');
            if(!trigger) return;

            // Set Initial States - offset more aggressively to ensure clean entry
            gsap.set("#junk-pillar", { xPercent: -100, opacity: 0 });
            gsap.set("#driyum-pillar", { xPercent: 100, opacity: 0 });

            // Pillar Smooth Expansion Timeline
            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: trigger,
                    start: "top 100%", 
                    end: "top 10%",   // Finish even earlier for maximum impact
                    scrub: 0.4,       // Very responsive
                    toggleActions: "play none none reverse"
                }
            });

            tl.to("#junk-pillar", { xPercent: 0, opacity: 1, ease: "power2.out" }, 0)
              .to("#driyum-pillar", { xPercent: 0, opacity: 1, ease: "power2.out" }, 0);
        });
    </script>

