<?php
/**
 * The Linguator Pro pack: tools that need Linguator Pro and an active license.
 *
 * The ability classes live in the Linguator pack's namespace and share its
 * ability prefix and category, so the tool names (linguator/get-glossary, ...)
 * are the same as before the free and Pro tools were split.
 *
 * @package CoolPluginsAiFramework
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace CoolPlugins\AiFramework\Packs\LinguatorPro;

use CoolPlugins\AiFramework\Packs\Linguator\Abilities\Abstract_Ability;
use CoolPlugins\AiFramework\Packs\Linguator\Abilities\Content\Get_Outdated_Translations;
use CoolPlugins\AiFramework\Packs\Linguator\Abilities\Environment\Get_License_Status;
use CoolPlugins\AiFramework\Packs\Linguator\Abilities\Glossary\Get_Glossary;
use CoolPlugins\AiFramework\Packs\Linguator\Abilities\Glossary\Manage_Glossary;
use CoolPlugins\AiFramework\Packs\Linguator\Pack as Linguator_Pack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the pack to the framework and says when it may be offered.
 *
 * @since 1.2.0
 */
final class Pack {

	/**
	 * Whether Linguator Pro is active with an active license.
	 *
	 * The framework can now be loaded by the free plugin alone, so every Pro
	 * pack checks the license itself instead of relying on Pro registering the
	 * framework only while licensed.
	 *
	 * @since 1.2.0
	 * @return bool True when Pro's features run.
	 */
	public static function is_pro_licensed() {
		$pro = '\LinguatorPro\Includes\Linguator_Pro';

		return defined( 'LINGUATOR_PRO_VERSION' )
			&& class_exists( $pro )
			&& method_exists( $pro, 'is_license_active' )
			&& (bool) call_user_func( array( $pro, 'is_license_active' ) );
	}

	/**
	 * Whether the pack can be offered in this request.
	 *
	 * Uses the same on/off switch as the free Linguator pack, so turning the
	 * Linguator tools off turns these off too.
	 *
	 * @since 1.2.0
	 * @return bool True when the pack's abilities may be registered.
	 */
	public static function is_available() {
		return Linguator_Pack::is_available() && self::is_pro_licensed();
	}

	/**
	 * The pack definition consumed by CPAF_Framework::packs().
	 *
	 * @since 1.2.0
	 * @return array<string, mixed> Pack definition.
	 */
	public static function definition() {
		return array(
			'id'           => 'linguator-pro',
			'label'        => __( 'Linguator Pro', 'linguator-pro' ),
			'description'  => __( 'Manage the translation glossary, find outdated translations and read the Linguator Pro license state.', 'linguator-pro' ),
			'namespace'    => Abstract_Ability::ABILITY_NAMESPACE,
			'category'     => array(
				'slug'        => Abstract_Ability::ABILITY_CATEGORY,
				'label'       => __( 'Linguator Translation', 'linguator-pro' ),
				'description' => __( 'AI translation tools for Linguator.', 'linguator-pro' ),
			),
			'is_available' => array( __CLASS__, 'is_available' ),
			'groups'       => array(
				array(
					'label' => __( 'Glossary', 'linguator-pro' ),
					'tools' => array( 'get-glossary', 'manage-glossary' ),
				),
				array(
					'label' => __( 'Content', 'linguator-pro' ),
					'tools' => array( 'get-outdated-translations' ),
				),
				array(
					'label' => __( 'License', 'linguator-pro' ),
					'tools' => array( 'get-license-status' ),
				),
			),
			'abilities'    => array(
				Get_Glossary::class,
				Manage_Glossary::class,
				Get_Outdated_Translations::class,
				Get_License_Status::class,
			),
		);
	}
}
