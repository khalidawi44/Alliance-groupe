<?php
/**
 * AG Marque : le nom de la marque en UN seul endroit.
 *
 * Decision de Fabrice (21/12/2026) : « Alliance Groupe » est abandonne (les
 * gens cherchent l'assureur Alliance). Nouveau nom : Aegis.
 *
 * Ce module change le nom SANS toucher aux ~200 fichiers qui le contiennent :
 *   1. Pages du site : le nom est remplace dans le HTML envoye au visiteur
 *      (titres, descriptions, schema, texte). Les pages juridiques gardent
 *      l'identite legale de l'entreprise, sans changement.
 *   2. E-mails : nom de l'expediteur, objet et corps de chaque e-mail envoye
 *      par le site. Le bloc « Emetteur » d'une facture n'est jamais modifie.
 *   3. Reglages > Marque : le nom et un interrupteur. Interrupteur coupe =
 *      retour exact a l'ancien nom (reversible).
 *
 * Ne change PAS : l'adresse du site, les adresses e-mail, les images (logo),
 * le manifeste des applications. Voir HANDOFF.md.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

const AG_MARQUE_ANCIEN = 'Alliance Groupe';

function ag_marque_on() {
	return '1' === (string) get_option( 'ag_marque_on', '1' );
}

/** Nom de marque a afficher (nouveau nom si l'interrupteur est allume, sinon l'ancien). */
function ag_marque_nom() {
	if ( ! ag_marque_on() ) return AG_MARQUE_ANCIEN;
	$n = trim( wp_strip_all_tags( (string) get_option( 'ag_marque_nom', 'Aegis' ) ) );
	return '' !== $n ? $n : 'Aegis';
}

/** Pages juridiques : l'identite legale ne change pas. */
function ag_marque_slugs_exclus() {
	return array( 'mentions-legales', 'confidentialite', 'cookies', 'livraison', 'retours', 'cgv', 'cgu', 'rapport' );
}

/** Remplace l'ancien nom par le nouveau dans un texte (majuscules respectees). */
function ag_marque_remplacer( $texte ) {
	if ( ! is_string( $texte ) || '' === $texte || ! ag_marque_on() ) return $texte;
	if ( false === stripos( $texte, 'Alliance' ) ) return $texte;
	$nom = ag_marque_nom();
	if ( AG_MARQUE_ANCIEN === $nom ) return $texte;
	$garde = "\x01AGKEEP\x01";
	// Le bloc « Emetteur » d'une facture porte la raison sociale : on n'y touche pas.
	$texte = preg_replace( '/(Émetteur\s*:?\s*(?:<\/[a-z]+>\s*)?)Alliance(\s|&nbsp;|\x{00A0})+Groupe/iu', '$1' . $garde, $texte );
	$texte = preg_replace_callback(
		'/Alliance(?:\s|&nbsp;|\x{00A0})+Groupe/iu',
		function ( $m ) use ( $nom ) {
			return ( mb_strtoupper( $m[0] ) === $m[0] ) ? mb_strtoupper( $nom ) : $nom;
		},
		$texte
	);
	return str_replace( $garde, AG_MARQUE_ANCIEN, $texte );
}

/* ── 1. Pages du site ────────────────────────────────────────────────────── */
add_action( 'template_redirect', function () {
	if ( ! ag_marque_on() || is_admin() || is_feed() || is_robots() || wp_doing_ajax() ) return;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
	if ( is_singular() ) {
		$slug = (string) get_post_field( 'post_name' );
		if ( in_array( $slug, ag_marque_slugs_exclus(), true ) ) return;
	}
	ob_start( function ( $html ) {
		if ( false === stripos( $html, '<html' ) ) return $html; // XML, JSON, etc. : intact.
		return ag_marque_remplacer( $html );
	} );
}, 1 );

