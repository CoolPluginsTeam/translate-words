<?php
/**
 * Shows the Pro-only tabs (Glossary, Site Scan) in the Linguator settings header.
 *
 * @package Linguator
 */

namespace Linguator\Settings\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds "Glossary" and "Site Scan" to the settings header with a Pro badge while Linguator Pro is not installed.
 * Each tab (admin.php?page=lmat_settings&tab=glossary or tab=scan) is a server tab: the React settings app draws
 * the layout and its sidebar, and this class prints a card that explains the feature and links to Linguator Pro.
 *
 * Linguator Pro adds the real tabs with the same keys, so nothing here runs once Pro is active.
 *
 * @since 2.2.6
 */
class Pro_Feature_Tabs {

	/**
	 * Linguator Pro pricing page; utm_content is set per feature.
	 *
	 * @var string
	 */
	const PRO_URL = 'https://linguator.com/pricing/?utm_source=twlmat_plugin&utm_medium=inside&utm_campaign=get_pro';

	/**
	 * Tab keys, kept apart from tabs() so hooks can be added before translations load (init).
	 *
	 * @var string[]
	 */
	const TAB_KEYS = array( 'glossary', 'scan' );

	/**
	 * Hooks the header tabs, their content and their assets.
	 *
	 * @since 2.2.6
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'lmat_settings_header_tabs', array( __CLASS__, 'add_tabs' ), 15, 1 );
		add_filter( 'lmat_settings_server_tabs', array( __CLASS__, 'add_server_tabs' ), 10, 1 );
		foreach ( self::TAB_KEYS as $key ) {
			add_action( 'lmat_settings_tab_content_' . $key, array( __CLASS__, 'render' ), 10, 0 );
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_style' ), 10, 0 );
	}

	/**
	 * The Pro features, keyed by tab name.
	 *
	 * @since 2.2.6
	 *
	 * @return array<string, array{title: string, description: string, features: string[]}>
	 */
	private static function tabs() {
		return array(
			'glossary' => array(
				'title'       => __( 'Glossary', 'translate-words' ),
				'description' => __( 'Define how important words and phrases are translated, or kept unchanged, every time your content is translated.', 'translate-words' ),
				'features'    => array(
					__( 'Set the preferred translation of a term for each language', 'translate-words' ),
					__( 'Keep brand and product names unchanged', 'translate-words' ),
					__( 'Add context so terms are translated the right way', 'translate-words' ),
					__( 'Used by Gemini, ChatGPT, Google and Chrome built-in AI translation', 'translate-words' ),
					__( 'Import and export terms with CSV', 'translate-words' ),
				),
			),
			'scan'     => array(
				'title'       => __( 'Site Scan', 'translate-words' ),
				'description' => __( 'Check every language of your site for translation and setup issues, and fix each one with a clear next step.', 'translate-words' ),
				'features'    => array(
					__( 'Find missing and outdated translations', 'translate-words' ),
					__( 'Find untranslated strings', 'translate-words' ),
					__( 'Check menus and block theme navigation', 'translate-words' ),
					__( 'Check the language switcher setup', 'translate-words' ),
					__( 'Check URL and permalink settings', 'translate-words' ),
					__( 'Check Elementor and WooCommerce content', 'translate-words' ),
				),
			),
		);
	}

	/**
	 * Whether the tabs are shown: only while Linguator Pro is not installed.
	 *
	 * @since 2.2.6
	 *
	 * @return bool
	 */
	private static function is_available() {
		return ! defined( 'LINGUATOR_PRO_VERSION' ) && current_user_can( 'manage_options' );
	}

	/**
	 * The tab opened by the current request when it is one of these tabs, '' otherwise.
	 *
	 * @since 2.2.6
	 *
	 * @return string
	 */
	private static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which tab to show.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return 'lmat_settings' === $page && isset( self::tabs()[ $tab ] ) ? $tab : '';
	}

	/**
	 * Adds Glossary and Site Scan at the end of the header, just before Free vs Pro.
	 *
	 * @since 2.2.6
	 *
	 * @param array $tabs Header tabs, keyed by tab name.
	 * @return array
	 */
	public static function add_tabs( $tabs ) {
		if ( ! is_array( $tabs ) || ! self::is_available() ) {
			return $tabs;
		}

		// Added at the end; Free vs Pro is added after them (priority 20).
		foreach ( self::tabs() as $key => $tab ) {
			$tabs[ $key ] = array(
				'title'        => $tab['title'],
				'badge'        => __( 'Pro', 'translate-words' ),
				'redirect'     => true,
				'redirect_url' => 'lmat_settings&tab=' . $key,
			);
		}

		return $tabs;
	}

	/**
	 * Lets the React settings app draw these tabs with its layout and sidebar.
	 *
	 * @since 2.2.6
	 *
	 * @param string[] $tabs Tabs whose main column is printed by PHP.
	 * @return string[]
	 */
	public static function add_server_tabs( $tabs ) {
		if ( ! is_array( $tabs ) || ! self::is_available() ) {
			return $tabs;
		}

		return array_merge( $tabs, self::TAB_KEYS );
	}

	/**
	 * Prints the feature card in the main column of the open tab.
	 *
	 * @since 2.2.6
	 *
	 * @return void
	 */
	public static function render() {
		$key = self::current_tab();
		if ( '' === $key || ! self::is_available() ) {
			return;
		}

		$tab     = self::tabs()[ $key ];
		$pro_url = add_query_arg( 'utm_content', $key, self::PRO_URL );
		?>
		<div class="lmat-fvp lmat-pro-feature">
			<div class="lmat-fvp-card lmat-fvp-hero">
				<div class="lmat-fvp-hero-text">
					<span class="lmat-fvp-eyebrow">
						<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3 7.5l3.8 3L10 4.5l3.2 6 3.8-3-1.6 8H4.6z" fill="currentColor"/></svg>
						<?php esc_html_e( 'Pro feature', 'translate-words' ); ?>
					</span>
					<h2><?php echo esc_html( $tab['title'] ); ?></h2>
					<p><?php echo esc_html( $tab['description'] ); ?></p>
				</div>
				<a href="<?php echo esc_url( $pro_url ); ?>" class="lmat-fvp-button" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Buy Linguator Pro', 'translate-words' ); ?>
					<span aria-hidden="true">&rarr;</span>
				</a>
			</div>

			<div class="lmat-fvp-card lmat-pro-feature-list">
				<h3><?php esc_html_e( 'What you get', 'translate-words' ); ?></h3>
				<ul>
					<?php foreach ( $tab['features'] as $feature ) : ?>
						<li>
							<span class="lmat-fvp-icon is-yes" aria-hidden="true">
								<svg viewBox="0 0 20 20" width="12" height="12" focusable="false"><path d="M4 10.5l4 4 8-9" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
							</span>
							<?php echo esc_html( $feature ); ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="lmat-pro-feature-more">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=lmat_settings&tab=free-vs-pro' ) ); ?>"><?php esc_html_e( 'Compare Free vs Pro', 'translate-words' ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Loads the card style on these tabs.
	 *
	 * @since 2.2.6
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		if ( '' === self::current_tab() || ! self::is_available() ) {
			return;
		}

		wp_enqueue_style(
			'lmat-free-vs-pro',
			plugins_url( 'admin/assets/css/free-vs-pro.css', LINGUATOR_ROOT_FILE ),
			array(),
			LINGUATOR_VERSION
		);
	}
}
