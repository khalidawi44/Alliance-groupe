<?php
/**
 * ag-reponses.php — le dernier maillon : lire les reponses, qualifier, enchainer.
 *
 * Jusqu'ici la chaine s'arretait net : l'agent ecrivait, le prospect
 * repondait… dans une boite que personne ne lisait. Ce module ferme la
 * boucle. Une reponse arrive, elle est comprise, le CRM bouge, et si
 * l'intention est claire le juriste prepare le contrat.
 *
 * ── PAR OU ARRIVENT LES REPONSES ─────────────────────────────────────────
 * Les SMS et les appels passent deja par `ag/v1/inbound` (ag-sms-gateway).
 * Les emails n'avaient aucune porte : c'est `ag/v1/reponse`, ouverte ici.
 * Meme jeton (`ag_inbound_token`), pour n'avoir qu'un secret a gerer.
 *
 * Cote fournisseur, n'importe quelle route d'email entrant qui sait POSTer
 * un message analyse convient (Cloudflare Email Routing, Mailgun, Postmark,
 * une regle de redirection chez l'hebergeur). On accepte les noms de champs
 * les plus courants plutot que d'en imposer un.
 *
 * ── CE QUI DECLENCHE UN CONTRAT, ET CE QUI N'EN DECLENCHE PAS ────────────
 * Un contrat ne part que sur une intention d'achat EXPLICITE et sans
 * ambiguite — « c'est d'accord », « envoyez le devis », « je prends ».
 * « Combien ca coute ? » n'est pas un accord, c'est une question : le
 * prospect passe en « interesse » et Fabrice est prevenu. Envoyer un contrat
 * a quelqu'un qui demandait un prix, c'est perdre le client.
 *
 * Et meme sur une intention claire : le juriste relit AVANT que quoi que ce
 * soit parte. Il bloque, le contrat ne part pas.
 *
 * @package Alliance_Groupe
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'AG_REPONSES_VER' ) ) { define( 'AG_REPONSES_VER', '1.0.0' ); }

/* ── 1. Reglages ─────────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_reponses_contrat_auto' ) ) {
	/** Envoyer le contrat tout seul sur une intention d'achat claire ? Defaut : NON. */
	function ag_reponses_contrat_auto() { return (bool) get_option( 'ag_reponses_contrat_auto', 0 ); }
}
if ( ! function_exists( 'ag_reponses_pack' ) ) {
	/** Le pack propose par defaut quand l'agent enchaine seul. */
	function ag_reponses_pack() {
		$p = (string) get_option( 'ag_reponses_pack', 'essentiel' );
		return in_array( $p, array( 'essentiel', 'pro', 'boutique' ), true ) ? $p : 'essentiel';
	}
}

/* ── 2. La porte d'entree des emails ─────────────────────────────────── */

add_action( 'rest_api_init', function () {
	register_rest_route( 'ag/v1', '/reponse', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ag_reponses_rest',
	) );
} );

if ( ! function_exists( 'ag_reponses_rest' ) ) {
	function ag_reponses_rest( $req ) {
		/* Meme jeton que l'entree SMS : un seul secret a gerer, un seul a
		   faire tourner le jour ou il fuite. */
		$token = (string) get_option( 'ag_inbound_token', '' );
		$given = (string) $req->get_param( 'token' );
		if ( '' === $given ) { $given = (string) $req->get_header( 'x-ag-token' ); }
		if ( '' === $given && function_exists( 'ag_inbound_pick' ) ) {
			$given = (string) ag_inbound_pick( $req, array( 'token' ) );
		}
		if ( '' === $token || ! hash_equals( $token, $given ) ) {
			return new WP_REST_Response( array( 'error' => 'unauthorized' ), 401 );
		}

		$pick = function ( $keys ) use ( $req ) {
			if ( function_exists( 'ag_inbound_pick' ) ) { return (string) ag_inbound_pick( $req, $keys ); }
			foreach ( $keys as $k ) { $v = $req->get_param( $k ); if ( null !== $v && '' !== $v ) { return (string) $v; } }
			return '';
		};

		$from  = sanitize_email( $pick( array( 'from', 'sender', 'from_email', 'envelope_from', 'email' ) ) );
		$texte = sanitize_textarea_field( $pick( array( 'text', 'body-plain', 'body', 'plain', 'content', 'message', 'stripped-text' ) ) );
		$sujet = sanitize_text_field( $pick( array( 'subject', 'sujet', 'title' ) ) );

		if ( ! is_email( $from ) ) { return new WP_REST_Response( array( 'error' => 'no_from' ), 400 ); }
		if ( '' === trim( $texte ) ) { $texte = $sujet; }

		return new WP_REST_Response( ag_reponses_traiter( $from, $texte, $sujet ), 200 );
	}
}

