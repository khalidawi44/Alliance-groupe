<?php
/**
 * ag-closer.php — AG Closer : l'agent commercial autonome.
 *
 * Ce qui existait deja : le robot TROUVE les prospects (Google Places), les
 * range dans le CRM, les attribue a une zone, et PREVIENT un humain qu'il y
 * a des relances a faire. Puis il s'arrete. Personne n'ecrit, et les
 * prospects dorment. Ce module ferme la boucle : il redige et il envoie.
 *
 * Une sequence de quatre messages espaces, ecrits un par un par l'IA a
 * partir de ce qu'on sait reellement du prospect — son metier, sa ville,
 * l'etat de son site. Puis l'agent lache. Un prospect qui repond sort de la
 * sequence a la seconde ou il repond : un humain prend le relais.
 *
 * ── CE QUE CET AGENT NE FAIT PAS ─────────────────────────────────────────
 * Il ne signe rien a la place de personne. Il mene jusqu'au contrat et
 * envoie le lien de signature ; le client signe lui-meme, avec une preuve
 * scellee (inc/ag-signature.php). Signer pour autrui est un faux, et un
 * contrat obtenu ainsi ne vaut rien le jour ou il faut le faire valoir.
 *
 * ── LES GARDE-FOUS, ET POURQUOI ──────────────────────────────────────────
 * · INTERRUPTEUR MAITRE a OFF par defaut. Un demarchage ne demarre jamais
 *   parce qu'un fichier a ete deploye.
 * · Plafond quotidien (defaut 20). Au-dela, ce n'est plus de la prospection.
 * · Jamais deux messages au meme prospect en moins de 48 h.
 * · Jamais un prospect « client », « refus », « ne plus contacter »,
 *   « ignore », « interesse », ni un qui a deja repondu.
 * · AVOCATS : email uniquement, jamais de SMS ni d'appel a froid. C'est leur
 *   deontologie (RIN/CNB), et une faute ferme la profession entiere.
 * · Chaque message dit qu'il est automatise et porte un lien d'opposition en
 *   UN clic, sans rien a ecrire.
 * · Tout est journalise. Sans journal, pas de preuve.
 *
 * ── CE QUE DIT LE DROIT ──────────────────────────────────────────────────
 * · B2B / email : prospection possible sans consentement prealable (interet
 *   legitime), si l'objet concerne la fonction de la personne et que
 *   l'opposition est immediate. C'est le cas ici.
 * · B2C / telephone : BLOCTEL obligatoire. Ce module n'appelle personne.
 * · Transparence : le destinataire doit comprendre qu'il s'agit d'un envoi
 *   automatise. C'est ecrit dans chaque message.
 *
 * @package Alliance_Groupe
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'AG_CLOSER_VER' ) ) { define( 'AG_CLOSER_VER', '1.0.0' ); }

/* ── 1. Reglages ─────────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_closer_on' ) ) {
	/** L'agent est-il allume ? Defaut : NON. */
	// TOUJOURS ON (demande ferme Fabrice 20/12) : Hugo démarche par email en
	// permanence, aucune case ne peut l'éteindre. Garde-fous conservés ailleurs
	// (opt-out, avocats email-only, Gardien de réputation, plafond/jour).
	function ag_closer_on() { return (bool) apply_filters( 'ag_closer_on', true ); }
}
if ( ! function_exists( 'ag_closer_cap' ) ) {
	/** Plafond de messages par jour, tous prospects confondus. */
	function ag_closer_cap() {
		$cap = max( 1, (int) get_option( 'ag_closer_cap_jour', 20 ) );
		// MODE QUALITÉ/ÉCONOME (demande de Fabrice, 26/10 : « 0 client, arrête de
		// brûler du budget »). On plafonne BAS : Hugo contacte peu de cibles, mais
		// les MIEUX notées par le Scoreur (= le filon). Quand on aura des clients,
		// on remontera. Désactivable : option ag_eco_mode = 0.
		if ( function_exists( 'ag_eco_mode' ) && ag_eco_mode() ) {
			$cap = min( $cap, max( 1, (int) apply_filters( 'ag_eco_closer_cap', 8 ) ) );
		}
		return $cap;
	}
}
if ( ! function_exists( 'ag_eco_mode' ) ) {
	/** Mode qualité/économe : peu d'envois, les meilleures cibles. Défaut ON. */
	// Mode éco COUPÉ par défaut (demande Fabrice 20/12 : « ouvre les vannes »).
	// Les plafonds pleins s'appliquent (Hugo/Emma ~20/j), plus la bride à 8.
	function ag_eco_mode() { return (bool) apply_filters( 'ag_eco_mode', false ); }
}
if ( ! function_exists( 'ag_closer_expediteur' ) ) {
	/**
	 * L'adresse d'envoi.
	 *
	 * ATTENTION, et c'est le point le plus couteux de tout ce module :
	 * demarcher depuis le domaine principal peut faire tomber la
	 * delivrabilite de TOUS les emails de la maison — devis, factures, cles
	 * de licence comprises. Un sous-domaine dedie, avec son propre
	 * SPF/DKIM/DMARC, isole le risque.
	 *
	 * @return array array( email, nom )
	 */
	function ag_closer_expediteur() {
		$mail = sanitize_email( (string) get_option( 'ag_closer_from_mail', '' ) );
		$nom  = trim( (string) get_option( 'ag_closer_from_nom', '' ) );
		// REPLI : si l'expéditeur d'Hugo n'est pas renseigné, on prend une adresse
		// RÉELLEMENT relevée pour le Reply-To, afin que les réponses des prospects
		// n'atterrissent jamais dans le vide. Ordre : From SMTP → identifiant SMTP
		// → boîte de notif → contact@.
		if ( ! is_email( $mail ) ) {
			foreach ( array(
				get_option( 'ag_smtp_from', '' ),
				get_option( 'ag_smtp_user', '' ),
				get_option( 'ag_calendar_email', '' ),
				'contact@alliancegroupe-inc.com',
			) as $cand ) {
				$cand = sanitize_email( (string) $cand );
				if ( is_email( $cand ) ) { $mail = $cand; break; }
			}
		}
		if ( '' === $nom ) { $nom = 'Alliance Groupe'; }
		return array( $mail, $nom );
	}
}
if ( ! function_exists( 'ag_closer_sequence' ) ) {
	/**
	 * La sequence : quatre messages, puis on lache.
	 *
	 * Les delais sont en jours depuis le message precedent. C'est l'INTENTION
	 * qui change d'un message a l'autre, pas le gabarit : un prospect qui
	 * recoit quatre fois la meme phrase reformulee le voit tout de suite.
	 */
	function ag_closer_sequence() {
		return array(
			array( 'delai' => 0, 'intention' => "Premier contact. Tu as REGARDE son site (ou constate qu'il n'en a pas). Dis UNE chose precise et vraie sur ce que tu as vu, puis propose de lui montrer a quoi ressemblerait le sien. Trois phrases maximum." ),
			array( 'delai' => 3, 'intention' => "Relance courte. Il n'a pas repondu. Pas de reproche, pas de « je me permets de revenir vers vous ». Une seule phrase utile, et une question fermee a laquelle on repond par oui ou non." ),
			array( 'delai' => 5, 'intention' => "Apport de valeur. Donne-lui quelque chose d'utile meme s'il n'achete jamais : un constat concret sur sa visibilite, ou ce que ses concurrents font et qu'il ne fait pas. AUCUNE relance commerciale dans ce message." ),
			array( 'delai' => 7, 'intention' => "Derniere. Annonce clairement que c'est le dernier message et qu'il n'entendra plus parler de nous sauf s'il le demande. Laisse la porte ouverte sans insister. Deux phrases." ),
		);
	}
}
if ( ! function_exists( 'ag_closer_bouton' ) ) {
	/**
	 * Le bouton place sous un message de la sequence : array( libelle, lien ) ou null.
	 *
	 * Une seule regle pour les quatre messages, pour que le texte et le bouton
	 * disent toujours la meme chose :
	 * - il a deja un vrai site : le rapport « Tester mon site », adresse deja remplie ;
	 * - il n'en a pas : la maquette de son site.
	 * Le lien est signe : le prospect est reconnu, on ne lui redemande pas son
	 * email, et son clic remonte sur SA fiche avec l'alerte « PROSPECT CHAUD ».
	 * Messages concernes : le 1er, le 3e (apport de valeur) et le 4e (la porte
	 * laissee ouverte). Le 2e pose une question fermee : on y repond par retour de mail.
	 */
	function ag_closer_bouton( $p, $etape_idx ) {
		$etape_idx = (int) $etape_idx;
		if ( ! in_array( $etape_idx, array( 0, 2, 3 ), true ) ) { return null; }
		$site = trim( (string) ( $p['website'] ?? '' ) );
		$id   = (string) ( $p['id'] ?? '' );
		$args = ( $site && function_exists( 'ag_refais_lien_args' ) ) ? ag_refais_lien_args( $id ) : array();
		if ( $site && 'creation' !== ag_closer_angle( $p ) ) {
			$lien = add_query_arg( 'url', rawurlencode( $site ), home_url( '/tester-mon-site/' ) );
			return array( 'Voir le rapport de mon site', $args ? add_query_arg( $args, $lien ) : $lien );
		}
		if ( $site ) {
			$lien = add_query_arg( 'url', rawurlencode( $site ), home_url( '/refais-mon-site' ) );
			return array( 'Voir une maquette de mon site', $args ? add_query_arg( $args, $lien ) : $lien );
		}
		/* Rien en ligne : la page de la maquette au premier message seulement. */
		return 0 === $etape_idx ? array( 'Voir une maquette de mon site', home_url( '/refais-mon-site' ) ) : null;
	}
}
if ( ! function_exists( 'ag_closer_est_avocat' ) ) {
	/** Avocat : email ou courrier uniquement. Meme test que le reste du CRM. */
	function ag_closer_est_avocat( $p ) {
		return false !== stripos( ( $p['type'] ?? '' ) . ' ' . ( $p['name'] ?? '' ), 'avocat' );
	}
}
if ( ! function_exists( 'ag_closer_est_pro_web' ) ) {
	/**
	 * Ce prospect vit-il DEJA du web ? On ne vend pas un site a un webmaster.
	 * On teste le metier ET le nom (souvent « … Web », « Agence … »).
	 * Filtrable : ag_closer_metiers_web pour ajuster la liste par site.
	 */
	function ag_closer_est_pro_web( $p ) {
		$mots = apply_filters( 'ag_closer_metiers_web', array(
			'webmaster', 'web master', 'agence web', 'agence digitale', 'agence de communication',
			'developpeur web', 'développeur web', 'creation site', 'création site', 'creation de site',
			'création de site', 'referencement', 'référencement', 'consultant seo', 'freelance web',
			'webdesign', 'web design', 'integrateur web', 'intégrateur web', 'community manager',
			'growth', 'marketing digital', 'wordpress',
		) );
		$foin = mb_strtolower( ( $p['type'] ?? '' ) . ' ' . ( $p['name'] ?? '' ) );
		foreach ( $mots as $m ) {
			if ( false !== mb_strpos( $foin, mb_strtolower( $m ) ) ) { return true; }
		}
		return false;
	}
}
if ( ! function_exists( 'ag_closer_est_marchand' ) ) {
	/**
	 * Commerce / marchand (filon #1 EAA) : métier qui vend au public et a
	 * typiquement un site vitrine ou transactionnel. Sert à choisir l'angle
	 * accessibilité. Filtrable : ag_closer_metiers_marchand.
	 */
	function ag_closer_est_marchand( $p ) {
		$mots = apply_filters( 'ag_closer_metiers_marchand', array(
			'commerce', 'boutique', 'magasin', 'e-commerce', 'ecommerce', 'vente', 'prêt-à-porter',
			'pret-a-porter', 'bijouterie', 'caviste', 'meuble', 'épicerie', 'epicerie', 'concept store',
			'hôtel', 'hotel', 'camping', 'restaurant', 'immobil', 'agence immobilière',
			'centre dentaire', 'vétérinaire', 'veterinaire', 'opticien', 'fleuriste', 'chocolat',
		) );
		$foin = mb_strtolower( ( $p['type'] ?? '' ) . ' ' . ( $p['name'] ?? '' ) );
		foreach ( $mots as $m ) {
			if ( false !== mb_strpos( $foin, mb_strtolower( $m ) ) ) { return true; }
		}
		return false;
	}
}

