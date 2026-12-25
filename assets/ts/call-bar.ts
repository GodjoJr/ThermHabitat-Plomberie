// La barre d'appel s'efface quand le formulaire est à l'écran : elle cacherait les champs.
export function startCallBar(): void {
    const bar = document.querySelector<HTMLElement>('.call-bar');
    const form = document.querySelector('#devis');
    if (!bar || !form) return;
    new IntersectionObserver(([entry]) => bar.classList.toggle('away', entry?.isIntersecting ?? false), { rootMargin: '0px 0px -25% 0px' }).observe(form);
}

// Le retour en haut n'apparaît qu'une fois l'en-tête sorti de l'écran.
export function startBackToTop(): void {
    const link = document.querySelector('.to-top');
    const head = document.querySelector('.head');
    if (link && head) new IntersectionObserver(([entry]) => link.classList.toggle('shown', !(entry?.isIntersecting ?? true))).observe(head);
}
