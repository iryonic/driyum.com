    <?php if(!empty($trust_badges)): ?>
    <section class="py-7 md:py-9 border-y border-stone-200/70 relative overflow-hidden group/pledge" style="background-color: #FAF8F5; background-image: radial-gradient(rgba(0, 135, 90, 0.12) 1.2px, transparent 1.2px); background-size: 18px 18px;">
        <style>
            .pledge-marquee-wrapper {
                position: relative;
                width: 100%;
                overflow: hidden;
                mask-image: linear-gradient(to right, transparent 0%, black 50px, black calc(100% - 50px), transparent 100%);
                -webkit-mask-image: linear-gradient(to right, transparent 0%, black 50px, black calc(100% - 50px), transparent 100%);
                user-select: none;
            }
            .pledge-marquee-track {
                display: flex;
                align-items: center;
                gap: 3.5rem;
                width: max-content;
                will-change: transform;
                animation: pledge-scroll 32s linear infinite;
            }
            .pledge-marquee-wrapper:hover .pledge-marquee-track,
            .pledge-marquee-wrapper:focus-within .pledge-marquee-track {
                animation-play-state: paused;
            }
            @keyframes pledge-scroll {
                0% { transform: translate3d(0, 0, 0); }
                100% { transform: translate3d(-50%, 0, 0); }
            }
            @media (max-width: 640px) {
                .pledge-marquee-wrapper {
                    mask-image: linear-gradient(to right, transparent 0%, black 20px, black calc(100% - 20px), transparent 100%);
                    -webkit-mask-image: linear-gradient(to right, transparent 0%, black 20px, black calc(100% - 20px), transparent 100%);
                }
                .pledge-marquee-track {
                    gap: 2rem;
                    animation-duration: 24s;
                }
            }
            @media (prefers-reduced-motion: reduce) {
                .pledge-marquee-track {
                    animation: none;
                    overflow-x: auto;
                }
            }
        </style>

        <div class="pledge-marquee-wrapper py-1">
            <div class="pledge-marquee-track">
                <!-- Original Set -->
                <?php foreach($trust_badges as $badge): ?>
                <div class="flex flex-col items-center justify-center text-center shrink-0 w-[140px] sm:w-[170px] md:w-[190px] cursor-default group">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 md:w-18 md:h-18 flex items-center justify-center mb-2.5 sm:mb-3 group-hover:scale-108 transition-transform duration-300">
                        <?php echo render_trust_badge_icon($badge['icon'], 'w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16'); ?>
                    </div>
                    <div class="flex flex-col items-center text-center justify-center">
                        <span class="text-[11px] sm:text-xs md:text-[13px] font-black uppercase text-[#1C1917] tracking-wider leading-tight group-hover:text-[#00875A] transition-colors">
                            <?php echo htmlspecialchars($badge['title']); ?>
                        </span>
                        <?php if(!empty($badge['subtitle'])): ?>
                        <span class="text-[11px] sm:text-xs md:text-[13px] font-black uppercase text-[#1C1917] tracking-wider leading-tight mt-0.5 group-hover:text-[#00875A] transition-colors">
                            <?php echo htmlspecialchars($badge['subtitle']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Duplicate Loop for Infinite Ticker -->
                <?php foreach($trust_badges as $badge): ?>
                <div class="flex flex-col items-center justify-center text-center shrink-0 w-[140px] sm:w-[170px] md:w-[190px] cursor-default group" aria-hidden="true">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 md:w-18 md:h-18 flex items-center justify-center mb-2.5 sm:mb-3 group-hover:scale-108 transition-transform duration-300">
                        <?php echo render_trust_badge_icon($badge['icon'], 'w-12 h-12 sm:w-14 sm:h-14 md:w-16 md:h-16'); ?>
                    </div>
                    <div class="flex flex-col items-center text-center justify-center">
                        <span class="text-[11px] sm:text-xs md:text-[13px] font-black uppercase text-[#1C1917] tracking-wider leading-tight group-hover:text-[#00875A] transition-colors">
                            <?php echo htmlspecialchars($badge['title']); ?>
                        </span>
                        <?php if(!empty($badge['subtitle'])): ?>
                        <span class="text-[11px] sm:text-xs md:text-[13px] font-black uppercase text-[#1C1917] tracking-wider leading-tight mt-0.5 group-hover:text-[#00875A] transition-colors">
                            <?php echo htmlspecialchars($badge['subtitle']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

