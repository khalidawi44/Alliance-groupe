<?php
/**
 * ag-autopilot.php — PILOTE AUTOMATIQUE de la chaîne commerciale.
 *
 * PROBLÈME RÉSOLU : toute la prospection tourne en WP-Cron, qui ne se déclenche
 * QUE lorsqu'un visiteur charge une page du site. Peu de trafic = les agents ne
 * partent presque jamais = « aucun client trouvé », sans que rien ne soit cassé.
 *
 * SOLUTION : un planificateur externe gratuit (cron-job.org, UptimeRobot) appelle
 * toutes les ~15 min une URL à jeton :  /wp-json/ag/v1/run?token=XXXX
 * → on déclenche enrichissement, chasse (1×/h), Hugo, relances, relève des réponses.
 * Tout passe par les MÊMES garde-fous (cap journalier, opt-out, chauffe, agent éteint) :
 * ce module ne fait que « réveiller » la chaîne, il ne contourne aucune sécurité.
 *
 * Expose aussi un DIAGNOSTIC qui dit en clair ce qui empêche la production de
 * clients (clé Places manquante, Hugo éteint, aucun prospect avec email…).
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ── Jeton secret (auto-généré une fois) ─────────────────────────────── */
if ( ! function_exists( 'ag_auto_token' ) ) {
	function ag_auto_token() {
		$t = (string) get_option( 'ag_auto_token', '' );
		if ( '' === $t ) { $t = wp_generate_password( 32, false, false ); update_option( 'ag_auto_token', $t, false ); }
		return $t;
	}
}
if ( ! function_exists( 'ag_auto_url' ) ) {
	function ag_auto_url() { return add_query_arg( 'token', ag_auto_token(), rest_url( 'ag/v1/run' ) ); }
}

/* ── Diagnostic : pourquoi ça ne produit pas (encore) ? ──────────────── */
if ( ! function_exists( 'ag_auto_diag' ) ) {
	function ag_auto_diag() {
		$prospects = (array) get_option( 'ag_prospects', array() );
		$avec_mail = 0; $eligibles = 0;
		$peut_tester = function_exists( 'ag_closer_eligible' );
		foreach ( $prospects as $p ) {
			if ( ! empty( $p['email'] ) && is_email( $p['email'] ) ) { $avec_mail++; }
			if ( $peut_tester && ag_closer_eligible( $p ) ) { $eligibles++; }
		}
		$jour = (array) get_option( 'ag_closer_jour', array() );
		// IMPORTANT : Hugo stocke le jour au format gmdate('Ymd') (ex. 20261006).
		// On DOIT comparer au même format, sinon le compteur affiche toujours 0.
		$envoyes_auj = ( ( $jour['d'] ?? '' ) === gmdate( 'Ymd' ) ) ? (int) ( $jour['n'] ?? 0 ) : 0;
		$cap         = function_exists( 'ag_closer_cap' ) ? ag_closer_cap() : 0;
		$sigs        = (array) get_option( 'ag_signatures', array() );
		$places      = function_exists( 'ag_places_key' ) ? ag_places_key() : '';
		$hugo_on     = function_exists( 'ag_closer_on' ) ? ag_closer_on() : false;
		$from        = function_exists( 'ag_closer_expediteur' ) ? (array) ag_closer_expediteur() : array( '' );
		$smtp        = (bool) get_option( 'ag_smtp_host', '' ) || (bool) get_option( 'ag_smtp_user', '' )
			|| ( defined( 'AG_SMTP_HOST' ) && AG_SMTP_HOST ) || ( defined( 'AG_SMTP_USER' ) && AG_SMTP_USER );

		$bloc = array();  // VRAIS blocages : tant qu'ils sont là, zéro email possible.
		$warn = array();  // Avertissements : l'envoi marche, mais quelque chose est à améliorer.
		if ( '' === $places ) { $bloc[] = 'Clé Google Places MANQUANTE → le chasseur ne peut trouver aucun NOUVEAU prospect (Prospection → Réglages). (N\'empêche pas d\'écrire aux prospects déjà présents.)'; }
		if ( ! $hugo_on )      { $bloc[] = 'Hugo (démarchage) est ÉTEINT → aucun email ne part (Prospection → Hugo : activer l\'agent).'; }
		if ( 0 === $avec_mail ) { $bloc[] = 'Aucun prospect avec email → rien à démarcher pour l\'instant : laisse tourner la chasse + l\'enrichissement (ça se remplit tout seul), ou importe des cibles.'; }
		// IMPORTANT : l'expéditeur d'Hugo n'est PAS un blocage. Sans lui, les emails
		// partent quand même (le From vient du SMTP) ; seul le Reply-To manque.
		if ( empty( $from[0] ) || ! is_email( $from[0] ) ) {
			$warn[] = 'Expéditeur d\'Hugo non renseigné : les emails PARTENT quand même (l\'adresse d\'envoi vient du SMTP). Mais les RÉPONSES des prospects iront sur l\'adresse SMTP par défaut. Pour choisir où arrivent les réponses, mets l\'email d\'envoi dans l\'écran Hugo (Prospection → Hugo).';
		}

		return array(
			'prospects_total'           => count( $prospects ),
			'prospects_avec_email'      => $avec_mail,
			'prospects_eligibles'       => $eligibles,
			'cap_jour'                  => $cap,
			'emails_envoyes_aujourdhui' => $envoyes_auj,
			'contrats_signes'           => count( $sigs ),
			'places_key'                => '' !== $places ? 'ok' : 'manquante',
			'hugo'                      => $hugo_on ? 'actif' : 'éteint',
			'smtp'                      => $smtp ? 'ok' : 'à vérifier',
			'dernier_run'               => (int) get_option( 'ag_auto_last', 0 ),
			'bloquants'                 => $bloc,
			'avertissements'            => $warn,
		);
	}
}

