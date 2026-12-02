(() => {
    const menuButton = document.querySelector('.menu-toggle');
    const nav = document.querySelector('#main-nav');
    const mobile = window.matchMedia('(max-width: 960px)');
    const setMenu = (open) => {
        nav.hidden = mobile.matches && !open;
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.querySelector('[data-menu-label]').textContent = open ? 'Cerrar' : 'Menú';
    };
    const syncMenu = () => { menuButton.hidden = !mobile.matches; setMenu(false); };
    syncMenu();
    mobile.addEventListener('change', syncMenu);
    menuButton.addEventListener('click', () => setMenu(menuButton.getAttribute('aria-expanded') !== 'true'));
    nav.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && menuButton.getAttribute('aria-expanded') === 'true') { setMenu(false); menuButton.focus(); }
    });

    const adaptiveHeader = document.querySelector('.editorial-masthead');
    if (adaptiveHeader) {
        let frame = 0;
        let lastSurface = null;
        const updateHeader = () => {
            frame = 0;
            if (menuButton.getAttribute('aria-expanded') === 'true' || adaptiveHeader.querySelector('.notification-center[open]')) return;
            if (window.scrollY < 8) { adaptiveHeader.classList.remove('is-wine'); lastSurface = null; return; }
            const y = Math.min(innerHeight - 1, adaptiveHeader.getBoundingClientRect().bottom + 16);
            const beneath = document.elementFromPoint(innerWidth / 2, y);
            if (!beneath || adaptiveHeader.contains(beneath)) return;
            const surface = beneath.closest('[data-header-tone], section, article, footer, main') || beneath;
            if (surface === lastSurface) return;
            lastSurface = surface;
            let element = surface;
            let dark = false;
            while (element) {
                if (element.dataset.headerTone) { dark = element.dataset.headerTone === 'dark'; break; }
                const color = getComputedStyle(element).backgroundColor.match(/[\d.]+/g)?.map(Number);
                if (color && color.length >= 3 && (color[3] ?? 1) > .6) {
                    dark = (.2126 * color[0] + .7152 * color[1] + .0722 * color[2]) / 255 < .45;
                    break;
                }
                element = element.parentElement;
            }
            adaptiveHeader.classList.toggle('is-wine', !dark);
        };
        const scheduleUpdate = () => {
            if (!frame) frame = window.requestAnimationFrame(updateHeader);
        };
        const sizeObserver = new ResizeObserver(scheduleUpdate);
        sizeObserver.observe(adaptiveHeader);
        window.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('resize', () => { lastSurface = null; scheduleUpdate(); });
        window.addEventListener('pageshow', scheduleUpdate);
        adaptiveHeader.querySelector('.notification-center')?.addEventListener('toggle', scheduleUpdate);
        updateHeader();
    }

    const controls = document.querySelector('.history-controls');
    const years = [...document.querySelectorAll('[data-year]')];
    const stories = [...document.querySelectorAll('[data-history]')];
    const selectYear = (year) => {
        years.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.year === year)));
        stories.forEach((story) => { const selected = story.dataset.history === year; story.hidden = !selected; story.classList.toggle('is-selected', selected); });
    };
    if (!controls || !years.length) return;
    controls.hidden = false;
    const fromHash = stories.find((story) => '#'+story.id === window.location.hash);
    selectYear(fromHash ? fromHash.dataset.history : years[0].dataset.year);
    years.forEach((button, index) => {
        button.addEventListener('click', () => selectYear(button.dataset.year));
        button.addEventListener('keydown', (event) => {
            if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? years.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + years.length) % years.length;
            years[next].focus(); selectYear(years[next].dataset.year);
        });
    });
})();
