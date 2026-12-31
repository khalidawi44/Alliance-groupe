<?php
/**
 * AG Sitemap de secours : le plan du site pour Google, quand le plugin SEO n'en sert aucun.
 *
 * LE PROBLEME
 * robots.txt annonce « Sitemap: /sitemap_index.xml ». Quand Yoast est actif, le thème
 * lui laisse la main. Mais si le sitemap de Yoast est désactivé dans ses réglages, ou si
 * ses règles de réécriture n'ont pas été rafraîchies, l'adresse répond 404 : Google n'a
 * alors plus aucun plan du site et indexe au hasard.
 *
 * CE QUE FAIT CE MODULE
 * Il ne touche à rien tant que le plugin SEO répond (celui-ci sert son plan et quitte
 * avant ce module). Seulement si l'adresse demandée est un plan du site et que personne
 * ne l'a servie, il sert lui-même le plan (pages et articles publiés, hors pages de
 * remerciement). Dès que Yoast répond de nouveau, il s'efface. L'index pointe vers
 * /ag-sitemap.xml parce que WordPress redirige /sitemap.xml vers /wp-sitemap.xml.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'ag_sitemap_secours_servir' ) ) {
	add_action( 'template_redirect', 'ag_sitemap_secours_servir', 5 );

	function ag_sitemap_secours_servir() {
		// Si le plugin SEO sert le plan, il a déjà répondu et quitté bien avant ce point :
		// arriver ici sur une de ces adresses veut dire que personne ne l'a servie.
		$path    = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
		$connues = array( 'sitemap.xml', 'sitemap_index.xml', 'wp-sitemap.xml', 'ag-sitemap.xml' );
		if ( ! in_array( $path, $connues, true ) ) {
			return;
		}

		while ( ob_get_level() ) {
			ob_end_clean();
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'Cache-Control: public, max-age=3600' );

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

		if ( 'sitemap_index.xml' === $path ) {
			echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			echo '<sitemap><loc>' . esc_url( home_url( '/ag-sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( wp_date( 'Y-m-d' ) ) . '</lastmod></sitemap>' . "\n";
			echo '</sitemapindex>';
			exit;
		}

		// Jamais dans le plan : les pages mises en noindex par le thème (espaces clients,
		// outils internes, remerciements), les pages mortes ou redirigées, et toute page
		// que Yoast a marquée noindex. Un plan qui liste du noindex fait râler Google.
		$exclues = array_merge(
			function_exists( 'ag_noindex_slugs' ) ? ag_noindex_slugs() : array( 'merci-rdv', 'merci-achat' ),
			array(
				'le-voyage', 'boutique', 'rendez-vous', 'stripe-checkout-result', 'prospection', 'programme-ambassadeur',
				// Doublons dont la page canonique est ailleurs : le plan ne liste que l'adresse canonique.
				'bureau-marrakech', 'bureau-nantes', 'bureau-naples', 'pourquoi-alliance', 'guide-avocat', 'jeune-avocat'
			)
		);
		$deja = array();
		$garder = function ( $item ) use ( $exclues, &$deja ) {
			if ( in_array( $item->post_name, $exclues, true ) ) {
				return false;
			}
			if ( '1' === (string) get_post_meta( $item->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
				return false;
			}
			$url = get_permalink( $item );
			if ( isset( $deja[ $url ] ) ) {
				return false;
			}
			$deja[ $url ] = true;
			return true;
		};
		$pages   = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_modified', 'sort_order' => 'DESC' ) );
		$posts   = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'modified', 'order' => 'DESC' ) );

		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		echo '<url><loc>' . esc_url( home_url( '/' ) ) . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>' . "\n";
		foreach ( (array) $pages as $page ) {
			if ( ! $garder( $page ) ) {
				continue;
			}
			echo '<url><loc>' . esc_url( get_permalink( $page ) ) . '</loc><lastmod>' . esc_html( get_the_modified_date( 'Y-m-d', $page ) ) . '</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>' . "\n";
		}
		foreach ( (array) $posts as $post_item ) {
			if ( ! $garder( $post_item ) ) {
				continue;
			}
			echo '<url><loc>' . esc_url( get_permalink( $post_item ) ) . '</loc><lastmod>' . esc_html( get_the_modified_date( 'Y-m-d', $post_item ) ) . '</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>' . "\n";
		}
		echo '</urlset>';
		exit;
	}
}
