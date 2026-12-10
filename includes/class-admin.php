<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GCook_Admin {

	const PAGE = 'graphin-cookies';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_gcook_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_gcook_export', array( 'GCook_Log', 'export_csv' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . GCOOK_BASENAME, array( __CLASS__, 'links' ) );
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">Réglages</a>' );
		return $links;
	}

	public static function menu() {
		add_options_page( 'Graph’in Cookies', 'Cookies (Graph’in)', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".gcook-color").wpColorPicker();$("input[name=color_mode]").on("change",function(){$(".gcook-manual").toggle(this.value==="manual");});});' );
		wp_add_inline_style( 'wp-color-picker', '.gcook-admin .form-table th{width:240px}.gcook-swatches{display:flex;gap:10px;flex-wrap:wrap;margin:6px 0}.gcook-swatch{display:flex;align-items:center;gap:6px;font-size:12px}.gcook-swatch i{display:inline-block;width:26px;height:26px;border-radius:3px;border:1px solid #c3c4c7}.gcook-stats{display:flex;gap:12px;flex-wrap:wrap;margin:12px 0 20px}.gcook-stats div{background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:12px 18px;min-width:140px}.gcook-stats strong{display:block;font-size:22px}.gcook-admin textarea.code{width:100%;max-width:720px}' );
	}

	private static function tabs() {
		return array(
			'bandeau'   => 'Bandeau',
			'services'  => 'Services',
			'apparence' => 'Apparence',
			'registre'  => 'Registre',
		);
	}

	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'bandeau'; // phpcs:ignore
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'bandeau';
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.' );
		}
		check_admin_referer( 'gcook_save' );
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'bandeau';
		$in  = wp_unslash( $_POST ); // phpcs:ignore
		$o   = GCook_Options::all();
		$new = array();

		if ( 'bandeau' === $tab ) {
			$defaults = GCook_Options::defaults();
			foreach ( GCook_I18n::EDITABLE as $k ) {
				foreach ( array( $k, $k . '_en' ) as $key ) {
					if ( isset( $in[ $key ] ) ) {
						$v = 'message' === $k ? sanitize_textarea_field( $in[ $key ] ) : sanitize_text_field( $in[ $key ] );
						// Seul le message français peut rester vide ; les autres reprennent la valeur par défaut.
						$new[ $key ] = ( '' !== $v || 'message' === $key ) ? $v : $defaults[ $key ];
					}
				}
			}
			$new['duration_months'] = isset( $in['duration_months'] ) ? max( 1, min( 13, absint( $in['duration_months'] ) ) ) : 6;
			$new['policy_page']     = isset( $in['policy_page'] ) ? absint( $in['policy_page'] ) : 0;
			if ( ! empty( $in['bump_revision'] ) ) {
				$new['revision'] = (int) $o['revision'] + 1;
			}
		}

		if ( 'services' === $tab ) {
			$new['ga4_id']        = isset( $in['ga4_id'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', $in['ga4_id'] ) ) : '';
			$new['gtm_id']        = isset( $in['gtm_id'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', $in['gtm_id'] ) ) : '';
			$new['meta_pixel_id'] = isset( $in['meta_pixel_id'] ) ? preg_replace( '/[^0-9]/', '', $in['meta_pixel_id'] ) : '';
			foreach ( array( 'svc_youtube', 'svc_vimeo', 'svc_maps', 'svc_trustindex', 'svc_recaptcha', 'declare_ga', 'declare_meta' ) as $k ) {
				$new[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
			}
			$new['custom_patterns'] = isset( $in['custom_patterns'] ) ? sanitize_textarea_field( $in['custom_patterns'] ) : '';
			$cat                    = isset( $in['extra_code_cat'] ) ? sanitize_key( $in['extra_code_cat'] ) : 'analytics';
			$new['extra_code_cat']  = in_array( $cat, array( 'analytics', 'marketing', 'external' ), true ) ? $cat : 'analytics';
			if ( current_user_can( 'unfiltered_html' ) ) {
				$new['extra_head_code'] = isset( $in['extra_head_code'] ) ? (string) $in['extra_head_code'] : '';
				$new['extra_body_code'] = isset( $in['extra_body_code'] ) ? (string) $in['extra_body_code'] : '';
			}
		}

		if ( 'apparence' === $tab ) {
			$layout             = isset( $in['layout'] ) ? sanitize_key( $in['layout'] ) : 'box';
			$new['layout']      = in_array( $layout, array( 'bar', 'box', 'modal' ), true ) ? $layout : 'box';
			$new['color_mode']  = ( isset( $in['color_mode'] ) && 'manual' === $in['color_mode'] ) ? 'manual' : 'auto';
			$new['reopen_button'] = empty( $in['reopen_button'] ) ? 0 : 1;
			foreach ( array( 'color_bg', 'color_text', 'color_primary', 'color_border' ) as $k ) {
				if ( isset( $in[ $k ] ) ) {
					$c = sanitize_hex_color( $in[ $k ] );
					if ( $c ) {
						$new[ $k ] = $c;
					}
				}
			}
		}

		if ( 'registre' === $tab ) {
			$new['log_enabled'] = empty( $in['log_enabled'] ) ? 0 : 1;
			$new['log_months']  = isset( $in['log_months'] ) ? max( 1, min( 60, absint( $in['log_months'] ) ) ) : 13;
		}

		GCook_Options::update( $new );
		update_option( 'gcook_policy_updated', time(), false );

		// Vide les caches de page connus pour que le bandeau à jour soit servi.
		do_action( 'gcook_settings_saved' );
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'tab' => $tab, 'updated' => 1 ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	private static function text( $name, $label, $value, $desc = '' ) {
		echo '<tr><th scope="row"><label for="gcook-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="regular-text" id="gcook-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		if ( $desc ) {
			echo '<p class="description">' . wp_kses_post( $desc ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function check( $name, $label, $value, $desc = '' ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( 1, (int) $value, false ) . '> ' . wp_kses_post( $desc ) . '</label></td></tr>';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = GCook_Options::all();
		$tab = self::current_tab();
		?>
		<div class="wrap gcook-admin">
			<h1>Graph’in Cookies <small style="font-size:12px;color:#646970">v<?php echo esc_html( GCOOK_VERSION ); ?></small></h1>
			<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore ?>
				<div class="notice notice-success is-dismissible"><p>Réglages enregistrés.</p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( self::tabs() as $id => $label ) : ?>
					<a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::PAGE . '&tab=' . $id ) ); ?>" class="nav-tab <?php echo $tab === $id ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="gcook_save">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<?php wp_nonce_field( 'gcook_save' ); ?>
				<table class="form-table" role="presentation">
				<?php
				switch ( $tab ) {
					case 'services':
						self::render_services( $o );
						break;
					case 'apparence':
						self::render_appearance( $o );
						break;
					case 'registre':
						self::render_log( $o );
						break;
					default:
						self::render_banner( $o );
				}
				?>
				</table>
				<?php submit_button( 'Enregistrer' ); ?>
			</form>

			<?php if ( 'registre' === $tab ) : ?>
				<?php self::render_log_table(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Les champs de texte du bandeau, pour une langue ($suffix : '' ou '_en'). */
	private static function banner_texts( $o, $suffix, array $desc = array() ) {
		$labels = array(
			'title'     => 'Titre',
			'message'   => 'Message',
			'accept'    => 'Bouton accepter',
			'refuse'    => 'Bouton refuser',
			'customize' => 'Bouton personnaliser',
			'save'      => 'Bouton enregistrer',
			'skip'      => 'Lien « continuer sans accepter »',
			'reopen'    => 'Libellé de réouverture',
		);
		foreach ( $labels as $k => $label ) {
			$name = $k . $suffix;
			if ( 'message' === $k ) {
				echo '<tr><th scope="row"><label for="gcook-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><textarea class="large-text" rows="4" id="gcook-' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $o[ $name ] ) . '</textarea></td></tr>';
				continue;
			}
			self::text( $name, $label, $o[ $name ], isset( $desc[ $k ] ) ? $desc[ $k ] : '' );
		}
	}

	private static function render_banner( $o ) {
		self::banner_texts(
			$o,
			'',
			array(
				'refuse' => 'La CNIL demande que refuser soit aussi simple qu’accepter : les deux boutons ont le même aspect.',
				'skip'   => 'Placé en haut du bandeau. Il vaut refus.',
				'reopen' => 'Texte du bouton rond et du shortcode <code>[graphin_cookies_reglages]</code>.',
			)
		);

		if ( GCook_I18n::is_multilingual() ) {
			echo '<tr><th scope="row" colspan="2"><h2>Textes en anglais</h2><p class="description">Affichés sur les pages qui ne sont pas en français.</p></th></tr>';
			self::banner_texts( $o, '_en' );
		}

		echo '<tr><th scope="row"><label for="gcook-duration">Durée de conservation du choix</label></th><td><input type="number" min="1" max="13" id="gcook-duration" name="duration_months" value="' . esc_attr( $o['duration_months'] ) . '" class="small-text"> mois<p class="description">La CNIL recommande 6 mois. 13 mois maximum.</p></td></tr>';

		echo '<tr><th scope="row"><label for="gcook-policy">Page politique de cookies</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => 'policy_page',
				'id'                => 'gcook-policy',
				'selected'          => (int) $o['policy_page'],
				'show_option_none'  => '— Aucune —',
				'option_none_value' => 0,
			)
		);
		echo '<p class="description">Le shortcode <code>[graphin_cookies_politique]</code> génère le contenu à partir des services déclarés.</p></td></tr>';

		echo '<tr><th scope="row">Pages légales</th><td>';
		echo Graphin_Identity_Admin::summary( array( 'privacy_page', 'legal_page', 'legal_name', 'email' ) ); // phpcs:ignore
		echo '<p class="description">Ces pages ne sont jamais modifiées par l’extension, elles sont seulement mises en lien. Elles viennent de la fiche d’identité commune aux extensions Graph’in.</p></td></tr>';

		self::check( 'bump_revision', 'Redemander le consentement', 0, 'Cocher pour que tous les visiteurs voient à nouveau le bandeau (à faire si vous ajoutez un service). Version actuelle : ' . (int) $o['revision'] . '.' );
	}

	private static function render_services( $o ) {
		echo '<tr><th colspan="2"><h2 style="margin:0">Outils posés par l’extension</h2><p class="description" style="font-weight:400">Renseignez un identifiant pour que l’extension charge l’outil elle-même, seulement après accord. Laissez vide si l’outil est déjà installé ailleurs (WPCode, thème) : il sera bloqué automatiquement.</p></th></tr>';
		self::text( 'ga4_id', 'Google Analytics 4', $o['ga4_id'], 'Exemple : G-ABC123XYZ' );
		self::text( 'gtm_id', 'Google Tag Manager', $o['gtm_id'], 'Exemple : GTM-ABC1234' );
		self::text( 'meta_pixel_id', 'Pixel Meta', $o['meta_pixel_id'], 'Identifiant numérique du pixel.' );
		self::check( 'declare_ga', 'Analytics installé ailleurs', $o['declare_ga'], 'Mentionner Google Analytics dans la politique de cookies même sans identifiant ici.' );
		self::check( 'declare_meta', 'Pixel Meta installé ailleurs', $o['declare_meta'], 'Mentionner le pixel Meta dans la politique de cookies même sans identifiant ici.' );

		echo '<tr><th colspan="2"><h2 style="margin:0">Contenus externes bloqués jusqu’à accord</h2></th></tr>';
		self::check( 'svc_youtube', 'YouTube', $o['svc_youtube'], 'Vidéos intégrées (y compris dans Enfold).' );
		self::check( 'svc_vimeo', 'Vimeo', $o['svc_vimeo'], 'Vidéos intégrées.' );
		self::check( 'svc_maps', 'Google Maps', $o['svc_maps'], 'Cartes intégrées et élément carte d’Enfold.' );
		self::check( 'svc_trustindex', 'Trustindex', $o['svc_trustindex'], 'Widgets d’avis Google.' );
		self::check( 'svc_recaptcha', 'Google reCAPTCHA', $o['svc_recaptcha'], 'Mentionné comme nécessaire (sécurité des formulaires), il n’est jamais bloqué.' );

		echo '<tr><th scope="row"><label for="gcook-custom">Autres domaines à bloquer</label></th><td><textarea class="large-text code" rows="4" id="gcook-custom" name="custom_patterns" placeholder="hotjar.com | analytics">' . esc_textarea( $o['custom_patterns'] ) . '</textarea><p class="description">Un domaine par ligne, suivi de sa catégorie : <code>analytics</code>, <code>marketing</code> ou <code>external</code>.</p></td></tr>';

		$disabled = current_user_can( 'unfiltered_html' ) ? '' : ' disabled';
		echo '<tr><th colspan="2"><h2 style="margin:0">Scripts collés à la main</h2><p class="description" style="font-weight:400">Repris automatiquement depuis Cookie Compliance s’il y en avait. Ils ne s’exécutent qu’après accord pour la catégorie choisie.</p></th></tr>';
		echo '<tr><th scope="row"><label for="gcook-cat">Catégorie</label></th><td><select id="gcook-cat" name="extra_code_cat">';
		foreach ( array(
			'analytics' => 'Mesure d’audience',
			'marketing' => 'Publicité et réseaux sociaux',
			'external'  => 'Contenus externes',
		) as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $o['extra_code_cat'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row"><label for="gcook-head">Dans le &lt;head&gt;</label></th><td><textarea class="large-text code" rows="6" id="gcook-head" name="extra_head_code"' . $disabled . '>' . esc_textarea( $o['extra_head_code'] ) . '</textarea></td></tr>'; // phpcs:ignore
		echo '<tr><th scope="row"><label for="gcook-body">Avant &lt;/body&gt;</label></th><td><textarea class="large-text code" rows="6" id="gcook-body" name="extra_body_code"' . $disabled . '>' . esc_textarea( $o['extra_body_code'] ) . '</textarea></td></tr>'; // phpcs:ignore
	}

	private static function render_appearance( $o ) {
		$p = GCook_Colors::palette();
		$d = GCook_Colors::detect();

		echo '<tr><th scope="row">Disposition</th><td>';
		foreach ( array(
			'box'   => 'Carte en bas à gauche',
			'bar'   => 'Barre en bas de page',
			'modal' => 'Fenêtre au centre',
		) as $k => $label ) {
			echo '<label style="margin-right:18px"><input type="radio" name="layout" value="' . esc_attr( $k ) . '" ' . checked( $o['layout'], $k, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</td></tr>';

		echo '<tr><th scope="row">Couleurs</th><td>';
		echo '<label style="margin-right:18px"><input type="radio" name="color_mode" value="auto" ' . checked( $o['color_mode'], 'auto', false ) . '> Reprendre celles du site</label>';
		echo '<label><input type="radio" name="color_mode" value="manual" ' . checked( $o['color_mode'], 'manual', false ) . '> Choisir moi-même</label>';
		echo '<p class="description">Couleurs détectées (source : ' . esc_html( $d['source'] ) . ') et appliquées actuellement :</p><div class="gcook-swatches">';
		foreach ( array(
			'bg'         => 'Fond',
			'text'       => 'Texte',
			'primary'    => 'Principale',
			'on_primary' => 'Texte des boutons',
			'border'     => 'Bordures',
		) as $k => $label ) {
			echo '<span class="gcook-swatch"><i style="background:' . esc_attr( $p[ $k ] ) . '"></i>' . esc_html( $label ) . ' <code>' . esc_html( $p[ $k ] ) . '</code></span>';
		}
		echo '</div></td></tr>';

		$hide = 'manual' === $o['color_mode'] ? '' : ' style="display:none"';
		foreach ( array(
			'color_bg'      => 'Fond',
			'color_text'    => 'Texte',
			'color_primary' => 'Couleur principale',
			'color_border'  => 'Bordures',
		) as $k => $label ) {
			echo '<tr class="gcook-manual"' . $hide . '><th scope="row">' . esc_html( $label ) . '</th><td><input type="text" class="gcook-color" name="' . esc_attr( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '"></td></tr>'; // phpcs:ignore
		}

		self::check( 'reopen_button', 'Bouton de réouverture', $o['reopen_button'], 'Afficher un petit bouton rond en bas à gauche pour revenir sur son choix. Si vous le masquez, placez <code>[graphin_cookies_reglages]</code> dans le pied de page.' );
	}

	private static function render_log( $o ) {
		self::check( 'log_enabled', 'Registre des consentements', $o['log_enabled'], 'Conserver une preuve anonymisée de chaque choix.' );
		echo '<tr><th scope="row"><label for="gcook-logm">Durée de conservation</label></th><td><input type="number" min="1" max="60" id="gcook-logm" name="log_months" value="' . esc_attr( $o['log_months'] ) . '" class="small-text"> mois</td></tr>';
	}

	private static function render_log_table() {
		$s      = GCook_Log::stats();
		$rate   = $s['total'] ? round( 100 * $s['accept_all'] / $s['total'] ) : 0;
		$export = wp_nonce_url( admin_url( 'admin-post.php?action=gcook_export' ), 'gcook_export' );
		$labels = array(
			'accept_all'     => 'Tout accepté',
			'refuse_all'     => 'Tout refusé',
			'skip'           => 'Continuer sans accepter',
			'custom'         => 'Choix personnalisé',
			'grant_external' => 'Contenu externe autorisé',
		);
		?>
		<h2>30 derniers jours</h2>
		<div class="gcook-stats">
			<div><strong><?php echo (int) $s['total']; ?></strong>choix enregistrés</div>
			<div><strong><?php echo (int) $s['accept_all']; ?></strong>tout accepté (<?php echo (int) $rate; ?> %)</div>
			<div><strong><?php echo (int) $s['refuse_all']; ?></strong>refus</div>
			<div><strong><?php echo (int) $s['custom']; ?></strong>choix personnalisés</div>
		</div>
		<p><a class="button" href="<?php echo esc_url( $export ); ?>">Exporter le registre (CSV)</a></p>
		<table class="widefat striped">
			<thead><tr><th>Date (UTC)</th><th>Identifiant</th><th>Action</th><th>Choix</th><th>Version</th><th>IP tronquée</th><th>Page</th></tr></thead>
			<tbody>
			<?php
			$rows = GCook_Log::latest( 50 );
			if ( ! $rows ) {
				echo '<tr><td colspan="7">Aucun choix enregistré pour le moment.</td></tr>';
			}
			foreach ( $rows as $r ) {
				$choices = json_decode( $r['choices'], true );
				$txt     = array();
				if ( is_array( $choices ) ) {
					foreach ( $choices as $k => $v ) {
						$txt[] = $k . ' ' . ( $v ? '✓' : '✗' );
					}
				}
				echo '<tr><td>' . esc_html( $r['created'] ) . '</td><td><code>' . esc_html( substr( $r['consent_id'], 0, 8 ) ) . '…</code></td><td>' . esc_html( isset( $labels[ $r['action'] ] ) ? $labels[ $r['action'] ] : $r['action'] ) . '</td><td>' . esc_html( implode( ' · ', $txt ) ) . '</td><td>' . (int) $r['revision'] . '</td><td>' . esc_html( $r['ip_anon'] ) . '</td><td>' . esc_html( $r['url'] ) . '</td></tr>';
			}
			?>
			</tbody>
		</table>
		<?php
	}
}
