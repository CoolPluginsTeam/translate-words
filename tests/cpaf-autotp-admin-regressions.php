<?php
/** AutoTP MCP settings/AI regressions using WordPress's real schema validator. No live AI or DB writes. */
define( 'ABSPATH', dirname( __DIR__, 4 ) . '/' );
define( 'TPAP_VERSION', 'test' );
require ABSPATH . 'wp-includes/class-wp-error.php';
require ABSPATH . 'wp-includes/rest-api.php';

$options = array(
	'trp_settings' => array( 'default-language' => 'en_US', 'translation-languages' => array( 'en_US', 'fr_FR' ) ),
	'TranslatepressAutomaticTranslateAddonPro_lic_Key' => 'license',
);
$keys = array( 'openai' => 'secret-openai', 'google' => 'secret-google' );
$writes = array(); $transients = array(); $admin = true; $fail_option = ''; $calls = 0;
$ai_error = ''; $ai_limited = false; $pending_slugs = array( 'contact-us', 'about-us' ); $save_fails = false;

function __( $text, $domain = '' ) { return $text; }
function _n( $one, $many, $number ) { return 1 === $number ? $one : $many; }
function number_format_i18n( $value ) { return (string) $value; }
function wp_sprintf( $format, ...$args ) {
	$format = str_replace( array( '%l', '$l' ), array( '%s', '$s' ), $format );
	return vsprintf( $format, array_map( static function ( $value ) { return is_array( $value ) ? implode( ', ', $value ) : $value; }, $args ) );
}
function do_action( ...$args ) {}
function apply_filters( $hook, $value, ...$args ) { return $value; }
function current_user_can( $capability ) { global $admin; return $admin; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function wp_is_numeric_array( $value ) { return is_array( $value ) && array_is_list( $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( $value ) ); }
function sanitize_title( $value ) { return trim( strtolower( preg_replace( '/[^a-zA-Z0-9]+/', '-', $value ) ), '-' ); }
function wp_kses_post( $value ) { return $value; }
if ( ! function_exists( 'mb_strlen' ) ) { function mb_strlen( $value ) { return strlen( $value ); } }
function get_option( $name, $default = false ) { global $options; return isset( $options[ $name ] ) ? $options[ $name ] : $default; }
function update_option( $name, $value ) {
	global $options, $writes, $fail_option;
	$writes[] = $name;
	if ( $name === $fail_option ) { return false; }
	$options[ $name ] = $value;
	return true;
}
function get_transient( $name ) { global $transients; return isset( $transients[ $name ] ) ? $transients[ $name ] : false; }
function set_transient( $name, $value, $seconds ) { global $transients; $transients[ $name ] = $value; }
function tpap_get_providers_key( $ids ) { global $keys; return array_intersect_key( $keys, array_flip( $ids ) ); }
function tpap_get_default_ai_models() { return array( 'openai' => 'model-default' ); }
function tpa_is_seo_auto_translate_slugs_enabled() { return TPA_SEO_Compatibility::is_slug_translation_enabled(); }
function get_post( $id ) { return 10 === $id ? (object) array( 'ID' => 10, 'post_status' => 'publish' ) : null; }
function check( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }

class TRP_Translate_Press { public static function get_trp_instance() { return null; } }
class TPA_SEO_Compatibility {
	public static function is_seo_translations_enabled() { return '1' === get_option( 'tpa_seo_translations_enabled', '0' ); }
	public static function is_slug_translation_enabled() { return '1' === get_option( 'tpa_slug_translation_enabled', '0' ); }
}
class TPA_SEO_Pro {
	public static function instance() { return new self(); }
	public static function get_pending_post_slugs( $id, $language ) { global $pending_slugs; return $pending_slugs; }
	public function save_slug_translations( $map, $language, $type ) {
		global $pending_slugs, $save_fails;
		if ( $save_fails ) { return false; }
		$pending_slugs = array_values( array_diff( $pending_slugs, array_keys( $map ) ) );
		return true;
	}
}
class TPAP_Bulk_Translation {
	public static function instance() { return new self(); }
	public function tpap_get_tables( $source, $target ) { return array( 'dict' => '', 'gettext' => '' ); }
	public function tpap_is_allowed_trp_table( $table ) { return false; }
	public function tpap_perform_ai_translation( $strings, $source, $target, &$errors, $provider, &$limited ) {
		global $calls, $ai_error, $ai_limited;
		++$calls; $limited = $ai_limited;
		if ( $ai_error ) { $errors[] = $ai_error; return array(); }
		$map = array();
		foreach ( $strings as $string ) { $map[ $string['id'] ] = 'fr-' . $string['original']; }
		return $map;
	}
}

$framework = isset( $argv[1] ) ? $argv[1] : dirname( __DIR__ ) . '/includes/cp-ai-framework';
require $framework . '/class-cpaf-autoloader.php';
CPAF_Autoloader::register( $framework );
require $framework . '/class-cpaf-framework.php';

use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment\Get_Translation_Settings;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Environment\Get_Translation_Usage;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings\Update_Translation_Settings;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings\Configure_Auto_Translation;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings\Configure_Language_Detection;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Settings\Update_Seo_Settings;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Test_Provider;
use CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Translation\Auto_Translate_Slugs;

$read = Get_Translation_Settings::execute();
check( ! is_wp_error( $read ) && $read['providers']['openai']['has_api_key'], 'Read configured provider status.' );
check( false === strpos( json_encode( $read ), 'secret-' ), 'Settings must not expose keys.' );
check( empty( $writes ), 'Reading must not update options.' );
$languages = $options['trp_settings']['translation-languages'];
$options['trp_settings']['translation-languages'] = array( 'en_US' );
check( ! is_wp_error( Get_Translation_Settings::execute() ), 'Read settings before target language setup.' );
check( is_wp_error( Configure_Auto_Translation::execute( array( 'enabled' => true ) ) ), 'Do not enable automatic translation without target languages.' );
$options['trp_settings']['translation-languages'] = $languages;

foreach ( array(
	array( 'batch_size' => 11 ), array( 'timeout' => 5 ), array( 'tokens_per_request' => 99 ),
	array( 'models' => array( 'unknown' => 'model' ) ), array( 'providers' => array( 'openai' => array() ) ),
	array( 'api_key' => 'secret' ), array( 'models' => array() ), array(),
) as $invalid ) {
	check( is_wp_error( Update_Translation_Settings::execute( $invalid ) ), 'Reject invalid settings.' );
}
check( empty( $writes ), 'Invalid requests must not partially save.' );

$result = Update_Translation_Settings::execute( array( 'models' => array( 'anthropic' => 'model' ), 'batch_size' => 2 ) );
check( is_wp_error( $result ) && empty( $writes ), 'Missing key must reject the entire settings update.' );
$options['tpap_ai_models'] = array( 'google' => 'saved-google' );
$result = Update_Translation_Settings::execute( array( 'models' => array( 'openai' => 'model-new' ), 'batch_size' => 3, 'custom_prompt' => '<b>Formal tone</b>' ) );
check( $result['updated'] && 3 === $result['settings']['batch_size'], 'Save valid request limits.' );
check( 'saved-google' === $options['tpap_ai_models']['google'], 'Preserve omitted provider model.' );
check( 'Formal tone' === $options['tpap_custom_prompt'], 'Sanitize custom prompt.' );
$fail_option = 'tpap_ai_request_timeout';
$result = Update_Translation_Settings::execute( array( 'timeout' => 90 ) );
check( ! $result['updated'] && in_array( $fail_option, $result['failed_options'], true ), 'Report write failures.' );
$fail_option = '';

$options['tpap_automatic_page_translation'] = array( 'enabled' => 'no', 'provider' => 'openai', 'daily_word_limit' => 500, 'custom_future_setting' => 'keep' );
$options['trp_machine_translation_settings'] = array( 'machine-translation' => 'yes' );
check( is_wp_error( Configure_Auto_Translation::execute( array( 'enabled' => true ) ) ), 'Reject core MT conflict.' );
$options['trp_machine_translation_settings']['machine-translation'] = 'no';
$options['tpa_provider_openai_enabled'] = '0';
check( is_wp_error( Configure_Auto_Translation::execute( array( 'enabled' => true ) ) ), 'Reject disabled provider.' );
$options['tpa_provider_openai_enabled'] = '1';
$result = Configure_Auto_Translation::execute( array( 'enabled' => true ) );
check( $result['updated'] && 'yes' === $options['tpap_automatic_page_translation']['enabled'], 'Use native yes/no settings.' );
check( 'keep' === $options['tpap_automatic_page_translation']['custom_future_setting'], 'Preserve other stored fields.' );
check( 500 === $result['settings']['daily_word_limit'], 'Preserve omitted limit.' );
$result = Configure_Auto_Translation::execute( array( 'enabled' => false ) );
check( ! $result['settings']['enabled'], 'Disabling must read back as false.' );

$options['tpap_ald_settings'] = array( 'enabled' => 'yes', 'detection_method' => 'browser' );
$result = Configure_Language_Detection::execute( array( 'detection_method' => 'ip-browser' ) );
check( $result['settings']['enabled'] && 'ip-browser' === $result['settings']['detection_method'], 'Detection updates preserve the switch.' );
check( is_wp_error( Configure_Language_Detection::execute( array( 'detection_method' => 'unknown' ) ) ), 'Validate detection method.' );
$result = Update_Seo_Settings::execute( array( 'slug_translation_enabled' => true ) );
check( $result['updated'] && '1' === $options['tpa_slug_translation_enabled'], 'Save native SEO switch.' );
check( ! $result['settings']['seo_translation_enabled'], 'Do not change omitted SEO switch.' );

$options['tpap_apt_daily_word_counter_date'] = gmdate( 'Y-m-d' );
$options['tpap_apt_daily_word_counter'] = 120;
$usage = Get_Translation_Usage::execute();
check( 380 === $usage['remaining_words'] && 'UTC' === $usage['timezone'], 'Report frontend quota with UTC boundary.' );
$options['tpap_apt_daily_word_counter_date'] = '2000-01-01';
check( 0 === Get_Translation_Usage::execute()['words_used'], 'Expired counters must read as zero without writes.' );
$options['tpap_automatic_page_translation']['daily_word_limit_enabled'] = 'no';
check( null === Get_Translation_Usage::execute()['remaining_words'], 'Unlimited allowance must not look exhausted.' );

$input = array( 'provider' => 'openai', 'sample' => 'Hello', 'target_language' => 'fr_FR' );
$before = $options;
$result = Test_Provider::execute( $input );
check( $result['success'] && ! $result['saved_to_site'] && 'fr-Hello' === $result['translation'], 'Test translation without saving.' );
check( $before === $options, 'Provider tests must not change site options.' );
$count = $calls;
check( is_wp_error( Test_Provider::execute( $input ) ) && $calls === $count, 'Throttle repeated paid tests.' );
check( is_wp_error( Test_Provider::execute( array_merge( $input, array( 'target_language' => 'en_US' ) ) ) ), 'Reject source language as target.' );
check( is_wp_error( Test_Provider::execute( array_merge( $input, array( 'sample' => str_repeat( 'x', 501 ) ) ) ) ), 'Bound test text.' );
$transients = array(); $ai_error = 'Bad key secret-openai';
$result = Test_Provider::execute( $input );
check( ! $result['success'] && false === strpos( json_encode( $result ), 'secret-openai' ), 'Redact keys in provider failures.' );
$ai_error = ''; $ai_limited = true; $transients = array();
$result = Test_Provider::execute( $input );
check( ! $result['success'] && $result['rate_limited'], 'Rate limits must not report success.' );
$ai_limited = false;

$slug_input = array( 'post_id' => 10, 'target_language' => 'fr_FR', 'max_slugs' => 1 );
$result = Auto_Translate_Slugs::execute( $slug_input );
check( 1 === $result['saved_count'] && 1 === $result['remaining'] && ! $result['complete'], 'Bound slug batch and report remaining work.' );
$result = Auto_Translate_Slugs::execute( $slug_input );
check( $result['complete'] && 0 === $result['remaining'], 'Finish only when no slug remains.' );
$count = $calls;
Auto_Translate_Slugs::execute( $slug_input );
check( $calls === $count, 'Completed slugs must not spend credits again.' );
$pending_slugs = array( 'new-slug' ); $save_fails = true;
$result = Auto_Translate_Slugs::execute( $slug_input );
check( ! $result['complete'] && 0 === $result['saved_count'] && 1 === $result['remaining'], 'Failed slug saves must remain pending.' );
check( is_wp_error( Auto_Translate_Slugs::execute( array_merge( $slug_input, array( 'post_id' => 99 ) ) ) ), 'Reject unpublished post.' );

foreach ( CoolPlugins\AiFramework\Packs\TranslatePress\Pack::definition()['abilities'] as $class ) {
	if ( ! is_subclass_of( $class, CoolPlugins\AiFramework\Packs\TranslatePress\Abilities\Admin_Ability::class ) ) { continue; }
	$admin = false;
	check( ! $class::check_permission(), 'All new abilities require administrator permission.' );
	$admin = true;
	check( $class::check_permission(), 'Administrator may use new abilities.' );
	$ability = new $class();
	$meta = $ability->get_meta()['annotations'];
	check( $meta['readonly'] === ! $class::WRITES, 'Correct read/write annotations.' );
	check( $meta['idempotent'] === ! $class::PAID, 'Paid requests must not claim idempotency.' );
}
unset( $options['TranslatepressAutomaticTranslateAddonPro_lic_Key'] );
check( is_wp_error( Update_Seo_Settings::execute( array( 'seo_translation_enabled' => true ) ) ), 'Writes require the Pro license.' );
check( ! is_wp_error( Get_Translation_Settings::execute() ), 'Configuration remains readable without a license.' );
echo "PASS: real WordPress schema validation, settings, permissions, quota, AI throttling/redaction and slug outcomes\n";
