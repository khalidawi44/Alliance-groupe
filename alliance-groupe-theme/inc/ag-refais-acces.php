<?php
/**
 * ag-refais-acces.php — Le mur d'email de « Refais mon site par l'IA ».
 *
 * Deux mécanismes, un seul module :
 *
 * A. MUR D'EMAIL (double opt-in, VERROU RÉEL). Le HTML de la maquette n'est
 *    JAMAIS envoyé au navigateur tant que l'email n'est pas VÉRIFIÉ : à la
 *    place, un aperçu verrouillé. Le visiteur laisse son adresse, reçoit un
 *    email de confirmation, et le clic sur ce lien débloque la maquette (en
 *    grand, sur la visionneuse) ET crée le lead. On ne récolte donc que des
 *    adresses VALIDÉES, seules exploitables ensuite pour la prospection
 *    (art. L.34-5 CPCE / RGPD). Le HTML n'étant pas envoyé avant confirmation,
 *    c'est un vrai verrou (fini le flou contournable via les outils de dev).
 *
 * B. ATTRIBUTION AMBASSADEUR. Si le visiteur est arrivé par le lien d'un
 *    ambassadeur (`?ref=XX`, cookie `ag_ref` déjà posé par ag-espaces.php), le
 *    prospect créé lui est attribué automatiquement. C'est ce qui rend l'outil
 *    utile à l'équipe : chacun a quelque chose à envoyer par SMS, et le lead
 *    lui revient.
 *
 * Réutilise : le générateur (ag-refais-mon-site.php), le CRM
 * (ag_prospect_add_record), les emails brandés (ag_email_wrap/_button), les
 * notifications (ag_push), l'annuaire ambassadeurs (ag_ambassadeur_by_ref).
 * Rien n'est réimplémenté ici.
 *
 * @package Alliance_Groupe
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Index « email du visiteur -> maquette confirmee », lu au moment du paiement. */
if ( ! defined( 'AG_REFAIS_OPT_INDEX' ) ) { define( 'AG_REFAIS_OPT_INDEX', 'ag_refais_index_email' ); }

/** Journal des commandes payees de la micro-offre. */
if ( ! defined( 'AG_REFAIS_OPT_CMD' ) ) { define( 'AG_REFAIS_OPT_CMD', 'ag_refais_commandes' ); }

/** Durée de conservation d'une maquette et de son lien partageable. */
if ( ! defined( 'AG_REFAIS_GARDE_JOURS' ) ) { define( 'AG_REFAIS_GARDE_JOURS', 30 ); }

/** Clé de stockage d'une maquette. */
function ag_refais_key( $token ) {
	return 'ag_refais_mk_' . preg_replace( '/[^a-f0-9]/', '', (string) $token );
}

/** Jeton aléatoire non devinable (32 caractères hexadécimaux). */
function ag_refais_new_token() {
	return bin2hex( random_bytes( 16 ) );
}

/** Lit une maquette conservée. Renvoie null si expirée ou inconnue. */
function ag_refais_get( $token ) {
	if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $token ) ) { return null; }
	$mk = get_transient( ag_refais_key( $token ) );
	if ( is_array( $mk ) ) { return $mk; }
	// Une maquette payée ne s'efface jamais : elle est aussi gardée hors du
	// stockage temporaire (qui expire, et qu'une purge de cache peut vider).
	$mk = get_option( ag_refais_cle_payee( $token ), null );
	return is_array( $mk ) ? $mk : null;
}

/** Clé de conservation durable d'une maquette payée. */
function ag_refais_cle_payee( $token ) {
	return 'ag_refais_payee_' . preg_replace( '/[^a-f0-9]/', '', (string) $token );
}

/** Écrit (ou met à jour) une maquette conservée. */
function ag_refais_put( $token, array $mk ) {
	set_transient( ag_refais_key( $token ), $mk, AG_REFAIS_GARDE_JOURS * DAY_IN_SECONDS );
	if ( ! empty( $mk['paye'] ) ) {
		update_option( ag_refais_cle_payee( $token ), $mk, false );
	}
}

/**
 * Vrai si le domaine de l'email peut recevoir du courrier (enregistrement MX,
 * A à défaut). Filtre les fautes de frappe et les domaines bidons AVANT
 * d'envoyer la confirmation : inutile d'écrire à « gmail.con ».
 */
function ag_refais_email_domaine_ok( $email ) {
	$at = strrpos( (string) $email, '@' );
	if ( false === $at ) { return false; }
	$domaine = substr( $email, $at + 1 );
	if ( '' === $domaine ) { return false; }
	if ( ! function_exists( 'checkdnsrr' ) ) { return true; } // Pas de DNS ? on ne bloque pas.
	return checkdnsrr( $domaine, 'MX' ) || checkdnsrr( $domaine, 'A' );
}

/* ── E. Le prospect arrive par le mail d'Hugo : pas de mur ────────────────
   Il a cliqué « Voir une maquette de mon site » dans un message que nous lui
   avons écrit : son adresse, nous l'avons déjà. Lui redemander son email puis
   un clic de confirmation, c'est perdre le prospect au moment précis où il
   s'intéresse. Le lien d'Hugo porte donc l'identifiant de la fiche et un
   jeton signé : la maquette s'ouvre directement, la fiche est marquée, et
   Fabrice reçoit l'alerte pour rappeler tant que c'est chaud.               */

/** Jeton signé du lien « maquette » d'un prospect. Non devinable. */
function ag_refais_lien_token( $id ) {
	$cle = defined( 'AUTH_SALT' ) ? AUTH_SALT : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'ag-refais' );
	return substr( hash_hmac( 'sha256', 'maquette|' . $id, $cle ), 0, 24 );
}

/** Les deux paramètres à ajouter à un lien envoyé à un prospect. */
function ag_refais_lien_args( $id ) {
	$id = (string) $id;
	if ( '' === $id ) { return array(); }
	return array( 'ag_p' => rawurlencode( $id ), 'ag_k' => ag_refais_lien_token( $id ) );
}

/** Rend la fiche du prospect si le couple identifiant + jeton est bon, sinon null. */
function ag_refais_lien_prospect( $id, $k ) {
	$id = sanitize_text_field( (string) $id );
	$k  = sanitize_text_field( (string) $k );
	if ( '' === $id || '' === $k || ! hash_equals( ag_refais_lien_token( $id ), $k ) ) { return null; }
	foreach ( (array) get_option( 'ag_prospects', array() ) as $p ) {
		if ( ( $p['id'] ?? '' ) === $id ) {
			// Celui qui a dit stop n'est plus suivi, même s'il rouvre un ancien message.
			if ( 'ne_pas_contacter' === ( $p['status'] ?? '' ) ) { return null; }
			return (array) $p;
		}
	}
	return null;
}

/** Vrai si le métier interdit l'appel (avocats : email ou courrier seulement). */
function ag_refais_lien_sans_appel( $p ) {
	$t = strtolower( (string) ( $p['type'] ?? '' ) . ' ' . (string) ( $p['name'] ?? '' ) );
	return false !== strpos( $t, 'avocat' ) || false !== strpos( $t, 'lawyer' );
}

/**
 * Note le clic sur la fiche. Au premier clic : journal du tunnel, journal
 * d'activité et alerte sur le téléphone de Fabrice, avec quoi faire.
 */
