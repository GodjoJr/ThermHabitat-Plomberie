// Maquette jetable : estimateur de démonstration.
const JOBS = {
  'Dépannage': ['Réparer une fuite', 'Déboucher une évacuation', 'Remplacer un robinet'],
  'Salle de bain': ['Remplacer une douche', 'Remplacer un WC', '*Rénover toute la pièce'],
  'Chauffage': ['Remplacer un radiateur', 'Entretenir une chaudière', '*Remplacer une chaudière'],
  'Chauffe-eau': ['Réparer un chauffe-eau', 'Remplacer un chauffe-eau'],
};
const est = document.getElementById('est');
let job = null, task = null;
const btn = (label, on, cls) => {
  const b = document.createElement('button');
  b.type = 'button'; b.textContent = label.replace('*', ''); b.className = cls;
  b.setAttribute('aria-pressed', on); return b;
};
function render(focus) {
  est.innerHTML = '<p class="q">Quel type de travaux ?</p><div class="opts" id="o1"></div><div id="s2"></div><div id="s3" aria-live="polite"></div>';
  for (const k of Object.keys(JOBS)) {
    const b = btn(k, k === job, 'opt');
    b.onclick = () => { job = k; task = null; render(k); };
    est.querySelector('#o1').append(b);
    if (focus === k) b.focus({ preventScroll: true });
  }
  if (job) {
    est.querySelector('#s2').innerHTML = '<p class="q">Quelle intervention ?</p><div class="opts" id="o2"></div>';
    for (const t of JOBS[job]) {
      const b = btn(t, t === task, 'opt');
      b.onclick = () => { task = t; render(t); };
      est.querySelector('#o2').append(b);
      if (focus === t) b.focus({ preventScroll: true });
    }
  }
  if (task) {
    const devis = task[0] === '*';
    est.querySelector('#s3').innerHTML = devis
      ? '<div class="res"><strong>Sur devis</strong><p>Ce chantier demande une visite avant de donner un prix.</p><span class="btn">Demander un devis</span></div>'
      : '<div class="res"><strong>Entre … € et … €</strong><p>Fourchette à renseigner. Prix indicatif, confirmé par un devis après échange ou visite.</p><span class="btn">Demander un devis</span></div>';
  }
}
window.pickJob = (k) => { job = k; task = null; render(); };
render();

