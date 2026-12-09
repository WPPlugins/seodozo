<?php
/**
 * Base adapter: a place where a page's headline and description are kept.
 *
 * The default is two post meta keys. The three "ids" methods answer for the
 * whole site in one query each, so reading a large site never loads every
 * page's data into memory.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base adapter: two post meta keys.
 */
abstract class Seodozo_Adapter {

	/**
	 * Meta key of the custom title.
	 *
	 * @var string
	 */
	protected $title_key = '';

	/**
	 * Meta key of the custom description.
	 *
	 * @var string
	 */
	protected $desc_key = '';

	/**
	 * Short id.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Name shown to the owner.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Whether this plugin is running on the site.
	 *
	 * @return bool
	 */
	abstract public function is_active();

	/**
	 * The title the owner (or Seodozo) set for a page, or ''.
	 *
	 * @param int $post_id Post.
	 * @return string
	 */
	public function get_title( $post_id ) {
		return $this->text( get_post_meta( $post_id, $this->title_key, true ) );
	}

	/**
	 * The description set for a page, or ''.
	 *
	 * @param int $post_id Post.
	 * @return string
	 */
	public function get_desc( $post_id ) {
		return $this->text( get_post_meta( $post_id, $this->desc_key, true ) );
	}

	/**
	 * Set or clear the title.
	 *
	 * @param int    $post_id Post.
	 * @param string $value   New value, '' to clear.
	 */
	public function set_title( $post_id, $value ) {
		$this->set_meta( $post_id, $this->title_key, $value );
	}

	/**
	 * Set or clear the description.
	 *
	 * @param int    $post_id Post.
	 * @param string $value   New value, '' to clear.
	 */
	public function set_desc( $post_id, $value ) {
		$this->set_meta( $post_id, $this->desc_key, $value );
	}

	/**
	 * Every post that has a description, as post id => true.
	 *
	 * @return array
	 */
	public function described_ids() {
		return $this->ids_where( $this->desc_key );
	}

	/**
	 * Every post that has a custom title, as post id => true.
	 *
	 * @return array
	 */
	public function titled_ids() {
		return $this->ids_where( $this->title_key );
	}

	/**
	 * Every post the owner has hidden from search engines, as post id => true.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return array();
	}

	/**
	 * A stored value as plain trimmed text.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	protected function text( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Post ids that have a meta key matching a fixed condition.
	 *
	 * @param string $key   Meta key.
	 * @param string $how   'filled' for any value that is not empty, 'is' for exactly $value, 'has' for containing $value.
	 * @param string $value The value looked for with 'is' and 'has'.
	 * @return array post id => true.
	 */
	protected function ids_where( $key, $how = 'filled', $value = '' ) {
		global $wpdb;
		if ( '' === $key ) {
			return array();
		}
		if ( 'is' === $how ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One list of post ids for the whole site, which no WordPress function gives.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", $key, (string) $value ) );
		} elseif ( 'has' === $how ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As above.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", $key, '%' . $wpdb->esc_like( (string) $value ) . '%' ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As above.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND TRIM(meta_value) <> ''", $key ) );
		}
		return array_fill_keys( array_map( 'intval', (array) $ids ), true );
	}

	/**
	 * Write or delete one meta value.
	 *
	 * @param int    $post_id Post.
	 * @param string $key     Meta key.
	 * @param string $value   Value.
	 */
	protected function set_meta( $post_id, $key, $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}
}
