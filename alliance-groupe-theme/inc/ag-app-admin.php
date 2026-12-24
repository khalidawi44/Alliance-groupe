<?php
/**
 * ag-app-admin.php — « Application » dans le tableau de bord WordPress.
 *
 * Demande de Fabrice : retrouver TOUTES les fonctionnalités de l'app mobile
 * (prospection, audit, cartographie des agences → leurs créations, Kali, Trouvés,
 * démarchage) directement dans l'admin WordPress, comme un espace à part, avec
 * exactement les mêmes actions et les MÊMES DONNÉES.
 *
 * Choix : on INTÈGRE la page de l'app (/prospection-mobile) dans une page d'admin
 * via une iframe plein écran. Même code, mêmes données, zéro doublon, toujours
 * synchronisé — ce qui est scanné ici l'est aussi sur mobile, et inversement.
 *
 * @package Alliance_Groupe
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Garantit que la page /prospection-mobile existe (app) et porte le bon template. */
add_action( 'init', function () {
	if ( get_option( 'ag_app_page_v1' ) ) { return; }
	if ( ! get_page_by_path( 'prospection-mobile' ) ) {
		$id = wp_insert_post( array(
			'post_title'   => 'Application',
			'post_name'    => 'prospection-mobile',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$tpl = 'templates/page-prospection-mobile.php';
			if ( file_exists( get_stylesheet_directory() . '/' . $tpl ) ) {
				update_post_meta( $id, '_wp_page_template', $tpl );
			}
		}
	}
	update_option( 'ag_app_page_v1', 1 );
} );

/* Menu admin : « 🚀 Application » (tout en haut) → l'app complète en plein écran. */
add_action( 'admin_menu', function () {
	add_menu_page(
		'Application AG',
		'🚀 Application',
		'manage_options',
		'ag-app',
		'ag_app_admin_render',
		'dashicons-smartphone',
		2
	);
} );

if ( ! function_exists( 'ag_app_admin_render' ) ) {
	function ag_app_admin_render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$url = home_url( '/prospection-mobile' );
		echo '<div class="wrap" style="margin-right:20px;">';
		ag_app_admin_panneau();
		echo '<h1 style="margin-bottom:6px;">🚀 Application — prospection · audit · cartographie · Kali</h1>';
		echo '<p class="description" style="margin:0 0 10px;max-width:900px;">Toutes les fonctionnalités de l\'app mobile, ici dans WordPress, avec <strong>les mêmes données</strong> (prospects, audits, agences cartographiées et leurs créations, preuves Kali, démarchage). Ce que vous faites ici apparaît aussi sur mobile. <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener"><strong>Ouvrir en plein écran ↗</strong></a></p>';
		echo '<iframe src="' . esc_url( $url ) . '" title="Application Alliance Groupe" style="width:100%;height:calc(100vh - 170px);min-height:620px;border:1px solid #dcdcde;border-radius:10px;background:#0b0b0f;"></iframe>';
		echo '</div>';
	}
}

/* Panneau « Aujourd'hui » : l'état réel de la machine commerciale, lu à chaque
   ouverture, au-dessus de l'app. Rien n'est écrit ici, tout est lu. */
