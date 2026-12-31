<?php
/**
 * AG SEO Meta, complement : titres et descriptions corriges par page.
 *
 * Reprend l'audit Search Console : descriptions manquantes, titres doublonnes
 * ou trop longs, une page principale par metier. Les valeurs de ce fichier
 * passent APRES le catalogue de ag-seo-meta.php (priorite 30 contre 20).
 * Titres : 60 caracteres environ, descriptions : 160 maximum.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Catalogue : slug => array( titre sans suffixe, description ou chaine vide ).
 * Une description vide laisse celle de Yoast ou du catalogue principal.
 */
function ag_seo_extra_map() {
	return array(
		'audit-securite' => array( 'Audit sécurité informatique à Nantes', 'Audit de sécurité de votre site à Nantes : test gratuit en 1 minute, rapport PDF clair en 48 h et recommandations concrètes. Sans jargon, confidentiel.' ),
		'service-ia' => array( 'Agence IA et automatisation pour PME à Nantes', 'Agence d\'automatisation IA pour PME à Nantes : assistants, devis instantané, prospection et workflows. Gains de temps mesurables. Audit gratuit.' ),
		'audit-seo' => array( 'Audit SEO gratuit de votre site en 30 secondes', 'Audit SEO gratuit : référencement, vitesse, mobile, sécurité et accessibilité (RGAA) analysés en 30 secondes. Score sur 100 et PDF imprimable.' ),
		'tester-mon-site' => array( 'Tester la sécurité de mon site gratuitement', 'Testez la sécurité de votre site gratuitement : score en 30 secondes et nombre de failles exposées. Diagnostic non intrusif, trois niveaux d\'audit.' ),
		'templates-wordpress' => array( 'Templates WordPress gratuits en français', 'Cinq templates WordPress gratuits et 100 % français : avocat, restaurant, artisan, coach, barber. Choisissez votre métier, téléchargez, personnalisez.' ),
		'atelier' => array( 'Atelier IA : devis, maquette et sécurité en un clic', 'Atelier IA d\'Alliance Groupe : chiffrez un projet, faites refaire votre site, sécurisez-le et créez du contenu. Chaque outil s\'ouvre en un clic.' ),
		'alliance-groupe' => array( 'Alliance Groupe, studio web et sécurité à Nantes', 'Alliance Groupe, studio web et sécurité à Nantes : audit, reprise et création de site, maintenance. Un seul interlocuteur, du conseil à la livraison.' ),
		'composants' => array( 'Composants web gratuits : boutons, cartes, loaders', 'Composants web gratuits : boutons, cartes, loaders, fonds. Configurez les couleurs, copiez le HTML et le CSS ou téléchargez le ZIP.' ),
		'composants-web' => array( 'Bibliothèque de composants CSS et HTML gratuits', 'Bibliothèque de composants web gratuits : boutons, cartes, loaders, fonds. Configurez les couleurs, copiez le code ou téléchargez le ZIP.' ),
		'consultation' => array( 'Consultation en visio avec un expert web', 'Un appel en visio, concret et sans jargon : on analyse votre situation et vous repartez avec un plan d\'action clair. Paiement sécurisé via PayPal.' ),
		'conformite-accessibilite' => array( 'Mise en conformité accessibilité RGAA', 'Accessibilité RGAA obligatoire pour les sites marchands depuis juin 2025 : test, correction des points bloquants et rapport avant et après. Score gratuit.' ),
		'site-pirate' => array( 'Site piraté : que faire et qui appeler', 'Site piraté, redirigé ou signalé par Google ? Les 5 premiers gestes, un diagnostic clair et un devis avant tout travail. Nantes et toute la France.' ),
		'maintenance' => array( 'Maintenance de site WordPress dès 29 €/mois', 'Maintenance de site : mises à jour, sauvegardes quotidiennes, surveillance et sécurité. Trois formules à 29, 59 et 99 € par mois, sans engagement.' ),
		'resilience-ransomware' => array( 'Test de résilience ransomware pour PME', 'Simulation de ransomware sans toucher à vos données : sauvegardes, antivirus, temps d\'arrêt. Rapport clair et plan d\'action dès 490 €, réponse sous 24 h.' ),
		'wordpress-domicile' => array( 'Thème WordPress pour aide à domicile : template gratuit', 'Thème WordPress gratuit en français pour l\'aide à domicile et les services à la personne : prestations, zones d\'intervention, devis avec crédit d\'impôt.' ),
		'studio' => array( 'Studio créatif : vidéos et images pro gratuites', 'Créez une vidéo ou une image pro en quelques secondes et partagez-la directement. Gratuit pour tous, 10 % de commission pour les ambassadeurs.' ),
		'sur-mesure' => array( 'Site sur-mesure haut de gamme sur devis', 'Un site unique conçu de A à Z : style, couleurs, sections et fonctionnalités à votre image. Sur devis, au-delà des Sites Express (1490 €).' ),
		'creation-site-internet-artisan-nantes' => array( 'Création de site internet pour artisan à Nantes', 'Création de site internet pour artisan et BTP à Nantes : plombier, électricien, maçon, menuisier. Un site qui inspire confiance et fait sonner le téléphone.' ),
		'creation-site-internet-restaurant-nantes' => array( 'Création de site internet pour restaurant à Nantes', 'Création de site pour restaurant à Nantes : photos, menu, avis et réservations sur mobile. Un site rapide qui transforme les curieux en clients.' ),
		'creation-site-internet-nantes' => array( 'Création de site internet à Nantes', 'Création de site internet à Nantes : studio web et cybersécurité, sites professionnels rapides, sécurisés et bien référencés. Devis gratuit.' ),
		'creation-site-e-commerce-nantes' => array( 'Création de site e-commerce à Nantes', 'Création de site e-commerce à Nantes : une boutique rapide, sécurisée et pensée pour vendre, sans rame ni piratage. Devis gratuit.' ),
		'creation-site-internet-saint-nazaire' => array( 'Création de site internet à Saint-Nazaire', 'Création de site internet à Saint-Nazaire pour les commerces et PME du bassin nazairien : rapide, sécurisé et bien référencé. Devis gratuit.' ),
		'creation-site-internet-avocat-nantes' => array( 'Site internet pour avocat et profession libérale à Nantes', 'Site internet pour avocat, notaire, expert-comptable ou thérapeute à Nantes : un site clair et conforme qui rassure et fait prendre rendez-vous.' ),
		'creation-site-avocat-nantes' => array( 'Créer le site d\'un cabinet d\'avocat à Nantes (guide 2026)', '' ),
		'mentions-legales' => array( 'Mentions légales et CGV', 'Mentions légales et conditions générales de vente d\'Alliance Groupe, studio web et sécurité à Nantes.' ),
		'confidentialite' => array( 'Politique de confidentialité', 'Politique de confidentialité d\'Alliance Groupe : données collectées, finalités, durées de conservation et exercice de vos droits.' ),
		'cookies' => array( 'Cookies et préférences', 'Gérez vos préférences de cookies sur le site Alliance Groupe : accepter, refuser ou personnaliser vos choix à tout moment.' ),
		'livraison' => array( 'Politique de livraison', 'Politique de livraison d\'Alliance Groupe : délais et modalités de livraison de vos sites et prestations.' ),
		'retours' => array( 'Politique de retour', 'Politique de retour d\'Alliance Groupe : conditions applicables à vos achats de sites et de prestations.' ),
		'realisation-elagage' => array( 'L.A Environnement : site d\'élagage à Vertou', 'Réalisation Alliance Groupe pour un arboriste-grimpeur de Vertou : un site qui change avec le jour et la saison et prend les urgences jour et nuit.' ),
		'realisation-gwen' => array( 'Gwen Services : aide à domicile à Nantes', '' ),
		'devis-instant' => array( 'Devis instantané de site internet', 'Décrivez votre projet à la voix ou au clavier : pack adapté, prix fixe et délai de livraison tout de suite. Sans rendez-vous, sans attente.' ),
		'fait-par-lia' => array( 'Fait par l\'IA : le journal public de notre IA', 'Le journal public de notre IA : tout ce que l\'intelligence artificielle réalise chaque jour sur ce site, en toute transparence.' ),
		'refais-mon-site' => array( 'Refais mon site par l\'IA en 60 secondes', 'Collez l\'adresse de votre site : notre IA vous montre en 60 secondes à quoi il pourrait ressembler, modernisé. Gratuit, sans inscription.' ),
		'reserver' => array( 'Réserver un rendez-vous', 'Réservez un rendez-vous avec Alliance Groupe pour parler de votre site, de sa sécurité ou de votre projet. Studio web à Nantes, réponse sous 24 h.' ),
		'candidature-ambassadeur' => array( 'Devenir ambassadeur : 10 % de commission à vie', 'Devenez ambassadeur Alliance Groupe : 10 % de commission à vie sur chaque site vendu. Gratuit, 100 % en ligne, candidature en 30 secondes.' ),
		'a-propos' => array( 'À propos : studio web indépendant à Nantes', 'Alliance Groupe, studio web indépendant à Nantes. Audit de sécurité, création de sites, maintenance. Un seul interlocuteur, du conseil à la livraison.' ),
		'ambassadeurs' => array( 'Programme ambassadeurs : 10 % de commission', 'Rejoignez le programme ambassadeurs Alliance Groupe : vendez nos services digitaux et touchez 10 % de commission, payés via PayPal. Inscription gratuite.' ),
		'notre-fondateur' => array( 'Fabrizio, fondateur d\'Alliance Groupe à Nantes', 'Fabrizio, fondateur d\'Alliance Groupe : né à Naples, installé à Nantes. Studio indépendant, un seul interlocuteur du conseil à la livraison.' ),
		'sites-express' => array( 'Sites Express : site pro livré en quelques jours', 'Commandez votre site en ligne : packs à prix fixe (490 €, 890 €, 1490 €), paiement sécurisé, livraison rapide. Vous briefez, on livre, sans rendez-vous.' ),
		'securite-informatique-pme-nantes' => array( 'Sécurité informatique PME à Nantes : audit et NIS2', 'Audit de sécurité pour PME à Nantes : test gratuit en 1 minute, rapport complet, Diagnostic Expert sous 24 h. Loi NIS2 publiée le 24 décembre 2026.' ),
		'wordpress-coach' => array( 'Thème WordPress pour coach : template gratuit', 'Thème WordPress gratuit en français pour coach, consultant et thérapeute : accompagnements, témoignages, prise de rendez-vous. Version premium sur-mesure.' ),
		'wordpress-artisan' => array( 'Thème WordPress pour artisan : template gratuit', 'Thème WordPress gratuit en français pour artisans du bâtiment : plombier, électricien, menuisier, maçon. Prestations et zones d\'intervention incluses.' ),
		'wordpress-avocat' => array( 'Thème WordPress pour avocat : template conforme', '' ),
		'wordpress-restaurant' => array( 'Thème WordPress pour restaurant : template gratuit', '' ),
		'wordpress-association' => array( 'Thème WordPress pour association : template gratuit', '' ),
		'wordpress-barber' => array( 'Thème WordPress pour barber et coiffeur : template gratuit', '' ),
		'automatisation-gagner-15-heures-semaine-ia' => array( 'Automatisation : gagner 15 heures par semaine grâce à l\'IA', 'L\'automatisation par l\'IA peut vous faire gagner jusqu\'à 15 heures par semaine sur les tâches répétitives. Outils et stratégies pour une PME.' ),
		'boutons-composants-css-gratuits' => array( 'Boutons et composants CSS gratuits à copier', '' ),
		'choisir-agence-web-nantes-2026' => array( 'Comment choisir son agence web à Nantes en 2026', '' ),
		'combien-de-temps-creer-site-web' => array( 'Combien de temps pour créer un site web en 2026 ?', '' ),
		'cout-absence-presence-digitale' => array( 'Combien coûte l\'absence de présence digitale ?', '' ),
		'cout-commercial-vs-site-web-optimise' => array( 'Coût d\'un commercial ou d\'un site web optimisé', '' ),
		'debutant-ia-deleguer-gestion-web-gain-temps' => array( 'Déléguer sa gestion web à l\'IA : 10 heures gagnées par semaine', 'Vous gérez votre site le soir et le week-end ? Pourquoi confier votre gestion web à une agence fait gagner jusqu\'à 10 heures par semaine.' ),
		'erreurs-fatales-tuent-visibilite-en-ligne' => array( 'Les 7 erreurs fatales qui tuent votre visibilité en ligne', 'De l\'absence de stratégie SEO au site non responsive, ces 7 erreurs courantes détruisent votre visibilité digitale. Comment les corriger.' ),
		'failles-theme-plugin-wordpress' => array( 'Failles WordPress : Avada, Elementor, Slider Revolution', 'Avada, Elementor Pro, Slider Revolution : des failles critiques touchent des thèmes et plugins très répandus. Êtes-vous exposé et comment vous protéger.' ),
		'ia-revolution-generation-leads-2025' => array( 'Comment l\'IA révolutionne la génération de leads', 'Chatbots, automatisation, personnalisation : comment l\'intelligence artificielle transforme la génération de leads pour les entreprises.' ),
		'meilleure-agence-web-nantes' => array( 'Meilleure agence de création de site à Nantes', 'Vous cherchez la meilleure agence de création de site internet à Nantes ? Les critères objectifs pour bien choisir votre prestataire.' ),
		'nis2-pme-concernee-2026' => array( 'NIS2 : votre PME est-elle concernée ? Guide 2026', '' ),
		'nom-domaine-hebergement-2026' => array( 'Nom de domaine et hébergement : bien choisir en 2026', '' ),
		'phishing-proteger-pme' => array( 'Phishing : protéger votre PME des arnaques par email', '' ),
		'pme-sans-site-web-perdent-clients' => array( 'Pourquoi les PME sans site web perdent des clients', '' ),
		'pourquoi-mon-site-napparait-pas-google' => array( 'Pourquoi mon site n\'apparaît pas sur Google ?', '' ),
		'prix-site-internet-nantes-2026' => array( 'Combien coûte un site internet à Nantes en 2026 ?', '' ),
		'prix-site-internet-professionnel-2026' => array( 'Combien coûte un site internet professionnel en 2026 ?', 'Site vitrine, e-commerce, sur-mesure : les vrais prix d\'un site internet professionnel en 2026, ce qui fait varier le tarif et les pièges à éviter.' ),
		'ransomware-que-faire' => array( 'Ransomware : que faire si votre entreprise est touchée ?', '' ),
		'refonte-site-internet-nantes' => array( 'Refonte de site internet à Nantes : quand le refaire ?', '' ),
		'sauvegardes-regle-3-2-1' => array( 'Sauvegardes : la règle 3-2-1 expliquée simplement', '' ),
		'seo-local-concurrents-volent-clients-google' => array( 'SEO local : vos concurrents vous volent des clients', 'Hors du top 3 de Google sur vos recherches locales, vos concurrents captent la majorité des clients. Comment réagir avec le SEO local.' ),
		'signes-site-web-fait-fuir-clients' => array( '5 signes que votre site web fait fuir vos clients', '' ),
		'site-internet-artisan-prix' => array( 'Site internet pour artisan : prix et fonctionnalités utiles', '' ),
		'site-internet-restaurant-nantes' => array( 'Site internet pour restaurant à Nantes : attirer des clients', '' ),
		'site-lent-comment-accelerer' => array( 'Pourquoi votre site est lent et comment l\'accélérer', '' ),
		'site-web-ne-genere-aucun-lead-raisons-solutions' => array( 'Site web sans lead : les 6 raisons et les solutions', '' ),
		'site-web-securise-comment-savoir' => array( 'Votre site web est-il sécurisé ? 5 signes à vérifier', '' ),
		'site-wordpress-coach-sportif-guide' => array( 'Site WordPress pour coach sportif : remplir son agenda', 'Coach sportif, mental ou bien-être : comment créer un site WordPress qui transforme les visiteurs en clients. Structure, fonctionnalités, réservation.' ),
		'template-wordpress-ou-sur-mesure' => array( 'Template WordPress ou site sur-mesure : que choisir ?', '' ),
		'vitrine-ou-ecommerce' => array( 'Site vitrine ou e-commerce : lequel choisir ?', '' ),
		'wordpress-est-il-securise' => array( 'WordPress est-il sécurisé ? Comment le blinder', '' ),
		'avis-clients' => array( '', 'Ce que disent les clients d\'Alliance Groupe, studio web et sécurité à Nantes. Leurs retours sur nos sites, audits et accompagnements.' ),
		'plan-du-site' => array( '', 'Plan du site d\'Alliance Groupe : toutes les pages rangées par pôle, sécurité, création de site, maintenance, guides et outils gratuits.' ),
		'template-premium-artisan' => array( '', 'Thème WordPress premium (fichier .zip) pour artisan du bâtiment. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'template-premium-association' => array( '', 'Thème WordPress premium (fichier .zip) pour association ou ONG. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'template-premium-avocat' => array( '', 'Thème WordPress premium (fichier .zip) pour cabinet d\'avocats ou notaire. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'template-premium-barber' => array( '', 'Thème WordPress premium (fichier .zip) pour barbershop et coiffeur. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'template-premium-coach' => array( '', 'Thème WordPress premium (fichier .zip) pour coach et thérapeute. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'template-premium-restaurant' => array( '', 'Thème WordPress premium (fichier .zip) pour restaurant, bistrot ou café. Modèles de pages inclus et modifiables, à télécharger et installer.' ),
		'articles' => array( 'Articles et guides pour PME : site web, sécurité, IA', 'Guides pratiques pour PME : création de site, sécurité informatique, NIS2, référencement local et automatisation par l\'IA. Par Alliance Groupe à Nantes.' ),
	);
}

/** Valeurs pour la page courante, ou null. */
function ag_seo_extra_courant() {
	static $res = false;
	if ( false !== $res ) return $res;
	$res = null;
	if ( is_admin() ) return $res;
	if ( is_home() && ! is_front_page() ) {
		$slug = 'articles';
	} elseif ( is_front_page() || ! is_singular() ) {
		return $res;
	} else {
		$slug = (string) get_post_field( 'post_name' );
	}
	$map  = ag_seo_extra_map();
	if ( '' === $slug || ! isset( $map[ $slug ] ) ) return $res;
	$t = $map[ $slug ][0];
	$s = ' | Alliance Groupe';
	if ( '' !== $t && function_exists( 'mb_strlen' ) && mb_strlen( $t . $s ) <= 62 ) {
		$t .= $s;
	}
	$res = array( 'title' => $t, 'desc' => $map[ $slug ][1] );
	return $res;
}

function ag_seo_extra_title( $t ) {
	$v = ag_seo_extra_courant();
	return ( $v && '' !== $v['title'] ) ? $v['title'] : $t;
}
function ag_seo_extra_desc( $d ) {
	$v = ag_seo_extra_courant();
	return ( $v && '' !== $v['desc'] ) ? $v['desc'] : $d;
}
add_filter( 'wpseo_title', 'ag_seo_extra_title', 30 );
add_filter( 'wpseo_opengraph_title', 'ag_seo_extra_title', 30 );
add_filter( 'wpseo_twitter_title', 'ag_seo_extra_title', 30 );
add_filter( 'wpseo_metadesc', 'ag_seo_extra_desc', 30 );
add_filter( 'wpseo_opengraph_desc', 'ag_seo_extra_desc', 30 );
add_filter( 'wpseo_twitter_description', 'ag_seo_extra_desc', 30 );

// Sans Yoast : le titre du document passe par ce filtre.
add_filter( 'document_title_parts', function ( $parts ) {
	if ( defined( 'WPSEO_VERSION' ) ) return $parts;
	$v = ag_seo_extra_courant();
	if ( $v && '' !== $v['title'] ) $parts = array( 'title' => $v['title'] );
	return $parts;
}, 30 );

// Quand ce fichier fournit la description, le hook de secours du theme
// (functions.php, section 8) ne doit pas en ecrire une seconde.
add_filter( 'ag_skip_legacy_meta_description', function ( $skip ) {
	$v = ag_seo_extra_courant();
	return ( $v && '' !== $v['desc'] ) ? true : $skip;
} );