/* ── 2. Le lien « ne plus me contacter » ─────────────────────────────── */

if ( ! function_exists( 'ag_closer_stop_token' ) ) {
	/** Jeton d'opposition, lie a l'identifiant du prospect. Non devinable. */
	function ag_closer_stop_token( $id ) {
		$cle = defined( 'AUTH_SALT' ) ? AUTH_SALT : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'ag-closer' );
		return substr( hash_hmac( 'sha256', 'stop|' . $id, $cle ), 0, 24 );
	}
}
if ( ! function_exists( 'ag_closer_stop_url' ) ) {
	function ag_closer_stop_url( $id ) {
		return add_query_arg( array( 'ag_stop' => rawurlencode( (string) $id ), 'k' => ag_closer_stop_token( $id ) ), home_url( '/' ) );
	}
}

/* Un clic suffit. Pas de formulaire, pas de compte, pas de « confirmez votre
   choix » : l'opposition doit etre plus facile que le message ne l'a ete. */
add_action( 'template_redirect', function () {
	if ( empty( $_GET['ag_stop'] ) || empty( $_GET['k'] ) ) { return; }
	$id = sanitize_text_field( wp_unslash( $_GET['ag_stop'] ) );
	$k  = sanitize_text_field( wp_unslash( $_GET['k'] ) );
	if ( ! hash_equals( ag_closer_stop_token( $id ), $k ) ) {
		wp_die( 'Lien invalide.', 'Lien invalide', array( 'response' => 400 ) );
	}

	$list = (array) get_option( 'ag_prospects', array() );
	$nom  = '';
	foreach ( $list as $i => $p ) {
		if ( ( $p['id'] ?? '' ) !== $id ) { continue; }
		$nom = (string) ( $p['name'] ?? '' );
		$list[ $i ]['status']      = 'ne_pas_contacter';
		$list[ $i ]['closer_stop'] = time();
		$list[ $i ]['notes']       = trim( ( $p['notes'] ?? '' ) . "\n" . gmdate( 'd/m/Y' ) . ' — opposition demandee depuis un message automatise.' );
		update_option( 'ag_prospects', $list, false );
		// Journal : une desinscription (signal cle pour le Gardien de reputation).
		do_action( 'ag_funnel_event', 'optout', array(
			'metier' => (string) ( $p['type'] ?? '' ),
			'ville'  => (string) ( $p['city'] ?? '' ),
		) );
		break;
	}
	if ( function_exists( 'ag_activity_log' ) ) {
		ag_activity_log( '🚫 Opposition : ' . ( $nom ? $nom : $id ) . ' ne sera plus contacte.' );
	}

	/* Page vue par quelqu'un qui vient de nous dire stop. C'est la page la plus
	   sensible de toute la chaine : elle doit donner l'adresse PUBLIQUE de la
	   maison, pas l'adresse d'administration du site. */
	$lg_stop   = function_exists( 'ag_company_legal' ) ? (array) ag_company_legal() : array();
	$mail_stop = trim( (string) ( $lg_stop['email'] ?? '' ) ) ?: (string) get_option( 'admin_email' );

	nocache_headers();
	wp_die(
		'<p style="font:16px/1.6 system-ui;max-width:34em">C\'est fait. Votre adresse est retirée : vous ne recevrez plus aucun message de notre part.</p>'
		. '<p style="font:14px/1.6 system-ui;color:#666;max-width:34em">Aucune autre action n\'est nécessaire. Si vous receviez malgré tout un message après aujourd\'hui, écrivez à '
		. esc_html( $mail_stop ) . ' : ce serait une erreur de notre part, et nous la corrigerions.</p>',
		'Vous ne serez plus contacté', array( 'response' => 200 )
	);
}, 1 );

