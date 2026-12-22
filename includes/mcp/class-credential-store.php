<?php
/** Atomic storage for Linguator MCP credentials. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class LMAT_MCP_Credential_Store {
 /** Read authoritative credentials, bypassing potentially stale user-meta caches. */
 public static function read( $user_id ) {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must read the row itself, not a possibly stale meta cache.
  $rows = $wpdb->get_results( $wpdb->prepare(
   "SELECT umeta_id, meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s LIMIT 2",
   $user_id, LMAT_MCP_Connect::meta_key()
  ), ARRAY_A );
  if ( ! is_array( $rows ) || $wpdb->last_error || count( $rows ) > 1 ) {
   return new WP_Error( 'mcp_credentials_unavailable', 'Could not safely read the MCP credentials.', array( 'status' => 503 ) );
  }
  if ( ! $rows ) { return array( 'id' => 0, 'raw' => null, 'items' => array() ); }
  $items = maybe_unserialize( $rows[0]['meta_value'] );
  if ( ! is_array( $items ) ) {
   return new WP_Error( 'mcp_credentials_unavailable', 'Invalid MCP credential storage. Revoke the connections before reconnecting.', array( 'status' => 503 ) );
  }
  return array( 'id' => (int) $rows[0]['umeta_id'], 'raw' => $rows[0]['meta_value'], 'items' => $items );
 }
 /** Update an existing row only; a stale snapshot can never recreate a deleted row. */
 private static function replace( $user_id, array $snapshot, array $items ) {
  global $wpdb;
  // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomic compare-and-swap; update_user_meta() cannot do this.
  $updated = $wpdb->query( $wpdb->prepare(
   "UPDATE {$wpdb->usermeta} SET meta_value = %s WHERE umeta_id = %d AND user_id = %d AND meta_key = %s AND BINARY meta_value = %s",
   maybe_serialize( $items ), $snapshot['id'], $user_id, LMAT_MCP_Connect::meta_key(), $snapshot['raw']
  ) );
  if ( 1 === $updated ) { wp_cache_delete( $user_id, 'user_meta' ); }
  return $updated;
 }
 /** Change one connection using the latest map, with bounded retries on contention. */
 public static function change( $user_id, $mutate ) {
  $observed_id = null;
  for ( $attempt = 0; $attempt < 3; ++$attempt ) {
   $snapshot = self::read( $user_id );
   if ( is_wp_error( $snapshot ) ) { return $snapshot; }
   // Revocation of all connections/deactivation may delete the row altogether.
   // Do not carry a pending issuance across that boundary or a replacement row.
   if ( null !== $observed_id && $snapshot['id'] !== $observed_id ) { break; }
   if ( $snapshot['id'] ) { $observed_id = $snapshot['id']; }
   $items = call_user_func( $mutate, $snapshot['items'] );
   if ( $items === $snapshot['items'] ) { return true; }
   if ( ! $snapshot['id'] ) {
    // Only explicit issuance can insert; authentication/usage updates cannot.
    if ( add_user_meta( $user_id, LMAT_MCP_Connect::meta_key(), $items, true ) ) { return true; }
   } else {
    $updated = self::replace( $user_id, $snapshot, $items );
    if ( 1 === $updated ) { return true; }
    if ( false === $updated ) {
     return new WP_Error( 'mcp_credentials_save_failed', 'Could not save the MCP connection.', array( 'status' => 500 ) );
    }
   }
  }
  return new WP_Error( 'mcp_credentials_conflict', 'The MCP connections changed during this request. Please try again.', array( 'status' => 409 ) );
 }
 /** Usage is advisory: skip it if any credential changed after authentication. */
 public static function record_usage( $user_id, array $snapshot, $client ) {
  if ( empty( $snapshot['id'] ) || ! isset( $snapshot['items'][ $client ] ) ) { return false; }
  $items = $snapshot['items'];
  $items[ $client ]['last_used'] = time();
  return 1 === self::replace( $user_id, $snapshot, $items );
 }
}
