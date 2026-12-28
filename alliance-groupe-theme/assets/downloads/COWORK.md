# COWORK — Protocole entre les deux sessions Claude

> **Fichier maître.** Chaque template a en plus son propre `COWORK.md` avec son
> état mesuré et son brief photo. Lire celui-ci d'abord, puis celui du template.

## Les deux sessions

| Session | Accès | Domaine |
|---|---|---|
| **DESIGN** — Cowork, sur le PC de Fabrice | Fichiers locaux, Chrome, outils images | Visuels, photos, mise en page, rendu, captures d'écran |
| **CODE** — Claude Code web | Dépôt seul | PHP/CSS/JS, SEO technique, statistiques, sécurité, performance, analyse |

**Règle simple :** ce qui se voit → DESIGN. Ce qui se calcule → CODE.

**Anti-collision :** avant de modifier un fichier, écrire une ligne dans le
journal du `COWORK.md` du template concerné. Celui qui écrit en premier a la main
sur ce fichier jusqu'à ce qu'il note qu'il a terminé. Ça évite qu'on se marche
dessus sur `main`, où le robot d'images Gwen commite aussi de son côté.

---

## La doctrine des offres (décision de Fabrice, 27/08)

**GRATUIT = un site beau et plein.**
Photos, galerie, contenu réel. Il doit donner envie tel quel, sans rien acheter.
C'est l'aimant à prospects : un template vide ou moche ne se vend pas et ne fait
pas vendre. C'est le constat que Fabrice a fait sur le terrain, en salon.

**PAYANT = ce que le client ne sait pas faire lui-même.**
SEO technique, statistiques, schema.org, performance, sécurité, conformité.
Du travail que personne sans compétence informatique ne peut produire — c'est ça
qui justifie le prix, pas un habillage graphique supplémentaire.

### Tranché le 27/08 — il n'y a pas de conflit

J'avais alerté sur une contradiction avec les `.json`. Vérification faite dans le
code : **c'en était pas une.** Deux choses différentes étaient confondues.

| | Où ça vit |
|---|---|
| **Site illustré** — des photos dans les sections qui existent déjà (hero, prestations, ambiance). Le site est beau et plein dès le gratuit. | **GRATUIT** |
| **Module galerie** — grille éditable + équipe + témoignages, que le client pilote lui-même depuis le Customizer. Réellement codé, 1 169 lignes. | **BUSINESS** (inchangé) |

Un barbier voit un site magnifique en gratuit. S'il veut *sa* galerie qu'il gère,
il monte en gamme. **Personne ne perd ce qu'il a payé.**

Constat au passage : le **Premium** ne contenait que du CSS et du JS d'habillage
(1 177 lignes), **zéro SEO, zéro statistiques**. C'est ce qui est en train d'être
corrigé côté CODE — c'est là qu'est la vraie valeur payante.

---

## RÈGLE DE RÉPERCUSSION (demande ferme de Fabrice, 27/08)

**Dès qu'on change quelque chose, on vérifie si ça doit être changé ailleurs.**
Un produit modifié sans que ce qui le décrit soit mis à jour, c'est une promesse
fausse faite au client.

Checklist à dérouler à chaque changement fonctionnel d'un template :

1. `<slug>/` — le code, `style.css` (en-tête Description), l'en-tête du plugin
2. `<slug>.json` — **c'est CE fichier que lit l'updater du client**
3. `templates/page-wordpress-<metier>.php` — la page de vente :
   `free_features`, `premium_features`, `business_features`, `palette`,
   `hero_subtitle`, `description_long`
4. `templates/page-templates.php` — la liste des templates (palette, tagline)
5. Le `COWORK.md` du template + ce fichier maître
6. `bash scripts/release.sh <slug> <version>` puis `bash scripts/check-releases.sh`

**Ne jamais annoncer une fonctionnalité qui n'est pas dans le code.** Vérifier
par `grep` avant d'écrire une ligne sur la page de vente.

### Ce que ce contrôle a révélé le 27/08

La page de vente barber promettait, dans le Premium et le Business :
notifications SMS, multi-barbers, écran TV en salon, API publique, multi-salons,
chiffre d'affaires quotidien. **Aucune de ces fonctionnalités n'existe dans le
code.** Le Business ne contient que équipe, galerie, témoignages et horaires.

Ces promesses ont été retirées de la page. Elles sont à considérer comme un
backlog : soit on les construit, soit on ne les vend pas.

---

## État mesuré du parc (27/08/2026)