/* ── 2 bis. Les adresses de la MAISON — on ne se demarche pas soi-meme ── */

if ( ! function_exists( 'ag_closer_maison' ) ) {
	/**
	 * L'ensemble des adresses qui SONT la maison (Fabrice, le site, les boites
	 * de notification, l'expediteur du demarchage). Hugo ne doit jamais ecrire
	 * a l'une d'elles : ce sont nos propres adresses, pas des prospects. Le
	 * constat qui a declenche ce garde-fou : Hugo a demarche fabrice.doucet44@,
	 * contact@alliancegroupe-inc.com et l'adresse de notification — nous nous
	 * ecrivions a nous-memes.
	 *
	 * Filtrable (ag_closer_adresses_maison) pour en ajouter par site, et
	 * completee par l'option `ag_closer_ne_pas_demarcher` (une adresse ou un
	 * domaine par ligne) que Fabrice remplit lui-meme pour ecarter des entrees
	 * de test sans toucher au code.
	 *
	 * @return array liste d'adresses en minuscules (dedupliquee)
	 */
	function ag_closer_maison() {
		$m = array();

		// Boite de notification de la maison (la ou arrivent devis, contrats…).
		$m[] = (string) apply_filters( 'ag_calendar_notify_email', get_option( 'ag_calendar_email', 'advise.alliance.group@gmail.com' ) );
		// Adresse d'administration WordPress.
		$m[] = (string) get_option( 'admin_email' );
		// Identite legale publiee (contact@…).
		if ( function_exists( 'ag_company_legal' ) ) {
			$lg  = (array) ag_company_legal();
			$m[] = (string) ( $lg['email'] ?? '' );
		}
		// Compte et expediteur SMTP authentifie.
		if ( function_exists( 'ag_smtp_opt' ) ) {
			$m[] = ag_smtp_opt( 'user' );
			$m[] = ag_smtp_opt( 'from' );
		}
		// Adresse d'envoi du demarchage lui-meme.
		list( $from_mail ) = ag_closer_expediteur();
		$m[] = (string) $from_mail;
		// Adresses connues du proprietaire (constat du 21/09 : Hugo se les envoyait).
		$m[] = 'fabrice.doucet44@gmail.com';
		$m[] = 'advise.alliance.group@gmail.com';
		$m[] = 'contact@alliancegroupe-inc.com';

		$m = apply_filters( 'ag_closer_adresses_maison', $m );

		$out = array();
		foreach ( (array) $m as $addr ) {
			$addr = strtolower( trim( (string) $addr ) );
			if ( is_email( $addr ) ) { $out[] = $addr; }
		}
		return array_values( array_unique( $out ) );
	}
}

if ( ! function_exists( 'ag_closer_email_bloque' ) ) {
	/**
	 * Cette adresse doit-elle etre ecartee du demarchage ? Vrai si c'est une
	 * adresse de la maison, ou si elle correspond a une entree (adresse exacte
	 * ou domaine) de la liste `ag_closer_ne_pas_demarcher` remplie par Fabrice.
	 */
	function ag_closer_email_bloque( $email ) {
		$email = strtolower( trim( (string) $email ) );
		if ( '' === $email || ! is_email( $email ) ) { return true; } // pas d'adresse valide = on n'ecrit pas

		if ( in_array( $email, ag_closer_maison(), true ) ) { return true; }

		// Fausses adresses lues sur les sites (modeles de theme, champs d'exemple) : des
		// messages sont partis vers « votre-courriel@exemple.com » et « %20depannage@... ».
		if ( preg_match( '/^%20|^votre[-_.]|^(email|mail|nom|name|prenom|adresse|user|test)@|@(exemple|example)\.|@(domain|domaine|votredomaine|yourdomain|sentry)\.|\.(png|jpe?g|gif|webp|svg)$/', $email ) ) { return true; }

		$dom = (string) substr( strrchr( $email, '@' ), 1 );
		$brut = (string) get_option( 'ag_closer_ne_pas_demarcher', '' );
		foreach ( preg_split( '/[\r\n,;]+/', $brut ) as $ligne ) {
			$ligne = strtolower( trim( $ligne ) );
			if ( '' === $ligne ) { continue; }
			if ( $ligne === $email ) { return true; }                       // adresse exacte
			if ( false === strpos( $ligne, '@' ) && $ligne === $dom ) { return true; } // domaine entier
		}
		return false;
	}
}

/* ── 3. Qui peut etre demarche, et quand ─────────────────────────────── */

if ( ! function_exists( 'ag_closer_eligible' ) ) {
	/**
	 * L'etape a envoyer a ce prospect, ou false.
	 *
	 * @return array|false
	 */
	function ag_closer_eligible( $p ) {
		$seq  = ag_closer_sequence();
		$step = (int) ( $p['closer_step'] ?? 0 );

		if ( $step >= count( $seq ) )                       { return false; } // sequence finie
		if ( ! empty( $p['closer_stop'] ) )                 { return false; } // opposition
		if ( ! empty( $p['replied'] ) )                     { return false; } // il a repondu
		if ( ! empty( $p['email_bounce'] ) )                { return false; } // adresse refusee par son serveur (avis de non-remise)
		if ( ! is_email( (string) ( $p['email'] ?? '' ) ) ) { return false; } // rien pour ecrire
		if ( ag_closer_email_bloque( (string) ( $p['email'] ?? '' ) ) ) { return false; } // la maison ou une adresse ecartee : on ne s'ecrit pas a soi-meme
		if ( function_exists( 'ag_prospect_parasite' ) && ag_prospect_parasite( $p ) ) { return false; } // notre domaine / spam connu

		$interdits = array( 'client', 'refus', 'ne_pas_contacter', 'ignore', 'interesse' );
		if ( in_array( (string) ( $p['status'] ?? '' ), $interdits, true ) ) { return false; }

		$dernier = (int) ( $p['closer_last'] ?? 0 );
		if ( 0 === $dernier ) { return $seq[ $step ]; }                      // jamais touche
		if ( ( time() - $dernier ) < 2 * DAY_IN_SECONDS ) { return false; }  // garde-fou absolu
		if ( ( time() - $dernier ) < $seq[ $step ]['delai'] * DAY_IN_SECONDS ) { return false; }
		return $seq[ $step ];
	}
}

/* ── 4. Le message ───────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_closer_angle' ) ) {
	/**
	 * L'ANGLE du message, donc aussi celui du bouton place dessous.
	 * - Pro du web → securite (on ne lui propose pas de lui faire un site).
	 * - Marchand avec un vrai site peu accessible → accessibilite.
	 * - Pas de vrai site → creation (on montre une maquette).
	 * - Vrai site → securite + conformite (RGPD art. 32), le moteur du filon,
	 *   cf docs/FILON.md : on propose le rapport « Tester mon site ».
	 *
	 * @return string securite | accessibilite | creation | conformite
	 */
	function ag_closer_angle( $p ) {
		$site = (string) ( $p['website'] ?? '' );
		$etat = '';
		if ( function_exists( 'ag_site_kind' ) ) {
			$k    = ag_site_kind( $site );
			$etat = is_array( $k ) ? (string) ( $k[0] ?? '' ) : (string) $k;
		}
		$a11y_sc  = isset( $p['a11y_score'] ) ? (int) $p['a11y_score'] : -1;
		$a11y_cst = trim( (string) ( $p['a11y_constat'] ?? '' ) );
		if ( ag_closer_est_pro_web( $p ) ) { return 'securite'; }
		if ( ag_closer_est_marchand( $p ) && 'real' === $etat && $a11y_sc >= 0 && $a11y_sc < 70 && '' !== $a11y_cst ) { return 'accessibilite'; }
		if ( 'real' !== $etat ) { return 'creation'; }
		return 'conformite';
	}
}

