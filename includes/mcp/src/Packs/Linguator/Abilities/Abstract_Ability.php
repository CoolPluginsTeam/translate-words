<?php
/**
 * Base class for the Linguator pack's abilities.
 *
 * @package LMAT_MCP
 * @since   1.2.0
 */

declare( strict_types=1 );

namespace Linguator\Mcp\Packs\Linguator\Abilities;

use Linguator\Mcp\Core\Abstract_Ability as Core_Ability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sets the Linguator identity every Linguator ability shares.
 *
 * @since 1.2.0
 */
abstract class Abstract_Ability extends Core_Ability {

	/**
	 * Ability name prefix.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const ABILITY_NAMESPACE = 'linguator-mcp';

	/**
	 * Ability category slug.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const ABILITY_CATEGORY = 'linguator-free-translation';

	/**
	 * Capability filter name.
	 *
	 * @since 1.2.0
	 * @var string
	 */
	const CAPABILITY_FILTER = 'lmat_ability_required_capability';
}
