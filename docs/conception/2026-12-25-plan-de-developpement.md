# ThermHabitat Plomberie : plan de développement

> Le plan s'exécute tâche par tâche. Chaque étape est une case à cocher (`- [ ]`). Une tâche est finie quand ses tests passent et qu'elle est commitée.

**Objectif :** livrer en local un site et un back-office **terminés**, à présenter à l'artisan pour validation, puis les mettre en ligne chez OVH.

## Deux jalons

1. **Version de présentation** (tâches 1 à 21) : tout fonctionne en local, images et back-office compris. Rien n'est « à venir » ni cassé. C'est ce que l'artisan valide.
2. **Mise en ligne** (tâche 22) : seulement après sa validation, avec ses vrais prix et ses informations légales.

**Architecture :** une application Symfony unique. Les pages publiques sont rendues par Twig ; EasyAdmin fournit le back-office pour deux rôles. Le code est rangé par domaine (`Media`, `Quote`, `Preview`, `Revision`, `Seo`), chaque domaine exposant un petit service testé seul.

**Technologies :** Symfony 7.4 LTS, PHP 8.4+, MySQL 8, Doctrine ORM 3, EasyAdmin 5.12, scheb/2fa 8.11, Twig, AssetMapper, TypeScript, GSAP, PHPUnit, Foundry, Panther, PHPStan.

**Documents de référence :** [design](2026-12-25-site-design.md), [textes](../contenus/textes-du-site.md). En cas de doute, le design l'emporte.

## Contraintes globales

- PHP 8.4 minimum : `composer config platform.php 8.4.0`, même si le poste local est en 8.5.
- `symfony/*` limité à `7.4.*` (`extra.symfony.require`).
- Seul `public/` est servi par le web. Fichiers privés dans `storage/`, ignoré par Git.
- Aucun déploiement ni partage public du site avant l'accord écrit du porteur du projet.
- Données de démonstration autorisées, à trois conditions : marquées `isDemo` en base, signalées à l'écran, refusées par le contrôle avant lancement.
- Dépôt public : aucun secret, aucune adresse postale de l'entreprise, aucune donnée personnelle, y compris dans les tests.
- Commits au nom du porteur du projet, en français, à l'infinitif, sans autre mention d'auteur.
- Code, classes et routes internes en anglais ; adresses publiques, commandes, interface et messages en français.
- Tout texte affiché passe `python3 outils/verifier_textes.py`. « [À CONFIRMER] » ne peut jamais être publié.
- Toute couleur passe par les variables CSS des quatre thèmes : `eau` (défaut), `cuivre`, `laiton`, `sapin`.
- Au plus 100 Ko de JavaScript compressé par page publique. Aucun service tiers, police comprise.
- `prefers-reduced-motion` : état final affiché sans animation.
- Accessibilité WCAG 2.2 AA, de 375 px à 1360 px au moins.

## Points de vigilance

Cas que le design ne décrit pas et qui gêneraient vraiment un visiteur. Chacun a son test dans la tâche indiquée.

1. **Téléphone saisi autrement** (`06.12.34.56.78`, `+33 6 12 34 56 78`) : accepté et normalisé. Tâche 15.
2. **Double clic sur « Envoyer ma demande »** : une seule demande enregistrée. Tâche 15.
3. **Envoi plus lourd que `post_max_size`** : PHP vide la requête ; le visiteur doit lire un message clair, pas une erreur de jeton. Tâche 15.
4. **Photo de téléphone très grande ou tournée** : image droite, et refus propre au-delà de 50 mégapixels au lieu d'une mémoire saturée. Tâche 4.
5. **Page restée ouverte plusieurs heures** avant l'envoi : la demande passe, la saisie n'est jamais perdue. Tâche 15.

## Organisation des fichiers

```
assets/            styles/ (themes.css, base.css, site.css), ts/ (pipe.ts, house.ts, estimator.ts, quote-form.ts)
data/contenu/      textes initiaux en YAML, issus de docs/contenus/
maquette/          maquette actuelle, sortie de public/
src/Command/       comptes, contenu initial, purge, contrôle avant lancement
src/Controller/Site/    pages publiques
src/Controller/Admin/   tableau de bord, CRUD, prix, couleurs
src/Entity/  src/Enum/  src/Repository/
src/Media/   src/Quote/   src/Preview/   src/Revision/   src/Seo/   src/Security/
storage/           originals/ et devis/ (privé)
templates/site/  templates/admin/  templates/email/
tests/             Unit/, Functional/, Browser/
```

---

## Lot 1 : socle et accès

### Tâche 1 : application, base et intégration continue

**Fichiers :** création du squelette Symfony, `compose.yaml`, `.github/workflows/ci.yml`, `phpstan.dist.neon`, `src/Controller/Site/HomeController.php`, `tests/Functional/HomeTest.php`. Déplacement de `public/index.html`, `public/estimation.js` et `public/photos/` vers `maquette/`.

