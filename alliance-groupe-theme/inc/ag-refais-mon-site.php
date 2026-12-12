<?php
/**
 * ag-refais-mon-site.php — « Vois ton site refait par l'IA en 60 secondes ».
 *
 * Idée novatrice n°2 : le visiteur colle l'adresse de SON site actuel ; l'IA
 * le lit en direct et génère une maquette d'accueil AMÉLIORÉE, affichée à côté
 * de l'ancienne. Effet « waouh » immédiat → capture du lead dans le CRM.
 *
 * Réutilise le noyau ag-ia.php (clé `ag_ai_key`) et le CRM
 * (ag_prospect_add_record) + ag_push. Dégrade proprement sans clé.
 * Anti-abus : limite par IP (l'API a un coût).
 *
 * Page : /refais-mon-site (auto-créée). Shortcode : [ag_refais_mon_site].
 *
 * @package Alliance_Groupe
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Limite d'appels IA par IP et par heure (protège le budget API). */
if ( ! defined( 'AG_REFAIS_MAX_HEURE' ) ) { define( 'AG_REFAIS_MAX_HEURE', 4 ); }

/** IP du visiteur (best effort). */
function ag_refais_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	return $ip ? md5( $ip ) : 'anon';
}

/** Vrai si l'IP a dépassé le quota horaire. */
function ag_refais_rate_hit() {
	$k = 'ag_refais_rl_' . ag_refais_ip();
	$n = (int) get_transient( $k );
	if ( $n >= AG_REFAIS_MAX_HEURE ) { return true; }
	set_transient( $k, $n + 1, HOUR_IN_SECONDS );
	return false;
}

