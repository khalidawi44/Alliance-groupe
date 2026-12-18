<?php
/**
 * Template Name: Maintenance & Sérénité
 *
 * Funnel récurrent : transformer un audit / une création en abonnement mensuel
 * (mises à jour, sauvegardes, monitoring, sécurité, support). C'est le revenu
 * STABLE qui met à l'aise financièrement (objectif MRR).
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$ag_contact = home_url( '/contact' );
$ag_audit   = home_url( '/tester-mon-site' );

/* Paliers sécurité. Le nom, le prix et le lien d'abonnement viennent de
   ag_maintenance_plans() (inc/ag-offres.php), les mêmes que sur /sites-express :
   le visiteur s'abonne ici sans passer par un formulaire. Seuls le sous-titre
   et la liste des services sont propres à cette page.
   Filon (docs/FILON.md) : 3 niveaux sécurité, l'attestation « mesures art. 32 »
   = livrable phare du niveau Conformité (angle de la preuve, jamais la peur). */
$ag_plans_txt = array(
	'serenite' => array(
		'tag'   => 'Entretenu et surveillé',
		'feats' => array(
			'Mises à jour CMS, extensions &amp; thème',
			'Sauvegardes quotidiennes (restaurables)',
			'Monitoring de disponibilité (uptime 24/7)',
			'Scan de code malveillant mensuel',
			'Support par email',
		),
		'best'  => false,
	),
	'croissance' => array(
		'tag'   => 'On bloque avant que ça rentre',
		'feats' => array(
			'Tout Sérénité, +',
			'Pare-feu applicatif (WAF) + anti-bruteforce',
			'Double authentification (2FA) gérée',
			'Veille des vulnérabilités d\'extensions (alerte rapide)',
			'Rapport mensuel',
		),
		'best'  => false,
	),
	'performance' => array(
		'tag'   => 'Et vous pouvez le prouver',
		'feats' => array(
			'Tout Protection, +',
			'Maintien conformité RGPD &amp; cookies',
			'Registre léger des traitements',
			'Veille réglementaire selon votre secteur (santé, e-commerce…)',
			'<strong>Attestation annuelle « mesures art. 32 »</strong>',
		),
		'best'  => true,
	),
);
$ag_plans_src = function_exists( 'ag_maintenance_plans' ) ? ag_maintenance_plans() : array(
	'serenite'    => array( 'slug' => 'serenite', 'nom' => 'Sérénité', 'prix' => '29', 'url' => '' ),
	'croissance'  => array( 'slug' => 'protection', 'nom' => 'Protection', 'prix' => '59', 'url' => '' ),
	'performance' => array( 'slug' => 'conformite', 'nom' => 'Conformité', 'prix' => '99', 'url' => '' ),
);
$ag_plans = array();
foreach ( $ag_plans_src as $ag_k => $ag_src ) {
	if ( ! isset( $ag_plans_txt[ $ag_k ] ) ) {
		continue;
	}
	$ag_plans[] = array_merge(
		$ag_plans_txt[ $ag_k ],
		array(
			'name'    => $ag_src['nom'],
			'price'   => $ag_src['prix'],
			'pay'     => function_exists( 'ag_maintenance_pay_url' ) ? ag_maintenance_pay_url( $ag_k ) : '',
			'contact' => add_query_arg( 'offre', $ag_src['slug'], $ag_contact ) . '#ag-contact-form',
		)
	);
}
?>
<main class="ag-maint">

	<section class="ag-section">
		<div class="ag-container" style="text-align:center;max-width:820px;">
			<span class="ag-tag">Maintenance &amp; sécurité</span>
			<h1 class="ag-section__title">Votre site, <em>protégé et à jour</em>. Chaque mois.</h1>
			<p class="ag-section__desc" style="margin:18px auto 0;">Un site, ça vit : mises à jour, failles, pannes. Plutôt que de réagir dans l'urgence (et de payer cher), on s'en occupe en continu, pour que vous n'y pensiez plus. <strong>Sans engagement</strong>, résiliable à tout moment.</p>
			<div style="margin-top:28px;">
				<a href="#formules" class="ag-btn-gold">Voir les 3 formules</a>
				<a href="<?php echo esc_url( $ag_audit ); ?>" class="ag-btn-ghost" style="margin-left:8px;">Commencer par un audit</a>
			</div>
		</div>
	</section>

	<section class="ag-section ag-section--graphite" id="formules">
		<div class="ag-container">
			<div class="ag-maint-grid">
				<?php foreach ( $ag_plans as $p ) : ?>
					<div class="ag-maint-card<?php echo $p['best'] ? ' is-best' : ''; ?>">
						<?php if ( $p['best'] ) : ?><span class="ag-maint-badge"><?php echo esc_html( $p['tag'] ); ?></span><?php endif; ?>
						<h3 class="ag-maint-name"><?php echo esc_html( $p['name'] ); ?></h3>
						<?php if ( ! $p['best'] ) : ?><span class="ag-maint-tag"><?php echo esc_html( $p['tag'] ); ?></span><?php endif; ?>
						<div class="ag-maint-price"><span class="n"><?php echo esc_html( $p['price'] ); ?></span> €<small> / mois</small></div>
						<ul class="ag-maint-feats">
							<?php foreach ( $p['feats'] as $f ) : ?>
								<li><?php echo wp_kses( $f, array( 'strong' => array(), 'em' => array() ) ); ?></li>
							<?php endforeach; ?>
						</ul>
						<?php if ( '' !== $p['pay'] ) : ?>
							<a href="<?php echo esc_url( $p['pay'] ); ?>" class="<?php echo $p['best'] ? 'ag-btn-gold' : 'ag-btn-ghost'; ?> ag-maint-cta" rel="noopener" data-ag-abo="<?php echo esc_attr( sanitize_title( $p['name'] ) ); ?>" data-ag-prix="<?php echo esc_attr( $p['price'] ); ?>">S'abonner, <?php echo esc_html( $p['price'] ); ?>&nbsp;€/mois</a>
							<p class="ag-maint-note">Paiement sécurisé par PayPal. Sans engagement.</p>
							<a href="<?php echo esc_url( $p['contact'] ); ?>" class="ag-maint-ask">Une question avant ? Nous écrire</a>
						<?php else : ?>
							<a href="<?php echo esc_url( $p['contact'] ); ?>" class="<?php echo $p['best'] ? 'ag-btn-gold' : 'ag-btn-ghost'; ?> ag-maint-cta">Choisir <?php echo esc_html( $p['name'] ); ?></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<p class="ag-maint-legal">Prix par mois, pour un site. TVA non applicable, art. 293 B du CGI. Sans engagement : vous arrêtez quand vous voulez, depuis votre compte PayPal ou par simple message. <strong>Conformité</strong> existe aussi en formule annuelle, avec l'attestation « mesures art. 32 » : écrivez-nous. Votre site a été créé par nos soins ? Écrivez-nous avant de vous abonner, le premier mois est offert.</p>
		</div>
	</section>

	<section class="ag-section">
		<div class="ag-container" style="max-width:820px;text-align:center;">
			<span class="ag-tag">Pourquoi un abonnement</span>
			<h2 class="ag-section__title">Être tranquille, et <em>pouvoir le prouver</em></h2>
			<p class="ag-section__desc" style="margin:18px auto 0;">La vraie question n'est pas seulement d'éviter l'incident : c'est de pouvoir <strong>prouver vos mesures</strong>. Le RGPD (article 32) rend chaque professionnel responsable de la sécurité des données qu'il traite. La majorité des failles WordPress passent par les extensions : une veille et des mises à jour suivies réduisent le risque, et l'attestation annuelle documente ce que vous avez mis en place.</p>
			<div style="margin-top:26px;">
				<a href="<?php echo esc_url( $ag_contact ); ?>" class="ag-btn-gold">Parler de mon site</a>
			</div>
		</div>
	</section>

