<?php
/**
 * Picks where a page's headline and description are kept on this site.
 *
 * When the site runs an SEO plugin, Seodozo reads and writes that plugin's
 * own fields, so the owner's existing setup stays the engine. When there is
 * none, Seodozo keeps the two values itself and prints them (see
 * Seodozo_Output).
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picks the adapter for this site.
 */
class Seodozo_Adapters {

	/**
	 * The chosen adapter.
	 *
	 * @var Seodozo_Adapter|null
	 */
	private static $current = null;

	/**
	 * Every adapter Seodozo knows, the plugin ones first.
	 *
	 * @return Seodozo_Adapter[]
	 */
	public static function all() {
		return array(
			new Seodozo_Adapter_Rank_Math(),
			new Seodozo_Adapter_Yoast(),
			new Seodozo_Adapter_Aioseo(),
			new Seodozo_Adapter_Seopress(),
			new Seodozo_Adapter_Tsf(),
			new Seodozo_Adapter_Native(),
		);
	}

	/**
	 * The adapter in use: the running SEO plugin, else Seodozo's own.
	 *
	 * @return Seodozo_Adapter
	 */
	public static function current() {
		if ( null === self::$current ) {
			foreach ( self::all() as $adapter ) {
				if ( $adapter->is_active() ) {
					self::$current = $adapter;
					break;
				}
			}
			/**
			 * Lets another plugin supply its own adapter.
			 *
			 * @param Seodozo_Adapter $adapter The adapter picked.
			 */
			$filtered = apply_filters( 'seodozo_adapter', self::$current );
			if ( $filtered instanceof Seodozo_Adapter ) {
				self::$current = $filtered;
			}
		}
		return self::$current;
	}

	/**
	 * An adapter by its id, whether or not its plugin is running. Used to
	 * find wording that was written while a different plugin was in charge.
	 *
	 * @param string $id Adapter id.
	 * @return Seodozo_Adapter|null
	 */
	public static function by_id( $id ) {
		if ( self::current()->id() === $id ) {
			return self::current();
		}
		foreach ( self::all() as $adapter ) {
			if ( $adapter->id() === $id ) {
				return $adapter;
			}
		}
		return null;
	}

	/**
	 * Forget the choice. For tests.
	 */
	public static function reset() {
		self::$current = null;
	}
}
