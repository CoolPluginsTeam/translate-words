<?php
/** Linguator credentials. Only hashes are persisted; tokens are shown once. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/class-credential-store.php';
final class LMAT_MCP_Connect {
 const REST_NAMESPACE = 'linguator-mcp/v1';
 const USERNAME = 'linguator-mcp';
 public static function meta_key() { return 'lmat_mcp_credentials_' . get_current_blog_id(); }
 public static function token_hash( $token ) { return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ); }
 public static function clients() {
  return array( 'claude-code' => 'Claude Code', 'claude-desktop' => 'Claude Desktop', 'codex' => 'Codex', 'cursor' => 'Cursor', 'other' => LMAT_MCP_Module::t( 'Other' ) );
 }
 public static function init() { add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) ); }
 public static function register_routes() {
  register_rest_route( self::REST_NAMESPACE, '/connections', array(
   'methods' => 'GET', 'callback' => array( __CLASS__, 'connections' ),
   'permission_callback' => array( __CLASS__, 'check_permission' ),
  ) );
  register_rest_route( self::REST_NAMESPACE, '/credentials', array(
   'methods' => 'GET, POST, DELETE', 'callback' => array( __CLASS__, 'credentials' ),
   'permission_callback' => array( __CLASS__, 'check_permission' ),
   'args' => array( 'client' => array( 'required' => true, 'type' => 'string', 'enum' => array_keys( self::clients() ) ), 'regenerate' => array( 'type' => 'boolean' ) ),
  ) );
  register_rest_route( self::REST_NAMESPACE, '/connection', array(
   'methods' => 'GET', 'callback' => array( __CLASS__, 'connection' ),
   'permission_callback' => array( __CLASS__, 'check_permission' ),
   'args' => array( 'uuid' => array( 'required' => true, 'type' => 'string', 'pattern' => '^[a-f0-9-]{36}$' ) ),
  ) );
 }
 public static function check_permission( $request ) {
  // A nonce alone cannot replace a logged-in browser session. MCP credentials
  // and administrator application passwords cannot create or retrieve tokens.
  return ! LMAT_MCP_Security::is_authenticated()
   && is_user_logged_in() && LMAT_MCP_Ability_Access::can_connect()
   && (int) wp_validate_auth_cookie( '', 'logged_in' ) === get_current_user_id() && wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' );
 }
 private static function reply( array $body ) {
  $response = new WP_REST_Response( $body, 200 );
  $response->header( 'Cache-Control', 'no-store, private' );
  return $response;
 }
 public static function credentials( $request ) {
  $user_id = get_current_user_id();
  $client = (string) $request->get_param( 'client' );
  if ( ! isset( self::clients()[ $client ] ) ) { return new WP_Error( 'mcp_invalid_client', 'Unknown AI client.', array( 'status' => 400 ) ); }
  $snapshot = LMAT_MCP_Credential_Store::read( $user_id );
  if ( is_wp_error( $snapshot ) ) { return $snapshot; }
  $saved = $snapshot['items'];
  if ( 'DELETE' === $request->get_method() ) {
   $revoked = LMAT_MCP_Credential_Store::change( $user_id, static function ( $items ) use ( $client ) { unset( $items[ $client ] ); return $items; } );
   if ( is_wp_error( $revoked ) ) { return $revoked; }
   return self::reply( array( 'revoked' => true ) );
  }
  if ( 'GET' === $request->get_method() ) {
   // Secrets cannot be recovered. Generate a replacement to reconnect.
   return self::reply( array( 'exists' => isset( $saved[ $client ] ) ) );
  }
  if ( ! LMAT_MCP_Security::secure_transport() || ! LMAT_MCP_Module::packs() ) {
   return new WP_Error( 'mcp_unavailable', 'Enable Linguator translation tools and use HTTPS before creating a connection.', array( 'status' => 403 ) );
  }
  $uuid = wp_generate_uuid4();
  $token = $user_id . '.' . $uuid . '.' . bin2hex( random_bytes( 32 ) );
  $credential = array( 'uuid' => $uuid, 'hash' => self::token_hash( $token ), 'expires' => time() + 90 * DAY_IN_SECONDS, 'last_used' => 0 );
  $stored = LMAT_MCP_Credential_Store::change( $user_id, static function ( $items ) use ( $client, $credential ) { $items[ $client ] = $credential; return $items; } );
  if ( is_wp_error( $stored ) ) { return $stored; }
  $site = sanitize_title( (string) get_bloginfo( 'name' ) );
  return self::reply( array( 'exists' => true, 'data' => array(
   'username' => self::USERNAME, 'password' => $token,
   'serverUrl' => rest_url( LMAT_MCP_Module::MCP_REST_NAMESPACE . '/' . LMAT_MCP_Module::MCP_REST_ROUTE ),
   'serverName' => ( $site ? $site . '-' : '' ) . 'linguator',
   'encodedCredentials' => base64_encode( self::USERNAME . ':' . $token ),
   'uuid' => $uuid, 'reused' => false, 'expires' => $credential['expires'],
  ) ) );
 }
 /** List this user's connection metadata only; never return tokens or hashes. */
 public static function connections( $request ) {
  $snapshot = LMAT_MCP_Credential_Store::read( get_current_user_id() );
  if ( is_wp_error( $snapshot ) ) { return $snapshot; }
  $connections = array();
  foreach ( self::clients() as $client => $label ) {
   $item = isset( $snapshot['items'][ $client ] ) ? $snapshot['items'][ $client ] : null;
   if ( ! is_array( $item ) || empty( $item['uuid'] ) || empty( $item['hash'] ) || empty( $item['expires'] ) ) { continue; }
   $last_used = isset( $item['last_used'] ) ? (int) $item['last_used'] : 0;
   $expires = (int) $item['expires'];
   $connections[] = array(
    'client' => $client, 'label' => $label,
    'status' => time() >= $expires ? 'expired' : ( $last_used ? 'used' : 'pending' ),
    'last_used' => $last_used, 'expires' => $expires,
   );
  }
  return self::reply( array( 'connections' => $connections ) );
 }
 public static function revoke_all() {
  foreach ( get_users( array( 'blog_id' => 0, 'fields' => 'ID', 'meta_key' => self::meta_key() ) ) as $user_id ) {
   delete_user_meta( $user_id, self::meta_key() );
  }
 }
 public static function connection( $request ) {
  $snapshot = LMAT_MCP_Credential_Store::read( get_current_user_id() );
  if ( is_wp_error( $snapshot ) ) { return $snapshot; }
  foreach ( $snapshot['items'] as $item ) {
   if ( isset( $item['uuid'] ) && $item['uuid'] === $request->get_param( 'uuid' ) ) {
    return self::reply( array( 'connected' => ! empty( $item['last_used'] ) && time() < $item['expires'] ) );
   }
  }
  return self::reply( array( 'connected' => false ) );
 }
}
