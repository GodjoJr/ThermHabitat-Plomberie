// Transforme la liste des prix, déjà dans la page, en deux questions.
type Item = { id: string; name: string; price: string; factors: string; quote: boolean; demo: boolean };

export function startEstimator(): void {
    document.querySelectorAll<HTMLElement>('[data-estimator]').forEach(build);
}

function build(root: HTMLElement): void {
    const list = root.querySelector<HTMLElement>('[data-list]');
    const box = root.querySelector<HTMLElement>('[data-questions]');
    if (!list || !box) return;
    const trades = new Map<string, { name: string; items: Item[] }>();
    list.querySelectorAll<HTMLElement>('[data-trade]').forEach((section) => {
        trades.set(section.dataset.trade ?? '', {
            name: section.dataset.name ?? '',
            items: [...section.querySelectorAll<HTMLElement>('[data-id]')].map((li) => ({
                id: li.dataset.id ?? '', name: li.dataset.name ?? '', price: li.dataset.price ?? '', factors: li.dataset.factors ?? '', quote: 'quote' in li.dataset, demo: 'demo' in li.dataset,
            })),
        });
    });
    if (trades.size === 0) return;

    const first = document.createElement('div');
    const second = document.createElement('div');
    const result = document.createElement('div');
    result.setAttribute('aria-live', 'polite');
    box.append(first, second, result);
    list.hidden = true;
    box.hidden = false;

    const question = (target: HTMLElement, text: string, options: [string, string][], pick: (value: string) => void, chosen = '') => {
        const title = document.createElement('p');
        title.className = 'q';
        title.id = `q-${Math.random().toString(36).slice(2)}`;
        title.textContent = text;
        const group = document.createElement('div');
        group.className = 'opts';
        group.setAttribute('role', 'group');
        group.setAttribute('aria-labelledby', title.id);
        for (const [value, label] of options) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'opt';
            button.textContent = label;
            button.setAttribute('aria-pressed', String(value === chosen));
            button.addEventListener('click', () => {
                group.querySelectorAll('button').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
                pick(value);
            });
            group.append(button);
        }
        target.replaceChildren(title, group);
    };

    const showItem = (item: Item) => {
        const block = document.createElement('div');
        block.className = 'result';
        const price = document.createElement('strong');
        price.textContent = item.price;
        const text = document.createElement('p');
        text.textContent = item.quote ? 'Ce chantier demande une visite avant de donner un prix.' : `Ce qui fait varier le prix : ${item.factors.charAt(0).toLowerCase()}${item.factors.slice(1)}`;
        const link = document.createElement('a');
        link.className = 'btn';
        link.href = '#devis';
        link.textContent = 'Demander un devis';
        link.addEventListener('click', () => {
            const select = document.querySelector<HTMLSelectElement>('#devis_intervention');
            if (select) select.value = item.id;
        });
        block.append(price);
        if (item.demo) {
            const demo = document.createElement('span');
            demo.className = 'demo';
            demo.textContent = 'Prix d’exemple';
            block.append(demo);
        }
        if (item.quote || item.factors) block.append(text);
        block.append(link);
        result.replaceChildren(block);
        document.dispatchEvent(new CustomEvent('price:shown', { detail: { id: item.id } }));
    };

    const showTrade = (slug: string) => {
        const trade = trades.get(slug);
        if (!trade) return;
        result.replaceChildren();
        question(second, 'Quelle intervention\u00a0?', trade.items.map((item) => [item.id, item.name]), (id) => {
            const item = trade.items.find((candidate) => candidate.id === id);
            if (item) showItem(item);
        });
        second.className = 'q-next';
    };

    const start = (slug: string) => {
        question(first, 'Quel type de travaux\u00a0?', [...trades].map(([value, trade]) => [value, trade.name]), showTrade, slug);
        showTrade(slug);
    };
    start(root.dataset.selected ?? '');
    document.addEventListener('trade:selected', (event) => {
        const slug = (event as CustomEvent<{ slug: string }>).detail.slug;
        if (trades.has(slug)) start(slug);
    });
}
