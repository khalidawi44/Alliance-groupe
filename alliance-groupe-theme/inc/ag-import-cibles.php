<?php
/**
 * ag-import-cibles.php : IMPORT PAR COLLAGE de cibles dans le CRM.
 * ---------------------------------------------------------------------------
 * POURQUOI : la chaîne s'arrêtait faute de prospects joignables (tous les
 * prospects avec email avaient fini la séquence, les autres n'ont pas d'email).
 * Il n'existait aucun moyen d'ajouter d'un coup une liste de cibles vérifiées à
 * la main. Cet écran en est un : on colle une liste, elle entre dans le CRM
 * (sans doublon), et Hugo l'écrit depuis l'adresse du site, avec son plafond
 * du jour et son lien de désinscription.
 *
 * FORMAT, une cible par ligne, séparée par des points-virgules :
 *   Nom ; Ville ; Activité ; Email ; Site ; Constat
 * Le constat est facultatif : une phrase vraie et vérifiable que Hugo citera.
 *
 * CASE « déjà contactés à la main » : les cibles entrent dans le CRM avec le
 * statut « contacté » et la séquence de Hugo marquée terminée, pour qu'il ne
 * leur réécrive pas.
 *
 * Aucune donnée de prospect n'est dans le dépôt (il est public) : seul ce code y
 * est, les listes sont collées dans l'écran et vivent dans la base du site.
 *
 * @package Alliance_Groupe_Theme
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_submenu_page(
		'ag-prospects', 'Importer des cibles', '📥 Importer des cibles',
		'manage_options', 'ag-import-cibles', 'ag_import_cibles_ecran'
	);
}, 34 );

if ( ! function_exists( 'ag_import_cibles_traiter' ) ) {
	/**
	 * Traite le texte collé.
	 *
	 * @param string $texte  les lignes collées
	 * @param bool   $deja   true si les cibles ont déjà été contactées à la main
	 * @return array         ajoutes, maj, refus (liste de phrases)
	 */
	function ag_import_cibles_traiter( $texte, $deja ) {
		$bilan  = array( 'ajoutes' => 0, 'maj' => 0, 'refus' => array() );
		$extras = array(); // signature => champs à poser après l'ajout
		$lignes = preg_split( '/\r\n|\r|\n/', (string) $texte );

		foreach ( $lignes as $n => $ligne ) {
			$ligne = trim( $ligne );
			if ( '' === $ligne || 0 === strpos( $ligne, '#' ) ) { continue; }
			$num = $n + 1;
			$c   = array_pad( array_map( 'trim', explode( ';', $ligne ) ), 6, '' );
			list( $nom, $ville, $metier, $email, $site, $constat ) = $c;

			$nom   = sanitize_text_field( $nom );
			$ville = sanitize_text_field( $ville );
			if ( '' === $nom ) { $bilan['refus'][] = 'Ligne ' . $num . ' : nom manquant.'; continue; }

			$email = strtolower( sanitize_email( $email ) );
			if ( '' !== $email ) {
				if ( ! is_email( $email ) || false !== strpos( $email, 'exemple.' ) || false !== strpos( $email, 'example.' ) ) {
					$bilan['refus'][] = 'Ligne ' . $num . ' (' . $nom . ') : adresse email invalide.'; continue;
				}
				if ( function_exists( 'ag_closer_email_bloque' ) && ag_closer_email_bloque( $email ) ) {
					$bilan['refus'][] = 'Ligne ' . $num . ' (' . $nom . ') : adresse écartée (la maison ou la liste « ne jamais démarcher »).'; continue;
				}
			}
			if ( '' !== $site && 0 !== strpos( $site, 'http' ) ) { $site = 'https://' . $site; }
			$site    = '' !== $site ? esc_url_raw( $site ) : '';
			$metier  = sanitize_text_field( $metier );
			$constat = sanitize_text_field( $constat );
			if ( function_exists( 'mb_substr' ) ) { $constat = mb_substr( $constat, 0, 220 ); } else { $constat = substr( $constat, 0, 220 ); }

			$sig  = function_exists( 'ag_prospect_sig' ) ? ag_prospect_sig( $nom, $ville ) : strtolower( $nom . '|' . $ville );
			$deja_la = function_exists( 'ag_prospect_find' ) ? ag_prospect_find( $nom, $ville, '' ) : null;

			if ( $deja_la ) {
				$bilan['maj']++;
			} else {
				$ok = function_exists( 'ag_prospect_add_record' ) ? ag_prospect_add_record( array(
					'name'    => $nom,
					'city'    => $ville,
					'type'    => $metier,
					'email'   => $email,
					'website' => $site,
					'source'  => 'import-collage',
					'notes'   => 'Cible vérifiée à la main, importée le ' . current_time( 'd/m/Y' ) . '.',
				) ) : false;
				if ( ! $ok ) { $bilan['refus'][] = 'Ligne ' . $num . ' (' . $nom . ') : refusée (prospect ignoré ou déjà présent).'; continue; }
				$bilan['ajoutes']++;
			}
			$extras[ $sig ] = array( 'email' => $email, 'website' => $site, 'type' => $metier, 'constat' => $constat );
		}

		if ( $extras ) {
			$list = (array) get_option( 'ag_prospects', array() );
			foreach ( $list as $k => $p ) {
				$sig = function_exists( 'ag_prospect_sig' ) ? ag_prospect_sig( $p['name'] ?? '', $p['city'] ?? '' ) : strtolower( ( $p['name'] ?? '' ) . '|' . ( $p['city'] ?? '' ) );
				if ( ! isset( $extras[ $sig ] ) ) { continue; }
				$x = $extras[ $sig ];
				// On complète seulement ce qui est vide : rien de saisi n'est écrasé.
				foreach ( array( 'email', 'website', 'type', 'constat' ) as $champ ) {
					if ( '' !== $x[ $champ ] && '' === trim( (string) ( $p[ $champ ] ?? '' ) ) ) { $list[ $k ][ $champ ] = $x[ $champ ]; }
				}
				if ( $deja ) {
					$list[ $k ]['status']          = 'contacte';
					$list[ $k ]['closer_step']     = 4;      // séquence de Hugo finie : il ne réécrit pas
					$list[ $k ]['closer_last']     = time();
					$list[ $k ]['contact_count']   = max( 1, (int) ( $p['contact_count'] ?? 0 ) );
					$list[ $k ]['last_contact']    = current_time( 'd/m/Y' );
					$list[ $k ]['last_contact_ts'] = time();
					$list[ $k ]['last_channel']    = 'email';
					if ( empty( $p['date_contact'] ) ) { $list[ $k ]['date_contact'] = current_time( 'd/m/Y' ); }
				}
			}
			update_option( 'ag_prospects', array_values( $list ) );
		}
		return $bilan;
	}
}