**Produit :** route `home` sur `/` ; `composer test`, `composer stan` ; base `thp` et base de test `thp_test`.

- [ ] Créer le squelette 7.4 dans un dossier temporaire, puis le copier dans le projet sans écraser `.gitignore`, `README.md`, `docs/` ni `outils/`. Compléter `.gitignore` : `/var/`, `/storage/`, `/public/medias/`, `/public/assets/`.
- [ ] Ajouter MySQL 8.4 dans `compose.yaml`, port local **3307** (le 3306 est déjà utilisé), `utf8mb4`. `.env` contient des valeurs sans secret ; Mailpit sur `smtp://127.0.0.1:1025`.
- [ ] Écrire le test qui échoue :

```php
public function testHomeResponds(): void
{
    $client = static::createClient();
    $client->request('GET', '/');
    self::assertResponseIsSuccessful();
    self::assertSelectorTextContains('h1', 'Plombier à Clermont');
}
```

- [ ] Écrire `HomeController::__invoke(): Response` et un gabarit minimal. `composer test` : vert.
- [ ] CI GitHub : PHP 8.4 et 8.5, service MySQL, `composer validate`, `composer audit`, tests, PHPStan niveau 8, `outils/verifier_textes.py`.
- [ ] Vérifier `http://thp.test` : la page Symfony remplace la maquette. Vérifier que `/CLAUDE.md`, `/.env` et `/docs/` renvoient 404.
- [ ] Commit : `Installer le socle Symfony`.

### Tâche 2 : comptes et connexion

**Fichiers :** `src/Entity/User.php`, `src/Command/CreateUserCommand.php`, `src/Controller/Admin/SecurityController.php`, `config/packages/security.yaml`, `templates/admin/login.html.twig`, `tests/Functional/Security/LoginTest.php`.

**Produit :** `User` (`email`, `password`, `roles`) ; rôles `ROLE_ARTISAN` et `ROLE_ADMIN` (hérite de `ROLE_ARTISAN`) ; commande `app:utilisateur:creer <email> --role=artisan|admin` ; back-office sous `/gestion`, connexion sur `/gestion/connexion`.

- [ ] Tests qui échouent :

```php
testAnonymousIsRedirectedToLogin()   // GET /gestion → 302 vers /gestion/connexion
testWrongPasswordShowsGenericError() // même message, que le compte existe ou non
testSixthAttemptIsThrottled()        // 5 essais par 15 minutes, puis refus même avec le bon mot de passe
testAdminInheritsArtisan()           // un admin accède aux écrans artisan
testSessionCookieFlags()             // HttpOnly et SameSite=lax ; Secure en HTTPS
```

- [ ] Implémenter. Mot de passe de 12 caractères au moins, contrainte `NotCompromisedPassword`, saisi de façon masquée par la commande et jamais en argument.
- [ ] Tests verts, commit : `Ajouter les comptes et la connexion`.

### Tâche 3 : double authentification et mot de passe oublié

**Fichiers :** `src/Security/TwoFactorSetup.php`, `src/Controller/Admin/TwoFactorController.php`, `src/Controller/Admin/ResetPasswordController.php`, `src/Command/ResetTwoFactorCommand.php`, `config/packages/scheb_2fa.yaml`, `templates/email/code_connexion.*.twig`, `tests/Functional/Security/TwoFactorTest.php`.

**Consomme :** `User`. **Produit :** `User::isTotpAuthenticationEnabled(): bool` (admin), `User::isEmailAuthEnabled(): bool` (artisan) ; commande `app:utilisateur:reinitialiser-2fa <email>`.

- [ ] Tests qui échouent :

```php
testArtisanReceivesSixDigitCodeByEmail()   // un e-mail, code à 6 chiffres, valable 10 minutes
testAdminMustSetUpTotpAtFirstLogin()       // aucune autre page accessible avant
testBackupCodeWorksOnlyOnce()
testTrustedDeviceSkipsCodeFor30Days()      // et redemande le code au 31e jour (horloge simulée)
testNoAdminPageWithPasswordOnly()          // /gestion refusé tant que le code n'est pas saisi
testResetRequestDoesNotRevealAccounts()    // réponse identique pour un e-mail inconnu
testAdminCanResetArtisanTwoFactor()
```

- [ ] Implémenter avec `scheb/2fa-totp`, `2fa-email`, `2fa-backup-code`, `2fa-trusted-device` et `symfonycasts/reset-password-bundle`. Dix codes de secours hachés, affichés une seule fois.
- [ ] Tests verts, commit : `Ajouter la double authentification`.

---

## Lot 2 : médias

### Tâche 4 : traitement des images

**Fichiers :** `src/Media/ImageProcessor.php`, `src/Media/ProcessedImage.php`, `src/Media/InvalidImage.php`, `tests/Unit/Media/ImageProcessorTest.php`, images d'essai générées par le test.