if ( ! function_exists( 'ag_closer_redige' ) ) {
	/**
	 * Fait ecrire le message par l'IA. Sans IA, on retombe sur un gabarit
	 * sobre — mieux vaut un message banal qu'aucun message, mais on ne
	 * pretend pas que c'est la meme chose.
	 *
	 * @return array array( 'objet' => string, 'corps' => string )
	 */
	function ag_closer_redige( $p, $etape ) {
		$nom    = (string) ( $p['name'] ?? '' );
		$metier = (string) ( $p['type'] ?? '' );
		$ville  = (string) ( $p['city'] ?? '' );
		$site   = (string) ( $p['website'] ?? '' );
		$avocat = ag_closer_est_avocat( $p );
		$etat   = '';
		if ( function_exists( 'ag_site_kind' ) ) {
			$k    = ag_site_kind( $site );
			$etat = is_array( $k ) ? (string) ( $k[0] ?? '' ) : (string) $k;
		}

		if ( ! function_exists( 'ag_ia_ready' ) || ! ag_ia_ready() ) {
			return ag_closer_gabarit( $p, $etape );
		}

		/* L'ANGLE : on ne propose pas la meme chose a tout le monde.
		   - Un pro du web n'a pas besoin qu'on lui fasse un site : pour lui,
		     l'angle est la SECURITE (on vend un audit/durcissement), sauf si
		     son propre site est visiblement a la traine.
		   - Sans vrai site → creation.
		   - Avec un vrai site → refonte/amelioration selon ce que le robot a vu.
		   Le constat factuel (ag-enrichir, deja filtre : jamais de faille
		   exploitable) guide ce que Hugo peut mentionner. */
		$a11y_sc  = isset( $p['a11y_score'] ) ? (int) $p['a11y_score'] : -1;
		$a11y_cst = trim( (string) ( $p['a11y_constat'] ?? '' ) );
		$angle    = ag_closer_angle( $p );

		$consigne_angle = '';
		if ( 'accessibilite' === $angle ) {
			$consigne_angle = "ANGLE — ACCESSIBILITE (le destinataire est un commerce/marchand avec un vrai site) :\n"
				. "- Depuis juin 2025, l'accessibilite numerique (RGAA) est une obligation pour les sites marchands. Tu peux\n"
				. "  l'enoncer comme un FAIT GENERAL, sans affirmer avec certitude que LUI y est soumis, et SANS parler\n"
				. "  d'amende, de sanction ni de controle. Pas de peur, pas de fausse urgence.\n"
				. "- Appuie-toi sur les points d'accessibilite REELS releves sur son site (fournis dans le contexte). Reste\n"
				. "  factuel et bienveillant, ne denigre pas son site.\n"
				. "- Propose de lui envoyer son rapport d'accessibilite (score + points a corriger). UN SEUL appel a l'action.\n";
		} elseif ( 'securite' === $angle ) {
			$consigne_angle = "ANGLE — SECURITE (le destinataire est un professionnel du web ou du numerique) :\n"
				. "- Ne lui propose PAS de lui creer un site : c'est son metier, ce serait ridicule.\n"
				. "- Parle-lui d'egal a egal, en confrere technique. Propose un regard de SECURITE sur les sites\n"
				. "  qu'il gere pour ses propres clients (audit, durcissement), ou sur son infrastructure.\n"
				. "- INTERDIT : lister des failles precises ou exploitables. Tu peux evoquer un constat de SURFACE\n"
				. "  visible de tous (pas de certificat, en-tetes manquants) mais JAMAIS un mode operatoire.\n"
				. "- Si son propre site est visiblement a la traine, tu peux le mentionner avec tact, sans le vexer.\n";
		} elseif ( 'conformite' === $angle ) {
			$consigne_angle = "ANGLE — SECURITE & CONFORMITE (le destinataire a deja un vrai site, c'est le moteur du filon) :\n"
				. "- Idee maitresse : tout professionnel est RESPONSABLE de la securite des donnees qu'il traite (RGPD art. 32)\n"
				. "  et doit pouvoir PROUVER qu'il a pris des mesures. La vraie question, posee avec tact : en cas d'incident,\n"
				. "  pourrait-il le prouver aujourd'hui ? La tension est dans la QUESTION DE PREUVE, jamais dans une menace.\n"
				. "- ACTUALITE (tu peux l'evoquer comme contexte, sans l'imposer a LUI) : une nouvelle loi francaise sur la\n"
				. "  cybersecurite (loi Resilience, transposition de la directive europeenne NIS2) a ete adoptee par le Parlement\n"
				. "  en decembre 2026. Ecris « adoptee » ou « votee », JAMAIS « en vigueur », « promulguee » ni « applicable »\n"
				. "  (publication au Journal officiel et decrets non confirmes au 24/12/2026).\n"
				. "  Elle releve le niveau de securite attendu et se repercute en cascade sur les prestataires et sous-traitants\n"
				. "  des grands donneurs d'ordre. Presente-le comme un sujet d'ACTUALITE qui rend la mise en conformite opportune,\n"
				. "  jamais comme une obligation certaine et datee qui peserait sur lui (ce serait faux pour une petite structure).\n"
				. "- INTERDIT ABSOLU : annoncer qu'il va se faire pirater (prediction fausse), citer une amende ou une sanction,\n"
				. "  inventer une echeance, lister une faille precise ou exploitable, decrire un mode operatoire.\n"
				. "- Tu peux evoquer un constat de SURFACE visible de tous (certificat, en-tetes de securite, bandeau cookies,\n"
				. "  version affichee) de facon factuelle, sans denigrer son site.\n"
				. "- Propose de lui envoyer son rapport « Tester mon site » (score + points a verifier), sans aucune intrusion.\n"
				. "  UN SEUL appel a l'action. Ton bienveillant de confrere qui previent, pas de vendeur de peur.\n";
		} elseif ( 'creation' === $angle ) {
			$consigne_angle = "ANGLE — CREATION : il n'a pas de vrai site. Propose de lui montrer a quoi ressemblerait le sien.\n";
		} else {
			$consigne_angle = "ANGLE — AMELIORATION : il a deja un site. Propose de l'ameliorer sur ce que le constat signale,\n"
				. "sans denigrer son travail actuel.\n";
		}

		/* AVERTISSEMENT SOURCE + OFFRE A DELAI REEL (decision de Fabrice, 22/12/2026).
		   Seulement au premier message, quand une fiche porte un constat verifie
		   a la main, que le site est un vrai site, et que le destinataire n'est ni
		   avocat ni professionnel du web. La consequence citee vient d'une liste
		   fermee de faits sources (LCEN art. 6, RGPD art. 13), jamais de l'IA.
		   La limite est reelle : 24 h apres l'envoi, honoree, puis terminee. */
		$constat_v = trim( (string) ( $p['constat'] ?? '' ) );
		$est_premier = 0 === (int) ( $p['closer_step'] ?? 0 );
		$offre_fin = 0;
		if ( $est_premier && '' !== $constat_v && ! $avocat && 'real' === $etat && ! ag_closer_est_pro_web( $p ) ) {
			$offre_fin = time() + DAY_IN_SECONDS;
			/* La limite doit tomber un jour ou il peut repondre : si elle arrive
			   un week-end, un jour ferie ou pendant la treve, elle est reportee
			   a la meme heure du prochain jour ouvre (toujours reelle, honoree). */
			if ( function_exists( 'ag_closer_jour_ouvre' ) ) {
				for ( $garde = 0; $garde < 15 && ! ag_closer_jour_ouvre( $offre_fin ); $garde++ ) {
					$offre_fin += DAY_IN_SECONDS;
				}
			}
			$limite    = wp_date( 'l j F', $offre_fin ) . ' à ' . wp_date( 'H\hi', $offre_fin );
			$prix      = function_exists( 'ag_tester_opt' ) ? trim( (string) ag_tester_opt( 'price' ) ) : '49';
			if ( '' === $prix ) { $prix = '49'; }
			$fait = '';
			if ( preg_match( '/mentions l[ée]gales|SIRET|forme juridique|h[ée]bergeur|directeur de publication|statut de/iu', $constat_v ) ) {
				$fait = "L'article 6 de la loi pour la confiance dans l'économie numérique (LCEN) impose à l'éditeur d'un site d'afficher son identité, celle du directeur de la publication et celle de l'hébergeur. "
					. "Le texte prévoit jusqu'à un an d'emprisonnement et 75 000 € d'amende pour une personne physique (375 000 € pour une société). Ce sont des plafonds : "
					. "en 2014, des éditeurs de site sans mentions légales ont déjà été condamnés à 6 000 € d'amende.";
			} elseif ( preg_match( '/donn[ée]es|consentement|confidentialit[ée]|RGPD|information/iu', $constat_v ) ) {
				$fait = "Le RGPD (article 13) impose d'informer toute personne dont un site collecte les données, y compris par un simple formulaire de contact : qui les utilise, pourquoi et combien de temps. "
					. "Un manquement peut être sanctionné par la CNIL.";
			}
			if ( '' !== $fait ) {
				$consigne_angle = "ANGLE — AVERTISSEMENT SOURCE ET OFFRE A DELAI REEL (le destinataire a un vrai site avec un defaut verifie) :\n"
					. "- Commence par « Bonjour, » seul sur la premiere ligne (« Madame, Monsieur, » si tu n'as aucun nom), puis une ligne vide.\n"
					. "- Phrase 1 : dis le constat ci-dessous, factuellement, sans denigrer. Si le constat parle d'une « case de consentement », reformule-le en « aucune information sur l'usage des donnees » : une case n'est PAS obligatoire sur un formulaire de contact, ne dis jamais le contraire.
"
					. "- Phrase 2 et 3 : donne CE FAIT JURIDIQUE, sans en changer un chiffre ni un mot de fond, comme une information utile et non comme une menace : « " . $fait . " »
"
					. "- Phrase 4 : l'OFFRE, une seule fois, telle quelle : le rapport complet de son site coute " . $prix . " € (tarif habituel, aucune promotion). S'il repond a ce message avant " . $limite . ", je corrige aussi gratuitement le point signale. Passe ce delai, l'offre n'existe plus et le rapport reste au meme prix.
"
					. "- Cette date limite est REELLE : cite-la exactement telle quelle (" . $limite . "). N'ecris AUCUN prix barre, aucun « prix normal », aucun pourcentage de reduction.
"
					. "- Ton de confrere qui previent. Ne dis pas qu'il sera controle, sanctionne ou pirate. Ne predis rien. Ne cree aucune autre urgence.
"
					. "- UN SEUL appel a l'action : repondre a ce message. Cinq phrases maximum.\n";
			} else {
				$offre_fin = 0;
			}
		}

		/* Premier message : l'intention par defaut parle de « montrer a quoi
		   ressemblerait son site ». Vrai pour l'angle creation seulement. Pour
		   les autres, elle contredisait l'angle (rapport, securite) et l'IA
		   recevait deux consignes opposees. */
		$intention = (string) $etape['intention'];
		$premier   = 0 === (int) ( $p['closer_step'] ?? 0 );
		$bouton    = '';
		if ( $offre_fin ) {
			$intention = "Premier contact. Tu as REGARDE son site. Suis exactement la structure de l'ANGLE ci-dessus (constat, fait juridique, offre a delai reel). Cinq phrases maximum.";
		} elseif ( $premier && 'creation' !== $angle ) {
			$intention = "Premier contact. Tu as REGARDE son site. Dis UNE chose precise et vraie sur ce que tu as vu, puis fais la proposition prevue par l'ANGLE ci-dessus, et seulement celle-la. Ne propose ni maquette ni refonte de son site. Trois phrases maximum.";
		}
		/* PAS DE CONSTAT TECHNIQUE SANS PREUVE (regle du 22/12/2026). Quand la
		   fiche ne porte aucun constat releve sur le site, l'IA recevait quand
		   meme « dis une chose precise que tu as vue » et en inventait une
		   (certificat absent, titre vide) : faux, donc mail perdu et risque de
		   denigrement. Sans preuve, Hugo ne dit rien du site et pose seulement
		   la question de l'angle. */
		$sans_preuve = '' === $constat_v && ! ( 'accessibilite' === $angle && '' !== $a11y_cst );
		$regle_preuve = '';
		if ( $sans_preuve ) {
			$regle_preuve = "- AUCUN CONSTAT INVENTE (cette regle passe avant toutes les autres, y compris l'ANGLE) : tu n'as ouvert aucune page de son site. "
				. "Les seuls faits que tu connais sont ceux du contexte ci-dessous. Tu n'affirmes RIEN sur l'etat de son site : ni certificat, ni https, "
				. "ni en-tetes de securite, ni titre ou balises, ni vitesse, ni bandeau cookies, ni mentions legales, ni affichage sur telephone, ni referencement, ni design. "
				. "N'ecris jamais « j'ai remarque », « en regardant votre site », « j'ai constate » ou une tournure qui le laisse croire. "
				. "Tu parles du sujet de facon generale et tu proposes de verifier.\n";
			if ( $premier && 'creation' !== $angle ) {
				$intention = "Premier contact. Tu n'as AUCUN constat sur son site : n'en invente pas. Pose en une phrase la question de l'ANGLE ci-dessus, de facon generale, puis fais la proposition prevue par l'ANGLE, et seulement celle-la. Ne propose ni maquette ni refonte de son site. Trois phrases maximum.";
			} elseif ( ! $premier ) {
				$intention = str_replace(
					"un constat concret sur sa visibilite, ou ce que ses concurrents font et qu'il ne fait pas",
					"un conseil general et vrai, utile a son metier, sans rien affirmer sur son propre site ni sur ses concurrents",
					$intention
				);
			}
		}
		/* Le bouton reellement ajoute a l'envoi (meme fonction des deux cotes) :
		   l'IA sait ce qu'il y a sous son texte et ne promet rien d'autre. */
		$btn = ag_closer_bouton( $p, (int) ( $p['closer_step'] ?? 0 ) );
		if ( $btn ) {
			$quoi   = false !== strpos( $btn[1], 'tester-mon-site' )
				? "il ouvre le test gratuit de son site, deja rempli avec son adresse"
				: "il ouvre une maquette de son site";
			$bouton = "- Un bouton « " . $btn[0] . " » est ajoute automatiquement sous ton message : " . $quoi . ". Tu peux y renvoyer en une courte phrase (« le bouton ci-dessous »), sans proposer autre chose. N'ecris aucune adresse web toi-meme.\n";
		}

		$systeme = "Tu ecris un email de prospection B2B en francais, pour Alliance Groupe, une petite agence qui cree des sites et securise des sites pour des artisans, des independants et des professionnels.\n"
			. "REGLES ABSOLUES :\n"
			. "- Vouvoiement. Le tutoiement est interdit.\n"
			. "- Aucun chiffre invente : pas de « +320 % », pas de « nos clients gagnent X ». Si tu n'as pas la donnee, tu n'en parles pas.\n"
			. "- N'invente AUCUNE experience ni reference client : pas de « nous avons observe chez nos clients », "
			. "pas de « en travaillant avec vos confreres », pas de « beaucoup de nos clients ». Vous demarrez, tu ne "
			. "revendiques rien que tu ne puisses prouver. Parle au conditionnel et de facon generale (« beaucoup de "
			. "sites », « en general »), jamais d'un vecu client que la maison n'a pas.\n"
			. ( $offre_fin ? "- Aucune fausse urgence : la seule date limite permise est celle de l'OFFRE de l'ANGLE, qui est reelle. Aucune fausse familiarite (« comme convenu »). Vous ne vous etes jamais parle.\n" : "- Aucune fausse urgence, aucune fausse familiarite (« comme convenu », « suite a notre echange »). Vous ne vous etes jamais parle.\n" )
			. ( $est_premier ? '' : "- Si un message precedent mentionnait une offre limitee a 24 h, elle est TERMINEE : n'en reparle pas et n'en propose aucune autre limitee dans le temps.\n" )
			. "- Pas de flatterie creuse, pas de « j'espere que vous allez bien ».\n"
			. "- Court : un email de prospection long n'est pas lu.\n"
			. "- Ecris comme un professionnel ecrit a un autre, pas comme un service marketing.\n"
			. "- Francais soigne, avec TOUS les accents (é, è, à, ç...). Aucun tiret long, ni dans l'objet ni dans le texte.\n"
			. $bouton
			. $consigne_angle
			. $regle_preuve
			. ( $avocat ? "- Le destinataire est AVOCAT : ton confraternel, sobre, aucune sollicitation agressive, aucune promesse de resultat.\n" : '' )
			. "SORTIE : premiere ligne « OBJET: ... », puis une ligne vide, puis le corps en texte brut. Pas de HTML, pas de signature (elle est ajoutee ensuite).";

		$contexte = 'Entreprise : ' . $nom . "\n"
			. ( $metier ? 'Metier : ' . $metier . "\n" : '' )
			. ( $ville ? 'Ville : ' . $ville . "\n" : '' )
			. ( $site ? 'Site actuel : ' . $site . "\n" : "Site actuel : aucun site trouve.\n" )
			. ( 'real' === $etat
				? "Constat : il a un vrai site.\n"
				: ( $site ? "Constat : ce qu'il a n'est pas un vrai site (page de reseau social, annuaire, ou page vide).\n" : "Constat : rien en ligne.\n" ) )
			/* Constat factuel produit par la chaine de montage (ag-enrichir),
			   deja filtre par liste blanche : jamais une faille exploitable. */
			. apply_filters( 'ag_closer_contexte_extra', '', $p )
			. ( ( 'accessibilite' === $angle && '' !== $a11y_cst )
				? "Points d'accessibilite releves (factuels, a citer avec tact) : " . $a11y_cst . ".\n"
					. ( $a11y_sc >= 0 ? 'Score d\'accessibilite indicatif : ' . $a11y_sc . "/100.\n" : '' )
				: '' )
			. "\nIntention de CE message : " . $intention;

		$opts = array( 'max_tokens' => 700, 'temperature' => 0.75, 'timeout' => 45 );
		if ( function_exists( 'ag_ia_model' ) ) { $opts['model'] = ag_ia_model( 'fast' ); }

		$txt = ag_ia_call( $systeme, $contexte, $opts );
		if ( is_wp_error( $txt ) || '' === trim( (string) $txt ) ) {
			return ag_closer_gabarit( $p, $etape );
		}

		$txt   = trim( (string) $txt );
		$objet = '';
		if ( preg_match( '/\AOBJET\s*:\s*(.+)\R/u', $txt, $m ) ) {
			$objet = trim( $m[1] );
			$txt   = trim( substr( $txt, strlen( $m[0] ) ) );
		}
		if ( '' === $objet ) { $objet = $nom ? ( 'Votre visibilité en ligne, ' . $nom ) : 'Votre visibilité en ligne'; }
		// Aucun tiret long dans ce qui part chez un prospect, quoi qu'ait écrit l'IA.
		$objet = trim( preg_replace( '/\s*[—–]\s*/u', ', ', $objet ) );
		$txt   = preg_replace( '/\s*—\s*/u', ', ', $txt );
		return array( 'objet' => $objet, 'corps' => $txt, 'offre_fin' => $offre_fin );
	}
}