if ( ! function_exists( 'ag_import_cibles_ecran' ) ) {
	function ag_import_cibles_ecran() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$bilan = null;
		if ( isset( $_POST['ag_import_go'] ) && check_admin_referer( 'ag_import_cibles' ) ) {
			$bilan = ag_import_cibles_traiter( wp_unslash( $_POST['liste'] ?? '' ), ! empty( $_POST['deja'] ) );
		}
		?>
		<div class="wrap">
			<h1>📥 Importer des cibles</h1>
			<p class="description" style="max-width:62em">
				Colle une liste, une cible par ligne, séparée par des points-virgules :
				<code>Nom ; Ville ; Activité ; Email ; Site ; Constat</code>. Le constat est facultatif :
				une phrase vraie et vérifiable que Hugo citera. Les doublons sont ignorés, rien de saisi n'est écrasé.
				Une ligne qui commence par # est ignorée.
			</p>
			<?php if ( is_array( $bilan ) ) : ?>
				<div class="notice notice-info" style="max-width:62em"><p>
					<strong><?php echo (int) $bilan['ajoutes']; ?></strong> cible(s) ajoutée(s),
					<strong><?php echo (int) $bilan['maj']; ?></strong> déjà présente(s) complétée(s).
				</p>
				<?php if ( $bilan['refus'] ) : ?>
					<ul style="list-style:disc;padding-left:22px">
					<?php foreach ( $bilan['refus'] as $r ) : ?><li><?php echo esc_html( $r ); ?></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>
				</div>
			<?php endif; ?>
			<form method="post">
				<?php wp_nonce_field( 'ag_import_cibles' ); ?>
				<p><textarea name="liste" rows="14" style="width:100%;max-width:62em;font-family:monospace"
					placeholder="Dupont Maçonnerie ; Nantes ; Maçonnerie ; contact@exemple-entreprise.fr ; https://dupont-maconnerie.fr ; les mentions légales sont introuvables"></textarea></p>
				<p><label><input type="checkbox" name="deja" value="1">
					Ces cibles ont <strong>déjà été contactées à la main</strong> : Hugo ne leur écrit pas</label></p>
				<p><button class="button button-primary" name="ag_import_go" value="1">Importer</button></p>
			</form>
		</div>
		<?php
	}
}
