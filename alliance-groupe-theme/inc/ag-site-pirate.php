<?php
/**
 * Page « Site piraté » (/site-pirate) : création automatique, une seule fois.
 * Contenu : templates/page-site-pirate.php. Titre et description : ag-seo-meta-extra.php.
 *
 * @package Alliance_Groupe_Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'init', function () {
	if ( 1 === (int) get_option( 'ag_site_pirate_page' ) ) return;
	if ( ! get_page_by_path( 'site-pirate' ) ) {
		$id = wp_insert_post( array(
			'post_title'   => 'Site piraté : que faire ?',
			'post_name'    => 'site-pirate',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '',
		) );
		if ( ! $id || is_wp_error( $id ) ) return;
		update_post_meta( $id, '_wp_page_template', 'templates/page-site-pirate.php' );
	}
	update_option( 'ag_site_pirate_page', 1 );
}, 20 );
