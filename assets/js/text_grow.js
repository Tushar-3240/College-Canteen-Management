/**
 * SYLLABUS — Experiment 2: Text Growing
 *
 * The lab experiment grows a piece of text step by step using setInterval()
 * and then shrinks it again. Here we use the same idea, kept subtle:
 * the promo line in the hero starts small and grows to its normal size,
 * one step every 30 ms. The full grow-then-shrink version is in
 * Lab Demonstrations (Stage 8).
 */
(function textGrow() {
    const el = document.querySelector('[data-text-grow]');
    if (!el) return;

    // Skip the effect for users who turned on "reduce motion".
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const targetSize = parseFloat(getComputedStyle(el).fontSize);  // e.g. 14px from CSS
    let size = 4;                                                   // start tiny
    const step = 0.5;                                               // px per tick

    el.style.fontSize = size + 'px';
    el.style.opacity = '0.2';

    const timer = setInterval(() => {
        size += step;
        el.style.fontSize = size + 'px';
        el.style.opacity = String(Math.min(1, size / targetSize));

        if (size >= targetSize) {          // reached normal size → stop growing
            el.style.fontSize = targetSize + 'px';
            el.style.opacity = '1';
            clearInterval(timer);
        }
    }, 30);
})();