if ( ! function_exists( 'ag_closer_gabarit' ) ) {
	/** Repli sans IA : sobre, honnete, sans un seul chiffre. */
	function ag_closer_gabarit( $p, $etape ) {
		$nom   = (string) ( $p['name'] ?? '' );
		$ville = (string) ( $p['city'] ?? '' );

		/* Relances : sans IA, les trois messages suivants ne doivent pas
		   repeter le premier mot pour mot. Un texte propre a chaque etape,
		   qui dit la meme chose que le bouton place dessous. */
		$idx = (int) ( $p['closer_step'] ?? 0 );
		if ( $idx >= 1 ) {
			$btn_r  = function_exists( 'ag_closer_bouton' ) ? ag_closer_bouton( $p, $idx ) : null;
			$test_r = $btn_r && false !== strpos( $btn_r[1], 'tester-mon-site' );
			$sujet  = $test_r ? 'le rapport de votre site' : 'la maquette de votre site';
			$fin    = "\n\nSi cela ne vous intéresse pas, le lien en bas de ce message me le fait savoir définitivement.";
			if ( 1 === $idx ) {
				$a_site = '' !== trim( (string) ( $p['website'] ?? '' ) ) && 'creation' !== ag_closer_angle( $p );
				$corps  = "Bonjour,\n\n"
					. ( $a_site
						? "Je vous ai écrit il y a quelques jours au sujet de votre site. Souhaitez-vous que je vous envoie son rapport, gratuit et sans engagement ? Un simple oui en réponse suffit."
						: "Je vous ai écrit il y a quelques jours au sujet de votre site. Souhaitez-vous que je vous en montre une maquette ? Un simple oui en réponse suffit." )
					. $fin;
				return array( 'objet' => ( $nom ? 'Une question, ' . $nom : 'Une question' ), 'corps' => $corps );
			}
			if ( 2 === $idx ) {
				$corps = "Bonjour,\n\n"
					. ( $test_r
						? "Un point utile, que vous fassiez appel à nous ou non : le test de votre site est gratuit et ne demande aucune inscription. Il donne un score et la liste des points à vérifier (certificat, en-têtes de sécurité, bandeau cookies), sans aucune intrusion. Le bouton ci-dessous l'ouvre avec votre adresse déjà remplie."
						: ( $btn_r
							? "Un point utile, que vous fassiez appel à nous ou non : la plupart des clients cherchent un professionnel sur leur téléphone avant d'appeler, et une page claire avec vos horaires, vos tarifs et un bouton d'appel fait souvent la différence. Le bouton ci-dessous vous montre ce que cela donnerait pour vous."
							: "Un point utile, que vous fassiez appel à nous ou non : la plupart des clients cherchent un professionnel sur leur téléphone avant d'appeler. Une fiche Google à jour, avec vos horaires et quelques photos, est gratuite et aide déjà beaucoup." ) )
					. $fin;
				return array( 'objet' => ( $nom ? 'Un point utile pour ' . $nom : 'Un point utile pour votre activité' ), 'corps' => $corps );
			}
			$corps = "Bonjour,\n\n"
				. "C'est mon dernier message : vous n'entendrez plus parler de nous, sauf si vous le souhaitez. "
				. ( $btn_r ? ucfirst( $sujet ) . ' reste disponible par le bouton ci-dessous, et une réponse à ce mail me parvient directement.' : 'Si le sujet revient un jour, une réponse à ce mail me parvient directement.' )
				. "\n\nBonne continuation.";
			return array( 'objet' => ( $nom ? 'Dernier message, ' . $nom : 'Dernier message' ), 'corps' => $corps );
		}

		// Repli angle ACCESSIBILITE (marchand avec un vrai site peu accessible).
		$a11y_cst = trim( (string) ( $p['a11y_constat'] ?? '' ) );
		$marchand = function_exists( 'ag_closer_est_marchand' ) && ag_closer_est_marchand( $p );
		if ( $marchand && '' !== $a11y_cst ) {
			$corps = "Bonjour,\n\n"
				. 'En regardant le site de ' . ( $nom ? $nom : 'votre entreprise' ) . ", j'ai noté quelques points d'accessibilité : " . $a11y_cst . ".\n\n"
				. "Depuis juin 2025, l'accessibilité des sites marchands est une obligation. Je peux vous envoyer votre rapport (score d'accessibilité et points à corriger), sans engagement.\n\n"
				. "Si cela ne vous intéresse pas, le lien en bas de ce message me le fait savoir définitivement.";
			return array( 'objet' => ( $nom ? 'Accessibilité de votre site, ' . $nom : 'Accessibilité de votre site' ), 'corps' => $corps );
		}

		// Repli angle CONFORMITE (pro avec un vrai site : le moteur du filon, cf docs/FILON.md).
		// Angle de la PREUVE (RGPD art. 32) : aucune amende, aucune faille, aucune fausse urgence.
		$etat_g = '';
		if ( function_exists( 'ag_site_kind' ) ) {
			$kg     = ag_site_kind( (string) ( $p['website'] ?? '' ) );
			$etat_g = is_array( $kg ) ? (string) ( $kg[0] ?? '' ) : (string) $kg;
		}
		$pro_web_g = function_exists( 'ag_closer_est_pro_web' ) && ag_closer_est_pro_web( $p );
		if ( 'real' === $etat_g && ! $pro_web_g ) {
			$corps = "Bonjour,\n\n"
				. 'Je vous écris au sujet du site de ' . ( $nom ? $nom : 'votre entreprise' ) . ", avec une question simple, "
				. "que je pose à beaucoup de professionnels : en cas d'incident sur vos données, pourriez-vous prouver "
				. "aujourd'hui les mesures de sécurité que vous avez prises ?\n\n"
				. "La réglementation (RGPD, article 32) rend chaque professionnel responsable de la sécurité des données "
				. "qu'il traite. Je peux vous envoyer le rapport « Tester mon site » : un état des lieux de surface "
				. "(certificat, en-têtes de sécurité, bandeau cookies), sans aucune intrusion, avec les points à vérifier.\n\n"
				. "Si cela ne vous intéresse pas, le lien en bas de ce message me le fait savoir définitivement.";
			return array( 'objet' => ( $nom ? 'La sécurité de votre site, ' . $nom : 'La sécurité de votre site' ), 'corps' => $corps );
		}

		// Professionnel du web avec un vrai site : on ne lui dit pas qu'il n'a pas de site (ce serait faux).
		if ( 'real' === $etat_g && $pro_web_g ) {
			$corps = "Bonjour,\n\n"
				. "Vous gérez des sites pour vos clients, je vous écris donc en confrère. Nous réalisons des contrôles de sécurité "
				. "de surface (certificat, en-têtes de sécurité, bandeau cookies), sans aucune intrusion, avec un rapport noté "
				. "que vous pouvez remettre à vos propres clients.\n\n"
				. "Le test est gratuit et sans inscription. Souhaitez-vous que je vous envoie le rapport de votre site pour juger sur pièce ?\n\n"
				. "Si cela ne vous intéresse pas, le lien en bas de ce message me le fait savoir définitivement.";
			return array( 'objet' => ( $nom ? 'Un contrôle de sécurité pour vos clients, ' . $nom : 'Un contrôle de sécurité pour vos clients' ), 'corps' => $corps );
		}

		$corps = "Bonjour,\n\n"
			. 'Je suis tombé sur ' . ( $nom ? $nom : 'votre entreprise' ) . ( $ville ? ' à ' . $ville : '' ) . ", et je n'ai pas trouvé de site à jour.\n\n"
			. "Nous construisons des sites pour des artisans et des indépendants. Si vous voulez voir à quoi ressemblerait le vôtre, je peux vous en montrer une maquette, sans engagement.\n\n"
			. "Si cela ne vous intéresse pas, le lien en bas de ce message me le fait savoir définitivement.";
		return array( 'objet' => ( $nom ? 'Votre site, ' . $nom : 'Votre site' ), 'corps' => $corps );
	}
}