**Produit :**

```php
final class ImageProcessor {
    /** @param list<int> $widths @throws InvalidImage */
    public function process(string $source, string $targetDir, array $widths = [480, 800, 1200, 1600]): ProcessedImage;
}
final readonly class ProcessedImage { public int $width; public int $height; /** @var list<int> */ public array $widths; }
```

Fichiers produits : `{largeur}.webp` et `{largeur}.jpg`. `InvalidImage::getMessage()` est un message français affichable.

- [ ] Tests qui échouent :

```php
testCreatesWebpAndJpegForEachWidth()
testNeverUpscales()                  // source de 1000 px → 480, 800, 1000
testRotatesFromExifOrientation()     // source 1200×800, orientation 6 → 800×1200
testStripsExifAndGps()               // aucune donnée EXIF dans les fichiers produits
testRejectsDisguisedFile()           // un fichier PHP nommé .jpg → InvalidImage
testRejectsAboveFiftyMegapixels()    // dimensions lues avant décodage
testHeicConvertedOrExplained()       // converti si Imagick lit HEIC, sinon message « envoyez la photo en JPEG »
```

- [ ] Implémenter avec `imagine/imagine`, Imagick si disponible, sinon GD.
- [ ] Tests verts avec les deux pilotes, commit : `Traiter les images envoyées`.

### Tâche 5 : bibliothèque de médias

**Fichiers :** `src/Entity/Media.php`, `src/Enum/MediaOrigin.php` (`Own`, `FreeLicense`), `src/Media/MediaStorage.php`, `src/Media/MediaUsage.php`, `src/Controller/Admin/MediaCrudController.php`, `src/Controller/Admin/MediaPickerController.php`, `src/Media/MediaField.php`, `src/Twig/MediaExtension.php`, `assets/ts/admin/media-picker.ts`, `assets/ts/admin/focal-point.ts`, `tests/Functional/Admin/MediaTest.php`.

**Consomme :** `ImageProcessor::process()`.
**Produit :** `MediaStorage::store(UploadedFile $file, string $alt, MediaOrigin $origin): Media` ; `MediaUsage::find(Media $m): list<string>` (libellés des contenus) ; `MediaField::new(string $property)` pour EasyAdmin ; fonction Twig `media(Media $m, string $sizes, bool $priority = false)`.

- [ ] Tests qui échouent :

```php
testUploadCreatesVariantsAndKeepsOriginalPrivate()  // original dans storage/originals/, introuvable par le web
testAltTextIsRequired()
testFreeLicenseRequiresAuthorLicenseAndSource()
testUsedMediaCannotBeDeleted()                      // message listant les contenus concernés
testRenderedPictureHasSizesAndDimensions()          // <picture>, srcset, width, height, loading="lazy" sauf priorité
testFocalPointIsRenderedAsClass()                   // point 50 %, 30 % → class "focus-5-3", aucun attribut style
```

- [ ] Implémenter. Point d'intérêt arrondi à 10 % près, 121 classes `focus-x-y` générées dans un fichier CSS. Réglage au toucher et par deux champs numériques. Ajout d'une image depuis le sélecteur sans quitter le formulaire. Limite de 15 Mo.
- [ ] Tests verts, commit : `Ajouter la bibliothèque de médias`.

---

## Lot 3 : contenus et back-office

### Tâche 6 : contenus du site et textes initiaux

**Fichiers :** `src/Entity/{BusinessInfo,SiteSettings,HomeContent,Page,Trade,TradeSection,TradeFaq,Intervention,EmergencyRate,City,Project,ProjectPhoto,Review}.php`, `src/Enum/{Theme,Room,PageKey,ProjectStage}.php`, `src/Entity/SeoFields.php` (embeddable), `src/Content/HtmlCleaner.php`, `src/Content/PublicationChecker.php`, `src/Command/InitializeContentCommand.php`, `data/contenu/*.yaml`, `tests/Unit/Content/PublicationCheckerTest.php`, `tests/Functional/ContentInitializationTest.php`.

**Produit :**

```php
enum Theme: string { case Eau='eau'; case Cuivre='cuivre'; case Laiton='laiton'; case Sapin='sapin'; }
enum Room: string { case Bathroom='bathroom'; case Kitchen='kitchen'; case Heating='heating'; case WaterHeater='water_heater'; }
PublicationChecker::problems(Trade|City|Project|Page|HomeContent $c): array   // list<string> en français, vide si publiable
Intervention::getPriceMin(): ?int; getPriceMax(): ?int; isQuoteOnly(): bool; hasPricingDecision(): bool
HtmlCleaner::clean(string $html): string   // autorise p, br, strong, ul, ol, li, a[href]
```