/* ── 3. Comprendre la reponse ────────────────────────────────────────── */

if ( ! function_exists( 'ag_reponses_qualifier' ) ) {
	/**
	 * Quelle est l'intention de cette reponse ?
	 *
	 * @return array array( 'intention' => string, 'sur' => bool, 'resume' => string )
	 *               intention : achat | interesse | plus_tard | refus | stop | question
	 */
	function ag_reponses_qualifier( $texte ) {
		/* Le refus explicite et la demande d'opposition se reconnaissent sans
		   IA, et doivent etre respectes meme si l'IA est en panne. */
		if ( preg_match( '/(^|\W)(stop|desabonne|désabonne|desinscri|désinscri|ne plus me contacter|ne me contactez plus|unsubscribe)(\W|$)/iu', $texte ) ) {
			return array( 'intention' => 'stop', 'sur' => true, 'resume' => 'Demande de ne plus être contacté.' );
		}

		if ( ! function_exists( 'ag_ia_ready' ) || ! ag_ia_ready() ) {
			/* Sans IA : on ne devine pas une intention d'achat. On classe en
			   « interesse » et un humain tranche. Se tromper ici coute un
			   client ; ne pas trancher ne coute qu'un coup d'oeil. */
			return array( 'intention' => 'interesse', 'sur' => false, 'resume' => 'Réponse à lire et à classer à la main.' );
		}

		$systeme = "Tu classes la reponse d'un prospect a un email de prospection. Reponds UNIQUEMENT par un objet JSON, sans texte autour.\n"
			. "Champs :\n"
			. "- \"intention\" : l'une de ces valeurs exactement — achat, interesse, plus_tard, refus, stop, question\n"
			. "- \"sur\" : true seulement si l'intention est EXPLICITE et sans ambiguite\n"
			. "- \"resume\" : une phrase courte en francais\n"
			. "REGLES :\n"
			. "- \"achat\" UNIQUEMENT si la personne dit clairement oui : « c'est d'accord », « je prends », « envoyez le contrat », « on y va ».\n"
			. "- Une question sur le prix, le delai ou le contenu n'est PAS un achat : c'est \"question\".\n"
			. "- Un « pourquoi pas », « ca m'interesse », « rappelez-moi » est \"interesse\", jamais \"achat\".\n"
			. "- Dans le doute, \"sur\" vaut false. Se tromper en croyant a un achat coute un client.";

		$opts = array( 'max_tokens' => 300, 'temperature' => 0.1, 'timeout' => 30 );
		if ( function_exists( 'ag_ia_model' ) ) { $opts['model'] = ag_ia_model( 'fast' ); }

		$out = ag_ia_call( $systeme, "Reponse du prospect :\n" . $texte, $opts );
		if ( is_wp_error( $out ) ) {
			return array( 'intention' => 'interesse', 'sur' => false, 'resume' => 'Réponse à lire et à classer à la main.' );
		}
		$out = trim( (string) $out );
		$out = preg_replace( '/\A```[a-zA-Z]*\s*\R?/', '', $out );
		$out = trim( preg_replace( '/\R?```\s*\z/', '', $out ) );

		$j = json_decode( $out, true );
		$valides = array( 'achat', 'interesse', 'plus_tard', 'refus', 'stop', 'question' );
		$intent  = is_array( $j ) ? (string) ( $j['intention'] ?? '' ) : '';
		if ( ! in_array( $intent, $valides, true ) ) {
			return array( 'intention' => 'interesse', 'sur' => false, 'resume' => 'Réponse à lire et à classer à la main.' );
		}
		return array(
			'intention' => $intent,
			'sur'       => ! empty( $j['sur'] ),
			'resume'    => sanitize_text_field( (string) ( $j['resume'] ?? '' ) ),
		);
	}
}

/* ── 3 bis. Reconnaitre QUI repond, et les messages qui ne sont pas des reponses ── */

