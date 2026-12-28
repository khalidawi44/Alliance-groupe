<?php
/**
 * Accueil : section « Aegis système » (carte 3D de l'architecture).
 *
 * Presente la carte interactive publique (assets/systeme/index.html) sur la
 * page d'accueil, sans modifier le gabarit : la section s'accroche, comme les
 * avis, au chargement de template-parts/atelier-gallery, donc juste apres les
 * offres et les avis. Un apercu fixe de la carte (la page publique en mode
 * ?static=1 : une image calculee puis arret du dessin, aucun mouvement) charge
 * seulement quand la section approche de l'ecran, et un bouton vers la carte
 * complete, qui s'ouvre dans sa propre page.
 *
 * La carte d'origine (assets/architecture/), celle qui porte le nom de
 * Fabrice Doucet, reste volontairement hors de portee : aucun lien nulle part,
 * absente du plan du site, balise noindex. Seuls ceux qui ont l'adresse y
 * accedent. Ne jamais la lier depuis ce module.
 *
 * Mobile : une colonne, image pleine largeur, bouton de 48 px de haut.
 * Aucun mouvement : rien a couper pour prefers-reduced-motion.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'ag_accueil_systeme_section' ) ) {

	function ag_accueil_systeme_section() {
		static $done = false;
		if ( $done || is_admin() || ! is_front_page() ) {
			return;
		}
		$done = true;

		$base = get_template_directory_uri() . '/assets/systeme/';
		$url  = $base;
		$img  = $base . 'index.html?static=1';
		?>
<section class="ag-sys" id="aegis-systeme" aria-labelledby="ag-sys-t">
	<div class="ag-sys__in">
		<div class="ag-sys__txt">
			<p class="ag-sys__kick">Sous le capot</p>
			<h2 id="ag-sys-t" class="ag-sys__titre">Aegis système</h2>
			<p class="ag-sys__sub">Soixante modules réels, de la prospection à la signature du contrat, en passant par la voix, la vente en ligne et la sécurité. Une carte en trois dimensions pour voir comment tout est relié et pourquoi.</p>
			<a class="ag-sys__btn" href="<?php echo esc_url( $url ); ?>">Explorer la carte en 3D</a>
		</div>
		<div class="ag-sys__vis">
			<iframe src="<?php echo esc_url( $img ); ?>" title="" loading="lazy" tabindex="-1" aria-hidden="true"></iframe>
			<a class="ag-sys__ov" href="<?php echo esc_url( $url ); ?>" aria-label="Explorer la carte en 3D, Aegis système"></a>
		</div>
	</div>
</section>
<style id="ag-sys-css">
.ag-sys{padding:clamp(48px,8vw,92px) 20px;background:#04060f;color:#e9eefc;border-top:1px solid rgba(212,180,92,.18)}
.ag-sys__in{max-width:1120px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:clamp(24px,4vw,56px);align-items:center}
.ag-sys__kick{margin:0 0 10px;font-size:.78rem;letter-spacing:.24em;text-transform:uppercase;color:#d4b45c;font-weight:700}
.ag-sys__titre{margin:0 0 14px;font-size:clamp(1.7rem,4vw,2.6rem);line-height:1.1;font-weight:800;color:#fff}
.ag-sys__sub{margin:0 0 26px;color:#b9c2d6;font-size:1.02rem;line-height:1.6}
.ag-sys__btn{display:inline-flex;align-items:center;min-height:48px;padding:0 26px;border-radius:100px;background:linear-gradient(120deg,#d4b45c,#f4d06f);color:#1a1206;font-weight:700;text-decoration:none}
.ag-sys__btn:hover{filter:brightness(1.06)}
.ag-sys__btn:focus-visible,.ag-sys__ov:focus-visible{outline:3px solid #f4d06f;outline-offset:3px}
.ag-sys__vis{position:relative;display:block;border-radius:16px;overflow:hidden;border:1px solid rgba(212,180,92,.28);box-shadow:0 18px 60px rgba(0,0,0,.55);aspect-ratio:4/3;background:#04060f}
.ag-sys__vis iframe{position:absolute;inset:0;width:100%;height:100%;border:0;pointer-events:none;background:#04060f}
.ag-sys__ov{position:absolute;inset:0;display:block;border-radius:16px}
@media(max-width:900px){.ag-sys__in{grid-template-columns:minmax(0,1fr)}.ag-sys__vis{order:-1}}
</style>
		<?php
	}
}

/* Juste apres les avis (priorite 5), avant l'Atelier IA, sur l'accueil seulement. */
add_action( 'get_template_part_template-parts/atelier-gallery', 'ag_accueil_systeme_section', 8 );
