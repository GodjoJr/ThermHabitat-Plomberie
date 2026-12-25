// La barre d'appel s'efface quand le formulaire est à l'écran : elle cacherait les champs.
export function startCallBar(): void {
    const bar = document.querySelector<HTMLElement>('.call-bar');
    const form = document.querySelector('#devis');
    if (!bar || !form) return;
    new IntersectionObserver(([entry]) => bar.classList.toggle('away', entry?.isIntersecting ?? false), { rootMargin: '0px 0px -25% 0px' }).observe(form);
}
