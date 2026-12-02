(() => {
    const state = document.querySelector('[data-account-autosave]');
    if (!state) return;
    const form = state.closest('form');
    const message = state.querySelector('[data-autosave-status]');
    const retry = state.querySelector('[data-autosave-retry]');
    const token = form.elements.namedItem('client_draft_id');
    const version = form.elements.namedItem('draft_version');
    const tokenKey = `caith-account-draft:${document.body.dataset.draftUser}:${location.pathname}`;
    if (state.dataset.new === '1') {
        try {
            token.value = sessionStorage.getItem(tokenKey) || token.value;
            sessionStorage.setItem(tokenKey, token.value);
        } catch { /* Server-side ownership still applies when session storage is unavailable. */ }
    }
    let revision = 0;
    let savedRevision = 0;
    let timer;
    let active = null;
    let uploadedPhoto = null;
    let stopping = false;
    let paused = false;
    const dirty = () => revision !== savedRevision;

    function announce(text, failed = false) {
        message.textContent = text;
        retry.hidden = !failed;
    }
    function meaningful() {
        return state.dataset.new !== '1' || ['title', 'public_name', 'body'].some(name => form.elements.namedItem(name).value.trim())
            || (form.elements.namedItem('editorial_layout') && (()=>{const doc=JSON.parse(form.elements.namedItem('editorial_layout').value);return doc.images.length||doc.subtitle||(doc.sections||[]).some(s=>s.title||s.body);})())
            || form.elements.namedItem('photo')?.files.length;
    }
    async function flush() {
        clearTimeout(timer);
        if (active) {
            await active;
            if (dirty() && !paused && retry.hidden && !stopping) return flush();
            return !dirty();
        }
        if (!dirty() || !meaningful() || paused || stopping) return !dirty();
        active = save();
        try { return await active; }
        finally {
            active = null;
            if (dirty() && !paused && retry.hidden && !stopping) schedule();
        }
    }
    async function save() {
        const sentRevision = revision;
        const data = new FormData(form);
        const photo = form.elements.namedItem('photo')?.files[0];
        if (!photo || photo === uploadedPhoto) data.delete('photo');
        data.set('action', 'draft');
        data.delete('_draft_key');
        announce('Guardando borrador en tu cuenta…');
        try {
            const response = await fetch(state.dataset.url, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                keepalive: !data.has('photo'),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                paused = [401, 403, 404, 409, 419].includes(response.status);
                const error = Object.values(result.errors || {}).flat()[0];
                throw new Error(error || result.message || 'No se pudo conectar con el servidor.');
            }
            version.value = result.version;
            form.setAttribute('action', result.save_url);
            state.dataset.url = result.autosave_url;
            state.dataset.new = '0';
            const photoLink = form.querySelector('[data-autosave-photo]');
            if (photoLink) {
                photoLink.hidden = !result.photo_url;
                if (result.photo_url) photoLink.querySelector('a').href = result.photo_url;
            }
            if (data.has('photo')) {
                uploadedPhoto = photo;
                const input = form.elements.namedItem('photo');
                if (input.files[0] === photo) input.value = '';
            }
            savedRevision = sentRevision;
            try { sessionStorage.removeItem(tokenKey); } catch {}
            history.replaceState(history.state, '', result.editor_url);
            form.dispatchEvent(new CustomEvent('caith:account-draft-saved', { detail: { photoUrl: result.photo_url } }));
            const time = new Date(result.saved_at).toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' });
            announce(dirty() ? 'Hay cambios nuevos por guardar…' : `Guardado en tu cuenta a las ${time}. Puedes retomarlo en Mis publicaciones.`);
            return true;
        } catch (error) {
            announce(`No se guardaron los últimos cambios: ${error.message}${paused ? ' Vuelve a abrir el editor para continuar.' : ''}`, !paused);
            return false;
        }
    }
    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(flush, 2500);
    }
    function changed(event) {
        if ((event.target.type === 'hidden' && event.target.name !== 'editorial_layout') || ['allow_text', 'allow_image'].includes(event.target.name)) return;
        revision++;
        form.dataset.accountSubmitReady = '';
        if (stopping || paused) return;
        announce('Cambios pendientes de guardar…');
        schedule();
    }
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    retry.addEventListener('click', flush);
    form.addEventListener('submit', async (event) => {
        if (event.defaultPrevented || form.dataset.accountSubmitReady === '1') return;
        event.preventDefault();
        stopping = true;
        clearTimeout(timer);
        await (active || Promise.resolve());
        await new Promise(resolve => setTimeout(resolve, 0));
        form.dataset.accountSubmitReady = '1';
        form.requestSubmit(event.submitter);
    }, true);
    const back = document.querySelector('.community-workspace > a');
    back?.addEventListener('click', async (event) => {
        if (!dirty() && !active) return;
        event.preventDefault();
        if (await flush()) location.assign(back.href);
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && dirty() && !stopping) flush();
    });
    window.addEventListener('beforeunload', (event) => {
        if ((dirty() || active) && !stopping) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pageshow', () => {
        stopping = false; form.dataset.accountSubmitReady = '';
    });
})();
