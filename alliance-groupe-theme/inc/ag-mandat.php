<?php
/**
 * Tunnels de vente SANS APPEL :
 *  1. Audit payant (mandat signé) — `?ag_mandat=1&tier=deep|expert`
 *     Le client remplit un formulaire (URL + coordonnées + AUTORISATION écrite
 *     horodatée = mandat) puis paie directement. Aucun appel nécessaire.
 *  2. Rendez-vous « site personnalisé » — `?ag_rdv=1`
 *     Petit formulaire (email/tel/commerce/besoin + créneau) → crée un événement
 *     dans le Google Agenda de Fabrice (via ag_calendar_notify) + notification.
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ------------------------------------------------------------- Config des paliers */
if ( ! function_exists( 'ag_mandat_tier' ) ) {
	function ag_mandat_tier( $t ) {
		$opt = function_exists( 'ag_tester_opt' ) ? 'ag_tester_opt' : null;
		if ( 'expert' === $t ) {
			return array(
				'kind'  => 'expert',
				'label' => 'Diagnostic Expert 24h',
				'price' => $opt ? (float) ag_tester_opt( 'deep_price' ) : 290,
				// UNIQUEMENT le lien 290 € dédié — jamais le lien 49 € (sinon mauvais montant).
				'pay'   => function_exists( 'ag_tester_pay_link' ) ? ag_tester_pay_link( 'expert' ) : ( $opt ? (string) ag_tester_opt( 'deep_pay_url' ) : '' ),
				'desc'  => 'Scan de sécurité en profondeur (simulation d\'attaque réelle, ports, vulnérabilités connues, plugins). Rapport complet + plan de correction chiffré, livré en moins de ' . ( function_exists( 'ag_delai_expert' ) ? ag_delai_expert() : '48' ) . ' h.',
			);
		}
		return array(
			'kind'  => 'deep',
			'label' => 'Audit approfondi',
			'price' => $opt ? (float) ag_tester_opt( 'price' ) : 49,
			'pay'   => function_exists( 'ag_tester_pay_link' ) ? ag_tester_pay_link( 'audit' ) : ( $opt ? (string) ag_tester_opt( 'pay_url' ) : '' ),
			'desc'  => 'Analyse de sécurité complète de votre site : sauvegardes/config exposées, versions de plugins et du CMS, énumération des comptes, en-têtes de sécurité, SSL, xmlrpc… Rapport détaillé + recommandations de correction.',
		);
	}
}

/* ---------------------------------------------- 1) Tunnel MANDAT (rendu autonome) */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['ag_mandat'] ) ) return;
	$tier = ( isset( $_GET['tier'] ) && 'expert' === $_GET['tier'] ) ? 'expert' : 'deep';
	$site = isset( $_GET['site'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_GET['site'] ) ) ) : '';
	ag_mandat_render( $tier, $site );
	exit;
} );