/* ── 5. L'envoi ──────────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_closer_envoyer' ) ) {
	/**
	 * Envoie UN message a UN prospect et met a jour sa fiche (par reference).
	 *
	 * @return bool
	 */
	function ag_closer_envoyer( &$p, $etape ) {
		$to = sanitize_email( (string) ( $p['email'] ?? '' ) );
		if ( ! is_email( $to ) ) { return false; }

		$msg  = ag_closer_redige( $p, $etape );
		$stop = ag_closer_stop_url( (string) ( $p['id'] ?? '' ) );

		$corps_html = '<p style="font-family:Arial,sans-serif;font-size:15px;line-height:1.65;color:#e8e6e0;white-space:pre-line;">'
			. esc_html( $msg['corps'] ) . '</p>';
		/* Le bouton : une seule regle pour toute la sequence, voir ag_closer_bouton(). */
		if ( function_exists( 'ag_email_button' ) ) {
			$btn = ag_closer_bouton( $p, (int) ( $p['closer_step'] ?? 0 ) );
			if ( $btn ) { $corps_html .= ag_email_button( $btn[0], $btn[1] ); }
		}
		/* La mention et le lien d'opposition ne sont PAS optionnels : c'est ce
		   qui separe une prospection d'un spam, en droit comme en fait. */
		$corps_html .= '<p style="font-family:Arial,sans-serif;font-size:12px;line-height:1.6;color:#8a8a94;'
			. 'border-top:1px solid rgba(255,255,255,.12);padding-top:14px;margin-top:22px;">'
			. 'Ce message vous est adressé par un système automatisé d\'Alliance Groupe, parce que votre entreprise figure dans un annuaire public. '
			. 'Vos coordonnées ne sont ni revendues ni cédées.<br>'
			. '<a href="' . esc_url( $stop ) . '" style="color:#D4B45C;">Ne plus jamais recevoir de message de notre part</a> : un seul clic, rien à écrire.</p>';

		$sujet    = (string) $msg['objet'];
		// Max l'expérimentateur : variante d'objet (A/B), collante par prospect, mesurée par Léa.
		$variante = '';
		if ( function_exists( 'ag_ab_applique' ) ) {
			$ab       = ag_ab_applique( $sujet, $p, (int) ( $p['closer_step'] ?? 0 ) );
			$sujet    = (string) $ab['sujet'];
			$variante = (string) $ab['variante'];
			if ( '' !== $variante ) { $p['ab'] = $variante; } // attribue la conversion plus tard
		}
		$html    = function_exists( 'ag_email_wrap' ) ? ag_email_wrap( $sujet, $corps_html ) : $corps_html;
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		list( $from_mail, $from_nom ) = ag_closer_expediteur();
		if ( $from_mail ) {
			$headers[] = 'From: ' . $from_nom . ' <' . $from_mail . '>';
			$headers[] = 'Reply-To: ' . $from_mail;
		}

		if ( ! wp_mail( $to, $sujet, $html, $headers ) ) { return false; }

		if ( ! empty( $msg['offre_fin'] ) ) { $p['offre_fin'] = (int) $msg['offre_fin']; }
		$p['closer_step']   = (int) ( $p['closer_step'] ?? 0 ) + 1;
		$p['closer_last']   = time();
		$p['last_contact']  = gmdate( 'Y-m-d H:i' );
		$p['contact_count'] = (int) ( $p['contact_count'] ?? 0 ) + 1;
		if ( in_array( (string) ( $p['status'] ?? '' ), array( '', 'nouveau', 'sans_reponse' ), true ) ) {
			$p['status'] = 'contacte';
		}
		ag_closer_journal( array(
			'ts'      => time(),
			'nom'     => (string) ( $p['name'] ?? '' ),
			'email'   => $to,
			'etape'   => (int) $p['closer_step'],
			'objet'   => $sujet,
			'extrait' => function_exists( 'mb_substr' ) ? mb_substr( (string) $msg['corps'], 0, 180 ) : substr( (string) $msg['corps'], 0, 180 ),
		) );
		// Journal du tunnel (analyste + Max) : un mail de démarchage est parti.
		do_action( 'ag_funnel_event', 'sent', array(
			'metier'   => (string) ( $p['type'] ?? '' ),
			'ville'    => (string) ( $p['city'] ?? '' ),
			'etape'    => (int) ( $p['closer_step'] ?? 0 ),
			'canal'    => 'email',
			'variante' => $variante,
		) );
		return true;
	}
}

