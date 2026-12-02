// Files cannot be flashed back into an HTML file input by the server.
// Keep an account-scoped local copy; never save passwords or hidden security fields.
(async () => {
    const user = document.body.dataset.draftUser;
    if (!user || !window.indexedDB) return;
    const prefix = `caith:${user}:`;
    const expiry = 24 * 60 * 60 * 1000;
    let database;
    try {
        database = await new Promise((resolve, reject) => {
            const request = indexedDB.open('caith-form-drafts', 1);
            request.onupgradeneeded = () => request.result.createObjectStore('drafts', { keyPath: 'key' });
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    } catch { return; }

    function transaction(mode, operation) {
        return new Promise((resolve, reject) => {
            const tx = database.transaction('drafts', mode);
            let result;
            const request = operation(tx.objectStore('drafts'));
            request.onsuccess = () => { result = request.result; };
            tx.oncomplete = () => resolve(result);
            tx.onerror = () => reject(tx.error);
            tx.onabort = () => reject(tx.error);
        });
    }
    const remove = (key) => transaction('readwrite', store => store.delete(key));
    const all = await transaction('readonly', store => store.getAll());
    await Promise.all(all.filter(draft => Date.now() - draft.updated > expiry).map(draft => remove(draft.key)));
    const savedKey = document.body.dataset.savedFormDraft;
    if (savedKey?.startsWith(prefix)) await remove(savedKey);

    document.querySelectorAll('form').forEach((form) => {
        const path = new URL(form.getAttribute('action') || location.href, location.href).pathname;
        if (/\/(?:logout|salir)\/?$/.test(path)) {
            let leaving = false;
            form.addEventListener('submit', async (event) => {
                if (leaving) return;
                event.preventDefault();
                try {
                    const drafts = await transaction('readonly', store => store.getAll());
                    await Promise.all(drafts.filter(d => d.key.startsWith(prefix)).map(d => remove(d.key)));
                } finally { leaving = true; form.requestSubmit(event.submitter); }
            }, true);
        }
        if (!form.querySelector('input[type="file"]')) return;
        initialize(form, path).catch(() => {});
    });

    async function initialize(form, path) {
        let key = prefix + form.method.toLowerCase() + ':' + path;
        const hidden = document.createElement('input');
        hidden.type = 'hidden'; hidden.name = '_draft_key'; hidden.value = key;
        form.append(hidden);
        const status = document.createElement('div');
        status.className = 'form-draft-status';
        const message = document.createElement('span');
        message.setAttribute('role', 'status'); message.setAttribute('aria-live', 'polite');
        const discard = document.createElement('button');
        discard.type = 'button'; discard.textContent = 'Descartar borrador local';
        status.append(message, discard); form.prepend(status);
        function say(text) { if (message.textContent !== text) message.textContent = text; }
        say('Borrador local automático · caduca en 24 horas.');

        function controls() {
            return [...form.elements].filter(el => el.name && !el.disabled && !el.readOnly
                && (!['password', 'hidden', 'submit', 'button', 'reset'].includes(el.type) || el.name === 'editorial_layout'));
        }
        function snapshot() {
            return controls().map(el => ({
                name: el.name, type: el.type,
                value: el.type === 'file' ? [...el.files] : el.value,
                checked: el.checked,
                selected: el.multiple && el.options ? [...el.selectedOptions].map(o => o.value) : null,
            }));
        }
        let queue = Promise.resolve();
        let timer;
        let submitting = false;
        let preparing = false;
        let generation = 0;
        function save() {
            const fields = snapshot();
            const version = generation;
            const serverVersion = form.elements.namedItem('draft_version')?.value || null;
            queue = queue.catch(() => {}).then(async () => {
                if (version !== generation) return;
                await transaction('readwrite', store => store.put({ key, updated: Date.now(), fields, serverVersion }));
                const files = fields.filter(f => f.type === 'file').reduce((n, f) => n + f.value.length, 0);
                say(files ? 'Borrador guardado en este navegador, con los archivos adjuntos.' : 'Borrador guardado en este navegador.');
            });
            return queue;
        }
        form.addEventListener('caith:account-draft-saved', () => {
            const nextKey = prefix + form.method.toLowerCase() + ':' + new URL(form.getAttribute('action'), location.href).pathname;
            if (nextKey === key) { save().catch(() => {}); return; }
            const oldKey = key;
            generation++;
            key = nextKey; hidden.value = key;
            queue = queue.catch(() => {}).then(() => remove(oldKey));
            save().catch(() => {});
        });

        function restore(draft) {
            for (const field of draft.fields) {
                const matches = controls().filter(el => el.name === field.name && el.type === field.type);
                for (const el of matches) {
                    let changed = false;
                    if (el.type === 'file') {
                        if (!el.files.length && field.value.length) {
                            const transfer = new DataTransfer();
                            field.value.forEach(file => transfer.items.add(file));
                            el.files = transfer.files;
                            changed = true;
                        }
                    } else if (['checkbox', 'radio'].includes(el.type)) {
                        if (el.value === field.value && el.checked !== field.checked) { el.checked = field.checked; changed = true; }
                    } else if (field.selected) {
                        [...el.options].forEach(option => {
                            const selected = field.selected.includes(option.value);
                            if (option.selected !== selected) { option.selected = selected; changed = true; }
                        });
                    } else if (el.value !== field.value) { el.value = field.value; changed = true; }
                    if (!changed) continue;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            say('Recuperamos tu borrador local, incluidos los archivos. Puedes corregirlo y volver a enviar.');
        }
        const draft = await transaction('readonly', store => store.get(key));
        if (draft && Date.now() - draft.updated <= expiry) {
            const currentVersion = form.elements.namedItem('draft_version')?.value;
            if (draft.serverVersion && currentVersion && draft.serverVersion !== currentVersion) {
                say('Hay cambios locales de una versión anterior. La versión actual de tu cuenta se ha conservado.');
                const recover = document.createElement('button');
                recover.type = 'button'; recover.textContent = 'Recuperar mis cambios locales';
                recover.addEventListener('click', () => {
                    if (!confirm('¿Recuperar tus cambios locales sobre la versión actual de la cuenta?')) return;
                    restore(draft); recover.remove();
                });
                status.append(recover);
            } else restore(draft);
        }
        const autosave = () => {
            clearTimeout(timer);
            timer = setTimeout(() => save().catch(() => say('No pudimos guardar el borrador local. Mantén esta página abierta.')), 450);
        };
        form.addEventListener('input', autosave);
        form.addEventListener('change', autosave);
        discard.addEventListener('click', async () => {
            if (!window.confirm('¿Descartar el borrador local y volver a los datos guardados en el servidor?')) return;
            clearTimeout(timer); generation++;
            await queue.catch(() => {});
            await remove(key);
            location.reload();
        });
        form.addEventListener('submit', async (event) => {
            if (event.defaultPrevented) return;
            if (submitting) return;
            event.preventDefault();
            if (preparing) return;
            preparing = true;
            clearTimeout(timer);
            try { await save(); }
            catch { say('No pudimos guardar el borrador local. El formulario se enviará normalmente.'); }
            submitting = true;
            form.requestSubmit(event.submitter);
            submitting = false;
            preparing = false;
        }, true);
    }
})().catch(() => {});
