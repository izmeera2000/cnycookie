(() => {
    const hero = document.querySelector('.hero');
    const layers = hero?.querySelectorAll('[data-scroll-speed], [data-scroll-phase]');
    if (!hero || !layers?.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let frameRequested = false;

    const updateLayers = () => {
        const heroOffset = hero.getBoundingClientRect().top;

        layers.forEach((layer) => {
            if (layer.classList.contains('jar-cookie')) {
                const phase = window.scrollY * 0.045 + Number(layer.dataset.scrollPhase);
                const shake = Math.sin(phase);
                layer.style.setProperty('--scroll-shift-x', `${shake * 3}px`);
                layer.style.setProperty('--scroll-shift', `${Math.cos(phase) * 1.5}px`);
                layer.style.setProperty('--scroll-tilt', `${shake * 6}deg`);
                return;
            }

            const speed = Number(layer.dataset.scrollSpeed);
            const shift = Math.max(-32, Math.min(32, heroOffset * speed));
            layer.style.setProperty('--scroll-shift', `${shift}px`);
        });

        frameRequested = false;
    };

    const requestUpdate = () => {
        if (frameRequested) {
            return;
        }

        frameRequested = true;
        window.requestAnimationFrame(updateLayers);
    };

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate);
    updateLayers();
})();