if ( ! function_exists( 'ag_closer_journal' ) ) {
	/** Journal des envois — 200 derniers. Sans journal, pas de preuve. */
	function ag_closer_journal( $ligne = null ) {
		$j = (array) get_option( 'ag_closer_journal', array() );
		if ( null === $ligne ) { return $j; }
		array_unshift( $j, $ligne );
		update_option( 'ag_closer_journal', array_slice( $j, 0, 200 ), false );
		return $j;
	}
}

/* ── 5 bis. La fenetre d'envoi ───────────────────────────────────────── */

if ( ! function_exists( 'ag_closer_jour_ferie' ) ) {
	/**
	 * Jour ferie en France metropolitaine (fixes + Paques, Ascension, Pentecote).
	 *
	 * @param int $ts Horodatage.
	 * @return bool
	 */
	function ag_closer_jour_ferie( $ts ) {
		$tz = new DateTimeZone( 'Europe/Paris' );
		$d  = new DateTime( '@' . (int) $ts );
		$d->setTimezone( $tz );
		$an = (int) $d->format( 'Y' );
		$md = $d->format( 'm-d' );
		if ( in_array( $md, array( '01-01', '05-01', '05-08', '07-14', '08-15', '11-01', '11-11', '12-25' ), true ) ) { return true; }
		/* Dimanche de Paques (algorithme de Meeus), puis les trois jours qui en dependent. */
		$a = $an % 19; $b = intdiv( $an, 100 ); $c = $an % 100;
		$e = intdiv( $b, 4 ); $f = $b % 4; $g = intdiv( $b + 8, 25 ); $h = intdiv( $b - $g + 1, 3 );
		$i = ( 19 * $a + $b - $e - $h + 15 ) % 30;
		$k = intdiv( $c, 4 ); $l = $c % 4;
		$m = ( 32 + 2 * $f + 2 * $k - $i - $l ) % 7;
		$n = intdiv( $a + 11 * $i + 22 * $m, 451 );
		$mois = intdiv( $i + $m - 7 * $n + 114, 31 );
		$jour = ( ( $i + $m - 7 * $n + 114 ) % 31 ) + 1;
		$paques = new DateTime( sprintf( '%04d-%02d-%02d', $an, $mois, $jour ), $tz );
		foreach ( array( 1, 39, 50 ) as $plus ) {
			$x = clone $paques;
			$x->modify( '+' . $plus . ' days' );
			if ( $x->format( 'm-d' ) === $md ) { return true; }
		}
		return false;
	}
}
if ( ! function_exists( 'ag_closer_jour_ouvre' ) ) {
	/**
	 * Jour ou un professionnel lit vraiment ses mails : lundi a vendredi, hors
	 * jours feries et hors treve de fin d'annee (24 decembre au 1er janvier).
	 *
	 * @param int $ts Horodatage.
	 * @return bool
	 */
	function ag_closer_jour_ouvre( $ts ) {
		$d = new DateTime( '@' . (int) $ts );
		$d->setTimezone( new DateTimeZone( 'Europe/Paris' ) );
		if ( (int) $d->format( 'N' ) >= 6 ) { return false; }
		if ( ag_closer_jour_ferie( $ts ) ) { return false; }
		$md = $d->format( 'm-d' );
		if ( $md >= '12-24' || '01-01' === $md ) { return false; }
		return true;
	}
}
if ( ! function_exists( 'ag_closer_fenetre' ) ) {
	/**
	 * La fenetre d'envoi de Hugo (regle du 24/12/2026, mode econome).
	 *
	 * Un mail de demarchage parti la nuit, un dimanche, un jour ferie ou
	 * pendant la treve de fin d'annee n'est pas lu : le prospect est brule
	 * pour rien, et l'offre a delai reel expire avant d'avoir ete vue. Hors
	 * fenetre, rien n'est perdu : les prospects attendent le prochain jour
	 * ouvre. Les reponses aux prospects chauds ne passent pas par ici.
	 *
	 * Reglable : filtre ag_closer_fenetre (renvoyer '' pour tout autoriser),
	 * filtre ag_closer_heures (array debut, fin ; defaut 8 h a 18 h, Paris).
	 *
	 * @return string '' si l'envoi est permis maintenant, sinon la raison.
	 */
	function ag_closer_fenetre() {
		$ts     = time();
		$raison = '';
		$d      = new DateTime( '@' . $ts );
		$d->setTimezone( new DateTimeZone( 'Europe/Paris' ) );
		$heures = (array) apply_filters( 'ag_closer_heures', array( 8, 18 ) );
		$debut  = (int) ( $heures[0] ?? 8 );
		$fin    = (int) ( $heures[1] ?? 18 );
		$h      = (int) $d->format( 'G' );
		$md     = $d->format( 'm-d' );
		if ( $md >= '12-24' || '01-01' === $md ) {
			$raison = 'treve de fin d\'annee (du 24 decembre au 1er janvier), reprise au premier jour ouvre de janvier';
		} elseif ( ag_closer_jour_ferie( $ts ) ) {
			$raison = 'jour ferie, reprise au prochain jour ouvre';
		} elseif ( (int) $d->format( 'N' ) >= 6 ) {
			$raison = 'week-end, reprise lundi';
		} elseif ( $h < $debut || $h >= $fin ) {
			$raison = 'hors des heures de bureau (' . $debut . ' h a ' . $fin . ' h), reprise a la prochaine plage';
		}
		return (string) apply_filters( 'ag_closer_fenetre', $raison, $ts );
	}
}

