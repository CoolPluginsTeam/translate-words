<?php
/**
 * Shows the "Free vs Pro" tab of the Linguator settings.
 *
 * @package Linguator
 */

namespace Linguator\Settings\Controllers;

use Linguator\Settings\Header\Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tab lives at admin.php?page=lmat_settings&tab=free-vs-pro and compares the free plugin with Linguator Pro.
 * It is shown only while Linguator Pro is not installed. Like the MCP tab, it prints the settings header and its
 * own content, and keeps the React settings app off this tab.
 *
 * @since 2.2.6
 */
class Free_Vs_Pro_Tab {

	/**
	 * Tab key, used in the URL and the header.
	 *
	 * @var string
	 */
	const TAB = 'free-vs-pro';

	/**
	 * Linguator Pro pricing page linked from the tab.
	 *
	 * @var string
	 */
	const PRO_URL = 'https://linguator.com/pricing/?utm_source=twlmat_plugin&utm_medium=inside&utm_campaign=get_pro&utm_content=free_vs_pro';

	/**
	 * Tabs the React settings app switches in place; they need real links while this tab is open.
	 *
	 * @var string[]
	 */
	const APP_TABS = array( 'general', 'translation', 'switcher', 'advanced-settings' );

	/**
	 * Hooks the header tab, its content and its assets.
	 *
	 * @since 2.2.6
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'lmat_settings_header_tabs', array( __CLASS__, 'add_tab' ), 20, 1 );
		add_filter( 'lmat_render_languages_page', array( __CLASS__, 'render' ), 10, 3 );
		add_filter( 'lmat_frontend_settings_assets', array( __CLASS__, 'stop_app_assets' ), 10, 3 );
		add_filter( 'lmat_admin_settings_assets', array( __CLASS__, 'header_assets' ), 10, 3 );
	}

	/**
	 * Whether the tab is shown: only while Linguator Pro is not installed.
	 *
	 * @since 2.2.6
	 *
	 * @return bool
	 */
	private static function is_available() {
		return ! defined( 'LINGUATOR_PRO_VERSION' ) && current_user_can( 'manage_options' );
	}

	/**
	 * Whether a settings request is for this tab.
	 *
	 * @since 2.2.6
	 *
	 * @param mixed $tab Requested tab.
	 * @return bool
	 */
	private static function is_tab( $tab ) {
		return self::TAB === $tab && self::is_available() && function_exists( 'LMAT' );
	}

