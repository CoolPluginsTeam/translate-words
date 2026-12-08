<?php
/** Linguator MCP: owned and loaded exclusively by this plugin. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// Add-ons (Linguator Pro) check this to add their packs to this one MCP server via the lmat_mcp_packs filter.
if ( ! defined( 'LMAT_MCP_EXTENSION_API' ) ) { define( 'LMAT_MCP_EXTENSION_API', 1 ); }
require_once __DIR__ . '/class-autoloader.php';
LMAT_MCP_Autoloader::register( __DIR__ );
require_once __DIR__ . '/class-module.php';
require_once __DIR__ . '/class-ability-access.php';
require_once __DIR__ . '/class-connect.php';
require_once __DIR__ . '/class-security.php';
LMAT_MCP_Security::init();
LMAT_MCP_Ability_Access::init();
LMAT_MCP_Connect::init();
LMAT_MCP_Module::boot();

if ( is_admin() ) {
 require_once __DIR__ . '/class-ai-tools-tab.php';
 \Linguator\Mcp\Admin\AI_Tools_Tab::init();
}

register_deactivation_hook( dirname( __DIR__, 2 ) . '/translate-wp-words.php', array( 'LMAT_MCP_Connect', 'revoke_all' ) );
