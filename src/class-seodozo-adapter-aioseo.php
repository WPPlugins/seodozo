<?php
/**
 * All in One SEO.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All in One SEO. It keeps its values in its own table, one row per post,
 * and mirrors them to post meta. Seodozo changes only the title and
 * description columns of a row, never anything else in it.
 */
class Seodozo_Adapter_Aioseo extends Seodozo_Adapter {

	/**
	 * Id.
	 *
	 * @return string
	 */
	public function id() {
		return 'aioseo';
	}

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function label() {
		return 'All in One SEO';
	}

	/**
	 * Active?
	 *
	 * @return bool
	 */
	public function is_active() {
		return ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) && $this->table_exists();
	}

	/**
	 * Its table name.
	 *
	 * @return string
	 */
	private function table() {
		global $wpdb;
		return $wpdb->prefix . 'aioseo_posts';
	}

	/**
	 * Whether its table is there.
	 *
	 * @return bool
	 */
	private function table_exists() {
		global $wpdb;
		static $exists = null;
		if ( null === $exists ) {
			$table = $this->table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$exists = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table );
		}
		return $exists;
	}

	/**
	 * One column of a post's row.
	 *
	 * @param int    $post_id Post.
	 * @param string $column  Column: title or description.
	 * @return string
	 */
	private function column( $post_id, $column ) {
		global $wpdb;
		if ( ! $this->table_exists() ) {
			return '';
		}
		$table  = $this->table();
		$column = 'title' === $column ? 'title' : 'description';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- All in One SEO keeps its wording in its own table.
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT %i FROM %i WHERE post_id = %d', $column, $table, (int) $post_id ) );
		return $this->text( $value );
	}

	/**
	 * Write one column, creating the row when it is missing.
	 *
	 * @param int    $post_id Post.
	 * @param string $column  Column.
	 * @param string $value   Value.
	 */
	private function write( $post_id, $column, $value ) {
		global $wpdb;
		$column = 'title' === $column ? 'title' : 'description';
		$key    = 'title' === $column ? '_aioseo_title' : '_aioseo_description';
		$this->set_meta( $post_id, $key, $value );
		if ( ! $this->table_exists() ) {
			return;
		}
		$table = $this->table();
		$now   = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- All in One SEO keeps its wording in its own table.
		$has = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE post_id = %d', $table, (int) $post_id ) );
		if ( $has ) {
			if ( '' === $value ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As above.
				$wpdb->query( $wpdb->prepare( 'UPDATE %i SET %i = NULL, updated = %s WHERE post_id = %d', $table, $column, $now, (int) $post_id ) );
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->update(
					$table,
					array(
						$column   => $value,
						'updated' => $now,
					),
					array( 'post_id' => (int) $post_id )
				);
			}
		} elseif ( '' !== $value ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert(
				$table,
				array(
					'post_id' => (int) $post_id,
					$column   => $value,
					'created' => $now,
					'updated' => $now,
				)
			);
		}
	}

	/**
	 * Post ids its table gives for one fixed question.
	 *
	 * @param string $what 'description' or 'title' for rows that have one, 'hidden' for pages kept out of search engines.
	 * @return array post id => true.
	 */
	private function table_ids( $what ) {
		global $wpdb;
		if ( ! $this->table_exists() ) {
			return array();
		}
		$table = $this->table();
		if ( 'hidden' === $what ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- All in One SEO keeps its settings in its own table.
			$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT post_id FROM %i WHERE robots_default = 0 AND robots_noindex = 1', $table ) );
		} else {
			$column = 'title' === $what ? 'title' : 'description';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As above.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM %i WHERE %i IS NOT NULL AND TRIM(%i) <> ''", $table, $column, $column ) );
		}
		return array_fill_keys( array_map( 'intval', (array) $ids ), true );
	}

	/**
	 * Title.
	 *
	 * @param int $post_id Post.
	 * @return string
	 */
	public function get_title( $post_id ) {
		return $this->column( $post_id, 'title' );
	}

	/**
	 * Description.
	 *
	 * @param int $post_id Post.
	 * @return string
	 */
	public function get_desc( $post_id ) {
		return $this->column( $post_id, 'description' );
	}

	/**
	 * Set title.
	 *
	 * @param int    $post_id Post.
	 * @param string $value   Value.
	 */
	public function set_title( $post_id, $value ) {
		$this->write( $post_id, 'title', $value );
	}

	/**
	 * Set description.
	 *
	 * @param int    $post_id Post.
	 * @param string $value   Value.
	 */
	public function set_desc( $post_id, $value ) {
		$this->write( $post_id, 'description', $value );
	}

	/**
	 * Posts with a description.
	 *
	 * @return array
	 */
	public function described_ids() {
		return $this->table_ids( 'description' );
	}

	/**
	 * Posts with a custom title.
	 *
	 * @return array
	 */
	public function titled_ids() {
		return $this->table_ids( 'title' );
	}

	/**
	 * Hidden pages.
	 *
	 * @return array
	 */
	public function noindex_ids() {
		return $this->table_ids( 'hidden' );
	}
}