if ( ! function_exists( 'ag_reponses_domaine_pro' ) ) {
	/**
	 * Le nom de domaine d'une adresse, s'il appartient a l'entreprise.
	 * Une messagerie grand public (gmail, orange...) ne prouve rien : chaine vide.
	 */
	function ag_reponses_domaine_pro( $email ) {
		$email = strtolower( trim( (string) $email ) );
		$pos   = strrpos( $email, '@' );
		if ( false === $pos ) { return ''; }
		$dom = substr( $email, $pos + 1 );
		$publics = array(
			'gmail.com', 'googlemail.com', 'yahoo.fr', 'yahoo.com', 'ymail.com', 'hotmail.fr', 'hotmail.com',
			'outlook.fr', 'outlook.com', 'live.fr', 'live.com', 'msn.com', 'orange.fr', 'wanadoo.fr', 'free.fr',
			'sfr.fr', 'neuf.fr', 'laposte.net', 'bbox.fr', 'icloud.com', 'me.com', 'mac.com', 'aol.com', 'aol.fr',
			'gmx.fr', 'gmx.com', 'protonmail.com', 'proton.me', 'numericable.fr', 'club-internet.fr', 'alice.fr',
			'aliceadsl.fr', 'cegetel.net', 'voila.fr', 'yopmail.com', 'mail.com', 'zoho.com', 'tutanota.com',
		);
		return in_array( $dom, $publics, true ) ? '' : $dom;
	}
}

if ( ! function_exists( 'ag_reponses_objet_nu' ) ) {
	/** L'objet sans ses « Re: », « TR: », « Fwd: » : pour comparer a ce que nous avons envoye. */
	function ag_reponses_objet_nu( $sujet ) {
		$s = trim( (string) $sujet );
		do {
			$avant = $s;
			$s     = trim( (string) preg_replace( '/^(re|ré|tr|fw|fwd|aw|réf|ref)\s*(\[\d+\])?\s*:\s*/iu', '', $s ) );
		} while ( $s !== $avant );
		return mb_strtolower( (string) preg_replace( '/\s+/u', ' ', $s ) );
	}
}

if ( ! function_exists( 'ag_reponses_auto' ) ) {
	/**
	 * Un message d'absence n'est pas une reponse.
	 *
	 * « Je suis en conge jusqu'au 15 » sortait le prospect de la sequence et
	 * declenchait une alerte « prospect interesse ». On le reconnait a ses
	 * en-tetes (norme RFC 3834) ou a son objet, et la sequence continue.
	 */
	function ag_reponses_auto( $sujet, $entetes = '' ) {
		$entetes = (string) $entetes;
		if ( '' !== $entetes ) {
			if ( preg_match( '/^Auto-Submitted:\s*auto-/mi', $entetes ) ) { return true; }
			if ( preg_match( '/^(X-Autoreply|X-Autorespond|X-Autoresponder):/mi', $entetes ) ) { return true; }
			if ( preg_match( '/^Precedence:\s*auto_reply/mi', $entetes ) ) { return true; }
		}
		return (bool) preg_match(
			'/(r[ée]ponse automatique|automatic reply|auto-?reply|autoreply|out of office|absence du bureau|message d.absence|absent du bureau|absente du bureau)/iu',
			(string) $sujet
		);
	}
}

