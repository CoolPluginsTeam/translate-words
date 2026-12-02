<?php
/**
 * The TranslatePress pack: AI Translation For TranslatePress's abilities.
 *
 * @package CoolPluginsAiFramework
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\TranslatePress;

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Content\List_Posts;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment\Get_Site_Info;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment\Get_Translation_Status;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Auto_Translate_Page;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Clear_Translations;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Get_Page_Strings;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Save_Translations;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the pack to the framework and says when it may be offered.
 *
 * Language management is left to TranslatePress core, which registers its own
 * "translatepress/*" abilities; this pack covers page strings, slugs and AI.
 *
 * @since 1.1.0
 */
final class Pack {

	/**
	 * Option that switches the pack off when set to "no".
	 *
	 * @since 1.1.0
	 * @var string
	 */
	const OPTION_ENABLED = 'tpap_abilities_enabled';

	/**
	 * Whether the site owner has left the pack on. Defaults to on.
	 *
	 * @since 1.1.0
	 * @return bool True when enabled.
	 */
	public static function is_enabled() {
		return 'no' !== get_option( self::OPTION_ENABLED, 'yes' );
	}

	/**
	 * Whether the pack can be offered in this request.
	 *
	 * Needs the pack switched on, the add-on loaded (the tools call into it)
	 * and TranslatePress active. The add-on prints its own notice when
	 * TranslatePress is missing, so this stays silent about it.
	 *
	 * @since 1.1.0
	 * @return bool True when the pack's abilities may be registered.
	 */
	public static function is_available() {
		return self::is_enabled()
			&& Tp_Guard::has_addon()
			&& Tp_Guard::has_translatepress();
	}

	/**
	 * The pack definition consumed by CPAF_Framework::packs().
	 *
	 * @since 1.1.0
	 * @return array<string, mixed> Pack definition.
	 */
	public static function definition() {
		return array(
			'id'           => 'translatepress',
			'label'        => __( 'AutoTP (TranslatePress)', 'automatic-translate-addon-pro-for-translatepress' ),
			'description'  => __( 'Read and translate the strings and URL slugs of TranslatePress pages, by hand or with the add-on\'s AI provider.', 'automatic-translate-addon-pro-for-translatepress' ),
			'namespace'    => Abilities\Abstract_Ability::ABILITY_NAMESPACE,
			'category'     => array(
				'slug'        => Abilities\Abstract_Ability::ABILITY_CATEGORY,
				'label'       => __( 'AutoTP Translation', 'automatic-translate-addon-pro-for-translatepress' ),
				'description' => __( 'AI translation tools for TranslatePress, provided by AutoTP.', 'automatic-translate-addon-pro-for-translatepress' ),
			),
			'is_available' => array( __CLASS__, 'is_available' ),
			'groups'       => array(
				array(
					'label' => __( 'Translate', 'automatic-translate-addon-pro-for-translatepress' ),
					'tools' => array( 'get-page-strings', 'save-translations', 'auto-translate-page', 'auto-translate-slugs', 'test-provider' ),
				),
				array(
					'label' => __( 'Content', 'automatic-translate-addon-pro-for-translatepress' ),
					'tools' => array( 'list-posts', 'clear-translations' ),
				),
				array(
					'label' => __( 'Site & Status', 'automatic-translate-addon-pro-for-translatepress' ),
					'tools' => array( 'get-site-info', 'get-translation-status', 'get-translation-settings', 'get-translation-usage', 'get-seo-settings' ),
				),
				array(
					'label' => __( 'Settings', 'automatic-translate-addon-pro-for-translatepress' ),
					'tools' => array( 'update-translation-settings', 'configure-auto-translation', 'configure-language-detection', 'update-seo-settings' ),
				),
			),
			'abilities'    => array(
				Get_Site_Info::class,
				List_Posts::class,
				Get_Page_Strings::class,
				Save_Translations::class,
				Auto_Translate_Page::class,
				Get_Translation_Status::class,
				Clear_Translations::class,
				Abilities\Environment\Get_Translation_Settings::class,
				Abilities\Settings\Update_Translation_Settings::class,
				Abilities\Environment\Get_Translation_Usage::class,
				Abilities\Settings\Configure_Auto_Translation::class,
				Abilities\Settings\Configure_Language_Detection::class,
				Abilities\Environment\Get_Seo_Settings::class,
				Abilities\Settings\Update_Seo_Settings::class,
				Abilities\Translation\Test_Provider::class,
				Abilities\Translation\Auto_Translate_Slugs::class,
			),
		);
	}
}