/* ── Le vrai travail (lourd) : appels externes, Hugo, chasse Places… ──── */
if ( ! function_exists( 'ag_auto_tick' ) ) {
	function ag_auto_tick( $heavy = true ) {
		// Détaché : on finit même si l'appelant a raccroché (loopback non bloquant).
		if ( function_exists( 'ignore_user_abort' ) ) { ignore_user_abort( true ); }
		if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( $heavy ? 150 : 45 ); }
		$now = time(); $ran = array();
		// On enregistre le passage DÈS LE DÉBUT : ainsi « dernier passage auto »
		// reflète toujours le déclencheur, même si une étape lente est coupée
		// ensuite par l'hébergeur (sinon on croit à tort que rien ne tourne).
		update_option( 'ag_auto_last', $now, false );
		// RAPIDE et PRIORITAIRE (toujours) : l'ENVOI d'Hugo d'abord (ag_closer_cron),
		// puis les relances chaudes et la relève des réponses. Ces 3-là sont légers :
		// le bouton « Lancer maintenant » n'exécute QUE ça → réponse quasi immédiate,
		// et les emails sont partis avant toute étape lente.
		foreach ( array( 'ag_closer_cron', 'ag_rc_cron', 'ag_boite_cron' ) as $hook ) {
			if ( has_action( $hook ) ) { do_action( $hook ); $ran[] = $hook; }
		}
		// Rapport du soir (20h) : compile la journée et l'envoie (email + Telegram + SMS).
		// Vérifié à chaque tour (garde interne : 1×/jour, à partir de l'heure réglée).
		if ( function_exists( 'ag_rapport_cron_maybe' ) && ag_rapport_cron_maybe() ) { $ran[] = 'ag_rapport_soir'; }
		// BUDGET DE TEMPS : le tour s'arrête net avant le délai de nginx (plus de
		// 504). Ce qui n'a pas eu le temps de passer reprend au tour suivant — il y
		// en a 96 par jour, donc tout finit par tourner, étalé et sans coupure.
		$deadline = $now + max( 15, (int) apply_filters( 'ag_auto_budget', 40 ) );
		$go = function () use ( $deadline ) { return time() < $deadline; };
		// LOURD (seulement en mode auto / cron, pas au clic) : chasse Places (1×/h),
		// relances (1×/j), agents, puis enrichissement (le plus lent) en DERNIER.
		if ( $heavy ) {
			if ( $go() && has_action( 'ag_prospect_cron' ) && $now - (int) get_option( 'ag_auto_hunt', 0 ) > 3500 ) {
				do_action( 'ag_prospect_cron' ); update_option( 'ag_auto_hunt', $now, false ); $ran[] = 'ag_prospect_cron';
			}
			if ( $go() && has_action( 'ag_relance_cron' ) && $now - (int) get_option( 'ag_auto_relance', 0 ) > 80000 ) {
				do_action( 'ag_relance_cron' ); update_option( 'ag_auto_relance', $now, false ); $ran[] = 'ag_relance_cron';
			}
			// L'analyste (« Léa ») lit le tunnel et pousse son orientation : 1×/jour.
			if ( $go() && function_exists( 'ag_funnel_cron_maybe' ) && ag_funnel_cron_maybe() ) { $ran[] = 'ag_funnel_analyste'; }
			// Max l'expérimentateur : promeut tout seul la variante gagnante quand elle est nette.
			if ( $go() && function_exists( 'ag_ab_auto_promote' ) && ag_ab_auto_promote() ) { $ran[] = 'ag_ab_promotion'; }
			// Le Gardien de réputation : frein/chauffe automatique du plafond d'Hugo.
			if ( $go() && function_exists( 'ag_gardien_cron_maybe' ) && ag_gardien_cron_maybe() ) { $ran[] = 'ag_gardien'; }
			// Le Community Manager : diagnostic de croissance + relance de la chasse à sec.
			if ( $go() && function_exists( 'ag_cm_cron_maybe' ) && ag_cm_cron_maybe() ) { $ran[] = 'ag_cm'; }
			// Robot vocal (Emma) : appels automatiques, SEULEMENT si activé + heures
			// légales (le tour s'auto-censure). OFF par défaut (démarchage sensible).
			if ( $go() && function_exists( 'ag_voice_tour' ) && function_exists( 'ag_voice_auto_on' ) && ag_voice_auto_on() ) {
				$nv = ag_voice_tour( (int) apply_filters( 'ag_voice_per_run', 5 ) );
				if ( $nv ) { $ran[] = 'ag_voice(' . $nv . ')'; }
			}
			// Enrichissement EN DERNIER (le vrai goulot : il trouve les emails sans
			// lesquels Hugo n'a personne à qui écrire). On lui donne le TEMPS QUI
			// RESTE dans le tour (borné) au lieu d'un lot fixe de 3 : il vide le
			// backlog bien plus vite, tout en restant sous le délai serveur.
			if ( $go() && function_exists( 'ag_enrich_on' ) && ag_enrich_on() && function_exists( 'ag_enrich_tour' ) ) {
				$reste = max( 4, $deadline - time() );
				$reste = min( $reste, (int) apply_filters( 'ag_enrich_budget', 20 ) );
				$b = ag_enrich_tour( (int) apply_filters( 'ag_enrich_per_run', 40 ), $reste );
				$ran[] = 'ag_enrich(' . (int) ( $b['vues'] ?? 0 ) . ')';
			}
			if ( ! $go() ) { $ran[] = 'budget-atteint→suite au prochain tour'; }
		}
		update_option( 'ag_auto_last', $now, false );
		update_option( 'ag_auto_last_ran', $ran, false );
		return $ran;
	}
}

