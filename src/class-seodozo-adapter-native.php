<?php
/**
 * No SEO plugin on the site: Seodozo keeps the values itself.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * No SEO plugin on the site: Seodozo keeps the values itself.
 */
class Seodozo_Adapter_Native extends Seodozo_Adapter {

	/**
	 * Title key.
	 *
	 * @var string
	 */
	protected $title_key = '_seodozo_title';

	/**
	 * Description key.
	 *
	 * @var string
	 */
	protected $desc_key = '_seodozo_desc';

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'native';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Seodozo';
	}

	/**
	 * Always available.
	 *
	 * @return bool
	 */
	public function is_active() {
		return true;
	}

	/**
	 * Every page the owner hid from Google with Seodozo's own switch.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->ids_where( '_seodozo_hide', 'is', '1' );
	}
}