if ( ! function_exists( 'ag_app_admin_panneau' ) ) {
	function ag_app_admin_panneau() {
		$liste = (array) get_option( 'ag_prospects', array() );
		$jour  = (array) get_option( 'ag_closer_jour', array() );
		$auj   = gmdate( 'Ymd' );
		$envoy = ( ( $jour['d'] ?? '' ) === $auj ) ? (int) ( $jour['n'] ?? 0 ) : 0;
		$cap   = function_exists( 'ag_closer_cap' ) ? (int) ag_closer_cap() : 0;
		$on    = function_exists( 'ag_closer_on' ) ? (bool) ag_closer_on() : false;

		$total = count( $liste );
		$mails = 0;
		$elig  = 0;
		$inter = 0;
		$offres = array();
		$now   = time();
		foreach ( $liste as $p ) {
			if ( ! empty( $p['email'] ) ) { $mails++; }
			if ( function_exists( 'ag_closer_eligible' ) && ag_closer_eligible( $p ) ) { $elig++; }
			if ( 'interesse' === (string) ( $p['status'] ?? '' ) ) { $inter++; }
			$fin = (int) ( $p['offre_fin'] ?? 0 );
			if ( $fin > $now - 3 * DAY_IN_SECONDS ) {
				$offres[] = array( 'nom' => (string) ( $p['name'] ?? '' ), 'fin' => $fin );
			}
		}
		usort( $offres, function ( $a, $b ) { return $b['fin'] <=> $a['fin']; } );

		$carte = function ( $titre, $valeur, $note = '' ) {
			return '<div style="flex:1 1 150px;min-width:140px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:12px 14px;">'
				. '<div style="font-size:12px;color:#646970;">' . esc_html( $titre ) . '</div>'
				. '<div style="font-size:24px;font-weight:700;line-height:1.3;">' . esc_html( $valeur ) . '</div>'
				. ( '' !== $note ? '<div style="font-size:12px;color:#646970;">' . esc_html( $note ) . '</div>' : '' )
				. '</div>';
		};

		echo '<h2 style="margin:14px 0 8px;">Aujourd\'hui</h2>';
		echo '<div style="display:flex;flex-wrap:wrap;gap:10px;max-width:1100px;margin-bottom:12px;">';
		echo $carte( 'Hugo', $on ? 'Allumé' : 'Éteint', 'envoie depuis la boîte du site' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $carte( 'Envoyés aujourd\'hui', $envoy . ' / ' . $cap, 'plafond du jour' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $carte( 'Prêts à démarcher', (string) $elig, 'avec e-mail, hors opposition' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $carte( 'Avec e-mail', $mails . ' / ' . $total, 'dans le CRM' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $carte( 'Intéressés', (string) $inter, 'à rappeler vite' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</div>';

		echo '<div style="max-width:1100px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:12px 14px;margin-bottom:12px;">';
		echo '<strong>Offres à 24 h</strong>';
		if ( ! $offres ) {
			echo '<p style="margin:6px 0 0;color:#646970;">Aucune offre en cours. Elles apparaissent ici dès que Hugo envoie un message d\'avertissement.</p>';
		} else {
			echo '<ul style="margin:6px 0 0;padding-left:18px;">';
			foreach ( array_slice( $offres, 0, 12 ) as $o ) {
				$fin_txt = wp_date( 'd/m à H\hi', $o['fin'] );
				$etat    = $o['fin'] > $now
					? '<span style="color:#00a32a;font-weight:600;">en cours</span> jusqu\'au ' . esc_html( $fin_txt ) . ' : si la personne répond, la correction offerte est à honorer'
					: '<span style="color:#646970;">terminée</span> le ' . esc_html( $fin_txt );
				echo '<li>' . esc_html( $o['nom'] ) . ' : ' . $etat . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul>';
		}
		echo '</div>';

		$liens = array(
			'ag-closer'       => 'Agent commercial',
			'ag-import-cibles' => 'Importer des cibles',
			'ag-enrichir'     => 'Compléter les fiches',
			'ag-funnel'       => 'Tunnel et analyste',
			'ag-reponses'     => 'Réponses entrantes',
			'ag-boite'        => 'Relevé de la boîte',
			'ag-rapport'      => 'Rapport du soir',
			'ag-appels-offres' => 'Appels d\'offres',
		);
		echo '<p style="max-width:1100px;margin:0 0 14px;">';
		foreach ( $liens as $slug => $lib ) {
			echo '<a class="button" style="margin:0 6px 6px 0;" href="' . esc_url( admin_url( 'admin.php?page=' . $slug ) ) . '">' . esc_html( $lib ) . '</a>';
		}
		echo '</p>';
	}
}
