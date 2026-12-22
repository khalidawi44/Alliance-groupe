<?php
/**
 * Alliance Groupe — Agent « Coach » (à règles, gratuit).
 *
 * Construit chaque jour la feuille de route de l'admin à partir des vraies
 * données (prospects, leads, ventes, briefs, relances) et la pousse sur le
 * téléphone (Telegram) + email. Prend l'initiative quand un seuil est franchi.
 * (L'étage IA payant viendra brancher Claude pour de vraies idées.)
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'ag_parse_fr_date' ) ) {
	/** Parse "d/m/Y" ou "d/m/Y H:i" -> timestamp (0 si échec). */
	function ag_parse_fr_date( $str ) {
		$str = trim( (string) $str );
		if ( '' === $str ) return 0;
		foreach ( array( 'd/m/Y H:i', 'd/m/Y' ) as $fmt ) {
			$dt = DateTime::createFromFormat( $fmt, $str );
			if ( $dt ) return $dt->getTimestamp();
		}
		return 0;
	}
}

if ( ! function_exists( 'ag_coach_age' ) ) {
	/** « 3 h », « 2 jours » : l'âge d'une commande, lisible d'un coup d'œil. */
	function ag_coach_age( $secondes ) {
		$secondes = max( 0, (int) $secondes );
		if ( $secondes < DAY_IN_SECONDS ) {
			$h = max( 1, (int) floor( $secondes / HOUR_IN_SECONDS ) );
			return $h . ' h';
		}
		$j = (int) floor( $secondes / DAY_IN_SECONDS );
		return $j . ( $j > 1 ? ' jours' : ' jour' );
	}
}

