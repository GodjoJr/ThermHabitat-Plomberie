// Toucher l'image place le point à garder visible ; les deux champs restent utilisables au clavier.
const box = document.querySelector<HTMLElement>('[data-focal-point]');
const x = document.querySelector<HTMLInputElement>('[data-focal=x]');
const y = document.querySelector<HTMLInputElement>('[data-focal=y]');
const mark = box?.querySelector<HTMLElement>('.focal-mark');

if (box && x && y && mark) {
    const place = () => {
        mark.style.left = `${x.value || 50}%`;
        mark.style.top = `${y.value || 50}%`;
    };
    box.addEventListener('click', (event) => {
        const rect = box.getBoundingClientRect();
        x.value = String(Math.round(((event.clientX - rect.left) / rect.width) * 100));
        y.value = String(Math.round(((event.clientY - rect.top) / rect.height) * 100));
        x.dispatchEvent(new Event('input', { bubbles: true }));
        place();
    });
    x.addEventListener('input', place);
    y.addEventListener('input', place);
    place();
}

export {};
