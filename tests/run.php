<?php
/**
 * Runs the tests: php tests/run.php
 */

require __DIR__ . '/bootstrap.php';

$results = array(
	'passed' => 0,
	'failed' => 0,
);

function test( string $name, callable $body ): void {
	global $results;
	WP_Stub::reset();
	try {
		$body();
		++$results['passed'];
		echo "  ok   {$name}\n";
	} catch ( Throwable $error ) {
		++$results['failed'];
		echo "  FAIL {$name}\n       {$error->getMessage()}\n";
	}
}

function assert_same( mixed $expected, mixed $actual, string $what = '' ): void {
	if ( $expected !== $actual ) {
		throw new RuntimeException(
			trim( $what . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) )
		);
	}
}

function assert_contains( string $needle, string $haystack ): void {
	if ( ! str_contains( $haystack, $needle ) ) {
		throw new RuntimeException( 'expected ' . var_export( $haystack, true ) . ' to contain ' . var_export( $needle, true ) );
	}
}

require __DIR__ . '/test-linked-items.php';
require __DIR__ . '/test-result.php';
require __DIR__ . '/test-rest.php';
require __DIR__ . '/test-translations.php';

echo "\n{$results['passed']} passed, {$results['failed']} failed\n";
exit( $results['failed'] > 0 ? 1 : 0 );