if ( ! function_exists( 'ag_coach_argent' ) ) {
	/**
	 * Les lignes « argent » de la feuille de route : ce qui est déjà payé et
	 * pas encore livré, ce qui est commandé et pas encore payé, et les
	 * prospects qui ont dit oui. Une alerte part au moment de la commande,
	 * mais une alerte se perd : tant que la ligne n'est pas traitée, elle
	 * revient chaque matin.
	 *
	 * @param int|null $now Horodatage (temps réel du serveur), pour les essais.
	 * @return string[]
	 */
	function ag_coach_argent( $now = null ) {
		$now   = null === $now ? time() : (int) $now;
		$tasks = array();

		// 1) Maquettes payées (9,90 €) : promesse faite au client, en ligne sous 24 h.
		$attente = 0; $retard = 0; $plus_vieux = 0;
		foreach ( (array) get_option( 'ag_refais_commandes', array() ) as $c ) {
			if ( ! is_array( $c ) || 'a_mettre_en_ligne' !== ( $c['statut'] ?? '' ) ) continue;
			$attente++;
			$age = $now - (int) ( $c['ts'] ?? $now );
			if ( $age > DAY_IN_SECONDS ) $retard++;
			if ( $age > $plus_vieux ) $plus_vieux = $age;
		}
		if ( $attente ) {
			$t = $attente . ( $attente > 1 ? ' maquettes payées à mettre en ligne' : ' maquette payée à mettre en ligne' );
			if ( $retard ) {
				$t = 'EN RETARD : ' . $t . ' (promis sous 24 h, la plus ancienne attend depuis ' . ag_coach_age( $plus_vieux ) . ')';
			} else {
				$t .= ' (payée il y a ' . ag_coach_age( $plus_vieux ) . ', promis sous 24 h)';
			}
			$tasks[] = $t . '. Écran Pilotage, Maquettes payées.';
		}

		// 2) Audits : payés à réaliser, et commandes signées restées sans paiement.
		$expert_paye = array(); $non_paye = array(); $total_non_paye = 0;
		foreach ( (array) get_option( 'ag_audit_pending', array() ) as $p ) {
			if ( ! is_array( $p ) ) continue;
			$age = $now - (int) ( $p['ts'] ?? 0 );
			$qui = trim( (string) ( $p['name'] ?? '' ) );
			if ( '' === $qui ) $qui = (string) ( $p['email'] ?? '' );
			if ( ! empty( $p['paid'] ) ) {
				// Pas de marqueur « livré » sur ces commandes : on le rappelle 3 jours.
				if ( 'expert' === ( $p['tier'] ?? '' ) && $age <= 3 * DAY_IN_SECONDS ) $expert_paye[] = $qui;
				continue;
			}
			// Au-delà de 14 jours, la commande est froide : elle sort de la feuille de route.
			if ( $age > 14 * DAY_IN_SECONDS ) continue;
			$non_paye[]      = $qui . ' (' . number_format_i18n( (float) ( $p['price'] ?? 0 ), 0 ) . ' €, il y a ' . ag_coach_age( $age ) . ')';
			$total_non_paye += (float) ( $p['price'] ?? 0 );
		}
		if ( $expert_paye ) {
			$n       = count( $expert_paye );
			$tasks[] = $n . ( $n > 1 ? ' Diagnostics Expert payés' : ' Diagnostic Expert payé' )
				. ' depuis moins de 3 jours : vérifie que le rapport est livré (promis sous ' . ( function_exists( 'ag_delai_expert' ) ? ag_delai_expert() : '48' ) . ' h). '
				. implode( ', ', array_slice( $expert_paye, 0, 3 ) ) . '.';
		}
		if ( $non_paye ) {
			$n       = count( $non_paye );
			$tasks[] = $n . ( $n > 1 ? ' commandes d\'audit signées mais pas payées' : ' commande d\'audit signée mais pas payée' )
				. ' (' . number_format_i18n( $total_non_paye, 0 ) . ' € à encaisser) : envoie ou renvoie le lien de paiement. '
				. implode( ' ; ', array_slice( $non_paye, 0, 3 ) ) . ( $n > 3 ? ' ; et ' . ( $n - 3 ) . ' de plus' : '' )
				. '. Écran Rapports (paiements).';
		}

		// 3) Prospects qui ont dit oui : à appeler avant toute nouvelle prospection.
		$chauds = array();
		foreach ( (array) get_option( 'ag_prospects', array() ) as $p ) {
			if ( ! is_array( $p ) || 'interesse' !== ( $p['status'] ?? '' ) ) continue;
			$tel      = trim( (string) ( $p['phone'] ?? '' ) );
			$chauds[] = trim( (string) ( $p['name'] ?? '' ) ) . ( '' !== $tel ? ' ' . $tel : '' );
		}
		if ( $chauds ) {
			$n       = count( $chauds );
			$tasks[] = $n . ( $n > 1 ? ' prospects intéressés à appeler aujourd\'hui : ' : ' prospect intéressé à appeler aujourd\'hui : ' )
				. implode( ', ', array_slice( $chauds, 0, 3 ) ) . ( $n > 3 ? ', et ' . ( $n - 3 ) . ' de plus' : '' )
				. '. Écran Prospection, filtre Intéressé.';
		}
		return $tasks;
	}
}

if ( ! function_exists( 'ag_daily_roadmap' ) ) {
	/** Renvoie la liste des tâches du jour (chaînes prêtes à afficher/pousser). */
	function ag_daily_roadmap() {
		$prospects = (array) get_option( 'ag_prospects', array() );
		$leads     = (array) get_option( 'ag_leads', array() );
		$ventes    = (array) get_option( 'ag_ambassadeur_ventes', array() );
		$briefs    = (array) get_option( 'ag_express_briefs', array() );
		$now       = current_time( 'timestamp' );
		$recent    = 2 * DAY_IN_SECONDS;

		$a_contacter = 0; $relances = 0;
		foreach ( $prospects as $p ) {
			$s = $p['status'] ?? 'nouveau';
			if ( 'nouveau' === $s ) { $a_contacter++; continue; }
			if ( in_array( $s, array( 'contacte', 'relance' ), true ) && empty( $p['replied'] ) ) {
				$lc = ag_parse_fr_date( $p['last_contact'] ?? ( $p['date_contact'] ?? '' ) );
				if ( $lc && ( $now - $lc ) > 3 * DAY_IN_SECONDS ) $relances++;
			}
		}
		$a_valider = 0;
		foreach ( $ventes as $v ) { if ( ( $v['statut'] ?? '' ) === 'declaree' ) $a_valider++; }
		$leads_recent = 0;
		foreach ( $leads as $l ) { $t = ag_parse_fr_date( $l['date'] ?? '' ); if ( ! $t || ( $now - $t ) <= $recent ) $leads_recent++; }
		$briefs_recent = 0;
		foreach ( $briefs as $b ) { $t = ag_parse_fr_date( $b['date'] ?? '' ); if ( $t && ( $now - $t ) <= $recent ) $briefs_recent++; }

		// L'argent d'abord : payé à livrer, commandé à encaisser, intéressés à appeler.
		$tasks  = ag_coach_argent();
		$argent = count( $tasks );
		if ( $a_valider )     $tasks[] = "$a_valider vente(s) d'ambassadeur à valider et à payer";
		if ( $briefs_recent ) $tasks[] = "$briefs_recent brief(s) Sites Express reçu(s) depuis 2 jours : lancer la production";
		if ( $leads_recent )  $tasks[] = "$leads_recent demande(s) du chat à rappeler vite";
		if ( $relances )      $tasks[] = "$relances relance(s) en retard (sans réponse depuis plus de 3 jours)";
		if ( $a_contacter )   $tasks[] = "$a_contacter prospect(s) à contacter ou à confier à un ambassadeur";

		// Coups de pression (initiative)
		if ( 0 === $a_valider && 0 === $argent && $a_contacter > 10 ) $tasks[] = "Aucune vente en attente : pousse la prospection aujourd'hui.";
		if ( empty( $tasks ) ) $tasks[] = 'Tout est à jour. Lance une recherche de prospects ou recrute un ambassadeur.';
		return $tasks;
	}
}

