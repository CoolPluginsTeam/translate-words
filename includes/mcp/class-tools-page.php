<?php
/** Linguator MCP setup page. */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LMAT_MCP_Tools_Page' ) ) {

	/** Setup and tool catalogue for Linguator only. */
	final class LMAT_MCP_Tools_Page {

		/**
		 * Id prefix of this screen's assets and markup.
		 *
		 * @since 1.0.0
		 * @var string
		 */
		const PAGE = 'linguator-mcp';

		/**
		 * Dashboard page that shows the MCP screen as one of its tabs (Linguator settings).
		 *
		 * @since 1.6.0
		 * @var string
		 */
		const HOST_PAGE = 'lmat_settings';

		/**
		 * Admin file the dashboard page is served from.
		 *
		 * @since 1.6.0
		 * @var string
		 */
		const HOST_BASE = 'admin.php';

		/**
		 * Dashboard tab key of the MCP screen.
		 *
		 * @since 1.6.0
		 * @var string
		 */
		const TAB = 'mcp';

		/**
		 * Hooks the tab's assets, body class and notice cleanup.
		 *
		 * The dashboard renders the tab by calling render().
		 *
		 * @since 1.0.0
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 10, 1 );
			add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ), 10, 1 );
			// Late, so it runs after every plugin has added its notices.
			add_action( 'in_admin_header', array( __CLASS__, 'hide_admin_notices' ), 1000, 0 );
		}

		/**
		 * URL of the MCP tab, with optional extra query arguments.
		 *
		 * @since 1.6.0
		 * @param array<string, string> $args Extra query arguments, e.g. section.
		 * @return string Admin URL.
		 */
		public static function url( array $args = array() ) {
			return add_query_arg(
				array_merge(
					array(
						'page' => self::HOST_PAGE,
						'tab'  => self::TAB,
					),
					$args
				),
				admin_url( self::HOST_BASE )
			);
		}

		/**
		 * Whether the current request is the MCP tab of the dashboard.
		 *
		 * @since 1.6.0
		 * @return bool True on the MCP tab for a user who may connect.
		 */
		public static function is_screen() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

			return is_admin() && self::HOST_PAGE === $page && self::TAB === $tab && LMAT_MCP_Ability_Access::can_connect();
		}

		/**
		 * Adds a body class the tab's CSS is scoped to.
		 *
		 * @since 1.6.0
		 * @param string $classes Space-separated admin body classes.
		 * @return string Body classes.
		 */
		public static function body_class( $classes ) {
			return self::is_screen() ? $classes . ' linguator-mcp-screen' : $classes;
		}

		/**
		 * Removes every WordPress admin notice from the MCP tab.
		 *
		 * in_admin_header fires just before WordPress prints the notice hooks, so
		 * removing them here catches notices from every plugin. Messages the tab
		 * prints itself are plain markup and are not affected.
		 *
		 * @since 1.4.1
		 * @return void
		 */
		public static function hide_admin_notices() {
			if ( ! self::is_screen() ) {
				return;
			}

			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'user_admin_notices' );
			remove_all_actions( 'network_admin_notices' );
		}

		/**
		 * Loads the tab's CSS and JS on the MCP tab only.
		 *
		 * @since 1.4.0
		 * @param string $hook_suffix Current admin screen hook suffix.
		 * @return void
		 */
		public static function enqueue( $hook_suffix ) {
			unset( $hook_suffix );

			if ( ! self::is_screen() ) {
				return;
			}

			$anchor  = LMAT_MCP_Module::dir() . '/class-module.php';
			$version = LMAT_MCP_Module::version();

			wp_enqueue_style( 'linguator-mcp-tools', plugins_url( 'assets/linguator-tools.css', $anchor ), array(), $version );
			wp_enqueue_script( 'linguator-mcp-tools', plugins_url( 'assets/linguator-tools.js', $anchor ), array(), $version, true );

			wp_localize_script(
				'linguator-mcp-tools',
				'LMAT_MCPConnect',
				array(
					'restUrl' => esc_url_raw( rest_url( LMAT_MCP_Connect::REST_NAMESPACE . '/' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'clients' => LMAT_MCP_Connect::clients(),
					'tools'   => self::count_tools(),
					'adapter' => array(
						'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
						'slug'         => LMAT_MCP_Adapter_Installer::SLUG,
						'init'         => LMAT_MCP_Adapter_Installer::PLUGIN_FILE,
						'nonceInstall' => wp_create_nonce( 'updates' ),
						'pluginFile'   => LMAT_MCP_Adapter_Installer::PLUGIN_FILE,
						'nonce'        => wp_create_nonce( LMAT_MCP_Adapter_Installer::NONCE_ACTION ),
					),
					'i18n'    => array(
						'confirmNew'    => __( 'Create a new token? The current one stops working, so an AI app that already uses it will need the new prompt.', 'translate-words' ),
						'requestFailed' => __( 'The request failed. Please try again.', 'translate-words' ),
						'profileLink'   => __( 'Generate a plugin-scoped token on this page', 'translate-words' ),
						'installing'    => __( 'Installing and activating...', 'translate-words' ),
						'activating'    => __( 'Activating...', 'translate-words' ),
						'updating'      => __( 'Updating...', 'translate-words' ),
						'waiting'       => __( 'Waiting for your AI app to connect...', 'translate-words' ),
						'readyTitle'    => __( 'Setup prompt copied', 'translate-words' ),
						'readyNote'     => /* translators: %s: AI client name. */ __( 'Now paste it into %s and press Enter.', 'translate-words' ),
						'readyTitleNoCopy' => __( 'Setup prompt ready', 'translate-words' ),
						'readyNoteNoCopy'  => /* translators: %s: AI client name. */ __( 'Use Copy again, then paste it into %s and press Enter.', 'translate-words' ),
						'connected'     => /* translators: %s: AI client name. */ __( 'Connected to %s.', 'translate-words' ),
						'connectedTools' => /* translators: %d: number of tools. */ __( '%d translation tools are ready to use.', 'translate-words' ),
						'timeout'       => __( 'No connection was detected within three minutes. Check that you sent the prompt and restarted the app, or generate the prompt again.', 'translate-words' ),
						'app'          => __( 'App', 'translate-words' ),
						'status'       => __( 'Status', 'translate-words' ),
						'lastUsed'     => __( 'Last used', 'translate-words' ),
						'action'       => __( 'Action', 'translate-words' ),
						'used'         => __( 'Used', 'translate-words' ),
						'pending'      => __( 'Not used yet', 'translate-words' ),
						'never'        => __( 'Never', 'translate-words' ),
						'disconnect'   => __( 'Disconnect', 'translate-words' ),
						'loadingApps'  => __( 'Loading app connections...', 'translate-words' ),
						'noApps'       => __( 'No saved app connections yet.', 'translate-words' ),
					),
				)
			);
		}

		/**
		 * Registered abilities of the available packs, grouped by pack.
		 *
		 * Descriptions and read/write flags are read off the registered
		 * abilities, so this page cannot drift from the tool definitions.
		 *
		 * @since 1.0.0
		 * @param array $packs Available packs.
		 * @return array<string, array<int, array<string, mixed>>> Tools keyed by pack id.
		 */
		private static function tools_by_pack( array $packs ) {
			$grouped = array();
			$owners  = array();

			foreach ( $packs as $pack ) {
				$grouped[ $pack['id'] ] = array();

				// Some packs share a namespace (Linguator and Linguator).
				// Match declared abilities so each tool appears in its own pack.
				foreach ( $pack['abilities'] as $class_name ) {
					$ability = new $class_name();
					$owners[ $ability->get_name() ] = $pack['id'];
				}
			}

			if ( ! function_exists( 'wp_get_abilities' ) ) {
				return $grouped;
			}

			foreach ( wp_get_abilities() as $ability ) {
				$name = $ability->get_name();
				if ( ! in_array( $name, LMAT_MCP_Module::registered_ability_names(), true ) ) { continue; }
				if ( ! current_user_can( 'manage_options' ) && ! LMAT_MCP_Ability_Access::allows( $name ) ) { continue; }

				foreach ( $packs as $pack ) {
					if ( ! isset( $owners[ $name ] ) || $owners[ $name ] !== $pack['id'] ) {
						continue;
					}

					$meta        = $ability->get_meta();
					$annotations = isset( $meta['annotations'] ) && is_array( $meta['annotations'] ) ? $meta['annotations'] : array();

					if ( ! empty( $annotations['destructive'] ) ) {
						$kind = 'destructive';
					} elseif ( ! empty( $annotations['readonly'] ) ) {
						$kind = 'read';
					} else {
						$kind = 'write';
					}

					$grouped[ $pack['id'] ][] = array(
						'name'        => $name,
						'label'       => $ability->get_label(),
						'description' => $ability->get_description(),
						'kind'        => $kind,
					);
				}
			}

			return $grouped;
		}

		/**
		 * A pack's tools arranged into its named groups, in group order.
		 *
		 * Groups are declared in the pack definition as a list of labels with
		 * tool slugs. Tools the definition does not place anywhere fall into a
		 * trailing "Other tools" group, so a new ability always shows up even
		 * before it is categorized.
		 *
		 * @since 1.7.0
		 * @param array $pack       Pack definition.
		 * @param array $pack_tools Tools of this pack, as built by tools_by_pack().
		 * @return array<int, array{label: string, tools: array<int, array<string, mixed>>}> Grouped tools.
		 */
		private static function grouped_tools( array $pack, array $pack_tools ) {
			$prefix  = $pack['namespace'] . '/';
			$by_slug = array();

			foreach ( $pack_tools as $tool ) {
				$by_slug[ substr( $tool['name'], strlen( $prefix ) ) ] = $tool;
			}

			$groups   = isset( $pack['groups'] ) && is_array( $pack['groups'] ) ? $pack['groups'] : array();
			$sections = array();

			foreach ( $groups as $group ) {
				if ( empty( $group['label'] ) || empty( $group['tools'] ) || ! is_array( $group['tools'] ) ) {
					continue;
				}

				$in_group = array();

				foreach ( $group['tools'] as $slug ) {
					if ( isset( $by_slug[ $slug ] ) ) {
						$in_group[] = $by_slug[ $slug ];
						unset( $by_slug[ $slug ] );
					}
				}

				if ( ! empty( $in_group ) ) {
					$sections[] = array(
						'label' => $group['label'],
						'tools' => $in_group,
					);
				}
			}

			if ( ! empty( $by_slug ) ) {
				$sections[] = array(
					'label' => __( 'Other tools', 'translate-words' ),
					'tools' => array_values( $by_slug ),
				);
			}

			return $sections;
		}

		/**
		 * One short line from a tool description for the list row.
		 *
		 * Descriptions are written for the AI and can run to a paragraph. The row
		 * shows the first sentence only, without the plugin prefix; the full text
		 * stays available inside the expanded row.
		 *
		 * @since 1.6.0
		 * @param string $description Full tool description.
		 * @return string Short description.
		 */
		private static function short_description( $description ) {
			$text      = preg_replace( '/^(?:AutoPoly|AutoMLP|AutoTP|LocoAI|Loco)\s*:\s*/i', '', trim( (string) $description ) );
			$sentences = preg_split( '/(?<=[.!?])\s+/', (string) $text, 2 );
			$first     = is_array( $sentences ) && isset( $sentences[0] ) ? $sentences[0] : (string) $text;

			if ( function_exists( 'mb_strlen' ) && mb_strlen( $first ) > 140 ) {
				$first = rtrim( mb_substr( $first, 0, 137 ), " ,;:-" ) . '...';
			}

			return $first;
		}

		/**
		 * Example prompt and result summary for a tool, if one is written.
		 *
		 * @since 1.6.0
		 * @param string $name Ability name, e.g. automlp/translate-post.
		 * @return array{try: string, returns: string[]}|null Example, or null when there is none.
		 */
		private static function example( $name ) {
			static $examples = null;

			if ( null === $examples ) {
				$file     = LMAT_MCP_Module::dir() . '/resources/tool-examples.php';
				$examples = is_readable( $file ) ? include $file : array();
				$examples = is_array( $examples ) ? $examples : array();
			}

			if ( empty( $examples[ $name ]['try'] ) || empty( $examples[ $name ]['returns'] ) ) {
				return null;
			}

			return $examples[ $name ];
		}

		/**
		 * Number of tools across the available packs.
		 *
		 * @since 1.6.0
		 * @return int Tool count.
		 */
		private static function count_tools() {
			$total = 0;

			foreach ( self::tools_by_pack( LMAT_MCP_Module::packs() ) as $pack_tools ) {
				$total += count( $pack_tools );
			}

			return $total;
		}

		/**
		 * Label and CSS modifier for a tool kind.
		 *
		 * @since 1.4.0
		 * @param string $kind read|write|destructive.
		 * @return array{0: string, 1: string, 2: string} Badge text, modifier class, plain-language effect.
		 */
		private static function kind_info( $kind ) {
			if ( 'destructive' === $kind ) {
				return array(
					__( 'Destructive', 'translate-words' ),
					'is-destructive',
					__( 'Changes your site and can remove data. Use it deliberately.', 'translate-words' ),
				);
			}

			if ( 'read' === $kind ) {
				return array(
					__( 'Read only', 'translate-words' ),
					'is-read',
					__( 'Only reads information. It never changes anything on your site.', 'translate-words' ),
				);
			}

			return array(
				__( 'Writes data', 'translate-words' ),
				'is-write',
				__( 'Creates or changes data on your site.', 'translate-words' ),
			);
		}

		/**
		 * Inline SVG icon from a fixed allow-list (outline, 24px grid).
		 *
		 * The path data is hardcoded below, so the markup is safe to print as is.
		 *
		 * @since 1.5.0
		 * @param string $name Icon key.
		 * @return string SVG markup, or an empty string for an unknown key.
		 */
		private static function icon( $name ) {
			$paths = array(
				'translate' => 'M3 5h12M9 3v2m1.05 9.5A18 18 0 0 1 6.4 9m6.1 9h7M11 21l5-10 5 10M12.75 5C11.8 10.8 8.1 15.6 3 18.1',
				'bolt'      => 'M13 10V3L4 14h7v7l9-11h-7z',
				'layers'    => 'M12 3 3 8l9 5 9-5-9-5zM3 13l9 5 9-5M3 17.5l9 5 9-5',
				'wrench'    => 'M10.3 4.3c-.4 1.8.1 3.7 1.5 5.1 1.4 1.4 3.3 1.9 5.1 1.5l3.8 3.8a2.1 2.1 0 0 1-3 3l-3.8-3.8a6 6 0 0 1-7.2-7.2L9 9l2-2-1.7-2.7z',
				'plug'      => 'M9 3v5m6-5v5M6 8h12v4a6 6 0 0 1-12 0V8zm6 10v3',
				'refresh'   => 'M4 4v5h.6m14.8 2A8 8 0 0 0 4.6 9m0 0H9m11 11v-5h-.6m0 0a8 8 0 0 1-14.8-2m14.8 2H15',
				'search'    => 'M21 21l-6-6m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0z',
				'copy'      => 'M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z',
				'warning'   => 'M12 9v2m0 4h.01M5.1 19h13.8c1.5 0 2.5-1.7 1.7-3L13.7 4c-.8-1.3-2.7-1.3-3.5 0L3.3 16c-.8 1.3.2 3 1.8 3z',
				'check'     => 'M5 13l4 4L19 7',
				'book'      => 'M12 6.3C10.5 5 8.4 4.5 6 4.5c-1.2 0-2.3.2-3 .5v13c.7-.3 1.8-.5 3-.5 2.4 0 4.5.5 6 1.8m0-13c1.5-1.3 3.6-1.8 6-1.8 1.2 0 2.3.2 3 .5v13c-.7-.3-1.8-.5-3-.5-2.4 0-4.5.5-6 1.8m0-13v13',
				'shield'    => 'M12 3l8 3v6c0 4.5-3.2 8.3-8 9-4.8-.7-8-4.5-8-9V6l8-3zM9 12l2 2 4-4',
				'arrow'     => 'M5 12h14m-6-6 6 6-6 6',
				'lock'      => 'M7 11V8a5 5 0 0 1 10 0v3M6 11h12v9H6z',
				'chevron'   => 'M6 9l6 6 6-6',
			);

			if ( ! isset( $paths[ $name ] ) ) {
				return '';
			}

			return '<svg class="linguator-mcp-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $paths[ $name ] . '"/></svg>';
		}

		/**
		 * One status tile.
		 *
		 * @since 1.4.0
		 * @param string $label Tile label.
		 * @param string $state ok|warn|bad.
		 * @param string $value Main text.
		 * @param string $note  Small text under the value.
		 * @param string $icon  Icon key for icon().
		 * @return void
		 */
		private static function stat( $label, $state, $value, $note = '', $icon = '' ) {
			?>
			<div class="linguator-mcp-stat is-<?php echo esc_attr( $state ); ?>">
				<div class="linguator-mcp-stat-top">
					<span class="linguator-mcp-stat-label"><?php echo esc_html( $label ); ?></span>
					<?php if ( '' !== $icon ) : ?>
						<span class="linguator-mcp-stat-icon"><?php echo self::icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?></span>
					<?php endif; ?>
				</div>
				<span class="linguator-mcp-stat-value">
					<span class="linguator-mcp-dot is-<?php echo esc_attr( $state ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $value ); ?>
				</span>
				<?php if ( '' !== $note ) : ?>
					<span class="linguator-mcp-stat-note"><?php echo esc_html( $note ); ?></span>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * A read-only value with a copy button.
		 *
		 * @since 1.4.0
		 * @param string $id    Element id for the value.
		 * @param string $label Field label.
		 * @param string $value Value to show and copy.
		 * @return void
		 */
		private static function copy_field( $id, $label, $value ) {
			?>
			<div class="linguator-mcp-field">
				<span class="linguator-mcp-field-label"><?php echo esc_html( $label ); ?></span>
				<code class="linguator-mcp-code-inline" id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $value ); ?></code>
				<button type="button" class="button button-small linguator-mcp-copy" data-linguator-mcp-copy="<?php echo esc_attr( $id ); ?>" data-linguator-mcp-done="<?php echo esc_attr( __( 'Copied', 'translate-words' ) ); ?>"><?php echo esc_html( __( 'Copy', 'translate-words' ) ); ?></button>
			</div>
			<?php
		}

		/**
		 * A code block with a copy button.
		 *
		 * @since 1.4.0
		 * @param string $id   Element id for the code.
		 * @param string $code Code to show and copy.
		 * @return void
		 */
		private static function code_block( $id, $code ) {
			?>
			<div class="linguator-mcp-code">
				<button type="button" class="button button-small linguator-mcp-copy" data-linguator-mcp-copy="<?php echo esc_attr( $id ); ?>" data-linguator-mcp-done="<?php echo esc_attr( __( 'Copied', 'translate-words' ) ); ?>"><?php echo esc_html( __( 'Copy', 'translate-words' ) ); ?></button>
				<pre id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $code ); ?></pre>
			</div>
			<?php
		}

		/**
		 * One expandable tool row in the tools list.
		 *
		 * @since 1.7.0
		 * @param array $tool Tool entry, as built by tools_by_pack().
		 * @return void
		 */
		private static function tool_row( array $tool ) {
			$info = self::kind_info( $tool['kind'] );
			?>
			<details class="linguator-mcp-tool" data-linguator-mcp-kind="<?php echo esc_attr( $tool['kind'] ); ?>" data-linguator-mcp-search="<?php echo esc_attr( strtolower( $tool['name'] . ' ' . $tool['label'] . ' ' . $tool['description'] ) ); ?>">
				<summary>
					<span class="linguator-mcp-tool-main">
						<span class="linguator-mcp-tool-title"><?php echo esc_html( $tool['label'] ); ?></span>
						<span class="linguator-mcp-tool-desc"><?php echo esc_html( self::short_description( $tool['description'] ) ); ?> <code class="linguator-mcp-tool-name"><?php echo esc_html( $tool['name'] ); ?></code></span>
					</span>
					<span class="linguator-mcp-badge <?php echo esc_attr( $info[1] ); ?>"><?php echo esc_html( $info[0] ); ?></span>
				</summary>
				<div class="linguator-mcp-tool-body">
					<?php $example = self::example( $tool['name'] ); ?>
					<?php if ( $example ) : ?>
						<?php $example_id = 'linguator-mcp-ex-' . sanitize_html_class( str_replace( '/', '-', $tool['name'] ) ); ?>
						<div class="linguator-mcp-examples">
							<div class="linguator-mcp-example">
								<span class="linguator-mcp-example-label"><?php echo esc_html( __( 'Try asking', 'translate-words' ) ); ?></span>
								<div class="linguator-mcp-example-row">
									<span class="linguator-mcp-try-text" id="<?php echo esc_attr( $example_id ); ?>"><?php echo esc_html( $example['try'] ); ?></span>
									<button type="button" class="linguator-mcp-icon-btn linguator-mcp-copy" data-linguator-mcp-copy="<?php echo esc_attr( $example_id ); ?>" data-linguator-mcp-done="<?php echo esc_attr( __( 'Copied', 'translate-words' ) ); ?>" data-linguator-mcp-icon aria-label="<?php echo esc_attr( __( 'Copy', 'translate-words' ) ); ?>"><?php echo self::icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?></button>
								</div>
							</div>
							<div class="linguator-mcp-example">
								<span class="linguator-mcp-example-label"><?php echo esc_html( __( 'What it returns', 'translate-words' ) ); ?></span>
								<ul>
									<?php foreach ( $example['returns'] as $returns_line ) : ?>
										<li><?php echo esc_html( $returns_line ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						</div>
					<?php endif; ?>
					<?php if ( 'read' !== $tool['kind'] ) : ?>
						<p class="linguator-mcp-step-text"><?php echo esc_html( $info[2] ); ?></p>
					<?php endif; ?>
					<details class="linguator-mcp-tool-full">
						<summary><?php echo esc_html( __( 'Full instructions sent to AI', 'translate-words' ) ); ?></summary>
						<p><?php echo esc_html( $tool['description'] ); ?></p>
					</details>
				</div>
			</details>
			<?php
		}

		/**
		 * Renders the page.
		 *
		 * @since 1.0.0
		 * @return void
		 */
		public static function render() {
			if ( ! LMAT_MCP_Ability_Access::can_connect() ) {
				return;
			}

			$abilities_available = function_exists( 'wp_register_ability' );
			$adapter_present     = LMAT_MCP_Module::adapter_available();
			$adapter_compatible  = LMAT_MCP_Module::adapter_is_compatible();
			$adapter_version     = LMAT_MCP_Module::adapter_version();
			$adapter_source      = LMAT_MCP_Module::adapter_source_name();
			$packs               = LMAT_MCP_Module::packs();
			$tools               = self::tools_by_pack( $packs );
			$tool_total          = 0;

			$kind_totals = array(
				'read'        => 0,
				'write'       => 0,
				'destructive' => 0,
			);

			foreach ( $tools as $pack_tools ) {
				$tool_total += count( $pack_tools );

				foreach ( $pack_tools as $pack_tool ) {
					++$kind_totals[ $pack_tool['kind'] ];
				}
			}

			$server        = LMAT_MCP_Module::MCP_REST_NAMESPACE;
			$rest_endpoint = rest_url( LMAT_MCP_Module::MCP_REST_NAMESPACE . '/mcp' );
			$mcp_endpoint  = rest_url( $server . '/' . LMAT_MCP_Module::MCP_REST_ROUTE );
			$user          = wp_get_current_user();
			$username      = 'linguator-mcp';
			$json_flags    = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

			// The proxy forwards this endpoint-bound credential to the same MCP route.
			$stdio_json = (string) wp_json_encode(
				array( 'mcpServers' => array( $server => array(
					'command' => 'npx',
					'args' => array( '-y', 'mcp-remote', $mcp_endpoint, '--header', 'Authorization: Basic REPLACE_WITH_BASE64_OF_' . $username . ':PLUGIN_TOKEN' ),
				) ) ), $json_flags
			);

			// A visible placeholder, not a realistic Base64 blob a user could paste unchanged.
			$http_json = (string) wp_json_encode(
				array(
					'mcpServers' => array(
						$server => array(
							'type'    => 'http',
							'url'     => $mcp_endpoint,
							'headers' => array(
								'Authorization' => 'Basic REPLACE_WITH_BASE64_OF_' . $username . ':PLUGIN_TOKEN',
							),
						),
					),
				),
				$json_flags
			);
			?>
			<div class="wrap">
				<div class="linguator-mcp">

					<?php
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only sub-tab switch.
					$access_tab = current_user_can( 'manage_options' ) && isset( $_GET['section'] ) && 'access' === $_GET['section'];
					?>

					<header class="linguator-mcp-header">
							<div class="linguator-mcp-header-text">
								<h1><?php echo esc_html( __( 'Connect AI to your translations', 'translate-words' ) ); ?></h1>
								<p class="linguator-mcp-lead"><?php echo esc_html( __( 'Translate pages, find missing translations, and manage languages just by chatting with Claude, Codex, or Cursor.', 'translate-words' ) ); ?></p>
								<p class="linguator-mcp-assure"><?php echo self::icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?><span><?php echo esc_html( __( 'This connection can only run Linguator translation tools, within your account permissions.', 'translate-words' ) ); ?></span></p>
							</div>
							<?php if ( $tool_total > 0 ) : ?>
								<a class="linguator-mcp-header-link" data-linguator-mcp-view="tools" href="<?php echo esc_url( self::url() . '#linguator-mcp-tools' ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: number of tools. */
											__( 'Browse %d tools', 'translate-words' ),
											$tool_total
										)
									);
									echo self::icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon().
									?>
								</a>
							<?php endif; ?>
						</header>
						<hr class="wp-header-end">

					<div class="linguator-mcp-stats">
							<?php
							self::stat(
								__( 'WordPress support', 'translate-words' ),
								$abilities_available ? 'ok' : 'bad',
								$abilities_available ? __( 'Available', 'translate-words' ) : __( 'Not available', 'translate-words' ),
								$abilities_available
									? sprintf(
										/* translators: %s: WordPress version. */
										__( 'WordPress %s · Abilities API', 'translate-words' ),
										get_bloginfo( 'version' )
									)
									: __( 'Requires WordPress 6.9 or later.', 'translate-words' ),
								'bolt'
							);
							self::stat(
								__( 'Connected plugins', 'translate-words' ),
								empty( $packs ) ? 'warn' : 'ok',
								empty( $packs )
									? __( 'None active', 'translate-words' )
									: sprintf(
										/* translators: %d: number of active translation plugins. */
										__( '%d active', 'translate-words' ),
										count( $packs )
									),
								empty( $packs )
									? __( 'No supported translation plugin is ready.', 'translate-words' )
									: implode( ', ', wp_list_pluck( $packs, 'label' ) ),
								'layers'
							);
							self::stat(
								__( 'AI tools', 'translate-words' ),
								$tool_total > 0 ? 'ok' : 'warn',
								(string) $tool_total,
								__( 'Available to AI assistants', 'translate-words' ),
								'wrench'
							);
							self::stat(
								__( 'MCP connection', 'translate-words' ),
								! $adapter_present ? 'warn' : ( $adapter_compatible ? 'ok' : 'bad' ),
								! $adapter_present ? __( 'Not installed', 'translate-words' ) : ( $adapter_compatible ? __( 'Detected', 'translate-words' ) : __( 'Outdated', 'translate-words' ) ),
								! $adapter_present
									? __( 'Install the MCP Adapter to connect AI apps.', 'translate-words' )
									: ( $adapter_compatible
										? sprintf(
											/* translators: %s: MCP Adapter version. */
											__( 'Version %s · Ready to connect', 'translate-words' ),
											$adapter_version ? $adapter_version : __( 'unknown', 'translate-words' )
										)
										: sprintf(
											/* translators: 1: MCP Adapter version, 2: plugin that bundles it. */
											__( 'Version %1$s from %2$s is too old. Update or disable that copy.', 'translate-words' ),
											$adapter_version ? $adapter_version : __( 'unknown', 'translate-words' ),
											$adapter_source ? $adapter_source : __( 'another plugin', 'translate-words' )
										)
									),
								'plug'
							);
							?>
						</div>

						<section class="linguator-mcp-card linguator-mcp-connect" id="linguator-mcp-connect">
						<div class="linguator-mcp-card-head">
							<h2><?php echo esc_html( __( 'Connect an AI app', 'translate-words' ) ); ?></h2>
							<p class="linguator-mcp-hint"><?php echo esc_html( __( 'Pick your AI app, copy the setup prompt, and paste it into the app. Takes about a minute.', 'translate-words' ) ); ?></p>
						</div>
						<div class="linguator-mcp-card-body">

						<?php if ( $adapter_present && ! $adapter_compatible ) : ?>
							<div class="linguator-mcp-notice is-error">
								<strong><?php echo esc_html( __( 'An outdated MCP Adapter is loaded.', 'translate-words' ) ); ?></strong>
								<?php echo esc_html( sprintf( /* translators: 1: MCP Adapter version, 2: plugin that bundles it. */ __( 'Version %1$s from %2$s is active. This module requires MCP Adapter 0.7.0 or newer. The loaded copy may be bundled by another plugin, such as Elementor.', 'translate-words' ), $adapter_version ? $adapter_version : __( 'unknown', 'translate-words' ), $adapter_source ? $adapter_source : __( 'an unknown plugin', 'translate-words' ) ) ); ?>
								<?php
								$outdated_action = LMAT_MCP_Adapter_Installer::can_manage() ? LMAT_MCP_Adapter_Installer::outdated_action() : '';
								if ( '' !== $outdated_action ) :
									$outdated_labels = array(
										'install'  => __( 'Install latest version', 'translate-words' ),
										'activate' => __( 'Activate latest version', 'translate-words' ),
										'update'   => __( 'Update to latest version', 'translate-words' ),
									);
									?>
									<p>
										<button type="button" class="button button-primary" data-linguator-mcp-adapter="<?php echo esc_attr( $outdated_action ); ?>"><?php echo esc_html( $outdated_labels[ $outdated_action ] ); ?></button>
									</p>
									<p class="linguator-mcp-adapter-message" data-linguator-mcp-adapter-message role="alert" hidden></p>
								<?php endif; ?>
							</div>
						<?php elseif ( ! $adapter_present ) : ?>
							<?php
							$adapter_state = LMAT_MCP_Adapter_Installer::state();
							$can_manage    = LMAT_MCP_Adapter_Installer::can_manage();
							?>
							<div class="linguator-mcp-notice is-info">
								<strong><?php echo esc_html( __( 'The MCP Adapter plugin is needed first.', 'translate-words' ) ); ?></strong>
								<?php if ( 'inactive' === $adapter_state ) : ?>
									<?php echo esc_html( __( 'It is installed but not active. Activate it and the server is published automatically.', 'translate-words' ) ); ?>
								<?php else : ?>
									<?php echo esc_html( __( 'It is the transport AI apps use to reach these tools. Install it from here. The server is published automatically. The tools already work over the WordPress REST API without it.', 'translate-words' ) ); ?>
								<?php endif; ?>
								<p>
									<?php if ( $can_manage && 'inactive' === $adapter_state ) : ?>
										<button type="button" class="button button-primary" data-linguator-mcp-adapter="activate"><?php echo esc_html( __( 'Activate MCP Adapter', 'translate-words' ) ); ?></button>
									<?php elseif ( $can_manage ) : ?>
										<button type="button" class="button button-primary" data-linguator-mcp-adapter="install"><?php echo esc_html( __( 'Install and activate MCP Adapter', 'translate-words' ) ); ?></button>
									<?php endif; ?>
								</p>
								<p class="linguator-mcp-adapter-message" data-linguator-mcp-adapter-message role="alert" hidden></p>
							</div>
						<?php endif; ?>

						<ol class="linguator-mcp-steps">
							<li class="is-done" data-linguator-mcp-step="app">
								<h3 class="linguator-mcp-step-title"><?php echo esc_html( __( 'Choose AI app', 'translate-words' ) ); ?></h3>
								<div class="linguator-mcp-clients" role="radiogroup" aria-label="<?php echo esc_attr( __( 'AI app', 'translate-words' ) ); ?>">
									<?php foreach ( LMAT_MCP_Connect::clients() as $client_id => $client_label ) : ?>
										<label class="linguator-mcp-client">
											<input type="radio" name="linguator-mcp-client" value="<?php echo esc_attr( $client_id ); ?>" <?php checked( 'claude-code', $client_id ); ?>>
											<span><?php echo esc_html( $client_label ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</li>
							<li data-linguator-mcp-step="prompt">
								<h3 class="linguator-mcp-step-title"><?php echo esc_html( __( 'Generate setup details', 'translate-words' ) ); ?></h3>
								<p class="linguator-mcp-step-text" data-linguator-mcp-generate-intro><?php echo esc_html( __( 'Each app receives a token restricted to this plugin. Tokens are shown once and keep working until you disconnect the app. Generating a new token replaces the previous token for that app. Disconnect an app under Manage connection.', 'translate-words' ) ); ?></p>
								<p>
									<button type="button" class="button button-primary" data-linguator-mcp-generate <?php disabled( ! $adapter_compatible ); ?>><?php echo esc_html( __( 'Generate & copy prompt', 'translate-words' ) ); ?></button>
								</p>
								<div class="linguator-mcp-notice" id="linguator-mcp-error" role="alert" hidden></div>
								<div id="linguator-mcp-prompt-wrap" hidden>
									<div class="linguator-mcp-ready">
										<span class="linguator-mcp-ready-icon"><?php echo self::icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?></span>
										<div class="linguator-mcp-ready-text">
											<strong id="linguator-mcp-ready-title"></strong>
											<span id="linguator-mcp-ready-note"></span>
										</div>
										<div class="linguator-mcp-ready-actions">
											<button type="button" class="linguator-mcp-btn-outline linguator-mcp-copy" data-linguator-mcp-copy="linguator-mcp-prompt" data-linguator-mcp-done="<?php echo esc_attr( __( 'Copied', 'translate-words' ) ); ?>"><?php echo self::icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?><span><?php echo esc_html( __( 'Copy again', 'translate-words' ) ); ?></span></button>
											<button type="button" class="linguator-mcp-link-btn" data-linguator-mcp-toggle="linguator-mcp-term" data-linguator-mcp-show="<?php echo esc_attr( __( 'Show prompt', 'translate-words' ) ); ?>" data-linguator-mcp-hide="<?php echo esc_attr( __( 'Hide prompt', 'translate-words' ) ); ?>" aria-expanded="false" aria-controls="linguator-mcp-term"><span><?php echo esc_html( __( 'Show prompt', 'translate-words' ) ); ?></span><?php echo self::icon( 'chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?></button>
										</div>
									</div>
									<div class="linguator-mcp-privacy">
										<span class="linguator-mcp-privacy-text"><?php echo self::icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?><?php echo esc_html( __( 'This prompt contains your plugin token. Don\'t share it or paste it in public chats.', 'translate-words' ) ); ?></span>
										<button type="button" class="linguator-mcp-link-btn" data-linguator-mcp-regenerate><?php echo esc_html( __( 'Create a new token (revokes the old one)', 'translate-words' ) ); ?></button>
									</div>
									<p class="linguator-mcp-step-text" id="linguator-mcp-saved-note" hidden><?php echo esc_html( __( 'Tokens are shown only when created. Generating a new token revokes the previous token for this app.', 'translate-words' ) ); ?></p>
									<div class="linguator-mcp-term" id="linguator-mcp-term" hidden>
										<div class="linguator-mcp-term-bar">
											<span class="linguator-mcp-term-title"><span class="linguator-mcp-term-dot" aria-hidden="true"></span><?php echo esc_html( __( 'Setup prompt', 'translate-words' ) ); ?></span>
										</div>
										<textarea id="linguator-mcp-prompt" class="linguator-mcp-prompt" rows="9" readonly aria-label="<?php echo esc_attr( __( 'Setup prompt', 'translate-words' ) ); ?>"></textarea>
									</div>
									<div class="linguator-mcp-cli" id="linguator-mcp-cli" hidden>
										<span class="linguator-mcp-cli-label"><?php echo esc_html( __( 'Prefer the terminal? Run this instead', 'translate-words' ) ); ?></span>
										<?php self::code_block( 'linguator-mcp-cli-cmd', '' ); ?>
									</div>
								</div>
							</li>
							<li data-linguator-mcp-step="connect">
								<h3 class="linguator-mcp-step-title"><?php echo esc_html( __( 'Paste it into your AI app', 'translate-words' ) ); ?></h3>
								<p class="linguator-mcp-step-text" data-linguator-mcp-paste-intro><?php echo esc_html( __( 'Paste the setup prompt into your AI app. The connection will be saved automatically, and this page will confirm when it is ready.', 'translate-words' ) ); ?></p>
								<div class="linguator-mcp-status" id="linguator-mcp-status" role="status" aria-live="polite" hidden></div>
								<div class="linguator-mcp-try" id="linguator-mcp-try" hidden>
									<span class="linguator-mcp-try-label"><?php echo esc_html( __( 'Try asking', 'translate-words' ) ); ?> <span id="linguator-mcp-try-client"></span></span>
									<div class="linguator-mcp-try-list">
										<?php
										$try_prompts = array(
											__( 'Show posts missing a French translation', 'translate-words' ),
											__( 'Translate all draft pages to Spanish', 'translate-words' ),
											__( 'Which languages are active on this site?', 'translate-words' ),
										);
										foreach ( $try_prompts as $try_index => $try_prompt ) :
											$try_id = 'linguator-mcp-try-' . ( $try_index + 1 );
											?>
											<div class="linguator-mcp-try-item">
												<span class="linguator-mcp-try-text" id="<?php echo esc_attr( $try_id ); ?>"><?php echo esc_html( $try_prompt ); ?></span>
												<button type="button" class="linguator-mcp-icon-btn linguator-mcp-copy" data-linguator-mcp-copy="<?php echo esc_attr( $try_id ); ?>" data-linguator-mcp-done="<?php echo esc_attr( __( 'Copied', 'translate-words' ) ); ?>" data-linguator-mcp-icon aria-label="<?php echo esc_attr( __( 'Copy', 'translate-words' ) ); ?>"><?php echo self::icon( 'copy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?></button>
											</div>
										<?php endforeach; ?>
									</div>
								</div>
							</li>
						</ol>

						<details class="linguator-mcp-manual linguator-mcp-management">
							<summary><span class="linguator-mcp-manual-title"><?php echo esc_html( __( 'Manage connection', 'translate-words' ) ); ?></span></summary>
							<div class="linguator-mcp-connections-heading">
								<h3><?php echo esc_html( __( 'Your saved app connections', 'translate-words' ) ); ?></h3>
								<button type="button" class="button linguator-mcp-connections-refresh" data-linguator-mcp-refresh-connections><?php echo esc_html( __( 'Refresh', 'translate-words' ) ); ?></button>
							</div>
							<p class="linguator-mcp-foot"><?php echo esc_html( __( 'Connections created by your account for this plugin. Last used updates periodically and does not show live online status. Disconnect an app to cancel its token.', 'translate-words' ) ); ?></p>
							<p class="linguator-mcp-foot" data-linguator-mcp-connections-message role="status" hidden></p>
							<div class="linguator-mcp-connections" data-linguator-mcp-connections></div>
						</details>
<details class="linguator-mcp-manual">
							<summary>
								<span class="linguator-mcp-manual-title"><?php echo esc_html( __( 'Set up manually instead', 'translate-words' ) ); ?></span>
								<span class="linguator-mcp-manual-note"><?php echo esc_html( __( 'Collapsed by default · for advanced users and other apps', 'translate-words' ) ); ?></span>
							</summary>
							<ol class="linguator-mcp-mini-steps">
								<li>Generate a plugin-scoped token above. Use its MCP username and token below.</li>
								<li><?php echo esc_html( __( 'Copy the config below into your app\'s MCP settings and replace the password placeholder', 'translate-words' ) ); ?></li>
								<li><?php echo esc_html( __( 'Restart the app', 'translate-words' ) ); ?></li>
							</ol>
							<?php self::copy_field( 'linguator-mcp-mcp-url', __( 'MCP address', 'translate-words' ), $mcp_endpoint ); ?>

							<div class="linguator-mcp-tabs" role="tablist" aria-label="<?php echo esc_attr( __( 'Connection type', 'translate-words' ) ); ?>">
								<button type="button" class="linguator-mcp-tab" role="tab" id="linguator-mcp-tab-stdio" aria-controls="linguator-mcp-panel-stdio" aria-selected="true"><?php echo esc_html( __( 'Local app (npx)', 'translate-words' ) ); ?></button>
								<button type="button" class="linguator-mcp-tab" role="tab" id="linguator-mcp-tab-http" aria-controls="linguator-mcp-panel-http" aria-selected="false"><?php echo esc_html( __( 'Remote (HTTP)', 'translate-words' ) ); ?></button>
							</div>
							<div class="linguator-mcp-panel" role="tabpanel" id="linguator-mcp-panel-stdio" aria-labelledby="linguator-mcp-tab-stdio">
								<p><?php echo esc_html( __( 'Works with Claude Desktop, Cursor and similar apps. Needs Node.js installed.', 'translate-words' ) ); ?></p>
								<div class="linguator-mcp-chips">
									<span class="linguator-mcp-chip"><strong><?php echo esc_html( __( 'Claude Desktop:', 'translate-words' ) ); ?></strong> <?php echo esc_html( __( 'Settings › Developer › Edit Config', 'translate-words' ) ); ?></span>
									<span class="linguator-mcp-chip"><strong><?php echo esc_html( __( 'Cursor:', 'translate-words' ) ); ?></strong> ~/.cursor/mcp.json</span>
								</div>
								<?php self::code_block( 'linguator-mcp-json-stdio', $stdio_json ); ?>
							</div>
							<div class="linguator-mcp-panel" role="tabpanel" id="linguator-mcp-panel-http" aria-labelledby="linguator-mcp-tab-http" hidden>
								<p><?php echo esc_html( __( 'No proxy needed. The Authorization value is the MCP username and plugin-scoped token joined by a colon, then Base64 encoded. Pasting the placeholder unchanged returns HTTP 401.', 'translate-words' ) ); ?></p>
								<?php self::code_block( 'linguator-mcp-json-http', $http_json ); ?>
							</div>
						</details>

<?php if ( ! is_ssl() ) : ?>
							<div class="linguator-mcp-notice is-icon"><?php echo self::icon( 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?><span><?php echo esc_html( __( 'HTTPS is required for MCP tokens, except in a WordPress local or development environment.', 'translate-words' ) ); ?></span></div>
						<?php endif; ?>
						</div>
					</section>

					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<nav class="nav-tab-wrapper linguator-mcp-page-tabs" id="linguator-mcp-tabs" aria-label="<?php echo esc_attr( __( 'MCP settings', 'translate-words' ) ); ?>">
							<a class="nav-tab <?php echo ! $access_tab ? 'nav-tab-active' : ''; ?>" <?php if ( ! $access_tab ) { echo 'aria-current="page"'; } ?> data-linguator-mcp-view="tools" href="<?php echo esc_url( self::url() . '#linguator-mcp-tabs' ); ?>"><?php echo esc_html( __( 'Connection & Tools', 'translate-words' ) ); ?></a>
							<a class="nav-tab <?php echo $access_tab ? 'nav-tab-active' : ''; ?>" <?php if ( $access_tab ) { echo 'aria-current="page"'; } ?> data-linguator-mcp-view="access" href="<?php echo esc_url( self::url( array( 'section' => 'access' ) ) . '#linguator-mcp-tabs' ); ?>"><?php echo esc_html( __( 'Ability Access', 'translate-words' ) ); ?></a>
						</nav>
						<div data-linguator-mcp-view-panel="access" <?php echo $access_tab ? '' : 'hidden'; ?>>
							<?php LMAT_MCP_Ability_Access::render(); ?>
						</div>
					<?php endif; ?>

					<div data-linguator-mcp-view-panel="tools" <?php echo $access_tab ? 'hidden' : ''; ?>>
					<div class="linguator-mcp-tools-bar" id="linguator-mcp-tools">
						<div>
							<h2 class="linguator-mcp-section-title"><?php echo esc_html( __( 'Available tools', 'translate-words' ) ); ?></h2>
							<p class="linguator-mcp-foot"><?php echo esc_html( __( 'Only Linguator tools are available through this connection. User and plugin administration are excluded.', 'translate-words' ) ); ?></p>
						</div>
						<?php if ( $tool_total > 0 ) : ?>
							<div class="linguator-mcp-filters">
								<span class="linguator-mcp-search-wrap">
									<?php echo self::icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?>
									<input type="search" class="linguator-mcp-search" placeholder="<?php echo esc_attr( __( 'Search tools or tasks...', 'translate-words' ) ); ?>" aria-label="<?php echo esc_attr( __( 'Search tools', 'translate-words' ) ); ?>">
								</span>
								<div class="linguator-mcp-segment" role="group" aria-label="<?php echo esc_attr( __( 'Filter by permission', 'translate-words' ) ); ?>">
									<button type="button" class="linguator-mcp-segment-btn" data-linguator-mcp-kind-filter="" aria-pressed="true"><?php echo esc_html( __( 'All', 'translate-words' ) . ' ' . $tool_total ); ?></button>
									<button type="button" class="linguator-mcp-segment-btn" data-linguator-mcp-kind-filter="read" aria-pressed="false"><?php echo esc_html( __( 'Read only', 'translate-words' ) . ' ' . $kind_totals['read'] ); ?></button>
									<button type="button" class="linguator-mcp-segment-btn" data-linguator-mcp-kind-filter="change" aria-pressed="false"><?php echo esc_html( __( 'Changes site', 'translate-words' ) . ' ' . ( $kind_totals['write'] + $kind_totals['destructive'] ) ); ?></button>
								</div>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $tool_total > 0 ) : ?>
						<div class="linguator-mcp-banner is-read" data-linguator-mcp-banner="read" hidden>
							<?php echo self::icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?>
							<span>
								<strong>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: number of read-only tools. */
											__( 'These %d tools only read information.', 'translate-words' ),
											$kind_totals['read']
										)
									);
									?>
								</strong>
								<?php echo esc_html( __( 'They never change anything on your site.', 'translate-words' ) ); ?>
							</span>
						</div>
						<div class="linguator-mcp-banner is-change" data-linguator-mcp-banner="change" hidden>
							<?php echo self::icon( 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG from icon(). ?>
							<span>
								<strong>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: number of tools that change the site. */
											__( 'These %d tools create or update content on your site.', 'translate-words' ),
											$kind_totals['write'] + $kind_totals['destructive']
										)
									);
									?>
								</strong>
								<?php echo esc_html( __( 'They only run for users whose role allows the change.', 'translate-words' ) ); ?>
							</span>
						</div>
					<?php endif; ?>

					<?php if ( empty( $packs ) ) : ?>
						<div class="linguator-mcp-card linguator-mcp-empty">
							<strong><?php echo esc_html( __( 'No tools yet', 'translate-words' ) ); ?></strong>
							<?php echo esc_html( __( 'Tools appear here when a supported translation plugin is active and ready.', 'translate-words' ) ); ?>
						</div>
					<?php endif; ?>

					<?php if ( count( $packs ) > 1 ) : ?>
						<div class="linguator-mcp-pack-tabs" role="tablist" aria-label="<?php echo esc_attr( __( 'Translation plugins', 'translate-words' ) ); ?>">
							<?php foreach ( $packs as $pack_index => $pack ) : ?>
								<button type="button" class="linguator-mcp-pack-tab" role="tab" data-linguator-mcp-pack-tab="<?php echo esc_attr( $pack['id'] ); ?>" aria-selected="<?php echo 0 === $pack_index ? 'true' : 'false'; ?>">
									<span><?php echo esc_html( $pack['label'] ); ?></span>
									<span class="linguator-mcp-pack-tab-count" data-linguator-mcp-tab-count="<?php echo esc_attr( $pack['id'] ); ?>"><?php echo esc_html( (string) count( $tools[ $pack['id'] ] ) ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php foreach ( $packs as $pack ) : ?>
						<?php $pack_tools = $tools[ $pack['id'] ]; ?>
						<section class="linguator-mcp-pack" data-linguator-mcp-pack="<?php echo esc_attr( $pack['id'] ); ?>" data-linguator-mcp-total="<?php echo esc_attr( (string) count( $pack_tools ) ); ?>">
							<div class="linguator-mcp-pack-head">
								<div>
									<h3 class="linguator-mcp-pack-name"><?php echo esc_html( $pack['label'] ); ?></h3>
									<?php if ( ! empty( $pack['description'] ) ) : ?>
										<p class="linguator-mcp-pack-desc"><?php echo esc_html( $pack['description'] ); ?></p>
									<?php endif; ?>
								</div>
								<span class="linguator-mcp-pack-count" data-linguator-mcp-showing="<?php echo esc_attr( /* translators: 1: tools shown, 2: total tools. */ __( 'Showing %1$s of %2$s tools', 'translate-words' ) ); ?>" data-linguator-mcp-grand="<?php echo esc_attr( (string) count( $pack_tools ) ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: 1: tools shown in this tool set, 2: total tools. */
											__( 'Showing %1$s of %2$s tools', 'translate-words' ),
											count( $pack_tools ),
											count( $pack_tools )
										)
									);
									?>
								</span>
							</div>
							<?php foreach ( self::grouped_tools( $pack, $pack_tools ) as $group ) : ?>
								<div class="linguator-mcp-group" data-linguator-mcp-group>
									<div class="linguator-mcp-group-head">
										<span class="linguator-mcp-group-name"><?php echo esc_html( $group['label'] ); ?></span>
										<span class="linguator-mcp-group-count" data-linguator-mcp-group-count data-linguator-mcp-count-label="<?php echo esc_attr( /* translators: %d: number of tools in this group. */ __( '%d tools', 'translate-words' ) ); ?>">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %d: number of tools in this group. */
													__( '%d tools', 'translate-words' ),
													count( $group['tools'] )
												)
											);
											?>
										</span>
									</div>
									<?php foreach ( $group['tools'] as $tool ) : ?>
										<?php self::tool_row( $tool ); ?>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</section>
					<?php endforeach; ?>

<?php if ( $tool_total > 0 ) : ?>
						<p class="linguator-mcp-no-results linguator-mcp-empty" hidden><?php echo esc_html( __( 'No tools match your search.', 'translate-words' ) ); ?></p>
					<?php endif; ?>
					</div>
				</div>
			</div>
			<?php
		}
	}
}
