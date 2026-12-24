    <!-- THE CRAFT JOURNEY (Immersive Discovery Boards) -->
    <section class="bg-black relative overflow-hidden" id="craft-journey-trigger">
        
        <!-- Step 1: Selection (Full Billboard) -->
        <div class="relative w-full h-[60vh]  md:h-[40vh ] flex items-center overflow-hidden border-b border-white/5 craft-board" id="craft-step-1">
            <div class="absolute inset-0 z-0 bg-black">
                <img src="<?php echo get_url('assets/images/craft_selection.png'); ?>" alt="Selection" class="w-full h-full object-cover opacity-60 scale-110 craft-img">
                <div class="absolute inset-0 bg-gradient-to-r from-black via-black/40 to-transparent"></div>
            </div>
            <div class="container mx-auto px-6 md:px-24 relative z-10">
                <div class="max-w-2xl craft-content opacity-0 transform translate-x-[-50px]">
                    <span class="text-[#24B25D] font-black tracking-[0.3em] uppercase text-xs mb-4 block">Stage 01</span>
                    <h2 class="text-5xl md:text-8xl font-heading font-black text-white leading-none tracking-tighter mb-8 uppercase">Nature's <br><span class="text-[#24B25D]">Best.</span></h2>
                    <p class="text-white/60 font-bold text-lg md:text-xl leading-relaxed">We select only the ripest, hand-picked fruits from our partner orchards in Kashmir. Each piece is inspected for the Driyum standard of vibrant color and natural peak sweetness.</p>
                </div>
            </div>
        </div>

        <!-- Step 2: Precision Dehydration (Full Billboard) -->
        <div class="relative w-full h-[60vh]  md:h-[40vh ] flex items-center overflow-hidden border-b border-white/5 craft-board" id="craft-step-2">
            <div class="absolute inset-0 z-0 bg-black">
                <img src="<?php echo get_url('assets/images/craft_dehydration.png'); ?>" alt="Dehydration" class="w-full h-full object-cover opacity-60 scale-110 craft-img">
                <div class="absolute inset-0 bg-gradient-to-l from-black via-black/40 to-transparent"></div>
            </div>
            <div class="container mx-auto px-6 md:px-24 flex justify-end relative z-10">
                <div class="max-w-2xl text-right craft-content opacity-0 transform translate-x-[50px]">
                    <span class="text-[#24B25D] font-black tracking-[0.3em] uppercase text-xs mb-4 block">Stage 02</span>
                    <h2 class="text-5xl md:text-8xl font-heading font-black text-white leading-none tracking-tighter mb-8 uppercase">Slow <br><span class="text-[#24B25D]">Dehydrate.</span></h2>
                    <p class="text-white/60 font-bold text-lg md:text-xl leading-relaxed">No frying. No oils. Our precision dehydration uses gentle heat to remove moisture while keeping 100% of the fiber and natural nutrients locked deep inside the fruit.</p>
                </div>
            </div>
        </div>

        <!-- Step 3: Boutique Packing (Full Billboard) -->
        <div class="relative w-full h-[60vh]  md:h-[40vh ] flex items-center overflow-hidden craft-board" id="craft-step-3">
            <div class="absolute inset-0 z-0 bg-black">
                <img src="<?php echo get_url('assets/images/craft_packing.png'); ?>" alt="Packing" class="w-full h-full object-cover opacity-70 scale-110 craft-img">
                <div class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent"></div>
            </div>
            <div class="container mx-auto px-6 md:px-24 relative z-10">
                <div class="max-w-2xl craft-content opacity-0 transform translate-y-[50px]">
                    <span class="text-[#24B25D] font-black tracking-[0.3em] uppercase text-xs mb-4 block">Stage 03</span>
                    <h2 class="text-5xl md:text-8xl font-heading font-black text-white leading-none tracking-tighter mb-8 uppercase">Purely <br><span class="text-[#24B25D]">Packed.</span></h2>
                    <p class="text-white/60 font-bold text-lg md:text-xl leading-relaxed">Sealed in clean-room environments. Our boutique packing ensures that every crunch reaches you as fresh as the day it was harvested. Pure fruit. Zero additives.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- GSAP Craft Journey Animation Engine -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
             if (typeof gsap === 'undefined') return;

             const boards = document.querySelectorAll('.craft-board');
             
             boards.forEach((board, i) => {
                 const content = board.querySelector('.craft-content');
                 const img = board.querySelector('.craft-img');
                 if(!content || !img) return;

                 // Dynamic Move Vectors
                 let xDir = i % 2 === 0 ? -80 : 80;
                 let yDir = (i === 2) ? 60 : 0;

                 // Set Initial State
                 gsap.set(content, { opacity: 0, x: xDir, y: yDir });

                 // Content Reveal with early finish
                 gsap.to(content, {
                    opacity: 1,
                    x: 0,
                    y: 0,
                    ease: "power2.out",
                    scrollTrigger: {
                        trigger: board,
                        start: "top 90%",
                        end: "top 45%", // Finish earlier so user sees the text clearly
                        scrub: 0.4
                    }
                 });

                 // High Performance Image Scaling - purely parallax
                 gsap.fromTo(img,
                    { scale: 1.12, rotation: 1 },
                    { 
                        scale: 1, 
                        rotation: 0, 
                        ease: "none",
                        scrollTrigger: {
                            trigger: board,
                            start: "top bottom",
                            end: "bottom top",
                            scrub: true
                        }
                    }
                 );
             });
        });
    </script>