/* ── Endpoints : /run (répond VITE + lance en fond) et /worker (bosse) ── */
add_action( 'rest_api_init', function () {
	// Déclencheur appelé par le planificateur externe : répond en < 1 s.
	register_rest_route( 'ag/v1', '/run', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => '__return_true', // jeton vérifié dans le callback
		'callback'            => function ( $req ) {
			if ( '' === ag_auto_token() || ! hash_equals( ag_auto_token(), (string) $req->get_param( 'token' ) ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'err' => 'token' ), 403 );
			}
			// EXÉCUTION SYNCHRONE : on fait VRAIMENT le travail puis on répond.
			// (L'ancien fastcgi_finish_request fermait la connexion mais Hostinger
			// ne continuait PAS l'exécution détachée → /run répondait vite SANS rien
			// faire = panne silencieuse « dernier passage : 3 jours ».) ag_auto_tick
			// pose ignore_user_abort + set_time_limit(150) et enregistre le passage
			// dès le début ; le travail est borné (chasse = 6 cibles/tour), donc on
			// reste sous le délai nginx. Même si le planificateur raccroche, le tour
			// se termine (ignore_user_abort).
			$ran = ag_auto_tick();
			return new WP_REST_Response( array(
				'ok'   => true,
				'mode' => 'sync',
				'ran'  => $ran,
				'note' => 'Chaine executee (synchrone).',
				'diag' => ag_auto_diag(),
			), 200 );
		},
	) );
	// Ouvrier : fait le travail lourd, détaché. Personne n'attend sa réponse.
	register_rest_route( 'ag/v1', '/worker', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => '__return_true',
		'callback'            => function ( $req ) {
			if ( '' === ag_auto_token() || ! hash_equals( ag_auto_token(), (string) $req->get_param( 'token' ) ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'err' => 'token' ), 403 );
			}
			$ran = ag_auto_tick();
			return new WP_REST_Response( array( 'ok' => true, 'ran' => $ran ), 200 );
		},
	) );
} );

