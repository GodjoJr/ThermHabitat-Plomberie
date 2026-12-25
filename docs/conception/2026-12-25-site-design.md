# ThermHabitat Plomberie : design du site

Statut : **à valider**. Rien n'est développé tant que ce document n'est pas approuvé.

Repères : **[décidé]** vient du porteur du projet, **[proposé]** est un choix du concepteur, à corriger si besoin.

## 1. Intention

L'artisan travaille aujourd'hui grâce au bouche-à-oreille. Le site doit lui amener de **nouveaux clients par Google** [décidé]. Ces visiteurs ne le connaissent pas et comparent plusieurs artisans : le site répond vite à « fait-il ce dont j'ai besoin ? », « vient-il chez moi ? », « puis-je lui faire confiance ? ».

**Objectifs**
- Être trouvé sur les recherches « métier + ville » autour de Clermont-Ferrand.
- Transformer une visite en appel ou en demande de devis.
- Laisser l'artisan faire vivre le site seul, depuis son téléphone.

**Hors périmètre** : paiement, prise de rendez-vous, espace client, blog, site multilingue, calcul détaillé d'un devis, comparaison détaillée entre versions.

**Ce qui serait un échec**
- Un back-office que l'artisan n'ose pas utiliser.
- Une estimation prise pour un prix ferme.
- Des photos libres de droits présentées comme ses chantiers.
- Des animations qui ralentissent le site ou gênent la lecture.

## 2. Approches étudiées

| Approche | Pour | Contre |
| --- | --- | --- |
| WordPress + ACF, thème sur mesure | Médias, rôles et aperçus fournis. Recommandée au départ pour la simplicité du back-office | Mises à jour fréquentes, plus grande surface d'attaque |
| **Symfony + EasyAdmin** | Back-office limité au strict nécessaire, peu de dépendances exposées, code entièrement maîtrisé | Médias, recadrage et aperçus à développer |
| React + CMS séparé | Interface très libre | Deux applications à héberger, aperçu complexe, aucun gain pour un site vitrine |

**Choix : Symfony + EasyAdmin** [décidé], en acceptant de développer médias et aperçus.

## 3. Socle technique [proposé]

| Élément | Choix | Raison |
| --- | --- | --- |
| PHP | 8.4 minimum en production, 8.5 en local | Exigé par scheb/2fa 8 et DoctrineBundle 3 |
| Symfony | **7.4 LTS** | Support long, moins de migrations. EasyAdmin 5.12 et scheb/2fa 8.11 l'acceptent |
| Base | MySQL, Doctrine ORM et migrations | Seule base incluse dans l'hébergement mutualisé OVH. Même version en local, à relever à la commande |
| Hébergement | OVH, offre web **Pro** ou supérieure, et domaine en `.fr` | Première offre avec accès SSH, nécessaire à Composer. PHP 8.4, tâches planifiées horaires, GD, Imagick et 512 Mo de mémoire |
| Pages | Twig, rendu côté serveur | Tout le contenu est dans le HTML lu par Google |
| Scripts | TypeScript avec AssetMapper et `sensiolabs/typescript-bundle` | Pas de Node en production. Si ce bundle encore jeune pose problème : Vite, compilé avant déploiement |
| Animation | GSAP et ScrollTrigger, chargés après le contenu | Tuyau et maison seulement. Pas de 3D : elle n'apporterait rien ici |
| Images | `imagine/imagine` avec GD ou Imagick | Variantes générées à l'envoi |
| E-mails | Symfony Mailer | Mailpit en local |

Structure Symfony standard. Seul `public/` est servi par le web. La maquette actuelle est remplacée.

## 4. Pages et adresses

| Page | Adresse |
| --- | --- |
| Accueil | `/` |
| Métiers (4 au lancement) | `/depannage-plomberie`, `/salle-de-bain`, `/chauffage`, `/chauffe-eau` |
| Estimation | `/estimation` |
| Réalisations | `/realisations`, `/realisations/{slug}` |
| Zone d'intervention | `/zone-intervention` |
| Villes prioritaires | `/plombier-cournon-d-auvergne`, `/plombier-chamalieres`, `/plombier-beaumont`, `/plombier-issoire` |
| Contact | `/contact` |
| Légal | `/mentions-legales`, `/confidentialite` |

