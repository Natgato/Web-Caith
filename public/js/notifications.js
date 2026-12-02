(() => {
    const center = document.querySelector('[data-notification-center]');
    if (!center) return;
    const bell = center.querySelector('summary');
    const badge = center.querySelector('[data-notification-count]');
    const list = center.querySelector('[data-notification-list]');
    const feedback = center.querySelector('[data-notification-feedback]');
    const readAll = center.querySelector('[data-notification-read-all]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const key = `caith-notifications-seen:${center.dataset.user}`;
    let feed = JSON.parse(center.dataset.initial);
    let refreshing = false;
    let stopped = false;
    let seen = feed.latest_id;
    let fingerprint = JSON.stringify(feed);
    try { const stored = sessionStorage.getItem(key); if (stored !== null && Number.isFinite(Number(stored))) seen = Number(stored); } catch {}
    const toasts = document.createElement('div');
    toasts.className = 'notification-toasts';
    toasts.setAttribute('role', 'log'); toasts.setAttribute('aria-live', 'polite'); toasts.setAttribute('aria-label', 'Avisos nuevos');
    document.body.append(toasts);

    function localUrl(value) {
        try { const url = new URL(value, location.href); return url.origin === location.origin ? url.href : null; }
        catch { return null; }
    }
    async function post(url, data = {}) {
        const target = localUrl(url);
        if (!target) throw new Error('Enlace inválido.');
        const response = await fetch(target, {
            method: 'POST', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(data),
        });
        if (!response.ok) throw new Error('No pudimos actualizar el estado de lectura. Inténtalo de nuevo.');
    }
    function toast(item) {
        const destination = localUrl(item.url);
        if (!destination) return;
        while (toasts.children.length >= 3) toasts.firstElementChild.remove();
        const card = document.createElement('article'); card.className = 'notification-toast';
        const link = document.createElement('a'); link.href = destination;
        link.dataset.readUrl = item.read_url;
        const title = document.createElement('strong'); title.textContent = item.title;
        const summary = document.createElement('p'); summary.textContent = item.summary;
        link.append(title, summary);
        const close = document.createElement('button'); close.type = 'button'; close.setAttribute('aria-label', 'Cerrar aviso');
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('width', '16'); svg.setAttribute('height', '16'); svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path'); path.setAttribute('d', 'M6 6l12 12M18 6L6 18'); svg.append(path); close.append(svg);
        card.append(link, close); toasts.append(card);
        let timer;
        const schedule = () => { clearTimeout(timer); timer = setTimeout(() => card.remove(), 10000); };
        close.addEventListener('click', () => { clearTimeout(timer); card.remove(); });
        card.addEventListener('mouseenter', () => clearTimeout(timer)); card.addEventListener('mouseleave', schedule);
        card.addEventListener('focusin', () => clearTimeout(timer));
        card.addEventListener('focusout', e => { if (!card.contains(e.relatedTarget)) schedule(); });
        schedule();
    }
    function newNotices(data) {
        data.items.filter(item => item.id > seen && !item.read).slice(0, 3).reverse().forEach(toast);
        seen = Math.max(seen, data.latest_id);
        try { sessionStorage.setItem(key, String(seen)); } catch {}
    }
    function render(data) {
        const activeId = document.activeElement?.closest('[data-notification-id]')?.dataset.notificationId;
        const rows = data.items.map(item => {
            const row = document.createElement('a'); row.className = `notification-row${item.read ? '' : ' is-unread'}`;
            row.href = localUrl(item.url) || '#'; row.dataset.notificationId = item.id; row.dataset.readUrl = item.read_url;
            const dot = document.createElement('span'); dot.className = 'notification-dot'; dot.setAttribute('aria-hidden', 'true');
            const copy = document.createElement('span');
            const title = document.createElement('strong'); title.textContent = item.title;
            const summary = document.createElement('span'); summary.textContent = item.summary;
            const time = document.createElement('time'); time.dateTime = item.created_at; time.textContent = item.date_label;
            copy.append(title, summary, time); row.append(dot, copy);
            if (!item.read) { const label = document.createElement('span'); label.className = 'sr-only'; label.textContent = 'Sin leer'; row.append(label); }
            return row;
        });
        if (!rows.length) { const empty = document.createElement('p'); empty.className = 'notification-empty'; empty.textContent = 'Estás al día. Aquí aparecerán los avisos de tu cuenta.'; rows.push(empty); }
        list.replaceChildren(...rows);
        if (activeId) [...list.querySelectorAll('[data-notification-id]')].find(el => el.dataset.notificationId === activeId)?.focus();
        badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
        badge.hidden = !data.unread_count;
        bell.setAttribute('aria-label', `Notificaciones: ${data.unread_count} sin leer`);
        readAll.disabled = !data.unread_count;
    }
    async function refresh() {
        if (refreshing || stopped) return;
        refreshing = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(center.dataset.feedUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
            if (!response.ok) {
                if ([401, 403, 419].includes(response.status)) stopped = true;
                throw new Error(stopped ? 'La sesión terminó. Vuelve a entrar para consultar tus avisos.' : 'No pudimos actualizar los avisos.');
            }
            const data = await response.json();
            if (Number(data.user_id) !== Number(center.dataset.user)) { stopped = true; throw new Error('La cuenta cambió. Actualiza la página.'); }
            if (JSON.stringify(data) !== fingerprint) { render(data); fingerprint = JSON.stringify(data); }
            newNotices(data); feed = data; feedback.textContent = '';
        } catch (error) { if (center.open) feedback.textContent = error.name === 'AbortError' ? 'La conexión está tardando. Puedes intentarlo de nuevo.' : error.message; }
        finally { refreshing = false; clearTimeout(timeout); }
    }
    readAll.hidden = false; readAll.disabled = !feed.unread_count;
    readAll.addEventListener('click', async () => {
        readAll.disabled = true;
        try {
            await post(center.dataset.readAllUrl, { through: feed.latest_id });
            while (refreshing) await new Promise(resolve => setTimeout(resolve, 50));
            await refresh();
        }
        catch (error) { feedback.textContent = error.message; }
        finally { readAll.disabled = !feed.unread_count; }
    });
    async function openNotice(event) {
        const link = event.target.closest('a[data-read-url]');
        if (!link) return;
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { post(link.dataset.readUrl).catch(() => {}); return; }
        event.preventDefault();
        const destination = localUrl(link.href);
        try { await post(link.dataset.readUrl); } catch { /* Reading a notification must not prevent opening its content. */ }
        if (destination) location.assign(destination);
    }
    list.addEventListener('click', openNotice); toasts.addEventListener('click', openNotice);
    center.addEventListener('toggle', () => {
        bell.setAttribute('aria-expanded', String(center.open));
        if (center.open) {
            const menu = document.querySelector('.menu-toggle');
            if (menu?.getAttribute('aria-expanded') === 'true') {
                document.querySelector('#main-nav').hidden = true;
                menu.setAttribute('aria-expanded', 'false'); menu.querySelector('[data-menu-label]').textContent = 'Menú';
            }
            refresh();
        }
    });
    document.addEventListener('click', event => { if (!center.contains(event.target)) center.open = false; });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && center.open) { event.preventDefault(); center.open = false; bell.focus(); } });
    setInterval(() => { if (!document.hidden) refresh(); }, 45000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    window.addEventListener('online', refresh);
    newNotices(feed);
})();