| Template | Version | Images | PHP | Famille |
|---|---:|---:|---:|---|
| ag-starter-barber | 1.0.11 | **0** | 14 | Gratuit |
| ag-starter-avocat | 1.1.17 | 1 | 26 | Gratuit |
| ag-starter-restaurant | 1.24.3 | 1 | 34 | Gratuit |
| ag-starter-artisan | 1.15.6 | 1 | 29 | Gratuit |
| ag-starter-coach | 1.3.6 | 1 | 29 | Gratuit |
| ag-starter-association | 0.56.2 | **0** | 16 | Gratuit |
| ag-starter-domicile | 1.0.4 | 2 | 29 | Gratuit |
| ag-starter-companion | 1.13.2 | 1 | 1 | Gratuit |
| ag-gwen-services | 1.2.6 | 11 | 30 | Site client (production) |
| ag-premium-barber | 0.5.3 | 0 | 3 | Payant |
| ag-premium-avocat | 0.6.0 | 0 | 3 | Payant |
| ag-premium-domicile | 1.0.2 | 0 | 3 | Payant |
| ag-business-barber | 0.5.2 | 0 | 3 | Payant |
| ag-business-avocat | 0.55.0 | 0 | 4 | Payant |
| ag-fidelite-association | 0.50.1 | 0 | 10 | Payant |
| ag-avocat-recherche | 1.6.2 | 4 | 4 | Outil interne |

**Le diagnostic tient en une ligne :** hors Gwen, aucun template vitrine n'a plus
d'une image. Les gratuits doivent être visuellement complets — c'est la priorité
absolue de la lane DESIGN.

---

## Priorités

**DESIGN — dans l'ordre**
1. `ag-starter-barber` (0 image, c'est celui que Fabrice vend en ce moment en salon)
2. `ag-starter-association` (0 image)
3. Les autres gratuits : compléter au-delà de l'image unique
4. Captures d'écran des 6 templates pour la page de vente du site principal
   (avocat, restaurant, artisan, coach, barber, association) — demande en attente
   de longue date côté Fabrice

**CODE — dans l'ordre**
1. Bug CSS du bouton d'en-tête barber (détaillé dans `ag-starter-barber/COWORK.md`)
2. Couche SEO technique des versions payantes : schema.org, meta, sitemap
3. Tableau de bord statistiques à partir des données réelles du thème
4. Performance et accessibilité sur les gratuits

---

## Règles communes

**Images**
- Licence libre commerciale (Unsplash, Pexels) ou photos de Fabrice. Jamais une
  photo prise sur le site d'un concurrent ou d'un salon.
- Personne reconnaissable → autorisation à l'image écrite, sinon on évite.
- Largeur max 1200 px, qualité ~82, `.webp` de préférence.
- Toujours branchée sur le Customizer pour que le client puisse la remplacer.

**Charte**
Réutiliser les variables CSS de chaque thème (`--gold`, `--dark`, `--card`,
`--text-muted`…). Ne pas inventer de couleurs ni de nouveau système de classes :
tout existe déjà dans les `style.css`.

**Déploiement — vital**
Modifier les fichiers ne suffit pas. L'updater du client lit la **version du
`.json`** et télécharge le **`.zip`**. Sans rebuild, l'acheteur ne reçoit jamais
la mise à jour, en silence.

```bash
bash scripts/release.sh <slug> <version>   # bump + json + zip + push + merge main
bash scripts/check-releases.sh             # vérifie la cohérence
```

Avant tout push sur `main` : `git fetch origin main && git rebase origin/main`.
Chaîne complète : `docs/MECANIQUE-DEPLOIEMENT.md`.

**Deux interdits permanents**
- Hero de Gwen (`ag-gwen-services`, `ag-starter-domicile`, `ag-premium-domicile`) :
  ne jamais changer/toucher/remplacer l'image de fond du hero. Fabrice la gère
  lui-même via Apparence → Personnaliser.
- `ag-gwen-services` est **en production chez une vraie cliente**. Toute
  modification part en ligne. Prudence maximale.

---

## FRONTIÈRE — rappelée le 03/09 après un accrochage

La session CODE a retouché du visuel sur l'accueil (taille du lion, taille du
titre, style du champ, position de la section). **C'était hors de son
périmètre**, ça a mis Fabrice en conflit entre les deux sessions, et **ça a été
annulé** (revert du commit `5ac7af0`).

La règle ne bouge pas : **ce qui se voit → DESIGN. Ce qui se calcule → CODE.**
Elle est désormais aussi dans `CLAUDE.md`, lu à chaque démarrage de session.

### Ce que la lane CODE a observé, et qu'elle laisse à la lane DESIGN

Sur l'accueil (`templates/page-accueil-cinema.php`), section `.lion`
« Vois ton site refait en 60 secondes », constaté sur une capture iPhone :

1. **Le champ où l'on colle son adresse est invisible.** `background` à 5 %
   d'opacité et bordure à 32 %, posé sur la photo du lion : il n'y a aucun
   cadre perceptible, le texte d'exemple flotte sur la crinière. Le visiteur ne
   peut pas deviner qu'on écrit là. **C'est le défaut le plus coûteux de la
   page** — l'outil ne peut pas convertir si personne ne voit le champ.
2. **Le lion déborde.** Demande de Fabrice : qu'il tienne entier à l'écran.
3. **Titre et sous-titre trop hauts** : ils écrasent l'animation. Fabrice veut
   les réduire.
4. **La section est trop bas dans la page.** Fabrice la veut plus haut, c'est
   une promesse qui se tient en dix secondes. ⚠️ Attention en la remontant :
   elle mesure 210svh (150 sur mobile) et repousserait d'autant les offres, qui
   sont déjà loin. La raccourcir en même temps.

### Deux demandes de Fabrice du 03/09 — POUR LA LANE DESIGN