function ag_refais_lien_clic( $id, $token ) {
	$list = (array) get_option( 'ag_prospects', array() );
	foreach ( $list as $i => $p ) {
		if ( ( $p['id'] ?? '' ) !== $id ) { continue; }
		$premier = empty( $p['maquette_vue'] );
		$voir    = add_query_arg( 'ag_refais_voir', $token, home_url( '/refais-mon-site' ) );

		$list[ $i ]['maquette_vue']   = time();
		$list[ $i ]['maquette_token'] = $token;
		$list[ $i ]['maquette_clics'] = (int) ( $p['maquette_clics'] ?? 0 ) + 1;
		if ( $premier ) {
			$list[ $i ]['notes'] = trim( ( $p['notes'] ?? '' ) . "\n" . gmdate( 'd/m/Y' )
				. ' : a ouvert la maquette de son site depuis le message. Maquette : ' . $voir );
		}
		update_option( 'ag_prospects', $list, false );

		if ( $premier ) {
			do_action( 'ag_funnel_event', 'clicked', array(
				'metier'   => (string) ( $p['type'] ?? '' ),
				'ville'    => (string) ( $p['city'] ?? '' ),
				'etape'    => (int) ( $p['closer_step'] ?? 0 ),
				'variante' => (string) ( $p['ab'] ?? '' ),
			) );
			$nom = (string) ( $p['name'] ?? '' );
			$qui = $nom . ( ! empty( $p['type'] ) ? ', ' . $p['type'] : '' ) . ( ! empty( $p['city'] ) ? ', ' . $p['city'] : '' );
			if ( function_exists( 'ag_activity_log' ) ) {
				ag_activity_log( 'Clic sur la maquette : ' . $qui );
			}
			if ( function_exists( 'ag_push' ) ) {
				$tel = trim( (string) ( $p['phone'] ?? '' ) );
				if ( ag_refais_lien_sans_appel( $p ) ) {
					$quoi = 'Avocat : pas d\'appel. Lui écrire par email : ' . (string) ( $p['email'] ?? '' );
				} elseif ( '' !== $tel ) {
					$quoi = 'A appeler maintenant : ' . $tel;
				} else {
					$quoi = 'Pas de téléphone sur la fiche. Lui écrire : ' . (string) ( $p['email'] ?? '' );
				}
				ag_push( 'PROSPECT CHAUD : ' . $qui . ' regarde en ce moment la maquette de son site (lien du message d\'Hugo). '
					. $quoi . '. Sa maquette : ' . $voir );
			}
		}
		return;
	}
}

/* Deuxième clic sur le même lien : la maquette existe déjà, on l'ouvre tout
   de suite. Pas de nouvelle attente pour le prospect, pas de nouvel appel à
   l'IA pour nous. */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['ag_p'] ) || empty( $_GET['ag_k'] ) ) { return; }
	if ( false === strpos( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), 'refais-mon-site' ) ) { return; }
	$id = sanitize_text_field( wp_unslash( $_GET['ag_p'] ) );
	$p  = ag_refais_lien_prospect( $id, wp_unslash( $_GET['ag_k'] ) );
	if ( ! $p || empty( $p['maquette_token'] ) ) { return; }
	$mk = ag_refais_get( (string) $p['maquette_token'] );
	if ( ! $mk || empty( $mk['confirme'] ) ) { return; } // expirée : on la refait.
	ag_refais_lien_clic( $id, (string) $p['maquette_token'] );
	nocache_headers();
	wp_safe_redirect( add_query_arg( 'ag_refais_voir', $p['maquette_token'], home_url( '/refais-mon-site' ) ) );
	exit;
}, 0 );

/* ── A. Le générateur conserve sa maquette et renvoie un jeton ───────────── */
add_filter( 'ag_refais_result_payload', function ( $payload, $html, $page ) {
	$token = ag_refais_new_token();

	// E. Arrivée par le lien d'Hugo : adresse déjà connue, donc pas de mur.
	$connu = null;
	if ( ! empty( $_POST['ag_p'] ) && ! empty( $_POST['ag_k'] ) ) {
		$connu = ag_refais_lien_prospect( wp_unslash( $_POST['ag_p'] ), wp_unslash( $_POST['ag_k'] ) );
	}
	if ( $connu ) {
		ag_refais_put( $token, array(
			'html'     => (string) $html,
			'title'    => (string) ( $page['title'] ?? '' ),
			'src'      => (string) ( $page['url'] ?? '' ),
			'confirme' => true,
			'date_ok'  => time(),
			'email'    => (string) ( $connu['email'] ?? '' ),
			'name'     => (string) ( $connu['name'] ?? '' ),
			'ref'      => '',
			'hugo'     => (string) $connu['id'],
			'ts'       => time(),
		) );
		// Même index que le double opt-in : un paiement retrouve sa maquette.
		if ( ! empty( $connu['email'] ) ) {
			$index = (array) get_option( AG_REFAIS_OPT_INDEX, array() );
			$index[ strtolower( (string) $connu['email'] ) ] = array(
				'token' => $token,
				'site'  => (string) ( $page['url'] ?? '' ),
				'name'  => (string) ( $connu['name'] ?? '' ),
				'ref'   => '',
				'ts'    => time(),
			);
			if ( count( $index ) > 200 ) {
				uasort( $index, function ( $a, $b ) { return (int) $b['ts'] - (int) $a['ts']; } );
				$index = array_slice( $index, 0, 200, true );
			}
			update_option( AG_REFAIS_OPT_INDEX, $index, false );
		}
		ag_refais_lien_clic( (string) $connu['id'], $token );
		$payload['token']  = $token;
		$payload['locked'] = false;
		$payload['voir']   = add_query_arg( 'ag_refais_voir', $token, home_url( '/refais-mon-site' ) );
		unset( $payload['html'] ); // la visionneuse l'affiche, en grand.
		return $payload;
	}

	ag_refais_put( $token, array(
		'html'      => (string) $html,
		'title'     => (string) ( $page['title'] ?? '' ),
		'src'       => (string) ( $page['url'] ?? '' ),
		'confirme'  => false,
		'email'     => '',
		'ref'       => isset( $_COOKIE['ag_ref'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_COOKIE['ag_ref'] ) ) : '',
		'ts'        => time(),
	) );
	$payload['token']  = $token;
	$payload['locked'] = true;
	// VERROU RÉEL : l'email doit être VÉRIFIÉ (double opt-in) pour voir. On ne
	// renvoie donc PAS le HTML de la maquette au navigateur ; il n'est délivré
	// qu'après le clic de confirmation, sur la visionneuse (ag_refais_voir).
	unset( $payload['html'] );
	return $payload;
}, 10, 3 );

