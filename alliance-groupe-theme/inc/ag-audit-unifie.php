<?php
/**
 * AG : un seul endroit pour les audits = l'Espace Audit.
 *
 * Avant : l'assistant « AG test » et la file Kali envoyaient leurs résultats, mais la carte de
 * l'Espace Audit restait bloquée sur une vieille note du scan léger (un scan profond ne peut
 * pas être meilleur que le léger du même site). Le résultat Kali était donc masqué.
 *
 * Maintenant :
 *  1) dès qu'un résultat expert (Kali / assistant) arrive dans l'historique, le scan léger de
 *     ce site est relancé automatiquement (au plus 1 fois toutes les 15 minutes par site) ;
 *  2) la page de la file Kali devient « Connexion assistant » : elle ne sert plus qu'à relier
 *     l'assistant et Kali (jeton). Les résultats se lisent uniquement dans l'Espace Audit.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* --- 1) Scan léger rafraîchi quand un résultat expert arrive ------------------- */

if ( ! function_exists( 'ag_unifie_hosts_expert_changes' ) ) {
	/** Hôtes dont une fiche « expert » est nouvelle ou plus récente entre l'ancien et le nouvel historique. */
	function ag_unifie_hosts_expert_changes( $old, $new ) {
		$old   = is_array( $old ) ? $old : array();
		$new   = is_array( $new ) ? $new : array();
		$hosts = array();
		foreach ( $new as $id => $rec ) {
			if ( ! is_array( $rec ) || 'expert' !== ( $rec['mode'] ?? '' ) ) { continue; }
			$ts_old = (int) ( $old[ $id ]['ts'] ?? 0 );
			if ( (int) ( $rec['ts'] ?? 0 ) === $ts_old ) { continue; }
			$u = (string) ( $rec['url'] ?? '' );
			if ( '' === $u ) { continue; }
			$hosts[ preg_replace( '#^www\.#', '', strtolower( (string) ( $rec['host'] ?? wp_parse_url( $u, PHP_URL_HOST ) ) ) ) ] = $u;
		}
		return $hosts;
	}
}

if ( ! isset( $GLOBALS['ag_unifie_pending'] ) ) { $GLOBALS['ag_unifie_pending'] = array(); }

add_action( 'update_option_ag_audit_history', function ( $old, $new ) {
	foreach ( ag_unifie_hosts_expert_changes( $old, $new ) as $host => $url ) {
		$GLOBALS['ag_unifie_pending'][ $host ] = $url;
	}
}, 10, 2 );
add_action( 'add_option_ag_audit_history', function ( $opt, $new ) {
	foreach ( ag_unifie_hosts_expert_changes( array(), $new ) as $host => $url ) {
		$GLOBALS['ag_unifie_pending'][ $host ] = $url;
	}
}, 10, 2 );

add_action( 'shutdown', function () {
	if ( empty( $GLOBALS['ag_unifie_pending'] ) || ! function_exists( 'ag_audit_run' ) || ! function_exists( 'ag_audit_hist_upsert' ) ) { return; }
	$todo = $GLOBALS['ag_unifie_pending'];
	$GLOBALS['ag_unifie_pending'] = array();
	foreach ( $todo as $host => $url ) {
		$hk = 'ag_light_refresh_' . md5( $host );
		if ( get_transient( $hk ) ) { continue; }
		set_transient( $hk, 1, 15 * MINUTE_IN_SECONDS );
		$u     = ( 0 === stripos( $url, 'http' ) ) ? $url : 'https://' . $host;
		$fresh = ag_audit_run( $u );
		if ( ! is_array( $fresh ) || empty( $fresh['url'] ) ) { continue; }
		$ct = function_exists( 'ag_audit_extract_contacts' ) ? ag_audit_extract_contacts( $u ) : array();
		ag_audit_hist_upsert( $fresh, $ct, 'passive', false, 'self' );
	}
}, 99 );

/* --- 2) La page de la file Kali devient « Connexion assistant » ---------------- */

add_action( 'admin_menu', function () {
	global $submenu;
	if ( empty( $submenu['ag-espace-audit'] ) || ! is_array( $submenu['ag-espace-audit'] ) ) { return; }
	foreach ( $submenu['ag-espace-audit'] as $k => $item ) {
		if ( isset( $item[2] ) && 'ag-pentest-bridge' === $item[2] ) {
			$submenu['ag-espace-audit'][ $k ][0] = '🔑 Connexion assistant';
		}
	}
}, 99 );
