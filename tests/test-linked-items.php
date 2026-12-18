<?php

use WP_Syntex\Polylang_Retranslate\Linked_Items;

/**
 * What Polylang collects for a page: the page itself and what it links to.
 * The image and the synced pattern stand for content that has, or has not,
 * a translation of its own: neither may be translated again with the page.
 */
function collected_posts(): array {
	return array(
		new WP_Post( 10, 'Uimaranta', 'page' ),
		new WP_Post( 55, 'ranta.jpg', 'attachment' ),
		new WP_Post( 77, 'Yhteystiedot', 'wp_block' ),
	);
}

test(
	'linked items: only the page itself is translated again',
	function (): void {
		$collected = collected_posts();
		$kept      = Linked_Items::posts( $collected, array( $collected[0] ) );

		assert_same( array( 10 ), array_values( array_map( static fn( WP_Post $post ): int => $post->ID, $kept ) ) );
	}
);

test(
	'linked items: no category or tag is translated again',
	function (): void {
		assert_same( array(), Linked_Items::terms( array( new WP_Term( 3 ), new WP_Term( 4 ) ) ) );
	}
);

test(
	'linked items: the limit is in force for the time of the export only',
	function (): void {
		$collected = collected_posts();
		$during    = null;

		Linked_Items::leave_out(
			static function () use ( $collected, &$during ): void {
				$during = array(
					'posts' => apply_filters( 'pll_export_posts', $collected, array( $collected[0] ) ),
					'terms' => apply_filters( 'pll_export_terms', array( new WP_Term( 3 ) ), array( $collected[0] ) ),
				);
			}
		);

		assert_same( 1, count( $during['posts'] ) );
		assert_same( array(), $during['terms'] );
		assert_same( 3, count( apply_filters( 'pll_export_posts', $collected, array( $collected[0] ) ) ), 'afterwards Polylang exports as it always does' );
		assert_same( 0, WP_Stub::hooked( 'pll_export_posts' ) + WP_Stub::hooked( 'pll_export_terms' ) );
	}
);

test(
	'linked items: a failed export does not leave the limit on',
	function (): void {
		try {
			Linked_Items::leave_out(
				static function (): void {
					throw new RuntimeException( 'DeepL is down' );
				}
			);
		} catch ( RuntimeException $error ) {
			assert_same( 'DeepL is down', $error->getMessage() );
		}

		assert_same( 0, WP_Stub::hooked( 'pll_export_posts' ) + WP_Stub::hooked( 'pll_export_terms' ) );
	}
);

test(
	'linked items: the export gives back what it returns',
	function (): void {
		assert_same( 'done', Linked_Items::leave_out( static fn(): string => 'done' ) );
	}
);
