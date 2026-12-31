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
 * - Mobile, jusqu'à 600 px : gouttière 20 px (thème : 24), 1 colonne, boutons pleine largeur.
 * - Tablette, 601 à 1024 px : signes et étapes sur 2 colonnes, boutons côte à côte.
 * - PC, 1025 px et plus : signes sur 3 colonnes, étapes sur 2, texte limité à 820 px.
 * Pas d'animation propre à la page.
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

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
		<div class="ag-container ag-pirate__etroit">
			<span class="ag-tag">Maintenant</span>
			<h2 class="ag-pirate__h2">Les 5 premiers gestes</h2>
			<ol class="ag-pirate__gestes">
				<?php foreach ( $ag_gestes as $g ) : ?>
					<li><h3><?php echo esc_html( $g[0] ); ?></h3><p><?php echo esc_html( $g[1] ); ?></p></li>
				<?php endforeach; ?>
			</ol>
		</div>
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

	<section class="ag-section">
		<div class="ag-container ag-pirate__etroit">
			<h2 class="ag-pirate__h2">Questions fréquentes</h2>
			<div class="ag-pirate__faq">
				<?php foreach ( $ag_faq as $q ) : ?>
					<h3><?php echo esc_html( $q[0] ); ?></h3>
					<p><?php echo esc_html( $q[1] ); ?></p>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="ag-section ag-section--graphite">
		<div class="ag-container ag-pirate__etroit">
			<h2 class="ag-pirate__h2">Et pour que ça ne recommence pas</h2>
			<p class="ag-pirate__lead">Mises à jour suivies, sauvegardes quotidiennes, recherche de code malveillant chaque mois. Dès <?php echo esc_html( $ag_abo ); ?>&nbsp;€ par mois, sans engagement.</p>
			<div class="ag-pirate__btns">
				<a href="<?php echo esc_url( $ag_maint ); ?>" class="ag-btn-gold">Voir la maintenance</a>
				<a href="tel:+33744829516" class="ag-btn-ghost">Appeler</a>
			</div>
		</div>
	</section>

</main>

<style>
.ag-pirate .ag-section{padding:clamp(48px,7vw,88px) 0}
.ag-pirate .ag-pirate__hero{padding-top:clamp(120px,14vw,170px)}
.ag-pirate .ag-container{padding-left:20px;padding-right:20px}
.ag-pirate .ag-pirate__etroit{max-width:860px}
.ag-pirate__h1{font-size:clamp(1.9rem,5.4vw,3.4rem);line-height:1.12;margin:16px 0 18px;max-width:17em;overflow-wrap:break-word}
.ag-pirate__h1 em{display:block;color:#D4B45C;font-style:normal;white-space:normal}
.ag-pirate__h2{font-size:clamp(1.5rem,3.8vw,2.4rem);line-height:1.2;margin:14px 0 26px}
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
.ag-pirate__faq h3{margin-top:26px}
.ag-pirate__faq h3:first-child{margin-top:0}
.ag-pirate a:focus-visible{outline:2px solid #EBD48F;outline-offset:4px}
@media(max-width:600px){.ag-pirate__btns a{width:100%}}
@media(min-width:601px){.ag-pirate__signes,.ag-pirate__etapes{grid-template-columns:repeat(2,1fr);gap:20px}}
@media(min-width:1025px){.ag-pirate__signes{grid-template-columns:repeat(3,1fr)}}
</style>
<?php get_footer(); ?>
