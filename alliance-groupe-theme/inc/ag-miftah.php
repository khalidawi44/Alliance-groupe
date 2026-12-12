<?php
/**
 * Étude de cas « Miftâh, la clé du Coran » sur /realisation-miftah.
 *
 * Même principe que /realisation-gwen (voir inc/ag-portfolio.php) : si aucune
 * page n'existe avec ce nom, on sert le gabarit templates/page-realisation-miftah.php
 * à la place de la 404. Rien n'est écrit en base. Si une vraie page est créée un
 * jour avec ce nom, WordPress la sert et ce bloc ne se déclenche jamais.
 *
 * Les images (assets/images/realisations/miftah-*.webp) sont facultatives : le
 * gabarit n'affiche que celles qui existent.
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'ag_is_realisation_miftah' ) ) {
	/** Sommes-nous sur l'étude de cas servie par ce module ? */
	function ag_is_realisation_miftah() {
		static $oui = null;
		if ( null !== $oui ) {
			return $oui;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		$oui = ( 'realisation-miftah' === trim( $path, '/' ) );
		return $oui;
	}
}

add_filter( 'pre_get_document_title', function ( $titre ) {
	return ag_is_realisation_miftah()
		? 'Miftâh, la clé du Coran : application éducative gratuite | Réalisation Alliance Groupe'
		: $titre;
}, 20 );

add_action( 'wp_head', function () {
	if ( ! ag_is_realisation_miftah() ) {
		return;
	}
	$desc = 'Application éducative gratuite pour apprendre l\'arabe du Coran : 6 niveaux, récitation vérifiée au micro avec diplôme, hadiths sourcés, 147 récitateurs. Conçue et hébergée par Alliance Groupe.';
	$url  = home_url( '/realisation-miftah' );
	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:type" content="article">' . "\n";
	echo '<meta property="og:title" content="Miftâh, la clé du Coran : une réalisation Alliance Groupe">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( file_exists( get_stylesheet_directory() . '/assets/images/realisations/miftah-maquette.webp' ) ) {
		echo '<meta property="og:image" content="' . esc_url( get_stylesheet_directory_uri() . '/assets/images/realisations/miftah-maquette.webp' ) . '">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}
}, 2 );

add_action( 'template_redirect', function () {
	if ( is_admin() || ! is_404() || ! ag_is_realisation_miftah() ) {
		return;
	}
	$gabarit = get_stylesheet_directory() . '/templates/page-realisation-miftah.php';
	if ( ! file_exists( $gabarit ) ) {
		return; // gabarit absent : on laisse la 404 normale.
	}
	global $wp_query;
	$wp_query->is_404 = false;
	status_header( 200 );
	include $gabarit;
	exit;
}, 5 );
