<?php
/**
 * AG Delai Expert : le delai de livraison du Diagnostic Expert en UN seul endroit.
 *
 * Decision de Fabrice (21/12/2026) : le Diagnostic Expert est livre sous 48 h,
 * avec une restitution de 45 minutes en visio. Le tunnel « Tester mon site »
 * (inc/ag-tester.php, 190 Ko), le mandat (inc/ag-mandat.php), le pont pentest et
 * les descriptions SEO annoncent encore « 24 h » dans leurs textes sources.
 *
 * Ce module remplace ce delai a l'affichage, sans toucher a ces fichiers :
 *   - pages du site (HTML envoye au visiteur, descriptions SEO comprises) ;
 *   - e-mails envoyes par le site (objet et corps).
 * Seules des formulations precises sont visees (« Diagnostic Expert 24 h »,
 * « rapport ... sous 24 h »). « 24h/24 » et « rappel sous 24 heures ouvrees »
 * ne sont jamais modifies.
 *
 * Reglage : option `ag_expert_delai` (defaut 48). Valeur 24 = module sans effet.
 * A terme, CODE peut remplacer les textes sources puis retirer ce module.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Delai affiche, en heures (defaut 48). */
function ag_delai_expert() {
	$d = preg_replace( '/\D/', '', (string) get_option( 'ag_expert_delai', '48' ) );
	return '' === $d ? '48' : $d;
}

/** Remplace le delai de 24 h par le delai choisi, dans les seules formulations du Diagnostic Expert. */
function ag_delai_expert_remplacer( $texte ) {
	if ( ! is_string( $texte ) || '' === $texte ) return $texte;
	$d = ag_delai_expert();
	if ( '24' === $d ) return $texte;
	if ( false === stripos( $texte, 'Diagnostic Expert' ) && false === stripos( $texte, 'plan de correction' ) && false === stripos( $texte, 'rapport vous est' ) && false === stripos( $texte, 'le rapport sous' ) ) return $texte;
	$esp = '(?:\s|&nbsp;|\x{00A0})';
	$motifs = array(
		'/(Diagnostic Expert' . $esp . '+)24(' . $esp . '*h)/iu',
		'/(Diagnostic Expert' . $esp . '+sous' . $esp . '+)24(' . $esp . '*h)/iu',
		'/(rapport vous est envoy\x{00E9}' . $esp . '+sous' . $esp . '+)24(' . $esp . '*h)/iu',
		'/(plan de correction(?:' . $esp . '+chiffr\x{00E9})?' . $esp . '+sous' . $esp . '+)24(' . $esp . '*h)/iu',
		'/(livrer le rapport' . $esp . '+sous' . $esp . '+)24(' . $esp . '*h)/iu',
	);
	foreach ( $motifs as $motif ) {
		$sortie = preg_replace( $motif, '${1}' . $d . '${2}', $texte );
		if ( is_string( $sortie ) ) $texte = $sortie;
	}
	return $texte;
}

/* ── 1. Pages du site ────────────────────────────────────────────────────── */
add_action( 'template_redirect', function () {
	if ( '24' === ag_delai_expert() || is_admin() || is_feed() || is_robots() || wp_doing_ajax() ) return;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
	ob_start( function ( $html ) {
		if ( false === stripos( $html, '<html' ) ) return $html; // XML, JSON, etc. : intact.
		return ag_delai_expert_remplacer( $html );
	} );
}, 2 );

/* ── 2. E-mails ──────────────────────────────────────────────────────────── */
add_filter( 'wp_mail', function ( $args ) {
	if ( '24' === ag_delai_expert() || ! is_array( $args ) ) return $args;
	foreach ( array( 'subject', 'message' ) as $k ) {
		if ( isset( $args[ $k ] ) ) $args[ $k ] = ag_delai_expert_remplacer( $args[ $k ] );
	}
	return $args;
}, 98 );
