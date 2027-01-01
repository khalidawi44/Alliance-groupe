<?php
/**
 * ag-agent-register.php : reception de la fiche de connexion d'un PC client.
 *
 * Quand un client installe l'agent (AG-Installer-Client.bat / install-agent.ps1),
 * l'installeur POST ici la fiche (adresse, identifiant, mot de passe, port+token
 * du controle en direct). On la POUSSE sur le telephone du prestataire (SMS +
 * WhatsApp + Telegram via ag_push). Rien n'est ecrit sur le Bureau du client.
 *
 * Securite : cle partagee anti-spam (option ag_agent_register_key ou constante
 * AG_AGENT_REGISTER_KEY). Le MOT DE PASSE n'est PAS stocke en base : il ne vit
 * que dans la notification telephone. L'historique garde le reste (pour agPC).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'ag_agent_register_key' ) ) {
	function ag_agent_register_key() {
		$k = trim( (string) get_option( 'ag_agent_register_key', '' ) );
		if ( '' === $k && defined( 'AG_AGENT_REGISTER_KEY' ) ) { $k = (string) AG_AGENT_REGISTER_KEY; }
		if ( '' === $k ) { $k = 'AGPC-REG-7731'; } // defaut (anti-spam, pas un vrai secret)
		return $k;
	}
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'ag/v1', '/agent-register', array(
		'methods'             => 'POST',
		'permission_callback' => function ( $request ) {
			$k = (string) $request->get_param( 'key' );
			if ( '' === $k ) { $k = (string) $request->get_header( 'x_ag_key' ); }
			return hash_equals( ag_agent_register_key(), trim( $k ) );
		},
		'callback'            => function ( $request ) {
			$name  = sanitize_text_field( (string) $request->get_param( 'name' ) );
			$comp  = sanitize_text_field( (string) $request->get_param( 'computer' ) );
			$ip    = sanitize_text_field( (string) $request->get_param( 'ip' ) );
			$lan   = sanitize_text_field( (string) $request->get_param( 'lan' ) );
			$user  = sanitize_text_field( (string) $request->get_param( 'user' ) );
			$pwd   = (string) $request->get_param( 'pwd' );
			$port  = sanitize_text_field( (string) $request->get_param( 'port' ) );
			$tok   = sanitize_text_field( (string) $request->get_param( 'token' ) );

			$label = $name ? $name : ( $comp ? $comp : $ip );
			$title = 'Nouveau PC client pret : ' . $label;
			$body  = "PC : " . $comp . "\n"
			       . "Adresse IP : " . $ip . "\n"
			       . "Utilisateur : " . $user . "\n"
			       . "Mot de passe : " . $pwd . "\n"
			       . "Controle en direct : port " . $port . " / token " . $tok . "\n\n"
			       . "A saisir dans agPC pour te connecter.";
			// Fiche d'acces (mot de passe) -> canal Telegram DEDIE "Acces clients",
			// separe des donnees d'audit. Repli sur ag_push interne si indisponible.
			if ( function_exists( 'ag_push_acces' ) ) { ag_push_acces( $title, $body ); }
			elseif ( function_exists( 'ag_push' ) ) { ag_push( $title, $body, true ); }

			// Historique SANS mot de passe (le mdp ne vit que dans la notif telephone).
			$list = get_option( 'ag_agent_registrations', array() );
			if ( ! is_array( $list ) ) { $list = array(); }
			array_unshift( $list, array(
				'name' => $name, 'computer' => $comp, 'ip' => $ip, 'lan' => $lan, 'user' => $user,
				'port' => $port, 'token' => $tok, 'ts' => time(),
			) );
			if ( count( $list ) > 200 ) { $list = array_slice( $list, 0, 200 ); }
			update_option( 'ag_agent_registrations', $list, false );

			return rest_ensure_response( array( 'ok' => true ) );
		},
	) );

	// Liste des PC installes (pour agPC : bouton "Rafraichir les postes").
	// SANS mot de passe (il n'est jamais stocke). Meme cle partagee.
	register_rest_route( 'ag/v1', '/agent-list', array(
		'methods'             => 'GET',
		'permission_callback' => function ( $request ) {
			$k = (string) $request->get_param( 'key' );
			if ( '' === $k ) { $k = (string) $request->get_header( 'x_ag_key' ); }
			return hash_equals( ag_agent_register_key(), trim( $k ) );
		},
		'callback'            => function () {
			$list = get_option( 'ag_agent_registrations', array() );
			if ( ! is_array( $list ) ) { $list = array(); }
			return rest_ensure_response( array_values( $list ) );
		},
	) );

	// Retrait d'une fiche (agPC : bouton "Retirer ce client"). Sans mot de passe
	// stocke, on identifie par IP LAN + utilisateur, ou nom du poste + utilisateur.
	// Meme cle partagee. Evite qu'un poste desinstalle revienne au "Rafraichir".
	register_rest_route( 'ag/v1', '/agent-delete', array(
		'methods'             => 'POST',
		'permission_callback' => function ( $request ) {
			$k = (string) $request->get_param( 'key' );
			if ( '' === $k ) { $k = (string) $request->get_header( 'x_ag_key' ); }
			return hash_equals( ag_agent_register_key(), trim( $k ) );
		},
		'callback'            => function ( $request ) {
			$lan  = trim( (string) $request->get_param( 'lan' ) );
			$user = trim( (string) $request->get_param( 'user' ) );
			$comp = trim( (string) $request->get_param( 'computer' ) );

			$list = get_option( 'ag_agent_registrations', array() );
			if ( ! is_array( $list ) ) { $list = array(); }
			$before = count( $list );

			$kept = array();
			foreach ( $list as $e ) {
				$e     = is_array( $e ) ? $e : array();
				$eLan  = isset( $e['lan'] ) ? (string) $e['lan'] : '';
				$eUser = isset( $e['user'] ) ? (string) $e['user'] : '';
				$eComp = isset( $e['computer'] ) ? (string) $e['computer'] : '';

				$userOk = ( '' === $user ) || ( 0 === strcasecmp( $eUser, $user ) );
				$matchLan  = ( '' !== $lan )  && ( 0 === strcasecmp( $eLan, $lan ) )  && $userOk;
				$matchComp = ( '' !== $comp ) && ( 0 === strcasecmp( $eComp, $comp ) ) && $userOk;

				if ( $matchLan || $matchComp ) { continue; } // on retire cette fiche
				$kept[] = $e;
			}

			update_option( 'ag_agent_registrations', array_values( $kept ), false );
			return rest_ensure_response( array( 'ok' => true, 'removed' => $before - count( $kept ) ) );
		},
	) );
} );