L'accueil vise Clermont-Ferrand. Royat, Ceyrat et Riom pourront suivre.

**Règles d'affichage**
- Réalisations : ni lien de menu ni bloc d'accueil tant qu'aucune n'est publiée.
- Avis : bloc masqué tant qu'aucun avis réel n'est saisi.
- Page de ville : publication refusée sans texte propre d'au moins 200 mots. Un avertissement signale l'absence de réalisation sur place. Les villes sans page restent citées dans la zone d'intervention.
- Adresse modifiée : une redirection 301 est créée automatiquement.

### Accueil, dans l'ordre

1. **Ouverture** : logo, tuyau qui descend et alimente la maison en coupe, titre, liste des métiers, bouton d'estimation, téléphone.
2. **Métiers** : un embranchement du tuyau par métier, avec photo, texte et lien vers la page.
3. **Estimation** intégrée.
4. **Réalisations** récentes (si publiées).
5. **Comment ça se passe** : contact, visite ou échange, devis, intervention. Textes à faire valider par l'artisan.
6. **Avis** (si saisis), avec source et date.
7. **Zone d'intervention** : villes et photo locale.
8. **Coordonnées** et pied de page.

La maison a quatre pièces fixes : salle de bain, cuisine, chauffage, chauffe-eau. Chaque métier peut être relié à une pièce. Un métier ajouté sans pièce apparaît dans la liste, sans modifier le dessin.

### Page métier

Titre, introduction, sections (titre, texte, image), interventions avec fourchettes, questions fréquentes, réalisations liées, estimation déjà réglée sur le métier, villes desservies. Le bloc « Tarifs de dépannage » figure sur la page dépannage et sur l'estimation.

## 5. Direction visuelle [décidé]

- **Logo** : T, H et P en une seule canalisation, accompagné du nom complet.
- **Tuyau** : il part du T, tombe le long de la page, se remplit au défilement et dessert chaque métier. Sur mobile, il occupe la marge gauche.
- **Maison en coupe** : cliquable, elle choisit le métier et prépare l'estimation. La liste de boutons voisine offre la même fonction au clavier et aux lecteurs d'écran.
- **Le reste est calme** : fond clair, une seule famille de caractères (Familjen Grotesk, hébergée sur le site), pas d'autre effet.
- **Quatre thèmes**, choisis dans le back-office : Marine et eau (par défaut), Marine et cuivre, Marine et laiton, Vert sapin. Un attribut `data-theme` sur `<html>` règle les variables CSS. Logo, icône d'onglet et image de partage suivent le thème. Pas de sélecteur côté visiteur.
- `prefers-reduced-motion` : tuyau plein et maison alimentée dès l'affichage, sans animation.
- **Photos** : libres de droits, source et licence enregistrées. Elles illustrent un métier, jamais une réalisation.

## 6. Estimation et demande de devis

1. Choix du métier, puis de l'intervention.
2. Affichage immédiat de la fourchette, de ce qui la fait varier, et de la mention « Prix indicatif TTC, confirmé par un devis après échange ou visite ». Aucune coordonnée demandée.
3. Sans fourchette renseignée : « Sur devis ».
4. Formulaire facultatif : nom, téléphone, e-mail (facultatif), commune, message, jusqu'à 3 photos.
5. Envoi en AJAX (`fetch`), avec confirmation ou erreurs affichées sur place.

**Règles**
- Les fourchettes sont aussi présentes dans le HTML : lisibles sans JavaScript et par Google.
- Sans JavaScript, le formulaire fonctionne avec un envoi classique.
- La fourchette affichée est recopiée dans la demande, pour savoir ce que le client a vu si les prix changent.
- La demande est **enregistrée avant l'envoi de l'e-mail**. Si l'e-mail échoue, elle reste visible avec un avertissement dans le back-office.
- E-mails : un à l'artisan avec le détail, un accusé de réception au client s'il a donné son adresse.
- Le prix bas doit être inférieur au prix haut. Les deux sont remplis, ou aucun.