Champs : section 7 du design, plus `isDemo: bool` sur `Intervention`, `EmergencyRate`, `Project` et `Review`. Prix en euros entiers. `BusinessInfo`, `SiteSettings` et `HomeContent` n'ont qu'une ligne, créée par la commande. L'adresse légale est vide par défaut.

- [ ] Tests qui échouent :

```php
testCityNeedsTwoHundredWords()              // 199 mots → un problème ; 200 → aucun
testToConfirmMarkerBlocksPublication()      // « [À CONFIRMER] » dans n'importe quel champ
testPriceNeedsBothBoundsInOrder()           // 100/null refusé ; 200/100 refusé ; 100/200 accepté
testQuoteOnlyIsAnExplicitChoice()           // aucun prix et « Sur devis » non coché → hasPricingDecision() false
testHtmlCleanerDropsScriptStyleAndClasses()
testInitializationIsIdempotent()            // deux lancements : 4 métiers, 4 villes ; une modification faite entre-temps est conservée
```

- [ ] Convertir `docs/contenus/textes-du-site.md` en YAML et implémenter `app:contenu:initialiser`. Les métiers contenant « [À CONFIRMER] » sont créés non publiés.
- [ ] Tests verts, `verifier_textes.py` étendu aux YAML, commit : `Ajouter les contenus du site`.

### Tâche 7 : back-office et droits

**Fichiers :** `src/Controller/Admin/DashboardController.php`, un `*CrudController.php` par contenu, `src/Controller/Admin/PriceController.php`, `src/Controller/Admin/ThemeController.php`, `src/Form/PriceListType.php`, `templates/admin/{dashboard,prices,themes}.html.twig`, `tests/Functional/Admin/{PermissionTest,PriceTest,ProjectTest}.php`.

**Consomme :** `PublicationChecker`, `MediaField`. **Produit :** `AbstractContentCrudController` (appelle `PublicationChecker` avant toute publication) ; routes `admin_prices` (`/gestion/prix`) et `admin_themes` (`/gestion/couleurs`).

- [ ] Écrire `PermissionTest` avec un fournisseur de données couvrant **chaque ligne** du tableau des accès (section 8 du design), en accès direct par adresse, pas seulement par le menu. Exemples :

```php
['ROLE_ARTISAN', '/gestion/prix', 200], ['ROLE_ARTISAN', '/gestion/couleurs', 403],
['ROLE_ARTISAN', '/gestion/reglages', 403], ['ROLE_ARTISAN', '/gestion/utilisateurs', 403],
['ROLE_ADMIN', '/gestion/couleurs', 200],
```

- [ ] Autres tests qui échouent :

```php
testArtisanHomeShowsThreeActions()       // Voir les demandes, Ajouter un chantier, Modifier mes prix
testAllPricesSavedInOneSubmit()          // une ligne invalide : rien n'est enregistré, l'erreur est sur la bonne ligne
testProjectSuggestsTitleAndAlt()         // Salle de bain + Beaumont → « Salle de bain à Beaumont »
testPublishingIncompleteCityIsRefused()  // message issu de PublicationChecker
testThemeChangeIsSavedForWholeSite()
testArtisanNeverSeesLegalOrSeoFields()
```

- [ ] Implémenter. Éditeur riche limité à gras, listes et liens. Messages et libellés en français courant. Vérifier les écrans de l'artisan à 375 px.
- [ ] Tests verts, commit : `Construire le back-office`.

### Tâche 8 : versions précédentes

**Fichiers :** `src/Entity/ContentRevision.php`, `src/Revision/{Revisable,RevisionRecorder}.php`, `src/Controller/Admin/RevisionController.php`, `tests/Functional/Admin/RevisionTest.php`.

**Consomme :** `AbstractContentCrudController`, `PriceController`.
**Produit :**

```php
interface Revisable { public function toRevision(): array; public function applyRevision(array $data, EntityManagerInterface $em): void; }
RevisionRecorder::record(Revisable $c, ?User $by): void     // enregistre l'état qui vient d'être sauvegardé
RevisionRecorder::restore(ContentRevision $r, User $by): void
```

L'état initial est enregistré par `app:contenu:initialiser`. On garde l'état courant et les 10 précédents.

- [ ] Tests qui échouent :

```php
testRestoreBringsBackTextSectionsAndOrder()
testOnlyTenPreviousVersionsAreKept()
testRestoreIsItselfReversible()
testMissingMediaIsRestoredAsEmpty()       // image supprimée depuis : champ vide, pas d'erreur
testQuoteRequestsAreNeverRevisable()
```

- [ ] Implémenter, tests verts, commit : `Garder les versions précédentes`.

---

## Lot 4 : site public

### Tâche 9 : gabarit, thèmes et logo

**Fichiers :** `templates/site/base.html.twig`, `templates/site/_header.html.twig`, `_footer.html.twig`, `_logo.svg.twig`, `assets/styles/*.css`, `assets/fonts/`, `src/Twig/SiteExtension.php`, `src/Controller/Site/FaviconController.php`, `tests/Functional/Site/LayoutTest.php`.