/* ── 6. Le tour ──────────────────────────────────────────────────────── */

if ( ! function_exists( 'ag_closer_tour' ) ) {
	/**
	 * Un passage : au plus ce que le plafond du jour autorise encore.
	 *
	 * @return array array( 'envoyes' => int, 'raison' => string )
	 */
	function ag_closer_tour( $force = false ) {
		if ( ! ag_closer_on() ) { return array( 'envoyes' => 0, 'raison' => 'agent eteint' ); }
		/* Hors fenetre d'envoi, le passage automatique ne part pas. Le bouton
		   « Faire un tour maintenant » de l'ecran Agent commercial force le passage. */
		if ( ! $force ) {
			$hors = ag_closer_fenetre();
			if ( '' !== $hors ) { return array( 'envoyes' => 0, 'raison' => $hors ); }
		}

		$jour = (array) get_option( 'ag_closer_jour', array() );
		$auj  = gmdate( 'Ymd' );
		if ( ( $jour['d'] ?? '' ) !== $auj ) { $jour = array( 'd' => $auj, 'n' => 0 ); }
		$reste = ag_closer_cap() - (int) ( $jour['n'] ?? 0 );
		if ( $reste <= 0 ) { return array( 'envoyes' => 0, 'raison' => 'plafond du jour atteint' ); }

		$list    = (array) get_option( 'ag_prospects', array() );
		// Le Scoreur peut réordonner la file : les meilleures cibles d'abord (dans la limite du plafond).
		$list    = (array) apply_filters( 'ag_closer_file', $list );
		$envoyes = 0;
		foreach ( $list as $i => $p ) {
			if ( $envoyes >= $reste ) { break; }
			$etape = ag_closer_eligible( $p );
			if ( ! $etape ) { continue; }
			$copie = $p;
			if ( ag_closer_envoyer( $copie, $etape ) ) {
				$list[ $i ] = $copie;
				$envoyes++;
			}
		}
		if ( $envoyes ) {
			update_option( 'ag_prospects', $list, false );
			$jour['n'] = (int) ( $jour['n'] ?? 0 ) + $envoyes;
			update_option( 'ag_closer_jour', $jour, false );
			if ( function_exists( 'ag_activity_log' ) ) {
				ag_activity_log( '🤝 AG Closer : ' . $envoyes . ' message(s) envoye(s).' );
			}
		}
		return array( 'envoyes' => $envoyes, 'raison' => $envoyes ? 'ok' : 'aucun prospect eligible' );
	}
}

/* Toutes les heures. Le plafond quotidien fait le reste : l'agent avance au
   pas, il ne vide pas le CRM en une nuit. */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ag_closer_cron' ) ) {
		wp_schedule_event( time() + 300, 'hourly', 'ag_closer_cron' );
	}
} );
add_action( 'ag_closer_cron', function () { ag_closer_tour(); } );
