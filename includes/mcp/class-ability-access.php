<?php
/** Role permissions for this plugin's MCP abilities. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class LMAT_MCP_Ability_Access {
 const OPTION = 'lmat_mcp_ability_access';
 const ACTION = 'lmat_mcp_save_ability_access';

 public static function init() {
  add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) );
 }

 /** Use declarations, not client-supplied names or permission-filtered discovery. */
 public static function abilities() {
  $abilities = array();
  foreach ( LMAT_MCP_Module::packs() as $pack ) {
   foreach ( $pack['abilities'] as $class ) {
    $ability = new $class();
    $abilities[ $ability->get_name() ] = $ability;
   }
  }
  return $abilities;
 }

 public static function configured() {
  return false !== get_option( self::OPTION, false );
 }

 /** Use Add User's editable roles in registration order, with core roles first. */
 public static function editable_roles() {
  if ( ! function_exists( 'get_editable_roles' ) ) { require_once ABSPATH . 'wp-admin/includes/user.php'; }
  return array_intersect_key( get_editable_roles(), wp_roles()->roles );
 }

 /** Administrators retain access to permission management, even with no tools. */
 public static function can_connect( $user = null ) {
  $user = null === $user ? wp_get_current_user() : $user;
  if ( ! $user || ! $user->exists() ) { return false; }
  if ( user_can( $user, 'manage_options' ) ) { return true; }
  // Connection eligibility does not replace each ability's original capability checks.
  $capabilities = array( 'edit_posts', 'edit_pages', 'manage_categories', 'edit_theme_options' );
  /**
   * Filters the capabilities, any one of which lets a non-administrator connect to Linguator MCP.
   *
   * Add-ons that add packs can add the capabilities their tools need. Each ability
   * still runs its own capability check.
   *
   * @since 2.2.5
   * @param string[] $capabilities Capability names.
   */
  $capabilities = array_filter( (array) apply_filters( 'lmat_mcp_connect_capabilities', $capabilities ), 'is_string' );
  $eligible     = false;
  foreach ( $capabilities as $capability ) {
   if ( user_can( $user, $capability ) ) { $eligible = true; break; }
  }
  if ( ! $eligible ) { return false; }
  foreach ( self::abilities() as $name => $ability ) {
   if ( self::allows( $name, $user ) ) { return true; }
  }
  return false;
 }

 /** Empty, malformed and newly introduced entries are denied after configuration. */
 public static function allows( $name, $user = null ) {
  $user = null === $user ? wp_get_current_user() : $user;
  if ( ! $user || ! $user->exists() || ! isset( self::abilities()[ $name ] ) ) { return false; }
  if ( ! self::configured() ) { return user_can( $user, 'manage_options' ); }
  $policy = get_option( self::OPTION, false );
  if ( ! is_array( $policy ) || ! isset( $policy['version'], $policy['abilities'][ $name ] ) || 1 !== $policy['version'] || ! is_array( $policy['abilities'][ $name ] ) ) { return false; }
  $roles = array_values( array_filter( $policy['abilities'][ $name ], 'is_string' ) );
  $roles = array_intersect( $roles, array_keys( wp_roles()->roles ) );
  return (bool) array_intersect( (array) $user->roles, $roles );
 }

 public static function selected_roles( $name ) {
  $policy = get_option( self::OPTION, false );
  if ( false === $policy ) {
   return array_keys( array_filter( wp_roles()->roles, static function ( $role ) { return ! empty( $role['capabilities']['manage_options'] ); } ) );
  }
  return is_array( $policy ) && isset( $policy['abilities'][ $name ] ) && is_array( $policy['abilities'][ $name ] )
   ? array_values( array_filter( $policy['abilities'][ $name ], 'is_string' ) ) : array();
 }

 /** Validate visible role choices while preserving grants for roles not editable here. */
 public static function validate( $input ) {
  $abilities = self::abilities();
  if ( ! is_array( $input ) || count( $input ) !== count( $abilities ) || array_diff_key( $input, $abilities ) || array_diff_key( $abilities, $input ) ) {
   return new WP_Error( 'mcp_invalid_access', __( 'The ability list changed or the form was incomplete. Reload and try again.', 'translate-words' ) );
  }
  $policy = array( 'version' => 1, 'abilities' => array() );
  $existing = get_option( self::OPTION, false );
  if ( is_array( $existing ) && isset( $existing['version'], $existing['abilities'] ) && 1 === $existing['version'] && is_array( $existing['abilities'] ) ) {
   foreach ( $existing['abilities'] as $name => $roles ) {
    if ( ! isset( $abilities[ $name ] ) && is_array( $roles ) ) { $policy['abilities'][ $name ] = array_values( array_intersect( array_filter( $roles, 'is_string' ), array_keys( wp_roles()->roles ) ) ); }
   }
  }
  $known_roles = wp_roles()->roles;
  $editable_roles = self::editable_roles();
  foreach ( $abilities as $name => $ability ) {
   $entry = $input[ $name ];
   if ( ! is_array( $entry ) || ! isset( $entry['present'] ) || '1' !== $entry['present'] || array_diff_key( $entry, array( 'present' => true, 'roles' => true ) ) ) {
    return new WP_Error( 'mcp_invalid_access', __( 'Invalid ability access entry.', 'translate-words' ) );
   }
   $roles = isset( $entry['roles'] ) ? $entry['roles'] : array();
   if ( ! is_array( $roles ) ) { return new WP_Error( 'mcp_invalid_roles', __( 'Invalid role selection.', 'translate-words' ) ); }
   foreach ( $roles as $role ) {
    if ( ! is_string( $role ) || ! isset( $editable_roles[ $role ] ) ) { return new WP_Error( 'mcp_invalid_roles', __( 'Choose a role available under Users > Add User.', 'translate-words' ) ); }
   }
   $preserved = array_intersect( array_diff( self::selected_roles( $name ), array_keys( $editable_roles ) ), array_keys( $known_roles ) );
   $policy['abilities'][ $name ] = array_values( array_unique( array_merge( $roles, $preserved ) ) );
  }
  return $policy;
 }

 public static function save() {
  // MCP tokens must never manage their own access, including administrator tokens.
  if ( LMAT_MCP_Security::is_authenticated() || ! current_user_can( 'manage_options' ) ) {
   wp_die( esc_html( __( 'You cannot change MCP ability access.', 'translate-words' ) ), '', array( 'response' => 403 ) );
  }
  check_admin_referer( self::ACTION );
  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nested array; validate() checks every ability name and role against allow-lists.
  $input = isset( $_POST['ability_access'] ) ? wp_unslash( $_POST['ability_access'] ) : null;
  $policy = self::validate( $input );
  if ( is_wp_error( $policy ) ) { wp_die( esc_html( $policy->get_error_message() ), '', array( 'response' => 400 ) ); }
  update_option( self::OPTION, $policy, false );
  if ( get_option( self::OPTION ) !== $policy ) { wp_die( esc_html( __( 'Ability access could not be saved. Please try again.', 'translate-words' ) ), '', array( 'response' => 500 ) ); }
  wp_safe_redirect( LMAT_MCP_Tools_Page::url( array( 'section' => 'access', 'access_saved' => '1' ) ) . '#linguator-mcp-tabs' );
  exit;
 }

 public static function render() {
  if ( ! current_user_can( 'manage_options' ) ) { return; }
  $abilities = self::abilities();
  $roles = self::editable_roles();
  $active_role = isset( $roles['administrator'] ) ? 'administrator' : key( $roles );
  ?>
  <section class="linguator-mcp-card linguator-mcp-access" data-mcp-access>
   <div class="linguator-mcp-card-head linguator-mcp-access-head">
    <span class="linguator-mcp-access-eyebrow"><?php echo esc_html( __( 'Permissions', 'translate-words' ) ); ?></span>
    <h2><?php echo esc_html( __( 'Ability Access', 'translate-words' ) ); ?></h2>
    <p><?php echo esc_html( __( 'Choose what each WordPress role can do through Linguator MCP.', 'translate-words' ) ); ?></p>
    <p class="linguator-mcp-access-capability-note"><?php echo esc_html( __( 'Users must also have the required WordPress or Linguator permissions. These switches only restrict existing access.', 'translate-words' ) ); ?></p>
   </div>
   <div class="linguator-mcp-card-body">
    <?php if ( isset( $_GET['access_saved'] ) && '1' === $_GET['access_saved'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag from our own redirect, only shows a message. ?>
     <div class="linguator-mcp-notice is-success" data-mcp-access-saved role="status"><?php echo esc_html( __( 'Ability access saved.', 'translate-words' ) ); ?></div>
    <?php endif; ?>
    <?php if ( empty( $abilities ) || empty( $roles ) ) : ?>
     <p><?php echo esc_html( __( 'Enable Linguator and make sure editable roles are available.', 'translate-words' ) ); ?></p>
    <?php else : ?>
     <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-mcp-access-form>
      <input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
      <?php wp_nonce_field( self::ACTION ); ?>
      <div class="linguator-mcp-access-toolbar" data-mcp-access-toolbar hidden>
       <div class="linguator-mcp-access-role">
        <label for="linguator-mcp-access-role"><?php echo esc_html( __( 'Configure role', 'translate-words' ) ); ?></label>
        <select id="linguator-mcp-access-role" data-mcp-access-role>
         <?php foreach ( $roles as $slug => $role ) : ?>
          <option value="<?php echo esc_attr( $slug ); ?>" <?php if ( $slug === $active_role ) { echo 'selected'; } ?>><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></option>
         <?php endforeach; ?>
        </select>
        <span class="linguator-mcp-access-summary" data-mcp-access-summary data-format="<?php echo esc_attr( /* translators: 1: selected abilities, 2: total abilities. */ __( '%1$s of %2$s abilities selected', 'translate-words' ) ); ?>" role="status"></span>
       </div>
       <div class="linguator-mcp-access-presets">
        <button type="button" class="button" data-mcp-access-preset="read"><?php echo esc_html( __( 'Allow read only', 'translate-words' ) ); ?></button>
        <button type="button" class="button" data-mcp-access-preset="none"><?php echo esc_html( __( 'Clear role access', 'translate-words' ) ); ?></button>
       </div>
      </div>
      <div class="linguator-mcp-access-filterbar" data-mcp-access-toolbar hidden>
       <label class="linguator-mcp-access-search" for="linguator-mcp-access-search"><span class="screen-reader-text"><?php echo esc_html( __( 'Search abilities', 'translate-words' ) ); ?></span>
        <input id="linguator-mcp-access-search" type="search" placeholder="<?php echo esc_attr( __( 'Search abilities…', 'translate-words' ) ); ?>" data-mcp-access-search>
       </label>
       <label for="linguator-mcp-access-kind" class="screen-reader-text"><?php echo esc_html( __( 'Filter by access type', 'translate-words' ) ); ?></label>
       <select id="linguator-mcp-access-kind" data-mcp-access-kind>
        <option value="all"><?php echo esc_html( __( 'All abilities', 'translate-words' ) ); ?></option>
        <option value="read"><?php echo esc_html( __( 'Read only', 'translate-words' ) ); ?></option>
        <option value="write"><?php echo esc_html( __( 'Write', 'translate-words' ) ); ?></option>
        <option value="destructive"><?php echo esc_html( __( 'Destructive', 'translate-words' ) ); ?></option>
       </select>
      </div>
      <div class="linguator-mcp-access-scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr( __( 'Ability permissions by role', 'translate-words' ) ); ?>">
       <table class="widefat linguator-mcp-access-table">
        <caption class="screen-reader-text"><?php echo esc_html( __( 'Allowed WordPress roles for each MCP ability', 'translate-words' ) ); ?></caption>
        <thead><tr><th scope="col"><?php echo esc_html( __( 'Ability', 'translate-words' ) ); ?></th><th scope="col"><?php echo esc_html( __( 'Access type', 'translate-words' ) ); ?></th>
         <?php foreach ( $roles as $slug => $role ) : ?><th scope="col" data-mcp-access-column="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
         <?php foreach ( $abilities as $name => $ability ) :
          $meta = $ability->get_meta();
          $annotations = isset( $meta['annotations'] ) ? $meta['annotations'] : array();
          $kind = ! empty( $annotations['destructive'] ) ? 'destructive' : ( ! empty( $annotations['readonly'] ) ? 'read' : 'write' );
          $labels = array( 'read' => __( 'Read only', 'translate-words' ), 'write' => __( 'Write', 'translate-words' ), 'destructive' => __( 'Destructive', 'translate-words' ) );
          $description = preg_replace( '/^Linguator:\s*/', '', wp_strip_all_tags( $ability->get_description() ) );
          $summary = preg_split( '/(?<=[.!?])\s+/', $description, 2 );
          $selected = self::selected_roles( $name ); ?>
          <tr data-mcp-access-row data-kind="<?php echo esc_attr( $kind ); ?>">
           <th scope="row"><strong><?php echo esc_html( $ability->get_label() ); ?></strong>
            <span class="linguator-mcp-access-description"><?php echo esc_html( $summary[0] ); ?></span>
            <code><?php echo esc_html( $name ); ?></code>
            <input type="hidden" name="ability_access[<?php echo esc_attr( $name ); ?>][present]" value="1">
           </th>
           <td><span class="linguator-mcp-access-badge is-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $labels[ $kind ] ); ?></span></td>
           <?php foreach ( $roles as $slug => $role ) : ?><td data-mcp-access-column="<?php echo esc_attr( $slug ); ?>"><label class="linguator-mcp-access-toggle">
            <span class="screen-reader-text"><?php echo esc_html( $ability->get_label() . ' - ' . translate_user_role( $role['name'] ) ); ?></span>
            <input type="checkbox" name="ability_access[<?php echo esc_attr( $name ); ?>][roles][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $selected, true ) ); ?>>
            <span class="linguator-mcp-access-switch" aria-hidden="true"></span>
           </label></td><?php endforeach; ?>
          </tr>
         <?php endforeach; ?>
        </tbody>
       </table>
      </div>
      <p class="linguator-mcp-access-empty" data-mcp-access-empty role="status" hidden><?php echo esc_html( __( 'No abilities match. Try a different search or access type.', 'translate-words' ) ); ?></p>
      <details class="linguator-mcp-access-help"><summary><?php echo esc_html( __( 'How permissions work', 'translate-words' ) ); ?></summary>
       <p><?php echo esc_html( __( 'Read abilities return information. Write abilities change your site, including settings. Destructive abilities can delete translations. An allowed role and the ability\'s existing WordPress or Linguator capability are both required. Selecting Subscriber does not give subscribers translation privileges. Settings and destructive tools keep their existing capability requirements. Each user connects with their own token.', 'translate-words' ) ); ?></p>
       <p><?php echo esc_html( __( 'New roles appear automatically and start with no access. Changes apply to existing connections on their next request. New abilities require an explicit grant after you have saved your permissions.', 'translate-words' ) ); ?></p>
      </details>
      <div class="linguator-mcp-access-footer">
       <span data-mcp-access-dirty data-clean="<?php echo esc_attr( __( 'No unsaved changes', 'translate-words' ) ); ?>" data-dirty="<?php echo esc_attr( __( 'Unsaved changes — save to apply', 'translate-words' ) ); ?>" role="status"><?php echo esc_html( __( 'Changes apply when you save.', 'translate-words' ) ); ?></span>
       <div><button type="reset" class="button" data-mcp-access-discard><?php echo esc_html( __( 'Discard changes', 'translate-words' ) ); ?></button>
        <button type="submit" class="button button-primary" data-mcp-access-save><?php echo esc_html( __( 'Save ability access', 'translate-words' ) ); ?></button></div>
      </div>
     </form>
    <?php endif; ?>
   </div>
  </section>
  <?php
 }
}