if ( ! function_exists( 'ag_reponses_retrouver' ) ) {
	/**
	 * A quelle fiche appartient ce message ?
	 *
	 * Le prospect repond rarement depuis l'adresse ou on lui a ecrit : on ecrit a
	 * contact@plomberie-martin.fr, le patron repond depuis son telephone avec
	 * une autre adresse. En ne comparant que l'adresse exacte, sa reponse etait
	 * ignoree et Hugo le relancait comme s'il n'avait rien dit.
	 *
	 * Quatre preuves, de la plus sure a la moins sure :
	 *  1. l'adresse exacte (ou une adresse deja utilisee par lui pour repondre) ;
	 *  2. le lien d'opposition de NOTRE message, cite dans sa reponse (il porte
	 *     l'identifiant de la fiche et son jeton, impossible a inventer) ;
	 *  3. le meme nom de domaine d'entreprise que l'adresse ou le site de la fiche ;
	 *  4. l'objet : « Re: » + un objet envoye a UNE seule fiche.
	 *
	 * @return array index (int|null), par (string), suite_hugo (bool : c'est une
	 *               reponse a un objet que nous avons envoye, meme non attribuee).
	 */
	function ag_reponses_retrouver( $from, $sujet = '', $brut = '', $list = null ) {
		$from = strtolower( trim( (string) $from ) );
		if ( null === $list ) { $list = (array) get_option( 'ag_prospects', array() ); }
		$res = array( 'index' => null, 'par' => '', 'suite_hugo' => false );

		/* 1. Adresse exacte, puis adresse deja vue. */
		foreach ( $list as $i => $p ) {
			if ( '' !== $from && strtolower( (string) ( $p['email'] ?? '' ) ) === $from ) {
				$res['index'] = $i; $res['par'] = 'adresse'; return $res;
			}
		}
		foreach ( $list as $i => $p ) {
			if ( '' !== $from && strtolower( (string) ( $p['email2'] ?? '' ) ) === $from ) {
				$res['index'] = $i; $res['par'] = 'adresse'; return $res;
			}
		}

		/* L'objet reprend-il un de nos envois ? (journal d'Hugo et d'Enzo) */
		$nu      = ag_reponses_objet_nu( $sujet );
		$envoyes = array();
		if ( '' !== $nu && $nu !== mb_strtolower( trim( (string) $sujet ) ) ) {
			$journaux = array();
			if ( function_exists( 'ag_closer_journal' ) ) { $journaux = array_merge( $journaux, (array) ag_closer_journal() ); }
			if ( function_exists( 'ag_nego_journal' ) )   { $journaux = array_merge( $journaux, (array) ag_nego_journal() ); }
			foreach ( $journaux as $l ) {
				if ( ag_reponses_objet_nu( (string) ( $l['objet'] ?? '' ) ) === $nu && ! empty( $l['email'] ) ) {
					$envoyes[ strtolower( (string) $l['email'] ) ] = 1;
				}
			}
			$res['suite_hugo'] = ! empty( $envoyes );
		}

		/* 2. Le lien d'opposition cite dans la reponse. */
		if ( '' !== (string) $brut && function_exists( 'ag_closer_stop_token' )
			&& preg_match_all( '/ag_stop=([A-Za-z0-9_.\-]{3,40})(?:&amp;|&#0?38;|&)k=([a-f0-9]{24})/', (string) $brut, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $t ) {
				if ( ! hash_equals( ag_closer_stop_token( $t[1] ), $t[2] ) ) { continue; }
				foreach ( $list as $i => $p ) {
					if ( (string) ( $p['id'] ?? '' ) === $t[1] ) {
						$res['index'] = $i; $res['par'] = 'lien'; $res['suite_hugo'] = true; return $res;
					}
				}
			}
		}

		/* 3. Le meme domaine d'entreprise. S'il y en a plusieurs (une enseigne),
		      on prend la fiche contactee le plus recemment. */
		$dom    = ag_reponses_domaine_pro( $from );
		$maison = strtolower( (string) preg_replace( '/^www\./', '', (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) );
		/* Un reseau social, un annuaire ou une plateforme de reservation n'est
		   pas « son » domaine : une notification de Facebook ne vient pas de
		   tous les prospects qui ont une page Facebook. */
		if ( '' !== $dom && function_exists( 'ag_site_kind' ) ) {
			$genre = (array) ag_site_kind( 'https://' . $dom . '/' );
			if ( 'real' !== (string) ( $genre[0] ?? '' ) ) { $dom = ''; }
		}
		if ( '' !== $dom && $dom !== $maison ) {
			$mieux = null; $quand = -1;
			foreach ( $list as $i => $p ) {
				$url  = (string) ( $p['website'] ?? '' );
				$site = '';
				if ( '' !== $url && ( ! function_exists( 'ag_site_kind' ) || 'real' === (string) ( ag_site_kind( $url )[0] ?? '' ) ) ) {
					$site = strtolower( (string) wp_parse_url( false === strpos( $url, '//' ) ? 'https://' . $url : $url, PHP_URL_HOST ) );
					$site = (string) preg_replace( '/^www\./', '', $site );
				}
				$meme = ( ag_reponses_domaine_pro( (string) ( $p['email'] ?? '' ) ) === $dom )
					|| ( '' !== $site && ( $site === $dom || substr( $dom, -strlen( '.' . $site ) ) === '.' . $site ) );
				if ( ! $meme ) { continue; }
				$t = (int) ( $p['closer_last'] ?? 0 );
				if ( $t > $quand ) { $quand = $t; $mieux = $i; }
			}
			if ( null !== $mieux ) { $res['index'] = $mieux; $res['par'] = 'domaine'; return $res; }
		}

		/* 4. L'objet, s'il n'a ete envoye qu'a une seule fiche. */
		if ( 1 === count( $envoyes ) ) {
			$cible = (string) key( $envoyes );
			foreach ( $list as $i => $p ) {
				if ( strtolower( (string) ( $p['email'] ?? '' ) ) === $cible ) {
					$res['index'] = $i; $res['par'] = 'objet'; return $res;
				}
			}
		}

		return $res;
	}
}

/* ── 4. Enchainer ────────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_reponses_montant_coherent' ) ) {
	function ag_reponses_montant_coherent( $texte, $pack ) {
		/*
		 * Le piege du « oui » chiffre.
		 *
		 * Un prospect qui repond « d'accord, faites-moi le site a 16 000 € »
		 * dit oui — mais pas au meme prix que nous. Si le contrat part tout
		 * seul, il portera le tarif du pack, pas celui qu'il a nomme. Le
		 * client signe un chiffre, nous en facturons un autre : c'est une
		 * vente qui finit en litige, et c'est nous qui avons ecrit le
		 * document. Aucun envoi automatique quand les deux ne se rejoignent
		 * pas — un humain regarde.
		 *
		 * @return bool|null true = compatible, false = ecart, null = aucun montant evoque.
		 */
		if ( ! function_exists( 'ag_nego_montants' ) || ! function_exists( 'ag_sites_express_packs' ) ) {
			return null;
		}
		$cites = ag_nego_montants( $texte );
		if ( ! $cites ) { return null; }

		$packs = (array) ag_sites_express_packs();
		$prix  = isset( $packs[ $pack ]['prix'] )
			? (int) preg_replace( '/[^\d]/', '', (string) $packs[ $pack ]['prix'] ) : 0;
		if ( $prix <= 0 ) { return null; }

		/* Tolerance : 10 %. Au-dela, ce n'est plus un arrondi, c'est un autre prix. */
		foreach ( $cites as $m ) {
			if ( $m > 0 && abs( $m - $prix ) <= max( 20, (int) round( $prix * 0.10 ) ) ) { return true; }
		}
		return false;
	}
}