**Produit :** variables Twig globales `business` et `settings` ; `<html lang="fr" data-theme="…">` ; route `favicon` (`/icone.svg`).

Reprendre de la maquette les valeurs des quatre thèmes et le tracé du logo. Police Familjen Grotesk (licence OFL) convertie en WOFF2 et hébergée.

- [ ] Tests qui échouent :

```php
testThemeFromSettingsIsApplied()          // sapin → data-theme="sapin", icône verte
testMenuHidesProjectsWhenNoneArePublished()
testPhoneLinkIsPresentOnEveryPage()       // href="tel:+33…"
testNoThirdPartyUrlInHtmlOrCss()
testLegalAddressAppearsOnlyOnLegalPage()  // adresse factice « 1 rue de l'Essai » absente de toutes les autres pages
```

- [ ] Test unitaire des contrastes : pour chaque thème, texte sur fond, texte sur sélection et bouton ≥ 4,5 ; tuyau sur fond ≥ 3. Le laiton actuel (`#dc9a14`, 2,2) échoue : le tuyau étant décoratif, le foncer jusqu'à 3 en restant doré.
- [ ] Implémenter, commit : `Poser le gabarit et les thèmes`.

### Tâche 10 : pages

**Fichiers :** `src/Controller/Site/{TradeController,ProjectController,CityController,AreaController,PageController}.php`, gabarits associés, `tests/Functional/Site/PagesTest.php`.

**Consomme :** entités de la tâche 6, `media()`. **Produit :** routes `trade`, `projects`, `project`, `city` (`/plombier-{slug}`), `area`, `estimate`, `contact`, `legal`, `privacy`.

- [ ] Tests qui échouent :

```php
testEachPageHasOneH1AndExpectedAddress()    // fournisseur : toutes les adresses de la section 4 du design
testUnpublishedContentReturns404()
testProjectAppearsOnItsTradeAndCityPages()
testCityWithoutPageIsStillListedInArea()
testEmptyBlocksAreNotRendered()             // réalisations, avis, FAQ
testEmergencyRatesOnRepairAndEstimatePages()
testStockPhotoNeverAppearsAmongProjects()   // ProjectPhoto refuse un média FreeLicense, sauf chantier isDemo
```

- [ ] Implémenter dans l'ordre des sections du design. Route `trade` déclarée en dernier et limitée aux slugs existants. Commit : `Créer les pages du site`.

### Tâche 11 : tuyau et maison

**Fichiers :** `templates/site/_house.svg.twig`, `assets/ts/pipe.ts`, `assets/ts/house.ts`, `tests/Browser/HouseTest.php`.

**Produit :** `selectTrade(slug: string): void` dans `house.ts` ; évènement `trade:selected` (`detail: { slug: string }`) écouté par l'estimateur.

Référence visuelle : `maquette/index.html`. GSAP et ScrollTrigger chargés par import dynamique après le premier affichage.

- [ ] Tests navigateur (Panther) qui échouent :

```php
testClickingRoomSelectsTrade()            // cliquer la salle de bain → bouton « Estimer ma salle de bain »
testKeyboardUserCanSelectWithoutDrawing() // Tab puis Entrée dans la liste
testReducedMotionShowsFullPipeAtOnce()
testTradeWithoutRoomIsListedAndSelectable()
testPageWorksWithoutJavaScript()          // liste de liens vers les métiers, tuyau visible
testNoHorizontalScrollAt375()
```

- [ ] Implémenter. L'animation d'ouverture dure moins de 3,5 s et ne retarde jamais le texte. Commit : `Animer le tuyau et la maison`.

---

## Lot 5 : estimation et demandes

### Tâche 12 : estimateur

**Fichiers :** `src/Quote/EstimateCatalog.php`, `templates/site/_estimator.html.twig`, `assets/ts/estimator.ts`, `tests/Functional/Site/EstimatorTest.php`, `tests/Browser/EstimatorTest.php`.

**Produit :** `EstimateCatalog::byTrade(): array<string, list<Intervention>>` (interventions actives) ; `Intervention::priceLabel(): string`, « Entre 120 € et 250 € » ou « Sur devis », avec espaces insécables.

- [ ] Tests qui échouent :

```php
testRangesArePresentInHtml()             // lisibles sans JavaScript
testQuoteOnlyInterventionShowsSurDevis()
testUndecidedInterventionIsNotShown()    // hasPricingDecision() false
testMentionIndicativeIsAlwaysShown()     // « Prix indicatif TTC, confirmé par un devis… »
testTradeFromHousePreselectsEstimator()  // navigateur
testResultIsAnnouncedToScreenReaders()   // zone aria-live="polite"
```

- [ ] Implémenter, commit : `Ajouter l'estimation en ligne`.

