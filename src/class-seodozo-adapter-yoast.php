<?php
/**
 * Yoast SEO.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Yoast SEO. Yoast watches these meta keys and refreshes its own index of
 * the page when they change.
 */
class Seodozo_Adapter_Yoast extends Seodozo_Adapter {

	/**
	 * Title key.
	 *
	 * @var string
	 */
	protected $title_key = '_yoast_wpseo_title';

	/**
	 * Description key.
	 *
	 * @var string
	 */
	protected $desc_key = '_yoast_wpseo_metadesc';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'yoast';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Yoast SEO';
	}

	/**
	 * Active?
	 *
	 * @return bool
	 */
	public function is_active() {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * Hidden pages.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->ids_where( '_yoast_wpseo_meta-robots-noindex', 'is', '1' );
	}
}
