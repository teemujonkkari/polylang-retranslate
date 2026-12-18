<?php

use WP_Syntex\Polylang_Retranslate\REST_Endpoint;

/**
 * Polylang reports the outcome of a translation as a WP_Error that carries
 * notices as well as errors. The type of an entry is its data: 'info',
 * 'success', 'warning' or 'error', and an entry without a type is an error.
 */
function billed( int $characters ): WP_Error {
	$result = new WP_Error();
	$result->add( 'pll_deepl_billed_characters', $characters . ' characters billed during machine translation.', 'info' );
	return $result;
}

test(
	'result: a translation that only reports the billed characters has succeeded',
	function (): void {
		assert_same( null, REST_Endpoint::failure( new WP_Error() ), 'Polylang Pro 3.8: nothing to report' );
		assert_same( null, REST_Endpoint::failure( billed( 412 ) ), 'Polylang Pro 3.9: the characters DeepL billed' );
	}
);

test(
	'result: an error is a failure, with or without a type',
	function (): void {
		$failure = REST_Endpoint::failure( new WP_Error( 'pll_translate_post_failed', 'The post with ID 10 could not be translated.' ) );
		assert_same( 'pll_translate_post_failed', $failure->get_error_code() );
		assert_same( 'The post with ID 10 could not be translated.', $failure->get_error_message() );

		$failure = REST_Endpoint::failure( new WP_Error( 'pll_deepl_quota', 'Quota exceeded.', 'error' ) );
		assert_same( 'Quota exceeded.', $failure->get_error_message() );
	}
);

test(
	'result: the failure tells the errors and leaves the notices out',
	function (): void {
		$result = billed( 0 );
		$result->add( 'pll_translate_post_failed', 'The post with ID 10 could not be translated.' );
		$result->add( 'pll_translate_post_failed', 'The post with ID 11 could not be translated.' );
		$result->add( 'pll_something', 'Heads up.', 'warning' );

		$failure = REST_Endpoint::failure( $result );

		assert_same( 'pll_translate_post_failed', $failure->get_error_code() );
		assert_same( 'The post with ID 10 could not be translated. The post with ID 11 could not be translated.', $failure->get_error_message() );
	}
);