La lane CODE les a refusées (périmètre) et transmet son diagnostic.

**1. Cadrage du héros : les deux personnages sont coupés à droite sur PC.**
Constaté par Fabrice en 1920×1080 : la femme n'a que la moitié du visage.

Attention, l'erreur naturelle serait de toucher `.hero__bg` — ce n'est pas là.
`.hero__bg` porte la baie de Naples. **Les deux personnages sont dans
`.hero__eg`** (`templates/page-accueil-cinema.php`, lignes 69-73) :

```css
.hero__eg{position:absolute;right:0;bottom:0;height:100svh;width:min(46vw,640px);
  mask-image:linear-gradient(90deg,transparent 0%,#000 30%)}
.hero__eg video,.hero__eg img{object-fit:cover;object-position:center 38%}
```

La couche est une colonne de 46 vw collée à droite, et `object-fit:cover`
recadre donc **horizontalement**. Le `38%` actuel ne règle que le vertical :
il n'a aucun effet sur le fait que la femme sorte du cadre. C'est la **première
valeur** (`center` = 50%) qu'il faut déplacer, vers `60%`-`70%` selon où sont
les visages dans le fichier source.

Surcharges à ne pas oublier, sinon la correction ne tiendra qu'en desktop :
ligne 305 (≤820px) et lignes 327-330 (mobile, `object-position:center 30%`).

Sur mobile portrait, `.hero__eg` passe en `width:min(100vw,640px)` centré avec
un masque elliptique. Si aucun cadrage ne garde les deux visages ET le texte
lisible, Fabrice préfère **une variante d'image recadrée** plutôt qu'un forçage.

**2. Bannière cookies en pavé centré qui masque la preuve et le bouton d'appel.**
⚠️ **Déjà corrigé côté CODE, commit `6a8b50e`, présent sur `main`.** La barre
compacte existe (`assets/css/main.css`, `@media(max-width:560px)`) : titre sorti
du flux mais conservé pour `aria-labelledby`, « Tout refuser » et « Tout
accepter » côte à côte, « Personnaliser » en lien dessous. Consentement et
Consent Mode intacts.
**Si Fabrice voit encore le pavé, c'est que la SYNC WordPress n'a pas été faite.**
À vérifier avant de retoucher quoi que ce soit — sinon on va corriger deux fois
la même chose et se marcher dessus.
Réserve : la barre compacte est **mobile uniquement** (≤560px). Sur PC c'est
toujours une carte centrée, par choix. Si Fabrice la veut aussi en barre sur
grand écran, c'est une décision DESIGN à prendre.

### Brief DESIGN (22/09, demande de Fabrice) — PDF « Formation Ambassadeur » à habiller

Fabrice veut un **PDF de formation ambassadeur** à sa marque (**noir & or, logo lion, en-tête, titres soignés**), **très facile à comprendre**, **pensé téléphone** (la majorité des ambassadeurs lisent sur mobile), avec **une image + un lien cliquable pour chaque offre/template** (comme une fiche produit). Inspiration donnée : ses cartes « AG Starter Pro / Premium / Business » (noir & or, cadres ornés, diamant, logo lion).

**La lane CODE a préparé tout le contenu et les liens** (ci-dessous), il ne reste qu'à **habiller** — c'est le travail DESIGN. Un brouillon de contenu non stylé existe déjà (3 PDF simples 10/20/50 % + affiche A4 + QR) généré par la lane CODE ; s'en servir comme base texte.

**3 versions à produire** — identiques sauf le **taux de commission** affiché : **10 % / 20 % / 50 %** (Fabrice envoie la bonne selon le profil du nouveau).

