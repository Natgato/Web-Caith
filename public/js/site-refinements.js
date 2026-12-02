(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const header = document.querySelector('.editorial-masthead');
    if (header && 'ResizeObserver' in window) {
        new ResizeObserver(() => {
            document.documentElement.style.setProperty('--site-header-height', `${header.offsetHeight}px`);
        }).observe(header);
    }

    // Keep content visible by default; animate only elements entering the viewport.
    if ('IntersectionObserver' in window) {
        const entrances = new IntersectionObserver(entries => entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            if (!reduced.matches) entry.target.animate(
                [{ opacity: .65, transform: 'translateY(16px)' }, { opacity: 1, transform: 'none' }],
                { duration: 550, easing: 'cubic-bezier(.22,1,.36,1)' }
            );
            entrances.unobserve(entry.target);
        }), { threshold: .12 });
        document.querySelectorAll('main .chronicle-collage, main .inside-history-event article, main .inside-gallery figure, main .home-press-item, main .inside-opening').forEach(el => entrances.observe(el));
    }

    const links = [...document.querySelectorAll('.inside-jump a[href^="#hito-"]')];
    const targets = links.map(link => document.getElementById(link.hash.slice(1))).filter(Boolean);
    const activate = id => links.forEach(link => {
        if (link.hash === `#${id}`) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    });
    if (targets.length) {
        let scheduled = false;
        const track = () => {
            scheduled = false;
            const headerHeight = header?.offsetHeight || 110;
            const edge = headerHeight + Math.max(100, (innerHeight - headerHeight) * .35);
            const passed = targets.filter(target => target.getBoundingClientRect().top <= edge);
            const atBottom = scrollY + innerHeight >= document.documentElement.scrollHeight - 4;
            activate((atBottom ? targets.at(-1) : passed.at(-1) || targets[0]).id);
        };
        window.addEventListener('scroll', () => {
            if (!scheduled) { scheduled = true; requestAnimationFrame(track); }
        }, { passive: true });
        links.forEach(link => link.addEventListener('click', () => activate(link.hash.slice(1))));
        track();
    }

    const notice = document.querySelector('[data-cookie-notice]');
    if (notice) {
        const key = 'caith-storage-notice-v1';
        let returnFocus;
        let dismissed = false;
        try { dismissed = localStorage.getItem(key) === 'seen'; } catch (_) { /* Storage may be disabled. */ }
        notice.hidden = dismissed;
        document.querySelectorAll('[data-cookie-open]').forEach(button => {
            button.hidden = false;
            button.addEventListener('click', () => {
                returnFocus = button;
                notice.hidden = false;
                notice.querySelector('[data-cookie-dismiss]').focus({ preventScroll: true });
            });
        });
        notice.querySelector('[data-cookie-dismiss]').addEventListener('click', () => {
            notice.hidden = true;
            try { localStorage.setItem(key, 'seen'); } catch (_) { /* Dismissal still works for this page. */ }
            returnFocus?.focus({ preventScroll: true });
        });
    }
})();
