<?php
/**
 * ag-devis-instant.php : devis instantané (voix ou texte).
 *
 * Le visiteur décrit son projet et reçoit tout de suite un devis : le pack
 * adapté, son prix, son délai, les postes. Il peut commander le pack ou
 * recevoir le devis par email et être rappelé.
 *
 * Règle : les prix, les délais et les liens de paiement viennent de
 * ag_sites_express_packs() (inc/ag-offres.php), jamais du modèle. Le modèle
 * choisit seulement le pack et rédige les postes. Ainsi le devis dit la même
 * chose que la page /sites-express.
 *
 * Réutilise ag-ia.php, le CRM et ag_push. Anti-abus : quota par IP et par
 * heure, champ piège. Pas de jeton bloquant (une page restée ouverte ou mise
 * en cache ne doit jamais faire perdre une demande).
 *
 * Page : /devis-instant (auto-créée). Shortcode : [ag_devis_instant].
 *
 * @package Alliance_Groupe
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'AG_DEVIS_MAX_HEURE' ) ) { define( 'AG_DEVIS_MAX_HEURE', 5 ); }

/** Empreinte du visiteur pour les quotas. */
function ag_devis_ip_key() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? md5( (string) $_SERVER['REMOTE_ADDR'] ) : 'anon';
}

/** Quota par IP / heure. $type : 'rl' (devis) ou 'ld' (envoi des coordonnées). */
function ag_devis_rate_hit( $type = 'rl', $max = AG_DEVIS_MAX_HEURE ) {
	$k = 'ag_devis_' . $type . '_' . ag_devis_ip_key();
	$n = (int) get_transient( $k );
	if ( $n >= $max ) { return true; }
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return false;
}

/** Les packs réellement vendus (source unique : inc/ag-offres.php). */
function ag_devis_packs() {
	if ( function_exists( 'ag_sites_express_packs' ) ) {
		$p = ag_sites_express_packs();
		if ( is_array( $p ) && $p ) { return $p; }
	}
	return array();
}

/** Texte propre : pas de tiret long, pas d'émoji, longueur bornée. */
function ag_devis_clean( $s, $max = 300 ) {
	$s = wp_strip_all_tags( (string) $s );
	$s = str_replace( array( ' — ', '—', ' – ' ), array( ', ', ', ', ', ' ), $s );
	$s = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $s );
	$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	$s = str_replace( ' ,', ',', $s );
	return mb_substr( $s, 0, $max );
}

