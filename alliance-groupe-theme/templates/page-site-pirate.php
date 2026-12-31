<?php
/**
 * Template Name: Site piraté
 *
 * Page d'arrivée pour quelqu'un dont le site vient d'être piraté : il lit sur son
 * téléphone, il est pressé. Ordre voulu : appeler, premiers gestes, signes, ce qu'on
 * fait et à quel prix, questions fréquentes, puis la suite (maintenance).
 *
 * Aucune promesse non tenue : pas de permanence 24 h/24, pas de délai de nettoyage,
 * pas d'avis. Seul prix fixe = le Diagnostic Expert (réglage ag_tester_opt). Le
 * nettoyage est sur devis, accepté avant de commencer.
 *
 * Valeurs par support (REGLES-CONCEPTION.md) :
 * - Mobile, jusqu'à 600 px : gouttière 20 px, 1 colonne, boutons pleine largeur, images 1000 px, parallaxe 24 px.
 * - Tablette, 601 à 1024 px : signes, étapes et questions sur 2 colonnes, parallaxe 45 px.
 * - PC, 1025 px et plus : signes sur 3 colonnes, gestes à côté d'une photo fixe, images 1920 px, parallaxe 80 px.
 * Toutes les sections partagent le même bord gauche.
 * Parallaxe : transform calculé avec requestAnimationFrame, seulement quand le bandeau est à
 * l'écran ; image fixe si le visiteur demande moins d'animations.
 * Images : assets/images/site-pirate/ (versions allégées de assets/images/securite/).
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$ag_img    = get_template_directory_uri() . '/assets/images/site-pirate/';
/* Fond en parallaxe : décoratif, donc texte alternatif vide. */
$ag_fond   = function ( $nom, $premier = false ) use ( $ag_img ) {
	$u = esc_url( $ag_img . $nom );
	echo '<div class="ag-pirate__fond" aria-hidden="true"><img data-ag-plx src="' . $u . '-1920.webp" srcset="' . $u . '-1000.webp 1000w, ' . $u . '-1920.webp 1920w" sizes="100vw" width="1920" height="1280" alt="" decoding="async" ' . ( $premier ? 'fetchpriority="high"' : 'loading="lazy"' ) . '></div>';
};
$ag_test   = home_url( '/tester-mon-site' );
$ag_maint  = home_url( '/maintenance' );
$ag_msg    = add_query_arg( 'offre', 'site-pirate', home_url( '/contact' ) ) . '#ag-contact-form';
$ag_diag   = function_exists( 'ag_tester_opt' ) ? (float) str_replace( ',', '.', (string) ag_tester_opt( 'deep_price' ) ) : 290;
$ag_diag_t = $ag_diag > 0 ? number_format_i18n( $ag_diag ) . ' €' : 'sur devis';
$ag_plans  = function_exists( 'ag_maintenance_plans' ) ? ag_maintenance_plans() : array();
$ag_abo    = (string) ( $ag_plans['serenite']['prix'] ?? '29' );

$ag_signes = array(
	array( 'Google affiche un avertissement', '« Site trompeur » ou « Ce site a peut-être été piraté » sous votre nom.' ),
	array( 'Vos visiteurs sont redirigés', 'Le site ouvre une page de jeux, de pharmacie ou de faux gain. Parfois seulement sur téléphone.' ),
	array( 'Des pages inconnues apparaissent', 'Dans Google, votre site montre des titres en japonais ou des produits que vous ne vendez pas.' ),
	array( 'Un compte administrateur en trop', 'Un utilisateur que personne n\'a créé, ou votre mot de passe qui ne marche plus.' ),
	array( 'L\'hébergeur a coupé le site', 'Il a détecté des fichiers malveillants ou un envoi massif de spam.' ),
	array( 'Vos mails arrivent en indésirables', 'Votre domaine a servi à envoyer du spam et se retrouve sur liste noire.' ),
);