/* ── A. Le visiteur laisse son adresse : on envoie la confirmation ───────── */
function ag_refais_optin() {
	if ( ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_refais' ) ) {
		wp_send_json_error( array( 'msg' => 'La page est restée ouverte trop longtemps. Rechargez-la puis recommencez.' ) );
	}
	$token = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );

	$mk = ag_refais_get( $token );
	if ( ! $mk ) {
		wp_send_json_error( array( 'msg' => 'Cette maquette a expiré. Relancez la génération.' ) );
	}
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'msg' => 'Cette adresse email ne semble pas valide.' ) );
	}
	if ( ! ag_refais_email_domaine_ok( $email ) ) {
		wp_send_json_error( array( 'msg' => 'Ce domaine email est introuvable, vérifiez l\'adresse (ex. gmail.com).' ) );
	}

	$mk['email'] = $email;
	$mk['name']  = $name;
	ag_refais_put( $token, $mk );

	$lien = add_query_arg( 'ag_refais_ok', $token, home_url( '/refais-mon-site' ) );
	$site = $mk['src'] ? wp_parse_url( $mk['src'], PHP_URL_HOST ) : 'votre site';

	/* D. La suite payante, annoncée sobrement dans l'email de confirmation.
	   Elle ne remplace pas le lien : on ne vend rien avant d'avoir donné. */
	$offre      = function_exists( 'ag_refais_boost_offre' ) ? ag_refais_boost_offre() : null;
	$offre_html = '';
	if ( $offre ) {
		$offre_html = '<p style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#e8e6e0;'
			. 'border-top:1px solid rgba(212,180,92,.2);padding-top:16px;margin-top:20px;">'
			. '<strong style="color:#D4B45C;">' . esc_html( $offre['nom'] ) . ' : ' . esc_html( $offre['prix'] )
			. esc_html( (string) ( $offre['unite'] ?? '' ) ) . '</strong><br>'
			. esc_html( $offre['desc'] ) . ' ' . esc_html( $offre['delai'] ) . '.<br>'
			. '<span style="color:#b0b0bc;font-size:13px;">' . esc_html( $offre['deduit'] ) . '</span><br>'
			. '<span style="color:#b0b0bc;font-size:13px;">' . esc_html( (string) ( $offre['engagement'] ?? '' ) ) . '</span></p>';
	}

	$corps = '<p style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#e8e6e0;">'
		. 'Bonjour,</p>'
		. '<p style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#e8e6e0;">'
		. 'Voici la maquette que notre IA a imaginée à partir de <strong>' . esc_html( (string) $site ) . '</strong>. '
		. 'Un seul clic pour la voir en grand, sans flou :</p>'
		. ag_email_button( 'Voir ma maquette', $lien )
		. '<p style="font-family:Arial,sans-serif;font-size:13px;line-height:1.6;color:#b0b0bc;">'
		. 'Ce lien reste valable ' . (int) AG_REFAIS_GARDE_JOURS . ' jours. Vous pouvez le partager avec qui vous voulez.<br>'
		. 'Rappel : nous n\'avons jamais touché à votre vrai site. C\'est une simulation.</p>'
		. $offre_html
		. '<p style="font-family:Arial,sans-serif;font-size:13px;line-height:1.6;color:#7a7a86;">'
		. 'Si vous n\'avez rien demandé, ignorez simplement ce message : sans ce clic, votre adresse n\'est pas enregistrée.</p>';

	$ok = wp_mail(
		$email,
		'Votre maquette est prête : un clic pour la voir',
		ag_email_wrap( 'Votre maquette est prête', $corps ),
		array( 'Content-Type: text/html; charset=UTF-8' )
	);

	if ( ! $ok ) {
		wp_send_json_error( array( 'msg' => "L'email n'a pas pu partir. Réessayez dans un instant." ) );
	}
	wp_send_json_success( array( 'msg' => 'Regardez votre boîte mail : un clic sur le lien et votre maquette s\'ouvre en grand. Pensez aux indésirables.' ) );
}
add_action( 'wp_ajax_ag_refais_optin', 'ag_refais_optin' );
add_action( 'wp_ajax_nopriv_ag_refais_optin', 'ag_refais_optin' );

/* ── A + B. Le clic dans l'email confirme, crée le lead, attribue, débloque ─ */
function ag_refais_confirme() {
	if ( empty( $_GET['ag_refais_ok'] ) ) { return; }
	$token = sanitize_text_field( wp_unslash( $_GET['ag_refais_ok'] ) );
	$mk    = ag_refais_get( $token );

	if ( ! $mk ) {
		wp_safe_redirect( add_query_arg( 'ag_refais_err', 'expire', home_url( '/refais-mon-site' ) ) );
		exit;
	}

	// Première confirmation seulement : on ne recrée pas le prospect à chaque
	// ouverture du lien (le client le partage, il sera cliqué plusieurs fois).
	if ( empty( $mk['confirme'] ) ) {
		$mk['confirme'] = true;
		$mk['date_ok']  = time();
		ag_refais_put( $token, $mk );

		// B. Attribution à l'ambassadeur dont le lien a amené le visiteur.
		$owner_email = '';
		$owner_name  = '';
		if ( ! empty( $mk['ref'] ) && function_exists( 'ag_ambassadeur_by_ref' ) ) {
			$amb = ag_ambassadeur_by_ref( $mk['ref'] );
			if ( $amb ) {
				$owner_email = (string) ( $amb['email'] ?? '' );
				$owner_name  = (string) ( $amb['name'] ?? '' );
			}
		}

		$host = $mk['src'] ? (string) wp_parse_url( $mk['src'], PHP_URL_HOST ) : '';
		$nom  = $mk['name'] ? $mk['name'] : ( $host ? $host : $mk['email'] );

		if ( function_exists( 'ag_prospect_add_record' ) ) {
			ag_prospect_add_record( array(
				'name'        => $nom,
				'email'       => $mk['email'],
				'website'     => $mk['src'],
				'status'      => 'interesse',
				'source'      => 'refais-mon-site',
				'owner_email' => $owner_email,
				'owner_name'  => $owner_name,
				'notes'       => 'Maquette IA générée et adresse CONFIRMÉE (double opt-in). Maquette : '
					. add_query_arg( 'ag_refais_voir', $token, home_url( '/refais-mon-site' ) )
					. ( $owner_email ? ', amené par ' . $owner_name : '' ),
			) );
		}

		if ( function_exists( 'ag_push' ) ) {
			ag_push( 'Maquette confirmée : ' . $mk['email'] . ( $host ? ', ' . $host : '' )
				. ( $owner_name ? ' (via ' . $owner_name . ')' : '' ) );
		}

		/*
		 * Index « email -> maquette ». Sans lui, un paiement PayPal ne porte
		 * qu'une adresse : impossible de savoir QUELLE maquette le client
		 * vient d'acheter, ni de retrouver son ambassadeur. On garde les 200
		 * dernieres, la fenetre entre la maquette et l'achat se compte en
		 * jours.
		 */
		$index = (array) get_option( AG_REFAIS_OPT_INDEX, array() );
		$index[ strtolower( $mk['email'] ) ] = array(
			'token' => $token,
			'site'  => (string) $mk['src'],
			'name'  => (string) ( $mk['name'] ?? '' ),
			'ref'   => (string) ( $mk['ref'] ?? '' ),
			'ts'    => time(),
		);
		if ( count( $index ) > 200 ) {
			uasort( $index, function ( $a, $b ) { return (int) $b['ts'] - (int) $a['ts']; } );
			$index = array_slice( $index, 0, 200, true );
		}
		update_option( AG_REFAIS_OPT_INDEX, $index, false );
	}

	wp_safe_redirect( add_query_arg( 'ag_refais_voir', $token, home_url( '/refais-mon-site' ) ) );
	exit;
}
add_action( 'template_redirect', 'ag_refais_confirme', 1 );

/**
 * Lien de paiement de la micro-offre, rattaché à la maquette regardée.
 * Ne touche qu'un lien de paiement Stripe (les deux paramètres sont ceux que
 * Stripe lit sur ses liens de paiement). Tout autre lien est rendu tel quel.
 */
function ag_refais_lien_paiement( $url, $token, $email = '' ) {
	$url  = (string) $url;
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	$stripe = ( 'buy.stripe.com' === $host ) || ( 0 === strpos( $host, 'paiement.' ) && 0 === strpos( $path, '/b/' ) );
	if ( ! $stripe || ! preg_match( '/^[a-f0-9]{32}$/', (string) $token ) ) { return $url; }
	$args  = array( 'client_reference_id' => $token );
	$email = sanitize_email( (string) $email );
	if ( '' !== $email ) { $args['prefilled_email'] = rawurlencode( $email ); }
	return add_query_arg( $args, $url );
}

