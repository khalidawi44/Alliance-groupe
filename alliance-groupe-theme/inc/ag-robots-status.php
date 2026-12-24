<?php
/**
 * ag-robots-status.php — État + résultats des robots pour l'appli (onglet « 🤖 Robots »).
 *
 * UN endpoint qui dit, en direct et au même endroit :
 *   - CHASSE   : combien de prospects, dernier passage, et SURTOUT pourquoi elle
 *                ne trouve pas si c'est le cas (clé Places absente, plafond atteint,
 *                pilote pas passé).
 *   - HUGO     : emails envoyés aujourd'hui + file éligible + derniers envois.
 *   - VOCAL    : appels du jour + si Retell est prêt + derniers appels.
 *
 * Admin uniquement. Lecture seule. Sert l'onglet auto-rafraîchi de l'appli.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_ajax_ag_app_robots', function () {
	check_ajax_referer( 'ag_amb_prospect', '_n' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'msg' => 'non autorisé' ), 403 );
	}

	$now       = time();
	$prospects = (array) get_option( 'ag_prospects', array() );
	$total     = count( $prospects );

	// Comptage par canal + file éligible (ce qui détermine si un robot a du grain à moudre).
	$avec_mail = 0;
	$avec_tel  = 0;
	$avec_site = 0;
	$elig_mail = 0;
	$elig_voix = 0;
	foreach ( $prospects as $p ) {
		if ( is_email( (string) ( $p['email'] ?? '' ) ) ) {
			$avec_mail++;
		}
		if ( '' !== trim( (string) ( $p['phone_intl'] ?? ( $p['phone'] ?? '' ) ) ) ) {
			$avec_tel++;
		}
		if ( function_exists( 'ag_site_kind' ) && 'real' === (string) ( ag_site_kind( $p['website'] ?? '' )[0] ?? '' ) ) {
			$avec_site++;
		}
		if ( function_exists( 'ag_closer_eligible' ) && ag_closer_eligible( $p ) ) {
			$elig_mail++;
		}
		if ( function_exists( 'ag_voice_eligible' ) && ag_voice_eligible( $p ) ) {
			$elig_voix++;
		}
	}

	/* ── CHASSE ──────────────────────────────────────────────────────── */
	$last       = (array) get_option( 'ag_prospect_lastrun', array() );
	$places_key = '' !== trim( (string) get_option( 'ag_places_key', '' ) );
	$cap        = (int) get_option( 'ag_places_cap', 1000 );
	$used       = (int) get_option( 'ag_places_calls_' . gmdate( 'Ym' ), 0 );
	$auto_last  = (int) get_option( 'ag_auto_last', 0 );
	$searches   = (array) get_option( 'ag_auto_searches', array() );

	$chasse_v = '✅ La chasse tourne.';
	if ( ! $places_key ) {
		$chasse_v = '⛔ Clé Google Places absente → la chasse ne peut RIEN trouver. Réglages → Prospection : coller la clé Places (New).';
	} elseif ( $cap > 0 && $used >= $cap ) {
		$chasse_v = '⛔ Plafond Google Places du mois atteint (' . $used . '/' . $cap . ') → reprise le mois prochain, ou monter le plafond.';
	} elseif ( $auto_last && ( $now - $auto_last ) > 2 * HOUR_IN_SECONDS ) {
		$chasse_v = '⚠️ Le pilote n\'est pas passé depuis ' . human_time_diff( $auto_last, $now ) . ' → vérifier le cron (cron-job.org frappe /run toutes les 15 min ?).';
	} elseif ( ! $auto_last ) {
		$chasse_v = '⚠️ Aucun passage du pilote enregistré → vérifier que cron-job.org frappe bien /wp-json/ag/v1/run.';
	} elseif ( empty( $searches ) ) {
		$chasse_v = '⚠️ Aucune cible de recherche → la chasse s\'auto-amorce normalement ; relancer un passage.';
	}

	/* ── HUGO (email) ────────────────────────────────────────────────── */
	$hj         = (array) get_option( 'ag_closer_jour', array() );
	$hugo_today = ( ( $hj['d'] ?? '' ) === gmdate( 'Y-m-d' ) ) ? (int) ( $hj['n'] ?? 0 ) : 0;
	$hugo_cap   = function_exists( 'ag_closer_cap' ) ? (int) ag_closer_cap() : (int) get_option( 'ag_closer_cap_jour', 20 );
	$hugo_on    = function_exists( 'ag_closer_on' ) ? ag_closer_on() : false;
	$hugo_lines = array();
	foreach ( array_slice( (array) get_option( 'ag_closer_journal', array() ), 0, 15 ) as $e ) {
		$hugo_lines[] = array(
			'ts'    => (int) ( $e['ts'] ?? 0 ),
			'nom'   => (string) ( $e['nom'] ?? ( $e['email'] ?? '' ) ),
			'objet' => (string) ( $e['objet'] ?? '' ),
			'etape' => (int) ( $e['etape'] ?? 0 ),
		);
	}
	$hugo_v = '✅ Hugo est actif.';
	if ( ! $hugo_on ) {
		$hugo_v = '⛔ Hugo est éteint.';
	} elseif ( $hugo_today > 0 ) {
		$hugo_v = '✅ ' . $hugo_today . ' email(s) envoyé(s) aujourd\'hui.';
	} elseif ( 0 === $elig_mail ) {
		$hugo_v = '⚠️ 0 prospect éligible à l\'email (file vide : pas de site+email neuf, ou tous en cooldown). La chasse doit ramener des sites.';
	} else {
		$hugo_v = '⏳ ' . $elig_mail . ' prospect(s) éligible(s), 0 envoyé aujourd\'hui → prochain passage du pilote.';
	}

	/* ── ROBOT VOCAL ─────────────────────────────────────────────────── */
	$vj          = (array) get_option( 'ag_voice_jour', array() );
	$voice_today = (int) ( $vj[ gmdate( 'Ymd' ) ] ?? 0 );
	$voice_cap   = function_exists( 'ag_voice_cap' ) ? (int) ag_voice_cap() : (int) get_option( 'ag_voice_cap_jour', 20 );
	$voice_on    = function_exists( 'ag_voice_auto_on' ) ? ag_voice_auto_on() : false;
	$voice_ready = function_exists( 'ag_voice_ready' ) ? ag_voice_ready()
		: ( '' !== trim( (string) get_option( 'ag_voice_api_key', '' ) ) && '' !== trim( (string) get_option( 'ag_voice_from', '' ) ) );
	$voice_lines = array();
	foreach ( array_slice( (array) get_option( 'ag_voice_log', array() ), 0, 15 ) as $e ) {
		$voice_lines[] = array(
			'ts'      => (int) ( $e['ts'] ?? 0 ),
			'nom'     => (string) ( $e['name'] ?? ( $e['phone'] ?? '' ) ),
			'statut'  => (string) ( ( function_exists( 'ag_voice_status_label' ) && isset( $e['status'] ) ) ? ag_voice_status_label( $e['status'] ) : ( $e['status'] ?? '' ) ),
			'resume'  => (string) ( $e['summary'] ?? '' ),
		);
	}
	$voice_v = '✅ Emma est active.';
	if ( ! $voice_ready ) {
		$voice_v = '⛔ Retell non configuré (clé API + numéro émetteur) → Emma ne peut PAS appeler. Réglages → Robot vocal.';
	} elseif ( ! $voice_on ) {
		$voice_v = '⛔ Robot vocal éteint.';
	} elseif ( $voice_today > 0 ) {
		$voice_v = '✅ ' . $voice_today . ' appel(s) lancé(s) aujourd\'hui.';
	} elseif ( 0 === $elig_voix ) {
		$voice_v = '⚠️ 0 prospect éligible à l\'appel (pas de téléphone neuf, ou tous déjà appelés/cooldown).';
	} else {
		$voice_v = '⏳ ' . $elig_voix . ' prospect(s) à appeler — hors heures légales (L-V 10-13h/14-20h) ou prochain passage.';
	}

	wp_send_json_success( array(
		'maj'    => wp_date( 'd/m H:i' ),
		'chasse' => array(
			'verdict'    => $chasse_v,
			'total'      => $total,
			'avec_mail'  => $avec_mail,
			'avec_tel'   => $avec_tel,
			'avec_site'  => $avec_site,
			'places_key' => $places_key,
			'quota'      => $used,
			'quota_cap'  => $cap,
			'cibles'     => count( $searches ),
			'dernier'    => ! empty( $last['ts'] ) ? human_time_diff( (int) $last['ts'], $now ) : '—',
			'dernier_n'  => (int) ( $last['added'] ?? 0 ),
			'pilote'     => $auto_last ? human_time_diff( $auto_last, $now ) : '—',
		),
		'hugo'   => array(
			'verdict' => $hugo_v,
			'today'   => $hugo_today,
			'cap'     => $hugo_cap,
			'elig'    => $elig_mail,
			'lignes'  => $hugo_lines,
		),
		'voix'   => array(
			'verdict' => $voice_v,
			'today'   => $voice_today,
			'cap'     => $voice_cap,
			'elig'    => $elig_voix,
			'lignes'  => $voice_lines,
		),
	) );
} );