/* ── AJAX : génère le devis ──────────────────────────────────────────────── */
function ag_devis_generate() {
	if ( ! empty( $_POST['site_web'] ) ) {
		wp_send_json_error( array( 'msg' => 'Demande refusée.' ) );
	}
	if ( ! ag_ia_ready() ) {
		wp_send_json_error( array( 'msg' => 'Le devis en ligne est indisponible pour le moment. Appelez le 07 44 82 95 16, nous vous chiffrons votre projet de vive voix.' ) );
	}
	$besoin = sanitize_textarea_field( wp_unslash( $_POST['besoin'] ?? '' ) );
	$besoin = mb_substr( trim( $besoin ), 0, 1500 );
	if ( mb_strlen( $besoin ) < 8 ) {
		wp_send_json_error( array( 'msg' => 'Décrivez votre projet en quelques mots.' ) );
	}
	if ( ag_devis_rate_hit( 'rl' ) ) {
		wp_send_json_error( array( 'msg' => 'Vous avez déjà demandé plusieurs devis. Réessayez dans une heure, ou appelez le 07 44 82 95 16.' ) );
	}

	$packs = ag_devis_packs();
	$cles  = array_keys( $packs );
	$liste = '';
	foreach ( $packs as $k => $p ) {
		$liste .= '- ' . $k . ' : ' . $p['nom'] . ', ' . $p['prix'] . ' prix fixe, ' . mb_strtolower( $p['delai'] ) . '. Contient : ' . implode( ' ; ', (array) $p['feats'] ) . ".\n";
	}

	$system = "Tu es chiffreur chez Alliance Groupe, agence web à Nantes. À partir de la description d'un projet, tu choisis LE pack qui convient et tu détailles ce qu'il couvre pour ce client. "
		. "Nos packs Site Express, à prix fixe :\n" . $liste
		. "Choisis le plus petit pack qui couvre vraiment le besoin. Vente en ligne de produits = boutique. Si le projet dépasse clairement ces packs (application, espace membres, plateforme, plus de 30 produits, développement spécifique), réponds « sur-mesure » et donne une fourchette honnête entre 1 500 et 6 000 €. "
		. "Pour un pack, ne donne ni prix ni délai : ils sont fixes et ajoutés ensuite. Liste 3 à 5 postes concrets, tirés du contenu du pack et adaptés au métier du client. "
		. "Écris un mot de deux phrases au plus. Vouvoie toujours le client. N'utilise aucun émoji et aucun tiret long. Français simple et professionnel, sans promesse de résultat chiffré.";

	$schema = array(
		'type' => 'object', 'additionalProperties' => false,
		'required' => array( 'pack', 'postes', 'mot' ),
		'properties' => array(
			'pack'     => array( 'type' => 'string', 'enum' => array_merge( $cles, array( 'sur-mesure' ) ) ),
			'prix_min' => array( 'type' => 'integer', 'description' => 'Uniquement pour sur-mesure.' ),
			'prix_max' => array( 'type' => 'integer', 'description' => 'Uniquement pour sur-mesure.' ),
			'postes'   => array( 'type' => 'array', 'items' => array(
				'type' => 'object', 'additionalProperties' => false,
				'required' => array( 'poste', 'detail' ),
				'properties' => array( 'poste' => array( 'type' => 'string' ), 'detail' => array( 'type' => 'string' ) ),
			) ),
			'mot'      => array( 'type' => 'string' ),
		),
	);

	$out = ag_ia_json( $system, 'Projet du client : ' . $besoin, $schema, array( 'model' => ag_ia_model( 'fast' ), 'max_tokens' => 1200, 'timeout' => 60 ) );
	if ( is_wp_error( $out ) || ! is_array( $out ) ) {
		wp_send_json_error( array( 'msg' => 'Le chiffrage n\'a pas abouti. Réessayez dans un instant, ou appelez le 07 44 82 95 16.' ) );
	}

	// Le prix, le délai et le lien viennent de la maison, pas du modèle.
	$cle = isset( $out['pack'] ) ? sanitize_key( $out['pack'] ) : '';
	$dev = array( 'besoin' => $besoin, 'postes' => array() );
	if ( isset( $packs[ $cle ] ) ) {
		$p            = $packs[ $cle ];
		$dev['cle']   = $cle;
		$dev['pack']  = 'Pack ' . $p['nom'];
		$dev['prix']  = $p['prix'];
		$dev['fixe']  = 1;
		$dev['delai'] = $p['delai'];
		$ph           = defined( 'AG_PACK_PLACEHOLDER' ) ? AG_PACK_PLACEHOLDER : 'STRIPE_PLACEHOLDER';
		$lien         = trim( (string) $p['url'] );
		$dev['url']   = ( '' !== $lien && $lien !== $ph ) ? esc_url_raw( $lien ) : home_url( '/sites-express/#packs' );
		$dev['cta']   = 'Commander le pack ' . $p['nom'] . ', ' . $p['prix'];
	} else {
		$min = max( 1500, (int) ( $out['prix_min'] ?? 0 ) );
		$max = max( $min, min( 15000, (int) ( $out['prix_max'] ?? 0 ) ) );
		$dev['cle']   = 'sur-mesure';
		$dev['pack']  = 'Projet sur mesure';
		$dev['prix']  = ( $min === $max ) ? 'À partir de ' . number_format( $min, 0, ',', ' ' ) . ' €' : number_format( $min, 0, ',', ' ' ) . ' à ' . number_format( $max, 0, ',', ' ' ) . ' €';
		$dev['fixe']  = 0;
		$dev['delai'] = 'Délai fixé ensemble selon le contenu';
		$dev['url']   = add_query_arg( array( 'source' => 'devis-instant', 'pack' => 'sur-mesure' ), home_url( '/contact/' ) );
		$dev['cta']   = 'Parler de mon projet';
	}
	foreach ( array_slice( (array) ( $out['postes'] ?? array() ), 0, 6 ) as $po ) {
		$t = ag_devis_clean( $po['poste'] ?? '', 80 );
		if ( '' === $t ) { continue; }
		$dev['postes'][] = array( 'poste' => $t, 'detail' => ag_devis_clean( $po['detail'] ?? '', 200 ) );
	}
	$dev['mot'] = ag_devis_clean( $out['mot'] ?? '', 400 );

	// Gardé côté serveur 7 jours : c'est cette version qui part par email.
	$ref = wp_generate_password( 20, false, false );
	set_transient( 'ag_devis_' . $ref, $dev, 7 * DAY_IN_SECONDS );
	$dev['ref'] = $ref;
	unset( $dev['besoin'] );
	wp_send_json_success( $dev );
}
add_action( 'wp_ajax_ag_devis_generate', 'ag_devis_generate' );
add_action( 'wp_ajax_nopriv_ag_devis_generate', 'ag_devis_generate' );