</main>

<style>
.ag-maint-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;max-width:1040px;margin:0 auto}
.ag-maint-card{position:relative;background:rgba(255,255,255,.03);border:1px solid rgba(212,180,92,.25);border-radius:16px;padding:34px 26px;display:flex;flex-direction:column}
.ag-maint-card.is-best{border-color:#D4B45C;box-shadow:0 12px 40px rgba(212,180,92,.18);transform:translateY(-6px)}
.ag-maint-badge{position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,#F37A1F,#D4B45C);color:#0a0a0f;font-weight:800;font-size:.72rem;letter-spacing:1px;padding:5px 14px;border-radius:100px;text-transform:uppercase}
.ag-maint-name{font-family:Georgia,serif;font-size:1.6rem;color:#fff;margin:0 0 4px}
.ag-maint-tag{color:#D4B45C;font-size:.82rem;letter-spacing:.5px}
.ag-maint-price{margin:16px 0 18px;color:#fff}
.ag-maint-price .n{font-family:Georgia,serif;font-size:3rem;color:#D4B45C;line-height:1}
.ag-maint-price small{color:#9aa;font-size:.95rem}
.ag-maint-feats{list-style:none;margin:0 0 24px;padding:0;flex:1}
.ag-maint-feats li{padding:9px 0 9px 26px;position:relative;color:rgba(255,255,255,.85);font-size:.95rem;border-bottom:1px solid rgba(255,255,255,.06)}
.ag-maint-feats li::before{content:'';position:absolute;left:0;color:#D4B45C;font-weight:700}
.ag-maint-cta{display:flex;justify-content:center;align-items:center;text-align:center;line-height:1.25;min-height:58px;padding-top:10px;padding-bottom:10px;box-sizing:border-box}
.ag-maint-note{margin:12px 0 0;text-align:center;color:#9aa;font-size:.82rem;line-height:1.45}
.ag-maint-ask{display:block;margin-top:6px;padding:10px 6px;text-align:center;color:#D4B45C;font-size:.9rem;text-decoration:underline;text-underline-offset:3px}
.ag-maint-ask:hover,.ag-maint-ask:focus-visible{color:#fff}
.ag-maint-legal{text-align:center;color:var(--color-text-secondary,#9aa);font-size:.9rem;line-height:1.6;max-width:820px;margin:28px auto 0}
.ag-btn-ghost{display:inline-block;padding:13px 24px;border-radius:100px;border:1px solid rgba(212,180,92,.5);color:#D4B45C;text-decoration:none;font-weight:700;transition:.2s}
.ag-btn-ghost:hover{background:rgba(212,180,92,.12)}
@media(max-width:820px){.ag-maint-grid{grid-template-columns:1fr;max-width:420px}.ag-maint-card.is-best{transform:none}}
</style>

<script>
/* Clic sur un bouton d'abonnement : remonté à la mesure d'audience quand le
   visiteur l'a acceptée, pour savoir si la page vend. */
(function () {
	var liens = document.querySelectorAll('[data-ag-abo]');
	for (var i = 0; i < liens.length; i++) {
		liens[i].addEventListener('click', function () {
			if (typeof window.gtag !== 'function') { return; }
			window.gtag('event', 'begin_checkout', {
				currency: 'EUR',
				value: parseFloat(this.getAttribute('data-ag-prix')) || 0,
				items: [{ item_name: 'Maintenance ' + this.getAttribute('data-ag-abo') }]
			});
		});
	}
})();
</script>

<?php get_footer(); ?>
