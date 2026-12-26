<?php
/**
 * Template Name: Accueil épurée (audit-first)
 *
 * Home décluttée, audit-first, studio solo. Réutilise l'esthétique
 * « cabinet d'audit » (assets/css/audit-home.css, chargé via functions.php,
 * styles du thème déchargés sur ce template). Standalone (header/footer propres).
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$ag_mail   = 'contact@alliancegroupe-inc.com';
$ag_audit  = home_url( '/ag-audit' );
$ag_create = home_url( '/sites-express' );
$ag_maint  = home_url( '/maintenance' );
$ag_voyage = home_url( '/alliance-groupe' ); // page « Expérience immersive » (slug constaté)
$ag_video  = get_stylesheet_directory_uri() . '/assets/images/video/naples.mp4';
$ag_poster = get_stylesheet_directory_uri() . '/assets/images/cities/naples-1.jpg';
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php wp_head(); ?>
</head>
<body <?php body_class( 'ag-audit-home ag-home-v2' ); ?>>

<header>
  <div class="container">
    <div class="header-inner">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo"><span class="logo-mark"></span>Alliance Groupe</a>
      <nav>
        <ul>
          <li><a href="#projet">Votre projet</a></li>
          <li><a href="#risque">La menace</a></li>
          <li><a href="#methode">Méthode</a></li>
          <li><a href="<?php echo esc_url( $ag_voyage ); ?>">L'expérience</a></li>
          <li><a href="#contact" class="cta-button">Me contacter →</a></li>
        </ul>
      </nav>
    </div>
  </div>
</header>

<style>
.hero{position:relative;overflow:hidden}
.hero-video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;opacity:.45}
.hero-veil{position:absolute;inset:0;z-index:0;background:linear-gradient(180deg,rgba(10,14,20,.55) 0%,rgba(10,14,20,.84) 100%)}
.hero .container{position:relative;z-index:1}
.ag-cybermap{max-width:920px;margin:0 auto 56px}
.ag-cybermap__frame{position:relative;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#05060a;box-shadow:0 30px 70px rgba(0,0,0,.45);aspect-ratio:16/10}
.ag-cybermap__frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
.ag-cybermap__cap{text-align:center;margin-top:14px;color:var(--text-mute);font-family:var(--mono);font-size:12px;letter-spacing:.05em}
@media(max-width:700px){.ag-cybermap__frame{aspect-ratio:1/1}}
</style>

<!-- HERO -->
<section class="hero">
  <video class="hero-video" autoplay muted loop playsinline preload="auto" poster="<?php echo esc_url( $ag_poster ); ?>">
    <source src="<?php echo esc_url( $ag_video ); ?>" type="video/mp4">
  </video>
  <div class="hero-veil"></div>
  <div class="container">
    <div class="hero-meta">Studio web &amp; sécurité · Nantes</div>
    <h1>Je <em>sécurise</em> et je crée<br>des sites qui inspirent confiance.</h1>
    <p class="hero-sub">Un artisan indépendant, un interlocuteur unique. On commence par un audit qui révèle vos failles — puis on corrige, on (re)construit, et on veille. Sans jargon, sans intermédiaire.</p>
    <div class="hero-actions">
      <a href="#contact" class="cta-button">Mon audit gratuit →</a>
      <a href="#creation" class="cta-button ghost">Créer un site</a>
      <span class="small">Réponse sous 24 h · Devis gratuit</span>
    </div>
    <div class="dossier-stamp">
      <strong>Studio · Nantes</strong>
      <div class="ref-line"><span>Sécurité</span><span class="v">Audit · Remédiation</span></div>
      <div class="ref-line"><span>Création</span><span class="v">Sites sur-mesure</span></div>
      <div class="ref-line"><span>Sérénité</span><span class="v">Maintenance</span></div>
    </div>
  </div>
</section>

<!-- LE RISQUE -->
<section class="stats-band" id="risque">
  <div class="container">
    <div class="section-tag">⟶ Pourquoi maintenant</div>
    <h2 class="section-h2">Votre site n'est pas choisi. Il est <em>balayé</em> par des robots.</h2>

    <div class="ag-cybermap">
      <div class="ag-cybermap__frame">
        <iframe src="https://cybermap.kaspersky.com/fr/widget/dynamic/dark" loading="lazy" title="Carte mondiale des cyberattaques en temps réel" allowfullscreen></iframe>
      </div>
      <p class="ag-cybermap__cap">Carte mondiale des cyberattaques, <strong>en direct</strong> · source Kaspersky</p>
    </div>

    <div class="stats-grid">
      <div class="stat">
        <div class="num">37 %</div>
        <div class="label">des victimes de rançongiciel connues de l'ANSSI en 2024 sont des TPE, des PME ou des ETI. C'est la première catégorie touchée.</div>
        <div class="source">Source · ANSSI, Panorama de la cybermenace 2024</div>
      </div>
      <div class="stat">
        <div class="num">91 %</div>
        <div class="label">des failles WordPress recensées en 2025 se trouvent dans les extensions, pas dans WordPress lui-même.</div>
        <div class="source">Source · Patchstack 2025</div>
      </div>
      <div class="stat">
        <div class="num">5 h</div>
        <div class="label">délai médian entre la publication d'une faille WordPress et son exploitation en masse par des robots.</div>
        <div class="source">Source · Patchstack 2025</div>
      </div>
    </div>
  </div>
</section>

<!-- 2 EXPERTISES -->
<section class="audit-section" id="projet">
  <div class="container">
    <div class="audit-header">
      <div>
        <div class="section-tag">⟶ Quel est votre projet ?</div>
        <h2 class="section-h2">Quoi qu'il arrive, <em>ça commence par un audit.</em></h2>
      </div>
      <p>Refonte, nouveau site, ou simplement dormir tranquille : le premier pas est toujours le même. L'audit met les choses au clair — c'est le point de départ, presque obligatoire, vers la sérénité.</p>
    </div>
    <div class="audit-grid">
      <div class="audit-item" id="securite">
        <div class="audit-num">01</div>
        <div class="audit-content">
          <h3>J'ai déjà un site</h3>
          <p>On l'audite, on corrige les failles, puis on le maintient sain dans la durée.</p>
          <span class="severity-tag warn"><a href="<?php echo esc_url( $ag_audit ); ?>" style="color:inherit;">Auditer mon site →</a></span>
        </div>
      </div>
      <div class="audit-item" id="creation">
        <div class="audit-num">02</div>
        <div class="audit-content">
          <h3>Je veux un nouveau site</h3>
          <p>On le conçoit rapide, propre et sécurisé dès le départ — sans dette technique à corriger plus tard.</p>
          <span class="severity-tag warn"><a href="<?php echo esc_url( $ag_create ); ?>" style="color:inherit;">Créer mon site →</a></span>
        </div>
      </div>
      <div class="audit-item">
        <div class="audit-num">03</div>
        <div class="audit-content">
          <h3>Je veux être tranquille</h3>
          <p>Mises à jour, sauvegardes, surveillance : votre site protégé chaque mois, sans y penser.</p>
          <span class="severity-tag warn"><a href="<?php echo esc_url( $ag_maint ); ?>" style="color:inherit;">Voir la maintenance →</a></span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- MÉTHODE -->
<section class="process" id="methode">
  <div class="container">
    <div class="section-tag">⟶ Comment ça marche</div>
    <h2 class="section-h2">Trois temps, <em>zéro mauvaise surprise.</em></h2>
    <div class="process-grid">
      <div class="step">
        <div class="step-num">01</div>
        <h3>J'audite</h3>
        <p>Je révèle les failles de votre site en 48 h. Rapport clair, recommandations chiffrées.</p>
        <div class="duration">Sous 48 h</div>
      </div>
      <div class="step">
        <div class="step-num">02</div>
        <h3>Je corrige ou je crée</h3>
        <p>Je reprends votre site et le sécurise — ou j'en construis un neuf, blindé dès le départ.</p>
        <div class="duration">Sur devis</div>
      </div>
      <div class="step">
        <div class="step-num">03</div>
        <h3>Je maintiens</h3>
        <p>Mises à jour, sauvegardes, monitoring : votre site reste sain dans la durée.</p>
        <div class="duration">Chaque mois</div>
      </div>
      <div class="step">
        <div class="step-num">04</div>
        <h3>Vous êtes tranquille</h3>
        <p>Un seul interlocuteur, joignable, qui connaît votre site. Pas de service client anonyme.</p>
        <div class="duration">Toujours</div>
      </div>
    </div>
  </div>
</section>

<!-- PREUVE -->
<section class="testimonials">
  <div class="container">
    <div class="section-tag">⟶ Quelques chantiers</div>
    <h2 class="section-h2">Des projets <em>concrets</em>, en ligne et vérifiables.</h2>
    <div class="testimonials-grid">
      <div class="testi">
        <div class="testi-quote">Blog et portfolio WordPress pour une photographe portraitiste : navigation pensée pour les images, référencement travaillé article par article.</div>
        <div class="testi-author">
          <div><div class="name">Anna B.</div><div class="role">Photographe portraitiste · Nantes</div></div>
          <a href="https://annaphoto.eu/" class="link" target="_blank" rel="noopener">Voir →</a>
        </div>
      </div>
      <div class="testi">
        <div class="testi-quote">Thème WordPress sur mesure pour un arboriste-grimpeur : une page par prestation, les chantiers en photos avant/après, une page qui explique ce que ça coûte et une autre dédiée aux urgences.</div>
        <div class="testi-author">
          <div><div class="name">L.A Environnement</div><div class="role">Élagage &amp; abattage · Vertou</div></div>
          <a href="https://elagage-vertou.fr/" class="link" target="_blank" rel="noopener">Voir →</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="final-cta" id="contact">
  <div class="container">
    <h2>Découvrons les <em>angles morts</em> de votre site.</h2>
    <p>Audit confidentiel sous 48 h. Devis gratuit. Si l'on ne trouve rien d'exploitable, on vous le dit honnêtement.</p>
    <a href="<?php echo esc_url( 'mailto:' . $ag_mail . '?subject=' . rawurlencode( "Demande d'audit" ) ); ?>" class="cta-button">Demander mon audit →</a>
  </div>
</section>

<footer>
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo"><span class="logo-mark"></span>Alliance Groupe</a>
        <p>Studio indépendant d'audit de sécurité web, de création de sites et de maintenance, basé à Nantes.</p>
      </div>
      <div>
        <h5>Services</h5>
        <ul>
          <li><a href="<?php echo esc_url( $ag_audit ); ?>">Audit de sécurité</a></li>
          <li><a href="<?php echo esc_url( $ag_create ); ?>">Création de site</a></li>
          <li><a href="<?php echo esc_url( $ag_maint ); ?>">Maintenance</a></li>
        </ul>
      </div>
      <div>
        <h5>Studio</h5>
        <ul>
          <li><a href="<?php echo esc_url( home_url( '/a-propos' ) ); ?>">À propos</a></li>
          <li><a href="<?php echo esc_url( 'mailto:' . $ag_mail ); ?>"><?php echo esc_html( $ag_mail ); ?></a></li>
          <li><a href="<?php echo esc_url( home_url( '/mentions-legales' ) ); ?>">Mentions légales</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?php echo esc_html( date( 'Y' ) ); ?> ALLIANCE GROUPE · TOUS DROITS RÉSERVÉS</span>
      <span>NANTES · FRANCE</span>
    </div>
  </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