## 7. Données

| Entité | Contenu principal |
| --- | --- |
| `User` | e-mail, mot de passe, rôle, secret de double authentification, codes de secours |
| `BusinessInfo` (unique) | téléphone, horaires, message temporaire (congés, par exemple) |
| `SiteSettings` (unique) | thème, adresse légale (mentions légales seulement), SIRET, statut, TVA, assurance, médiateur, e-mail de réception, hébergeur |
| `HomeContent` (unique) | un champ par texte et par image de l'accueil |
| `Trade` | nom, slug, introduction, image, pièce de la maison, ordre, publication, SEO |
| `TradeSection`, `TradeFaq` | blocs ordonnés d'un métier |
| `Intervention` | métier, nom, prix bas, prix haut, ce qui fait varier le prix, ordre, active |
| `EmergencyRate` | libellé, montant TTC, unité ou condition, ordre |
| `City` | nom, slug, texte propre, image, ordre, publication, SEO |
| `Project` | titre, métier, ville, commune libre, description, date, publication |
| `ProjectPhoto` | média, légende, étape (avant, pendant, après), ordre |
| `Review` | auteur, texte, note, source, date, lien |
| `Page` | estimation, réalisations, contact, zone, pages légales : textes et SEO |
| `Media` | fichier, texte alternatif, dimensions, point d'intérêt, origine, auteur, licence, lien |
| `QuoteRequest`, `QuoteRequestPhoto` | demande, fourchette vue, statut (nouvelle, rappelée, devis envoyé, close), date du dernier contact, état de l'e-mail |
| `ContentRevision` | contenu précédent d'une fiche, auteur, date |
| `Redirect` | ancienne et nouvelle adresse |

Les champs SEO (titre, description, image de partage) sont facultatifs : une valeur par défaut est calculée.

## 8. Back-office

### Accès [décidé pour le partage des rôles]

| | `ROLE_ARTISAN` | `ROLE_ADMIN` |
| --- | --- | --- |
| Demandes de devis | lire, changer le statut | tout, suppression comprise |
| Réalisations, avis | créer, modifier, publier | tout |
| Fourchettes et tarifs de dépannage | modifier | tout |
| Textes et images des pages, sauf pages légales | modifier | tout, création et suppression comprises |
| Téléphone, horaires, message temporaire | modifier | tout |
| Médias | ajouter, modifier | tout |
| Pages légales, SEO, adresses, redirections, thème, réglages, comptes | invisible | tout |

Les droits sont vérifiés côté serveur, pas seulement masqués dans le menu.

**Accueil de l'artisan** : trois gros boutons, « Voir les demandes » avec le nombre de nouvelles, « Ajouter un chantier », « Modifier mes prix ». Menu court, vocabulaire courant, utilisable à 375 px de large.

**Ajouter un chantier** : photos, métier, ville, description courte. Le titre et le texte alternatif des photos sont proposés automatiquement à partir du métier et de la ville. Légende et étape (avant, pendant, après) sont facultatives et repliées. Deux boutons : « Aperçu » et « Publier ».

**Modifier mes prix** : tous les prix sur un seul écran, groupés par métier, avec un seul bouton d'enregistrement.

**Textes mis en forme** : gras, listes et liens seulement. Pas de couleur, de taille ni de HTML libre.

### Médias

- Bibliothèque avec recherche et vignettes. Dans chaque formulaire, on choisit une image existante ou on en ajoute une.
- Formats JPEG, PNG et WebP, 15 Mo maximum. HEIC et HEIF sont convertis si le serveur le permet ; sinon, un message explique comment envoyer la photo en JPEG. L'image est réencodée, orientée correctement et débarrassée de ses données EXIF, position GPS comprise.
- Variantes WebP et JPEG en 480, 800, 1200 et 1600 px, sans jamais agrandir l'original.
- **Point d'intérêt** au lieu d'un recadrage : on touche la partie importante, et elle reste visible dans tous les formats.
- Texte alternatif obligatoire. Pour une image libre de droits, source, auteur et licence obligatoires.
- Suppression refusée si l'image est utilisée, avec la liste des endroits concernés.

