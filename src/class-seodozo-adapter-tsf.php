<?php
/**
 * The SEO Framework.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The SEO Framework.
 */
class Seodozo_Adapter_Tsf extends Seodozo_Adapter {

	/**
	 * Title key.
	 *
	 * @var string
	 */
	protected $title_key = '_genesis_title';

	/**
	 * Description key.
	 *
	 * @var string
	 */
	protected $desc_key = '_genesis_description';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'tsf';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'The SEO Framework';
	}

	/**
	 * Active?
	 *
	 * @return bool
	 */
	public function is_active() {
		return defined( 'THE_SEO_FRAMEWORK_VERSION' );
	}

	/**
	 * Hidden pages.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->ids_where( '_genesis_noindex', 'is', '1' );
	}
}