**Structure / contenu (déjà rédigé, à mettre en forme) :**
1. **Couverture** : logo lion + « ALLIANCE GROUPE » + titre « FORMATION AMBASSADEUR » + accroche « Tu partages ton lien, un client achète, tu es payé » + bouton *Ouvrir mon espace*.
2. **Ce que tu vends — les sites** (le cœur) : 3 fiches image+lien →
   - Essentiel **490 €** (vitrine 1 page, 5 j) · Pro **890 €** (jusqu'à 6 pages, blog, RDV, 8 j, « le + choisi ») · Boutique **1 490 €** (e-commerce, 30 produits, 12 j). + mention *maintenance mensuelle = revenu qui dure*.
3. **Templates par métier** (grille image+lien) : Avocat, Restaurant, Barbier, Coach, Artisan, Aide à domicile.
4. **Sur-mesure & sécurité** : sur-mesure = devis (grosse commission) ; **Audit & sécurité** (image+lien) pour les pros qui ont déjà un site. + « À qui vendre ? » (tout pro sans site ou avec un site négligé).
5. **Comment tu gagnes** : **le lien fait tout → commission AUTOMATIQUE, rien à déclarer** ; la **déclaration ne sert QUE pour une vente en direct** (main à la main). Encadré commission **X %**. Paiement PayPal après validation.
6. **Ton application** : installer la PWA « Ambassadeurs » (Android : menu ⋮ → Installer ; iPhone : Partager → Sur l'écran d'accueil) + bouton `?install=amb`.
7. **Les 3 règles d'or** : honnête/jamais de spam ; avocats = email/courrier only ; dis que c'est toi.
8. **Tous tes liens** : page récap' avec tous les boutons.

**Liens réels (à mettre partout, cliquables) :**
`/espace-ambassadeur` · `/espace-ambassadeur?install=amb` · `/sites-express` · `/wordpress-avocat` · `/wordpress-restaurant` · `/wordpress-barber` · `/wordpress-coach` · `/wordpress-artisan` · `/wordpress-domicile` · `/studio` · `/ambassadeurs` (déclarer en direct) · `/classement` · `/guide-ambassadeur` · `/audit-seo` · mailto `contact@alliancegroupe-inc.com`.

**Visuels déjà dans le repo (`alliance-groupe-theme/assets/images/`) :**
- Logo : `ag-logo.png` (lion 1024²), `logo-header.png` (502×240 transparent).
- Offres : `offres/offre-essentiel.jpg`, `offres/offre-pro.jpg`, `offres/offre-boutique.jpg`.
- Templates : `templates/avocat/accueil-jour.jpg`, `templates/restaurant/accueil.jpg`, `templates/barber/accueil.jpg`, `templates/coach/accueil.jpg`, `templates/artisan/generaliste.jpg`, `templates/domicile.jpg`.
- Sécurité : `produits/pub-securite-audit.jpg`.

**⚠️ Garde-fou (rappel RÉPERCUSSION) :** que du VRAI. **Ne PAS** remettre « +340 % de leads », « 6 langues », « CRM HubSpot… », etc. si ce n'est pas réellement livré — ces mentions ont été retirées comme fausses promesses. Prix et features = ceux d'`inc/ag-offres.php` uniquement.

**Format :** vertical façon téléphone (lisible aussi sur ordi/tablette). Un vrai « responsive » n'existe pas en PDF ; le format mobile est le bon compromis.

### Un point technique, à faire par la lane CODE sur demande

`page-accueil-cinema.php`, animation du lion : la plage `ScrollTrigger` va de
`start:"top top"` à `end:"center bottom"`. **Cette plage est inversée** — la fin
tombe avant le début, donc la révélation se joue d'un bloc au lieu de suivre le
défilement. Ce n'est pas du goût, c'est un défaut de calcul. **La lane CODE le
corrige dès que la lane DESIGN le demande**, et pas avant, pour ne pas éditer le
fichier pendant qu'ils travaillent dessus.

Le champ manque aussi d'un `<label>` (le texte d'exemple ne tient pas lieu
d'étiquette pour un lecteur d'écran). Même règle : sur demande.

---

## Journal maître