	/**
	 * Whether the current request opens this tab.
	 *
	 * @since 2.2.6
	 *
	 * @return bool
	 */
	private static function is_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which tab to show.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return 'lmat_settings' === $page && self::TAB === $tab;
	}

	/**
	 * Adds the tab at the end of the Linguator settings header.
	 *
	 * @since 2.2.6
	 *
	 * @param array $tabs Header tabs, keyed by tab name.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		if ( ! is_array( $tabs ) || ! self::is_available() ) {
			return $tabs;
		}

		$tabs[ self::TAB ] = array(
			'title'        => __( 'Free vs Pro', 'translate-words' ),
			'redirect'     => true,
			'redirect_url' => 'lmat_settings&tab=' . self::TAB,
		);

		// The React app is not loaded on this tab, so its in-place tabs become plain links.
		if ( self::is_screen() ) {
			foreach ( self::APP_TABS as $key ) {
				if ( isset( $tabs[ $key ] ) && is_array( $tabs[ $key ] ) ) {
					$tabs[ $key ]['redirect']     = true;
					$tabs[ $key ]['redirect_url'] = 'lmat_settings&tab=' . $key;
				}
			}
		}

		return $tabs;
	}

	/**
	 * Comparison rows.
	 *
	 * Every row is in Pro; `free` says whether it is in the free plugin too.
	 *
	 * @since 2.2.6
	 *
	 * @return array<int, array{label: string, free: bool}>
	 */
	private static function features() {
		return array(
			array(
				'label' => __( 'Unlimited languages', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'Language switcher (block, widget and menu)', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'Translate posts, pages, categories and tags', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'Theme and plugin string translation', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'Page builder support', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'AI translation with Google, Gemini and Chrome built-in AI', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'Bulk translation', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'MCP server for AI agents', 'translate-words' ),
				'free'  => true,
			),
			array(
				'label' => __( 'ChatGPT and OpenAI translation providers', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Translation Context for AI translations', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Glossary', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Retranslate changed content', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Same slug in every language', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Translate URL bases', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Site Scan to find and fix translation issues', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Product sync and attribute translation', 'translate-words' ),
				'free'  => false,
			),
			array(
				'label' => __( 'Premium support', 'translate-words' ),
				'free'  => false,
			),
		);
	}

	/**
	 * Prints a check or cross mark cell.
	 *
	 * @since 2.2.6
	 *
	 * @param bool $included Whether the feature is included.
	 * @return void
	 */
	private static function mark( $included ) {
		if ( $included ) {
			?>
			<td class="lmat-fvp-col">
				<span class="lmat-fvp-icon is-yes" aria-hidden="true">
					<svg viewBox="0 0 20 20" width="12" height="12" focusable="false"><path d="M4 10.5l4 4 8-9" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</span>
				<span class="screen-reader-text"><?php esc_html_e( 'Included', 'translate-words' ); ?></span>
			</td>
			<?php
			return;
		}
		?>
		<td class="lmat-fvp-col">
			<span class="lmat-fvp-icon is-no" aria-hidden="true">
				<svg viewBox="0 0 20 20" width="12" height="12" focusable="false"><path d="M6 6l8 8M14 6l-8 8" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>
			</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Not included', 'translate-words' ); ?></span>
		</td>
		<?php
	}

	/**
	 * Prints the Get Pro button.
	 *
	 * @since 2.2.6
	 *
	 * @return void
	 */
	private static function cta() {
		?>
		<a href="<?php echo esc_url( self::PRO_URL ); ?>" class="lmat-fvp-button" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Get Linguator Pro', 'translate-words' ); ?>
			<span aria-hidden="true">&rarr;</span>
		</a>
		<?php
	}

	/**
	 * Prints the settings header and the comparison on this tab.
	 *
	 * @since 2.2.6
	 *
	 * @param bool   $status       Whether the settings page renders its default content.
	 * @param string $selected_tab Requested settings tab.
	 * @param string $active_tab   Settings screen.
	 * @return bool False on this tab, so the default content is skipped.
	 */
	public static function render( $status, $selected_tab, $active_tab ) {
		if ( 'settings' !== $active_tab || ! self::is_tab( $selected_tab ) ) {
			return $status;
		}

		Header::get_instance( $selected_tab, LMAT()->model )->header();
		?>
		<div class="lmat-fvp">
			<div class="lmat-fvp-card lmat-fvp-hero">
				<div class="lmat-fvp-hero-text">
					<span class="lmat-fvp-eyebrow">
						<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true" focusable="false"><path d="M3 7.5l3.8 3L10 4.5l3.2 6 3.8-3-1.6 8H4.6z" fill="currentColor"/></svg>
						<?php esc_html_e( 'Upgrade to Pro', 'translate-words' ); ?>
					</span>
					<h2><?php esc_html_e( 'Linguator Free vs Pro', 'translate-words' ); ?></h2>
					<p><?php esc_html_e( 'Compare the features and choose the right plan for your multilingual website. Get more translation power, automation, and advanced options with Linguator Pro.', 'translate-words' ); ?></p>
				</div>
				<?php self::cta(); ?>
			</div>

			<div class="lmat-fvp-card lmat-fvp-compare">
				<table class="lmat-fvp-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Features', 'translate-words' ); ?></th>
							<th scope="col" class="lmat-fvp-col"><?php esc_html_e( 'Free', 'translate-words' ); ?></th>
							<th scope="col" class="lmat-fvp-col"><span class="lmat-fvp-pro-badge"><?php esc_html_e( 'Pro', 'translate-words' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( self::features() as $row ) : ?>
							<tr>
								<td class="lmat-fvp-label"><?php echo esc_html( $row['label'] ); ?></td>
								<?php
								self::mark( $row['free'] );
								self::mark( true );
								?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php

		return false;
	}

	/**
	 * Keeps the React settings app off this tab.
	 *
	 * @since 2.2.6
	 *
	 * @param bool   $status          Whether to enqueue the app.
	 * @param string $tab             Requested settings tab.
	 * @param bool   $is_settings_tab Whether this is a settings screen.
	 * @return bool
	 */
	public static function stop_app_assets( $status, $tab, $is_settings_tab ) {
		return $is_settings_tab && self::is_tab( $tab ) ? false : $status;
	}

	/**
	 * Loads the settings header assets and the tab style on this tab.
	 *
	 * @since 2.2.6
	 *
	 * @param bool   $status          Whether to enqueue the default settings assets.
	 * @param string $tab             Requested settings tab.
	 * @param bool   $is_settings_tab Whether this is a settings screen.
	 * @return bool
	 */
	public static function header_assets( $status, $tab, $is_settings_tab ) {
		if ( ! $is_settings_tab || ! self::is_tab( $tab ) ) {
			return $status;
		}

		Header::get_instance( $tab, LMAT()->model )->header_assets();

		wp_enqueue_style(
			'lmat-free-vs-pro',
			plugins_url( 'admin/assets/css/free-vs-pro.css', LINGUATOR_ROOT_FILE ),
			array( 'lmat-settings-header' ),
			LINGUATOR_VERSION
		);

		return false;
	}
}