/* ── Génération de la maquette (AJAX public, avec anti-abus) ─────────────── */
function ag_refais_generate() {
	if ( ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_refais' ) ) {
		wp_send_json_error( array( 'msg' => 'La page est restée ouverte trop longtemps. Rechargez-la puis recommencez.' ) );
	}
	if ( ! ag_ia_ready() ) {
		wp_send_json_error( array( 'msg' => "L'outil IA n'est pas disponible pour le moment. Appelez le 07 44 82 95 16, nous préparons votre maquette." ) );
	}
	if ( ag_refais_rate_hit() ) {
		wp_send_json_error( array( 'msg' => 'Vous avez déjà testé plusieurs sites. Réessayez dans une heure.' ) );
	}

	/*
	 * La génération d'une page complète par l'IA peut durer 20-40 s. Sur un
	 * hébergement mutualisé, PHP est souvent coupé à 30 s (max_execution_time) :
	 * le visiteur voyait alors « erreur » après l'attente. On relève le plafond
	 * PHP pour laisser l'appel finir. (Sans effet si l'hôte l'interdit.)
	 */
	if ( function_exists( 'set_time_limit' ) ) { @set_time_limit( 120 ); }

	$url  = function_exists( 'ag_site_url_clean' ) ? ag_site_url_clean( wp_unslash( $_POST['url'] ?? '' ) ) : esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
	$page = ag_ia_fetch_page( $url, 3500 );
	if ( is_wp_error( $page ) ) {
		wp_send_json_error( array( 'msg' => $page->get_error_message() ) );
	}

	$system = "Tu es un directeur artistique web primé. On te donne le contenu texte d'un site d'entreprise existant, souvent daté et amateur. "
		. "OBJECTIF : produire UNE page d'accueil dont le rendu est MANIFESTEMENT plus moderne, plus professionnel et plus convaincant que l'original — l'effet 'waouh' doit être immédiat et donner envie de l'acheter. "
		. "Base-toi sur son vrai métier, sa vraie ville et ses vrais services. "
		. "QUALITÉ VISUELLE EXIGÉE : design 2026, épuré et très aéré (beaucoup d'espace blanc), hiérarchie typographique forte (grand titre), palette premium cohérente avec le métier (2-3 couleurs + dégradés subtils), coins arrondis, ombres douces, boutons bien contrastés. Pense mobile d'abord. "
		. "STRUCTURE : un hero avec titre bénéfice fort + sous-titre + 2 boutons (principal + secondaire), une bande de 3 atouts (pictos emoji), une section services en 3 cartes, un bloc de réassurance (avis / garantie) et un appel à l'action final avec le téléphone. "
		. "Contraintes STRICTES de sortie : renvoie UNIQUEMENT un fragment HTML (pas de <html>, <head>, <body>, pas de commentaire, pas de texte hors HTML). "
		. "Tout le style est en ligne (attribut style=\"...\") ou dans un seul <style> en tête du fragment. AUCUN script, AUCUNE image externe, AUCUN lien externe (utilise des dégradés/formes CSS et des emojis en guise de visuels). "
		. "Textes en français, concrets, orientés bénéfice client, jamais de lorem ipsum. Reste crédible et pro, et compact pour tenir en une seule réponse.";

	$user = "Voici le site actuel à moderniser.\nTitre : " . $page['title'] . "\nURL : " . $page['url'] . "\nContenu :\n" . $page['text'];

	/*
	 * `raw` : on a besoin de `stop_reason`. Plafond volontairement mesuré
	 * (2800 jetons) : une maquette plus courte qui S'AFFICHE vaut mieux qu'une
	 * maquette complète qui dépasse le temps serveur et renvoie une erreur.
	 * Si le modèle bute quand même sur le plafond, on coupe proprement au
	 * dernier élément fermé (filet de sécurité plus bas).
	 */
	$brut = ag_ia_call( $system, $user, array(
		'model'       => ag_ia_model( 'fast' ),
		'max_tokens'  => 3400,
		'temperature' => 0.7,
		'timeout'     => 90,
		'raw'         => true,
	) );
	if ( is_wp_error( $brut ) ) {
		wp_send_json_error( array( 'msg' => 'L\'IA n\'a pas pu générer la maquette : ' . $brut->get_error_message() ) );
	}
	$html = '';
	foreach ( (array) ( $brut['content'] ?? array() ) as $blk ) {
		if ( 'text' === ( $blk['type'] ?? '' ) ) { $html .= $blk['text']; }
	}
	$tronque = ( 'max_tokens' === ( $brut['stop_reason'] ?? '' ) );
	/*
	 * Le modele enveloppe regulierement sa reponse dans un bloc de code
	 * markdown, malgre la consigne. Sans ce retrait, le visiteur voit
	 * « ```html » en haut de SON site refait et « ``` » en bas : le premier
	 * defaut visible sur l'outil vitrine. Constate en direct sur la
	 * production le 10/09.
	 */
	$html = trim( (string) $html );
	$html = preg_replace( '/\A```[a-zA-Z]*\s*\R?/', '', $html );
	$html = preg_replace( '/\R?```\s*\z/', '', $html );
	$html = trim( $html );

	/*
	 * Filet de securite : si le modele a bute sur le plafond de jetons, la
	 * fin du fragment est un morceau de balise ou de phrase. On recule
	 * jusqu'a la derniere balise fermante complete — mieux vaut une maquette
	 * un peu plus courte qu'une maquette coupee au milieu d'un mot.
	 */
	if ( $tronque && preg_match_all( '#</[a-zA-Z][^>]*>#', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		$last = end( $m[0] );
		$html = trim( substr( $html, 0, $last[1] + strlen( $last[0] ) ) );
	}

	// Sécurise (défense en profondeur — l'iframe est de toute façon en sandbox
	// sans scripts) : retire script/iframe/object/embed/svg, les gestionnaires
	// d'événements (quotés ET non quotés) et les URI javascript:.
	$html = preg_replace( '#<(script|iframe|object|embed|svg)[^>]*>.*?</\1>#is', '', (string) $html );
	$html = preg_replace( '#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', (string) $html );
	$html = preg_replace( '#(href|src|xlink:href)\s*=\s*("|\')?\s*javascript:[^"\'>\s]*("|\')?#i', '', (string) $html );

	// On mémorise le contexte pour la capture du lead qui suit.
	set_transient( 'ag_refais_ctx_' . ag_refais_ip(), array( 'url' => $page['url'], 'title' => $page['title'] ), 2 * HOUR_IN_SECONDS );

	// Colonne « Avant » : on ne charge PAS le vrai site en iframe (la plupart
	// des sites l'interdisent via X-Frame-Options/CSP → cadre blanc). On passe
	// une CAPTURE d'écran (service gratuit mShots de WordPress.com), rendue
	// responsive côté client par le mur (ag-refais-acces.php).
	$shot    = 'https://s.wordpress.com/mshots/v1/' . rawurlencode( $page['url'] ) . '?w=1024';
	$payload = array( 'html' => $html, 'title' => $page['title'], 'src' => $shot, 'src_url' => $page['url'] );

	/**
	 * Permet d'enrichir la réponse sans toucher au générateur.
	 * `inc/ag-refais-acces.php` s'y branche pour conserver la maquette et
	 * renvoyer un jeton : la version nette et le lien partageable ne sont
	 * délivrés qu'après confirmation de l'adresse email.
	 *
	 * @param array  $payload Réponse envoyée au navigateur.
	 * @param string $html    Maquette générée (déjà désinfectée).
	 * @param array  $page    Page source lue : url, title, text.
	 */
	$payload = (array) apply_filters( 'ag_refais_result_payload', $payload, $html, $page );

	wp_send_json_success( $payload );
}
add_action( 'wp_ajax_ag_refais_generate', 'ag_refais_generate' );
add_action( 'wp_ajax_nopriv_ag_refais_generate', 'ag_refais_generate' );

/* ── Capture du lead (le visiteur veut sa vraie maquette) ────────────────── */
function ag_refais_lead() {
	if ( ! isset( $_POST['_n'] ) || ! wp_verify_nonce( $_POST['_n'], 'ag_refais' ) ) {
		wp_send_json_error( array( 'msg' => 'La page est restée ouverte trop longtemps. Rechargez-la puis recommencez.' ) );
	}
	$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
	$site  = esc_url_raw( wp_unslash( $_POST['site'] ?? '' ) );
	if ( '' === $name || ( '' === $email && '' === $phone ) ) {
		wp_send_json_error( array( 'msg' => 'Indiquez votre nom et un email ou un téléphone.' ) );
	}
	$ctx = (array) get_transient( 'ag_refais_ctx_' . ag_refais_ip() );
	if ( '' === $site && ! empty( $ctx['url'] ) ) { $site = $ctx['url']; }

	if ( function_exists( 'ag_prospect_add_record' ) ) {
		ag_prospect_add_record( array(
			'name'    => $name,
			'email'   => $email,
			'phone'   => $phone,
			'website' => $site,
			'status'  => 'interesse',
			'source'  => 'refais-mon-site',
			'notes'   => 'Lead « Refais mon site par l\'IA ». Site actuel : ' . ( $site ? $site : 'non indiqué' ),
		) );
	}
	if ( function_exists( 'ag_push' ) ) {
		ag_push( "Nouveau lead « Refais mon site » : " . $name . ' : ' . ( $email ? $email : $phone ) . ( $site ? ' | ' . $site : '' ) );
	}
	wp_send_json_success( array( 'msg' => 'Bien reçu. Nous vous recontactons sous 24 heures ouvrées avec votre maquette sur mesure.' ) );
}
add_action( 'wp_ajax_ag_refais_lead', 'ag_refais_lead' );
add_action( 'wp_ajax_nopriv_ag_refais_lead', 'ag_refais_lead' );

/* ── Rendu de la page ────────────────────────────────────────────────────── */
function ag_refais_render() {
	$nonce = wp_create_nonce( 'ag_refais' );
	$ready = ag_ia_ready();
	$ajax  = admin_url( 'admin-ajax.php' );
	$ag_after_img = get_stylesheet_directory_uri() . '/assets/images/refais-apres.jpg';
	ob_start();
	?>
	<style>
		.agr-wrap{max-width:1040px;margin:0 auto;padding:28px 18px 72px}
		.agr-head{text-align:center;margin-bottom:26px}
		.agr-badge{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#c8962c,#e6b84a);color:#1a1205;font-weight:800;padding:7px 16px;border-radius:999px;font-size:.8rem;letter-spacing:.03em;text-transform:uppercase}
		.agr-head h1{font-size:clamp(1.7rem,5vw,2.5rem);margin:16px 0 8px;line-height:1.14}
		.agr-head p{color:#5a5348;max-width:600px;margin:0 auto;font-size:1.02rem;line-height:1.55}
		/* Démo avant/après auto (flou, illustratif) */
		.agr-demo{max-width:560px;margin:6px auto 2px}
		.agr-demo-inner{position:relative;width:100%;aspect-ratio:16/10;border-radius:12px;overflow:hidden;box-shadow:0 12px 34px rgba(0,0,0,.16);filter:blur(2.2px) saturate(.97);cursor:ew-resize;touch-action:none}
		.agr-demo-inner.is-manual{filter:blur(1px) saturate(1)}
		.agr-demo-inner>div{position:absolute;inset:0}
		.agr-after{background:#0e1016 center/cover no-repeat;background-image:radial-gradient(120% 90% at 80% 0,#2a2f3c,#0e1016)}
		.agr-demo-inner.is-manual .agr-before,.agr-demo-inner.is-manual .agr-handle{animation:none}
		.agr-after .m-nav{display:flex;justify-content:space-between;align-items:center;padding:7% 7% 0}
		.agr-after .m-logo{width:26%;height:12px;background:#e6a93c;border-radius:4px}
		.agr-after .m-menu{width:34%;height:8px;background:rgba(255,255,255,.35);border-radius:4px}
		.agr-after .m-hero{padding:9% 7% 0;display:flex;flex-direction:column;gap:9px}
		.agr-after .m-h1{width:72%;height:20px;background:#fff;border-radius:5px}
		.agr-after .m-h2{width:52%;height:11px;background:rgba(255,255,255,.55);border-radius:5px}
		.agr-after .m-btns{display:flex;gap:8px;margin-top:4px}
		.agr-after .m-btns span{width:66px;height:16px;border-radius:999px;background:linear-gradient(135deg,#f37a1f,#e6a93c)}
		.agr-after .m-btns span:last-child{background:transparent;border:1px solid rgba(255,255,255,.5)}
		.agr-after .m-cards{display:flex;gap:8px;padding:8% 7% 0}
		.agr-after .m-cards span{flex:1;height:52px;background:rgba(255,255,255,.07);border:1px solid rgba(230,169,60,.3);border-radius:8px}
		.agr-before{background:#fff}
		.agr-before .o{padding:6% 7%;font-family:'Times New Roman',Georgia,serif;color:#222}
		.agr-before .o-title{font-size:15px;font-weight:700;text-align:center;color:#0a3a7a;text-decoration:underline;margin-bottom:10px}
		.agr-before .o-row{display:flex;gap:8px}
		.agr-before .o-img{width:38%;height:62px;background:repeating-linear-gradient(45deg,#dcdcdc,#dcdcdc 6px,#eee 6px,#eee 12px);border:1px solid #bbb}
		.agr-before .o-lines{flex:1;display:flex;flex-direction:column;gap:5px}
		.agr-before .o-lines i{height:7px;background:#cfcfcf;border-radius:2px}
		.agr-before .o-links{display:flex;gap:10px;margin-top:10px}
		.agr-before .o-links u{width:52px;height:8px;background:#2a5db0;border-radius:2px;display:inline-block}
		.agr-before{clip-path:inset(0 50% 0 0);animation:agrClip 7s ease-in-out infinite}
		.agr-handle{position:absolute;top:0;bottom:0;width:3px;background:#fff;box-shadow:0 0 0 1px rgba(0,0,0,.25);animation:agrHandle 7s ease-in-out infinite;z-index:3}
		.agr-handle::after{content:'';position:absolute;top:50%;left:50%;width:26px;height:26px;transform:translate(-50%,-50%);background:#fff;border-radius:999px;box-shadow:0 2px 8px rgba(0,0,0,.3)}
		.agr-tag{position:absolute;top:10px;font:700 10px/1 system-ui;letter-spacing:.08em;padding:4px 8px;border-radius:999px;z-index:4}
		.agr-tagL{left:10px;background:rgba(0,0,0,.55);color:#fff}
		.agr-tagR{right:10px;background:#e6a93c;color:#1a1205}
		.agr-demo-cap{text-align:center;color:#8a8272;font-size:.8rem;margin:8px 0 0}
		@keyframes agrClip{0%,100%{clip-path:inset(0 82% 0 0)}50%{clip-path:inset(0 18% 0 0)}}
		@keyframes agrHandle{0%,100%{left:18%}50%{left:82%}}
		@media(prefers-reduced-motion:reduce){.agr-before{animation:none;clip-path:inset(0 50% 0 0)}.agr-handle{animation:none;left:50%}}
		.agr-form{display:flex;gap:10px;max-width:600px;margin:22px auto 0;flex-wrap:wrap;justify-content:center}
		.agr-form #agr-url{flex:1;min-width:230px;padding:11px 14px;border:1px solid #d9d2c2;border-radius:10px;font-size:.98rem}
		.agr-form #agr-url:focus{outline:none;border-color:#c8962c;box-shadow:0 0 0 3px rgba(200,150,44,.15)}
		.agr-btn{background:linear-gradient(135deg,#c8962c,#e6b84a);color:#1a1205;font-weight:800;border:0;border-radius:10px;padding:11px 22px;font-size:.98rem;cursor:pointer}
		.agr-btn:disabled{opacity:.5;cursor:not-allowed}
		.agr-note{font-size:.82rem;color:#8a8272;text-align:center;margin-top:10px}
		.agr-status{text-align:center;margin:22px 0;color:#8a6a1e;font-weight:600;min-height:24px}
		.agr-cmp{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:22px}
		@media(max-width:760px){.agr-cmp{grid-template-columns:1fr}}
		.agr-col h3{margin:0 0 8px;font-size:.85rem;text-transform:uppercase;letter-spacing:.05em;color:#7a7266}
		.agr-col.new h3{color:#c8962c}
		.agr-frame{width:100%;height:440px;border:1px solid #efe7d6;border-radius:10px;background:#fff;box-shadow:0 6px 20px rgba(0,0,0,.06)}
		.agr-lead{display:none;max-width:520px;margin:30px auto 0;background:#1a1205;color:#fdf6e6;border-radius:16px;padding:24px 20px;text-align:center}
		.agr-lead h2{margin:0 0 6px;font-size:1.3rem}
		.agr-lead p{margin:0 auto 14px;max-width:420px;color:#e9dcc0;line-height:1.5}
		.agr-lead input{width:100%;box-sizing:border-box;padding:12px 14px;border:0;border-radius:10px;margin:6px 0;font-size:1rem}
		.agr-lead .agr-btn{width:100%;margin-top:8px}
		.agr-ok{display:none;text-align:center;color:#1f7a3d;font-weight:700;margin-top:14px}
		@media (prefers-color-scheme:dark){.agr-head p{color:#c9c0b0}.agr-form #agr-url{background:#211a0e;color:#f0e8d6}}
	</style>
	<div class="agr-wrap">
		<div class="agr-head">
			<span class="agr-badge">Nouveau · propulsé par l'IA</span>
			<h1>Voyez votre site refait par l'IA en 60 secondes</h1>
			<p>Collez l'adresse de votre site actuel. Notre IA le lit et vous montre <strong>tout de suite</strong> à quoi il pourrait ressembler, modernisé. Gratuit, sans inscription.</p>
		</div>

		<div class="agr-demo">
			<div class="agr-demo-inner" title="Glissez pour comparer">
				<div class="agr-after" style="background-image:url('<?php echo esc_url( $ag_after_img ); ?>')"></div>
				<div class="agr-before">
					<div class="o">
						<div class="o-title">Bienvenue sur notre site</div>
						<div class="o-row"><span class="o-img"></span><div class="o-lines"><i></i><i></i><i></i><i></i></div></div>
						<div class="o-links"><u></u><u></u><u></u></div>
					</div>
				</div>
				<span class="agr-tag agr-tagL">AVANT</span>
				<span class="agr-tag agr-tagR">APRÈS</span>
				<div class="agr-handle"></div>
			</div>
			<p class="agr-demo-cap">Exemple : votre site, avant et après</p>
		</div>

		<?php if ( ! $ready ) : ?>
			<p class="agr-note">L'outil est momentanément indisponible. Appelez le 07 44 82 95 16, nous préparons votre maquette.</p>
		<?php endif; ?>

		<form class="agr-form" id="agr-form" <?php echo $ready ? '' : 'style="opacity:.5;pointer-events:none"'; ?>>
			<input type="text" inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="url" id="agr-url" placeholder="mon-site-actuel.fr" required>
			<button type="submit" class="agr-btn" id="agr-go">Moderniser</button>
		</form>
		<p class="agr-note">Nous ne modifions jamais votre vrai site. C'est une simulation.</p>

		<div class="agr-status" id="agr-status"></div>

		<div class="agr-cmp" id="agr-cmp" style="display:none">
			<div class="agr-col"><h3>Votre site aujourd'hui</h3><iframe class="agr-frame" id="agr-old" title="Site actuel"></iframe></div>
			<div class="agr-col new"><h3>Proposé par l'IA</h3><iframe class="agr-frame" id="agr-new" title="Maquette IA" sandbox referrerpolicy="no-referrer"></iframe></div>
		</div>

		<div class="agr-lead" id="agr-lead">
			<h2>Cette maquette vous plaît ?</h2>
			<p>Laissez vos coordonnées : nous vous envoyons une maquette sur mesure, gratuitement.</p>
			<input type="text" id="agr-name" placeholder="Votre nom ou votre entreprise" autocomplete="name">
			<input type="email" id="agr-email" placeholder="Votre email" autocomplete="email">
			<input type="tel" id="agr-phone" placeholder="Votre téléphone (facultatif)" autocomplete="tel">
			<button class="agr-btn" id="agr-send">Je veux ma maquette →</button>
			<div class="agr-ok" id="agr-ok"></div>
		</div>
	</div>

	<script>
	(function(){
		var AJAX=<?php echo wp_json_encode( $ajax ); ?>, N=<?php echo wp_json_encode( $nonce ); ?>;
		var form=document.getElementById('agr-form'), go=document.getElementById('agr-go');
		var st=document.getElementById('agr-status'), cmp=document.getElementById('agr-cmp');
		var oldF=document.getElementById('agr-old'), newF=document.getElementById('agr-new');
		var lead=document.getElementById('agr-lead');
		if(!form) return;
		var steps=['L\'IA lit votre site…','Elle repense le design…','Elle construit la maquette…','Presque prêt…'], si=0, tmr=null;
		function tick(){ st.textContent=steps[si%steps.length]; si++; }
		form.addEventListener('submit',function(e){
			e.preventDefault();
			var url=document.getElementById('agr-url').value.replace(/\s+/g,'');
			if(!url) return;
			if(!/^https?:\/\//i.test(url)){ url='https://'+url.replace(/^[\/:]+/,''); }
			document.getElementById('agr-url').value=url;
			go.disabled=true; cmp.style.display='none'; lead.style.display='none';
			si=0; tick(); tmr=setInterval(tick,2200);
			var fd=new FormData(); fd.append('action','ag_refais_generate'); fd.append('_n',N); fd.append('url',url);
			/* Lien signe du message d'Hugo : on transmet l'identifiant du prospect,
			   la maquette s'ouvrira en grand sans redemander son email. */
			try{
				var q0=new URLSearchParams(location.search);
				if(q0.get('ag_p')&&q0.get('ag_k')){ fd.append('ag_p',q0.get('ag_p')); fd.append('ag_k',q0.get('ag_k')); }
			}catch(e){}
			fetch(AJAX,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(j){
				clearInterval(tmr); go.disabled=false;
				if(!j||!j.success){ st.textContent=''+((j&&j.data&&j.data.msg)||'Une erreur est survenue.'); return; }
				if(j.data.voir){ st.textContent='Votre maquette est prête, elle s\'ouvre…'; location.href=j.data.voir; return; }
				st.textContent='';
				try{
					var u=j.data.src;
					oldF.removeAttribute('src');
					oldF.srcdoc='<!doctype html><meta charset="utf-8">'
						+'<style>html,body{margin:0;height:100%}body{background:#f3f3f5;display:flex;align-items:flex-start;justify-content:center;font:14px system-ui}'
						+'.ld{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;color:#9a958c;background:linear-gradient(90deg,#ececec,#f7f7f7,#ececec);background-size:200% 100%;animation:sh 1.1s linear infinite}'
						+'@keyframes sh{0%{background-position:200% 0}100%{background-position:-200% 0}}img{width:100%;height:auto;display:block}</style>'
						+'<div class="ld" id="ld">Aperçu en cours…</div><img id="i" alt="">'
						+'<scr'+'ipt>var u='+JSON.stringify(u)+',n=0,img=document.getElementById("i"),ld=document.getElementById("ld");'
						+'function go(){img.src=u+(u.indexOf("?")<0?"?":"&")+"r="+Date.now();}'
						+'img.onload=function(){if(img.naturalWidth>80){ld.style.display="none";}else{rt();}};img.onerror=rt;'
						+'function rt(){if(n++>6){ld.textContent="Aperçu indisponible";return;}setTimeout(go,2500);}go();</scr'+'ipt>';
				}catch(e){ oldF.removeAttribute('src'); }
				newF.srcdoc='<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'+j.data.html;
				cmp.style.display='grid';
				/* Le mur d'email (inc/ag-refais-acces.php) ecoute cet evenement
				   et se pose sur la maquette. S'il n'est pas charge, rien ne se
				   passe : la page fonctionne comme avant. */
				document.dispatchEvent(new CustomEvent('ag-refais:result',{detail:{token:j.data.token,frame:newF}}));
				if(!j.data.token){ lead.style.display='block'; lead.scrollIntoView({behavior:'smooth',block:'center'}); }
			}).catch(function(){ clearInterval(tmr); go.disabled=false; st.textContent='Connexion interrompue. Réessayez.'; });
		});
		var send=document.getElementById('agr-send'), ok=document.getElementById('agr-ok');
		if(send){ send.addEventListener('click',function(){
			var name=document.getElementById('agr-name').value.trim();
			var email=document.getElementById('agr-email').value.trim();
			var phone=document.getElementById('agr-phone').value.trim();
			var site=document.getElementById('agr-url').value.trim();
			if(!name||(!email&&!phone)){ ok.style.display='block'; ok.style.color='#c0392b'; ok.textContent='Indiquez votre nom et un email ou un téléphone.'; return; }
			send.disabled=true;
			var fd=new FormData(); fd.append('action','ag_refais_lead'); fd.append('_n',N);
			fd.append('name',name); fd.append('email',email); fd.append('phone',phone); fd.append('site',site);
			fetch(AJAX,{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(j){
				send.disabled=false; ok.style.display='block';
				if(j&&j.success){ ok.style.color='#7CFFB0'; ok.textContent=j.data.msg; send.style.display='none'; }
				else{ ok.style.color='#ffb3b3'; ok.textContent=(j&&j.data&&j.data.msg)||'Une erreur est survenue. Réessayez.'; }
			}).catch(function(){ send.disabled=false; });
		}); }
		/* Arrive par un lien (Hugo) : ?url=... -> on prerempli et on lance direct,
		   le prospect voit SON site refait sans rien retaper. */
		try{
			var qs=new URLSearchParams(location.search);
			var pre=(qs.get('url')||qs.get('site')||'').trim();
			if(pre){
				var inp=document.getElementById('agr-url');
				if(inp){
					inp.value=pre;
					try{ st.scrollIntoView({block:'center'}); }catch(e){}
					if(form.requestSubmit){ form.requestSubmit(); }
					else{ form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true})); }
				}
			}
		}catch(e){}
	})();
	/* Démo avant/après : auto, puis glissable au doigt/souris dès qu'on touche. */
	(function(){
		var box=document.querySelector('.agr-demo-inner'); if(!box) return;
		var before=box.querySelector('.agr-before'), handle=box.querySelector('.agr-handle');
		if(!before||!handle) return;
		var drag=false;
		function setPct(p){ p=Math.max(2,Math.min(98,p)); before.style.clipPath='inset(0 '+(100-p)+'% 0 0)'; handle.style.left=p+'%'; }
		function pct(e){ var r=box.getBoundingClientRect(); var cx=(e.touches&&e.touches[0])?e.touches[0].clientX:e.clientX; return (cx-r.left)/r.width*100; }
		box.addEventListener('pointerdown',function(e){ drag=true; box.classList.add('is-manual'); setPct(pct(e)); try{box.setPointerCapture(e.pointerId);}catch(_){ } e.preventDefault(); });
		box.addEventListener('pointermove',function(e){ if(drag){ setPct(pct(e)); e.preventDefault(); } });
		window.addEventListener('pointerup',function(){ drag=false; });
	})();
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'ag_refais_mon_site', 'ag_refais_render' );

/** Titre SEO. */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_page( 'refais-mon-site' ) ) {
		$parts['title'] = "Voyez votre site refait par l'IA en 60 secondes | Alliance Groupe";
	}
	return $parts;
}, 20 );

/** Auto-création de la page /refais-mon-site. */
add_action( 'init', function () {
	if ( get_option( 'ag_refais_page_v1' ) ) { return; }
	if ( ! get_page_by_path( 'refais-mon-site' ) ) {
		$id = wp_insert_post( array(
			'post_title'   => 'Refais mon site par l\'IA',
			'post_name'    => 'refais-mon-site',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '[ag_refais_mon_site]',
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$tpl = 'templates/page-refais-mon-site.php';
			if ( file_exists( get_stylesheet_directory() . '/' . $tpl ) ) {
				update_post_meta( $id, '_wp_page_template', $tpl );
			}
		}
	}
	update_option( 'ag_refais_page_v1', 1 );
} );
