<?php
/**
 * Keeps the content a post links to out of its re-translation.
 *
 * @package WP_Syntex\Polylang_Retranslate
 * @since 1.2.0
 */

namespace WP_Syntex\Polylang_Retranslate;

defined( 'ABSPATH' ) || exit;

use WP_Post;

/**
 * Limits what Polylang exports for a re-translation to the post itself.
 *
 * When Polylang translates a post it also collects what the post links to:
 * its categories and tags, the images and synced patterns in its content and
 * the menus of its navigation blocks. For a new translation that is what you
 * want. For a post that is translated again it is not: those have
 * translations of their own, often corrected by hand, and a button on one
 * post must not overwrite them.
 *
 * @since 1.2.0
 */
class Linked_Items {

	/**
	 * Runs an export with the linked content left out.
	 *
	 * Polylang's filters are in force only for the time of the call, so its
	 * own exports and translations work as before.
	 *
	 * @since 1.2.0
	 *
	 * @param callable $export Calls Polylang's export.
	 * @return mixed What $export returns.
	 */
	public static function leave_out( callable $export ) {
		$posts = array( self::class, 'posts' );
		$terms = array( self::class, 'terms' );

		add_filter( 'pll_export_posts', $posts, 10, 2 );
		add_filter( 'pll_export_terms', $terms, 10, 1 );
		try {
			return $export();
		} finally {
			remove_filter( 'pll_export_posts', $posts, 10 );
			remove_filter( 'pll_export_terms', $terms, 10 );
		}
	}

	/**
	 * Of the posts Polylang collected, keeps those that were asked to be translated.
	 *
	 * @since 1.2.0
	 *
	 * @param WP_Post[] $collected The posts to translate and the posts they link to.
	 * @param WP_Post[] $asked     The posts that were asked to be translated.
	 * @return WP_Post[]
	 */
	public static function posts( array $collected, array $asked ): array {
		$ids = array();
		foreach ( $asked as $post ) {
			$ids[] = (int) $post->ID;
		}

		return array_filter(
			$collected,
			function ( $post ) use ( $ids ) {
				return $post instanceof WP_Post && in_array( (int) $post->ID, $ids, true );
			}
		);
	}

	/**
	 * No term is translated with a post.
	 *
	 * @since 1.2.0
	 *
	 * @param array $collected The terms of the posts and the terms their content links to.
	 * @return array
	 */
	public static function terms( array $collected ): array {
		return array();
	}
}
