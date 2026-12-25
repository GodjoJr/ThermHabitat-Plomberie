// Envoi de la demande sans recharger la page. En cas d'échec, la saisie reste en place.
export function startQuoteForm(): void {
    document.querySelectorAll<HTMLFormElement>('[data-quote-form]').forEach((form) => form.addEventListener('submit', (event) => {
        event.preventDefault();
        void send(form);
    }));
}

async function send(form: HTMLFormElement): Promise<void> {
    const button = form.querySelector<HTMLButtonElement>('button.btn');
    const status = form.querySelector<HTMLElement>('[data-status]');
    if (!button || !status || button.disabled) return;
    button.disabled = true;
    button.textContent = 'Envoi en cours…';
    status.hidden = true;
    clearErrors(form);
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = (await response.json()) as { message?: string; errors?: Record<string, string> };
        if (response.ok) {
            done(form, data.message ?? '');
            return;
        }
        if (data.errors) showErrors(form, data.errors);
        say(status, data.message ?? data.errors?.form ?? 'Vérifiez les champs signalés.');
        if (!data.errors || data.errors.form) status.scrollIntoView({ block: 'center' });
    } catch {
        say(status, 'Votre demande n’a pas pu être envoyée. Réessayez ou appelez-nous directement.');
        status.scrollIntoView({ block: 'center' });
    } finally {
        button.disabled = false;
        button.textContent = 'Envoyer ma demande';
    }
}

function done(form: HTMLFormElement, message: string): void {
    const box = document.createElement('div');
    box.className = 'form-status ok';
    box.tabIndex = -1;
    box.setAttribute('role', 'status');
    box.textContent = message;
    form.replaceWith(box);
    box.focus();
}

function say(status: HTMLElement, message: string): void {
    status.textContent = message;
    status.hidden = false;
}

function clearErrors(form: HTMLFormElement): void {
    form.querySelectorAll('[aria-invalid]').forEach((field) => field.removeAttribute('aria-invalid'));
    form.querySelectorAll<HTMLElement>('.field-error').forEach((error) => { error.hidden = true; });
}

function showErrors(form: HTMLFormElement, errors: Record<string, string>): void {
    let first: HTMLElement | null = null;
    for (const field of form.querySelectorAll<HTMLElement>('[data-field]')) {
        const message = errors[field.dataset.field ?? ''];
        const input = field.querySelector<HTMLElement>('input, select, textarea');
        const error = field.querySelector<HTMLElement>('.field-error');
        if (!message || !input || !error) continue;
        input.setAttribute('aria-invalid', 'true');
        error.textContent = message;
        error.hidden = false;
        first ??= input;
    }
    first?.focus();
}
