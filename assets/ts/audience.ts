// Compte les pages vues, les touches sur « Appeler » et les prix consultés. Sans cookie ni identifiant.
function count(action: string): void {
    navigator.sendBeacon?.('/mesure', new URLSearchParams({ action, page: location.pathname }));
}

export function startAudience(): void {
    if (document.querySelector('.preview')) return;
    count('vue');
    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a[href^="tel:"]')) count('appel');
    });
    const seen = new Set<string>();
    document.addEventListener('price:shown', (event) => {
        const { id } = (event as CustomEvent<{ id: string }>).detail;
        if (!seen.has(id)) {
            seen.add(id);
            count('estimation');
        }
    });
}