### Aperçus

Le bouton « Aperçu » envoie le formulaire, **sans rien enregistrer**, à une route réservée aux utilisateurs connectés. Elle remplit l'objet en mémoire et affiche la vraie page publique dans un nouvel onglet, avec un bandeau « Aperçu, non publié ». Les images viennent de la bibliothèque, donc déjà envoyées. L'aperçu couvre l'accueil, les métiers, les villes, les réalisations et les thèmes. Il n'est jamais mis en cache ni indexé.

### Annuler une erreur

Les 10 dernières versions de chaque contenu éditorial (accueil, métiers, villes, réalisations, pages, tarifs) sont conservées. Un bouton « Revenir à cette version » les restaure, avec aperçu. Les demandes de devis ne sont pas concernées. La sauvegarde quotidienne ne sert qu'aux incidents graves.

## 9. Référencement

- Un seul `h1` par page, titres et descriptions uniques, adresses canoniques, Open Graph.
- Données structurées JSON-LD : `Plumber` (téléphone, horaires, département et zone desservie, **sans adresse postale**), `Service` par métier, `BreadcrumbList`. Aucune note globale balisée à partir d'avis saisis par l'entreprise elle-même.
- `sitemap.xml` généré à partir des pages publiées, `robots.txt`, page 404 utile.
- Liens entre métiers, villes et réalisations.
- Nom, téléphone et zone identiques partout, et identiques à la fiche Google Business, déclarée comme entreprise se déplaçant chez ses clients, adresse masquée.
- Google favorise les entreprises proches de la personne qui cherche : les pages de villes et les réalisations localisées compensent en partie.
- **Budget mobile** : LCP sous 2,5 s, CLS sous 0,1, INP sous 200 ms. Au plus 100 Ko de JavaScript compressé. Objectif Lighthouse : 95 ou plus en performance, SEO et accessibilité.
- Environnements de test en `noindex`.

Hors du code mais décisif : créer la fiche Google Business, demander des avis aux clients actuels, déclarer le site dans la Search Console. Aucun classement ne peut être garanti.

## 10. Sécurité et données personnelles

**Accès**
- Double authentification obligatoire : application TOTP et codes de secours pour l'administrateur ; **code reçu par e-mail** pour l'artisan, plus simple au quotidien. Appareil de confiance pendant 30 jours. L'administrateur peut réinitialiser l'accès de l'artisan ; une commande permet de débloquer l'administrateur.
- Limitation des tentatives de connexion. Mots de passe hachés par l'algorithme recommandé de Symfony. Pas d'inscription publique ; comptes créés en ligne de commande ou par l'administrateur.
- Mot de passe oublié : lien à usage unique, réponse identique que le compte existe ou non.
- Cookies `Secure`, `HttpOnly`, `SameSite=Lax`.

**Formulaire public**
- Jeton CSRF, validation côté serveur, champ piège, délai minimal de remplissage, limitation par adresse IP. Pas de CAPTCHA tiers au lancement.
- Photos : 8 Mo maximum chacune, type vérifié sur le contenu, réencodage, nom aléatoire, stockage **hors de `public/`**, lecture réservée au back-office.

**Application**
- Requêtes Doctrine paramétrées, échappement Twig, HTML des champs riches filtré par le composant HtmlSanitizer.
- En-têtes : CSP stricte côté public, HSTS, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `frame-ancestors 'none'`. CSP adaptée à EasyAdmin pour le back-office. L'import map reçoit un nonce ; le point d'intérêt des images passe par des classes, pas par un attribut `style`.
- Secrets hors du dépôt, qui est public : `.env` ne contient que des valeurs par défaut sans secret, les vraies valeurs sont dans `.env.local` ou l'environnement du serveur. `composer audit` à chaque livraison.
- Sauvegarde quotidienne de la base et des fichiers, conservée hors du serveur, avec un essai de restauration avant la mise en ligne.

