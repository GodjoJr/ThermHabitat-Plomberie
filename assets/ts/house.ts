// Toucher une pièce choisit le métier. La liste voisine fait la même chose au clavier.
/** `quiet` : simple démonstration, l'estimation en bas de page ne change pas. */
export function selectTrade(slug: string, quiet = false): void {
    document.querySelectorAll<SVGElement>('.room').forEach((room) => room.classList.toggle('on', room.dataset.trade === slug));
    document.querySelectorAll<HTMLButtonElement>('[data-picker] button').forEach((button) => {
        const active = button.dataset.trade === slug;
        button.setAttribute('aria-pressed', String(active));
        const cta = document.querySelector('[data-picker-button]');
        if (active && cta) cta.textContent = button.dataset.button ?? cta.textContent;
        if (active && button.dataset.href?.startsWith('#')) document.querySelector('[data-picker-more]')?.setAttribute('href', button.dataset.href);
    });
    if (!quiet) document.dispatchEvent(new CustomEvent('trade:selected', { detail: { slug } }));
}

export function startHouse(): void {
    document.querySelectorAll<HTMLAnchorElement>('[data-picker] a').forEach((link) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.innerHTML = link.innerHTML;
        button.dataset.trade = link.dataset.trade;
        if (link.dataset.button) button.dataset.button = link.dataset.button;
        button.dataset.href = link.getAttribute('href') ?? '';
        button.addEventListener('click', () => selectTrade(button.dataset.trade ?? ''));
        link.replaceWith(button);
    });
    document.querySelectorAll<SVGElement>('.room[data-trade]').forEach((room) => room.addEventListener('click', () => selectTrade(room.dataset.trade ?? '')));
    document.querySelectorAll<HTMLElement>('[data-pick]').forEach((link) => link.addEventListener('click', () => selectTrade(link.dataset.pick ?? '')));
    const first = document.querySelector<HTMLButtonElement>('[data-picker] button');
    if (first) selectTrade(first.dataset.trade ?? '');
    rotate();
}

const DELAY = 4500;

/** Montre chaque métier à tour de rôle, jusqu'à ce que le visiteur choisisse ou mette en pause. */
function rotate(): void {
    const hero = document.querySelector<HTMLElement>('.hero');
    const list = hero?.querySelector<HTMLElement>('[data-picker]');
    const cta = hero?.querySelector<HTMLElement>('[data-picker-button]');
    const slugs = [...(list?.querySelectorAll<HTMLButtonElement>('button') ?? [])].map((button) => button.dataset.trade ?? '');
    if (!hero || !list || !cta || slugs.length < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const current = () => list.querySelector<HTMLButtonElement>('[aria-pressed=true]')?.dataset.trade ?? '';
    // Réserve la hauteur du plus long résumé : la page ne bouge pas à chaque changement.
    const reserve = () => {
        const kept = current();
        list.style.minHeight = '';
        const height = Math.max(...slugs.map((slug) => { selectTrade(slug, true); return list.offsetHeight; }));
        selectTrade(kept, true);
        list.style.minHeight = `${height}px`;
    };
    reserve();
    void document.fonts.ready.then(reserve);
    let width = innerWidth;
    addEventListener('resize', () => { if (innerWidth !== width) { width = innerWidth; reserve(); } });

    const pause = document.createElement('button');
    pause.type = 'button';
    pause.className = 'picker-pause';
    cta.after(pause);
    let playing = true;
    const play = (value: boolean) => {
        playing = value;
        pause.classList.toggle('paused', !value);
        pause.setAttribute('aria-label', value ? 'Mettre l’animation en pause' : 'Relancer l’animation');
    };
    play(true);
    pause.addEventListener('click', () => play(!playing));
    list.addEventListener('click', () => play(false));
    cta.addEventListener('click', () => { play(false); selectTrade(current()); });
    hero.querySelectorAll('.room[data-trade]').forEach((room) => room.addEventListener('click', () => play(false)));
    document.querySelectorAll('[data-pick]').forEach((link) => link.addEventListener('click', () => play(false)));

    setInterval(() => {
        const busy = document.hidden || hero.getBoundingClientRect().bottom < 80 || list.matches(':hover, :focus-within') || hero.querySelector('.house')?.matches(':hover');
        if (playing && !busy) selectTrade(slugs[(slugs.indexOf(current()) + 1) % slugs.length], true);
    }, DELAY);
}