/* ── FILET DE SÉCURITÉ : WP-Cron horaire ─────────────────────────────────
 * cron-job.org peut tomber (job désactivé, en échec) et alors PLUS RIEN ne
 * tourne, en silence (c'est arrivé : « dernier passage auto : 3 jours »). On
 * ajoute donc un second déclencheur, le WP-Cron de WordPress, qui se lance au
 * fil du trafic du site. Il ne remplace pas cron-job.org (dépend du trafic)
 * mais évite l'arrêt total : dès qu'une page est visitée, le pilote repart.
 */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ag_auto_wpcron' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'ag_auto_wpcron' );
	}
} );
add_action( 'ag_auto_wpcron', function () {
	if ( function_exists( 'ag_auto_tick' ) ) { ag_auto_tick( true ); }
} );

/* Chasse : on traite peu de cibles par passage (rapide, sous le délai nginx).
   Le pointeur tourne, donc tout le parc de cibles est couvert au fil des tours. */
add_filter( 'ag_auto_per_run', function () { return 3; } );

/* ── AUTO-CONFIGURATION « TOUT ON » (demande de Fabrice) ──────────────────
 * Au premier chargement après une synchro, on ALLUME tous les agents, on amorce
 * la chasse et on règle la cadence — une seule fois (drapeau de version). Fabrice
 * n'a rien à cocher : la machine cherche, trouve et prospecte toute seule.
 * Pour relancer cette config (après une évolution), on bumpe la version.
 */
