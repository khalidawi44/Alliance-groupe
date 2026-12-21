<?php
/**
 * AG Redirections — 301 des anciennes pages vers une page vivante.
 *
 * But : sortir du site les pages obsolètes SANS créer de 404 ni perdre le SEO.
 * On redirige par CHEMIN (marche même si la page est mise à la corbeille ensuite).
 *
 * ┌─ POUR AJOUTER / RETIRER UNE REDIRECTION ──────────────────────────────────┐
 * │ Édite $AG_REDIR ci-dessous : 'ancien-slug' => '/page-de-destination'.      │
 * │ Réversible : retire la ligne et l'ancienne page redevient accessible.      │
 * │ NE JAMAIS rediriger une page interne encore utilisée (connexion, espace-   │
 * │ client, paiement, prospection…).                                           │
 * └────────────────────────────────────────────────────────────────────────────┘
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'ag_redirections' ) ) {
	function ag_redirections() {
		return array(
			// Ancien slug (sans /)      => destination vivante
			'le-voyage'         => '/a-propos',
			'pourquoi-alliance' => '/a-propos',
			'programme-racines' => '/ambassadeurs',
			'jeune-avocat'      => '/wordpress-avocat',
			'guide-avocat'      => '/wordpress-avocat',
			// Conditions de vente : elles vivent dans la page Mentions légales.
			'cgv'                             => '/mentions-legales/#cgv',
			'conditions-generales-de-vente'   => '/mentions-legales/#cgv',
			'conditions'                      => '/mentions-legales/#cgv',
			'politique-de-confidentialite'    => '/confidentialite',
		);
	}
}

add_action( 'template_redirect', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) : '';
	$slug = trim( $path, '/' );
	if ( '' === $slug ) {
		return;
	}
	$map = ag_redirections();
	if ( isset( $map[ $slug ] ) ) {
		$dest = home_url( $map[ $slug ] );
		// Sécurité : jamais de boucle (la destination ne doit pas être un slug redirigé).
		if ( untrailingslashit( $dest ) !== untrailingslashit( home_url( '/' . $slug ) ) ) {
			wp_safe_redirect( $dest, 301 );
			exit;
		}
	}
}, 1 );

// ── Chargement du module de nettoyage de l'index (noindex des pages
//    utilitaires/internes + archives fines). Chargé ici car ce fichier inc/
//    est déjà requis par functions.php ET suivi par la synchro auto.
$ag_noindex_mod = get_stylesheet_directory() . '/inc/ag-seo-noindex.php';
if ( file_exists( $ag_noindex_mod ) ) {
	require_once $ag_noindex_mod;
}

// ── Articles longform : étoffe le contenu d'articles existants (profondeur SEO).
$ag_longform_mod = get_stylesheet_directory() . '/inc/ag-articles-longform.php';
if ( file_exists( $ag_longform_mod ) ) {
	require_once $ag_longform_mod;
}

// ── SEO local boost : approfondit les pages piliers locales + crée les pages
//    métier-local (restaurant, artisan, avocat, e-commerce) pour gagner la
//    longue traîne locale sans attendre l'ancienneté du domaine.
$ag_localboost_mod = get_stylesheet_directory() . '/inc/ag-seo-local-boost.php';
if ( file_exists( $ag_localboost_mod ) ) {
	require_once $ag_localboost_mod;
}

// ── Boutique : pages produit propres pour les templates (conformité Google
//    Merchant Center — vraie fiche produit avec prix + achat, schema Product).
$ag_shop_mod = get_stylesheet_directory() . '/inc/ag-shop-products.php';
if ( file_exists( $ag_shop_mod ) ) {
	require_once $ag_shop_mod;
}

// ── Article pilier sécurité : « Failles des thèmes & plugins WordPress ».
$ag_failles_mod = get_stylesheet_directory() . '/inc/ag-article-failles.php';
if ( file_exists( $ag_failles_mod ) ) {
	require_once $ag_failles_mod;
}

// ── Hero accueil : typo titre/sous-titre en 3 formats, injectee en CSS inline
//    dans le <head> (contourne le cache CDN 7 jours de style.css chez Hostinger).
$ag_herotypo_mod = get_stylesheet_directory() . '/inc/ag-hero-typo.php';
if ( file_exists( $ag_herotypo_mod ) ) {
	require_once $ag_herotypo_mod;
}

// ── Accueil : « Alliance Groupe en 52 secondes », vidéo présentée par l'égérie,
//    insérée sous le hero (après le bandeau défilant) sans toucher au template.
$ag_videopres_mod = get_stylesheet_directory() . '/inc/ag-video-presentation.php';
if ( file_exists( $ag_videopres_mod ) ) {
	require_once $ag_videopres_mod;
}

// ── Accueil : avis Google (étoiles réparées + bloc sobre quand l'API ne renvoie
//    aucun avis lisible). N'invente jamais d'avis. Voir CARTOGRAPHIE.md.
$ag_accueil_avis_mod = get_stylesheet_directory() . '/inc/ag-accueil-avis.php';
if ( file_exists( $ag_accueil_avis_mod ) ) {
	require_once $ag_accueil_avis_mod;
}
