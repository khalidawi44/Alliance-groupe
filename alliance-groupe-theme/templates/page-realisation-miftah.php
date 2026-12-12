<?php
/**
 * Template Name: Réalisation, Miftâh
 *
 * Étude de cas : l'application éducative gratuite Miftâh, la clé du Coran.
 * Même mise en page que les autres études de cas (Gwen Services, L.A Environnement).
 * Autonome : CSS et JS inline. Les images sont facultatives : seules celles
 * présentes dans assets/images/realisations/ s'affichent.
 *
 * @package Alliance_Groupe
 */

get_header();
$dir  = get_stylesheet_directory_uri();
$path = get_stylesheet_directory() . '/assets/images/realisations/';
$img  = $dir . '/assets/images/realisations/';
$a    = function ( $f ) use ( $path ) { return file_exists( $path . $f ); };

$galerie = array(
	array( 'miftah-apprendre.webp',   'Apprendre l\'arabe, puis la religion', 'Un parcours de 6 niveaux de l\'alphabet au Coran, la récitation vérifiée au micro et un diplôme à imprimer au nom de l\'élève.' ),
	array( 'miftah-comprendre.webp',  'Comprendre le Coran',                  'Les sourates mot à mot, 1 790 hadiths expliqués avec leur source, l\'histoire et 147 récitateurs sans coupure.' ),
	array( 'miftah-progresser.webp',  'Progresser et créer',                  'Diplômes sourate par sourate, niveaux, badges, et un atelier de calligraphie à colorier puis à imprimer.' ),
	array( 'miftah-logo.webp',        'L\'identité visuelle',                 'Le symbole, la version verticale avec le nom en arabe et le sceau pour les réseaux sociaux.' ),
);
?>
<style>
  .rp{--gold:#d4b45c;--gold-hi:#f4d06f;--ink:#05050a;--panel:#0b0b12;--text:#eef1f6;--muted:#9aa3b4;
      --serif:"Playfair Display",Georgia,serif;
      background:var(--ink);color:var(--text);overflow-x:hidden}
  .rp *{box-sizing:border-box}
  .rp img{display:block;max-width:100%}
  .rp .wr{max-width:1180px;margin:0 auto;padding:0 26px}
  .rp .eb{font-size:.7rem;letter-spacing:.34em;text-transform:uppercase;color:var(--gold);font-weight:700}
  .rp h1,.rp h2,.rp h3{font-family:var(--serif);font-weight:500;line-height:1.05;margin:0}
  .rp em{font-style:italic;color:var(--gold-hi)}
  .rp p{margin:0;line-height:1.7;color:var(--muted)}
  .rp a{color:inherit}
  .rp .bt{display:inline-block;background:linear-gradient(120deg,var(--gold),var(--gold-hi));color:#1a1206;font-weight:800;
     text-decoration:none;border-radius:999px;padding:15px 32px;font-size:.96rem;
     box-shadow:0 18px 44px -18px rgba(212,180,92,.75);transition:transform .25s,box-shadow .25s}
  .rp .bt:hover{transform:translateY(-2px);box-shadow:0 24px 54px -20px rgba(212,180,92,.95)}
  .rp .bt--g{background:transparent;color:var(--text);border:1px solid rgba(255,255,255,.22);box-shadow:none;font-weight:600}
  .rp .bt--g:hover{border-color:var(--gold)}

  .rp__hero{position:relative;padding:clamp(96px,15vh,170px) 0 clamp(40px,7vh,80px);text-align:center;overflow:hidden}
  .rp__halo{position:absolute;left:50%;top:34%;transform:translate(-50%,-50%);width:min(96vw,1200px);height:70vh;pointer-events:none;
     background:radial-gradient(closest-side,rgba(40,70,150,.28),transparent 70%)}
  .rp__hero h1{font-size:clamp(2.4rem,6.4vw,5rem);letter-spacing:-.02em;margin:14px 0 18px}
  .rp__lead{max-width:62ch;margin:0 auto;font-size:clamp(1rem,2.1vw,1.14rem)}
  .rp__tags{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin:26px 0 34px}
  .rp__tags span{border:1px solid rgba(212,180,92,.34);border-radius:999px;padding:8px 18px;font-size:.8rem;color:#cdd4e2}
  .rp__maq{position:relative;z-index:2;max-width:1080px;margin:0 auto;border-radius:20px;overflow:hidden;
     border:1px solid rgba(212,180,92,.22);box-shadow:0 70px 130px -60px rgba(0,0,0,.95)}
  .rp__maq img{width:100%;height:auto}
  .rp__cta{display:flex;gap:14px;justify-content:center;flex-wrap:wrap;margin-top:34px}

  .rp__fiche{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px;
     padding:clamp(56px,9vh,110px) 0 clamp(30px,5vh,60px)}
  .rp__fiche article{background:var(--panel);border:1px solid rgba(255,255,255,.08);border-radius:18px;padding:26px 24px 28px}
  .rp__fiche h3{font-size:1.3rem;margin:10px 0 12px}
  .rp__fiche p{font-size:.97rem}
  .rp__fiche ul{margin:12px 0 0;padding-left:18px;color:var(--muted);font-size:.95rem;line-height:1.75}
  .rp__fiche li::marker{color:var(--gold)}

  .rp__gal{padding:clamp(40px,7vh,80px) 0 clamp(60px,10vh,120px)}
  .rp__gal h2{font-size:clamp(1.8rem,4.6vw,3rem);text-align:center;margin-bottom:10px}
  .rp__gal>.wr>p{text-align:center;max-width:56ch;margin:0 auto 44px}
  .rp__shots{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:26px}
  .rp__shot{margin:0;background:var(--panel);border:1px solid rgba(255,255,255,.08);border-radius:16px;overflow:hidden;
     transition:border-color .35s,transform .35s}
  .rp__shot:hover{border-color:rgba(212,180,92,.5);transform:translateY(-4px)}
  .rp__shot img{width:100%;height:auto}
  .rp__shot div{padding:16px 18px 20px}
  .rp__shot b{display:block;font-size:1rem;margin-bottom:6px}
  .rp__shot span{color:var(--muted);font-size:.88rem;line-height:1.5}

  .rp__mob{display:grid;grid-template-columns:1.1fr .9fr;gap:clamp(26px,5vw,70px);align-items:center;
     padding:clamp(50px,8vh,100px) 0;border-top:1px solid rgba(255,255,255,.07)}
  .rp__mob h2{font-size:clamp(1.7rem,4.2vw,2.8rem);margin-bottom:16px}
  .rp__phone{justify-self:center;width:min(74vw,300px);border:10px solid #0e0e12;border-radius:38px;overflow:hidden;
     box-shadow:0 60px 110px -50px rgba(0,0,0,.95),0 0 0 1px rgba(212,180,92,.25)}
  .rp__phone img{width:100%;height:auto}

  .rp__fin{text-align:center;padding:clamp(60px,11vh,140px) 0;border-top:1px solid rgba(255,255,255,.07)}
  .rp__fin h2{font-size:clamp(1.9rem,5vw,3.4rem);margin-bottom:18px}
  .rp__fin p{max-width:50ch;margin:0 auto 30px}

  [data-r]{opacity:0;transform:translateY(28px);transition:opacity .8s cubic-bezier(.22,1,.3,1),transform .8s cubic-bezier(.22,1,.3,1)}
  [data-r].vu{opacity:1;transform:none}

  @media(max-width:960px){
    .rp__fiche{grid-template-columns:1fr;gap:18px;padding-top:44px}
    .rp__shots{grid-template-columns:1fr;gap:18px}
    .rp__mob{grid-template-columns:1fr;gap:28px;text-align:center}
    .rp__maq{border-radius:14px}
    .rp__hero{padding-top:clamp(84px,12vh,120px)}
  }
  @media(prefers-reduced-motion:reduce){[data-r]{opacity:1;transform:none;transition:none}}
</style>

<div class="rp">

  <section class="rp__hero">
    <div class="rp__halo"></div>
    <div class="wr">
      <span class="eb" data-r>Réalisation · Application éducative gratuite</span>
      <h1 data-r>Miftâh, <em>la clé du Coran</em></h1>
      <p class="rp__lead" data-r>Une application pour apprendre l'arabe du Coran, puis comprendre sa religion. Parcours en 6 niveaux de l'alphabet au Coran, récitation vérifiée au micro avec diplôme, hadiths sourcés, 147 récitateurs. Conçue, illustrée et hébergée par nos soins, offerte gratuitement.</p>
      <div class="rp__tags" data-r>
        <span>6 niveaux diplômants</span><span>Marche sans connexion</span><span>Récitation vérifiée au micro</span>
      </div>
      <?php if ( $a( 'miftah-maquette.webp' ) ) : ?>
      <div class="rp__maq" data-r>
        <img src="<?php echo esc_url( $img . 'miftah-maquette.webp' ); ?>" alt="L'application Miftâh sur ordinateur, tablette et téléphone" fetchpriority="high">
      </div>
      <?php endif; ?>
      <div class="rp__cta" data-r>
        <a class="bt" href="https://miftahcoran.fr" target="_blank" rel="noopener">Voir le site ↗</a>
        <a class="bt bt--g" href="<?php echo esc_url( home_url( '/devis-instant' ) ); ?>">Je veux la mienne</a>
      </div>
    </div>
  </section>

  <section class="wr">
    <div class="rp__fiche">
      <article data-r>
        <span class="eb">Le besoin</span>
        <h3>Apprendre sans payer</h3>
        <p>Apprendre l'arabe du Coran coûte cher : la plupart des applications sont payantes ou pleines de publicité. L'idée était d'offrir un vrai parcours d'apprentissage, gratuit, qui mène de l'alphabet jusqu'à la lecture et la récitation du Coran.</p>
      </article>
      <article data-r>
        <span class="eb">Ce que nous avons construit</span>
        <h3>Un parcours complet</h3>
        <ul>
          <li>Un parcours d'arabe en 6 niveaux : leçons courtes, quiz, écriture des lettres au doigt, examen et diplôme à chaque niveau.</li>
          <li>La religion en complément : les 114 sourates mot à mot (arabe, phonétique, traduction), 1 790 hadiths expliqués avec leur source, les invocations du quotidien.</li>
          <li>La récitation de mémoire vérifiée verset par verset au micro, avec un diplôme au nom de l'élève pour chaque sourate.</li>
          <li>Un lecteur de Coran avec 147 récitateurs, sans coupure entre les versets.</li>
          <li>Un atelier de calligraphie à colorier et à imprimer, jusqu'au grand format en feuilles A4.</li>
          <li>L'histoire de l'islam et des prophètes.</li>
        </ul>
      </article>
      <article data-r>
        <span class="eb">Sous le capot</span>
        <h3>Simple pour l'utilisateur, solide derrière</h3>
        <ul>
          <li>Une application web installable sur iPhone et Android, sans passer par les stores.</li>
          <li>Elle marche sans connexion, même en mode avion.</li>
          <li>Comptes facultatifs pour retrouver sa progression sur un autre téléphone, avec vérification par e-mail.</li>
          <li>Notifications sur le téléphone.</li>
          <li>Tableau de bord d'administration : statistiques, messages, annonces.</li>
          <li>Nom de domaine, hébergement, référencement Google et identité visuelle complète (logo, déclinaisons, vidéo de présentation).</li>
        </ul>
      </article>
      <article data-r>
        <span class="eb">Le résultat</span>
        <h3>Gratuite, sans publicité</h3>
        <p>Une application complète, rapide et belle, utilisable par tous, sans publicité ni abonnement. Créée fièrement et gratuitement par Alliance Groupe.</p>
      </article>
    </div>
  </section>

  <?php $planches = array_filter( $galerie, function ( $g ) use ( $a ) { return $a( $g[0] ); } ); ?>
  <?php if ( $planches ) : ?>
  <section class="rp__gal">
    <div class="wr">
      <h2 data-r>Écran <em>par écran</em></h2>
      <p data-r>Chaque écran a été pensé pour être lu d'un pouce, de l'alphabet jusqu'à la récitation.</p>
      <div class="rp__shots">
        <?php foreach ( $planches as $g ) : ?>
          <figure class="rp__shot" data-r>
            <img src="<?php echo esc_url( $img . $g[0] ); ?>" alt="<?php echo esc_attr( $g[1] ); ?> : Miftâh" loading="lazy">
            <div><b><?php echo esc_html( $g[1] ); ?></b><span><?php echo esc_html( $g[2] ); ?></span></div>
          </figure>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ( $a( 'miftah-mobile.webp' ) ) : ?>
  <section class="wr">
    <div class="rp__mob">
      <div data-r>
        <span class="eb">Sur le téléphone</span>
        <h2>Pensée pour <em>le pouce</em></h2>
        <p>La plupart des élèves apprennent sur leur téléphone, souvent dans les transports ou le soir. L'application s'installe sans passer par un magasin, marche sans connexion et garde la progression de chacun : une leçon, un quiz, un diplôme.</p>
      </div>
      <div class="rp__phone" data-r>
        <img src="<?php echo esc_url( $img . 'miftah-mobile.webp' ); ?>" alt="L'accueil de Miftâh sur téléphone" loading="lazy">
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="rp__fin">
    <div class="wr">
      <h2 data-r>Un projet <em>comme celui-ci</em> ?</h2>
      <p data-r>Application, site ou outil : on commence par un échange, sans engagement.</p>
      <a class="bt" data-r href="<?php echo esc_url( home_url( '/tester-mon-site' ) ); ?>">Demander mon audit</a>
    </div>
  </section>

</div>

<script>
(function(){
  var els = document.querySelectorAll('.rp [data-r]');
  if (!('IntersectionObserver' in window)) {
    els.forEach(function(e){ e.classList.add('vu'); });
    return;
  }
  var i = 0;
  var ob = new IntersectionObserver(function(entries){
    entries.forEach(function(en){
      if (!en.isIntersecting) return;
      var el = en.target;
      el.style.transitionDelay = ((i++ % 4) * 70) + 'ms';
      el.classList.add('vu');
      ob.unobserve(el);
    });
  }, { threshold: .12, rootMargin: '0px 0px -8% 0px' });
  els.forEach(function(e){ ob.observe(e); });
})();
</script>

<?php get_footer();