/** Le devis en texte simple (email à la maison, note de la fiche). */
function ag_devis_texte( $dev ) {
	$t = ( $dev['pack'] ?? '' ) . ' : ' . ( $dev['prix'] ?? '' ) . ( ! empty( $dev['fixe'] ) ? ' (prix fixe)' : ' (estimation)' ) . "\n" . ( $dev['delai'] ?? '' ) . "\n";
	foreach ( (array) ( $dev['postes'] ?? array() ) as $po ) {
		$t .= '- ' . $po['poste'] . ( $po['detail'] ? ' : ' . $po['detail'] : '' ) . "\n";
	}
	return $t;
}

/* ── AJAX : coordonnées du visiteur + envoi du devis ─────────────────────── */
function ag_devis_lead() {
	if ( ! empty( $_POST['site_web'] ) ) {
		wp_send_json_error( array( 'msg' => 'Demande refusée.' ) );
	}
	$name  = mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 120 );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$phone = mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ), 0, 30 );
	$ref   = preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['ref'] ?? '' ) );
	if ( '' !== $email && ! is_email( $email ) ) { $email = ''; }
	if ( '' === $name || ( '' === $email && '' === $phone ) ) {
		wp_send_json_error( array( 'msg' => 'Indiquez votre nom et un email valide ou un téléphone.' ) );
	}
	if ( ag_devis_rate_hit( 'ld', 6 ) ) {
		wp_send_json_error( array( 'msg' => 'Trop d\'envois depuis votre connexion. Appelez le 07 44 82 95 16.' ) );
	}

	$dev = $ref ? get_transient( 'ag_devis_' . $ref ) : false;
	if ( ! is_array( $dev ) ) {
		$dev = array( 'pack' => 'Devis instantané', 'prix' => '', 'delai' => '', 'postes' => array(), 'besoin' => '', 'url' => home_url( '/sites-express/#packs' ), 'cta' => 'Voir les packs' );
	}
	$besoin = (string) ( $dev['besoin'] ?? '' );
	$resume = trim( ( $dev['pack'] ?? '' ) . ( ! empty( $dev['prix'] ) ? ' ' . $dev['prix'] : '' ) );

	// 1) La fiche entre dans le CRM, chaude (ou s'enrichit si elle existe).
	$fiche = array(
		'name'   => $name,
		'email'  => $email,
		'phone'  => $phone,
		'status' => 'interesse',
		'source' => 'devis-instant',
		'notes'  => 'Devis instantané : ' . $resume . '. Besoin : ' . ( $besoin ? $besoin : 'non précisé' ),
	);
	if ( function_exists( 'ag_prospect_upsert' ) ) {
		ag_prospect_upsert( $fiche, true );
	} elseif ( function_exists( 'ag_prospect_add_record' ) ) {
		ag_prospect_add_record( $fiche );
	}

	// 2) La maison est prévenue par email et sur le téléphone.
	$to   = apply_filters( 'ag_calendar_notify_email', get_option( 'ag_calendar_email', get_option( 'admin_email' ) ) );
	$body = "Nouvelle demande depuis le devis instantané\n\n"
		. "Nom : $name\n" . ( $email ? "Email : $email\n" : '' ) . ( $phone ? "Téléphone : $phone\n" : '' )
		. "\nSon projet :\n" . ( $besoin ? $besoin : 'non précisé' ) . "\n\nLe devis qu'il a vu :\n" . ag_devis_texte( $dev )
		. "\nÀ faire : le rappeler aujourd'hui" . ( $phone ? ' au ' . $phone : ' (pas de téléphone, répondre à cet email)' ) . ".\n";
	wp_mail( $to, 'Devis instantané : ' . $name . ( $resume ? ' (' . $resume . ')' : '' ), $body, $email ? array( 'Reply-To: ' . $email ) : array() );
	if ( function_exists( 'ag_push' ) ) {
		ag_push( 'PROSPECT CHAUD, devis instantané', $name . ' (' . ( $phone ? $phone : $email ) . ') : ' . $resume . '. ' . mb_substr( $besoin, 0, 120 ) );
	}

	// 3) Le visiteur reçoit le devis promis, avec le bouton pour commander.
	if ( $email ) {
		$lignes = '';
		foreach ( (array) ( $dev['postes'] ?? array() ) as $po ) {
			$lignes .= '<li style="margin:0 0 8px"><strong>' . esc_html( $po['poste'] ) . '</strong>' . ( $po['detail'] ? ' : ' . esc_html( $po['detail'] ) : '' ) . '</li>';
		}
		$inner = '<p>Bonjour ' . esc_html( $name ) . ',</p>'
			. '<p>Voici le devis établi à partir de votre description.</p>'
			. ( $besoin ? '<p style="color:#666"><em>Votre projet : ' . esc_html( $besoin ) . '</em></p>' : '' )
			. '<p style="font-size:18px"><strong>' . esc_html( $dev['pack'] ?? '' ) . ( ! empty( $dev['prix'] ) ? ' : ' . esc_html( $dev['prix'] ) : '' ) . '</strong>'
			. ( ! empty( $dev['fixe'] ) ? '<br>Prix fixe, tout compris.' : '<br>Estimation à confirmer ensemble.' )
			. ( ! empty( $dev['delai'] ) ? '<br>' . esc_html( $dev['delai'] ) . '.' : '' ) . '</p>'
			. ( $lignes ? '<ul style="padding-left:18px">' . $lignes . '</ul>' : '' );
		$bouton = function_exists( 'ag_email_button' )
			? ag_email_button( $dev['cta'] ?? 'Voir les packs', $dev['url'] ?? home_url( '/sites-express/#packs' ) )
			: '<p><a href="' . esc_url( $dev['url'] ?? home_url( '/sites-express/#packs' ) ) . '">' . esc_html( $dev['cta'] ?? 'Voir les packs' ) . '</a></p>';
		$inner .= $bouton
			. ( ! empty( $dev['fixe'] ) ? '<p>Après le paiement, vous remplissez un court formulaire (textes, photos, couleurs) et nous démarrons.</p>' : '' )
			. '<p>Une question avant de vous décider ? Répondez à cet email ou appelez le 07 44 82 95 16.</p>';
		$html = function_exists( 'ag_email_wrap' ) ? ag_email_wrap( 'Votre devis', $inner ) : $inner;
		wp_mail( $email, 'Votre devis Alliance Groupe' . ( $resume ? ' : ' . $resume : '' ), $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	wp_send_json_success( array(
		'msg' => $email
			? 'C\'est envoyé. Votre devis est parti à ' . $email . ' (regardez aussi les courriers indésirables). Nous vous recontactons très vite.'
			: 'C\'est noté. Nous vous rappelons très vite au ' . $phone . '.',
	) );
}
add_action( 'wp_ajax_ag_devis_lead', 'ag_devis_lead' );
add_action( 'wp_ajax_nopriv_ag_devis_lead', 'ag_devis_lead' );

/* ── Rendu de la page ────────────────────────────────────────────────────── */
function ag_devis_render() {
	$ready = ag_ia_ready();
	$ajax  = admin_url( 'admin-ajax.php' );
	ob_start();
	?>
	<style>
		.agd-wrap{max-width:760px;margin:0 auto;padding:28px 18px 72px}
		.agd-head{text-align:center;margin-bottom:24px}
		.agd-badge{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#c8962c,#e6b84a);color:#1a1205;font-weight:800;padding:7px 16px;border-radius:999px;font-size:.8rem;letter-spacing:.03em;text-transform:uppercase}
		.agd-head h1{font-size:clamp(1.7rem,5vw,2.5rem);margin:16px 0 8px;line-height:1.14}
		.agd-head p{color:#5a5348;max-width:560px;margin:0 auto;font-size:1.02rem;line-height:1.55}
		.agd-box{margin-top:22px;background:#fff;border:1px solid #efe7d6;border-radius:16px;padding:16px}
		.agd-box textarea{width:100%;box-sizing:border-box;min-height:120px;border:1px solid #e2d8c4;border-radius:12px;padding:13px;font-size:1rem;resize:vertical;font-family:inherit}
		.agd-row{display:flex;gap:10px;margin-top:10px;flex-wrap:wrap}
		.agd-btn{display:inline-block;background:linear-gradient(135deg,#c8962c,#e6b84a);color:#1a1205;font-weight:800;border:0;border-radius:12px;padding:13px 22px;font-size:1rem;cursor:pointer;text-decoration:none;text-align:center;box-sizing:border-box}
		.agd-btn:disabled{opacity:.5;cursor:not-allowed}
		.agd-mic{background:#1a1205;color:#fdf6e6;border:0;border-radius:12px;padding:13px 18px;font-size:1rem;cursor:pointer}
		.agd-mic.rec{background:#c0392b;animation:agdpulse 1s infinite}
		@keyframes agdpulse{50%{opacity:.6}}
		.agd-status{text-align:center;margin:18px 0;color:#8a6a1e;font-weight:600;min-height:22px}
		.agd-result{display:none;margin-top:22px;background:#1a1205;color:#fdf6e6;border-radius:18px;padding:24px}
		.agd-result h2{margin:0 0 4px;font-size:1.5rem;color:#e6b84a}
		.agd-price{font-size:1.9rem;font-weight:800;margin:6px 0 2px}
		.agd-price small{font-size:.95rem;font-weight:600;color:#e9dcc0;margin-left:8px}
		.agd-delai{color:#e9dcc0;font-size:.95rem;margin-bottom:14px}
		.agd-postes{list-style:none;padding:0;margin:0 0 14px}
		.agd-postes li{padding:9px 0;border-bottom:1px solid rgba(255,255,255,.12)}
		.agd-postes b{color:#f0e8d6}
		.agd-postes span{display:block;color:#c9c0b0;font-size:.9rem}
		.agd-mot{background:rgba(255,255,255,.07);border-radius:12px;padding:12px 14px;font-style:italic;color:#f0e8d6;margin-bottom:16px}
		.agd-cta{margin:0 0 20px;padding-bottom:20px;border-bottom:1px solid rgba(255,255,255,.14)}
		.agd-cta .agd-btn{width:100%;font-size:1.08rem;padding:15px 22px}
		.agd-cta p{margin:10px 0 0;font-size:.9rem;color:#c9c0b0;text-align:center}
		.agd-cta p a,.agd-lead a{color:#e6b84a}
		.agd-lead input{width:100%;box-sizing:border-box;padding:12px 14px;border:0;border-radius:10px;margin:6px 0;font-size:1rem}
		.agd-lead .agd-btn2{width:100%;margin-top:8px;background:transparent;color:#e6b84a;border:2px solid #e6b84a;border-radius:12px;padding:12px 22px;font-size:1rem;font-weight:800;cursor:pointer}
		.agd-lead .agd-btn2:disabled{opacity:.5}
		.agd-ok{display:none;text-align:center;font-weight:700;margin-top:10px;line-height:1.5}
		.agd-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
		.agd-note{font-size:.8rem;color:#8a8272;text-align:center;margin-top:10px}
		.agd-again{display:none;margin:14px auto 0;background:none;border:0;color:#8a6a1e;text-decoration:underline;cursor:pointer;font-size:.92rem}
		@media (prefers-color-scheme:dark){.agd-box{background:#211a0e;border-color:#3a2f1a}.agd-box textarea{background:#2a2114;color:#efe6d4;border-color:#3a2f1a}.agd-head p{color:#c9c0b0}}
	</style>
	<div class="agd-wrap">
		<div class="agd-head">
			<span class="agd-badge">Devis en 30 secondes</span>
			<h1>Votre devis, tout de suite</h1>
			<p>Décrivez votre projet, <strong>à la voix ou au clavier</strong>. Vous obtenez le pack adapté, son prix fixe et son délai de livraison. Sans rendez-vous, sans attente.</p>
		</div>

		<?php if ( ! $ready ) : ?>
			<p class="agd-note" style="font-size:1rem">Le devis en ligne est indisponible pour le moment. Appelez le <a href="tel:+33744829516">07 44 82 95 16</a> ou <a href="<?php echo esc_url( add_query_arg( 'source', 'devis-instant', home_url( '/contact/' ) ) ); ?>">écrivez-nous</a> : nous chiffrons votre projet dans la journée.</p>
		<?php endif; ?>

		<div class="agd-box" <?php echo $ready ? '' : 'style="opacity:.5;pointer-events:none"'; ?>>
			<textarea id="agd-in" maxlength="1500" placeholder="Exemple : je suis coiffeur à Nantes, je veux un site avec prise de rendez-vous en ligne et mes photos."></textarea>
			<div class="agd-hp" aria-hidden="true"><label>Ne pas remplir <input type="text" id="agd-hp" tabindex="-1" autocomplete="off"></label></div>
			<div class="agd-row">
				<button class="agd-btn" id="agd-go" type="button">Obtenir mon devis</button>
				<button class="agd-mic" id="agd-mic" type="button" title="Dicter à la voix">Dicter</button>
			</div>
		</div>

		<div class="agd-status" id="agd-status" role="status"></div>

		<div class="agd-result" id="agd-result">
			<h2 id="agd-pack"></h2>
			<div class="agd-price" id="agd-price"></div>
			<div class="agd-delai" id="agd-delai"></div>
			<ul class="agd-postes" id="agd-postes"></ul>
			<div class="agd-mot" id="agd-mot"></div>
			<div class="agd-cta">
				<a class="agd-btn" id="agd-order" href="<?php echo esc_url( home_url( '/sites-express/#packs' ) ); ?>">Commander</a>
				<p id="agd-order-note"></p>
			</div>
			<div class="agd-lead">
				<strong>Pas encore décidé ? Recevez ce devis par email et soyez rappelé :</strong>
				<input type="text" id="agd-name" placeholder="Votre nom ou votre entreprise" autocomplete="name">
				<input type="email" id="agd-email" placeholder="Votre email" autocomplete="email">
				<input type="tel" id="agd-phone" placeholder="Votre téléphone (facultatif)" autocomplete="tel">
				<button class="agd-btn2" id="agd-send" type="button">Recevoir mon devis par email</button>
				<div class="agd-ok" id="agd-ok" role="status"></div>
			</div>
		</div>
		<button class="agd-again" id="agd-again" type="button">Refaire un devis pour un autre projet</button>
		<p class="agd-note">Le pack est proposé automatiquement à partir de votre description. Les prix et les délais sont ceux de nos <a href="<?php echo esc_url( home_url( '/sites-express/#packs' ) ); ?>">packs Sites Express</a>. Une question : <a href="tel:+33744829516">07 44 82 95 16</a>.</p>
	</div>

	<script>
	(function(){
		var AJAX=<?php echo wp_json_encode( $ajax ); ?>, PACKS=<?php echo wp_json_encode( home_url( '/sites-express/#packs' ) ); ?>, KEY='ag_devis_v2';
		var go=document.getElementById('agd-go'), inp=document.getElementById('agd-in');
		var st=document.getElementById('agd-status'), res=document.getElementById('agd-result');
		var mic=document.getElementById('agd-mic'), again=document.getElementById('agd-again');
		var fName=document.getElementById('agd-name'), fEmail=document.getElementById('agd-email'), fPhone=document.getElementById('agd-phone');
		var send=document.getElementById('agd-send'), ok=document.getElementById('agd-ok'), hp=document.getElementById('agd-hp');
		var cur=null, sentMsg='';
		if(!go) return;
		function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}

		/* Tout est gardé dans le navigateur : la saisie, le devis, les coordonnées.
		   Un rechargement de la page ne fait rien perdre. */
		function load(){ try{ return JSON.parse(localStorage.getItem(KEY)||'{}')||{}; }catch(e){ return {}; } }
		function save(){ try{ localStorage.setItem(KEY,JSON.stringify({t:inp.value,d:cur,n:fName.value,e:fEmail.value,p:fPhone.value,s:sentMsg})); }catch(e){} }
		function okUrl(u){ return typeof u==='string' && /^https?:\/\//.test(u); }

		function show(d,scroll){
			cur=d;
			document.getElementById('agd-pack').textContent=d.pack||'';
			document.getElementById('agd-price').innerHTML=esc(d.prix||'')+(d.fixe?'<small>prix fixe, tout compris</small>':'<small>estimation</small>');
			document.getElementById('agd-delai').textContent=d.delai||'';
			var ul=document.getElementById('agd-postes'); ul.innerHTML='';
			(d.postes||[]).forEach(function(p){var li=document.createElement('li');li.innerHTML='<b>'+esc(p.poste)+'</b><span>'+esc(p.detail||'')+'</span>';ul.appendChild(li);});
			var mot=document.getElementById('agd-mot'); mot.textContent=d.mot||''; mot.style.display=d.mot?'block':'none';
			var a=document.getElementById('agd-order'); a.textContent=d.cta||'Voir les packs'; a.href=okUrl(d.url)?d.url:PACKS;
			document.getElementById('agd-order-note').innerHTML=d.fixe
				? 'Paiement sécurisé. Ensuite vous remplissez un court formulaire et nous démarrons. <a href="'+PACKS+'">Voir le détail des packs</a>'
				: 'Un projet de cette taille se cadre en 15 minutes au téléphone : <a href="tel:+33744829516">07 44 82 95 16</a>';
			res.style.display='block'; again.style.display='block';
			if(scroll){ try{ res.scrollIntoView({behavior:'smooth',block:'start'}); }catch(e){} }
		}
		function showSent(m){ sentMsg=m; ok.style.display='block'; ok.style.color='#7CFFB0'; ok.textContent=m; send.style.display='none'; }

		// Restauration au chargement.
		var s0=load();
		if(s0.t){ inp.value=s0.t; }
		if(s0.n){ fName.value=s0.n; } if(s0.e){ fEmail.value=s0.e; } if(s0.p){ fPhone.value=s0.p; }
		if(s0.d && s0.d.pack){ show(s0.d,false); if(s0.s){ showSent(s0.s); } }
		[inp,fName,fEmail,fPhone].forEach(function(el){ el.addEventListener('input',save); });

		again.addEventListener('click',function(){
			cur=null; sentMsg=''; inp.value=''; res.style.display='none'; again.style.display='none';
			ok.style.display='none'; send.style.display=''; st.textContent=''; save(); inp.focus();
		});

		// Dictée vocale (Web Speech API), si le navigateur la supporte.
		var SR=window.SpeechRecognition||window.webkitSpeechRecognition, rec=null;
		var IOS=/iPad|iPhone|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
		if(!SR){ mic.style.display='none'; }
		else{
			rec=new SR(); rec.lang='fr-FR'; rec.interimResults=true;
			// iOS ne gere pas le mode continu : il coupe apres une phrase.
			rec.continuous = !IOS;
			var base='', started=false, guard=null;
			function micIdle(){ started=false; if(guard){clearTimeout(guard);guard=null;} mic.classList.remove('rec'); mic.textContent='Dicter'; }
			function micRec(){ started=true; if(guard){clearTimeout(guard);guard=null;} mic.classList.add('rec'); mic.textContent='Arrêter'; }
			// L'etat « Arreter » n'apparait QUE si la dictee a vraiment demarre :
			// sinon le bouton restait bloque, sans moyen d'en sortir.
			rec.onstart=micRec;
			rec.onend=function(){ micIdle(); save(); };
			rec.onresult=function(e){var t='';for(var i=e.resultIndex;i<e.results.length;i++){t+=e.results[i][0].transcript;}inp.value=(base+' '+t).trim();};
			rec.onerror=function(e){
				micIdle();
				var c=(e&&e.error)||'';
				if(c==='not-allowed'||c==='service-not-allowed'){
					st.textContent='Micro refusé. Autorisez le microphone dans les réglages du navigateur' + (IOS?' (Réglages, Safari, Microphone).':'.');
				} else if(c==='no-speech'){
					st.textContent='Rien entendu. Réessayez en parlant plus près du micro.';
				} else if(c==='audio-capture'){
					st.textContent='Aucun micro détecté sur cet appareil.';
				} else if(c!=='aborted'){
					st.textContent='La dictée n\'a pas fonctionné' + (IOS?'. Sur iPhone, utilisez plutôt la touche micro de votre clavier.':'. Réessayez ou écrivez votre besoin.');
				}
			};
			mic.addEventListener('click',function(){
				// En cours : on arrete (stop ET abort : sur certains navigateurs
				// stop() reste sans effet et le bouton restait fige).
				if(mic.classList.contains('rec')){
					try{rec.stop();}catch(e){}
					try{rec.abort();}catch(e){}
					micIdle();
					return;
				}
				base=inp.value;
				st.textContent='Parlez, nous vous écoutons.';
				try{ rec.start(); }catch(e){ micIdle(); st.textContent='Dictée indisponible ici. Écrivez votre besoin.'; return; }
				// Filet de securite : si onstart n'arrive jamais (permission bloquee,
				// API presente mais inerte comme sur certains iOS), on remet a zero.
				guard=setTimeout(function(){
					if(!started){
						try{rec.abort();}catch(e){}
						micIdle();
						st.textContent='La dictée ne démarre pas' + (IOS?'. Sur iPhone, utilisez la touche micro de votre clavier.':'. Vérifiez l\'autorisation du micro.');
					}
				}, 1800);
			});
		}

		var steps=['Lecture de votre projet…','Choix du pack adapté…','Préparation de votre devis…'], si=0, tmr=null;
		function tick(){ st.textContent=steps[si%steps.length]; si++; }
		go.addEventListener('click',function(){
			var b=inp.value.trim(); if(b.length<8){ st.textContent='Décrivez votre projet en quelques mots.'; inp.focus(); return; }
			go.disabled=true; res.style.display='none'; si=0; tick(); tmr=setInterval(tick,2000);
			var fd=new FormData(); fd.append('action','ag_devis_generate'); fd.append('besoin',b); fd.append('site_web',hp?hp.value:'');
			fetch(AJAX,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(j){
				clearInterval(tmr); go.disabled=false;
				if(!j||!j.success){ st.textContent=(j&&j.data&&j.data.msg)||'Une erreur est survenue. Réessayez, ou appelez le 07 44 82 95 16.'; if(cur){ res.style.display='block'; } return; }
				st.textContent=''; sentMsg=''; ok.style.display='none'; send.style.display='';
				show(j.data,true); save();
			}).catch(function(){ clearInterval(tmr); go.disabled=false; st.textContent='Connexion interrompue. Votre texte est gardé, réessayez.'; if(cur){ res.style.display='block'; } });
		});

		send.addEventListener('click',function(){
			var name=fName.value.trim(), email=fEmail.value.trim(), phone=fPhone.value.trim();
			if(!name||(!email&&!phone)){ ok.style.display='block';ok.style.color='#ffb3b3';ok.textContent='Indiquez votre nom et un email ou un téléphone.'; return; }
			send.disabled=true; ok.style.display='block'; ok.style.color='#e9dcc0'; ok.textContent='Envoi en cours…';
			var fd=new FormData(); fd.append('action','ag_devis_lead');
			fd.append('name',name); fd.append('email',email); fd.append('phone',phone); fd.append('ref',(cur&&cur.ref)||''); fd.append('site_web',hp?hp.value:'');
			fetch(AJAX,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(j){
				send.disabled=false;
				if(j&&j.success){ showSent(j.data.msg); save(); }
				else{ ok.style.color='#ffb3b3'; ok.textContent=(j&&j.data&&j.data.msg)||'L\'envoi n\'a pas abouti. Réessayez, ou appelez le 07 44 82 95 16.'; }
			}).catch(function(){ send.disabled=false; ok.style.color='#ffb3b3'; ok.textContent='Connexion interrompue. Vos coordonnées sont gardées, réessayez.'; });
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'ag_devis_instant', 'ag_devis_render' );

/** Titre SEO. */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_page( 'devis-instant' ) ) {
		$parts['title'] = 'Devis site internet instantané, prix fixe | Alliance Groupe';
	}
	return $parts;
}, 20 );

/** Auto-création de la page /devis-instant. */
add_action( 'init', function () {
	if ( get_option( 'ag_devis_page_v1' ) ) { return; }
	if ( ! get_page_by_path( 'devis-instant' ) ) {
		$id = wp_insert_post( array(
			'post_title'   => 'Devis instantané',
			'post_name'    => 'devis-instant',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '[ag_devis_instant]',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$tpl = 'templates/page-devis-instant.php';
			if ( file_exists( get_stylesheet_directory() . '/' . $tpl ) ) {
				update_post_meta( $id, '_wp_page_template', $tpl );
			}
		}
	}
	update_option( 'ag_devis_page_v1', 1 );
} );