if ( ! function_exists( 'ag_reponses_traiter' ) ) {
	/**
	 * Retrouve le prospect, met le CRM a jour, et enchaine si c'est clair.
	 *
	 * @return array Compte rendu (renvoye au fournisseur d'email entrant).
	 */
	function ag_reponses_traiter( $from, $texte, $sujet = '', $ctx = array() ) {
		$ctx  = (array) $ctx;
		$list = (array) get_option( 'ag_prospects', array() );

		/* La fiche d'abord : la releve de la boite l'a peut-etre deja reconnue
		   (autre adresse, meme domaine, lien cite). Sinon on cherche ici. */
		$index = null;
		$par   = (string) ( $ctx['par'] ?? '' );
		if ( ! empty( $ctx['id'] ) ) {
			foreach ( $list as $i => $q ) {
				if ( (string) ( $q['id'] ?? '' ) === (string) $ctx['id'] ) { $index = $i; break; }
			}
		}
		if ( null === $index ) {
			$trouve = ag_reponses_retrouver( $from, $sujet, '', $list );
			$index  = $trouve['index'];
			$par    = $trouve['par'];
		}

		/* Un message d'absence n'est pas une reponse : rien ne bouge, la
		   sequence continue, aucune alerte, aucun appel a l'IA. */
		$auto = isset( $ctx['auto'] ) ? (bool) $ctx['auto'] : ag_reponses_auto( $sujet );
		if ( $auto ) {
			if ( null !== $index ) {
				$list[ $index ]['notes'] = trim( (string) ( $list[ $index ]['notes'] ?? '' ) . "\n" . gmdate( 'd/m/Y' )
					. ' : message d\'absence reçu (réponse automatique), la séquence continue.' );
				update_option( 'ag_prospects', $list, false );
			}
			return array( 'ok' => true, 'connu' => null !== $index, 'intention' => 'auto', 'sur' => true,
				'resume' => 'Message d\'absence : pas une réponse, la séquence continue.' );
		}

		$avis = ag_reponses_qualifier( $texte );

		if ( null === $index ) {
			/* Quelqu'un qui repond sans etre au CRM est quand meme une piste :
			   on la garde plutot que de la jeter. Sauf s'il demande qu'on ne
			   lui ecrive plus : on ne cree pas une fiche « interesse » pour ca. */
			if ( 'stop' !== $avis['intention'] && function_exists( 'ag_prospect_add_record' ) ) {
				ag_prospect_add_record( array(
					'name'   => $from,
					'email'  => $from,
					'status' => 'interesse',
					'source' => 'reponse',
					'notes'  => 'A répondu sans être dans le fichier' . ( $sujet ? ' (objet : ' . $sujet . ')' : '' ) . ' : ' . mb_substr( $texte, 0, 300 ),
				) );
			}
			if ( function_exists( 'ag_push' ) ) {
				ag_push( '📩 Réponse d\'une adresse inconnue',
					$from . ( $sujet ? "\nObjet : " . $sujet : '' ) . "\n« " . mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', $texte ) ), 0, 200 ) . ' »'
					. "\nÀ faire : lui répondre depuis votre messagerie, puis rattacher l'adresse à la bonne fiche." );
			}
			return array( 'ok' => true, 'connu' => false, 'intention' => $avis['intention'], 'resume' => (string) $avis['resume'] );
		}

		$p = $list[ $index ];

		/* Quoi qu'il arrive : il a repondu, donc il sort de la sequence. */
		$p['replied']    = 1;
		$p['date_reply'] = gmdate( 'Y-m-d H:i' );
		$p['notes']      = trim( (string) ( $p['notes'] ?? '' ) . "\n" . gmdate( 'd/m/Y' ) . ' : réponse reçue : ' . mb_substr( $texte, 0, 400 ) );

		/* Il a repondu depuis une autre adresse : on la retient. La prochaine
		   fois il sera reconnu du premier coup, et Enzo lui repond LA ou il
		   ecrit, pas sur la boite generale qu'il ne lit peut-etre pas. */
		$autre = strtolower( trim( (string) $from ) );
		if ( is_email( $autre ) && $autre !== strtolower( (string) ( $p['email'] ?? '' ) ) ) {
			$p['email2'] = $autre;
			$p['notes'] .= "\n" . gmdate( 'd/m/Y' ) . ' : il répond depuis ' . $autre
				. ( 'domaine' === $par ? ' (même nom de domaine)' : ( 'lien' === $par ? ' (notre message est cité dans sa réponse)' : ( 'objet' === $par ? ' (même objet que notre message)' : '' ) ) ) . '.';
		}
		if ( is_email( $autre ) ) { $p['reply_from'] = $autre; }

		$statuts = array(
			'stop'      => 'ne_pas_contacter',
			'refus'     => 'refus',
			'achat'     => 'interesse',
			'interesse' => 'interesse',
			'question'  => 'interesse',
			'plus_tard' => 'relance',
		);
		$p['status'] = $statuts[ $avis['intention'] ] ?? 'interesse';
		if ( 'stop' === $avis['intention'] ) { $p['closer_stop'] = time(); }

		$list[ $index ] = $p;
		update_option( 'ag_prospects', $list, false );

		if ( function_exists( 'ag_activity_log' ) ) {
			ag_activity_log( '📩 ' . (string) ( $p['name'] ?? $from ) . ' a répondu : ' . $avis['intention'] );
		}

		/* Le contrat ne part que si TOUT est reuni : intention d'achat,
		   certitude, et l'interrupteur explicitement arme. */
		$contrat = null;

		/* Il a nomme un prix qui n'est pas le notre : aucun contrat ne part
		   tout seul. Le document porterait NOTRE tarif, pas celui qu'il a
		   ecrit — il signerait un chiffre et en recevrait un autre. Enzo,
		   lui, peut repondre : c'est exactement son metier, et ses garde-fous
		   l'empechent d'ecrire un montant hors grille. */
		$prix_hors_grille = ( false === ag_reponses_montant_coherent( $texte, ag_reponses_pack() ) );
		if ( $prix_hors_grille && function_exists( 'ag_push' ) ) {
			ag_push( '⚠️ Il parle d\'un autre prix',
				(string) ( $p['name'] ?? $from ) . "\nLe montant évoqué ne correspond pas au tarif du pack. "
				. "Aucun contrat ne partira seul : regardez ce qu'il demande." );
		}

		if ( ! $prix_hors_grille && 'achat' === $avis['intention'] && $avis['sur'] && ag_reponses_contrat_auto()
			&& function_exists( 'ag_juriste_affaire_depuis_prospect' ) ) {

			$affaire = ag_juriste_affaire_depuis_prospect( $p, ag_reponses_pack() );
			if ( ! is_wp_error( $affaire ) ) {
				$res = ag_juriste_envoyer_contrat( $affaire );
				if ( is_wp_error( $res ) ) {
					$contrat = 'bloque : ' . $res->get_error_message();
					if ( function_exists( 'ag_push' ) ) {
						ag_push( '⛔ Contrat bloqué', (string) ( $p['name'] ?? $from ) . ' voulait signer : ' . $res->get_error_message() );
					}
				} else {
					$contrat = 'envoye : ' . (string) ( $res['id'] ?? '' );
				}
			}
		}

		/* ── Enzo : l'objection n'est ni un oui ni un non ────────────────
		   Une question sans reponse, c'est une vente perdue en silence. Enzo
		   y repond dans les limites fixees ; s'il obtient l'accord, il passe
		   la main a Camille — il n'envoie jamais de contrat lui-meme. */
		$nego = null;
		if ( null === $contrat && function_exists( 'ag_nego_on' ) && ag_nego_on()
			&& in_array( $avis['intention'], array( 'question', 'interesse' ), true ) ) {

			$r    = ag_nego_envoyer( $p, $texte );
			$nego = $r['ok']
				? 'a répondu (échange ' . (int) ( $p['nego_tour'] ?? 1 ) . ')'
				: 'aucune réponse envoyée : ' . $r['raison'];

			$list[ $index ] = $p;
			update_option( 'ag_prospects', $list, false );

			if ( $r['ok'] && ! empty( $r['accord'] ) && ! $prix_hors_grille && ag_reponses_contrat_auto()
				&& function_exists( 'ag_juriste_affaire_depuis_prospect' ) ) {

				$affaire = ag_juriste_affaire_depuis_prospect( $p, ag_reponses_pack() );
				if ( ! is_wp_error( $affaire ) ) {
					$res     = ag_juriste_envoyer_contrat( $affaire );
					$contrat = is_wp_error( $res )
						? 'bloque : ' . $res->get_error_message()
						: 'envoye : ' . (string) ( $res['id'] ?? '' );
				}
			}
		}

		if ( function_exists( 'ag_push' ) ) {
			$titres = array(
				'achat'     => '🤝 Un prospect dit OUI',
				'interesse' => '📩 Prospect intéressé',
				'question'  => '❓ Question d\'un prospect',
				'plus_tard' => '⏳ À rappeler plus tard',
				'refus'     => '🙅 Refus',
				'stop'      => '🚫 Opposition',
			);
			/* L'alerte doit suffire pour agir : ce qu'il a ecrit, ou le joindre,
			   et ce qu'il reste a faire. Sans cela il faut ouvrir la boite pour
			   savoir de quoi il s'agit, et un prospect chaud refroidit. */
			$chaud   = in_array( $avis['intention'], array( 'achat', 'interesse', 'question', 'plus_tard' ), true );
			$extrait = mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', (string) $texte ) ), 0, 220 );
			$tel     = trim( (string) ( $p['phone'] ?? '' ) );
			$a_faire = '';
			if ( 'achat' === $avis['intention'] && ! $contrat ) {
				$a_faire = 'À faire : l\'appeler ou lui écrire aujourd\'hui pour conclure.';
			} elseif ( $chaud && 0 !== strpos( (string) $nego, 'a répondu' ) ) {
				$a_faire = 'À faire : lui répondre aujourd\'hui' . ( $tel ? ' (ou l\'appeler)' : '' ) . '.';
			}
			ag_push(
				( $titres[ $avis['intention'] ] ?? '📩 Réponse' ),
				(string) ( $p['name'] ?? $from ) . ( $avis['resume'] ? ' : ' . $avis['resume'] : '' )
					. ( $chaud && '' !== $extrait ? "\n« " . $extrait . ' »' : '' )
					. ( $chaud && $tel ? "\nTél. " . $tel : '' )
					. ( $chaud ? "\nEmail : " . $from : '' )
					. ( $nego ? "\nEnzo : " . $nego : '' )
					. ( $contrat ? "\nContrat : " . $contrat : '' )
					. ( ! $avis['sur'] ? "\n(à vérifier : l'intention n'est pas certaine)" : '' )
					. ( $a_faire ? "\n" . $a_faire : '' )
			);
		}

		return array(
			'ok'        => true,
			'connu'     => true,
			'intention' => $avis['intention'],
			'sur'       => (bool) $avis['sur'],
			'contrat'   => $contrat,
			'nego'      => $nego,
			/* Le resume remonte jusqu'au journal : sans lui, on voit QUOI a ete
			   decide mais jamais POURQUOI — et on ne peut pas corriger un
			   classement qu'on ne comprend pas. */
			'resume'    => (string) ( $avis['resume'] ?? '' ),
			'prix_hors_grille' => $prix_hors_grille,
			'par'       => $par,
		);
	}
}

