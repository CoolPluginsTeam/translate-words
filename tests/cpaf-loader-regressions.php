<?php
/** Standalone shared-framework boot checks; pass framework directories in load order. */
define( 'ABSPATH', __DIR__ . '/' );
$hooks = array();
$directories = array_slice( $argv, 1 );
$older_first = '--older-first' === end( $directories );
if ( $older_first ) {
	array_pop( $directories );
}
if ( ! $directories ) {
	throw new RuntimeException( 'Pass at least one framework directory.' );
}
function untrailingslashit( $path ) { return rtrim( $path, '/\\' ); }
function has_action( $hook, $callback ) {
	global $hooks;
	foreach ( isset( $hooks[ $hook ] ) ? $hooks[ $hook ] : array() as $entry ) {
		if ( $callback === $entry[0] ) { return $entry[1]; }
	}
	return false;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	global $hooks;
	$hooks[ $hook ][] = array( $callback, $priority );
}
function did_action( $hook ) { return 0; }
function is_textdomain_loaded( $domain ) { return true; }
function wp_register_ability() {}
function wp_register_ability_category() {}

foreach ( $directories as $directory ) {
	require_once $directory . '/load-cpaf.php';
	cpaf_register( array( 'dir' => $directory, 'text_domain' => 'test', 'domain_path' => __DIR__ ) );
}
if ( count( $hooks['plugins_loaded'] ) !== 1 ) {
	throw new RuntimeException( 'Only one shared boot callback should be installed.' );
}
$expected = $directories[0];
if ( $older_first ) {
	// Simulate an older installed copy registering before the updated copies.
	$cpaf_registry[0]['version'] = '1.0.0';
	$expected = $directories[1];
}
cpaf_boot();
if ( CPAF_Framework::dir() !== $expected || CPAF_Framework::version() !== '1.2.1' ) {
	throw new RuntimeException( 'The expected framework copy did not win.' );
}
foreach ( array( 'mcp_adapter_init', 'wp_abilities_api_init', 'wp_abilities_api_categories_init', 'admin_menu', 'rest_api_init' ) as $hook ) {
	if ( empty( $hooks[ $hook ] ) ) {
		throw new RuntimeException( 'Missing integration hook: ' . $hook );
	}
}
$before = $hooks;
cpaf_boot();
if ( $hooks !== $before ) {
	throw new RuntimeException( 'Booting again must not duplicate hooks.' );
}
echo "PASS: shared boot, winning copy, MCP/REST/admin hooks and repeat boot\n";