if ( ! function_exists( 'ag_mandat_render' ) ) {
	function ag_mandat_render( $tier, $site = '' ) {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		$T      = ag_mandat_tier( $tier );
		$price  = (float) $T['price'];
		$haspay = '' !== trim( (string) $T['pay'] );
		$logo   = get_stylesheet_directory_uri() . '/assets/images/logo-carte-square.jpg';
		$err    = isset( $_GET['err'] ) ? sanitize_key( $_GET['err'] ) : '';
		$okp    = isset( $_GET['ok'] );
		?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
		<title>Commander : <?php echo esc_html( $T['label'] ); ?> · Alliance Groupe</title>
		<style>
			*{box-sizing:border-box}body{margin:0;background:#0b0b0f;color:#fff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;line-height:1.55;}
			.wrap{max-width:620px;margin:0 auto;padding:24px 16px 60px;}
			.top{display:flex;align-items:center;gap:10px;margin-bottom:16px;}.top img{width:34px;height:34px;border-radius:8px;}.top b{font-size:1.05rem;}.top b span{color:#d4b45c;}
			.tag{display:inline-block;background:#15151b;color:#e6b35a;border:1px solid #e6b35a;border-radius:100px;padding:4px 13px;font-size:.75rem;font-weight:700;}
			h1{font-size:1.5rem;margin:12px 0 4px;}
			.price{font-size:2rem;font-weight:800;color:#d4b45c;margin:6px 0 2px;}
			.desc{color:#c9c9d2;font-size:.95rem;margin:8px 0 18px;}
			.card{background:#14141a;border:1px solid #26262f;border-radius:16px;padding:18px;}
			label.f{display:block;font-weight:600;color:#e6e6ee;margin:12px 0 5px;font-size:.9rem;}
			input[type=text],input[type=email],input[type=url],input[type=tel]{width:100%;padding:13px;border-radius:10px;border:1px solid #333;background:#0e0e13;color:#fff;font-size:1rem;}
			.chk{display:flex;gap:10px;align-items:flex-start;margin:14px 0;color:#cfcfd6;font-size:.86rem;}
			.chk input{margin-top:3px;transform:scale(1.25);flex:0 0 auto;}.chk span{flex:1;min-width:0;}
			.cta{display:block;width:100%;text-align:center;background:linear-gradient(135deg,#d4b45c,#b98f2f);color:#0b0b0f;font-weight:800;padding:16px;border-radius:14px;text-decoration:none;font-size:1.05rem;border:0;cursor:pointer;margin-top:16px;}
			.mand{background:#101826;border:1px solid #24405f;border-radius:12px;padding:12px 14px;margin:14px 0;color:#aac4e6;font-size:.84rem;}
			.err{color:#ff6b6b;font-size:.86rem;margin:8px 0;}
			.leg{color:#8a8a92;font-size:.78rem;margin-top:14px;text-align:center;}
			a.back{display:inline-block;margin:12px 0 0;color:#d4b45c;font-weight:700;text-decoration:none;}
		</style></head><body>
		<a class="back" href="<?php echo esc_url( home_url( '/tester-mon-site' ) ); ?>">← Retour</a>
		<div class="wrap">
			<div class="top"><img src="<?php echo esc_url( $logo ); ?>" alt=""><b>Alliance <span>Groupe</span></b></div>
			<span class="tag">🛡️ COMMANDE SÉCURISÉE</span>
			<h1><?php echo esc_html( $T['label'] ); ?></h1>
			<div class="price"><?php echo esc_html( number_format_i18n( $price, 0 ) ); ?> €</div>
			<p class="desc"><?php echo esc_html( $T['desc'] ); ?></p>
			<?php if ( $okp ) : ?><div class="mand" style="background:#0e1f13;border-color:#2e6a3f;color:#bfe6c9;">✅ <strong>Commande &amp; mandat enregistrés.</strong> Un email de confirmation vient de vous être envoyé. Vous recevez votre <strong>lien de paiement sécurisé par email</strong> aujourd'hui.</div><?php endif; ?>
			<?php if ( 'email' === $err ) : ?><p class="err">Merci d'indiquer une adresse email valide et l'URL de votre site.</p><?php endif; ?>
			<?php if ( 'mandat' === $err ) : ?><p class="err">Vous devez cocher l'autorisation (mandat) pour commander.</p><?php endif; ?>
			<?php if ( 'nonce' === $err ) : ?><p class="err">Session expirée, réessayez.</p><?php endif; ?>
			<?php if ( ! $okp ) : ?>
			<form class="card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ag_mandat_order">
				<input type="hidden" name="tier" value="<?php echo esc_attr( $T['kind'] ); ?>">
				<input type="hidden" name="_n" value="<?php echo esc_attr( wp_create_nonce( 'ag_mandat' ) ); ?>">
				<label class="f">Adresse de votre site *</label>
				<input type="text" inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="url" name="site" required placeholder="votresite.fr" value="<?php echo esc_attr( $site ); ?>">
				<label class="f">Votre nom / raison sociale *</label>
				<input type="text" name="nom" required placeholder="Nom ou entreprise">
				<label class="f">Email *</label>
				<input type="email" name="email" required placeholder="vous@exemple.com">
				<label class="f">Téléphone</label>
				<input type="tel" name="phone" placeholder="06 12 34 56 78">
				<div class="mand">🔒 <strong>Mandat / autorisation</strong> : obligatoire pour tout audit approfondi (art. 323-1 C. pénal). En cochant, vous signez électroniquement cette autorisation (date + heure + IP conservées).</div>
				<label class="chk"><input type="checkbox" name="mandat" value="1" required><span>J'atteste être le <strong>propriétaire ou le représentant autorisé</strong> du site ci-dessus et j'<strong>autorise Alliance Groupe</strong> à réaliser cet audit de sécurité sur ce site.</span></label>
				<label class="chk"><input type="checkbox" name="waive" value="1"><span>Je demande la <strong>fourniture immédiate après paiement</strong> et renonce à mon délai de rétractation de 14 jours (services numériques).</span></label>
				<label class="chk"><input type="checkbox" name="cgv" value="1" required><span>J'accepte les <strong>conditions générales</strong> et je passe une <strong>commande ferme</strong> de <?php echo esc_html( number_format_i18n( $price, 0 ) ); ?> €.</span></label>
				<button type="submit" class="cta"><?php echo $haspay ? '💳 Payer ' . esc_html( number_format_i18n( $price, 0 ) ) . ' € et commander' : '📩 Commander (' . esc_html( number_format_i18n( $price, 0 ) ) . ' €) et recevoir le lien de paiement'; ?></button>
			</form>
			<?php endif; ?>
			<p class="leg">Paiement sécurisé. Facture envoyée par email. L'audit approfondi n'est jamais réalisé sans votre autorisation écrite.</p>
		</div></body></html><?php
	}
}

/* Handler : enregistre le mandat + la commande en attente, puis envoie payer. */
add_action( 'admin_post_nopriv_ag_mandat_order', 'ag_mandat_order' );
add_action( 'admin_post_ag_mandat_order', 'ag_mandat_order' );
if ( ! function_exists( 'ag_mandat_order' ) ) {
	function ag_mandat_order() {
		$tier = ( ( $_POST['tier'] ?? '' ) === 'expert' ) ? 'expert' : 'deep';
		$site = isset( $_POST['site'] ) ? ( function_exists( 'ag_site_url_clean' ) ? ag_site_url_clean( wp_unslash( $_POST['site'] ) ) : esc_url_raw( wp_unslash( $_POST['site'] ) ) ) : '';
		$back = add_query_arg( array( 'ag_mandat' => 1, 'tier' => $tier, 'site' => rawurlencode( $site ) ), home_url( '/' ) );
		if ( ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_mandat' ) ) { wp_safe_redirect( add_query_arg( 'err', 'nonce', $back ) ); exit; }
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$nom   = sanitize_text_field( wp_unslash( $_POST['nom'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		if ( '' === $site || ! is_email( $email ) ) { wp_safe_redirect( add_query_arg( 'err', 'email', $back ) ); exit; }
		if ( empty( $_POST['mandat'] ) || empty( $_POST['cgv'] ) ) { wp_safe_redirect( add_query_arg( 'err', 'mandat', $back ) ); exit; }

		$T     = ag_mandat_tier( $tier );
		$price = (float) $T['price'];
		$ip    = function_exists( 'ag_tester_client_ip' ) ? ag_tester_client_ip() : ( $_SERVER['REMOTE_ADDR'] ?? '' );

		// Mandat horodaté (signature électronique simple) — preuve d'autorisation.
		$mandats = (array) get_option( 'ag_mandats', array() );
		$mandats[] = array(
			'tier' => $tier, 'label' => $T['label'], 'site' => $site, 'nom' => $nom, 'email' => $email, 'phone' => $phone,
			'price' => $price, 'accepted_at' => current_time( 'mysql' ), 'ip' => $ip, 'waive' => ! empty( $_POST['waive'] ), 'paid' => 0,
		);
		if ( count( $mandats ) > 300 ) $mandats = array_slice( $mandats, -300 );
		update_option( 'ag_mandats', $mandats, false );

		// Commande en attente PARTAGÉE avec le webhook PayPal (déblocage/livraison au paiement).
		if ( function_exists( 'ag_rapport_key' ) ) {
			$pend = (array) get_option( 'ag_audit_pending', array() );
			$dup  = false;
			foreach ( $pend as $p ) { if ( empty( $p['paid'] ) && ag_rapport_key( $p['site'] ?? '' ) === ag_rapport_key( $site ) && strtolower( (string) ( $p['email'] ?? '' ) ) === strtolower( $email ) ) { $dup = true; break; } }
			if ( ! $dup ) {
				$pend[] = array( 'site' => $site, 'name' => $nom, 'email' => $email, 'price' => $price, 'ts' => time(), 'paid' => 0, 'txn' => '', 'tier' => $tier );
				if ( count( $pend ) > 300 ) $pend = array_slice( $pend, -300 );
				update_option( 'ag_audit_pending', $pend, false );
			}
		}
		if ( function_exists( 'ag_push' ) ) ag_push( '🛒 ' . $T['label'] . ' commandé (mandat signé)', $nom . ' (' . $email . ') — ' . $site . ' — ' . number_format_i18n( $price, 0 ) . ' €' );
		if ( function_exists( 'ag_sms' ) )  ag_sms( '🛒 ' . $T['label'] . ' : ' . $nom . ' — ' . $site . ' (' . number_format_i18n( $price, 0 ) . ' €)' );

		$pay = trim( (string) $T['pay'] );

		// Accusé de réception immédiat au client : sans lui, une commande signée restait sans aucune trace
		// tant que le lien de paiement n'était pas envoyé à la main. Avec lien : bouton pour payer ou reprendre.
		$prix_txt = number_format_i18n( $price, 0 ) . ' €';
		if ( function_exists( 'ag_email_wrap' ) ) {
			$inner = '<p>Bonjour' . ( $nom ? ' ' . esc_html( $nom ) : '' ) . ',</p>'
				. '<p>Votre commande est bien enregistrée, avec votre autorisation signée.</p>'
				. '<p><strong>' . esc_html( $T['label'] ) . '</strong> pour ' . esc_html( $site ) . '<br>Montant : <strong>' . esc_html( $prix_txt ) . '</strong></p>';
			if ( '' !== $pay ) {
				$inner .= '<p>Si le paiement n\'est pas encore fait, vous pouvez le régler ici :</p>'
					. ( function_exists( 'ag_email_button' ) ? ag_email_button( 'Payer ' . $prix_txt, $pay ) : '<p><a href="' . esc_url( $pay ) . '">Payer ' . esc_html( $prix_txt ) . '</a></p>' )
					. '<p>L\'audit démarre dès réception du paiement.</p>';
			} else {
				$inner .= '<p>Vous recevez votre lien de paiement sécurisé par email aujourd\'hui. L\'audit démarre dès réception du paiement.</p>';
			}
			$inner .= '<p>Une question ? Répondez simplement à cet email.</p>';
			wp_mail( $email, 'Votre commande : ' . $T['label'], ag_email_wrap( 'Commande enregistrée', $inner ), array( 'Content-Type: text/html; charset=UTF-8', 'From: Alliance Groupe <contact@alliancegroupe-inc.com>' ) );
		}
		// Sans lien de paiement réglé, la vente dépend d'un envoi à la main : email complet à Fabrice, prêt à traiter.
		if ( '' === $pay ) {
			$admin = apply_filters( 'ag_calendar_notify_email', 'advise.alliance.group@gmail.com' );
			$champ = ( 'expert' === $tier ) ? 'Lien de paiement Diagnostic Expert 24h' : 'Lien de paiement';
			wp_mail(
				$admin,
				'A FAIRE : envoyer le lien de paiement (' . $prix_txt . ') à ' . $nom,
				"Un client a signé le mandat et attend son lien de paiement.\n\n"
				. "Offre : " . $T['label'] . " (" . $prix_txt . ")\nClient : $nom\nEmail : $email\nTéléphone : $phone\nSite : $site\n\n"
				. "1) Envoie-lui maintenant une demande de paiement PayPal de " . $prix_txt . " à l'adresse $email.\n"
				. "2) Pour que ce soit automatique la prochaine fois : colle un lien de paiement dans\n"
				. admin_url( 'options-general.php?page=ag-tester' ) . "\nchamp « " . $champ . " ».\n",
				array( 'Reply-To: ' . $email )
			);
		}

		if ( '' !== $pay ) { wp_redirect( $pay ); exit; }
		wp_safe_redirect( add_query_arg( 'ok', 'pending', $back ) ); exit;
	}
}

/* Paiement vérifié du DIAGNOSTIC EXPERT (montant deep_price) : mandat déjà signé →
 * prévient Fabrice de réaliser le scan sous 24 h + accuse réception au client + compte client. */
add_action( 'ag_paypal_payment_verified', function ( $amount, $email, $txn = '', $type = '', $resource = array() ) {
	$amount = (float) $amount;
	$expert = function_exists( 'ag_tester_opt' ) ? (float) ag_tester_opt( 'deep_price' ) : 0;
	if ( $expert <= 0 || abs( $amount - $expert ) > 0.5 ) return; // pas un Diagnostic Expert
	$email = sanitize_email( (string) $email );
	$pend  = (array) get_option( 'ag_audit_pending', array() );
	$hit   = -1;
	foreach ( $pend as $i => $p ) { if ( empty( $p['paid'] ) && ( $p['tier'] ?? '' ) === 'expert' && strtolower( (string) ( $p['email'] ?? '' ) ) === strtolower( $email ) ) { $hit = $i; break; } }
	if ( $hit < 0 ) { foreach ( $pend as $i => $p ) { if ( empty( $p['paid'] ) && ( $p['tier'] ?? '' ) === 'expert' ) { $hit = $i; break; } } }
	if ( $hit < 0 ) return;
	$site = (string) $pend[ $hit ]['site']; $nom = (string) ( $pend[ $hit ]['name'] ?? '' ); $to = is_email( $email ) ? $email : (string) $pend[ $hit ]['email'];
	$pend[ $hit ]['paid'] = 1; $pend[ $hit ]['txn'] = (string) $txn;
	update_option( 'ag_audit_pending', $pend, false );
	if ( function_exists( 'ag_create_member' ) ) ag_create_member( $to, $nom, 'ag_client' );
	// Client : accusé de réception.
	if ( function_exists( 'ag_email_wrap' ) ) {
		$inner = '<p>Bonjour' . ( $nom ? ' ' . esc_html( $nom ) : '' ) . ',</p><p>Nous avons bien reçu votre commande du <strong>Diagnostic Expert 24h</strong> pour ' . esc_html( $site ) . ' ainsi que votre autorisation. Notre expert lance le diagnostic : vous recevrez le <strong>rapport complet + plan de correction sous 24 h</strong>.</p><p>Une question ? Répondez à cet email.</p>';
		wp_mail( $to, 'Votre Diagnostic Expert 24h est lancé 🛡️', ag_email_wrap( 'Commande reçue', $inner ), array( 'Content-Type: text/html; charset=UTF-8', 'From: Alliance Groupe <contact@alliancegroupe-inc.com>' ) );
	}
	// Fabrice : à réaliser.
	$admin = apply_filters( 'ag_calendar_notify_email', 'advise.alliance.group@gmail.com' );
	wp_mail( $admin, '🔬 Diagnostic Expert 24h PAYÉ — à réaliser', "Mandat signé + payé.\nClient : $nom ($to)\nSite : $site\nMontant : $amount €\nTxn : $txn\n\n→ Lancer le scan (Kali) et livrer le rapport sous 24 h. Colle le résultat dans Sécurité → Audits Kali." );
	if ( function_exists( 'ag_push' ) ) ag_push( '🔬 Diagnostic Expert PAYÉ (' . ( function_exists( 'ag_delai_expert' ) ? ag_delai_expert() : '48' ) . ' h)', "$nom — $site — à réaliser sous " . ( function_exists( 'ag_delai_expert' ) ? ag_delai_expert() : '48' ) . ' h' );
}, 16, 5 );

/* ---------------------------------------------- 2) RENDEZ-VOUS « site personnalisé »
 *
 * Supports (REGLES-CONCEPTION.md) :
 *  - Mobile (jusqu'à 600 px, testé 360 et 390) : une colonne, gouttière 16 px, champs 16 px de police (pas de zoom iOS).
 *  - Tablette (601 à 1024 px, testé 768 et 1024) : colonne centrée de 620 px, champs par paires.
 *  - PC (1025 px et plus, testé 1440) : idem tablette, colonne centrée de 620 px.
 * Aucun mouvement automatique sur cette page.
 */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['ag_rdv'] ) ) return;
	ag_rdv_render();
	exit;
} );

if ( ! function_exists( 'ag_rdv_budgets' ) ) {
	/** Fourchettes de budget proposées (facultatif, sert à préparer l'appel). */
	function ag_rdv_budgets() {
		return array(
			'moins-1500' => 'Moins de 1 500 €',
			'1500-3000'  => 'De 1 500 à 3 000 €',
			'3000-6000'  => 'De 3 000 à 6 000 €',
			'plus-6000'  => 'Plus de 6 000 €',
			'inconnu'    => 'Je ne sais pas encore',
		);
	}
}

if ( ! function_exists( 'ag_rdv_heures' ) ) {
	/** Créneaux d'appel proposés : toutes les demi-heures de 9 h à 18 h 30. */
	function ag_rdv_heures() {
		$h = array();
		for ( $m = 9 * 60; $m <= 18 * 60 + 30; $m += 30 ) {
			$h[] = sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
		}
		return $h;
	}
}

if ( ! function_exists( 'ag_rdv_creneau' ) ) {
	/**
	 * Contrôle le créneau demandé.
	 *
	 * @param string   $date  AAAA-MM-JJ (vide = « dès que possible »)
	 * @param string   $heure HH:MM
	 * @param int|null $now   horodatage de référence (tests)
	 * @return array { ts:int, choisi:bool, err:string }  err = '' | 'date'
	 */
	function ag_rdv_creneau( $date, $heure, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		$tz  = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'Europe/Paris' );
		if ( ! in_array( $heure, ag_rdv_heures(), true ) ) { $heure = '10:00'; }

		if ( '' === $date ) {
			// Pas de date : rappel au plus vite. L'agenda reçoit le prochain jour ouvré à 10 h.
			$dt = new DateTime( '@' . $now );
			$dt->setTimezone( $tz );
			$dt->modify( '+1 day' )->setTime( 10, 0 );
			if ( '7' === $dt->format( 'N' ) ) { $dt->modify( '+1 day' ); }
			return array( 'ts' => $dt->getTimestamp(), 'choisi' => false, 'err' => '' );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return array( 'ts' => 0, 'choisi' => true, 'err' => 'date' );
		}
		$dt = DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . $heure, $tz );
		if ( ! $dt || $dt->format( 'Y-m-d' ) !== $date ) {
			return array( 'ts' => 0, 'choisi' => true, 'err' => 'date' );
		}
		$ts = $dt->getTimestamp();
		// Refusés : créneau passé ou dans moins de 2 heures, dimanche, au-delà de 60 jours.
		if ( $ts < $now + 2 * 3600 || $ts > $now + 60 * 86400 || '7' === $dt->format( 'N' ) ) {
			return array( 'ts' => 0, 'choisi' => true, 'err' => 'date' );
		}
		return array( 'ts' => $ts, 'choisi' => true, 'err' => '' );
	}
}

if ( ! function_exists( 'ag_rdv_tel_ok' ) ) {
	/** Un numéro joignable : 9 à 15 chiffres une fois les espaces, points et tirets retirés. */
	function ag_rdv_tel_ok( $phone ) {
		$n = preg_replace( '/\D+/', '', (string) $phone );
		return strlen( $n ) >= 9 && strlen( $n ) <= 15;
	}
}

if ( ! function_exists( 'ag_rdv_render' ) ) {
	function ag_rdv_render() {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		$logo    = get_stylesheet_directory_uri() . '/assets/images/logo-carte-square.jpg';
		$ok      = isset( $_GET['ok'] );
		$err     = isset( $_GET['err'] ) ? sanitize_key( $_GET['err'] ) : '';
		$quand   = isset( $_GET['c'] ) ? absint( $_GET['c'] ) : 0;
		$origine = isset( $_GET['source'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['source'] ) ), 0, 80 ) : '';
		$tz      = wp_timezone();
		$min     = ( new DateTime( 'now', $tz ) )->format( 'Y-m-d' );
		$max     = ( new DateTime( '+60 days', $tz ) )->format( 'Y-m-d' );
		$erreurs = array(
			'champs' => 'Il manque votre nom, un email valide ou ce que vous souhaitez sur votre site. Ce que vous avez déjà écrit est toujours là.',
			'tel'    => 'Indiquez un numéro de téléphone où vous joindre : c\'est sur ce numéro que nous vous appelons au créneau choisi.',
			'date'   => 'Ce créneau n\'est pas possible. Choisissez un jour du lundi au samedi, au plus tôt dans 2 heures et dans les 60 jours, ou laissez la date vide pour être rappelé au plus vite.',
			'limite' => 'Vous avez déjà envoyé plusieurs demandes. Appelez-nous directement au 07 44 82 95 16.',
		);
		?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
		<meta name="robots" content="noindex">
		<title>Prendre rendez-vous : site personnalisé · Alliance Groupe</title>
		<style>
			*{box-sizing:border-box}body{margin:0;background:#0b0b0f;color:#fff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;line-height:1.55;}
			.wrap{max-width:620px;margin:0 auto;padding:20px 16px 60px;padding-left:max(16px,env(safe-area-inset-left));padding-right:max(16px,env(safe-area-inset-right));}
			.top{display:flex;align-items:center;gap:10px;margin:14px 0 16px;}.top img{width:34px;height:34px;border-radius:8px;}.top b{font-size:1.05rem;}.top b span{color:#d4b45c;}
			.tag{display:inline-block;background:#15151b;color:#e6b35a;border:1px solid #e6b35a;border-radius:100px;padding:4px 13px;font-size:.75rem;font-weight:700;letter-spacing:.04em;}
			h1{font-size:clamp(1.35rem,4.5vw,1.6rem);margin:12px 0 4px;}.desc{color:#c9c9d2;font-size:.95rem;margin:8px 0 14px;}
			.etapes{list-style:none;margin:0 0 18px;padding:0;color:#c9c9d2;font-size:.9rem;}.etapes li{padding:3px 0 3px 22px;position:relative;}.etapes li::before{content:"";position:absolute;left:4px;top:.72em;width:8px;height:8px;border-radius:50%;background:#d4b45c;}
			.card{background:#14141a;border:1px solid #26262f;border-radius:16px;padding:18px;}
			label.f{display:block;font-weight:600;color:#e6e6ee;margin:12px 0 5px;font-size:.9rem;}label.f small{font-weight:400;color:#9a9aa6;}
			input,textarea,select{width:100%;max-width:100%;padding:13px;border-radius:10px;border:1px solid #333;background:#0e0e13;color:#fff;font-size:1rem;font-family:inherit;}
			input:focus-visible,textarea:focus-visible,select:focus-visible,.cta:focus-visible,a:focus-visible{outline:2px solid #d4b45c;outline-offset:2px;}
			textarea{min-height:110px;resize:vertical;}
			.row2{display:grid;grid-template-columns:1fr 1fr;gap:10px;}.row2>div{min-width:0;}
			.aide{color:#9a9aa6;font-size:.82rem;margin:6px 0 0;}
			.cta{display:block;width:100%;text-align:center;background:linear-gradient(135deg,#d4b45c,#b98f2f);color:#0b0b0f;font-weight:800;padding:16px;border-radius:14px;border:0;cursor:pointer;font-size:1.05rem;margin-top:16px;text-decoration:none;}
			.ok{background:#0e1f13;border:1px solid #2e6a3f;border-radius:14px;padding:22px 18px;color:#bfe6c9;text-align:center;}.ok h1{color:#fff;}.ok a{color:#d4b45c;font-weight:700;}
			.err{background:#2a1215;border:1px solid #7a2a33;border-radius:10px;color:#ffb3b8;font-size:.9rem;margin:0 0 14px;padding:11px 13px;}
			a.back{display:inline-block;color:#d4b45c;font-weight:700;text-decoration:none;}
			.piege{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden;}
			.sous{color:#9a9aa6;font-size:.85rem;text-align:center;margin:14px 0 0;}.sous a{color:#d4b45c;white-space:nowrap;}
			@media (max-width:600px){.row2{grid-template-columns:1fr;gap:0;}.card{padding:16px 14px;}}
		</style></head><body>
		<div class="wrap">
			<a class="back" href="<?php echo esc_url( home_url( '/sites-express/' ) ); ?>">← Retour aux offres</a>
			<div class="top"><img src="<?php echo esc_url( $logo ); ?>" alt=""><b>Alliance <span>Groupe</span></b></div>
			<?php if ( $ok ) : ?>
				<div class="ok" id="ag-rdv-ok">
					<h1>Rendez-vous enregistré</h1>
					<?php if ( $quand ) : ?>
						<p>Nous vous appelons le <strong><?php echo esc_html( wp_date( 'l j F Y \à H\hi', $quand ) ); ?></strong>, au numéro que vous avez indiqué.</p>
					<?php else : ?>
						<p>Nous vous rappelons au plus vite, sous 24 heures ouvrées, au numéro que vous avez indiqué.</p>
					<?php endif; ?>
					<p>Un email de confirmation vient de partir. S'il n'arrive pas, regardez dans les courriers indésirables.</p>
					<p>Un empêchement ou une question ? Appelez le <a href="tel:+33744829516">07 44 82 95 16</a>.</p>
					<a class="cta" href="<?php echo esc_url( home_url( '/realisations/' ) ); ?>">Voir nos réalisations en attendant</a>
				</div>
			<?php else : ?>
				<span class="tag">SITE 100 % PERSONNALISÉ</span>
				<h1>Prendre rendez-vous</h1>
				<p class="desc">Décrivez votre projet et choisissez le moment où nous vous appelons. L'appel dure 20 minutes, il est gratuit et sans engagement.</p>
				<ul class="etapes">
					<li>Vous remplissez ce formulaire (2 minutes).</li>
					<li>Nous vous appelons au créneau choisi.</li>
					<li>Vous recevez ensuite un devis écrit.</li>
				</ul>
				<?php if ( isset( $erreurs[ $err ] ) ) : ?><p class="err" role="alert"><?php echo esc_html( $erreurs[ $err ] ); ?></p><?php endif; ?>
				<form class="card" id="ag-rdv-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ag_rdv_book">
					<input type="hidden" name="origine" value="<?php echo esc_attr( $origine ); ?>">
					<div class="piege" aria-hidden="true"><label>Ne pas remplir <input type="text" name="ag_confirm_x" tabindex="-1" autocomplete="off"></label></div>
					<label class="f" for="rdv-nom">Votre nom *</label><input id="rdv-nom" type="text" name="nom" required autocomplete="name" placeholder="Prénom Nom">
					<div class="row2">
						<div><label class="f" for="rdv-tel">Téléphone *</label><input id="rdv-tel" type="tel" name="phone" required autocomplete="tel" inputmode="tel" placeholder="06 12 34 56 78"></div>
						<div><label class="f" for="rdv-email">Email *</label><input id="rdv-email" type="email" name="email" required autocomplete="email" placeholder="vous@exemple.com"></div>
					</div>
					<label class="f" for="rdv-commerce">Votre activité <small>(facultatif)</small></label><input id="rdv-commerce" type="text" name="commerce" placeholder="Ex : cabinet dentaire, restaurant, boutique en ligne">
					<label class="f" for="rdv-besoin">Ce que vous voulez sur votre site *</label><textarea id="rdv-besoin" name="besoin" required placeholder="Ex : prise de rendez-vous en ligne, paiement, espace client, galerie photos, site actuel à refaire..."></textarea>
					<label class="f" for="rdv-budget">Budget envisagé <small>(facultatif, pour préparer l'appel)</small></label>
					<select id="rdv-budget" name="budget">
						<option value="">Choisir</option>
						<?php foreach ( ag_rdv_budgets() as $k => $lib ) : ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lib ); ?></option><?php endforeach; ?>
					</select>
					<div class="row2">
						<div><label class="f" for="rdv-date">Jour de l'appel <small>(lundi au samedi)</small></label><input id="rdv-date" type="date" name="date" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>"></div>
						<div><label class="f" for="rdv-heure">Heure</label>
							<select id="rdv-heure" name="heure">
								<?php foreach ( ag_rdv_heures() as $h ) : ?><option value="<?php echo esc_attr( $h ); ?>"<?php selected( $h, '10:00' ); ?>><?php echo esc_html( str_replace( ':', ' h ', $h ) ); ?></option><?php endforeach; ?>
							</select>
						</div>
					</div>
					<p class="aide">Sans date, nous vous rappelons au plus vite, sous 24 heures ouvrées.</p>
					<button type="submit" class="cta">Réserver mon appel gratuit</button>
				</form>
				<p class="sous">Vous préférez appeler tout de suite ? <a href="tel:+33744829516">07 44 82 95 16</a></p>
			<?php endif; ?>
		</div>
		<script>
		/* Brouillon gardé dans le navigateur : rien n'est perdu au rechargement ni après une erreur.
		   Il est effacé quand le rendez-vous est enregistré. */
		(function(){
			var K='ag_rdv_v1',f=document.getElementById('ag-rdv-form'),N=['nom','phone','email','commerce','besoin','budget','date','heure'];
			function lire(){try{return JSON.parse(localStorage.getItem(K)||'{}')||{};}catch(e){return {};}}
			if(!f){ if(document.getElementById('ag-rdv-ok')){try{localStorage.removeItem(K);}catch(e){}} return; }
			var d=lire();
			N.forEach(function(k){
				var el=f.elements[k]; if(!el||d[k]===undefined||d[k]==='')return;
				if(k==='date'&&el.min&&d[k]<el.min)return;
				el.value=d[k];
			});
			function garder(){var o={};N.forEach(function(k){var el=f.elements[k];if(el)o[k]=el.value;});try{localStorage.setItem(K,JSON.stringify(o));}catch(e){}}
			f.addEventListener('input',garder);f.addEventListener('change',garder);
			var j=f.elements.date;
			if(j){j.addEventListener('change',function(){
				if(!j.value)return;var p=j.value.split('-');
				var dim=new Date(+p[0],+p[1]-1,+p[2]).getDay()===0;
				j.setCustomValidity(dim?'Choisissez un jour du lundi au samedi.':'');if(dim)j.reportValidity();
			});}
		})();
		</script>
		</body></html><?php
	}
}

add_action( 'admin_post_nopriv_ag_rdv_book', 'ag_rdv_book' );
add_action( 'admin_post_ag_rdv_book', 'ag_rdv_book' );
if ( ! function_exists( 'ag_rdv_book' ) ) {
	function ag_rdv_book() {
		$back = add_query_arg( 'ag_rdv', 1, home_url( '/' ) );

		/* Pot de miel : un champ invisible que seul un robot remplit. On lui
		   répond « enregistré » sans rien créer. */
		if ( ! empty( $_POST['ag_confirm_x'] ) ) { wp_safe_redirect( add_query_arg( 'ok', 1, $back ) ); exit; }

		/* Pas de jeton bloquant : une page servie depuis un cache garde un jeton
		   périmé et la demande du visiteur partait dans le vide (« Session
		   expirée »). La protection repose sur le pot de miel et la limite par IP. */
		$nom      = sanitize_text_field( wp_unslash( $_POST['nom'] ?? '' ) );
		$email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$phone    = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$commerce = sanitize_text_field( wp_unslash( $_POST['commerce'] ?? '' ) );
		$besoin   = sanitize_textarea_field( wp_unslash( $_POST['besoin'] ?? '' ) );
		$date     = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) );
		$heure    = sanitize_text_field( wp_unslash( $_POST['heure'] ?? '10:00' ) );
		$budget_k = sanitize_key( wp_unslash( $_POST['budget'] ?? '' ) );
		$origine  = mb_substr( sanitize_text_field( wp_unslash( $_POST['origine'] ?? '' ) ), 0, 80 );
		$budgets  = ag_rdv_budgets();
		$budget   = isset( $budgets[ $budget_k ] ) ? $budgets[ $budget_k ] : '';

		if ( '' === $nom || ! is_email( $email ) || '' === trim( $besoin ) ) { wp_safe_redirect( add_query_arg( 'err', 'champs', $back ) ); exit; }
		if ( ! ag_rdv_tel_ok( $phone ) ) { wp_safe_redirect( add_query_arg( 'err', 'tel', $back ) ); exit; }
		$cr = ag_rdv_creneau( $date, $heure );
		if ( '' !== $cr['err'] ) { wp_safe_redirect( add_query_arg( 'err', $cr['err'], $back ) ); exit; }

		/* Limite : 5 demandes par heure et par adresse IP. */
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$cle = 'ag_rdv_' . md5( $ip );
		$nb  = (int) get_transient( $cle );
		if ( $nb >= 5 ) { wp_safe_redirect( add_query_arg( 'err', 'limite', $back ) ); exit; }
		set_transient( $cle, $nb + 1, HOUR_IN_SECONDS );

		$start_ts = (int) $cr['ts'];
		$quand    = $cr['choisi'] ? wp_date( 'l j F Y \à H\hi', $start_ts ) : 'au plus vite (aucune date choisie)';

		$summary = ( $cr['choisi'] ? 'Appel site sur mesure : ' : 'À rappeler au plus vite, site sur mesure : ' ) . $nom . ' ' . $phone;
		$desc    = "Demande de SITE PERSONNALISÉ\n"
			. 'Appel : ' . $quand . "\n"
			. "Nom : $nom\nTéléphone : $phone\nEmail : $email\n"
			. ( $commerce ? "Activité : $commerce\n" : '' )
			. ( $budget ? "Budget envisagé : $budget\n" : '' )
			. ( $origine ? "Vient de : $origine\n" : '' )
			. "\nCe qu'il veut :\n$besoin\n\n"
			. "À faire : l'appeler au créneau, puis lui envoyer un devis écrit (annoncé sur la page).";

		// 1) La fiche. Si ce prospect est déjà connu par son email (Hugo lui a écrit),
		//    on met SA fiche à jour au lieu d'en créer une deuxième : il passe en
		//    « intéressé » et Hugo cesse de le relancer.
		$fiche = array( 'name' => $nom, 'email' => $email, 'phone' => $phone, 'type' => $commerce, 'source' => 'rdv-site' );
		foreach ( (array) get_option( 'ag_prospects', array() ) as $p ) {
			$mails = array( strtolower( (string) ( $p['email'] ?? '' ) ), strtolower( (string) ( $p['email2'] ?? '' ) ) );
			if ( in_array( strtolower( $email ), $mails, true ) && ! empty( $p['name'] ) ) {
				$fiche['name']  = (string) $p['name'];
				$fiche['city']  = (string) ( $p['city'] ?? '' );
				$fiche['phone'] = (string) ( $p['phone'] ?? '' ) !== '' ? (string) $p['phone'] : $phone;
				break;
			}
		}
		$fiche['notes'] = 'RDV site personnalisé, appel ' . $quand . ' au ' . $phone . ( $nom !== $fiche['name'] ? ' (contact : ' . $nom . ')' : '' ) . ( $budget ? ', budget ' . $budget : '' ) . ( $origine ? ' [vient de : ' . $origine . ']' : '' ) . ' : ' . $besoin;
		if ( function_exists( 'ag_prospect_upsert' ) ) {
			ag_prospect_upsert( $fiche, true );
		} elseif ( function_exists( 'ag_prospect_add_record' ) ) {
			$fiche['status'] = 'interesse';
			ag_prospect_add_record( $fiche );
		}

		// 2) La maison : agenda (qui envoie aussi l'alerte téléphone), email lisible, SMS.
		if ( function_exists( 'ag_calendar_notify' ) ) {
			ag_calendar_notify( $summary, $desc, $commerce, $start_ts );
		} elseif ( function_exists( 'ag_push' ) ) {
			ag_push( $summary, $desc );
		}
		$admin = apply_filters( 'ag_calendar_notify_email', get_option( 'ag_calendar_email', get_option( 'admin_email' ) ) );
		if ( is_email( $admin ) ) {
			wp_mail( $admin, 'RDV site sur mesure : ' . $nom . ' (' . ( $cr['choisi'] ? wp_date( 'd/m à H\hi', $start_ts ) : 'au plus vite' ) . ')', $desc, array( 'Reply-To: ' . $email ) );
		}
		if ( function_exists( 'ag_sms' ) ) {
			ag_sms( 'RDV site sur mesure : ' . $nom . ', ' . $phone . ', ' . ( $cr['choisi'] ? wp_date( 'd/m à H\hi', $start_ts ) : 'à rappeler au plus vite' ) . ( $budget ? ', budget ' . $budget : '' ) . ( $commerce ? ', ' . $commerce : '' ) );
		}

		// 3) Le visiteur : confirmation écrite avec le créneau.
		if ( function_exists( 'ag_email_wrap' ) ) {
			$inner = '<p>Bonjour ' . esc_html( $nom ) . ',</p>'
				. '<p>Votre demande de <strong>site personnalisé</strong> est bien enregistrée.</p>'
				. ( $cr['choisi']
					? '<p>Nous vous appelons le <strong>' . esc_html( wp_date( 'l j F Y \à H\hi', $start_ts ) ) . '</strong> au <strong>' . esc_html( $phone ) . '</strong>. L\'appel dure 20 minutes, il est gratuit et sans engagement.</p>'
					: '<p>Nous vous rappelons au plus vite, sous 24 heures ouvrées, au <strong>' . esc_html( $phone ) . '</strong>.</p>' )
				. '<p>Après l\'appel, vous recevez un devis écrit.</p>'
				. '<p>Votre demande : ' . nl2br( esc_html( mb_substr( $besoin, 0, 600 ) ) ) . '</p>'
				. '<p>Un empêchement, ou un détail à ajouter ? Répondez à cet email ou appelez le 07 44 82 95 16.</p>';
			wp_mail( $email, 'Votre rendez-vous téléphonique, site personnalisé Alliance Groupe', ag_email_wrap( 'Rendez-vous enregistré', $inner ), array( 'Content-Type: text/html; charset=UTF-8', 'From: Alliance Groupe <contact@alliancegroupe-inc.com>', 'Reply-To: Alliance Groupe <contact@alliancegroupe-inc.com>' ) );
		}

		$fin = array( 'ok' => 1 );
		if ( $cr['choisi'] ) { $fin['c'] = $start_ts; }
		wp_safe_redirect( add_query_arg( $fin, $back ) ); exit;
	}
}
