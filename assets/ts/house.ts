// Toucher une pièce choisit le métier. La liste voisine fait la même chose au clavier.
export function selectTrade(slug: string): void {
    document.querySelectorAll<SVGElement>('.room').forEach((room) => room.classList.toggle('on', room.dataset.trade === slug));
    document.querySelectorAll<HTMLButtonElement>('[data-picker] button').forEach((button) => {
        const active = button.dataset.trade === slug;
        button.setAttribute('aria-pressed', String(active));
        const cta = document.querySelector('[data-picker-button]');
        if (active && cta) cta.textContent = button.dataset.button ?? cta.textContent;
    });
    document.dispatchEvent(new CustomEvent('trade:selected', { detail: { slug } }));
}

export function startHouse(): void {
    document.querySelectorAll<HTMLAnchorElement>('[data-picker] a').forEach((link) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.innerHTML = link.innerHTML;
        button.dataset.trade = link.dataset.trade;
        button.dataset.button = link.dataset.button;
        button.addEventListener('click', () => selectTrade(button.dataset.trade ?? ''));
        link.replaceWith(button);
    });
    document.querySelectorAll<SVGElement>('.room[data-trade]').forEach((room) => room.addEventListener('click', () => selectTrade(room.dataset.trade ?? '')));
    document.querySelectorAll<HTMLElement>('[data-pick]').forEach((link) => link.addEventListener('click', () => selectTrade(link.dataset.pick ?? '')));
    const first = document.querySelector<HTMLButtonElement>('[data-picker] button');
    if (first) selectTrade(first.dataset.trade ?? '');
}
