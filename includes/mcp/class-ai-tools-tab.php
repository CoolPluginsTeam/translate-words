<?php
/**
 * Shows the Linguator MCP screen as the "MCP" tab of the Linguator settings.
 *
 * @package Linguator
 */

namespace Linguator\Mcp\Admin;

use Linguator\Settings\Header\Header;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tab lives at admin.php?page=lmat_settings&tab=mcp. Like the Supported Blocks tab, it prints the
 * Linguator settings header, then the MCP screen, and keeps the React settings app off this tab.
 *
 * @since 2.3.0
 */
class AI_Tools_Tab {

	/**
	 * Tabs the React settings app switches in place; they need real links while this tab is open.
	 *
	 * @since 2.3.0
	 * @var string[]
	 */
	const APP_TABS = array( 'general', 'translation', 'switcher', 'advanced-settings' );

	/**
	 * Hooks the header tab, its content and its assets.
	 *
	 * @since 2.3.0
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'lmat_settings_header_tabs', array( __CLASS__, 'add_tab' ), 10, 1 );
		add_filter( 'lmat_settings_tabs', array( __CLASS__, 'add_menu_item' ), 15, 1 );
		add_filter( 'lmat_render_languages_page', array( __CLASS__, 'render' ), 10, 3 );
		add_filter( 'lmat_frontend_settings_assets', array( __CLASS__, 'stop_app_assets' ), 10, 3 );
		add_filter( 'lmat_admin_settings_assets', array( __CLASS__, 'header_assets' ), 10, 3 );
	}

	/**
	 * URL of the tab.
	 *
	 * @since 2.3.0
	 *
	 * @return string
	 */
	public static function target_url() {
		return class_exists( 'LMAT_MCP_Tools_Page' ) ? \LMAT_MCP_Tools_Page::url() : admin_url( 'admin.php?page=lmat_settings&tab=mcp' );
	}

	/**
	 * Whether the MCP module is loaded and the current user may connect.
	 *
	 * @since 2.3.0
	 *
	 * @return bool
	 */
	private static function is_available() {
		return class_exists( 'LMAT_MCP_Tools_Page' ) && class_exists( 'LMAT_MCP_Ability_Access' ) && \LMAT_MCP_Ability_Access::can_connect();
	}

	/**
	 * Whether a settings request is for this tab.
	 *
	 * @since 2.3.0
	 *
	 * @param mixed $tab Requested tab.
	 * @return bool
	 */
	private static function is_tab( $tab ) {
		return \LMAT_MCP_Tools_Page::TAB === $tab && self::is_available() && function_exists( 'LMAT' );
	}

	/**
	 * Adds the tab to the Linguator settings header.
	 *
	 * @since 2.3.0
	 *
	 * @param array $tabs Header tabs, keyed by tab name.
	 * @return array
	 */
	public static function add_tab( $tabs ) {
		if ( ! is_array( $tabs ) || ! self::is_available() ) {
			return $tabs;
		}

		$tabs[ \LMAT_MCP_Tools_Page::TAB ] = array(
			'title'        => __( 'MCP', 'translate-words' ),
			'redirect'     => true,
			'redirect_url' => \LMAT_MCP_Tools_Page::HOST_PAGE . '&tab=' . \LMAT_MCP_Tools_Page::TAB,
		);

		// The React app is not loaded on this tab, so its in-place tabs become plain links.
		if ( \LMAT_MCP_Tools_Page::is_screen() ) {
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
	 * Adds "MCP" to the Linguator admin submenu, before "License".
	 *
	 * @since 2.3.0
	 *
	 * @param string[] $tabs Sub-menu items, page slugs as keys and titles as values.
	 * @return string[]
	 */
	public static function add_menu_item( $tabs ) {
		if ( ! is_array( $tabs ) || ! self::is_available() ) {
			return $tabs;
		}

		$tabs[ 'settings&tab=' . \LMAT_MCP_Tools_Page::TAB ] = __( 'MCP', 'translate-words' );

		return $tabs;
	}

	/**
	 * Prints the settings header and the MCP screen on this tab.
	 *
	 * @since 2.3.0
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
		\LMAT_MCP_Tools_Page::render();

		return false;
	}

	/**
	 * Keeps the React settings app off this tab.
	 *
	 * @since 2.3.0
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
	 * Loads only the settings header assets on this tab.
	 *
	 * @since 2.3.0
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

		return false;
	}
}