$ag_gestes = array(
	array( 'N\'effacez rien', 'Les fichiers modifiés montrent par où c\'est entré. Faites des captures d\'écran et notez l\'heure.' ),
	array( 'Prévenez votre hébergeur', 'Demandez-lui de mettre le site hors ligne et de garder les journaux d\'accès et les sauvegardes.' ),
	array( 'Changez les mots de passe', 'Hébergeur, administration du site, base de données, FTP et boîte mail. Depuis un appareil sain, un mot de passe différent à chaque fois.' ),
	array( 'Gardez une copie du site infecté', 'Avant toute restauration. Une sauvegarde remise en place sans corriger la faille peut être piratée à nouveau.' ),
	array( 'Ne payez pas de rançon', 'Payer ne garantit pas de récupérer vos données. L\'État propose une aide gratuite sur 17cyber.gouv.fr.' ),
);

$ag_etapes = array(
	array( 'On regarde ensemble', 'Vous appelez ou vous écrivez. On vous dit ce qu\'on voit de l\'extérieur et ce qu\'il faut faire tout de suite.', 'Gratuit' ),
	array( 'Diagnostic Expert', 'Avec votre autorisation écrite, on cherche les failles et la porte d\'entrée. Vous recevez un rapport et un plan de correction chiffré.', $ag_diag_t ),
	array( 'Nettoyage et correction', 'Fichiers malveillants retirés, comptes inconnus supprimés, faille corrigée, site remis en ligne. Le prix est fixé avant de commencer.', 'Sur devis' ),
	array( 'Retour dans Google', 'Si Google a signalé le site, on demande un nouvel examen une fois tout nettoyé. La décision et le délai appartiennent à Google.', 'Compris dans le devis' ),
);

$ag_faq = array(
	array( 'Combien coûte le nettoyage d\'un site piraté ?', 'Cela dépend de l\'étendue des dégâts et des sauvegardes disponibles. Le premier échange est gratuit, le Diagnostic Expert coûte ' . $ag_diag_t . ', et le nettoyage fait l\'objet d\'un devis que vous acceptez ou non avant tout travail.' ),
	array( 'En combien de temps mon site peut-il revenir ?', 'Avec une sauvegarde saine, c\'est bien plus rapide. Sans sauvegarde, il faut nettoyer fichier par fichier. On vous donne un délai après avoir regardé, pas avant.' ),
	array( 'Dois-je prévenir la CNIL ?', 'Si des données personnelles ont pu être touchées (clients, formulaires, comptes) et qu\'il existe un risque pour ces personnes, la violation doit être notifiée à la CNIL dans les 72 heures après l\'avoir constatée. En cas de doute, notez ce que vous savez et consultez cnil.fr.' ),
	array( 'Faut-il porter plainte ?', 'C\'est conseillé. Et si vous avez une assurance qui couvre les cyberattaques, la plainte doit être déposée dans les 72 heures après la découverte pour être indemnisé.' ),
	array( 'Intervenez-vous sur un site que vous n\'avez pas créé ?', 'Oui. Il nous faut votre accord écrit et les accès à l\'hébergement et au site.' ),
	array( 'Restaurer une ancienne sauvegarde suffit-il ?', 'Rarement. La faille est toujours là, et la sauvegarde peut déjà contenir le fichier malveillant. Il faut corriger la cause en même temps.' ),
);
/* Données structurées FAQPage : écrites en pied de page par inc/ag-securite-boost.php,
   à partir du texte réellement affiché ici. */
$GLOBALS['ag_secu_faq'] = $ag_faq;