### Tâche 13 : photos des demandes

**Fichiers :** `src/Entity/QuoteRequest.php`, `src/Entity/QuoteRequestPhoto.php`, `src/Enum/QuoteStatus.php` (`New`, `CalledBack`, `QuoteSent`, `Closed`), `src/Quote/QuotePhotoStorage.php`, `src/Controller/Admin/QuotePhotoController.php`, `tests/Functional/Quote/PhotoTest.php`.

**Consomme :** `ImageProcessor`. **Produit :** `QuotePhotoStorage::store(QuoteRequest $q, UploadedFile $f): QuoteRequestPhoto` ; `delete(QuoteRequest $q): void` ; route `admin_quote_photo`.

- [ ] Tests qui échouent :

```php
testPhotoIsStoredOutsidePublicWithRandomName()
testAnonymousCannotReadPhoto()           // redirection vers la connexion
testArtisanCanReadPhoto()                // en-têtes nosniff et Cache-Control: private
testFourthPhotoAndOverEightMegabytesAreRefused()
testDeletingRequestDeletesFiles()
```

- [ ] Implémenter, commit : `Recevoir les photos des demandes`.

### Tâche 14 : e-mails

**Fichiers :** `src/Quote/QuoteNotifier.php`, `templates/email/{demande_artisan,accuse_client}.{html,txt}.twig`, `tests/Functional/Quote/NotifierTest.php`.

**Produit :** `QuoteNotifier::notify(QuoteRequest $q): bool` : `false` si l'envoi échoue, sans exception ; met à jour `QuoteRequest::$emailState` (`pending`, `sent`, `failed`).

- [ ] Tests qui échouent :

```php
testArtisanEmailHasDetailsAndReplyToClient()   // Reply-To seulement si le client a donné son e-mail
testClientGetsReceiptOnlyWithEmail()
testTransportFailureIsRecordedNotThrown()
testEmailsNeverContainLegalAddress()
testLineBreaksInNameCannotInjectHeaders()
```

- [ ] Implémenter, vérifier le rendu dans Mailpit, commit : `Envoyer les e-mails de demande`.

### Tâche 15 : envoi de la demande

**Fichiers :** `src/Quote/{QuoteData,QuoteSubmitter,PhoneNormalizer,FormTiming}.php`, `src/Form/QuoteType.php`, `src/Controller/Site/QuoteController.php`, `assets/ts/quote-form.ts`, `tests/Unit/Quote/PhoneNormalizerTest.php`, `tests/Functional/Quote/SubmitTest.php`, `tests/Browser/QuoteTest.php`.

**Consomme :** `QuotePhotoStorage`, `QuoteNotifier`, `Intervention::priceLabel()`.
**Produit :** `POST /devis` : avec `Accept: application/json`, 201 `{message}`, 422 `{errors: {champ: message}}`, 413 ou 429 `{message}` ; sinon redirection ou page avec erreurs. `PhoneNormalizer::normalize(string $raw): ?string` au format `+33612345678`.

- [ ] Tests qui échouent :

```php
testPhoneFormatsAreAccepted()        // '06 12 34 56 78', '06.12.34.56.78', '+33 6 12 34 56 78', '0033612345678'
testInvalidPhoneIsRejected()         // '12345', '06 12 34 56'
testRequestIsSavedBeforeEmail()      // e-mail en échec → 201, demande présente, emailState = failed
testSeenRangeIsCopied()              // le prix change ensuite, la demande garde l'ancien libellé
testPriceSentByBrowserIsIgnored()    // libellé toujours calculé côté serveur
testSameSubmissionTwiceCreatesOneRequest()   // identifiant de formulaire unique en base
testFormOpenedSixHoursAgoIsAccepted()
testOversizedPostGetsClearMessage()  // corps vidé par PHP, Content-Length > post_max_size → 413
testHoneypotAndTooFastAreSilentlyDropped()   // réponse 201, rien d'enregistré ; seuil de 3 secondes
testSixthRequestInOneHourIsLimited() // 429 par adresse IP
testCsrfIsRequired()
testWorksWithoutJavaScript()
testErrorsKeepTypedValuesAndFocusFirstError()   // navigateur
```

- [ ] Implémenter avec les jetons CSRF sans session de Symfony. Bouton désactivé pendant l'envoi. Messages repris des textes validés. Mention d'information sous le formulaire.
- [ ] Tests verts, commit : `Envoyer une demande de devis`.

### Tâche 16 : suivi et purge

**Fichiers :** `src/Controller/Admin/QuoteRequestCrudController.php`, `src/Command/PurgeQuoteRequestsCommand.php`, `src/Quote/QuoteRetention.php`, tests associés.

**Produit :** commande `app:demandes:purger [--simulation]` ; `QuoteRetention::expiresAt(QuoteRequest $q): DateTimeImmutable`.

- [ ] Tests qui échouent :

