import type { gsap as Gsap } from 'gsap';
import type { ScrollTrigger as Trigger } from 'gsap/ScrollTrigger';

/** Mouvements discrets : les parties montent en arrivant à l'écran, le pied de page rebondit en fin de course. */
export function startMotion(gsap: typeof Gsap, ScrollTrigger: typeof Trigger): void {
    // Seulement ce qui est encore sous l'écran : rien de visible ne disparaît au chargement.
    const below = gsap.utils.toArray<HTMLElement>('.branch > *, .intro > *, .cards > li, .steps > li')
        .filter((element) => element.getBoundingClientRect().top > innerHeight);
    if (below.length > 0) {
        gsap.set(below, { y: 26, autoAlpha: 0 });
        ScrollTrigger.batch(below, {
            start: 'top 94%',
            once: true,
            onEnter: (batch) => gsap.to(batch, { y: 0, autoAlpha: 1, duration: 0.55, stagger: 0.07, ease: 'power2.out', clearProps: 'transform,opacity,visibility' }),
        });
        // Au clavier, un élément masqué ne pourrait pas recevoir le focus : tout s'affiche dès la première tabulation.
        addEventListener('keydown', (event) => {
            if (event.key === 'Tab') gsap.set(below, { clearProps: 'transform,opacity,visibility' });
        }, { once: true });
        addEventListener('beforeprint', () => gsap.set(below, { clearProps: 'transform,opacity,visibility' }), { once: true });
    }

    const foot = gsap.utils.toArray<HTMLElement>('.foot-in, .foot-legal');
    ScrollTrigger.create({
        start: 0,
        end: 'max',
        onUpdate: (self) => {
            if (self.progress < 1 || self.direction < 0) return;
            const push = gsap.utils.clamp(8, 26, self.getVelocity() / 90);
            gsap.fromTo(foot, { y: -push }, { y: 0, duration: 1, ease: 'elastic.out(1, 0.5)', overwrite: true, clearProps: 'transform' });
        },
    });
}
