<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GCook_Shortcodes {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
	}

	public static function register() {
		add_shortcode( 'graphin_cookies_politique', array( __CLASS__, 'policy' ) );
		add_shortcode( 'graphin_cookies_reglages', array( __CLASS__, 'settings_link' ) );

		// Shortcodes de Cookie Compliance, pour que les pages existantes restent intactes.
		if ( ! shortcode_exists( 'cookies_accepted' ) ) {
			add_shortcode( 'cookies_accepted', array( __CLASS__, 'accepted' ) );
		}
		if ( ! shortcode_exists( 'cookies_revoke' ) ) {
			add_shortcode( 'cookies_revoke', array( __CLASS__, 'settings_link' ) );
		}
		if ( ! shortcode_exists( 'cookies_policy_link' ) ) {
			add_shortcode( 'cookies_policy_link', array( __CLASS__, 'policy_link' ) );
		}
	}

	public static function settings_link( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title' => GCook_Options::get( 'reopen' ),
				'label' => '',
				'class' => '',
			),
			$atts
		);
		$label = '' !== $atts['label'] ? $atts['label'] : $atts['title'];
		return '<button type="button" class="gcook-open ' . esc_attr( $atts['class'] ) . '">' . esc_html( $label ) . '</button>';
	}

	public static function policy_link( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'title' => 'Politique de cookies',
				'link'  => '',
			),
			$atts
		);
		$url = $atts['link'] ? $atts['link'] : GCook_Options::page_url( 'policy_page' );
		if ( ! $url ) {
			$url = GCook_Options::page_url( 'privacy_page' );
		}
		if ( ! $url ) {
			return esc_html( $atts['title'] );
		}
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $atts['title'] ) . '</a>';
	}

	/**
	 * [cookies_accepted]…[/cookies_accepted] : contenu injecté seulement après consentement.
	 */
	public static function accepted( $atts, $content = '' ) {
		if ( '' === trim( (string) $content ) ) {
			return '';
		}
		return '<template data-gcook-cat="marketing">' . do_shortcode( $content ) . '</template>';
	}

	public static function policy() {
		$o        = GCook_Options::all();
		$cats     = GCook_Services::categories();
		$services = GCook_Services::for_policy();
		$months   = (int) $o['duration_months'];
		$privacy  = GCook_Options::page_url( 'privacy_page' );
		$legal    = GCook_Options::page_url( 'legal_page' );
		$site     = get_bloginfo( 'name' );
		$editor   = graphin_identity_get( 'legal_name', graphin_identity_get( 'org_name', $site ) );
		$email    = graphin_identity_get( 'email' );

		ob_start();
		?>
		<div class="gcook-policy">
			<p>Cette page explique quels cookies et traceurs peuvent être déposés sur votre appareil lorsque vous consultez <?php echo esc_html( $site ); ?>, à quoi ils servent et comment vous pouvez les accepter ou les refuser.</p>

			<h2>Qu’est-ce qu’un cookie ?</h2>
			<p>Un cookie est un petit fichier enregistré par votre navigateur. Il permet à un site, ou à un service tiers intégré au site, de reconnaître votre appareil. Certains sont nécessaires au fonctionnement du site. Les autres ne sont déposés qu’avec votre accord.</p>

			<h2>Votre choix</h2>
			<p>À votre première visite, un bandeau vous propose d’accepter, de refuser ou de choisir catégorie par catégorie. Refuser est aussi simple qu’accepter et n’empêche pas de consulter le site. Votre choix est conservé <?php echo esc_html( $months ); ?> mois, puis nous vous le redemandons.</p>
			<p>Vous pouvez modifier votre choix à tout moment : <?php echo self::settings_link( array( 'label' => 'modifier mes choix' ) ); // phpcs:ignore ?>. Le petit bouton rond en bas de l’écran donne aussi accès à ces réglages.</p>

			<h2>Les cookies utilisés sur ce site</h2>
			<?php
			foreach ( $cats as $cat_id => $cat ) :
				$rows = array();
				foreach ( $services as $svc ) {
					if ( $svc['cat'] === $cat_id ) {
						$rows[] = $svc;
					}
				}
				if ( ! $rows ) {
					continue;
				}
				?>
				<h3><?php echo esc_html( $cat['label'] ); ?></h3>
				<p><?php echo esc_html( $cat['desc'] ); ?></p>
				<div class="gcook-policy-scroll">
					<table>
						<thead>
							<tr>
								<th scope="col">Service</th>
								<th scope="col">Finalité</th>
								<th scope="col">Cookies</th>
								<th scope="col">Durée</th>
								<th scope="col">Éditeur</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $svc ) : ?>
								<tr>
									<td>
										<?php if ( $svc['privacy'] ) : ?>
											<a href="<?php echo esc_url( $svc['privacy'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $svc['name'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $svc['name'] ); ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $svc['purpose'] ); ?></td>
									<td><?php echo esc_html( $svc['cookies'] ); ?></td>
									<td><?php echo esc_html( $svc['duration'] ); ?></td>
									<td><?php echo esc_html( $svc['provider'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>

			<h2>Preuve de votre consentement</h2>
			<p>Lorsque vous faites un choix, nous enregistrons un identifiant aléatoire, la date, votre choix et une adresse IP tronquée. Ces informations servent uniquement à prouver que votre consentement a bien été recueilli. Elles sont supprimées au bout de <?php echo esc_html( (int) $o['log_months'] ); ?> mois.</p>

			<h2>Paramétrer votre navigateur</h2>
			<p>Vous pouvez aussi bloquer ou supprimer les cookies depuis les réglages de votre navigateur. La CNIL explique la marche à suivre sur <a href="https://www.cnil.fr/fr/cookies-et-autres-traceurs/comment-se-proteger/maitriser-votre-navigateur" target="_blank" rel="noopener">cnil.fr</a>.</p>

			<h2>Qui contacter</h2>
			<p>Le responsable de ces traitements est <?php echo esc_html( $editor ); ?><?php if ( $email ) : ?>, joignable à <a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esc_html( antispambot( $email ) ); ?></a><?php endif; ?>.<?php if ( $legal ) : ?> Ses coordonnées complètes figurent dans les <a href="<?php echo esc_url( $legal ); ?>">mentions légales</a>.<?php endif; ?></p>
			<?php if ( $privacy ) : ?>
				<p>Pour en savoir plus sur la façon dont nous traitons vos données personnelles, consultez notre <a href="<?php echo esc_url( $privacy ); ?>">politique de confidentialité</a>.</p>
			<?php endif; ?>

			<p><em>Dernière mise à jour : <?php echo esc_html( date_i18n( 'j F Y', (int) get_option( 'gcook_policy_updated', time() ) ) ); ?></em></p>
		</div>
		<?php
		return ob_get_clean();
	}
}
