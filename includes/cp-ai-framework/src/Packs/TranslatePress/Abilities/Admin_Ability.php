<?php
/** Shared contract for AutoTP settings and provider abilities. @package CoolPluginsAiFramework */
declare( strict_types=1 );
namespace CoolPlugins\AiFramework\Packs\TranslatePress\Abilities;

use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Settings_Service;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Ai_Service;
use CoolPlugins\AiFramework\Packs\TranslatePress\Services\Tp_Guard;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** All these tools inspect site configuration, change settings, or spend AI credits. */
abstract class Admin_Ability extends Abstract_Ability {
	const SLUG = '';
	const LABEL = '';
	const DESCRIPTION = '';
	const WRITES = false;
	const PAID = false;

	protected function get_slug() { return static::SLUG; }
	public function get_label() { return \CPAF_Framework::t( static::LABEL ); }
	public function get_description() { return \CPAF_Framework::t( static::DESCRIPTION ); }
	public function get_input_schema() { return Settings_Service::schema( static::SLUG ); }
	public function get_output_schema() { return array( 'type' => 'object', 'additionalProperties' => true ); }
	public function get_meta() { return static::WRITES ? $this->write_meta( ! static::PAID ) : parent::get_meta(); }
	public static function check_permission( array $input = array() ) { return self::user_can( 'manage_options', $input ); }

	public static function execute( array $input = array() ) {
		$blocker = Tp_Guard::unavailable_error();
		// Configuration and counters remain useful before target languages are set up.
		if ( null !== $blocker && 'autotp_no_target_languages' === $blocker->get_error_code() && ! static::PAID ) { $blocker = null; }
		if ( null === $blocker && static::WRITES ) { $blocker = Tp_Guard::license_error(); }
		if ( null !== $blocker ) { return $blocker; }
		$schema = Settings_Service::schema( static::SLUG );
		$valid = rest_validate_value_from_schema( $input, $schema, 'input' );
		if ( is_wp_error( $valid ) ) { return $valid; }
		if ( isset( $schema['minProperties'] ) && empty( $input ) ) {
			return new \WP_Error( 'autotp_empty_update', __( 'Send at least one setting to update.', 'automatic-translate-addon-pro-for-translatepress' ) );
		}
		$input = rest_sanitize_value_from_schema( $input, $schema );
		if ( is_wp_error( $input ) ) { return $input; }
		if ( isset( $input['target_language'] ) ) {
			$invalid = Tp_Guard::language_error( $input['target_language'] );
			if ( null !== $invalid ) { return $invalid; }
		}
		switch ( static::SLUG ) {
			case 'get-translation-settings': return Settings_Service::get_settings();
			case 'update-translation-settings': return Settings_Service::update_settings( $input );
			case 'get-translation-usage': return Settings_Service::usage();
			case 'configure-auto-translation': return Settings_Service::configure_auto( $input );
			case 'configure-language-detection': return Settings_Service::configure_detection( $input );
			case 'get-seo-settings': return Settings_Service::seo_settings();
			case 'update-seo-settings': return Settings_Service::update_seo( $input );
			case 'test-provider': return Ai_Service::test_provider( $input );
			case 'auto-translate-slugs': return Ai_Service::auto_translate_slugs( $input );
		}
		return new \WP_Error( 'autotp_unknown_action', 'Unknown AutoTP action.' );
	}
}