/* ── 5. Reglages dans l'ecran de l'agent commercial ──────────────────── */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'ag-prospects', 'Reponses entrantes', '📩 Reponses entrantes',
		'manage_options', 'ag-reponses', 'ag_reponses_ecran'
	);
}, 32 );

if ( ! function_exists( 'ag_reponses_ecran' ) ) {
	function ag_reponses_ecran() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }

		$msg = '';
		if ( isset( $_POST['ag_rep_save'] ) && check_admin_referer( 'ag_rep' ) ) {
			update_option( 'ag_reponses_contrat_auto', empty( $_POST['auto'] ) ? 0 : 1, false );
			update_option( 'ag_reponses_pack', sanitize_text_field( wp_unslash( $_POST['pack'] ?? 'essentiel' ) ), false );
			$msg = 'Reglages enregistres.';
		}
		$token = (string) get_option( 'ag_inbound_token', '' );
		?>
		<div class="wrap">
			<h1>📩 Reponses entrantes</h1>
			<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>

			<p class="description" style="max-width:840px">
				Sans cette porte, la chaine s'arrete net : l'agent ecrit, le prospect repond, et personne ne lit.
				Une reponse qui arrive ici est comprise, le CRM bouge, le prospect sort de la sequence de relance,
				et vous etes prevenu.
			</p>

			<h2>L'adresse a brancher</h2>
			<?php if ( '' === $token ) : ?>
				<div class="notice notice-error inline"><p>
					<strong>Aucun jeton d'entree.</strong> Generez-le dans <em>Reglages → Passerelle SMS</em> :
					c'est le meme pour les SMS et pour les emails, il n'y a qu'un secret a gerer.
				</p></div>
			<?php else : ?>
				<p>Faites POSTer vos emails entrants vers :</p>
				<p><code style="font-size:13px;user-select:all"><?php
					echo esc_html( rest_url( 'ag/v1/reponse' ) . '?token=' . $token );
				?></code></p>
				<p class="description">
					N'importe quelle route d'email entrant sait faire ca : Cloudflare Email Routing, Mailgun, Postmark,
					ou une simple regle chez l'hebergeur. Les noms de champs courants sont acceptes
					(<code>from</code>, <code>subject</code>, <code>text</code> ou <code>body-plain</code>).
				</p>
			<?php endif; ?>

			<form method="post">
				<?php wp_nonce_field( 'ag_rep' ); ?>
				<table class="form-table">
					<tr><th scope="row">Contrat automatique</th><td>
						<label><input type="checkbox" name="auto" value="1" <?php checked( ag_reponses_contrat_auto() ); ?>>
							Envoyer le contrat tout seul quand le prospect dit clairement oui</label>
						<p class="description">
							Uniquement sur une intention d'achat <strong>explicite et certaine</strong> — « c'est d'accord »,
							« je prends », « envoyez le contrat ». Une question sur le prix n'en est pas une : le prospect
							passe en « interesse » et vous etes prevenu.<br>
							Le juriste relit avant l'envoi dans tous les cas. S'il bloque, rien ne part et vous recevez le motif.
						</p>
					</td></tr>
					<tr><th scope="row">Offre proposee</th><td>
						<select name="pack">
							<?php
							$packs = function_exists( 'ag_sites_express_packs' ) ? (array) ag_sites_express_packs() : array();
							foreach ( $packs as $k => $o ) {
								printf(
									'<option value="%s"%s>%s — %s</option>',
									esc_attr( $k ), selected( ag_reponses_pack(), $k, false ),
									esc_html( (string) ( $o['nom'] ?? $k ) ), esc_html( (string) ( $o['prix'] ?? '' ) )
								);
							}
							?>
						</select>
						<p class="description">Le contrat envoye automatiquement porte cette formule. Un prospect qui en veut une autre repondra.</p>
					</td></tr>
				</table>
				<p><button class="button button-primary" name="ag_rep_save" value="1">Enregistrer</button></p>
			</form>

			<h2>Ce que l'agent comprend</h2>
			<table class="widefat" style="max-width:860px">
				<tr><th style="width:20%">Intention</th><th style="width:26%">Statut au CRM</th><th>Ce qui se passe</th></tr>
				<tr><td><strong>achat</strong></td><td>interesse</td><td>Contrat prepare et relu par le juriste, si l'interrupteur est arme.</td></tr>
				<tr><td>question</td><td>interesse</td><td>Rien d'automatique. Vous etes prevenu : c'est a vous de repondre.</td></tr>
				<tr><td>interesse</td><td>interesse</td><td>Idem — « ca m'interesse » n'est pas un oui.</td></tr>
				<tr><td>plus_tard</td><td>relance</td><td>Sort de la sequence, revient dans les relances.</td></tr>
				<tr><td>refus</td><td>refus</td><td>Plus jamais demarche.</td></tr>
				<tr><td>stop</td><td>ne plus contacter</td><td>Opposition enregistree, reconnue meme si l'IA est en panne.</td></tr>
			</table>
		</div>
		<?php
	}
}
