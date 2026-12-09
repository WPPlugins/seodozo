<?php
/**
 * Rank Math.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rank Math.
 */
class Seodozo_Adapter_Rank_Math extends Seodozo_Adapter {

	/**
	 * Title key.
	 *
	 * @var string
	 */
	protected $title_key = 'rank_math_title';

	/**
	 * Description key.
	 *
	 * @var string
	 */
	protected $desc_key = 'rank_math_description';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'rank-math';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Rank Math';
	}

	/**
	 * Active?
	 *
	 * @return bool
	 */
	public function is_active() {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
	}

	/**
	 * Hidden pages. Rank Math keeps the page's robots choices as a list.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->ids_where( 'rank_math_robots', 'has', 'noindex' );
	}
}