add_action( 'init', function () {
	if ( 'v4' === (string) get_option( 'ag_auto_boot', '' ) ) { return; }

	// 1) Tous les interrupteurs des agents sur ON.
	foreach ( array(
		'ag_closer_on',      // Hugo : démarchage email
		'ag_enrich_on',      // enrichissement : trouve les emails des prospects chassés
		'ag_rc_on',          // relance à chaud
		'ag_cm_on',          // Community Manager / croissance
		'ag_cm_autofeed',    // relance auto de la chasse quand elle est à sec
		'ag_gardien_on',     // gardien de réputation (frein/chauffe auto)
		'ag_scoreur_on',     // priorisation de la file
		'ag_ab_on',          // Max : A/B de l'objet
		'ag_rapport_soir_on',// rapport du soir
		'ag_voice_auto_on',  // Emma : appels automatiques (activé en connaissance de cause — demande Fabrice 30/10 ; B2B, heures légales, avocats exclus, opt-out)
	) as $opt ) {
		update_option( $opt, 1, false );
	}

	// 1 bis) Robot vocal Emma : heure d'appel préférée fixée à 15h30 (demande Fabrice).
	update_option( 'ag_voice_heure', '15:30', false );

	// 2) Chasse : cadence quotidienne en secours (le pilote la relance ~1×/h de
	//    toute façon) + amorçage des cibles si la liste est vide.
	update_option( 'ag_auto_freq', 'daily', false );
	$next = wp_next_scheduled( 'ag_prospect_cron' );
	if ( $next ) { wp_unschedule_event( $next, 'ag_prospect_cron' ); }
	if ( ! wp_next_scheduled( 'ag_prospect_cron' ) ) { wp_schedule_event( time() + 300, 'daily', 'ag_prospect_cron' ); }
	$searches = (array) get_option( 'ag_auto_searches', array() );
	if ( empty( $searches ) && function_exists( 'ag_cm_bank' ) ) {
		update_option( 'ag_auto_searches', ag_cm_bank(), false );
	}

	// 3) Toute l'equipe du cabinet au travail (v4) : Salvo (feuille de route du matin)
	//    puis le Directeur arme ce qui est reellement pret (Matteo, Hugo, Alessia, Enzo,
	//    relances). Le verrou de relecture du contrat n'est jamais force.
	update_option( 'ag_coach_on', '1' );
	if ( function_exists( 'ag_dir_tout_allumer' ) ) { ag_dir_tout_allumer(); }

	update_option( 'ag_auto_boot', 'v4', false );
	if ( function_exists( 'ag_activity_log' ) ) {
		ag_activity_log( '⚙️ Auto-configuration : tous les agents activés (chasse, enrichissement, Hugo, relances, Max, Gardien, Scoreur, Community Manager, rapport du soir, Emma appels 15h30).' );
	}
	if ( function_exists( 'ag_push' ) ) {
		ag_push( '⚙️ Pilote configuré — tout est ON (Emma incluse)', 'La chasse trouve toute seule, Hugo démarche par email, Emma appelle vers 15h30 (heures légales, B2B, avocats exclus), les agents veillent. Vérifie que le fournisseur voix (Retell/Twilio) est configuré pour que les appels partent.' );
	}
}, 20 );

/* ── Écran admin : URL à coller + diagnostic + Gmail contrat ─────────── */
add_action( 'admin_menu', function () {
	add_submenu_page( 'ag-prospects', 'Pilote automatique', '🤖 Pilote automatique', 'manage_options', 'ag-autopilot', 'ag_auto_render' );
}, 25 );

add_action( 'admin_init', function () {
	if ( isset( $_POST['ag_auto_save'] ) && check_admin_referer( 'ag_auto' ) ) {
		update_option( 'ag_contrat_gmail', sanitize_email( wp_unslash( $_POST['ag_contrat_gmail'] ?? '' ) ), false );
	}
	if ( isset( $_POST['ag_auto_regen'] ) && check_admin_referer( 'ag_auto' ) ) {
		update_option( 'ag_auto_token', wp_generate_password( 32, false, false ), false );
	}
	// Lancer un tour TOUT DE SUITE, sans service externe : prouve l'envoi + met à jour le diagnostic.
	if ( isset( $_POST['ag_auto_now'] ) && check_admin_referer( 'ag_auto' ) && current_user_can( 'manage_options' ) ) {
		$avant = (array) get_option( 'ag_closer_jour', array() );
		$n0    = ( ( $avant['d'] ?? '' ) === gmdate( 'Ymd' ) ) ? (int) ( $avant['n'] ?? 0 ) : 0;
		$ran   = function_exists( 'ag_auto_tick' ) ? (array) ag_auto_tick( false ) : array();
		$apres = (array) get_option( 'ag_closer_jour', array() );
		$n1    = ( ( $apres['d'] ?? '' ) === gmdate( 'Ymd' ) ) ? (int) ( $apres['n'] ?? 0 ) : 0;
		$d2    = ag_auto_diag();
		set_transient( 'ag_auto_now_msg', array(
			'ran'       => $ran,
			'envoyes'   => max( 0, $n1 - $n0 ),
			'cumul'     => $n1,
			'cap'       => (int) ( $d2['cap_jour'] ?? 0 ),
			'eligibles' => (int) ( $d2['prospects_eligibles'] ?? 0 ),
		), 60 );
	}
} );