/* ── 2. E-mails ──────────────────────────────────────────────────────────── */
add_filter( 'wp_mail', function ( $args ) {
	if ( ! ag_marque_on() || ! is_array( $args ) ) return $args;
	foreach ( array( 'subject', 'message' ) as $k ) {
		if ( isset( $args[ $k ] ) ) $args[ $k ] = ag_marque_remplacer( $args[ $k ] );
	}
	if ( ! empty( $args['headers'] ) ) {
		$args['headers'] = is_array( $args['headers'] )
			? array_map( 'ag_marque_remplacer', $args['headers'] )
			: ag_marque_remplacer( $args['headers'] );
	}
	return $args;
}, 99 );

add_filter( 'wp_mail_from_name', function ( $name ) {
	if ( ! ag_marque_on() ) return $name;
	$name = trim( (string) $name );
	return ( '' === $name || 'WordPress' === $name ) ? ag_marque_nom() : ag_marque_remplacer( $name );
}, 99 );

// Dernier mot : l'expediteur final (le module SMTP le pose lui-meme).
add_action( 'phpmailer_init', function ( $mail ) {
	if ( ! ag_marque_on() ) return;
	$nom = trim( (string) $mail->FromName );
	$mail->FromName = ( '' === $nom || 'WordPress' === $nom ) ? ag_marque_nom() : ag_marque_remplacer( $nom );
	$mail->Subject  = ag_marque_remplacer( (string) $mail->Subject );
	if ( ! empty( $mail->AltBody ) ) $mail->AltBody = ag_marque_remplacer( $mail->AltBody );
}, 99 );

/* ── 2b. Titre du site dans l'API REST et les flux ───────────────────────────
 * La racine /wp-json/ et les flux lisent le titre enregistre dans Reglages >
 * General, que le tampon de sortie ne touche pas. On le remplace a la lecture,
 * seulement dans ces deux contextes : la base n'est pas modifiee, et les pages
 * juridiques gardent leur titre. */
function ag_marque_contexte_api() {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return true;
	return ! empty( $GLOBALS['wp_query'] ) && is_object( $GLOBALS['wp_query'] ) && ! empty( $GLOBALS['wp_query']->is_feed );
}
foreach ( array( 'option_blogname', 'option_blogdescription' ) as $ag_marque_opt ) {
	add_filter( $ag_marque_opt, function ( $valeur ) {
		if ( ! is_string( $valeur ) || ! ag_marque_on() || ! ag_marque_contexte_api() ) return $valeur;
		return ag_marque_remplacer( $valeur );
	}, 99 );
}

/* ── 3. Reglages > Marque ────────────────────────────────────────────────── */
add_action( 'admin_menu', function () {
	add_options_page( 'Marque', 'Marque', 'manage_options', 'ag-marque', 'ag_marque_page' );
} );

function ag_marque_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( isset( $_POST['ag_marque_nonce'] ) && wp_verify_nonce( $_POST['ag_marque_nonce'], 'ag_marque' ) ) {
		update_option( 'ag_marque_nom', sanitize_text_field( wp_unslash( $_POST['nom'] ?? 'Aegis' ) ) );
		update_option( 'ag_marque_on', ! empty( $_POST['on'] ) ? '1' : '0' );
		echo '<div class="notice notice-success"><p>Enregistré.</p></div>';
	}
	$on  = ag_marque_on();
	$nom = trim( (string) get_option( 'ag_marque_nom', 'Aegis' ) ) ?: 'Aegis';
	?>
	<div class="wrap">
		<h1>Marque</h1>
		<p>Le nom de la marque est remplacé à l'affichage sur le site et dans tous les e-mails envoyés. Les pages juridiques (mentions légales, confidentialité, cookies, livraison, retours) et le bloc « Émetteur » des factures gardent l'identité légale de l'entreprise.</p>
		<form method="post">
			<?php wp_nonce_field( 'ag_marque', 'ag_marque_nonce' ); ?>
			<p><label><input type="checkbox" name="on" value="1" <?php checked( $on ); ?>> Utiliser le nouveau nom (décoché : retour à « <?php echo esc_html( AG_MARQUE_ANCIEN ); ?> »)</label></p>
			<p><label>Nouveau nom <input type="text" name="nom" value="<?php echo esc_attr( $nom ); ?>" class="regular-text"></label></p>
			<p><button class="button button-primary">Enregistrer</button></p>
		</form>
	</div>
	<?php
}
