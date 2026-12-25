import { startMotion } from './motion.ts';

// L'eau descend du logo, entre dans la maison, puis suit le défilement et dessert chaque partie.
export async function startPipe(): Promise<void> {
    const root = document.documentElement;
    const net = document.querySelector<HTMLElement>('.net');
    const fill = net?.querySelector<HTMLElement>('.riser i');
    if (!net || !fill || matchMedia('(prefers-reduced-motion: reduce)').matches) {
        root.classList.add('still');
        return;
    }
    try {
        const [{ gsap }, { ScrollTrigger }] = await Promise.all([import('gsap'), import('gsap/ScrollTrigger')]);
        gsap.registerPlugin(ScrollTrigger);
        root.classList.add('moving');
        startMotion(gsap, ScrollTrigger);

        const hero = net.querySelector<HTMLElement>('.hero');
        const branches = [...net.querySelectorAll<HTMLElement>('.branch')];
        const offset = (element: HTMLElement) => element.getBoundingClientRect().top - net.getBoundingClientRect().top;
        // La maison est toujours alimentée, même en haut de page.
        const level = () => {
            const minimum = hero ? hero.offsetHeight - 20 : 0;
            return Math.min(net.offsetHeight, Math.max(minimum, innerHeight * 0.75 - net.getBoundingClientRect().top));
        };
        const paint = (duration = 0.25) => {
            const height = level();
            gsap.to(fill, { scaleY: height / net.offsetHeight, duration, ease: duration > 0.5 ? 'power1.in' : 'none', overwrite: true });
            branches.forEach((branch) => branch.classList.toggle('on', offset(branch) - 10 < height));
        };

        paint(0.9);
        if (hero) {
            gsap.timeline({ delay: 0.75, defaults: { ease: 'none' } })
                .to('.feed-full', { clipPath: 'inset(0 0% 0 0)', duration: 0.5 })
                .to('.water-main', { strokeDashoffset: 0, duration: 0.8 })
                .to(gsap.utils.toArray('.water:not(.water-main, .water-hot)'), { strokeDashoffset: 0, duration: 0.5 }, '-=0.5')
                .to(gsap.utils.toArray('.water-hot'), { strokeDashoffset: 0, duration: 0.7 });
        }
        setTimeout(() => ScrollTrigger.create({ trigger: net, start: 'top bottom', end: 'bottom top', onUpdate: () => paint(), onRefresh: () => paint() }), 950);
    } catch {
        // Animation indisponible : le tuyau est plein, la page reste complète.
        root.classList.remove('moving');
        root.classList.add('still');
    }
}
