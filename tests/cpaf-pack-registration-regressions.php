<?php
/**
 * Standalone MCP pack regression checks.
 *
 * Usage: php tests/cpaf-pack-registration-regressions.php [framework-directory]
 */

define( 'ABSPATH', __DIR__ . '/' );
$framework = isset( $argv[1] ) ? $argv[1] : dirname( __DIR__ ) . '/includes/cp-ai-framework';
$options = array();
$registered = array();

function __( $text, $domain = '' ) { return $text; }
function get_option( $name, $default = false ) {
	global $options;
	return isset( $options[ $name ] ) ? $options[ $name ] : $default;
}
function wp_has_ability( $name ) {
	global $registered;
	return isset( $registered[ $name ] );
}
function wp_register_ability( $name, $args ) {
	global $registered;
	$registered[ $name ] = $args;
}
function wp_get_abilities() {
	global $ability_objects;
	return isset( $ability_objects ) ? $ability_objects : array();
}
function check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

require $framework . '/class-cpaf-autoloader.php';
CPAF_Autoloader::register( $framework );
require $framework . '/class-cpaf-framework.php';
require $framework . '/class-cpaf-tools-page.php';

check( array() === CPAF_Framework::packs(), 'Inactive plugins must not expose tools.' );

// Installing TranslatePress alone must not expose tools that call AutoTP classes.
class TRP_Translate_Press {}
check( array() === CPAF_Framework::packs(), 'TranslatePress alone must not expose AutoTP tools.' );
define( 'TPAP_VERSION', 'test' );
class TPAP_Bulk_Translation {}

$packs = CPAF_Framework::packs();
check( 1 === count( $packs ) && 'translatepress' === $packs[0]['id'], 'AutoTP pack must be discovered.' );
$expected = array(
	'autotp/get-site-info', 'autotp/list-posts', 'autotp/get-page-strings',
	'autotp/save-translations', 'autotp/auto-translate-page',
	'autotp/get-translation-status', 'autotp/clear-translations',
	'autotp/get-translation-settings', 'autotp/update-translation-settings',
	'autotp/get-translation-usage', 'autotp/configure-auto-translation',
	'autotp/configure-language-detection', 'autotp/get-seo-settings',
	'autotp/update-seo-settings', 'autotp/test-provider', 'autotp/auto-translate-slugs',
);
check( $expected === CPAF_Framework::ability_names(), 'All sixteen AutoTP tools must be exposed.' );
CPAF_Framework::register_abilities();
check( $expected === array_keys( $registered ), 'All AutoTP abilities must register.' );
CPAF_Framework::register_abilities();
check( 16 === count( $registered ), 'Repeated registration must not duplicate tools.' );
check( true === $registered['autotp/clear-translations']['meta']['annotations']['destructive'], 'Clearing must remain marked destructive.' );
check( true === $registered['autotp/get-page-strings']['meta']['annotations']['readonly'], 'Reading strings must remain read-only.' );

$description = new ReflectionMethod( 'CPAF_Framework', 'server_description' );
check( false !== strpos( $description->invoke( null, $packs ), 'AutoTP (TranslatePress)' ), 'Server instructions must include AutoTP.' );
$examples = require $framework . '/resources/tool-examples.php';
foreach ( $expected as $name ) {
	check( ! empty( $examples[ $name ]['try'] ) && ! empty( $examples[ $name ]['returns'] ), 'Missing example for ' . $name );
}

$groups = new ReflectionMethod( 'CPAF_Tools_Page', 'grouped_tools' );
$rows = array_map( function ( $name ) { return array( 'name' => $name ); }, $expected );
$grouped = $groups->invoke( null, $packs[0], $rows );
check( 4 === count( $grouped ), 'AutoTP tools must appear in four named groups.' );
$grouped_names = array();
foreach ( $grouped as $group ) {
	foreach ( $group['tools'] as $tool ) {
		$grouped_names[] = $tool['name'];
	}
}
sort( $expected );
sort( $grouped_names );
check( $expected === $grouped_names, 'Grouping must show every tool exactly once.' );

$options['tpap_abilities_enabled'] = 'no';
check( array() === CPAF_Framework::ability_names(), 'Disabling AutoTP must hide its tools.' );

// The free and Pro Linguator packs share a namespace, but not their tools.
$linguator = CoolPlugins\AiFramework\Packs\Linguator\Pack::definition();
$pro = CoolPlugins\AiFramework\Packs\LinguatorPro\Pack::definition();
$ability_objects = array();
foreach ( array_merge( $linguator['abilities'], $pro['abilities'] ) as $class_name ) {
	$ability_objects[] = new $class_name();
}
$by_pack = new ReflectionMethod( 'CPAF_Tools_Page', 'tools_by_pack' );
$listed = $by_pack->invoke( null, array( $linguator, $pro ) );
check( count( $linguator['abilities'] ) === count( $listed['linguator'] ), 'Free tools must not include Pro tools.' );
check( count( $pro['abilities'] ) === count( $listed['linguator-pro'] ), 'Pro tools must not include free tools.' );
check( array() === array_intersect( array_column( $listed['linguator'], 'name' ), array_column( $listed['linguator-pro'], 'name' ) ), 'Shared namespaces must not duplicate tools or inflate counts.' );

// Load every shipped ability, including packs whose plugins are not active.
$all_names = array();
foreach ( glob( $framework . '/src/Packs/*/Pack.php' ) as $pack_file ) {
	$pack_class = 'CoolPlugins\\AiFramework\\Packs\\' . basename( dirname( $pack_file ) ) . '\\Pack';
	$definition = $pack_class::definition();
	foreach ( $definition['abilities'] as $class_name ) {
		$ability = new $class_name();
		$name = $ability->get_name();
		check( ! isset( $all_names[ $name ] ), 'Duplicate ability across packs: ' . $name );
		check( is_callable( array( $class_name, 'execute' ) ) && is_callable( array( $class_name, 'check_permission' ) ), 'Ability callbacks must be available: ' . $name );
		$all_names[ $name ] = true;
	}
}
echo 'PASS: all ' . count( $all_names ) . " shipped ability classes load with valid callbacks\n";
echo "PASS: dependency gating, registration, annotations, instructions, examples and grouping\n";