get_header();
?>
<main class="ag-pirate">

	<section class="ag-section ag-pirate__hero">
		<?php $ag_fond( 'hero', true ); ?>
		<div class="ag-container">
			<span class="ag-tag">Site piraté</span>
			<h1 class="ag-pirate__h1">Votre site est piraté&nbsp;? <em>On vous aide à le remettre en état.</em></h1>
			<p class="ag-pirate__lead">Appelez, on regarde ensemble. Vous saurez quoi faire tout de suite, et vous aurez un prix avant le moindre travail.</p>
			<div class="ag-pirate__btns">
				<a href="tel:+33744829516" class="ag-btn-gold">Appeler le 07&nbsp;44&nbsp;82&nbsp;95&nbsp;16</a>
				<a href="<?php echo esc_url( $ag_msg ); ?>" class="ag-btn-ghost">Écrire un message</a>
			</div>
			<p class="ag-pirate__note">Pas de réponse&nbsp;? Laissez un message avec l'adresse du site, on vous rappelle sous 24&nbsp;h ouvrées. Basé à Nantes, intervention à distance partout en France.</p>
		</div>
	</section>

	<section class="ag-section ag-section--graphite" id="premiers-gestes">
		<div class="ag-container">
			<span class="ag-tag">Maintenant</span>
			<h2 class="ag-pirate__h2">Les 5 premiers gestes</h2>
			<div class="ag-pirate__duo">
			<ol class="ag-pirate__gestes">
				<?php foreach ( $ag_gestes as $g ) : ?>
					<li><h3><?php echo esc_html( $g[0] ); ?></h3><p><?php echo esc_html( $g[1] ); ?></p></li>
				<?php endforeach; ?>
			</ol>
			<img class="ag-pirate__photo" src="<?php echo esc_url( $ag_img . 'ecran-900.webp' ); ?>" alt="Une personne devant un écran rempli de lignes de code" width="900" height="1350" loading="lazy" decoding="async">
			</div>
		</div>
	</section>

	<section class="ag-pirate__bandeau">
		<?php $ag_fond( 'serveur' ); ?>
		<div class="ag-container"><p>N'effacez rien. Ne payez rien. <em>Appelez.</em></p></div>
	</section>

	<section class="ag-section">
		<div class="ag-container">
			<span class="ag-tag">Vous avez un doute</span>
			<h2 class="ag-pirate__h2">Les signes qui ne trompent pas</h2>
			<div class="ag-pirate__signes">
				<?php foreach ( $ag_signes as $s ) : ?>
					<div class="ag-pirate__carte"><h3><?php echo esc_html( $s[0] ); ?></h3><p><?php echo esc_html( $s[1] ); ?></p></div>
				<?php endforeach; ?>
			</div>
			<p class="ag-pirate__note">Rien de tout ça, mais un doute&nbsp;? <a href="<?php echo esc_url( $ag_test ); ?>">Testez votre site gratuitement</a>&nbsp;: le test regarde ce qui est exposé, il ne remplace pas un diagnostic complet.</p>
		</div>
	</section>

	<section class="ag-section ag-section--graphite" id="intervention">
		<div class="ag-container">
			<span class="ag-tag">Ce qu'on fait</span>
			<h2 class="ag-pirate__h2">L'intervention, étape par étape</h2>
			<div class="ag-pirate__etapes">
				<?php foreach ( $ag_etapes as $i => $e ) : ?>
					<div class="ag-pirate__carte">
						<span class="ag-pirate__num" aria-hidden="true"><?php echo (int) ( $i + 1 ); ?></span>
						<h3><?php echo esc_html( $e[0] ); ?></h3>
						<p><?php echo esc_html( $e[1] ); ?></p>
						<strong class="ag-pirate__prix"><?php echo esc_html( $e[2] ); ?></strong>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="ag-pirate__note">TVA non applicable, art. 293 B du CGI. On n'intervient jamais sur un site sans l'accord écrit de son propriétaire.</p>
		</div>
	</section>

	<section class="ag-pirate__bandeau">
		<?php $ag_fond( 'demasque' ); ?>
		<div class="ag-container"><p>Nettoyer ne suffit pas. <em>Il faut aussi fermer la porte d'entrée.</em></p></div>
	</section>

	<section class="ag-section">
		<div class="ag-container">
			<h2 class="ag-pirate__h2">Questions fréquentes</h2>
			<div class="ag-pirate__faq">
				<?php foreach ( $ag_faq as $q ) : ?>
					<div><h3><?php echo esc_html( $q[0] ); ?></h3>
					<p><?php echo esc_html( $q[1] ); ?></p></div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="ag-section ag-section--graphite">
		<div class="ag-container ag-pirate__fin">
			<div>
			<h2 class="ag-pirate__h2">Et pour que ça ne recommence pas</h2>
			<p class="ag-pirate__lead">Mises à jour suivies, sauvegardes quotidiennes, recherche de code malveillant chaque mois. Dès <?php echo esc_html( $ag_abo ); ?>&nbsp;€ par mois, sans engagement.</p>
			<div class="ag-pirate__btns">
				<a href="<?php echo esc_url( $ag_maint ); ?>" class="ag-btn-gold">Voir la maintenance</a>
				<a href="tel:+33744829516" class="ag-btn-ghost">Appeler</a>
			</div>
			</div>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/securite/blason-marbre.webp' ); ?>" alt="" width="734" height="925" loading="lazy" decoding="async">
		</div>
	</section>

