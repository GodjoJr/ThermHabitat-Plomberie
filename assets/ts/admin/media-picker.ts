// Choisir une image existante ou en ajouter une, sans quitter le formulaire en cours.
type Chosen = { id: string; thumbnail: string; alt: string };

let dialog: HTMLDialogElement | null = null;
let picker: HTMLElement | null = null;
let timer = 0;

function getDialog(): HTMLDialogElement {
    if (dialog) return dialog;
    dialog = document.createElement('dialog');
    dialog.className = 'media-dialog';
    dialog.setAttribute('aria-label', 'Choisir une image');
    dialog.innerHTML = '<button type="button" class="btn btn-secondary media-close">Fermer</button><div data-media-body></div>';
    dialog.querySelector('.media-close')?.addEventListener('click', () => dialog?.close());
    dialog.addEventListener('close', () => picker?.querySelector<HTMLElement>('[data-media-open]')?.focus());
    dialog.addEventListener('submit', upload);
    dialog.addEventListener('input', search);
    dialog.addEventListener('click', (event) => {
        const button = (event.target as Element).closest<HTMLElement>('[data-media-choose]');
        if (button) choose({ id: button.dataset.mediaChoose ?? '', thumbnail: button.dataset.thumbnail ?? '', alt: button.dataset.alt ?? '' });
    });
    document.body.append(dialog);
    return dialog;
}

async function open(from: HTMLElement): Promise<void> {
    picker = from;
    const box = getDialog();
    const body = box.querySelector<HTMLElement>('[data-media-body]');
    if (!body) return;
    body.textContent = 'Chargement…';
    if (!box.open) box.showModal();
    try {
        const response = await fetch(from.dataset.url ?? '');
        if (!response.ok) throw new Error(String(response.status));
        body.innerHTML = await response.text();
    } catch {
        body.textContent = 'Les images n’ont pas pu être chargées. Fermez cette fenêtre et réessayez.';
    }
}

function choose(media: Chosen): void {
    if (!picker) return;
    if ('reload' in picker.dataset) {
        location.reload();
        return;
    }
    const input = picker.querySelector<HTMLInputElement>('input[type=hidden]');
    if (input) {
        input.value = media.id;
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    show(picker, media);
    dialog?.close();
}

function show(target: HTMLElement, media: Chosen | null): void {
    const image = target.querySelector<HTMLImageElement>('[data-media-preview]');
    if (image) {
        image.hidden = !media;
        image.src = media?.thumbnail ?? '';
        image.alt = media?.alt ?? '';
    }
    target.querySelector<HTMLElement>('[data-media-empty]')?.toggleAttribute('hidden', !!media);
    target.querySelector<HTMLElement>('[data-media-clear]')?.toggleAttribute('hidden', !media);
}

async function upload(event: SubmitEvent): Promise<void> {
    const form = event.target as HTMLFormElement;
    if (!form.matches('[data-media-upload]')) return;
    event.preventDefault();
    const button = form.querySelector<HTMLButtonElement>('button');
    const error = form.querySelector<HTMLElement>('.media-error');
    if (!button || !error) return;
    error.hidden = true;
    button.disabled = true;
    button.textContent = 'Envoi de la photo…';
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        const data = await response.json();
        if (response.ok) {
            choose({ id: String(data.id), thumbnail: data.thumbnail, alt: data.alt });
            return;
        }
        error.textContent = data.message;
    } catch {
        error.textContent = 'La photo n’a pas pu être envoyée. Vérifiez votre connexion et réessayez.';
    } finally {
        button.disabled = false;
        button.textContent = 'Ajouter cette image';
    }
    error.hidden = false;
}

function search(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (!input.matches('[data-media-search]')) return;
    clearTimeout(timer);
    timer = window.setTimeout(async () => {
        const response = await fetch(`${picker?.dataset.url}?q=${encodeURIComponent(input.value)}`);
        const results = dialog?.querySelector('[data-media-results]');
        if (response.ok && results) results.innerHTML = await response.text();
    }, 250);
}

document.addEventListener('click', (event) => {
    const button = (event.target as Element).closest?.<HTMLElement>('[data-media-open], [data-media-clear]');
    const target = button?.closest<HTMLElement>('[data-media-picker]');
    if (!button || !target) return;
    if ('mediaOpen' in button.dataset) {
        void open(target);
    } else {
        const input = target.querySelector<HTMLInputElement>('input[type=hidden]');
        if (input) input.value = '';
        show(target, null);
    }
});