/* ── A. La visionneuse : la maquette nette, en grand, partageable ────────── */
function ag_refais_voir() {
	if ( empty( $_GET['ag_refais_voir'] ) ) { return; }
	$token = sanitize_text_field( wp_unslash( $_GET['ag_refais_voir'] ) );
	$mk    = ag_refais_get( $token );

	if ( ! $mk || empty( $mk['confirme'] ) ) {
		wp_safe_redirect( add_query_arg( 'ag_refais_err', 'expire', home_url( '/refais-mon-site' ) ) );
		exit;
	}

	$titre = $mk['title'] ? $mk['title'] : 'Votre maquette';
	$host  = $mk['src'] ? (string) wp_parse_url( $mk['src'], PHP_URL_HOST ) : '';

	/* D. La micro-offre qui suit la maquette. Le prix vient de ag-offres.php,
	   source unique : il ne doit jamais etre reecrit ici. */
	$offre = function_exists( 'ag_refais_boost_offre' ) ? ag_refais_boost_offre() : null;
	if ( ! $offre ) {
		$offre = array(
			'nom' => 'La mettre en ligne', 'prix' => '', 'unite' => '', 'delai' => '',
			'desc' => '', 'deduit' => '', 'engagement' => '', 'feats' => array(),
			'compare' => array(), 'payable' => false,
			'url' => home_url( '/sites-express' ),
		);
	}

	// Le paiement doit retrouver SA maquette, même si le client paie avec une
	// autre adresse que celle de sa fiche : le lien Stripe emporte le jeton de
	// la maquette (client_reference_id) et l'adresse déjà connue (prefilled_email).
	$offre['url'] = ag_refais_lien_paiement( (string) $offre['url'], $token, (string) ( $mk['email'] ?? '' ) );

	// Déjà payée : plus de bouton de paiement (le client qui revient voir sa
	// maquette ne doit pas pouvoir payer une deuxième fois), mais la suite.
	$payee = ! empty( $mk['paye'] );

	// La maquette est affichée dans un iframe en bac à sable, comme à la
	// génération : elle a beau être désinfectée, on ne l'exécute jamais
	// dans le contexte du site.
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	?>
<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $titre ); ?> : maquette Alliance Groupe</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:#05050a;color:#eef1f6;font-family:Inter,-apple-system,"Segoe UI",Roboto,sans-serif}
  .bar{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;
       padding:14px 20px;border-bottom:1px solid rgba(212,180,92,.22);background:#0b0b12}
  .bar b{font-size:.95rem;color:#fff;font-weight:600}
  .bar small{display:block;color:#9aa3b4;font-size:.78rem;font-weight:400}
  .bar a{display:inline-block;background:linear-gradient(120deg,#d4b45c,#f4d06f);color:#1a1206;
         font-weight:800;text-decoration:none;border-radius:999px;padding:11px 22px;font-size:.9rem}
  iframe{display:block;width:100%;height:calc(100svh - 66px);border:0;background:#fff}
  @media(max-width:640px){
    iframe{height:calc(100svh - 104px)}
    .cmp__r{grid-template-columns:1fr;gap:2px;padding:9px 0}
  }
  .off{padding:26px 20px 34px;border-top:1px solid rgba(212,180,92,.22);background:#0b0b12}
  .off__in{max-width:640px;margin:0 auto;text-align:center}
  .off h2{font-size:1.25rem;font-weight:700;color:#fff;margin-bottom:6px}
  .off__p{color:#9aa3b4;font-size:.9rem;line-height:1.55;margin-bottom:16px}
  .off__prix{font-size:2.1rem;font-weight:800;color:#f4d06f;line-height:1}
  .off__prix span{display:block;font-size:.78rem;font-weight:600;color:#9aa3b4;margin-top:5px}
  .off ul{list-style:none;margin:18px auto;max-width:400px;text-align:left}
  .off li{position:relative;padding:6px 0 6px 26px;color:#cdd4e2;font-size:.88rem;line-height:1.45}
  .off li::before{content:"\2713";position:absolute;left:0;top:6px;color:#d4b45c;font-weight:800}
  .off__note{color:#8b93a5;font-size:.76rem;margin-top:12px;line-height:1.45}
  /* Bouton de paiement. Mobile : pleine largeur utile. Tablette et PC : 420 px max. */
  .off__cta{display:block;width:100%;max-width:420px;margin:6px auto 0;min-height:52px;
            background:linear-gradient(120deg,#d4b45c,#f4d06f);color:#1a1206;font-weight:800;
            font-size:1.02rem;line-height:1.25;text-decoration:none;text-align:center;
            border-radius:999px;padding:15px 22px;box-shadow:0 10px 28px rgba(212,180,92,.28)}
  .off__cta:focus-visible,.bar a:focus-visible,.off__tel a:focus-visible{outline:3px solid #fff;outline-offset:3px}
  .off__tel{margin-top:14px;color:#cdd4e2;font-size:.9rem;line-height:1.5}
  .off__tel a{display:inline-block;padding:12px 6px;color:#f4d06f;font-weight:700;text-decoration:underline;white-space:nowrap}
  .off__ok{max-width:480px;margin:0 auto;padding:18px 18px 16px;border:1px solid rgba(124,255,176,.35);
           border-radius:16px;background:rgba(124,255,176,.06)}
  .off__ok b{display:block;color:#7cffb0;font-size:1.1rem;margin-bottom:6px}
  .off__ok p{color:#cdd4e2;font-size:.92rem;line-height:1.55}
  .bar .bar__ok{background:none;border:1px solid rgba(124,255,176,.45);color:#7cffb0;padding:10px 18px}
  .off__prix small{font-size:.9rem;font-weight:600;color:#9aa3b4;margin-left:6px}
  .cmp{max-width:560px;margin:24px auto 0;text-align:left}
  .cmp__h{font-size:.72rem;letter-spacing:.18em;text-transform:uppercase;color:#9aa3b4;
          font-weight:700;text-align:center;margin-bottom:14px}
  .cmp__r{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:10px 0;
          border-bottom:1px solid rgba(255,255,255,.07)}
  .cmp__r:last-child{border-bottom:0}
  .cmp__e,.cmp__n{font-size:.83rem;line-height:1.45}
  .cmp__e{color:#8b93a5}
  .cmp__e::before{content:"\2717 ";color:#6b7280;font-weight:700}
  .cmp__n{color:#eef1f6}
  .cmp__n::before{content:"\2713 ";color:#d4b45c;font-weight:800}
  .cmp__leg{margin-top:14px;font-size:.72rem;color:#6f7789;line-height:1.5;text-align:center}
</style>
</head><body>
  <div class="bar">
    <b>Votre maquette<small><?php echo $host ? 'imagin&eacute;e &agrave; partir de ' . esc_html( $host ) : 'propos&eacute;e par l&rsquo;IA'; ?> &middot; <?php echo $payee ? 'commande re&ccedil;ue' : 'lien valable ' . (int) AG_REFAIS_GARDE_JOURS . ' jours'; ?></small></b>
    <?php if ( $payee ) : ?>
    <a class="bar__ok" href="#offre">&#10003; Commande re&ccedil;ue</a>
    <?php else : ?>
    <a href="#offre"><?php echo esc_html( $offre['nom'] ); ?> &middot; <?php echo esc_html( $offre['prix'] ); ?> &rarr;</a>
    <?php endif; ?>
  </div>
  <iframe sandbox referrerpolicy="no-referrer" title="Maquette g&eacute;n&eacute;r&eacute;e par l&rsquo;IA"
    srcdoc="<?php echo esc_attr( '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' . $mk['html'] ); ?>"></iframe>

  <section class="off" id="offre">
    <div class="off__in">
      <?php if ( $payee ) : ?>
      <div class="off__ok">
        <b>&#10003; Commande re&ccedil;ue le <?php echo esc_html( date_i18n( 'd/m/Y', (int) $mk['paye'] ) ); ?></b>
        <p>Votre paiement est bien enregistr&eacute;. Nous mettons cette maquette en ligne sous 24 heures et vous recevez l&rsquo;adresse de votre site par email. Rien d&rsquo;autre &agrave; faire.</p>
      </div>
      <p class="off__tel">Une question&nbsp;? Appelez le <a href="tel:+33744829516">07&nbsp;44&nbsp;82&nbsp;95&nbsp;16</a></p>
      <?php else : ?>
      <div class="off__prix"><?php echo esc_html( $offre['prix'] ); ?><?php if ( ! empty( $offre['unite'] ) ) : ?><small><?php echo esc_html( $offre['unite'] ); ?></small><?php endif; ?><span><?php echo esc_html( $offre['delai'] ); ?></span></div>
      <h2 style="margin-top:14px"><?php echo esc_html( $offre['nom'] ); ?></h2>
      <p class="off__p"><?php echo esc_html( $offre['desc'] ); ?></p>
      <ul>
        <?php foreach ( (array) $offre['feats'] as $f ) : ?>
          <li><?php echo esc_html( $f ); ?></li>
        <?php endforeach; ?>
      </ul>
      <a class="off__cta" href="<?php echo esc_url( $offre['url'] ); ?>"><?php echo $offre['payable'] ? 'La mettre en ligne &rarr;' : 'En parler au t&eacute;l&eacute;phone &rarr;'; ?></a>
      <p class="off__tel">Une question avant de vous d&eacute;cider&nbsp;? Appelez le <a href="tel:+33744829516">07&nbsp;44&nbsp;82&nbsp;95&nbsp;16</a></p>
      <p class="off__note"><?php echo esc_html( $offre['deduit'] ); ?></p>
      <?php if ( ! empty( $offre['engagement'] ) ) : ?>
        <p class="off__note"><?php echo esc_html( $offre['engagement'] ); ?></p>
      <?php endif; ?>

      <?php if ( ! empty( $offre['compare'] ) ) : ?>
      <div class="cmp">
        <div class="cmp__h">Ailleurs &middot; Ici</div>
        <?php foreach ( (array) $offre['compare'] as $c ) : ?>
          <div class="cmp__r">
            <div class="cmp__e"><?php echo esc_html( $c['eux'] ); ?></div>
            <div class="cmp__n"><?php echo esc_html( $c['nous'] ); ?></div>
          </div>
        <?php endforeach; ?>
        <p class="cmp__leg">Chez les cr&eacute;ateurs de site en ligne, comptez de 6&nbsp;&euro; &agrave; 17&nbsp;&euro; par mois, plus le nom de domaine renouvel&eacute; 11 &agrave; 15&nbsp;&euro; par an, et le travail reste &agrave; faire. Tarifs relev&eacute;s en septembre 2026.</p>
      </div>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</body></html>
	<?php
	exit;
}
add_action( 'template_redirect', 'ag_refais_voir', 2 );

/* ── Le mur, côté navigateur ─────────────────────────────────────────────
   Un seul script sert les DEUX endroits où l'outil vit (l'accueil et la page
   /refais-mon-site). Chaque façade se contente d'annoncer son résultat par
   l'événement `ag-refais:result` ; le mur se pose tout seul par-dessus.      */
add_action( 'wp_footer', function () {
	if ( is_admin() ) { return; }
	if ( ! is_front_page() && ! is_page( 'refais-mon-site' ) ) { return; }
	?>
	<style>
	.agrg{position:absolute;inset:0;z-index:5;display:flex;align-items:center;justify-content:center;
	      padding:18px;text-align:center;border-radius:16px;
	      background:linear-gradient(180deg,rgba(5,5,10,.35),rgba(5,5,10,.88))}
	.agrg__box{width:100%;max-width:340px}
	.agrg__t{font-size:1.05rem;font-weight:700;color:#fff;margin-bottom:6px}
	.agrg__p{font-size:.84rem;line-height:1.5;color:#cdd4e2;margin-bottom:14px}
	.agrg input{width:100%;padding:12px 15px;margin-bottom:8px;font-size:.95rem;color:#fff;
	            background:rgba(255,255,255,.08);border:1px solid rgba(212,180,92,.4);
	            border-radius:11px;outline:none}
	.agrg input::placeholder{color:#8b93a5}
	.agrg input:focus{border-color:#d4b45c;background:rgba(255,255,255,.12)}
	.agrg button{width:100%;padding:12px 18px;font:inherit;font-weight:800;font-size:.92rem;
	             color:#1a1206;background:linear-gradient(120deg,#d4b45c,#f4d06f);
	             border:0;border-radius:999px;cursor:pointer}
	.agrg button:disabled{opacity:.55;cursor:not-allowed}
	.agrg__m{margin-top:10px;font-size:.82rem;line-height:1.45;font-weight:600;min-height:18px;color:#f4d06f}
	.agrg__l{margin-top:9px;font-size:.72rem;color:#8b93a5;line-height:1.4}
	.agrg-w{position:relative;display:block}
	iframe.agrg-flou{filter:blur(7px) saturate(.85);pointer-events:none}
	</style>
	<script>
	(function(){
		var AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>,
		    N    = <?php echo wp_json_encode( wp_create_nonce( 'ag_refais' ) ); ?>;

		document.addEventListener('ag-refais:result', function(e){
			var d = e.detail || {};
			if (!d.token || !d.frame) return;

			var frame = d.frame;
			if (!frame || !frame.parentNode) return;

			/* Colonne « Avant » : le vrai site refuse souvent l'iframe (cadre
			   blanc). La façade a chargé une CAPTURE (mShots) dans l'iframe
			   « Avant » ; on la rend responsive en la passant dans un srcdoc
			   <img> (elle s'affiche alors en pleine largeur, mise à l'échelle). */
			['agrHomeOld','agr-old'].forEach(function(oid){
				var o = document.getElementById(oid);
				if (!o) return;
				var u = o.getAttribute('src') || '';
				if (u.indexOf('mshots') === -1) return;
				o.removeAttribute('src');
				o.setAttribute('srcdoc', '<!doctype html><meta charset="utf-8">'
					+ '<style>html,body{margin:0;height:100%}body{background:#f3f3f5;display:flex;align-items:flex-start;justify-content:center;font:14px system-ui}'
					+ '.ld{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;color:#9a958c;background:linear-gradient(90deg,#ececec,#f7f7f7,#ececec);background-size:200% 100%;animation:sh 1.1s linear infinite}'
					+ '@keyframes sh{0%{background-position:200% 0}100%{background-position:-200% 0}}img{width:100%;height:auto;display:block}</style>'
					+ '<div class="ld" id="ld">Aperçu en cours…</div><img id="i" alt="">'
					+ '<scr'+'ipt>var u='+JSON.stringify(u)+',n=0,img=document.getElementById("i"),ld=document.getElementById("ld");'
					+ 'function go(){img.src=u+(u.indexOf("?")<0?"?":"&")+"r="+Date.now();}'
					+ 'img.onload=function(){if(img.naturalWidth>80){ld.style.display="none";}else{rt();}};img.onerror=rt;'
					+ 'function rt(){if(n++>6){ld.textContent="Aperçu indisponible";return;}setTimeout(go,2500);}go();</scr'+'ipt>');
			});

			/* On enveloppe l'iframe pour que le mur se pose exactement dessus,
			   et pas sur le libelle de la colonne. Si l'enveloppe existe deja
			   (deuxieme generation), on la reutilise. */
			var host = frame.parentNode;
			if (!host.classList.contains('agrg-w')) {
				var w = document.createElement('div');
				w.className = 'agrg-w';
				host.insertBefore(w, frame);
				w.appendChild(frame);
				host = w;
			}
			frame.classList.add('agrg-flou');

			/* VERROU RÉEL : le HTML de la maquette n'est PAS envoyé tant que
			   l'email n'est pas vérifié. On pose un aperçu verrouillé décoratif
			   à la place ; le vrai rendu s'ouvre après le clic de confirmation
			   reçu par email (visionneuse ag_refais_voir). */
			try {
				frame.srcdoc = '<!doctype html><meta charset="utf-8">'
					+ '<div style="height:100vh;display:flex;align-items:center;justify-content:center;'
					+ 'background:#0b0b12;color:#d4b45c;font-family:Arial,sans-serif;text-align:center;padding:24px">'
					+ '<div><div style="font-size:46px">&#128274;</div>'
					+ '<div style="margin-top:12px;font-weight:700;font-size:18px">Votre maquette est pr&ecirc;te</div>'
					+ '<div style="margin-top:6px;color:#9aa3b4;font-size:14px">Laissez votre email pour la d&eacute;bloquer</div></div></div>';
			} catch (err) {}

			var old = host.querySelector('.agrg');
			if (old) old.remove();

			var g = document.createElement('div');
			g.className = 'agrg';
			g.innerHTML =
				'<div class="agrg__box">'
				+ '<div class="agrg__t">Votre maquette est prête</div>'
				+ '<div class="agrg__p">Laissez votre email : vous recevez aussitôt le lien pour la voir en grand (on vérifie que l’adresse est bonne).</div>'
				+ '<input type="text" class="agrg-n" placeholder="Votre nom ou votre entreprise" autocomplete="name">'
				+ '<input type="email" class="agrg-e" placeholder="Votre email" autocomplete="email" inputmode="email">'
				+ '<button type="button" class="agrg-go">Recevoir ma maquette →</button>'
				+ '<div class="agrg__m" role="status" aria-live="polite"></div>'
				+ '<div class="agrg__l">Un email de confirmation part immédiatement. Sans ce clic, votre adresse n’est pas enregistrée.</div>'
				+ '</div>';
			host.appendChild(g);

			var go = g.querySelector('.agrg-go'), msg = g.querySelector('.agrg__m');
			go.addEventListener('click', function(){
				var name  = g.querySelector('.agrg-n').value.trim(),
				    email = g.querySelector('.agrg-e').value.trim();
				if (!email || email.indexOf('@') < 1) {
					msg.style.color = '#ffb3b3';
					msg.textContent = 'Indiquez une adresse email valide.';
					return;
				}
				go.disabled = true;
				msg.style.color = '#f4d06f';
				msg.textContent = 'Envoi en cours…';

				var fd = new FormData();
				fd.append('action', 'ag_refais_optin'); fd.append('_n', N);
				fd.append('token', d.token); fd.append('email', email); fd.append('name', name);

				fetch(AJAX, { method:'POST', body:fd })
					.then(function(r){ return r.json(); })
					.then(function(j){
						go.disabled = false;
						if (j && j.success) {
							msg.style.color = '#7cffb0';
							msg.textContent = j.data.msg;
							go.style.display = 'none';
						} else {
							msg.style.color = '#ffb3b3';
							msg.textContent = (j && j.data && j.data.msg) || 'Une erreur est survenue. Réessayez.';
						}
					})
					.catch(function(){
						go.disabled = false;
						msg.style.color = '#ffb3b3';
						msg.textContent = 'Connexion interrompue. Réessayez.';
					});
			});
		});
	})();
	</script>
	<?php
}, 20 );

/* ── Le paiement — la piece qui manquait ──────────────────────────────────
   Le lien PayPal encaissait, mais RIEN n'ecoutait derriere : ni trace, ni
   notification, ni rattachement a la maquette achetee. Le client payait et
   Fabrice ne le savait pas. Six autres modules de la maison ecoutent deja
   `ag_paypal_payment_verified` ; celui-ci s'y branche a son tour.          */

/** Le montant annonce de la micro-offre, en nombre (« 9,90 € » -> 9.90). */
function ag_refais_prix_num() {
	$o = function_exists( 'ag_refais_boost_offre' ) ? ag_refais_boost_offre() : array();
	$p = isset( $o['prix'] ) ? (string) $o['prix'] : '';
	$p = str_replace( array( ' ', ' ', '€', 'EUR' ), '', $p );
	$p = str_replace( ',', '.', $p );
	return (float) $p;
}

/** Les commandes payees, de la plus recente a la plus ancienne. */
function ag_refais_commandes() {
	$l = (array) get_option( AG_REFAIS_OPT_CMD, array() );
	return $l;
}

add_action( 'ag_paypal_payment_verified', function ( $amount, $email, $txn = '', $type = '', $resource = array() ) {

	$attendu = ag_refais_prix_num();
	if ( $attendu <= 0 ) { return; }

	/*
	 * Tolerance SERREE, a 5 centimes, la ou le reste de la maison en accorde
	 * 50. Raison : la marketplace de composants vend un palier a 9,99 EUR et
	 * l'offre est a 9,90 EUR. Avec 50 centimes, l'achat d'un composant serait
	 * pris pour une commande de mise en ligne, avec email au client et tache
	 * pour Fabrice a la cle. Un abonnement a montant fixe tombe au centime :
	 * 5 centimes suffisent largement.
	 */
	if ( abs( (float) $amount - $attendu ) > 0.05 ) { return; }

	$email = sanitize_email( (string) $email );
	$txn   = (string) $txn;

	// Un abonnement rejoue le meme evenement chaque mois, et PayPal peut
	// renvoyer deux fois la meme notification. On ne compte jamais deux fois
	// la meme transaction.
	$cmds = (array) get_option( AG_REFAIS_OPT_CMD, array() );
	foreach ( $cmds as $c ) {
		if ( '' !== $txn && (string) ( $c['txn'] ?? '' ) === $txn ) { return; }
	}

	// A quelle maquette ce paiement correspond-il ?
	$index = (array) get_option( AG_REFAIS_OPT_INDEX, array() );
	$fiche = $index[ strtolower( $email ) ] ?? array();

	$token = (string) ( $fiche['token'] ?? '' );
	$site  = (string) ( $fiche['site'] ?? '' );
	$nom   = (string) ( $fiche['name'] ?? '' );
	$ref   = (string) ( $fiche['ref'] ?? '' );
	$hugo  = '';

	// Le lien de paiement emporte le jeton de la maquette : il prime sur
	// l'adresse, car beaucoup paient avec une autre adresse que celle de leur fiche.
	$cri = is_array( $resource ) ? (string) ( $resource['client_reference_id'] ?? '' ) : '';
	$mkp = '' !== $cri ? ag_refais_get( $cri ) : null;
	if ( $mkp ) {
		$token = $cri;
		$site  = (string) ( $mkp['src'] ?? $site );
		$nom   = (string) ( $mkp['name'] ?? $nom );
		$ref   = (string) ( $mkp['ref'] ?? $ref );
		$hugo  = (string) ( $mkp['hugo'] ?? '' );
	} elseif ( $token ) {
		$mkp  = ag_refais_get( $token );
		$hugo = $mkp ? (string) ( $mkp['hugo'] ?? '' ) : '';
	}
	$lien  = $token ? add_query_arg( 'ag_refais_voir', $token, home_url( '/refais-mon-site' ) ) : '';

	// La maquette vient d'être achetée : on la garde pour de bon (sans cela elle
	// disparaît au bout de 30 jours, ou à la première purge du cache), et sa
	// page n'affichera plus le bouton de paiement mais « commande reçue ».
	if ( $mkp && $token && empty( $mkp['paye'] ) ) {
		$mkp['paye']       = time();
		$mkp['paye_email'] = $email;
		ag_refais_put( $token, $mkp );
	}
	$fichier = ( $mkp && $token ) ? ag_refais_lien_fichier( $token ) : '';

	// Renouvellement mensuel : meme email deja servi -> on note, on ne
	// redemande pas de mise en ligne.
	$deja = false;
	foreach ( $cmds as $c ) {
		if ( strtolower( (string) ( $c['email'] ?? '' ) ) === strtolower( $email ) ) {
			$deja = true;
			// Le renouvellement reprend le site et la maquette de la première commande.
			if ( '' === $site ) { $site = (string) ( $c['site'] ?? '' ); }
			if ( '' === $nom ) { $nom = (string) ( $c['nom'] ?? '' ); }
			if ( '' === $token ) { $token = (string) ( $c['token'] ?? '' ); $lien = (string) ( $c['lien'] ?? '' ); }
			break;
		}
	}
	$montant_txt = number_format( (float) $amount, 2, ',', '' );

	$cmds[] = array(
		'email'     => $email,
		'nom'       => $nom,
		'site'      => $site,
		'token'     => $token,
		'lien'      => $lien,
		'ref'       => $ref,
		'montant'   => (float) $amount,
		'txn'       => $txn,
		'type'      => (string) $type,
		'renouv'    => $deja ? 1 : 0,
		'statut'    => $deja ? 'renouvellement' : 'a_mettre_en_ligne',
		'ts'        => time(),
	);
	update_option( AG_REFAIS_OPT_CMD, array_slice( $cmds, -500 ), false );

	// Le prospect devient client dans le CRM. S'il vient d'un message d'Hugo,
	// c'est SA fiche qui passe en client (pas de doublon, la relance s'arrête).
	$fiche_maj = false;
	if ( ! $deja && '' !== $hugo ) {
		$list = (array) get_option( 'ag_prospects', array() );
		foreach ( $list as $i => $p ) {
			if ( ( $p['id'] ?? '' ) !== $hugo ) { continue; }
			$list[ $i ]['status'] = 'client';
			$list[ $i ]['notes']  = trim( ( $p['notes'] ?? '' ) . "\n" . gmdate( 'd/m/Y' )
				. ' : a payé la mise en ligne de sa maquette (' . $montant_txt . ' EUR, payé avec ' . $email . '). Maquette : ' . ( $lien ? $lien : '(non retrouvée)' ) );
			update_option( 'ag_prospects', $list, false );
			$fiche_maj = true;
			if ( '' === $nom ) { $nom = (string) ( $p['name'] ?? '' ); }
			break;
		}
	}
	if ( ! $deja && ! $fiche_maj && function_exists( 'ag_prospect_add_record' ) ) {
		ag_prospect_add_record( array(
			'name'    => $nom ? $nom : ( $site ? (string) wp_parse_url( $site, PHP_URL_HOST ) : $email ),
			'email'   => $email,
			'website' => $site,
			'status'  => 'client',
			'source'  => 'refais-mon-site',
			'notes'   => 'A paye la mise en ligne de sa maquette IA. Maquette : ' . ( $lien ? $lien : '(non retrouvee)' ),
		) );
	}

	$hote = $site ? (string) wp_parse_url( $site, PHP_URL_HOST ) : '';

	// Fabrice : ce qu'il y a a faire, et sous quel delai.
	$admin = apply_filters( 'ag_calendar_notify_email', 'advise.alliance.group@gmail.com' );
	if ( $deja ) {
		wp_mail( $admin, 'Maquette en ligne : renouvellement encaissé',
			"Renouvellement mensuel.\nClient : $email\nSite : $site\nMontant : $montant_txt EUR\nTransaction : $txn\n\nRien à faire, le site reste en ligne." );
	} else {
		wp_mail( $admin, 'MAQUETTE PAYÉE : à mettre en ligne sous 24 h',
			"Un client vient de payer la mise en ligne de sa maquette.\n\n"
			. "Client : " . ( $nom ? "$nom " : '' ) . "($email)\n"
			. "Son site actuel : " . ( $site ? $site : '(inconnu)' ) . "\n"
			. "La maquette : " . ( $lien ? $lien : "(non retrouvée, chercher l'adresse du client dans Prospection)" ) . "\n"
			. ( $fichier ? "Le fichier à mettre en ligne (connecté en administrateur) : $fichier\n" : '' )
			. ( $ref ? "Amené par l'ambassadeur : $ref\n" : '' )
			. "Montant : $montant_txt EUR. Transaction : $txn\n\n"
			. "À FAIRE, sous 24 h :\n"
			. "1. Télécharger le fichier de la maquette (lien ci-dessus, ou écran Maquettes payées).\n"
			. "2. Le déposer sur un sous-domaine, sous le nom index.html.\n"
			. "3. Répondre au client avec l'adresse de son site.\n"
			. "4. Cliquer « C'est en ligne » sur l'écran Maquettes payées : " . admin_url( 'admin.php?page=ag-refais-commandes' ) );
	}

	if ( function_exists( 'ag_push' ) ) {
		ag_push( $deja
			? 'Maquette en ligne : renouvellement ' . $montant_txt . ' EUR, ' . $email
			: 'MAQUETTE PAYÉE, à mettre en ligne sous 24 h : ' . $email . ( $hote ? ' (' . $hote . ')' : '' ) );
	}

	// Le client : accuse de reception, et ce qui se passe ensuite.
	if ( ! $deja && function_exists( 'ag_email_wrap' ) ) {
		$corps = '<p style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#e8e6e0;">'
			. 'Bonjour' . ( $nom ? ' ' . esc_html( $nom ) : '' ) . ',</p>'
			. '<p style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#e8e6e0;">'
			. 'Votre paiement est bien reçu, merci. Nous mettons votre maquette en ligne '
			. '<strong>sous 24 heures</strong> et nous vous envoyons son adresse dès qu\'elle est active.</p>'
			. ( $lien ? '<p style="font-family:Arial,sans-serif;font-size:14px;line-height:1.6;color:#b0b0bc;">'
				. 'La maquette commandée : <a href="' . esc_url( $lien ) . '" style="color:#D4B45C;">la revoir</a></p>' : '' )
			. '<p style="font-family:Arial,sans-serif;font-size:13px;line-height:1.6;color:#b0b0bc;">'
			. 'Une question ? Répondez simplement à cet email, ou appelez le 07 44 82 95 16.</p>';
		wp_mail( $email, 'Votre maquette sera en ligne sous 24 h',
			ag_email_wrap( 'Commande reçue', $corps ),
			array( 'Content-Type: text/html; charset=UTF-8', 'From: Alliance Groupe <contact@alliancegroupe-inc.com>' ) );
	}
}, 18, 5 );

/* ── Le fichier de la maquette, pour la mettre en ligne ───────────────────
   Fabrice a 24 h pour publier la maquette : il lui faut le fichier, pas une
   page à recopier. Réservé à l'administrateur connecté.                    */
function ag_refais_lien_fichier( $token ) {
	return add_query_arg( array( 'action' => 'ag_refais_fichier', 'm' => $token ), admin_url( 'admin-post.php' ) );
}

/** Le fichier complet, prêt à déposer tel quel sous le nom index.html. */
function ag_refais_fichier_html( array $mk ) {
	$titre = trim( (string) ( $mk['title'] ?? '' ) );
	return '<!doctype html>' . "\n" . '<html lang="fr"><head><meta charset="utf-8">'
		. '<meta name="viewport" content="width=device-width,initial-scale=1">'
		. ( '' !== $titre ? '<title>' . esc_html( $titre ) . '</title>' : '' )
		. '</head><body>' . "\n" . (string) ( $mk['html'] ?? '' ) . "\n" . '</body></html>' . "\n";
}

add_action( 'admin_post_ag_refais_fichier', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Accès réservé à l\'administrateur.' ); }
	$token = sanitize_text_field( wp_unslash( $_GET['m'] ?? '' ) );
	$mk    = ag_refais_get( $token );
	if ( ! $mk || empty( $mk['html'] ) ) {
		wp_die( 'Cette maquette n\'est plus conservée. Demande au client l\'adresse de son site actuel et relance une maquette depuis la page Refais mon site.' );
	}
	$hote = ! empty( $mk['src'] ) ? (string) wp_parse_url( (string) $mk['src'], PHP_URL_HOST ) : '';
	$nom  = 'maquette-' . ( $hote ? sanitize_title( $hote ) : substr( $token, 0, 8 ) ) . '.html';
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $nom . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	echo ag_refais_fichier_html( $mk ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
} );

/* ── L'ecran des commandes ────────────────────────────────────────────────
   Une notification se perd, un email se noie. Il faut un endroit ou l'on
   voit, a froid, qui a paye et ce qui reste a mettre en ligne.            */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'ag-hub',
		'Maquettes payées',
		'Maquettes payées',
		'manage_options',
		'ag-refais-commandes',
		'ag_refais_ecran_commandes'
	);
}, 30 );

function ag_refais_ecran_commandes() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	// Marquer une commande comme mise en ligne.
	if ( isset( $_POST['ag_refais_fait'], $_POST['_wpnonce'] )
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'ag_refais_fait' ) ) {
		$txn  = sanitize_text_field( wp_unslash( $_POST['ag_refais_fait'] ) );
		$cmds = (array) get_option( AG_REFAIS_OPT_CMD, array() );
		foreach ( $cmds as $i => $c ) {
			if ( (string) ( $c['txn'] ?? '' ) === $txn ) { $cmds[ $i ]['statut'] = 'en_ligne'; break; }
		}
		update_option( AG_REFAIS_OPT_CMD, $cmds, false );
		echo '<div class="notice notice-success is-dismissible"><p>Commande marquée comme mise en ligne.</p></div>';
	}

	$cmds = array_reverse( ag_refais_commandes() );
	$offre = function_exists( 'ag_refais_boost_offre' ) ? ag_refais_boost_offre() : array();

	echo '<div class="wrap"><h1>Maquettes payées</h1>'
		. '<p>Pour chaque commande « À mettre en ligne » : télécharge le fichier, dépose-le sur un sous-domaine sous le nom index.html, envoie l\'adresse au client, puis clique « C\'est en ligne ».</p>';

	if ( empty( $offre['payable'] ) ) {
		echo '<div class="notice notice-warning"><p><strong>Aucun lien de paiement configuré.</strong> '
			. 'Le bouton affiche « En parler au téléphone » et renvoie vers /contact : rien ne peut être encaissé. '
			. 'À brancher dans <a href="' . esc_url( admin_url( 'options-general.php?page=ag-stripe-config' ) ) . '">Réglages &rarr; Liens de paiement</a>, '
			. 'en mode <strong>abonnement mensuel</strong>.</p></div>';
	}

	if ( ! $cmds ) {
		echo '<p>Aucune commande pour l\'instant. Cet écran se remplit tout seul dès qu\'un client paie.</p></div>';
		return;
	}

	echo '<table class="widefat striped"><thead><tr>'
		. '<th>Quand</th><th>Client</th><th>Son site</th><th>La maquette</th>'
		. '<th>Montant</th><th>État</th><th></th>'
		. '</tr></thead><tbody>';

	foreach ( $cmds as $c ) {
		$etat = (string) ( $c['statut'] ?? '' );
		$lib  = array(
			'a_mettre_en_ligne' => '<span style="color:#b32d2e;font-weight:700;">À mettre en ligne</span>',
			'en_ligne'          => '<span style="color:#1f7a3d;font-weight:700;">En ligne</span>',
			'renouvellement'    => '<span style="color:#666;">Renouvellement</span>',
		);
		echo '<tr>';
		echo '<td>' . esc_html( date_i18n( 'd/m/Y H:i', (int) ( $c['ts'] ?? 0 ) ) ) . '</td>';
		echo '<td>' . esc_html( trim( (string) ( $c['nom'] ?? '' ) . ' ' ) ) . '<br><code>' . esc_html( (string) ( $c['email'] ?? '' ) ) . '</code>'
			. ( ! empty( $c['ref'] ) ? '<br><small>via ' . esc_html( (string) $c['ref'] ) . '</small>' : '' ) . '</td>';
		echo '<td>' . ( ! empty( $c['site'] ) ? '<a href="' . esc_url( (string) $c['site'] ) . '" target="_blank" rel="noopener">' . esc_html( (string) wp_parse_url( (string) $c['site'], PHP_URL_HOST ) ) . '</a>' : '&mdash;' ) . '</td>';
		$tk      = (string) ( $c['token'] ?? '' );
		$gardee  = '' !== $tk && ag_refais_get( $tk );
		if ( $gardee ) {
			echo '<td><a href="' . esc_url( (string) $c['lien'] ) . '" target="_blank" rel="noopener">Voir</a>'
				. ' &middot; <a href="' . esc_url( ag_refais_lien_fichier( $tk ) ) . '"><strong>Télécharger le fichier</strong></a></td>';
		} elseif ( '' !== $tk ) {
			echo '<td><em>plus conservée (commande antérieure au 04/12)</em></td>';
		} else {
			echo '<td><em>non retrouvée</em></td>';
		}
		echo '<td>' . esc_html( number_format_i18n( (float) ( $c['montant'] ?? 0 ), 2 ) ) . '&nbsp;&euro;</td>';
		echo '<td>' . ( $lib[ $etat ] ?? esc_html( $etat ) ) . '</td>';
		echo '<td>';
		if ( 'a_mettre_en_ligne' === $etat ) {
			echo '<form method="post" style="margin:0">';
			wp_nonce_field( 'ag_refais_fait' );
			echo '<input type="hidden" name="ag_refais_fait" value="' . esc_attr( (string) ( $c['txn'] ?? '' ) ) . '">';
			echo '<button class="button button-small">C\'est en ligne</button></form>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table></div>';
}