if ( ! function_exists( 'ag_auto_render' ) ) {
	function ag_auto_render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$url   = ag_auto_url();
		$d     = ag_auto_diag();
		$gmail = (string) get_option( 'ag_contrat_gmail', 'fabrice.doucet44@gmail.com' );
		echo '<div class="wrap"><h1>🤖 Pilote automatique commercial</h1>';
		echo '<p>Pour que l\'équipe tourne <strong>24/7 sans s\'arrêter</strong> (même sans visiteur), un planificateur gratuit doit appeler cette adresse toutes les <strong>10-15 min</strong> :</p>';
		echo '<p><input type="text" readonly value="' . esc_attr( $url ) . '" style="width:100%;max-width:860px;font-family:monospace" onclick="this.select()"></p>';
		echo '<p class="description">Gratuit : <a href="https://cron-job.org" target="_blank" rel="noopener">cron-job.org</a> (ou UptimeRobot). Crée un « cron job », colle cette URL, intervalle 15 min, enregistre. C\'est tout : la chasse, Hugo, les relances et la relève des réponses partent alors tout seuls, en continu.</p>';
		echo '<form method="post" style="margin:10px 0 18px;display:flex;gap:8px;flex-wrap:wrap">';
		wp_nonce_field( 'ag_auto' );
		echo '<button class="button button-primary" name="ag_auto_now" value="1">▶ Lancer un tour maintenant</button>';
		echo '<button class="button" name="ag_auto_regen" value="1" onclick="return confirm(\'Régénérer le jeton ? L\\\'ancienne URL cessera de marcher.\');">Régénérer le jeton</button></form>';

		$msg = get_transient( 'ag_auto_now_msg' );
		if ( is_array( $msg ) ) {
			delete_transient( 'ag_auto_now_msg' );
			$env  = (int) ( $msg['envoyes'] ?? 0 );
			$cum  = (int) ( $msg['cumul'] ?? 0 );
			$cap  = (int) ( $msg['cap'] ?? 0 );
			$elig = (int) ( $msg['eligibles'] ?? 0 );
			$ran  = implode( ', ', array_map( 'sanitize_text_field', (array) ( $msg['ran'] ?? array() ) ) );
			$coul = $env > 0 ? '#1e7e34' : '#996800';
			echo '<div style="background:#f0f6fc;border-left:4px solid ' . esc_attr( $coul ) . ';padding:10px 14px;max-width:860px;margin-bottom:14px">';
			if ( $env > 0 ) {
				$txt = '✉️ <strong>' . esc_html( (string) $env ) . ' email(s) envoyé(s)</strong> à l\'instant. '
					. 'Total aujourd\'hui : ' . esc_html( (string) $cum ) . ' / ' . esc_html( (string) $cap ) . '.';
			} elseif ( $cap > 0 && $cum >= $cap ) {
				$txt = '✅ <strong>Plafond du jour atteint</strong> (' . esc_html( (string) $cum ) . ' / ' . esc_html( (string) $cap )
					. ' déjà envoyés aujourd\'hui). C\'est normal — c\'est la chauffe du domaine. Reviens demain, ou augmente le plafond dans l\'écran Hugo.';
			} elseif ( 0 === $elig ) {
				$txt = 'Aucun email ce tour : <strong>0 prospect éligible</strong> en ce moment. '
					. 'Soit ils ont déjà été contactés récemment (Hugo attend 2 jours entre deux messages), soit ils ont répondu / sont marqués client-refus-ne plus contacter. '
					. 'La chasse + l\'enrichissement (tour auto) ramènent de nouvelles cibles.';
			} else {
				$txt = 'Tour exécuté, 0 email ce passage (' . esc_html( (string) $elig ) . ' éligible(s) — réessaie, ou vérifie le plafond).';
			}
			echo '<strong>Tour exécuté.</strong> ' . $txt;
			if ( '' !== $ran ) { echo '<br><span class="description">Agents réveillés : ' . esc_html( $ran ) . '</span>'; }
			echo '</div>';
		}

		echo '<h2>État — pourquoi ça ne produit pas encore</h2>';
		if ( ! empty( $d['bloquants'] ) ) {
			echo '<div style="background:#fff8e5;border-left:4px solid #dba617;padding:10px 14px;max-width:860px"><strong>À débloquer :</strong><ul style="margin:6px 0 0">';
			foreach ( $d['bloquants'] as $b ) { echo '<li>' . esc_html( $b ) . '</li>'; }
			echo '</ul></div>';
		} else {
			echo '<p style="color:#1e7e34">✅ Aucun blocage détecté — laisse tourner : les résultats arrivent avec le volume et le temps (chauffe du domaine, cap journalier).</p>';
		}
		if ( ! empty( $d['avertissements'] ) ) {
			echo '<div style="background:#f0f6fc;border-left:4px solid #0073aa;padding:10px 14px;max-width:860px;margin-top:10px"><strong>ℹ️ À améliorer (n\'empêche pas l\'envoi) :</strong><ul style="margin:6px 0 0">';
			foreach ( $d['avertissements'] as $w ) { echo '<li>' . esc_html( $w ) . '</li>'; }
			echo '</ul></div>';
		}
		$rows = array(
			'Prospects (total)'           => (string) $d['prospects_total'],
			'Prospects avec email'        => (string) $d['prospects_avec_email'],
			'Prospects éligibles (prêts à démarcher)' => (string) $d['prospects_eligibles'],
			'Emails envoyés aujourd\'hui' => (string) $d['emails_envoyes_aujourdhui'] . ' / ' . (string) $d['cap_jour'] . ' (plafond du jour)',
			'Contrats signés'             => (string) $d['contrats_signes'],
			'Clé Google Places'           => $d['places_key'],
			'Hugo (démarchage)'           => $d['hugo'],
			'SMTP'                        => $d['smtp'],
			'Dernier passage auto'        => $d['dernier_run'] ? human_time_diff( $d['dernier_run'], time() ) . ' avant maintenant' : 'jamais',
		);
		echo '<table class="widefat striped" style="max-width:560px;margin-top:10px"><tbody>';
		foreach ( $rows as $k => $v ) { echo '<tr><th style="text-align:left">' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>'; }
		echo '</tbody></table>';

		echo '<h2 style="margin-top:24px">📄 Recevoir les contrats dans ton Gmail</h2>';
		echo '<form method="post">';
		wp_nonce_field( 'ag_auto' );
		echo '<p>Chaque contrat signé est envoyé <strong>en copie</strong> à cette adresse (en plus de la boîte maison) :</p>';
		echo '<p><input type="email" name="ag_contrat_gmail" value="' . esc_attr( $gmail ) . '" style="width:360px" placeholder="ton-adresse@gmail.com"> <button class="button button-primary" name="ag_auto_save" value="1">Enregistrer</button></p>';
		echo '<p class="description">Laisse vide pour désactiver la copie Gmail.</p>';
		echo '</form></div>';
	}
}
