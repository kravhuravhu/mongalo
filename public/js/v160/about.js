// ─── ABOUT PAGE ───
document.addEventListener('DOMContentLoaded', function() {
    const aboutEl = document.querySelector('.about');
    if (aboutEl) aboutEl.classList.add('js-enabled');

    // ─── TABS ───
    const tabs = document.querySelectorAll('.about__tab');
    const panes = document.querySelectorAll('.about__pane');

    function activateTab(tab) {
        const target = document.getElementById('aboutPane-' + tab.dataset.tab);
        if (!target) return;

        panes.forEach(function(pane) { pane.classList.remove('is-active'); });
        tabs.forEach(function(btn) {
            btn.classList.remove('is-active');
            btn.setAttribute('aria-selected', 'false');
        });
        target.classList.add('is-active');
        tab.classList.add('is-active');
        tab.setAttribute('aria-selected', 'true');

        setTimeout(initReveals, 30);
    }

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() { activateTab(tab); });
    });

    // ─── REVEAL ON SCROLL ───
    function initReveals() {
        const reveals = document.querySelectorAll('.about__reveal:not(.is-visible)');
        if (!reveals.length) return;

        const io = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        reveals.forEach(function(el) { io.observe(el); });
    }
    initReveals();

    // ─── MOVEMENTS SLIDESHOW ───
    const railLinks = document.querySelectorAll('.about__rail-link');
    const movements = document.querySelectorAll('.about__movement');

    function showMovement(targetId) {
        movements.forEach(function(m) {
            m.classList.toggle('is-current', m.id === targetId);
        });
        railLinks.forEach(function(link) {
            link.classList.toggle('is-active', link.getAttribute('data-movement') === targetId);
        });
    }

    if (railLinks.length && movements.length) {
        railLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                showMovement(link.getAttribute('data-movement'));
            });
        });
        showMovement(movements[0].id);
    }

    // ─── VIDEO OVERLAY ───
    document.querySelectorAll('.about__film-video').forEach(function(video) {
        const frame = video.parentElement;
        const overlay = frame.querySelector('.about__film-overlay');
        if (!overlay) return;

        overlay.addEventListener('click', function() {
            overlay.classList.add('is-hidden');
            const playPromise = video.play();
            if (playPromise && playPromise.catch) {
                playPromise.catch(function() { /* autoplay blocked — controls are still available */ });
            }
        });

        video.addEventListener('play', function() {
            overlay.classList.add('is-hidden');
        });
        video.addEventListener('pause', function() {
            if (!video.ended) overlay.classList.remove('is-hidden');
        });
        video.addEventListener('ended', function() {
            overlay.classList.remove('is-hidden');
        });
    });
});