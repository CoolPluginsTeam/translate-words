<?php
/** Endpoint-bound authentication for Linguator. Tokens are not WordPress passwords. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class LMAT_MCP_Security {
 private static $authenticated = false;
 private static $owner = 0;

 /** Set once the old Application Passwords are gone, so the cleanup queries do not run again. */
 const LEGACY_DONE_OPTION = 'lmat_mcp_legacy_cleanup_done';
 /** Set while the notice about the removed passwords is shown. */
 const LEGACY_NOTICE_OPTION = 'lmat_mcp_legacy_notice';

 public static function init() {
  // Run after core's application-password and cookie checks. Only our custom
  // credential can override their failed Basic-auth attempt on our exact route.
  add_filter( 'rest_authentication_errors', array( __CLASS__, 'authenticate' ), 200 );
  add_filter( 'rest_pre_dispatch', array( __CLASS__, 'restrict_dispatch' ), 0, 3 );
  add_action( 'wp_authenticate_application_password_errors', array( __CLASS__, 'deny_legacy_password' ), 10, 3 );
  add_action( 'admin_init', array( __CLASS__, 'dismiss_legacy_notice' ), 10, 0 );
  add_action( 'admin_init', array( __CLASS__, 'revoke_legacy_passwords' ) );
  add_action( 'admin_notices', array( __CLASS__, 'legacy_migration_notice' ), 10, 0 );
 }
 public static function secure_transport() {
  return is_ssl() || ( function_exists( 'wp_get_environment_type' ) && in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) );
 }
 public static function route() {
  return '/' . LMAT_MCP_Module::MCP_REST_NAMESPACE . '/' . LMAT_MCP_Module::MCP_REST_ROUTE;
 }
 private static function credentials() {
  // Credentials are compared with stored hashes as they are; sanitizing would change valid passwords.
  // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
  if ( isset( $_SERVER['PHP_AUTH_USER'] ) ) {
   return array( (string) wp_unslash( $_SERVER['PHP_AUTH_USER'] ), isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) wp_unslash( $_SERVER['PHP_AUTH_PW'] ) : '' );
  }
  $header = isset( $_SERVER['HTTP_AUTHORIZATION'] ) ? (string) wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) : ( isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ? (string) wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) : '' );
  // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
  if ( ! preg_match( '/^Basic\s+(.+)$/i', $header, $match ) ) { return array( '', '' ); }
  $decoded = base64_decode( $match[1], true );
  return false !== $decoded && false !== strpos( $decoded, ':' ) ? explode( ':', $decoded, 2 ) : array( '', '' );
 }
 public static function authenticate( $result ) {
  global $wp;
  self::$authenticated = false;
  self::$owner = 0;
  list( $username, $token ) = self::credentials();
  if ( LMAT_MCP_Connect::USERNAME !== $username ) { return $result; }
  // Preserve denials from other authentication/security policies. Core reports
  // invalid_username because this token principal is not a WordPress account.
  if ( is_wp_error( $result ) && array_diff( $result->get_error_codes(), array( 'invalid_username' ) ) ) { return $result; }
  // A token is never a general login, even if a client changes its endpoint.
  $route = isset( $wp->query_vars['rest_route'] ) ? rtrim( (string) $wp->query_vars['rest_route'], '/' ) : '';
  if ( ! self::secure_transport() || self::route() !== $route || ! LMAT_MCP_Module::packs() ) {
   return new WP_Error( 'mcp_scope_denied', 'This token is restricted to Linguator MCP.', array( 'status' => 403 ) );
  }
  if ( ! preg_match( '/^([1-9][0-9]*)\.([a-f0-9-]{36})\.([a-f0-9]{64})$/D', $token, $parts ) ) {
   return new WP_Error( 'mcp_invalid_token', 'Invalid MCP token.', array( 'status' => 401 ) );
  }
  $user_id = (int) $parts[1];
  $snapshot = LMAT_MCP_Credential_Store::read( $user_id );
  if ( is_wp_error( $snapshot ) ) { return $snapshot; }
  $items = $snapshot['items'];
  $matched = false;
  foreach ( is_array( $items ) ? $items : array() as $client => $item ) {
   if ( ! is_array( $item ) || empty( $item['uuid'] ) || $parts[2] !== $item['uuid'] || empty( $item['hash'] ) ) { continue; }
   if ( ! hash_equals( (string) $item['hash'], LMAT_MCP_Connect::token_hash( $token ) ) ) { continue; }
   $user = get_user_by( 'id', $user_id );
   if ( ! $user || ! LMAT_MCP_Ability_Access::can_connect( $user ) ) { break; }
   $matched = true;
   if ( empty( $item['last_used'] ) || time() - (int) $item['last_used'] >= 300 ) {
    LMAT_MCP_Credential_Store::record_usage( $user_id, $snapshot, $client );
   }
   break;
  }
  if ( ! $matched ) { return new WP_Error( 'mcp_invalid_token', 'Invalid or revoked MCP token.', array( 'status' => 401 ) ); }
  wp_set_current_user( $user_id );
  self::$owner = $user_id;
  self::$authenticated = true;
  return true;
 }
 public static function transport_permission( $request ) {
  return self::$authenticated && self::$owner === get_current_user_id()
   && self::route() === rtrim( $request->get_route(), '/' ) && (bool) LMAT_MCP_Module::packs();
 }
 public static function restrict_dispatch( $result, $server, $request ) {
  if ( self::$authenticated && ! self::transport_permission( $request ) ) {
   return new WP_Error( 'mcp_scope_denied', 'This token cannot access another REST endpoint.', array( 'status' => 403 ) );
  }
  return $result;
 }
 public static function can_execute( $name ) {
  return self::$authenticated && self::$owner === get_current_user_id()
   && in_array( $name, LMAT_MCP_Module::ability_names(), true )
   && LMAT_MCP_Ability_Access::allows( $name );
 }
 public static function is_authenticated() { return self::$authenticated; }
 public static function deny_legacy_password( $error, $user, $item ) {
  $legacy = get_user_meta( $user->ID, 'cpaf_mcp_credentials', true );
  $tracked = false;
  foreach ( is_array( $legacy ) ? $legacy : array() as $credential ) {
   if ( is_array( $credential ) && isset( $credential['uuid'], $item['uuid'] ) && $credential['uuid'] === $item['uuid'] ) { $tracked = true; break; }
  }
  if ( $tracked || ( isset( $item['name'] ) && 0 === strpos( $item['name'], 'AI Translation Tools - ' ) ) ) {
   $error->add( 'mcp_legacy_password_revoked', 'This shared translation credential is disabled. Create a plugin-scoped MCP connection.' );
  }
 }
 public static function revoke_legacy_passwords() {
  if ( ! current_user_can( 'manage_options' ) || ! class_exists( 'WP_Application_Passwords' ) || get_option( self::LEGACY_DONE_OPTION ) ) { return; }
  // This query finds only users who received credentials from the old setup.
  // phpcs:disable WordPress.DB.SlowDBQuery -- One-time cleanup of old credentials, run only by an admin.
  $ids = get_users( array( 'blog_id' => 0, 'fields' => 'ID', 'meta_key' => 'cpaf_mcp_credentials' ) );
  $named = get_users( array( 'blog_id' => 0, 'fields' => 'ID', 'meta_key' => '_application_passwords', 'meta_value' => 'AI Translation Tools - ', 'meta_compare' => 'LIKE' ) );
  // phpcs:enable WordPress.DB.SlowDBQuery
  $ids = array_unique( array_merge( $ids, $named ) );
  $revoked = false;
  $all_done = true;
  foreach ( $ids as $user_id ) {
   $legacy = get_user_meta( $user_id, 'cpaf_mcp_credentials', true );
   $complete = true;
   // Also retire old module-issued passwords whose tracking meta was removed.
   foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $password ) {
    if ( isset( $password['name'] ) && 0 === strpos( $password['name'], 'AI Translation Tools - ' ) ) {
     $deleted = WP_Application_Passwords::delete_application_password( $user_id, $password['uuid'] );
     if ( is_wp_error( $deleted ) || ! $deleted ) { $complete = false; } else { $revoked = true; }
    }
   }
   foreach ( is_array( $legacy ) ? $legacy : array() as $credential ) {
    if ( ! is_array( $credential ) || empty( $credential['uuid'] ) ) { continue; }
    $existing = WP_Application_Passwords::get_user_application_password( $user_id, $credential['uuid'] );
    if ( $existing ) {
     $deleted = WP_Application_Passwords::delete_application_password( $user_id, $credential['uuid'] );
     if ( is_wp_error( $deleted ) || ! $deleted ) { $complete = false; } else { $revoked = true; }
    }
   }
   if ( $complete ) { delete_user_meta( $user_id, 'cpaf_mcp_credentials' ); } else { $all_done = false; }
  }
  if ( $revoked ) { update_option( self::LEGACY_NOTICE_OPTION, '1', false ); }
  // A failed deletion is tried again on the next admin request.
  if ( $all_done ) { update_option( self::LEGACY_DONE_OPTION, '1', true ); }
 }
 /**
  * Hides the notice about removed passwords after a click on its Dismiss link.
  *
  * @return void
  */
 public static function dismiss_legacy_notice() {
  if ( ! isset( $_GET['lmat_mcp_dismiss_legacy'] ) || ! current_user_can( 'manage_options' ) ) { return; }
  check_admin_referer( 'lmat_mcp_dismiss_legacy' );
  delete_option( self::LEGACY_NOTICE_OPTION );
  wp_safe_redirect( remove_query_arg( array( 'lmat_mcp_dismiss_legacy', '_wpnonce' ) ) );
  exit;
 }
 /**
  * Tells administrators that old MCP connections were removed and must be created again.
  *
  * @return void
  */
 public static function legacy_migration_notice() {
  if ( ! current_user_can( 'manage_options' ) || '1' !== get_option( self::LEGACY_NOTICE_OPTION ) || ! class_exists( 'LMAT_MCP_Tools_Page' ) ) { return; }
  $dismiss_url = wp_nonce_url( add_query_arg( 'lmat_mcp_dismiss_legacy', '1' ), 'lmat_mcp_dismiss_legacy' );
  ?>
  <div class="notice notice-warning">
   <p>
    <strong><?php esc_html_e( 'MCP security upgrade:', 'translate-words' ); ?></strong>
    <?php esc_html_e( 'The WordPress Application Passwords that older versions created for AI Translation Tools were removed. Create a new MCP connection to reconnect your AI app.', 'translate-words' ); ?>
    <a href="<?php echo esc_url( LMAT_MCP_Tools_Page::url() ); ?>"><?php esc_html_e( 'Open MCP settings', 'translate-words' ); ?></a>
    &nbsp;|&nbsp;
    <a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'translate-words' ); ?></a>
   </p>
  </div>
  <?php
 }
}