**Données personnelles**
- Mention d'information sous le formulaire : responsable, finalité, base légale, destinataires, durée, droits, réclamation à la CNIL.
- Purge automatique des demandes et de leurs photos 3 ans après le dernier contact : date du dernier changement de statut, sinon date d'envoi.
- Aucun outil de mesure ni service tiers au lancement, donc pas de bandeau de cookies. Statistiques par la Search Console.

**À vérifier avant la mise en ligne**
- Texte officiel de l'arrêté du 24 janvier 2017 sur l'affichage des prix du dépannage. Le bloc « Tarifs de dépannage » est prévu, son contenu exact reste à confirmer.
- Règles françaises sur l'affichage d'avis de clients (information sur leur vérification), qui peuvent ajouter des champs à `Review`.
- Mentions légales, médiateur et obligation d'accessibilité selon le statut de l'entreprise.

## 11. Accessibilité et qualité

- Niveau visé : WCAG 2.2 AA. Clavier, focus visible, contrastes contrôlés dans les **quatre thèmes**.
- Tests PHPUnit : fourchettes, droits de chaque rôle, aperçu sans enregistrement, traitement des images, purge, redirections.
- Tests fonctionnels : demande de devis avec et sans JavaScript, erreurs, limitation, échec d'e-mail.
- Tests en navigateur : parcours complet à 375 px et 1360 px, ajout d'un chantier depuis un téléphone.
- PHPStan et une intégration continue GitHub Actions.

## 12. Ordre de réalisation

1. Socle Symfony, base, comptes, double authentification.
2. Médias.
3. Contenus et back-office, avec les deux rôles.
4. Pages publiques, quatre thèmes, tuyau et maison.
5. Estimation et demandes de devis.
6. Aperçus.
7. Référencement, données structurées, redirections.
8. Sécurité, tests complets, performances, préparation de la mise en ligne.

## 13. Contenu à fournir

**Réponses obtenues** [décidé]
- **Hébergement et domaine : OVH**, rien n'est encore commandé. Un VPS est écarté [proposé] : il faudrait administrer et sécuriser le serveur soi-même. À vérifier avant la commande : dossier racine réglable sur `public/` et fichiers privés placés hors de ce dossier.
- **E-mails** : envoi authentifié par le SMTP d'une adresse OVH du domaine, avec SPF et DKIM. Pas d'autre prestataire.
- **Sauvegardes** : celles d'OVH ne sont pas contractuelles, une copie quotidienne est donc aussi envoyée ailleurs.
- **Adresse** : affichée uniquement dans les mentions légales. Partout ailleurs, données structurées comprises : « Clermont-Ferrand et alentours », « Puy-de-Dôme ». Elle est saisie dans le back-office et n'est jamais écrite dans ce dépôt public.
- **Textes** : rédigés par le concepteur dans `docs/contenus/textes-du-site.md`, relus par l'artisan. Contrôle par `outils/verifier_textes.py`. Les pages de villes peuvent être publiées après l'ouverture.

**À fournir**

- Fourchettes par intervention et tarifs de dépannage.
- Téléphone, e-mail de réception, adresse, horaires.
- Statut, SIRET, TVA, assurance décennale, médiateur.
- Avis réels et premières photos de chantiers, dès que possible.
- Validation des quatre métiers, de leurs interventions et des passages [À CONFIRMER] des textes.

Le développement avance avec des valeurs clairement marquées « à renseigner ». La mise en ligne est bloquée tant que manquent les informations légales, les tarifs de dépannage, ou, pour une intervention active, le choix explicite entre une fourchette et « Sur devis ».

## 14. Laissé au développeur

Découpage des classes, noms des services, organisation des CSS, bibliothèque du sélecteur de point d'intérêt, détail des animations dans l'esprit de la maquette, présentation des e-mails.
