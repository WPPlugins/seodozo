<?php
/**
 * SEOPress.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SEOPress.
 */
class Seodozo_Adapter_Seopress extends Seodozo_Adapter {

	/**
	 * Title key.
	 *
	 * @var string
	 */
	protected $title_key = '_seopress_titles_title';

	/**
	 * Description key.
	 *
	 * @var string
	 */
	protected $desc_key = '_seopress_titles_desc';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'seopress';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'SEOPress';
	}

	/**
	 * Active?
	 *
	 * @return bool
	 */
	public function is_active() {
		return defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * Hidden pages.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->ids_where( '_seopress_robots_index', 'is', 'yes' );
	}
}