if ( ! function_exists( 'ag_coach_message' ) ) {
	function ag_coach_message() {
		$jour = function_exists( 'wp_date' ) ? wp_date( 'l d/m' ) : date( 'd/m' );
		$txt  = "Ta feuille de route du $jour\n\n";
		foreach ( ag_daily_roadmap() as $t ) $txt .= '• ' . $t . "\n";
		$txt .= "\nTout piloter : " . admin_url( 'admin.php?page=ag-hub' );
		return $txt;
	}
}

/* ── Cron quotidien : pousse la feuille de route (Telegram interne + email) ── */
add_action( 'init', function () {
	if ( '1' !== get_option( 'ag_coach_on', '1' ) ) {
		$ts = wp_next_scheduled( 'ag_coach_daily' );
		if ( $ts ) wp_unschedule_event( $ts, 'ag_coach_daily' );
		return;
	}
	if ( ! wp_next_scheduled( 'ag_coach_daily' ) ) wp_schedule_event( strtotime( 'tomorrow 8:00' ), 'daily', 'ag_coach_daily' );
} );
add_action( 'ag_coach_daily', function () {
	if ( '1' !== get_option( 'ag_coach_on', '1' ) ) return;
	$msg = ag_coach_message();
	if ( function_exists( 'ag_push' ) ) ag_push( 'Feuille de route du jour', $msg );
	$to = apply_filters( 'ag_calendar_notify_email', get_option( 'ag_calendar_email', get_option( 'admin_email' ) ) );
	wp_mail( $to, 'Ta feuille de route du jour', $msg );
} );

/* ── Bouton : envoyer la feuille de route maintenant + activer/désactiver ── */
add_action( 'admin_post_ag_coach_now', function () {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_coach' ) ) wp_die( 'no' );
	$ok = function_exists( 'ag_push' ) ? ag_push( 'Feuille de route', ag_coach_message() ) : false;
	wp_safe_redirect( admin_url( 'admin.php?page=ag-hub&ag_hub_msg=' . ( $ok ? 'coach_ok' : 'coach_err' ) ) );
	exit;
} );
add_action( 'admin_post_ag_coach_toggle', function () {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_coach' ) ) wp_die( 'no' );
	update_option( 'ag_coach_on', '1' === get_option( 'ag_coach_on', '1' ) ? '0' : '1' );
	$ts = wp_next_scheduled( 'ag_coach_daily' ); if ( $ts ) wp_unschedule_event( $ts, 'ag_coach_daily' );
	if ( '1' === get_option( 'ag_coach_on', '1' ) ) wp_schedule_event( strtotime( 'tomorrow 8:00' ), 'daily', 'ag_coach_daily' );
	wp_safe_redirect( admin_url( 'admin.php?page=ag-hub' ) );
	exit;
} );