```php
testNewRequestsAreCountedOnDashboard()
testChangingStatusUpdatesLastContact()
testFailedEmailShowsWarning()
testArtisanCannotDeleteRequest()
testPurgeAfterThreeYearsFromLastContact()   // 3 ans moins un jour : gardée ; 3 ans : supprimée avec ses photos
testSimulationDeletesNothing()
```

- [ ] Implémenter, commit : `Suivre et purger les demandes`.

---

## Lot 6 : aperçus

### Tâche 17 : aperçu sans enregistrer

**Fichiers :** `src/Preview/{PreviewRequested,PreviewListener,PreviewRenderer}.php`, modification de `AbstractContentCrudController` et de `ThemeController`, `templates/site/_preview_banner.html.twig`, `tests/Functional/Admin/PreviewTest.php`.

**Produit :** `PreviewRenderer::render(object $content, ?Theme $theme = null): Response`.

**Méthode :** le bouton « Aperçu » soumet le même formulaire EasyAdmin avec `name="preview"` et `formtarget="_blank"`. Une fois le formulaire valide, `persistEntity()` et `updateEntity()` lèvent `PreviewRequested` au lieu d'enregistrer. `PreviewListener` vide l'EntityManager et affiche la page publique avec un code 200.

- [ ] Tests qui échouent :

```php
testPreviewShowsUnsavedText()
testPreviewChangesNothingInDatabase()    // contenu, sections et versions précédentes identiques
testPreviewWorksForNewContent()          // chantier jamais enregistré
testInvalidFormShowsErrorsInsteadOfPreview()
testPreviewIsNoindexAndNoStore()
testThemePreviewKeepsCurrentTheme()
testAnonymousCannotPreview()
```

- [ ] Implémenter pour accueil, métiers, villes, réalisations, pages, thèmes et versions précédentes. Commit : `Ajouter les aperçus`.

---

## Lot 7 : référencement

### Tâche 18 : métadonnées, données structurées et redirections

**Fichiers :** `src/Seo/{PageMeta,MetaBuilder,StructuredData,SlugRedirector}.php`, `src/Entity/Redirect.php`, `src/Controller/Site/{SitemapController,RobotsController}.php`, `templates/bundles/TwigBundle/Exception/error404.html.twig`, `tests/Functional/Site/SeoTest.php`.

**Produit :** `MetaBuilder::for(object $content): PageMeta` (`title`, `description`, `canonical`, `image`) ; `StructuredData::for(object $content): list<array>`.

- [ ] Tests qui échouent :

```php
testTitlesAndDescriptionsAreUniqueAndShortEnough()   // 60 et 155 caractères, sur toutes les pages du plan de site
testCanonicalIgnoresQueryString()
testPlumberSchemaHasNoStreetAddress()                // ni streetAddress, ni postalCode ; areaServed présent
testNoAggregateRating()
testSitemapListsOnlyPublishedPages()
testChangedSlugRedirectsWith301()                    // y compris a → b → c en une seule redirection
testReusedSlugRemovesOldRedirect()
testNonProductionIsNoindex()
test404KeepsMenuAndLinksToTrades()
```

- [ ] Implémenter, valider le JSON-LD avec le validateur de schema.org après mise en ligne d'une version de test. Commit : `Optimiser le référencement`.

---

## Lot 8 : sécurité, qualité et présentation

### Tâche 19 : en-têtes et politique de contenu

**Fichiers :** `config/packages/nelmio_security.yaml`, `config/packages/framework.yaml`, `tests/Functional/Security/HeadersTest.php`.

- [ ] Tests qui échouent :

```php
testPublicCspHasNoUnsafeInline()          // script-src et style-src avec 'self' et nonce
testAdminWorksUnderItsOwnCsp()            // navigateur : aucun message CSP en console sur les écrans des deux rôles
testSecurityHeaders()                     // HSTS en HTTPS, nosniff, Referrer-Policy, Permissions-Policy, frame-ancestors 'none'
testErrorPagesRevealNothing()             // production : ni trace, ni version, ni chemin
```

- [ ] Implémenter avec NelmioSecurityBundle, dont EasyAdmin reconnaît la fonction `csp_nonce()`. Commit : `Renforcer les en-têtes de sécurité`.

### Tâche 20 : accessibilité et performance

**Fichiers :** `tests/Browser/{AccessibilityTest,JourneyTest}.php`, `docs/exploitation/mesures.md`.

- [ ] Passer axe-core (dépendance de développement) sur chaque type de page dans les **quatre thèmes** : aucune erreur grave.
- [ ] Parcours complets à 375 px et 1360 px : accueil → maison → estimation → demande ; connexion artisan → chantier avec photo → publication → page visible.
- [ ] Vérifier que le JavaScript public compressé fait moins de 100 Ko, contrôle ajouté à la CI.
- [ ] Mesurer Lighthouse mobile sur l'accueil, un métier et une ville : 95 ou plus, LCP < 2,5 s, CLS < 0,1. Noter les résultats réels, même insuffisants.
- [ ] Commit : `Contrôler l'accessibilité et la vitesse`.