- 2026-09-22 · DESIGN · **PDF Formation Ambassadeur livrés** (brief du 22/09) : 3 versions 10 / 20 / 50 % + affiche A4 « Deviens ambassadeur » avec QR, dans `alliance-groupe-theme/assets/images/formation/` (servis par le thème : `…/wp-content/themes/alliance-groupe-theme/assets/images/formation/formation-ambassadeur-20.pdf`, etc. — URL à coller dans l'écran Ambassadeurs › Formation). Format téléphone 420×880, noir & or, 9 pages, 17 liens cliquables vérifiés en 200, QR décodés (espace + `?install=amb`, affiche → `/candidature-ambassadeur/`). Commissions affichées calculées sur les prix d'`inc/ag-offres.php`. Source (à relancer pour modifier) : `alliance-groupe-theme/assets/images/formation/source/build.py`.
  **→ POUR LA LANE CODE (constats, rien touché) :**
  1. **`/guide-ambassadeur` renvoie 404** → retiré du PDF.
  2. **⚠️ Le taux perso n'est pas appliqué aux ventes AUTOMATIQUES par lien** : `inc/ag-espaces.php` (hook `ag_client_brief_submitted`) calcule `commission` avec `AG_COMMISSION_RATE` (10 %) au lieu de `ag_amb_taux( $amb['email'] )`. Un ambassadeur à 20 % ou 50 % verrait 10 % sur ses ventes par lien, alors que le PDF lui promet son taux. À corriger avant d'envoyer les versions 20/50 %.
  3. Le PDF ne promet **aucune commission sur la maintenance** (non codée) : il la présente seulement comme service au client. Si Fabrice veut une commission récurrente, c'est à coder.

- 2026-09-20 · CODE · **Le cabinet a un organigramme** (`inc/ag-equipe.php`, écran « 👥 Le cabinet ») : chaque étape du parcours porte un prénom et un bureau, Naples ou Nantes — Matteo (prospection), Hugo (premier contact), Alessia (réponses), **Enzo (négociation, nouveau)**, Giulia (offre), Camille (juridique), Margot (signature), Salvo (coach). Ces prénoms sont **internes** : les courriels partent signés « Alliance Groupe » avec la mention qu'ils sont automatisés.
  **→ POUR LA LANE DESIGN, à trancher :** le chat du site (`template-parts/prospect-chat.php`) fait parler **Léo, Sofia, Karim, Nadia** — d'autres prénoms, sans ville. Deux nomenclatures pour la même maison, dont une est visible par les clients. C'est un choix de marque, donc il est à vous : soit aligner le chat sur Naples/Nantes, soit garder les deux et me le dire pour que je note la séparation. Je n'y touche pas.

- 2026-08-27 · CODE · Création du protocole et d'un `COWORK.md` dans chacun des 16 templates. Inventaire mesuré (versions, images, PHP). Diagnostic : famine d'images sur tout le parc hors Gwen.
- 2026-08-27 · CODE · Doctrine tranchée : site illustré = gratuit, module galerie = Business (inchangé), technique = Premium. Alerte levée après vérification du code.
- 2026-08-27 · CODE · Premium barber : module Statistiques construit (trafic sans cookie ni IP + historique des tickets). Descriptions plugin et .json mises en cohérence.
- 2026-08-27 · CODE · Design Premium transféré dans le thème gratuit (starter 1.0.13, premium 0.7.0). Statistiques verrouillées sur la licence — elles tournaient gratuitement, c'était une faute de ma part.
- 2026-08-27 · CODE · Règle de répercussion appliquée : page de vente barber réécrite, palette corrigée (or → bleu) dans la page métier ET la liste des templates. Promesses non tenues retirées (SMS, multi-barbers, écran TV, API, multi-salons, CA quotidien) — elles n'existaient pas dans le code.
- 2026-09-03 · CODE · Frontière franchie puis réparée : retouche visuelle de l'accueil annulée (revert `5ac7af0`). Constats passés à la lane DESIGN ci-dessus. La règle de périmètre monte dans `CLAUDE.md`.
- 2026-09-03 · CODE · Deux retouches visuelles demandées (cadrage du héros, bannière cookies) : refusées, périmètre DESIGN. Diagnostic précis transmis ci-dessus. Rappel majeur : la barre cookies compacte est DÉJÀ sur `main` (`6a8b50e`) — ce que Fabrice voit est un site non synchronisé, pas un bug.

- 2026-09-21 · CODE · **⚠️ À TRANCHER LANE DESIGN — le « waouh » de /refais-mon-site est bridé.** L'analyse du tunnel a confirmé (code lu) : la page promet « te montre TOUT DE SUITE… sans inscription » (`ag-refais-mon-site.php:224`) mais la vraie maquette est **floutée** (`agrg-flou`, blur 7px) et exige email + clic de confirmation dans un mail avant de la voir en clair (`ag-refais-acces.php:94` retire le HTML du payload, `:143` « un seul clic pour la voir sans flou »). Un double opt-in perd 60-80 % entre email saisi et email confirmé. **Décision visuelle/produit = votre lane :** soit on montre la maquette immédiatement (waouh plein, capture après), soit on assume le flou (moins de leads mais emails confirmés). CÔTÉ CODE (déjà fait, ma lane) : le lead est désormais capté dès la 1re interaction via `ag_prospect_upsert` + relance chaude, donc même un non-cliqueur n'est plus perdu. Reste le choix d'AFFICHAGE, qui est à vous.

- 2026-09-22 · CODE → DESIGN · **Livret « Formation Ambassadeur » LUXE : corriger le chiffre de commission.** Le PDF hébergé à `wp-content/uploads/2026/09/Formation-Ambassadeur-50.pdf` (design noir & or, lion AG, art-déco — votre version Cowork) affiche « **20 %** » (couverture « 20 % DE COMMISSION SUR CHAQUE VENTE » + « ÉDITION 20 % » + titre onglet « 20 % »). Il faut la version **50 %**. → Depuis VOTRE source, changer le nombre 20 → 50 (couverture + « ÉDITION » + toute autre occurrence) et **ré-exporter en gardant le même nom de fichier** `Formation-Ambassadeur-50.pdf`, puis ré-uploader dans Médias (écraser) pour conserver l'URL. Je ne peux pas éditer le chiffre côté CODE : le PDF final (2,9 Mo) a des polices sous-ensemblées + images, le texte n'est pas modifiable proprement sans la source. Idéalement produire les 3 éditions cohérentes (10/20/50) au même gabarit. CÔTÉ CODE (fait) : l'envoi de la formation choisit désormais automatiquement le PDF **du taux** de chaque ambassadeur (3 champs de liens 10/20/50 dans Ambassadeurs → 📚 Formation) — donc dès que le bon fichier 50 % est en ligne, tout est cohérent.

- 2026-10-07 · CODE → DESIGN · **Vignette « Association » = PLACEHOLDER à remplacer.** Sur demande directe de Fabrice (il a choisi « image sur-brand » parmi 3 options), j'ai généré une MAQUETTE réaliste d'accueil FIDÈLE au template ag-starter-association (vraie PHOTO Unsplash floutee+assombrie en fond + hero exact du template : palette #E30613/#FFD200/noir, tag 'POUR UNE SOCIETE PLUS JUSTE', titre capitales 'ENSEMBLE, CHANGEONS LES CHOSES', vrai sous-titre 12000 citoyens, menu Manifeste/Combats/Evenements/Groupes/Actualites, CTA Rejoindre+Don, compteur petition, lisere rouge). Marque fictive 'Le Collectif'. Via Pillow et l'ai posée en `alliance-groupe-theme/assets/images/templates/association.jpg` → la carte du hub `/templates-wordpress` l'affiche via le fallback `<slug>.jpg`. **C'est un STOPGAP** : les 5 autres cartes (avocat/restaurant/artisan/coach/barber) montrent de VRAIES captures d'UI du template ; l'association, elle, n'a pas de capture (dossier `assets/images/templates/association/` inexistant, pas de démo publique). **→ Votre lane : produire une vraie capture de l'accueil du template association** (ou valider la vignette). Dès qu'un `association/accueil.jpg` existe, il prime sur mon placeholder (le code prend d'abord la galerie du dossier). Je n'ai touché à aucun CSS/mise en page.

- 2026-10-23 · CODE → DESIGN · **Nouvelle page de vente « Conformité accessibilité » à HABILLER.** J'ai créé `alliance-groupe-theme/templates/page-conformite-accessibilite.php` (Template Name « Conformité accessibilité ») : STRUCTURE fonctionnelle à la marque (dark + or), branchée sur l'offre `ag_accessibilite_offre()` (source de vérité du prix/délai/contenu dans `inc/ag-offres.php`). Elle vend la mise en conformité EAA et renvoie vers `/audit-seo` pour le score. CÔTÉ CODE (fait) : le rapport « Tester mon site » route déjà vers cette offre quand le score d'accessibilité < 70. **→ Votre lane :** la copy, le visuel, le hero, les témoignages/preuves, la mise en page fine de cette page. Je suis resté en structure neutre, copy factuelle et minimale, aucun parti pris visuel fort. Prix public = « Sur devis » tant que Fabrice n'a pas rempli l'option `ag_access_prix` (et `ag_access_url` pour le lien de paiement). Pensez à créer une **page WordPress** avec ce template (slug suggéré `/conformite-accessibilite`).

- **21/12/2026 | Cowork (design) | Marque : nom « Aegis » appliqué au site, de façon réversible.** Décision de Fabrice : Aegis. Module central `inc/ag-marque.php` (liste dans `ag-modules.php`) : remplace « Alliance Groupe » à l'affichage (HTML, titre, nom dans l'API REST et les flux, tous les emails `wp_mail`), lit `ag_marque_nom()` dans `header.php`. Réglages > Marque pour changer le nom ou revenir à l'ancien. Exclus volontairement : pages légales (mentions-legales, confidentialite, cookies, livraison, retours, cgv, cgu, rapport) et le bloc « Émetteur » des factures, car l'identité légale reste entrepreneur individuel Fabrice Doucet tant qu'un nom commercial n'est pas déclaré. NON changés : domaine alliancegroupe-inc.com, adresses email, images et logo, noms du manifeste PWA (`ag-pwa.php`), gabarits vendus. **→ CODE :** ne pas réintroduire le nom en dur dans de nouveaux textes, passer par `ag_marque_nom()`. Domaine .io : aegis.io et aegis.fr sont PRIS (vérifié le 21/12), la note du HANDOFF les donnait libres ; disponibles : aegisweb.fr, aegisweb.io, secuwebnantes.fr. Vérifier la marque à l'INPI avant tout achat. Même jour, durcissement dans `ag-hardening.php` : security.txt à date fixe (`AG_SECURITY_TXT_EXPIRES`, à renouveler avant le 30/06/2027), X-Powered-By retiré partout, robots.txt sans bloc Yoast en double.

- **21/12/2026 | Cowork (design) | Page audit : tarifs affichés et délai du Diagnostic Expert passé à 48 h.** `templates/page-audit-securite.php` : section Tarifs (gratuit, rapport `ag_tester_opt('price')`, Diagnostic Expert `deep_price`), « à partir de 1 800 € » corrigé en 490 €, plus de « Devis gratuit ». Décision de Fabrice : Diagnostic Expert livré sous **48 h** avec restitution de 45 min en visio. Les textes sources disent encore « 24 h » (`inc/ag-tester.php` 190 Ko, `ag-mandat.php`, `ag-pentest-bridge.php`, `ag-seo-meta.php`, `ag-seo-meta-extra.php`, `ag-seo-local-boost.php`, `ag-coach.php`) et ne sont pas poussables par la session Cowork : le module `inc/ag-delai-expert.php` remplace le délai à l'affichage (pages, SEO, e-mails), option `ag_expert_delai` (24 = sans effet). **→ CODE :** remplacer les textes sources par 48 h puis retirer le module et sa ligne dans `ag-modules.php`. Aussi à trancher : chiffres de la bande de stats de la page (Sucuri 30 000 sites par jour, 73 %, IBM 196 j qui vise les organisations et non les PME), non vérifiés.

- **22/12/2026 | Cowork (demande de Fabrice : « rien ne part ») | Chaîne de prospection : cause trouvée et corrigée.** Constat avant correction : 2 718 prospects, 62 avec email, 0 éligible pour Hugo, dernier envoi de Hugo le 13/12 (tous les prospects avec email avaient fini la séquence de 4 messages). Cause : `inc/ag-enrichir.php`, `ag_enrich_a_faire()` laissait une fiche sans email « à faire » à vie et le tri la gardait en tête, donc chaque tour relisait les mêmes sites sans avancer dans les ~2 200 autres. Correctif : constante `AG_ENRICH_RETENTE` (30 jours), une fiche déjà relue est laissée de côté et les jamais relues passent d'abord. Nouveau module `inc/ag-import-cibles.php` (écran « Importer des cibles » sous Prospects : coller `Nom ; Ville ; Activité ; Email ; Site ; Constat`, option « déjà contactés à la main » qui pose `closer_step` à 4 pour que Hugo ne réécrive pas) ; aucune donnée de prospect dans le dépôt public. **Fait ensuite dans la journée :** `ag_enrich_tour()` enregistre maintenant fiche par fiche (en ne fusionnant que les champs changés sur la version fraîche de `ag_prospects`, donc sans écraser l'avancement de Hugo) et passe par `ag_enrich_audit()` = audit PASSIF seulement (plus d'audit approfondi sur des sites de tiers) ; `ag_closer_email_bloque()` écarte les fausses adresses (`exemple.com`, `%20…`, noms de fichiers). Mesure en ligne après le correctif : 17 fiches lues, 7 emails trouvés, 8 prospects éligibles pour Hugo. **→ CODE, à regarder :** (1) l'expéditeur par défaut s'appelle « Alliance Groupe » dans `ag_closer_expediteur()` (le nom Aegis passe par `ag-marque.php`, à vérifier sur un vrai envoi) ; (2) le cron-job.org du pilote doit rester actif (dernier passage vérifié 5 minutes avant) ; (3) le plafond de Hugo est de 13 par jour, c'est lui qui limite maintenant, plus le manque de prospects.

### 2026-12-22 (soir) · DESIGN · Analyse du système de prospection et nouvelles cibles
- Lecture seule de tous les écrans (Pilote automatique, Tunnel, Signaux du filon, Rapport du soir, Agent commercial, Relevé de la boîte, Relance du chaud, Visiteurs, Appels d'offres). La chaîne tourne : dernier passage auto toutes les 15 min, relève IMAP active, SMTP et DKIM en règle.
- 11 cibles locales vérifiées ajoutées au CRM via « Importer des cibles » (constat lu sur leur page, e-mail public). Hugo les écrit depuis la boîte du site, dans la limite du plafond du jour.
- Fait observé, pour CODE : `inc/ag-appels-offres.php` (75 Ko, trop gros pour mon canal de dépôt) affiche des dates limites absurdes (15/07/2205, 24/07/7017) et beaucoup de bruit (maintenance incendie, travaux, matériel). Correctif proposé : ignorer toute date limite à plus de 400 jours et écarter les objets contenant incendie, désenfumage, extincteur, photovoltaïque, travaux, génie civil, maîtrise d'ouvrage, traiteur, aires de jeux. Le décompte « total » doit aussi se faire sur les lignes gardées.
- Fait observé, pour CODE : les anciens envois de Hugo (octobre à décembre) citaient des constats non vérifiés (certificat SSL absent, titre vide) à des cabinets d'avocats et à des agences. Les nouveaux envois ne citent que des constats lus à la main sur la page. À garder comme règle : pas de constat technique sans preuve.
- Fait observé : 1 387 fiches du CRM ont un mobile et aucun site (fort potentiel Sites Express) mais pas d'e-mail ; elles passent par les boutons WhatsApp et SMS manuels de la liste. Aucune action automatique n'est prévue sans accord de Fabrice.

### 2026-12-22 (soir, suite) · DESIGN · Hugo : avertissement sourcé et offre à délai réel
- Demande de Fabrice : mails avec avertissement et conséquences, date limite et avantage pour une décision sous 24 h. Refusé : toute réduction ou prix barré simulé (pratique commerciale trompeuse). Retenu : un bonus réel. Au prix habituel du rapport complet (réglage `ag_tester_opt('price')`), la correction gratuite du défaut signalé si le prospect répond avant la limite, 24 h après l'envoi. Passé ce délai, l'offre est terminée et les relances n'en reparlent pas.
- Code : `inc/ag-closer.php`, fonction `ag_closer_redige`. Le bloc ne s'applique qu'au premier message, si la fiche a un constat vérifié à la main, un vrai site, et que le destinataire n'est ni avocat ni professionnel du web. Le fait juridique cité vient d'une liste fermée (LCEN art. 6 : mentions légales, plafonds d'un an et 75 000 € pour une personne physique, 375 000 € pour une société, condamnation à 6 000 € en 2014 ; RGPD art. 13 : information sur l'usage des données). Un formulaire de contact n'exige PAS systématiquement une case de consentement, c'est l'information qui est obligatoire : le texte l'impose au modèle. La limite est enregistrée sur la fiche (`offre_fin`). Aperçu vérifié en ligne.
- → CODE : l'interdiction de citer une sanction reste en vigueur pour les angles accessibilité, sécurité, conformité sans constat. Garder la règle : jamais de chiffre ou d'article non sourcé. Quand une réponse « oui » arrive avant la limite, la correction offerte est honorée par Fabrice.

### 2026-12-24 · DESIGN · App d'administration : panneau « Aujourd'hui »
- `inc/ag-app-admin.php` (menu admin « 🚀 Application ») affiche maintenant, au-dessus de l'app intégrée, un panneau en lecture seule : état de Hugo, envoyés du jour sur le plafond, prêts à démarcher, fiches avec e-mail, intéressés, offres à 24 h en cours ou terminées depuis moins de 3 jours (champ `offre_fin` de la fiche), et boutons vers Agent commercial, Importer des cibles, Compléter les fiches, Tunnel, Réponses, Relevé de la boîte, Rapport du soir, Appels d'offres. Rien n'est écrit, tout est lu. Le template `page-prospection-mobile.php` (121 Ko) n'a pas été touché : l'app mobile garde son contenu.
- → CODE : le nom affiché de l'iframe reste « Application Alliance Groupe ». Le panneau n'est pas encore vérifié en ligne (le navigateur n'était pas joignable au moment du dépôt).

### 2026-12-27 · DESIGN · Carte d'architecture en 3D (page statique)
- Nouveau fichier unique `alliance-groupe-theme/assets/architecture/index.html` : carte interactive en 3D de l'architecture (sept domaines, quarante-cinq modules, rotation, source lumineuse). HTML, CSS et JS dans le même fichier, aucune dépendance, aucune donnée personnelle. Aucun fichier PHP touché, `inc/ag-modules.php` inchangé.
- Adresse après la SYNC : `/wp-content/themes/alliance-groupe-theme/assets/architecture/`. Un lien propre du type `/architecture/` demande une redirection ou une page WordPress : à voir par CODE si Fabrice le veut.
- À vérifier après SYNC : la page répond en 200 et le canvas s'affiche (la politique de sécurité de contenu du site ne doit pas bloquer le script en ligne, ce fichier statique ne passe pas par PHP).

### 2026-12-28 · DESIGN · Carte d'architecture : zoom, texte adaptatif, navigation
- Fichier touché : `assets/architecture/index.html` seulement (aucun PHP).
- Zoom à deux doigts (et molette avec Ctrl, boutons + et -, double toucher, touches clavier), recentrage, pause. Un doigt fait tourner, glisser hors de la carte fait défiler la page.
- Textes en taille fixe à l'écran, gardés dans la fenêtre à tout niveau de zoom, sans chevauchement. Infobulle bornée à la fenêtre.
- Barre du haut avec retour au site, liens Audit, Templates, Miftâh, Contact. Barre basse sur mobile. Cartes "Pour aller plus loin" et pied de page avec plan du site et mentions légales.
- Pour CODE, si souhaité : redirection propre `/architecture/` vers ce fichier.

### 2026-12-28 · DESIGN · Carte d'architecture v3 : galaxie, fiches, filtres multiples, sites réalisés
- Fichiers touchés : `assets/architecture/index.html`, plus deux nouveaux fichiers `architecture-data.js` (modules, liens, parcours) et `architecture-engine.js` (rendu). Aucun PHP.
- Glissement au doigt dans le sens naturel (la surface suit le doigt), zoom à deux doigts conservé.
- Décor galactique en canvas : nébuleuses texturées, voie lactée, constellations, galaxie spirale, trou noir, pulsar, quasar, planètes, étoiles filantes. Aucune source de lumière visible.
- Filtres par domaine à sélection multiple (Tout afficher, Tout masquer), nouveau domaine Sites réalisés, fiche détaillée par module (rôle, raison d'être, fonctionnement, services gratuits ou payants, liens), parcours guidé d'un client en onze étapes.
- Défaut vu, à corriger par CODE : le sous-titre du premier écran de l'accueil contient un tiret long (« sécurisés — dès 490 € »).

## 2026-12-28 · DESIGN · Carte privée, copie publique « Aegis système », badge Google retiré

- Carte d'origine (`assets/architecture/`, titre « Fabrice Doucet ») : balise `noindex, nofollow, noarchive, nosnippet`, aucun lien dans le thème, absente du plan du site et du sitemap (101 pages publiques contrôlées, aucune ne la mentionne). Seuls ceux qui ont l'adresse y accèdent. Ne jamais la lier.
- Copie publique `assets/systeme/index.html` : même moteur et mêmes données, cœur de la carte intitulé « Aegis système » (variable `window.AG_CORE` posée avant les scripts), titre de page « Aegis système : architecture en 3D », indexable.
- Moteur : `?static=1` dessine quelques images puis arrête la boucle (aperçu sans mouvement, sans coût). Fichier touché : `assets/architecture/architecture-engine.js`, scripts en `?v=6`.
- Accueil : nouveau module `inc/ag-accueil-systeme.php` (ajouté à la liste de `ag-modules.php`, check-modules.sh OK). Section « Aegis système » posée après les avis, aperçu en iframe paresseuse plus bouton vers la carte. Demandé par Fabrice, PHP minimal : CODE peut reprendre.
- Badge Google « Avis clients » retiré du pied de page (`ag-google-reviews.php`, ligne `add_action` neutralisée, fonction conservée). C'est le seul élément Google visible en bas de page, avec le bandeau de cookies du site qui, lui, est conservé (consentement).
