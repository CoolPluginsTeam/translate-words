<?php
namespace Linguator\Supported_Blocks;

use Linguator\Settings\Header\Header;
use WP_Block_Type_Registry;

/**
 * Do not access the page directly
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Supported_Blocks' ) ) {
	/**
	 * Class Supported_Blocks
	 *
	 * This class handles the supported blocks for the Linguator plugin.
	 *
	 * @package Linguator
	 */
	class Supported_Blocks {
		/**
		 * Singleton instance.
		 *
		 * @var Supported_Blocks
		 */
		private static $instance = null;


		/**
		 * Stores custom block data for processing and retrieval.
		 *
		 * @var array
		 */

		/**
		 * Linguator plugin category.
		 *
		 * @var array
		 */
		private $linguator_plugin_category = array();

		/**
		 * Transient that caches the parsed WPML XML data.
		 *
		 * @var string
		 */
		const WPML_CACHE_KEY = 'lmat_wpml_blocks_rules';

		/**
		 * Parsed WPML XML data for this request (see linguator_parse_wpml_config_blocks()).
		 *
		 * @var array|null
		 */
		private $wpml_xml_data = null;

		/**
		 * Sanitized custom block rules for this request.
		 *
		 * @var array|null
		 */
		private $custom_rules = null;

		/**
		 * Block classifications for this request, keyed by block name.
		 *
		 * @var array|null
		 */
		private $block_classifications = null;

		/**
		 * Names of blocks used as parent or ancestor by other blocks, for this request.
		 *
		 * @var array|null
		 */
		private $parent_block_names = null;

		/**
		 * Same as $parent_block_names, but also counting children people cannot insert, for this request.
		 *
		 * @var array|null
		 */
		private $all_parent_block_names = null;

		/**
		 * Get the singleton instance of the class.
		 *
		 * @return Supported_Blocks
		 */
		public static function get_instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor.
		 *
		 * @return void
		 */
		public function __construct(){
			add_filter('lmat_frontend_settings_assets', array($this, 'stop_frontend_setting_assets'), 10, 3);
			add_filter('lmat_admin_settings_assets', array($this, 'linguator_supported_blocks_assets'), 10, 3);
			add_filter('lmat_render_languages_page', array($this, 'linguator_render_supported_blocks_page'), 10, 3);
			add_action( 'upgrader_process_complete', array( $this, 'linguator_clear_wpml_blocks_cache' ) );
			add_action( 'activated_plugin', array( $this, 'linguator_clear_wpml_blocks_cache' ) );
			add_action( 'deactivated_plugin', array( $this, 'linguator_clear_wpml_blocks_cache' ) );
			add_action( 'switch_theme', array( $this, 'linguator_clear_wpml_blocks_cache' ) );
		}

		/*
		Filter to enqueue the admin supported blocks assets
		@param bool $status
		@param string $tab
		@param bool $is_settings_tab
		@return bool
		*/
		public function linguator_supported_blocks_assets($status, $tab, $is_settings_tab){
			if($is_settings_tab && $tab === 'supported-blocks' && function_exists('LMAT')){

				$header = Header::get_instance('supported-blocks', LMAT()->model);
				$header->header_assets();

				linguator_enqueue_datatable_assets();
				
				return false;
			}

			return $status;
		}

		/*
		Filter to stop the admin assets on frontend settings page
		@param bool $status
		@param string $tab
		@param bool $is_settings_tab
		@return bool
		*/
		public function stop_frontend_setting_assets($status, $tab, $is_settings_tab){
			if($is_settings_tab && $tab === 'supported-blocks'){
				return false;
			}

			return $status;
		}

		/*
		Filter to render the supported blocks page
		@param bool $status
		@param string $selected_tab
		@param string $active_tab
		@return bool
		*/
		public function linguator_render_supported_blocks_page($status, $selected_tab, $active_tab) {
			if($selected_tab === 'supported-blocks' && $active_tab === 'settings'){

				$header = Header::get_instance('supported-blocks', LMAT()->model);

				$header->header();

				$this->render_supported_blocks_page();
				return false;
			}

			return $status;
		}

		/**
		 * Render the support blocks page.
		 */
		public function render_supported_blocks_page() {
			?>
		<div class="lmat-custom-data-table-wrapper">
            <header class="lmat-page-heading">
                <div class="lmat-page-heading-row">
                    <h1><?php esc_html_e( 'Supported Blocks', 'translate-words' ); ?></h1>
                </div>
                <p><?php esc_html_e( 'Check which Gutenberg blocks support translation and add or edit their translation rules.', 'translate-words' ); ?></p>
            </header>
            <div class="lmat-custom-data-table-filters">
				<div class="lmat-filter-tab" data-column="1" data-default="all">
					<label for="lmat-blocks-category"><?php esc_html_e( 'Block category', 'translate-words' ); ?></label>
					<select id="lmat-blocks-category" name="lmat_blocks_category">
						<option value="all"><?php esc_html_e( 'All', 'translate-words' ); ?></option>
						<option value="core/">Core</option>
						<?php $this->linguator_get_blocks_category(); ?>
					</select>
				</div>
				<div class="lmat-filter-tab" data-column="3" data-default="all">
					<label for="lmat-blocks-filter"><?php esc_html_e( 'Status', 'translate-words' ); ?></label>
					<select id="lmat-blocks-filter" name="lmat_blocks_filter">
						<option value="all"><?php esc_html_e( 'All', 'translate-words' ); ?></option>
						<option value="supported"><?php esc_html_e( 'Supported Blocks', 'translate-words' ); ?></option>
						<option value="unsupported"><?php esc_html_e( 'Unsupported Blocks', 'translate-words' ); ?></option>
						<option value="no text"><?php esc_html_e( 'No text to translate', 'translate-words' ); ?></option>
					</select>
				</div>
			</div>
			<div class="lmat-custom-table-section">
				<div class="lmat-custom-table-lists">
					<table class="lmat-custom-data-table-table" id="lmat-custom-datatable">
						<thead>
							<tr>
								<th><?php esc_html_e( '#', 'translate-words' ); ?></th>
								<th><?php esc_html_e( 'Block Name', 'translate-words' ); ?></th>
								<th><?php esc_html_e( 'Block Title', 'translate-words' ); ?></th>
								<th><?php esc_html_e( 'Status', 'translate-words' ); ?></th>
								<th><?php esc_html_e( 'Modify', 'translate-words' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php 
								$this->linguator_get_supported_blocks_table()
							?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
			<?php
		}

		/**
		 * Get the blocks category.
		 */
		public function linguator_get_blocks_category() {
			$blocks_data                 = WP_Block_Type_Registry::get_instance()->get_all_registered();

			$filter_blocks_data = array_filter( $blocks_data, function( $block ) {
				return !in_array($block->category, array( 'media', 'reusable' ));
			} );
			// Namespaces that share a label (one plugin, several namespaces) become one option.
			$labels = array();
			foreach ( $filter_blocks_data as $block ) {
				$plugin_name = explode( '/', $block->name );
				$plugin_name = isset( $plugin_name[0] ) ? $plugin_name[0] : '';

				if ( '' === $plugin_name || 'core' === $plugin_name || in_array( $plugin_name, $this->linguator_plugin_category, true ) ) {
					continue;
				}

				$filter_plugin_name = $this->linguator_supported_block_name( $plugin_name );
				$filter_plugin_name = ucwords( str_replace( '-', ' ', $filter_plugin_name ) );

				$this->linguator_plugin_category[]  = $plugin_name;
				$labels[ $filter_plugin_name ][] = $plugin_name;
			}

			foreach ( $labels as $label => $namespaces ) {
				// The table filter matches the start of the block name, so the value ends with a slash
				// to match whole namespaces only. Namespaces hold only a-z, 0-9 and hyphens.
				$value = 1 === count( $namespaces ) ? $namespaces[0] . '/' : '(' . implode( '|', $namespaces ) . ')/';
				echo '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
			}
		}

		/**
		 * Prints the rows of the Supported Blocks table.
		 *
		 * Every registered block is classified by linguator_classify_block(): WPML XML first, then
		 * saved custom rules, and automatic detection only when neither exists. The table shows one
		 * simple result (Supported, Unsupported or No text) and never says which method decided it.
		 *
		 * @return void
		 */
		public function linguator_get_supported_blocks_table() {
			if ( ! class_exists( WP_Block_Type_Registry::class ) || ! method_exists( WP_Block_Type_Registry::class, 'get_all_registered' ) ) {
				return;
			}

			$s_no              = 1;
			$linguator_post_id = self::linguator_get_custom_block_post_id();
			$no_text_messages  = $this->linguator_get_no_text_messages();
			$status_labels     = array(
				'supported'   => __( 'Supported', 'translate-words' ),
				'unsupported' => __( 'Unsupported', 'translate-words' ),
				'no-text'     => __( 'No text', 'translate-words' ),
			);

			// Blocks with nothing to translate go after the others, so the useful rows come first.
			$rows         = array();
			$no_text_rows = array();

			foreach ( $this->linguator_get_block_classifications() as $classification ) {
				$row_status = $this->linguator_get_row_status( $classification );

				$row = array(
					'name'   => $classification['name'],
					'title'  => $classification['title'],
					'status' => $row_status,
					'label'  => $status_labels[ $row_status ],
					'action' => $this->linguator_get_row_action( $classification, $row_status, $no_text_messages ),
				);

				if ( 'no-text' === $row_status ) {
					$no_text_rows[] = $row;
				} else {
					$rows[] = $row;
				}
			}

			foreach ( array_merge( $rows, $no_text_rows ) as $row ) {
				echo '<tr data-block-name="' . esc_attr( strtolower( $row['name'] ) ) . '" data-block-status="' . esc_attr( $row['status'] ) . '">';
				echo '<td>' . esc_html( (string) $s_no++ ) . '</td>';
				echo '<td>' . esc_html( $row['name'] ) . '</td>';
				echo '<td>' . esc_html( $row['title'] ) . '</td>';
				echo '<td>' . esc_html( $row['label'] ) . '</td>';

				if ( 'note' === $row['action']['type'] ) {
					echo '<td><span class="lmat-block-no-text-note" tabindex="0" data-tip="' . esc_attr( $row['action']['tip'] ) . '" aria-label="' . esc_attr( $row['action']['label'] . '. ' . $row['action']['tip'] ) . '">';
					echo '<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>' . esc_html( $row['action']['label'] );
					echo '</span></td>';
				} else {
					$modify_url = add_query_arg(
						array(
							'post'           => absint( $linguator_post_id ),
							'action'         => 'edit',
							'lmat_new_block' => $row['name'],
						),
						admin_url( 'post.php' )
					);
					echo '<td><a href="' . esc_url( $modify_url ) . '">' . esc_html( $row['action']['label'] ) . '</a></td>';
				}

				echo '</tr>';
			}
		}

		/**
		 * Maps a classification to the row status used for the table text, filter and CSS.
		 *
		 * - supported: the translation engine has rules (WPML XML or saved custom rules);
		 * - no-text: excluded with translate="0" in WPML XML, or detection found nothing to translate;
		 * - unsupported: everything else, so a rule can be added.
		 *
		 * @param array $classification Result of linguator_classify_block().
		 * @return string One of supported, unsupported, no-text.
		 */
		private function linguator_get_row_status( array $classification ) {
			if ( $classification['translated'] ) {
				return 'supported';
			}

			if ( in_array( $classification['status'], array( 'xml_excluded', 'not_translatable' ), true ) ) {
				return 'no-text';
			}

			// Named in XML without a text key, and detection found a reason it holds no text.
			if ( 'xml_no_rules' === $classification['status'] && '' !== $classification['reason'] ) {
				return 'no-text';
			}

			return 'unsupported';
		}

		/**
		 * Action shown in the Modify column of a row.
		 *
		 * No text rows get a reason pill instead of a link, so an excluded block cannot be overridden by a stray click.
		 *
		 * @param array  $classification   Result of linguator_classify_block().
		 * @param string $row_status       Result of linguator_get_row_status().
		 * @param array  $no_text_messages Messages from linguator_get_no_text_messages().
		 * @return array{type: string, label: string, tip?: string} A link (type link) or a hint (type note).
		 */
		private function linguator_get_row_action( array $classification, $row_status, array $no_text_messages ) {
			if ( 'supported' === $row_status ) {
				return array(
					'type'  => 'link',
					'label' => __( 'Edit', 'translate-words' ),
				);
			}

			if ( 'unsupported' === $row_status ) {
				return array(
					'type'  => 'link',
					'label' => __( 'Add', 'translate-words' ),
				);
			}

			$reason = $classification['reason'];

			// Kept as written by XML and no other reason found.
			if ( 'xml_excluded' === $classification['status'] && '' === $reason ) {
				$reason = 'excluded';
			}

			return array( 'type' => 'note' ) + ( isset( $no_text_messages[ $reason ] ) ? $no_text_messages[ $reason ] : $no_text_messages['auto'] );
		}

		/**
		 * Short labels and tooltips for the "no text" reasons shown in the Modify column.
		 *
		 * @return array<string, array{label: string, tip: string}> Reason => message.
		 */
		private function linguator_get_no_text_messages() {
			return array(
				'excluded'    => array(
					'label' => __( 'Kept as written', 'translate-words' ),
					'tip'   => __( 'This block is set to stay as written and is not translated. Blocks placed inside it are still translated.', 'translate-words' ),
				),
				'container'   => array(
					'label' => __( 'Holds other blocks', 'translate-words' ),
					'tip'   => __( 'This block only holds other blocks. Those blocks are translated on their own.', 'translate-words' ),
				),
				'layout'      => array(
					'label' => __( 'Layout only', 'translate-words' ),
					'tip'   => __( 'This block only adds layout or design, like space, a line or a page break. It has no text of its own.', 'translate-words' ),
				),
				'separate'    => array(
					'label' => __( 'Saved separately', 'translate-words' ),
					'tip'   => __( 'This block shows content saved elsewhere, like a pattern, template part, menu or form. Translate that content where it is saved.', 'translate-words' ),
				),
				'dynamic'     => array(
					'label' => __( 'Shows site data', 'translate-words' ),
					'tip'   => __( 'This block is built when the page loads. It has no text of its own to translate.', 'translate-words' ),
				),
				'formula'     => array(
					'label' => __( 'Formula only', 'translate-words' ),
					'tip'   => __( 'This block holds a math formula, not language text.', 'translate-words' ),
				),
				'code'        => array(
					'label' => __( 'Code only', 'translate-words' ),
					'tip'   => __( 'This block holds code or a shortcode. It is kept as written so it keeps working.', 'translate-words' ),
				),
				'placeholder' => array(
					'label' => __( 'Placeholder', 'translate-words' ),
					'tip'   => __( 'WordPress shows this block when the plugin of a block is not active. Activate that plugin and add a rule for its block instead.', 'translate-words' ),
				),
				'auto'        => array(
					'label' => __( 'Nothing to translate', 'translate-words' ),
					'tip'   => __( 'This block has no text settings to translate.', 'translate-words' ),
				),
			);
		}

		/**
		 * Classifies one block by source priority: WPML XML, then saved custom rules, then automatic detection.
		 *
		 * When any discovered wpml-config.xml mentions the block (with rules, with translate="0" or with no
		 * usable keys), the XML result is final and automatic detection is never run for it.
		 *
		 * @since 2.3.0
		 *
		 * @param string              $block_name Block name, e.g. core/paragraph.
		 * @param \WP_Block_Type|null $block      Registered block type, looked up when omitted.
		 * @return array{
		 *     name: string,
		 *     title: string,
		 *     source: string,
		 *     status: string,
		 *     translated: bool,
		 *     has_custom: bool,
		 *     reason: string,
		 *     attributes: string[],
		 *     excluded_keys: string[]
		 * } Source is wpml_xml, custom or auto. Status is xml_rules, xml_excluded, xml_no_rules, custom,
		 *   translatable, potentially_translatable, needs_review or not_translatable. Translated tells
		 *   whether the translation engine receives rules for the block.
		 */
		public function linguator_classify_block( $block_name, $block = null ) {
			$block_name = (string) $block_name;
			$xml_data   = $this->linguator_parse_wpml_config_blocks();
			$custom     = $this->linguator_get_custom_rules();

			if ( null === $block && class_exists( WP_Block_Type_Registry::class ) ) {
				$block = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
			}

			$result = array(
				'name'          => $block_name,
				'title'         => $block ? (string) $block->title : '',
				'source'        => 'auto',
				'status'        => '',
				'translated'    => false,
				'has_custom'    => isset( $custom[ $block_name ] ),
				'reason'        => '',
				'attributes'    => array(),
				'excluded_keys' => isset( $xml_data['excluded_keys'][ $block_name ] ) ? $xml_data['excluded_keys'][ $block_name ] : array(),
			);

			// 1. WPML XML is authoritative whenever it mentions the block.
			if ( isset( $xml_data['configured'][ $block_name ] ) ) {
				$result['source'] = 'wpml_xml';

				if ( isset( $xml_data['rules'][ $block_name ] ) ) {
					$result['status'] = 'xml_rules';
				} elseif ( isset( $xml_data['excluded_blocks'][ $block_name ] ) ) {
					$result['status'] = 'xml_excluded';
				} else {
					$result['status'] = 'xml_no_rules';
				}

				// Saved custom rules are merged into the engine rules, so they keep working.
				$result['translated'] = 'xml_rules' === $result['status'] || $result['has_custom'];

				// XML names the block but gives it no text key, or keeps it as written. Show why it has
				// no text (holds other blocks, server rendered, saved elsewhere...) unless one of its
				// attributes can hold text. This only changes the table; the engine rules stay as the XML says.
				if ( in_array( $result['status'], array( 'xml_no_rules', 'xml_excluded' ), true ) && ! $result['translated'] && $block ) {
					$no_text_blocks   = $this->linguator_get_no_text_blocks();
					$result['reason'] = array_key_exists( $block_name, $no_text_blocks )
						? (string) $no_text_blocks[ $block_name ]
						: $this->linguator_detect_no_text_reason( $block, $this->linguator_get_cached_parent_block_names( true ) );
				}

				return $result;
			}

			// 2. Rules the user saved in the custom block editor.
			if ( $result['has_custom'] ) {
				$result['source']     = 'custom';
				$result['status']     = 'custom';
				$result['translated'] = true;

				return $result;
			}

			// 3. No XML and no custom rules: automatic detection (advisory only, never sent to the engine).
			if ( ! $block ) {
				$result['status'] = 'needs_review';

				return $result;
			}

			return array_merge( $result, $this->linguator_detect_block_translatability( $block ) );
		}

		/**
		 * Classifies every registered block once per request.
		 *
		 * @since 2.3.0
		 *
		 * @return array<string, array> Results of linguator_classify_block() keyed by block name.
		 */
		public function linguator_get_block_classifications() {
			if ( null !== $this->block_classifications ) {
				return $this->block_classifications;
			}

			$this->block_classifications = array();

			if ( ! class_exists( WP_Block_Type_Registry::class ) ) {
				return $this->block_classifications;
			}

			foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $block ) {
				$this->block_classifications[ (string) $block->name ] = $this->linguator_classify_block( (string) $block->name, $block );
			}

			return $this->block_classifications;
		}

		/**
		 * Automatic detection for a block that no WPML XML file and no custom rule describes.
		 *
		 * Results:
		 * - translatable: an attribute is read from the block markup, has role content, or is named like text;
		 * - potentially_translatable: only plain strings with no clear signal, or text found in nested schemas;
		 * - needs_review: objects or arrays without a schema that may hold text, or nothing could be decided;
		 * - not_translatable: linguator_detect_no_text_reason() found a reason (container, layout, code...).
		 *
		 * @since 2.3.0
		 *
		 * @param \WP_Block_Type $block Registered block type.
		 * @return array{status: string, reason: string, attributes: string[]}
		 */
		private function linguator_detect_block_translatability( $block ) {
			$block_name     = (string) $block->name;
			$no_text_blocks = $this->linguator_get_no_text_blocks();
			$scan           = $this->linguator_scan_text_attributes( $this->linguator_get_content_attributes( $block ), $block->is_dynamic() );
			$text           = array_merge( $scan['strong'], $scan['weak'] );

			// The filter list wins; an empty reason there forces the block back to an action.
			$reason = array_key_exists( $block_name, $no_text_blocks )
				? (string) $no_text_blocks[ $block_name ]
				: $this->linguator_detect_no_text_reason( $block, $this->linguator_get_cached_parent_block_names() );

			if ( '' === $reason ) {
				if ( ! empty( $scan['strong'] ) ) {
					$status = 'translatable';
				} elseif ( ! empty( $scan['weak'] ) ) {
					$status = 'potentially_translatable';
				} else {
					$status = 'needs_review';
				}

				return array(
					'status'     => $status,
					'reason'     => '',
					'attributes' => ! empty( $scan['strong'] ) ? $scan['strong'] : array_merge( $scan['weak'], $scan['review'] ),
				);
			}

			// Top level attributes gave a reason, but nested schemas or untyped lists may still hold text.
			if ( $scan['nested'] && ! empty( $text ) ) {
				return array(
					'status'     => 'potentially_translatable',
					'reason'     => $reason,
					'attributes' => $text,
				);
			}

			if ( ! empty( $scan['review'] ) && ! array_key_exists( $block_name, $no_text_blocks ) ) {
				return array(
					'status'     => 'needs_review',
					'reason'     => $reason,
					'attributes' => $scan['review'],
				);
			}

			return array(
				'status'     => 'not_translatable',
				'reason'     => $reason,
				'attributes' => array(),
			);
		}

		/**
		 * Walks block attribute schemas, including object properties, array items and query sources.
		 *
		 * @since 2.3.0
		 *
		 * @param array    $attributes Attribute schemas keyed by name.
		 * @param bool     $is_dynamic Whether the block is rendered on the server.
		 * @param string[] $path       Parent path, for nested schemas.
		 * @param int      $depth      Recursion depth.
		 * @return array{strong: string[], weak: string[], review: string[], nested: bool} Attribute paths by
		 *         confidence; nested tells whether text was found below the top level.
		 */
		private function linguator_scan_text_attributes( array $attributes, $is_dynamic, array $path = array(), $depth = 0 ) {
			$found = array(
				'strong' => array(),
				'weak'   => array(),
				'review' => array(),
				'nested' => false,
			);

			foreach ( $attributes as $key => $attribute ) {
				if ( ! is_array( $attribute ) || ( isset( $attribute['role'] ) && 'local' === $attribute['role'] ) ) {
					continue;
				}

				$key   = (string) $key;
				$label = implode( '.', array_merge( $path, array( $key ) ) );
				$type  = $this->linguator_text_attribute_signal( $key, $attribute, $is_dynamic );

				if ( 'fallback' === $type ) {
					$found['weak'][] = $label;
				} elseif ( '' !== $type ) {
					$found['strong'][] = $label;
				}

				if ( '' !== $type && ! empty( $path ) ) {
					$found['nested'] = true;
				}

				// A query source is already read from markup as a whole, so it is not walked.
				if ( '' !== $type || $depth >= 4 ) {
					continue;
				}

				$children   = null;
				$child_path = array_merge( $path, array( $key ) );

				if ( isset( $attribute['properties'] ) && is_array( $attribute['properties'] ) ) {
					$children = $attribute['properties'];
				} elseif ( isset( $attribute['items']['properties'] ) && is_array( $attribute['items']['properties'] ) ) {
					$children     = $attribute['items']['properties'];
					$child_path[] = '*';
				}

				if ( null !== $children ) {
					$nested = $this->linguator_scan_text_attributes( $children, $is_dynamic, $child_path, $depth + 1 );

					$found['strong'] = array_merge( $found['strong'], $nested['strong'] );
					$found['weak']   = array_merge( $found['weak'], $nested['weak'] );
					$found['review'] = array_merge( $found['review'], $nested['review'] );
					$found['nested'] = $found['nested'] || $nested['nested'];
					continue;
				}

				$types = isset( $attribute['type'] ) ? (array) $attribute['type'] : array();

				// Objects and arrays with no schema may hold text (FAQ items, slides, tabs), so a person decides.
				if ( array_intersect( $types, array( 'array', 'object' ) ) && ! preg_match( '/(style|styles|layout|settings|options|config|lock|metadata|ids?|columns|rows|breakpoints|responsive|animation|visibility|query|taxonomy|terms|categories|tags|colors?|gradients?|spacing|border|typography|dimensions|position|media|images?|gallery|icons?|links?|urls?|sizes?|attributes|context|conditions?|rules?|css|padding|margin|radius|shadow|classes|filters|center|space|gap|align|appearance|template|types|parent|background|transparent|tablet|mobile|desktop|synced|width|height|exclude|(padding|margin|border|radius)[a-z]*)$/i', $key ) ) {
					$found['review'][] = $label;
				}
			}

			return $found;
		}

		/**
		 * Parent block names of all registered blocks, computed once per request.
		 *
		 * @param bool $include_hidden Also count children people cannot insert (a row filled with its own columns).
		 * @return array<string, true>
		 */
		private function linguator_get_cached_parent_block_names( $include_hidden = false ) {
			$property = $include_hidden ? 'all_parent_block_names' : 'parent_block_names';

			if ( null === $this->$property ) {
				$this->$property = $this->linguator_get_parent_block_names( WP_Block_Type_Registry::get_instance()->get_all_registered(), $include_hidden );
			}

			return $this->$property;
		}

		/**
		 * Collects what the WPML XML discovery, parsing and block classification did.
		 *
		 * Not shown in the admin UI; for debugging from code or WP-CLI, e.g.
		 * `wp eval "print_r( Linguator\Supported_Blocks\Supported_Blocks::get_instance()->linguator_get_detection_diagnostics() );"`.
		 * File paths are relative to the WordPress root.
		 *
		 * @since 2.3.0
		 *
		 * @return array{
		 *     files: array<int, array{path: string, source: string, status: string, blocks: int}>,
		 *     xml_rules: string[],
		 *     xml_excluded: string[],
		 *     xml_no_rules: string[],
		 *     excluded_keys: array<string, string[]>,
		 *     unsupported_keys: array<string, string[]>,
		 *     conflicts: string[],
		 *     custom: string[],
		 *     auto: array<string, string[]>
		 * }
		 */
		public function linguator_get_detection_diagnostics() {
			$xml_data = $this->linguator_parse_wpml_config_blocks();
			$root     = wp_normalize_path( untrailingslashit( ABSPATH ) );
			$report   = array(
				'files'            => array(),
				'xml_rules'        => array(),
				'xml_excluded'     => array(),
				'xml_no_rules'     => array(),
				'excluded_keys'    => $xml_data['excluded_keys'],
				'unsupported_keys' => $xml_data['unsupported_keys'],
				'conflicts'        => $xml_data['conflicts'],
				'custom'           => array(),
				'auto'             => array(),
			);

			foreach ( $xml_data['files'] as $file ) {
				$path = wp_normalize_path( $file['path'] );

				if ( 0 === strpos( $path, $root . '/' ) ) {
					$path = substr( $path, strlen( $root ) + 1 );
				}

				$report['files'][] = array(
					'path'   => $path,
					'source' => $file['source'],
					'status' => $file['status'],
					'blocks' => count( $file['blocks'] ),
				);
			}

			foreach ( $this->linguator_get_block_classifications() as $name => $classification ) {
				if ( 'wpml_xml' === $classification['source'] ) {
					$report[ $classification['status'] ][] = $name;
				} elseif ( 'custom' === $classification['source'] ) {
					$report['custom'][] = $name;
				} else {
					$report['auto'][ $classification['status'] ][] = $name;
				}
			}

			return $report;
		}

		/**
		 * Blocks whose "No text" reason is fixed instead of detected.
		 *
		 * Detection reads block attributes, so it cannot tell that a text attribute holds code,
		 * a formula or a placeholder. Those few core blocks are listed here.
		 *
		 * @since 2.3.0
		 *
		 * @return array<string, string> Block name => reason. An empty reason forces a Configure or Review action.
		 */
		private function linguator_get_no_text_blocks() {
			$blocks = array(
				'core/code'      => 'code',
				'core/math'      => 'formula',
				'core/missing'   => 'placeholder',
				'core/shortcode' => 'code',
			);

			/**
			 * Filters the blocks whose "No text" reason in the Supported Blocks list is fixed.
			 *
			 * Other blocks are sorted by linguator_detect_no_text_reason(). Reasons: `container`,
			 * `layout`, `separate`, `dynamic`, `formula`, `code`, `placeholder`. Use an empty string to
			 * force a Configure or Review action. Only used by automatic detection: blocks described by
			 * WPML XML or by a saved rule never reach it.
			 *
			 * @since 2.3.0
			 *
			 * @param array<string, string> $blocks Block name => reason.
			 */
			$blocks = apply_filters( 'lmat_no_text_blocks', $blocks );

			return is_array( $blocks ) ? $blocks : array();
		}

		/**
		 * Names of blocks that other blocks declare as their parent or ancestor.
		 *
		 * Such a block holds child blocks, even when it has no layout support.
		 *
		 * @since 2.3.0
		 *
		 * @param \WP_Block_Type[] $blocks_data    Registered block types.
		 * @param bool             $include_hidden Also count children people cannot insert.
		 * @return array<string, true>
		 */
		private function linguator_get_parent_block_names( $blocks_data, $include_hidden = false ) {
			$parents = array();

			foreach ( $blocks_data as $block ) {
				// A child people cannot insert is filled in by its parent (Page List Item), not held content.
				if ( ! $include_hidden && is_array( $block->supports ) && isset( $block->supports['inserter'] ) && false === $block->supports['inserter'] ) {
					continue;
				}

				foreach ( array( 'parent', 'ancestor' ) as $key ) {
					if ( ! empty( $block->$key ) && is_array( $block->$key ) ) {
						foreach ( $block->$key as $name ) {
							$parents[ (string) $name ] = true;
						}
					}
				}
			}

			return $parents;
		}

		/**
		 * Sorts a block with no saved rule into a "No text" reason, from its registration data only.
		 *
		 * Works for any plugin's blocks. Order of checks:
		 * 1. child block people cannot insert, inside server rendered parents only: `dynamic`, the parent fills it;
		 * 2. any attribute that can hold text: '' (keeps the Add button);
		 * 3. points to content saved elsewhere (`ref`, `slug`, `formId`...): `separate`;
		 * 4. reads or provides site data through block context (post, comment, term, query): `dynamic`;
		 * 5. holds child blocks (parent of insertable blocks, or a saved block with layout support or allowed blocks): `container`;
		 * 6. rendered on the server: `dynamic`;
		 * 7. anything else: `layout`.
		 *
		 * @since 2.3.0
		 *
		 * @param \WP_Block_Type      $block   Registered block type.
		 * @param array<string, true> $parents Names of blocks that other blocks use as parent.
		 * @return string Reason, or '' when the block may hold text.
		 */
		private function linguator_detect_no_text_reason( $block, $parents ) {
			$attributes = $this->linguator_get_content_attributes( $block );
			$is_dynamic = $block->is_dynamic();
			$supports   = is_array( $block->supports ) ? $block->supports : array();

			if ( isset( $supports['inserter'] ) && false === $supports['inserter'] && $this->linguator_has_only_dynamic_parents( $block ) ) {
				return 'dynamic';
			}

			foreach ( $attributes as $key => $attribute ) {
				if ( $this->linguator_is_text_attribute( (string) $key, $attribute, $is_dynamic ) ) {
					return '';
				}
			}

			foreach ( array_keys( $attributes ) as $key ) {
				if ( preg_match( '/^(ref|slug|(form|post|menu|template|pattern|block|reusable|popup)_?id)$/i', (string) $key ) ) {
					return 'separate';
				}
			}

			$context = array_merge(
				is_array( $block->uses_context ) ? $block->uses_context : array(),
				is_array( $block->provides_context ) ? array_keys( $block->provides_context ) : array()
			);

			foreach ( $context as $context_key ) {
				if ( preg_match( '/^(post|comment|term|query|taxonomy)|query/i', (string) $context_key ) ) {
					return 'dynamic';
				}
			}

			// Server rendered blocks also use layout support or allowed blocks for output they build
			// themselves (Latest Posts grid, Page List items), so for them only insertable child blocks count.
			$holds = isset( $parents[ (string) $block->name ] )
				|| ( ! $is_dynamic && (
					! empty( $supports['layout'] )
					|| ! empty( $supports['__experimentalLayout'] )
					|| ! empty( $supports['allowedBlocks'] )
					|| ( property_exists( $block, 'allowed_blocks' ) && ! empty( $block->allowed_blocks ) )
				) );

			if ( $holds ) {
				return 'container';
			}

			return $is_dynamic ? 'dynamic' : 'layout';
		}

		/**
		 * Whether a block has parent blocks and all of them are rendered on the server.
		 *
		 * Such a child (Page List Item) is built by its parent from site data, not written by people.
		 *
		 * @since 2.3.0
		 *
		 * @param \WP_Block_Type $block Registered block type.
		 * @return bool
		 */
		private function linguator_has_only_dynamic_parents( $block ) {
			if ( empty( $block->parent ) || ! is_array( $block->parent ) ) {
				return false;
			}

			$registry = WP_Block_Type_Registry::get_instance();

			foreach ( $block->parent as $parent_name ) {
				$parent = $registry->get_registered( (string) $parent_name );

				if ( ! $parent || ! $parent->is_dynamic() ) {
					return false;
				}
			}

			return true;
		}

		/**
		 * Block attributes without the ones added by block supports (colors, spacing, aria label...).
		 *
		 * @since 2.3.0
		 *
		 * @param \WP_Block_Type $block Registered block type.
		 * @return array<string, array>
		 */
		private function linguator_get_content_attributes( $block ) {
			$support_keys = array(
				'align',
				'allowedBlocks',
				'anchor',
				'ariaLabel',
				'backgroundColor',
				'borderColor',
				'className',
				'fontFamily',
				'fontSize',
				'gradient',
				'layout',
				'lock',
				'metadata',
				'style',
				'templateLock',
				'textAlign',
				'textColor',
			);

			$attributes = is_array( $block->attributes ) ? $block->attributes : array();

			foreach ( $attributes as $key => $attribute ) {
				if ( in_array( $key, $support_keys, true ) || ! is_array( $attribute ) ) {
					unset( $attributes[ $key ] );
				}
			}

			return $attributes;
		}

		/**
		 * Whether one block attribute can hold text that a person wrote.
		 *
		 * Block data decides first; the attribute name is only a fallback for plain strings:
		 * - Read from the block markup (`html`, `rich-text`, `text`, `query`, `raw`) or type `rich-text`: yes.
		 * - Read from an HTML attribute: only `alt`, `title`, `aria-label`, `placeholder` style ones.
		 * - Not a string, or a string with a fixed list of values (`enum`): no.
		 * - Fallback, strings named like settings (color, url, size, type, slug, id, target...): no.
		 *   `role: content` also marks links, ids and targets, so this check runs before it.
		 * - Strings with `role: content` (WP 6.7+, `__experimentalRole` before): yes.
		 * - Fallback, strings named like text (label, title, text, caption, heading...): yes.
		 * - Other strings: yes in saved blocks, no in server rendered blocks, whose strings are mostly options.
		 *
		 * @since 2.3.0
		 *
		 * @param string $key        Attribute name.
		 * @param array  $attribute  Attribute schema.
		 * @param bool   $is_dynamic Whether the block is rendered on the server.
		 * @return bool
		 */
		private function linguator_is_text_attribute( $key, $attribute, $is_dynamic ) {
			return '' !== $this->linguator_text_attribute_signal( $key, $attribute, $is_dynamic );
		}

		/**
		 * Why an attribute counts as text, by the rules documented on linguator_is_text_attribute().
		 *
		 * @since 2.3.0
		 *
		 * @param string $key        Attribute name.
		 * @param array  $attribute  Attribute schema.
		 * @param bool   $is_dynamic Whether the block is rendered on the server.
		 * @return string markup, role or name for a clear signal, fallback for a plain string with no
		 *                signal, or '' when the attribute is not text.
		 */
		private function linguator_text_attribute_signal( $key, $attribute, $is_dynamic ) {
			$source = isset( $attribute['source'] ) ? (string) $attribute['source'] : '';
			$types  = isset( $attribute['type'] ) ? (array) $attribute['type'] : array();

			if ( in_array( $source, array( 'html', 'rich-text', 'text', 'query', 'raw' ), true ) || in_array( 'rich-text', $types, true ) ) {
				return 'markup';
			}

			if ( 'attribute' === $source ) {
				$html_attribute = isset( $attribute['attribute'] ) ? strtolower( (string) $attribute['attribute'] ) : '';
				return in_array( $html_attribute, array( 'alt', 'title', 'aria-label', 'placeholder', 'value', 'content', 'label' ), true ) ? 'markup' : '';
			}

			if ( ! in_array( 'string', $types, true ) || ! empty( $attribute['enum'] ) ) {
				return '';
			}

			if ( preg_match( '/(color|gradient|url|href|link|src|ids?|slug|size|width|height|unit|align|alignment|position|style|class|classname|tag|tagname|type|kind|icon|image|anchor|rel|target|format|order|orderby|layout|mode|theme|shadow|border|radius|spacing|opacity|ratio|scale|focal|lock|level|variant|direction|location|area|service|taxonomy|preload|blob|destination|namespace|datetime|separator|placeholder|visibility|ref|hash|key|uuid|version|value|font|weight|transform|animation|effect|speed|delay|duration|css|conditions?|padding|margin|gap|gutter|space|tablet|mobile|desktop|hover|background|transparent|attachment|repeat|blend|behaviou?r|interval|timer|trigger|disableon|lat|lng|skin|language|date|prompt|synced|collapse|arrows|dots|haserror|exclude|iconopen|iconclose|context|parent|center|appearance|classes|filters?|(padding|margin|radius|columnsheight)[a-z]*|onendaction|timer)$/i', $key ) ) {
				return '';
			}

			$role = '';
			if ( isset( $attribute['role'] ) ) {
				$role = (string) $attribute['role'];
			} elseif ( isset( $attribute['__experimentalRole'] ) ) {
				$role = (string) $attribute['__experimentalRole'];
			}

			if ( 'content' === $role ) {
				return 'role';
			}

			if ( preg_match( '/(text|title|label|content|caption|heading|description|desc|byline|prefix|suffix|citation|summary|message|alt|subtitle|name|quote|question|answer|note|tooltip|badge|cta|button)$/i', $key ) ) {
				return 'name';
			}

			return $is_dynamic ? '' : 'fallback';
		}

		private function linguator_supported_block_name($block_name){
			$predfined_blocks = array(
				'ub' => 'Ultimate Blocks',
				'uagb' => 'Spectra',
				'themeisle-blocks' => 'Otter Blocks',
				'yoast' => 'Yoast SEO',
				'yoast-seo' => 'Yoast SEO',
			);
			
			if(array_key_exists($block_name, $predfined_blocks)){
				return $predfined_blocks[$block_name];
			}

			return $block_name;
		}

		private static function linguator_get_custom_block_post_id()
		{
			$first_post_id = null;

			$query = new \WP_Query(
				array(
					'post_type'      => 'lmat_add_blocks',
					'posts_per_page' => 1,
					'orderby'        => 'date',
					'order'          => 'ASC',
				)
			);

			$existing_post = $query->posts ? $query->posts[0] : null;

			if (! $existing_post) {
				$post_title    = esc_html__('Add More Gutenberg Blocks', 'translate-words');
				$first_post_id = wp_insert_post(
					array(
						'post_title'   => $post_title,
						'post_content' => '',
						'post_status'  => 'publish',
						'post_type'    => 'lmat_add_blocks',
					)
				);
			} elseif ($query->have_posts()) {
				$query->the_post();
				$first_post_id = get_the_ID();
			}

			return $first_post_id;
		}

		/**
		 * Block Parsing Rules
		 *
		 * Handles the block parsing rules AJAX request.
		 */
		public function block_parsing_rules() {
			return $this->linguator_get_block_parse_rules();
		}

		/**
		 * Builds the block translation rules from WPML XML (bundled, then active plugins and themes) and merges saved custom block rules on top.
		 *
		 * Only WPML XML and custom rules reach the translation engine. Automatic detection is never added here.
		 *
		 * @return array Rules keyed as ['LmatBlockParseRules' => [ block_name => [ 'attributes' => [...] ] ] ], or an empty array when the bundled config cannot be read.
		 *               When custom rules add attribute paths, those paths are also listed under 'LmatUserBlockRules' in the same structure.
		 */
		public function linguator_get_block_parse_rules() {
			$xml_data = $this->linguator_parse_wpml_config_blocks();

			if ( empty( $xml_data['bundled_ok'] ) ) {
				return array();
			}

			$block_translation_rules = array(
				'LmatBlockParseRules' => $xml_data['rules'],
			);

			// Custom rules saved by the user take precedence and are deep merged over the built-in and third-party rules.
			$custom_block_translation = $this->linguator_get_custom_rules();

			if ( ! empty( $custom_block_translation ) ) {
				// Attribute paths added by the user, kept apart so they are translated even when their value looks technical.
				$block_translation_rules['LmatUserBlockRules'] = $this->linguator_diff_block_rules( $custom_block_translation, $block_translation_rules['LmatBlockParseRules'] );

				$block_translation_rules['LmatBlockParseRules'] = $this->linguator_merge_block_rules_recursive(
					$block_translation_rules['LmatBlockParseRules'],
					$custom_block_translation
				);
			}

			return $block_translation_rules;
		}

		/**
		 * Saved custom block rules, sanitized once per request.
		 *
		 * @return array Custom rules keyed by block name.
		 */
		private function linguator_get_custom_rules() {
			if ( null === $this->custom_rules ) {
				$this->custom_rules = $this->linguator_sanitize_custom_block_rules( get_option( 'lmat_custom_block_translation', array() ) );
			}

			return $this->custom_rules;
		}

		/**
		 * Returns the translatable attribute rules of $rules that are not already set in $base.
		 *
		 * XPath entries and disabled (false) rules are ignored.
		 *
		 * @param array $rules Rules to compare.
		 * @param array $base  Rules to compare against.
		 * @return array Rules present only in $rules, in the same structure.
		 */
		private function linguator_diff_block_rules( array $rules, array $base ) {
			$diff = array();

			foreach ( $rules as $key => $value ) {
				if ( 'xpaths' === $key || false === $value ) {
					continue;
				}

				$base_value = isset( $base[ $key ] ) ? $base[ $key ] : null;

				if ( is_array( $value ) ) {
					$value = is_array( $base_value ) ? $this->linguator_diff_block_rules( $value, $base_value ) : $this->linguator_diff_block_rules( $value, array() );

					if ( ! empty( $value ) ) {
						$diff[ $key ] = $value;
					}
				} elseif ( true === $value && true !== $base_value ) {
					$diff[ $key ] = true;
				}
			}

			return $diff;
		}

		/**
		 * Normalizes stored custom block rules into nested arrays keyed by block name.
		 *
		 * Objects are converted to arrays. Rule values are kept only when they are booleans
		 * or arrays, and the reserved 'xpaths' entry is kept only as a list of strings.
		 *
		 * @param mixed $custom_rules Custom rules as stored in the option (array or object).
		 * @return array Sanitized custom rules keyed by block name.
		 */
		private function linguator_sanitize_custom_block_rules( $custom_rules ) {
			if ( is_object( $custom_rules ) ) {
				$custom_rules = json_decode( wp_json_encode( $custom_rules ), true );
			}

			if ( empty( $custom_rules ) || ! is_array( $custom_rules ) ) {
				return array();
			}

			$sanitized = array();

			foreach ( $custom_rules as $block_name => $block_rules ) {
				if ( ! is_string( $block_name ) || '' === $block_name ) {
					continue;
				}

				$block_rules = $this->linguator_sanitize_custom_rule_value( $block_rules );

				if ( is_array( $block_rules ) && ! empty( $block_rules ) ) {
					$sanitized[ $block_name ] = $block_rules;
				}
			}

			return $sanitized;
		}

		/**
		 * Recursively normalizes a custom rule value.
		 *
		 * @param mixed $value Rule value (array, object or scalar).
		 * @return array|bool|null Normalized value, or null when the value is not a valid rule.
		 */
		private function linguator_sanitize_custom_rule_value( $value ) {
			if ( is_object( $value ) ) {
				$value = json_decode( wp_json_encode( $value ), true );
			}

			if ( is_bool( $value ) ) {
				return $value;
			}

			if ( ! is_array( $value ) ) {
				return null;
			}

			$sanitized = array();

			foreach ( $value as $key => $item ) {
				if ( 'xpaths' === $key ) {
					if ( is_array( $item ) ) {
						$xpaths = array_values( array_filter( $item, 'is_string' ) );
						if ( ! empty( $xpaths ) ) {
							$sanitized['xpaths'] = $xpaths;
						}
					}
					continue;
				}

				$item = $this->linguator_sanitize_custom_rule_value( $item );

				if ( null !== $item ) {
					$sanitized[ $key ] = $item;
				}
			}

			return $sanitized;
		}

		/**
		 * Loads every WPML wpml-config.xml block configuration: the bundled file first, then active plugins,
		 * MU plugins and the active child and parent themes.
		 *
		 * The result is cached in a transient keyed by a fingerprint of the file paths, modification times
		 * and sizes, the plugin version and the relevant filters, so adding, editing or deleting a file, or
		 * activating a plugin or theme, rebuilds it. It is also kept in memory for the rest of the request.
		 *
		 * WPML XML rules, WPML XML exclusions, custom rules and automatic detection stay in separate structures.
		 *
		 * @return array{
		 *     bundled_ok: bool,
		 *     rules: array,
		 *     configured: array<string, true>,
		 *     excluded_blocks: array<string, true>,
		 *     excluded_keys: array<string, string[]>,
		 *     unsupported_keys: array<string, string[]>,
		 *     conflicts: string[],
		 *     files: array<int, array{path: string, source: string, status: string, blocks: string[]}>
		 * } Rules are the prepared engine rules keyed by block name. Configured lists every block any file
		 *   mentions, whatever its translate value. Excluded blocks have translate="0". Conflicts are blocks
		 *   that have rules in one file and translate="0" in another; their rules win.
		 */
		private function linguator_parse_wpml_config_blocks() {
			if ( null !== $this->wpml_xml_data ) {
				return $this->wpml_xml_data;
			}

			$bundled_file = wp_normalize_path( plugin_dir_path( LINGUATOR_ROOT_FILE ) . 'modules/page-translation/block-translation-rules/wpml-config.xml' );
			$config_files = array( $bundled_file => 'bundled' );

			/**
			 * Filters whether block rules from wpml-config.xml files shipped by active plugins and themes are loaded.
			 *
			 * @param bool $enabled Whether third-party block rules are loaded. Default true.
			 */
			$third_party = (bool) apply_filters( 'lmat_enable_third_party_wpml_config', true );

			if ( $third_party ) {
				foreach ( $this->linguator_get_wpml_config_files() as $file => $source ) {
					if ( ! isset( $config_files[ $file ] ) ) {
						$config_files[ $file ] = $source;
					}
				}
			}

			$excluded_xpath_blocks = $this->linguator_get_excluded_xpath_blocks();
			$signature             = array( LINGUATOR_VERSION, 'wpml-xml-v2', $third_party ? '1' : '0', implode( ',', $excluded_xpath_blocks ) );

			foreach ( $config_files as $file => $source ) {
				$signature[] = $source . '|' . $file . '|' . ( is_file( $file ) ? (int) filemtime( $file ) . '|' . (int) filesize( $file ) : 'missing' );
			}

			$fingerprint = md5( implode( "\n", $signature ) );
			$cached_data = get_transient( self::WPML_CACHE_KEY );

			if ( is_array( $cached_data ) && isset( $cached_data['fingerprint'], $cached_data['data']['rules'] ) && $cached_data['fingerprint'] === $fingerprint ) {
				$this->wpml_xml_data = $cached_data['data'];
				return $this->wpml_xml_data;
			}

			$data = array(
				'bundled_ok'       => false,
				'rules'            => array(),
				'configured'       => array(),
				'excluded_blocks'  => array(),
				'excluded_keys'    => array(),
				'unsupported_keys' => array(),
				'conflicts'        => array(),
				'files'            => array(),
			);

			foreach ( $config_files as $file => $source ) {
				$parsed = $this->linguator_parse_single_wpml_config( $file );

				$data['files'][] = array(
					'path'   => $file,
					'source' => $source,
					'status' => $parsed['status'],
					'blocks' => array_keys( $parsed['configured'] ),
				);

				if ( 'bundled' === $source ) {
					$data['bundled_ok'] = 'parsed' === $parsed['status'] && ! empty( $parsed['rules'] );
				}

				if ( 'parsed' !== $parsed['status'] ) {
					continue;
				}

				$data['rules']            = $this->linguator_merge_block_rules_recursive( $data['rules'], $this->linguator_prepare_xml_block_rules( $parsed['rules'], $excluded_xpath_blocks ) );
				$data['configured']      += $parsed['configured'];
				$data['excluded_blocks'] += $parsed['excluded_blocks'];

				foreach ( array( 'excluded_keys', 'unsupported_keys' ) as $list ) {
					foreach ( $parsed[ $list ] as $block_name => $paths ) {
						$existing                         = isset( $data[ $list ][ $block_name ] ) ? $data[ $list ][ $block_name ] : array();
						$data[ $list ][ $block_name ] = array_values( array_unique( array_merge( $existing, $paths ) ) );
					}
				}
			}

			$data['conflicts'] = array_keys( array_intersect_key( $data['rules'], $data['excluded_blocks'] ) );

			set_transient(
				self::WPML_CACHE_KEY,
				array(
					'fingerprint' => $fingerprint,
					'data'        => $data,
				),
				12 * HOUR_IN_SECONDS
			);

			$this->wpml_xml_data = $data;

			return $this->wpml_xml_data;
		}

		/**
		 * Finds readable wpml-config.xml files in the root folder of active code, the way WPML looks for them.
		 *
		 * Looks only in: active plugins, network-activated plugins (multisite), MU plugins
		 * (mu-plugins/<loader name>/wpml-config.xml), the active child theme and the active parent theme.
		 * Nothing is scanned recursively and inactive plugins are skipped. This plugin's own folder is
		 * skipped because its bundled config is loaded separately. Files are deduplicated by real path.
		 *
		 * @return array<string, string> Normalized absolute file path => source (plugin, network-plugin,
		 *                               mu-plugin, child-theme, theme or a label given by the filter).
		 */
		private function linguator_get_wpml_config_files() {
			$dirs        = array();
			$plugin_sets = array( 'plugin' => (array) get_option( 'active_plugins', array() ) );

			if ( is_multisite() ) {
				$plugin_sets['network-plugin'] = array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) );
			}

			foreach ( $plugin_sets as $source => $plugins ) {
				foreach ( $plugins as $plugin ) {
					$plugin_dir = is_string( $plugin ) ? dirname( $plugin ) : '';

					// Single-file plugins have no folder of their own to hold a config file.
					if ( '.' === $plugin_dir || '' === $plugin_dir || 0 !== validate_file( $plugin_dir ) ) {
						continue;
					}

					$dirs[] = array( WP_PLUGIN_DIR . '/' . $plugin_dir, $source );
				}
			}

			// MU plugins are loader files; WPML reads the config from the folder with the same name.
			if ( defined( 'WPMU_PLUGIN_DIR' ) && function_exists( 'wp_get_mu_plugins' ) ) {
				foreach ( wp_get_mu_plugins() as $mu_plugin ) {
					$dirs[] = array( WPMU_PLUGIN_DIR . '/' . basename( $mu_plugin, '.php' ), 'mu-plugin' );
				}
			}

			$stylesheet_dir = get_stylesheet_directory();
			$template_dir   = get_template_directory();

			if ( $stylesheet_dir !== $template_dir ) {
				$dirs[] = array( $stylesheet_dir, 'child-theme' );
			}

			$dirs[] = array( $template_dir, 'theme' );

			$candidates = array();

			foreach ( $dirs as $dir ) {
				$file = wp_normalize_path( untrailingslashit( $dir[0] ) . '/wpml-config.xml' );

				if ( ! isset( $candidates[ $file ] ) ) {
					$candidates[ $file ] = $dir[1];
				}
			}

			/**
			 * Filters the WPML config files read for Gutenberg block rules, before they are validated.
			 *
			 * Only files named wpml-config.xml that exist and are readable are kept.
			 *
			 * @since 2.3.0
			 *
			 * @param array<string, string> $candidates Absolute file path => source label.
			 */
			$candidates = apply_filters( 'lmat_wpml_config_files', $candidates );

			$own_dir = wp_normalize_path( untrailingslashit( (string) realpath( plugin_dir_path( LINGUATOR_ROOT_FILE ) ) ) );
			$files   = array();
			$seen    = array();

			foreach ( (array) $candidates as $file => $source ) {
				if ( ! is_string( $file ) || 'wpml-config.xml' !== basename( $file ) || ! is_file( $file ) || ! is_readable( $file ) ) {
					continue;
				}

				$real_path = realpath( $file );
				$real_path = wp_normalize_path( false !== $real_path ? $real_path : $file );

				if ( isset( $seen[ $real_path ] ) || dirname( $real_path ) === $own_dir ) {
					continue;
				}

				$seen[ $real_path ]                    = true;
				$files[ wp_normalize_path( $file ) ] = is_string( $source ) && '' !== $source ? sanitize_key( $source ) : 'custom';
			}

			return $files;
		}

		/**
		 * Blocks whose XPath-only rules are ignored.
		 *
		 * @return string[] Sorted block names.
		 */
		private function linguator_get_excluded_xpath_blocks() {
			/**
			 * Filters the blocks whose XPath-only rules are ignored.
			 *
			 * Raw HTML blocks are excluded by default because their rule selects the whole markup,
			 * including scripts, forms and embeds.
			 *
			 * @param string[] $excluded_blocks Block names.
			 */
			$blocks = array_values( array_unique( array_filter( (array) apply_filters( 'lmat_excluded_xpath_only_blocks', array( 'core/html' ) ), 'is_string' ) ) );
			sort( $blocks );

			return $blocks;
		}

		/**
		 * Recursively merges block rules so nested attribute keys are added instead of replacing whole branches.
		 *
		 * @param array $base     Existing rules.
		 * @param array $override Rules to merge in; scalar values win on conflict.
		 * @return array Merged rules.
		 */
		private function linguator_merge_block_rules_recursive( array $base, array $override ) {
			foreach ( $override as $key => $value ) {
				if ( 'xpaths' === $key && is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ) {
					$base[ $key ] = array_values( array_unique( array_merge( $base[ $key ], $value ) ) );
				} elseif ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ) {
					$base[ $key ] = $this->linguator_merge_block_rules_recursive( $base[ $key ], $value );
				} else {
					$base[ $key ] = $value;
				}
			}

			return $base;
		}

		/**
		 * Deletes the cached WPML XML data so it is rebuilt on the next request.
		 *
		 * Runs on plugin activation and deactivation, theme switch and upgrades. File edits, new and
		 * deleted files are caught by the cache fingerprint.
		 *
		 * @return void
		 */
		public function linguator_clear_wpml_blocks_cache() {
			delete_transient( self::WPML_CACHE_KEY );

			$this->wpml_xml_data         = null;
			$this->block_classifications = null;
		}

		/**
		 * Converts parsed XML block rules into the attribute rule format used by the translation scripts.
		 *
		 * Drops regex-style keys and url keys. XPath selectors are kept in an 'xpaths' entry next to
		 * 'attributes', so blocks described only by XPath rules get an empty 'attributes' entry.
		 * Blocks left with neither attributes nor XPath selectors are skipped here; they are still
		 * listed as configured by linguator_parse_wpml_config_blocks(), so they never fall back to
		 * automatic detection.
		 *
		 * @param array         $xml_rules             Block rules keyed by block name.
		 * @param string[]|null $excluded_xpath_blocks Blocks whose XPath-only rules are ignored; read from the filter when null.
		 * @return array Rules keyed by block name, each with an 'attributes' entry and an optional 'xpaths' entry.
		 */
		private function linguator_prepare_xml_block_rules( array $xml_rules, $excluded_xpath_blocks = null ) {
			$prepared = array();

			if ( null === $excluded_xpath_blocks ) {
				$excluded_xpath_blocks = $this->linguator_get_excluded_xpath_blocks();
			}

			foreach ( $xml_rules as $block_name => $rules ) {
				if ( ! is_array( $rules ) ) {
					continue;
				}

				$xpaths = array();
				if ( isset( $rules['xpaths'] ) && is_array( $rules['xpaths'] ) ) {
					$xpaths = array_values( array_unique( array_filter( array_map( 'trim', array_filter( $rules['xpaths'], 'is_string' ) ) ) ) );
				}

				unset( $rules['xpaths'] );
				$attributes = $this->linguator_clean_xml_attribute_rules( $rules );

				if ( empty( $attributes ) && ( empty( $xpaths ) || in_array( $block_name, $excluded_xpath_blocks, true ) ) ) {
					continue;
				}

				$prepared[ $block_name ] = array( 'attributes' => $attributes );

				if ( ! empty( $xpaths ) ) {
					$prepared[ $block_name ]['xpaths'] = $xpaths;
				}
			}

			return $prepared;
		}

		/**
		 * Recursively removes regex-style keys and url keys from attribute rules, pruning branches left empty.
		 *
		 * @param array $rules Attribute rules for a block or a nested attribute.
		 * @return array Cleaned attribute rules.
		 */
		private function linguator_clean_xml_attribute_rules( array $rules ) {
			$cleaned = array();

			foreach ( $rules as $key => $value ) {
				if ( is_string( $key ) && ( 'url' === strtolower( $key ) || ( strlen( $key ) > 1 && '/' === $key[0] && '/' === substr( $key, -1 ) ) ) ) {
					continue;
				}

				if ( is_array( $value ) ) {
					$value = $this->linguator_clean_xml_attribute_rules( $value );
					if ( empty( $value ) ) {
						continue;
					}
				} elseif ( true !== $value ) {
					continue;
				}

				$cleaned[ $key ] = $value;
			}

			return $cleaned;
		}

		/**
		 * Reads one WPML-format config file and parses every <gutenberg-blocks> section in it.
		 *
		 * @param string $file_path Absolute path to the wpml-config.xml file.
		 * @return array{
		 *     status: string,
		 *     rules: array,
		 *     configured: array<string, true>,
		 *     excluded_blocks: array<string, true>,
		 *     excluded_keys: array<string, string[]>,
		 *     unsupported_keys: array<string, string[]>
		 * } Status is parsed, no_blocks (no gutenberg-blocks section), unreadable or invalid. Rules hold the
		 *   raw key and XPath rules of blocks not marked translate="0"; entries repeated for one block are merged.
		 */
		private function linguator_parse_single_wpml_config( $file_path ) {
			$result = array(
				'status'           => 'unreadable',
				'rules'            => array(),
				'configured'       => array(),
				'excluded_blocks'  => array(),
				'excluded_keys'    => array(),
				'unsupported_keys' => array(),
			);

			if ( ! function_exists( 'simplexml_load_string' ) ) {
				return $result;
			}

			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			global $wp_filesystem;
			WP_Filesystem();

			$xml_contents = $wp_filesystem && $wp_filesystem->is_readable( $file_path ) ? $wp_filesystem->get_contents( $file_path ) : false;

			if ( false === $xml_contents || '' === trim( $xml_contents ) ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Genuine failure diagnostic, mirrors the parse-failure log below.
				error_log( sprintf( 'Linguator Error: Failed to read XML file at %s', $file_path ) );
				return $result;
			}

			// Prevent XXE attacks by disabling external entities (deprecated and unnecessary on PHP 8+).
			$old_disable_entity_loader = null;
			if ( \PHP_VERSION_ID < 80000 && function_exists( 'libxml_disable_entity_loader' ) ) {
				$old_disable_entity_loader = libxml_disable_entity_loader( true ); // phpcs:ignore Generic.PHP.DeprecatedFunctions.Deprecated -- Only called on PHP < 8.
			}

			// Collect libxml errors internally for malformed XML and prevent network entity loading.
			$old_internal_errors = libxml_use_internal_errors( true );
			$xml                 = simplexml_load_string( $xml_contents, 'SimpleXMLElement', LIBXML_NONET );
			libxml_clear_errors();
			libxml_use_internal_errors( $old_internal_errors );

			if ( null !== $old_disable_entity_loader && function_exists( 'libxml_disable_entity_loader' ) ) {
				libxml_disable_entity_loader( $old_disable_entity_loader ); // phpcs:ignore Generic.PHP.DeprecatedFunctions.Deprecated -- Only called on PHP < 8.
			}

			if ( ! $xml ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Genuine failure diagnostic for malformed XML.
				error_log( sprintf( 'Linguator Error: Failed to parse XML file at %s', $file_path ) );
				$result['status'] = 'invalid';
				return $result;
			}

			if ( ! isset( $xml->{'gutenberg-blocks'} ) ) {
				$result['status'] = 'no_blocks';
				return $result;
			}

			$result['status'] = 'parsed';

			// A file may hold more than one <gutenberg-blocks> section, and a block may be listed more than once.
			foreach ( $xml->{'gutenberg-blocks'} as $section ) {
				if ( ! isset( $section->{'gutenberg-block'} ) ) {
					continue;
				}

				foreach ( $section->{'gutenberg-block'} as $block ) {
					$block_type = trim( (string) $block['type'] );

					if ( '' === $block_type ) {
						continue;
					}

					$result['configured'][ $block_type ] = true;

					// translate="0" is an explicit exclusion: kept apart from the rules, never dropped.
					if ( '0' === trim( (string) $block['translate'] ) ) {
						$result['excluded_blocks'][ $block_type ] = true;
						continue;
					}

					$excluded_paths    = array();
					$unsupported_paths = array();
					$block_rules       = $this->linguator_parse_wpml_keys( $block, $excluded_paths, array(), $unsupported_paths );

					if ( isset( $block->xpath ) ) {
						$xpaths = array();
						foreach ( $block->xpath as $xpath_node ) {
							// Link selectors point at URLs, which are never sent for translation.
							if ( 'link' === (string) $xpath_node['type'] ) {
								continue;
							}

							$xpath = trim( (string) $xpath_node );

							if ( '' !== $xpath ) {
								$xpaths[] = $xpath;
							}
						}
						if ( ! empty( $xpaths ) ) {
							$block_rules['xpaths'] = $xpaths;
						}
					}

					$result['rules'][ $block_type ] = isset( $result['rules'][ $block_type ] )
						? $this->linguator_merge_block_rules_recursive( $result['rules'][ $block_type ], $block_rules )
						: $block_rules;

					foreach ( array(
						'excluded_keys'    => $excluded_paths,
						'unsupported_keys' => $unsupported_paths,
					) as $list => $paths ) {
						if ( ! empty( $paths ) ) {
							$existing                            = isset( $result[ $list ][ $block_type ] ) ? $result[ $list ][ $block_type ] : array();
							$result[ $list ][ $block_type ] = array_values( array_unique( array_merge( $existing, $paths ) ) );
						}
					}
				}
			}

			return $result;
		}

		/**
		 * Recursively converts <key> nodes into a nested rules array; a key named * becomes a list rule.
		 *
		 * Keys of type link, post-ids, media-ids and taxonomy-ids hold URLs or ids, not text, so they are
		 * skipped. Keys with translate="0" and regex keys are skipped too, and their paths are reported
		 * through $excluded_paths and $unsupported_paths.
		 *
		 * @param \SimpleXMLElement $xml_node          The XML node containing key elements.
		 * @param string[]|null     $excluded_paths    Collects dotted paths of keys marked translate="0".
		 * @param string[]          $parent_path       Path of $xml_node, for nested keys.
		 * @param string[]|null     $unsupported_paths Collects dotted paths of keys the translation scripts cannot use.
		 * @return array Extracted attributes and their translation settings.
		 */
		private function linguator_parse_wpml_keys( $xml_node, &$excluded_paths = null, $parent_path = array(), &$unsupported_paths = null ) {
			$attributes = array();

			if ( ! isset( $xml_node->key ) ) {
				return $attributes;
			}

			$key_count = count( $xml_node->key );

			foreach ( $xml_node->key as $key_node ) {
				$key_name = trim( (string) $key_node['name'] );
				if ( '' === $key_name ) {
					continue;
				}

				$path     = array_merge( $parent_path, array( $key_name ) );
				$key_type = strtolower( trim( (string) $key_node['type'] ) );

				// Link and id keys hold URLs or ids, which are never sent for translation.
				if ( in_array( $key_type, array( 'link', 'post-ids', 'media-ids', 'taxonomy-ids' ), true ) ) {
					continue;
				}

				// Keys marked translate="0" are never sent for translation, including their nested keys.
				if ( '0' === trim( (string) $key_node['translate'] ) ) {
					if ( is_array( $excluded_paths ) ) {
						$excluded_paths[] = implode( '.', $path );
					}
					continue;
				}

				// The translation scripts match attribute names exactly, so regex keys cannot be applied.
				if ( 'regex' === strtolower( trim( (string) $key_node['search-method'] ) ) ) {
					if ( is_array( $unsupported_paths ) ) {
						$unsupported_paths[] = implode( '.', $path ) . ' (regex)';
					}
					continue;
				}

				if ( '*' === $key_name && $key_count > 1 && is_array( $unsupported_paths ) ) {
					$unsupported_paths[] = implode( '.', $path ) . ' (* next to named keys; only * is used)';
				}

				if ( isset( $key_node->key ) && count( $key_node->key ) > 0 ) {
					$nested = $this->linguator_parse_wpml_keys( $key_node, $excluded_paths, $path, $unsupported_paths );
					if ( '*' === $key_name ) {
						return array( $nested );
					}
					$attributes[ $key_name ] = $nested;
				} else {
					if ( '*' === $key_name ) {
						return array( true );
					}
					$attributes[ $key_name ] = true;
				}
			}

			return $attributes;
		}

		/**
		 * Saves the attributes marked as translatable in the custom block editor.
		 *
		 * Only user-marked rules are stored. They are deep merged into the previously saved custom
		 * rules, so new attributes on an already customized block are added instead of discarded.
		 * Built-in and third-party rules are merged at load time and are never copied into the option.
		 *
		 * @param array|object $updated_blocks_data Marked rules keyed by block name.
		 * @return void
		 */
		public function update_custom_blocks_content( $updated_blocks_data ) {
			$updated_rules = $this->linguator_sanitize_custom_block_rules( $updated_blocks_data );

			if ( empty( $updated_rules ) ) {
				return;
			}

			$custom_rules = $this->linguator_sanitize_custom_block_rules( get_option( 'lmat_custom_block_translation', array() ) );
			$custom_rules = $this->linguator_merge_block_rules_recursive( $custom_rules, $updated_rules );

			if ( ! empty( $custom_rules ) ) {
				update_option( 'lmat_custom_block_translation', $custom_rules );
			}

			$this->custom_rules          = null;
			$this->block_classifications = null;

			delete_option( 'lmat_custom_block_data' );
		}
	}
}