</main>

<style>
.ag-pirate .ag-section{padding:clamp(48px,7vw,88px) 0}
.ag-pirate .ag-pirate__hero{padding-top:clamp(120px,14vw,170px)}
.ag-pirate .ag-container{padding-left:20px;padding-right:20px}
/* parallaxe : l'image est plus haute que son cadre, le script la fait glisser */
.ag-pirate{--plx:80px}
.ag-pirate__hero,.ag-pirate__bandeau{position:relative;overflow:hidden;isolation:isolate}
.ag-pirate__fond{position:absolute;inset:0;z-index:-1;overflow:hidden;background:#08080c}
.ag-pirate__fond img{position:absolute;left:0;top:calc(var(--plx) * -1);width:100%;height:calc(100% + var(--plx) * 2);max-width:none;object-fit:cover;object-position:50% 35%;will-change:transform}
.ag-pirate__fond::after{content:"";position:absolute;inset:0;background:rgba(8,8,12,.62)}
.ag-pirate__hero .ag-pirate__fond::after{background:linear-gradient(90deg,rgba(8,8,12,.94) 0%,rgba(8,8,12,.8) 45%,rgba(8,8,12,.3) 100%),linear-gradient(0deg,#08080c 0%,rgba(8,8,12,0) 30%)}
.ag-pirate__bandeau{display:flex;align-items:center;min-height:clamp(260px,42vw,460px);padding:60px 0}
.ag-pirate__bandeau p{margin:0;max-width:18em;font-size:clamp(1.6rem,4.4vw,3rem);line-height:1.2;font-weight:800;color:#fff;text-shadow:0 2px 24px rgba(0,0,0,.6)}
.ag-pirate__bandeau em{display:block;color:#F0CF74;font-style:normal}
.ag-pirate__photo{display:none}
.ag-pirate__fin{display:grid;gap:30px;align-items:center}
.ag-pirate__fin img{width:min(220px,56%);height:auto;margin:0 auto}
.ag-pirate__h1{font-size:clamp(1.9rem,5.4vw,3.4rem);line-height:1.12;margin:16px 0 18px;max-width:17em;overflow-wrap:break-word}
.ag-pirate__h1 em{display:block;color:#D4B45C;font-style:normal;white-space:normal}
.ag-pirate__h2{font-size:clamp(1.5rem,3.8vw,2.4rem);line-height:1.25;margin:14px 0 20px}
.ag-pirate__lead{font-size:clamp(1.05rem,2vw,1.2rem);line-height:1.6;color:rgba(255,255,255,.85);max-width:38em;margin:0}
.ag-pirate__btns{display:flex;flex-wrap:wrap;gap:16px;margin-top:26px}
.ag-pirate__btns{align-items:stretch}
.ag-pirate__btns .ag-btn-ghost{display:inline-flex;align-items:center;padding:14px 26px;border:1px solid #D4B45C;color:#D4B45C;font-weight:700;text-decoration:none}
.ag-pirate__btns .ag-btn-ghost:hover{background:rgba(212,180,92,.12)}
.ag-pirate__btns a{box-sizing:border-box;justify-content:center;text-align:center;margin:0}
.ag-pirate__note{margin:22px 0 0;color:#b3b8c4;font-size:.95rem;line-height:1.6;max-width:46em}
.ag-pirate__note a{color:#D4B45C;text-decoration:underline;text-underline-offset:3px}
.ag-pirate h3{font-size:1.12rem;line-height:1.35;margin:0 0 6px;color:#fff}
.ag-pirate__gestes{list-style:none;counter-reset:g;margin:0;padding:0}
.ag-pirate__gestes li{counter-increment:g;position:relative;padding:18px 0 18px 54px;border-top:1px solid rgba(212,180,92,.22)}
.ag-pirate__gestes li::before{content:counter(g);position:absolute;left:0;top:18px;width:34px;height:34px;border-radius:50%;border:1px solid #D4B45C;color:#D4B45C;font-weight:700;display:flex;align-items:center;justify-content:center}
.ag-pirate__gestes p,.ag-pirate__carte p,.ag-pirate__faq p{margin:0;color:rgba(255,255,255,.82);line-height:1.6}
.ag-pirate__signes,.ag-pirate__etapes{display:grid;grid-template-columns:1fr;gap:16px}
.ag-pirate__carte{background:rgba(255,255,255,.03);border:1px solid rgba(212,180,92,.25);border-radius:14px;padding:22px 20px;display:flex;flex-direction:column}
.ag-pirate__num{color:#D4B45C;font-weight:800;font-size:1.3rem;margin-bottom:6px}
.ag-pirate__prix{color:#D4B45C;margin-top:auto;padding-top:14px}
.ag-pirate__faq{display:grid;gap:26px 48px}
.ag-pirate a:focus-visible{outline:2px solid #EBD48F;outline-offset:4px}
/* bloc de liens ajouté sous la page : même largeur que le reste */
.ag-pirate~.ag-secu-cluster-wrap{max-width:1200px!important}
@media(max-width:600px){.ag-pirate{--plx:24px}.ag-pirate__btns a{width:100%}.ag-pirate__hero .ag-pirate__fond::after{background:linear-gradient(0deg,#08080c 0%,rgba(8,8,12,.78) 45%,rgba(8,8,12,.6) 100%)}}
@media(min-width:601px) and (max-width:1024px){.ag-pirate{--plx:45px}}
@media(min-width:601px){.ag-pirate__signes,.ag-pirate__etapes{grid-template-columns:repeat(2,1fr);gap:20px}.ag-pirate__faq{grid-template-columns:repeat(2,1fr)}.ag-pirate__fin{grid-template-columns:1.4fr 1fr}.ag-pirate__fin img{width:min(320px,100%)}}
@media(min-width:1025px){.ag-pirate__h1 em{max-width:9em}.ag-pirate__hero .ag-pirate__fond img{left:auto;right:0;width:52%}.ag-pirate__hero .ag-pirate__fond::after{background:linear-gradient(90deg,#08080c 48.5%,rgba(8,8,12,.45) 66%,rgba(8,8,12,.15) 100%),linear-gradient(0deg,#08080c 0%,rgba(8,8,12,0) 30%)}.ag-pirate__signes{grid-template-columns:repeat(3,1fr)}.ag-pirate__duo{display:grid;grid-template-columns:1.35fr 1fr;gap:56px;align-items:stretch}.ag-pirate__photo{display:block;width:100%;height:100%;min-height:0;max-height:640px;object-fit:cover;border-radius:16px;border:1px solid rgba(212,180,92,.25)}}
@media(prefers-reduced-motion:reduce){.ag-pirate__fond img{will-change:auto}}
</style>
<script>
/* Parallaxe des fonds : ne tourne que pour les images à l'écran. */
(function () {
	var imgs = [].slice.call(document.querySelectorAll('.ag-pirate [data-ag-plx]'));
	if (!imgs.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	var vus = [], prevu = false;
	function pose() {
		prevu = false;
		var h = window.innerHeight;
		vus.forEach(function (img) {
			var r = img.parentNode.getBoundingClientRect();
			var max = -parseFloat(getComputedStyle(img).top) || 0;
			var t = (r.top + r.height / 2 - h / 2) / ((h + r.height) / 2);
			t = Math.max(-1, Math.min(1, t));
			img.style.transform = 'translate3d(0,' + (-t * max).toFixed(1) + 'px,0)';
		});
	}
	function demande() { if (!prevu && vus.length) { prevu = true; requestAnimationFrame(pose); } }
	var io = new IntersectionObserver(function (es) {
		es.forEach(function (e) {
			var img = e.target.querySelector('[data-ag-plx]'), i = vus.indexOf(img);
			if (e.isIntersecting && i < 0) { vus.push(img); }
			if (!e.isIntersecting && i >= 0) { vus.splice(i, 1); }
		});
		demande();
	});
	imgs.forEach(function (img) { io.observe(img.parentNode); });
	window.addEventListener('scroll', demande, { passive: true });
	window.addEventListener('resize', demande);
})();
</script>
<?php get_footer(); ?>