### Tâche 21 : version de présentation

**Fichiers :** `src/Command/LoadDemoCommand.php`, `data/demo/*.yaml`, `data/photos/` (images libres et `credits.yaml`), `templates/site/_demo_banner.html.twig`, `docs/presentation/{parcours,guide-artisan}.md`, `tests/Functional/DemoTest.php`.

**Produit :** commande `app:demo:charger`, et `app:demo:vider` qui retire tout ce qui est `isDemo`.

**Contenu :** les images libres de tous les métiers et de la zone, avec crédits ; des fourchettes d'exemple ; deux chantiers d'exemple ; deux demandes de devis fictives. **Aucun avis client fictif** : le bloc reste masqué.

- [ ] Tests qui échouent :

```php
testDemoIsRefusedInProduction()
testDemoPricesAreLabelled()              // « Prix d'exemple » à côté de chaque fourchette
testDemoProjectsAreLabelled()            // « Exemple » sur la vignette et la page
testEditingDemoPriceRemovesLabel()       // un prix saisi par l'artisan devient réel
testClearingDemoKeepsRealContent()
testEveryPageHasItsImages()              // aucun média manquant, aucune image cassée
testNoPlaceholderIsVisible()             // ni « [À CONFIRMER] », ni « … € », ni texte technique
```

- [ ] Implémenter. Les passages à confirmer sont absents du site et listés pour l'artisan dans le parcours de présentation.
- [ ] Rédiger `parcours.md` : démonstration de 15 minutes (site sur mobile, estimation, réception de la demande, ajout d'un chantier, changement d'un prix, thèmes), puis liste de questions et case de validation par page.
- [ ] Rédiger `guide-artisan.md` : une page par action courante, avec captures d'écran.
- [ ] Contrôle final écran par écran, à 375 px et 1360 px, dans les quatre thèmes, avec les deux comptes. Relecture de tous les textes affichés.
- [ ] Commit : `Préparer la version de présentation`.

**Arrêt ici : présentation à l'artisan, puis corrections demandées.**

---

## Lot 9 : après validation

### Tâche 22 : préparation de la mise en ligne

**Fichiers :** `src/Command/CheckLaunchCommand.php`, `src/Command/BackupCommand.php`, `docs/exploitation/mise-en-ligne-ovh.md`, `docs/exploitation/sauvegarde.md`, `tests/Functional/CheckLaunchTest.php`.

**Produit :** `app:verifier-lancement` : code 0 si tout est prêt, sinon 1 avec la liste des manques ; `app:sauvegarder <dossier>` : base et `storage/` dans une archive chiffrée.

- [ ] Tests qui échouent :

```php
testListsMissingLegalFields()            // statut, SIRET, adresse, médiateur, assurance, hébergeur
testListsInterventionsWithoutPricingDecision()
testListsMissingEmergencyRates()
testListsToConfirmMarkers()
testListsRemainingDemoContent()
testListsAccountsWithoutTwoFactor()
testPassesWhenComplete()
testBackupCanBeRestoredInEmptyDatabase()
```

- [ ] Rédiger la procédure OVH : commande de l'offre Pro et du domaine, PHP 8.4, dossier racine `public/`, `.env.local`, `composer install --no-dev`, compilation des ressources, migrations, SSL, SPF et DKIM, tâches horaires (sauvegarde et purge). Ces tâches vérifient elles-mêmes qu'elles n'ont pas déjà tourné dans la journée.
- [ ] Vérifications juridiques à la source : arrêté du 24 janvier 2017, avis de clients, mentions légales, accessibilité. Ajuster `EmergencyRate` et `Review` si nécessaire.
- [ ] Rédiger mentions légales et politique de confidentialité à partir de ces sources.
- [ ] Revue de sécurité complète, `composer audit`, puis commit : `Préparer la mise en ligne`.

La mise en ligne elle-même attend un accord explicite, les informations de l'entreprise et la commande OVH.

## Couverture du design

| Section du design | Tâches |
| --- | --- |
| 3 Socle | 1 |
| 4 Pages et adresses | 6, 10, 18 |
| 5 Direction visuelle | 9, 11 |
| 6 Estimation et devis | 12 à 16 |
| 7 Données | 2, 5, 6, 8, 13, 18 |
| 8 Back-office, médias, aperçus, versions | 4, 5, 7, 8, 16, 17 |
| 9 Référencement | 18, 20 |
| 10 Sécurité et données personnelles | 2, 3, 4, 13, 15, 16, 19, 22 |
| 11 Accessibilité et qualité | 1, 9, 11, 20 |
| 13 Contenu à fournir | 6, 21, 22 |
