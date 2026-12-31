<?php
/**
 * AG Sécurité, mise en avant du pôle le plus rentable.
 *
 * 1. Bloc de maillage interne « Sécurité informatique : guides et services »
 *    ajouté en fin de contenu des pages et articles du pôle sécurité, pour que
 *    chaque page pousse les autres (page pilier, audit, test gratuit, guides).
 * 2. Données structurées FAQPage pour les pages qui affichent une section
 *    « Questions fréquentes » (Yoast gratuit ne la fournit pas). Les questions
 *    et réponses sont lues dans le contenu réellement affiché : elles sont donc
 *    toujours identiques au texte visible.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Pôle sécurité : slug => texte du lien (ordre = ordre d'affichage). */
function ag_secu_cluster_liens() {
	return array(
		'securite-informatique-pme-nantes' => 'Sécurité informatique pour PME à Nantes',
		'audit-securite'                   => 'Audit de sécurité de votre site à Nantes',
		'tester-mon-site'                  => 'Tester la sécurité de mon site gratuitement',
		'site-pirate'                      => 'Site piraté : que faire et qui appeler',
		'resilience-ransomware'            => 'Test de résilience ransomware',
		'nis2-pme-concernee-2026'          => 'NIS2 : votre PME est-elle concernée ?',
		'ransomware-que-faire'             => 'Ransomware : que faire si on est touché ?',
		'phishing-proteger-pme'            => 'Phishing : protéger votre PME des arnaques par email',
		'sauvegardes-regle-3-2-1'          => 'Sauvegardes : la règle 3-2-1',
		'wordpress-est-il-securise'        => 'WordPress est-il sécurisé ?',
		'site-web-securise-comment-savoir' => 'Comment savoir si votre site est sécurisé',
		'failles-theme-plugin-wordpress'   => 'Failles des thèmes et plugins WordPress',
		'rgpd-site-web-checklist'          => 'RGPD : la checklist pour votre site',
	);
}

/** La page courante fait-elle partie du pôle sécurité ? Retourne son slug ou ''. */
function ag_secu_slug_courant() {
	if ( is_admin() || ! is_singular() ) return '';
	$slug = (string) get_post_field( 'post_name' );
	return isset( ag_secu_cluster_liens()[ $slug ] ) ? $slug : '';
}

/** HTML du bloc de maillage (sans la page courante, uniquement les pages publiées). */
function ag_secu_cluster_html( $courant ) {
	$items = '';
	foreach ( ag_secu_cluster_liens() as $slug => $texte ) {
		if ( $slug === $courant ) continue;
		$p = get_page_by_path( $slug, OBJECT, array( 'page', 'post' ) );
		if ( ! $p || 'publish' !== $p->post_status ) continue;
		$items .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $texte ) . '</a></li>';
	}
	if ( '' === $items ) return '';
	return '<aside class="ag-secu-cluster" aria-label="Sécurité informatique : guides et services">'
		. '<h2>Sécurité informatique : guides et services</h2>'
		. '<p>Alliance Groupe, studio web et sécurité à Nantes, vous accompagne de l\'audit à la mise en conformité.</p>'
		. '<ul>' . $items . '</ul></aside>';
}

add_filter( 'the_content', function ( $content ) {
	if ( ! in_the_loop() || ! is_main_query() ) return $content;
	$slug = ag_secu_slug_courant();
	if ( '' === $slug ) return $content;
	// Questions et réponses lues dans le contenu affiché (voir wp_footer).
	$GLOBALS['ag_secu_faq']   = ag_secu_lire_faq( $content );
	$GLOBALS['ag_secu_pose']  = true;
	return $content . ag_secu_cluster_html( $slug );
}, 100 );

/**
 * Pages à gabarit sur mesure (audit, test gratuit, ransomware) : elles
 * n'appellent pas the_content(). Le bloc est alors posé juste avant le pied de page.
 */
add_action( 'get_footer', function () {
	$slug = ag_secu_slug_courant();
	if ( '' === $slug || ! empty( $GLOBALS['ag_secu_pose'] ) ) return;
	$GLOBALS['ag_secu_pose'] = true;
	$html = ag_secu_cluster_html( $slug );
	if ( '' !== $html ) echo '<div class="ag-secu-cluster-wrap" style="max-width:1000px;margin:0 auto;padding:0 20px">' . $html . '</div>';
} );

/** Lit les couples h3 / p après le titre « Questions fréquentes ». */
function ag_secu_lire_faq( $html ) {
	$pos = stripos( $html, 'Questions fréquentes' );
	if ( false === $pos ) return array();
	$reste = substr( $html, $pos );
	if ( ! preg_match_all( '#<h3[^>]*>(.*?)</h3>\s*<p[^>]*>(.*?)</p>#su', $reste, $m, PREG_SET_ORDER ) ) return array();
	$out = array();
	foreach ( $m as $qa ) {
		$q = trim( wp_strip_all_tags( $qa[1] ) );
		$r = trim( wp_strip_all_tags( $qa[2] ) );
		if ( '' !== $q && '' !== $r ) $out[] = array( $q, $r );
	}
	return $out;
}

add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['ag_secu_faq'] ) || ag_secu_slug_courant() === '' ) return;
	$items = array();
	foreach ( $GLOBALS['ag_secu_faq'] as $qa ) {
		$items[] = array(
			'@type'          => 'Question',
			'name'           => html_entity_decode( $qa[0], ENT_QUOTES, 'UTF-8' ),
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => html_entity_decode( $qa[1], ENT_QUOTES, 'UTF-8' ) ),
		);
	}
	$schema = array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items );
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}, 5 );

add_action( 'wp_head', function () {
	if ( '' === ag_secu_slug_courant() ) return;
	echo '<style>.ag-secu-cluster{margin:2.5em 0 1em;padding:1.3em 1.5em;border:1px solid rgba(212,180,92,.4);border-radius:14px;background:rgba(212,180,92,.06)}'
		. '.ag-secu-cluster h2{margin-top:0;font-size:1.25em}'
		. '.ag-secu-cluster ul{margin:.8em 0 0;padding-left:1.1em;columns:2;column-gap:2em}'
		. '.ag-secu-cluster li{margin:.35em 0;break-inside:avoid}'
		. '@media(max-width:640px){.ag-secu-cluster ul{columns:1}}</style>' . "\n";
}, 20 );
