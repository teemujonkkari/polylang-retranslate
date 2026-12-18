<?php
/**
 * Stand-ins for the WordPress and Polylang functions the plugin calls, so the
 * tests run with plain PHP: php tests/run.php. Each test sets what the site
 * "knows" through WP_Stub. Polylang's own classes are not stubbed: the code
 * that drives them (REST_Endpoint::retranslate()) is checked against a real
 * Polylang Pro instead.
 *
 * The tests need PHP 8. The plugin itself keeps to the PHP 7.2 syntax.
 */

namespace WP_Syntex\Polylang_Pro\Modules\Machine_Translation\Services {
	interface Service_Interface {}
}

namespace {

define( 'ABSPATH', __DIR__ . '/' );

/** Where the tests pretend the plugin is installed. */
const TEST_PLUGIN_FILE = '/var/www/wp-content/plugins/polylang-retranslate/polylang-retranslate.php';

final class WP_Stub {
	/** @var array<string, list<array{0: callable, 1: int}>> */
	public static array $hooks = array();
	/** @var array<int, WP_Post> */
	public static array $posts = array();
	/** Language slug => name, in the order Polylang lists them. The first is the default language. */
	public static array $languages = array();
	/** Post id => language slug. */
	public static array $post_language = array();
	/** Lists of post ids that are translations of each other. */
	public static array $groups = array();
	/** Post types Polylang translates. */
	public static array $translated_types = array();
	/** Post ids the current user may not edit. */
	public static array $read_only = array();
	/** Routes given to register_rest_route(): "namespace/route" => arguments. */
	public static array $routes = array();

	/**
	 * Clears everything a test may have set. Hooks the plugin registered when
	 * it was loaded stay; Polylang's export filters, which the plugin adds for
	 * the time of one export, go.
	 */
	public static function reset(): void {
		self::$posts            = array();
		self::$languages        = array(
			'fi' => 'Suomi',
			'en' => 'English',
			'uk' => 'Українська',
		);
		self::$post_language    = array();
		self::$groups           = array();
		self::$translated_types = array( 'page', 'post' );
		self::$read_only        = array();
		self::$routes           = array();
		foreach ( array_keys( self::$hooks ) as $hook ) {
			if ( str_starts_with( $hook, 'pll_export_' ) ) {
				unset( self::$hooks[ $hook ] );
			}
		}
	}

	public static function hooked( string $hook ): int {
		return count( self::$hooks[ $hook ] ?? array() );
	}
}

class WP_Post {
	public function __construct(
		public int $ID,
		public string $post_title = '',
		public string $post_type = 'page',
	) {}
}

class WP_Term {
	public function __construct( public int $term_id ) {}
}

class WP_Error {
	/** @var array<string, list<string>> */
	private array $messages = array();
	/** @var array<string, mixed> */
	private array $data = array();

	public function __construct( string $code = '', string $message = '', mixed $data = null ) {
		if ( '' !== $code ) {
			$this->add( $code, $message, $data );
		}
	}

	public function add( string $code, string $message, mixed $data = null ): void {
		$this->messages[ $code ][] = $message;
		if ( null !== $data ) {
			$this->data[ $code ] = $data;
		}
	}

	public function has_errors(): bool {
		return array() !== $this->messages;
	}

	public function get_error_codes(): array {
		return array_keys( $this->messages );
	}

	public function get_error_code(): string {
		return (string) ( array_key_first( $this->messages ) ?? '' );
	}

	public function get_error_messages( string $code = '' ): array {
		return '' === $code ? array_merge( ...array_values( $this->messages ) ) : ( $this->messages[ $code ] ?? array() );
	}

	public function get_error_message( string $code = '' ): string {
		return (string) ( $this->messages[ '' === $code ? $this->get_error_code() : $code ][0] ?? '' );
	}

	public function get_error_data( string $code = '' ): mixed {
		return $this->data[ '' === $code ? $this->get_error_code() : $code ] ?? null;
	}
}

class WP_REST_Request {
	public function __construct( private array $params = array() ) {}

	public function get_param( string $key ): mixed {
		return $this->params[ $key ] ?? null;
	}
}

class WP_REST_Response {
	public function __construct( private mixed $data = null ) {}

	public function get_data(): mixed {
		return $this->data;
	}
}

class WP_REST_Server {
	public const READABLE  = 'GET';
	public const CREATABLE = 'POST';
}

function is_wp_error( mixed $thing ): bool {
	return $thing instanceof WP_Error;
}

function add_filter( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	WP_Stub::$hooks[ $hook ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( string $hook, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function remove_filter( string $hook, callable $callback, int $priority = 10 ): bool {
	foreach ( WP_Stub::$hooks[ $hook ] ?? array() as $index => $entry ) {
		if ( $entry[0] === $callback ) {
			unset( WP_Stub::$hooks[ $hook ][ $index ] );
			return true;
		}
	}
	return false;
}

function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
	foreach ( WP_Stub::$hooks[ $hook ] ?? array() as $entry ) {
		$value = $entry[0]( ...array_slice( array( $value, ...$args ), 0, $entry[1] ) );
	}
	return $value;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES );
}

function absint( mixed $value ): int {
	return abs( (int) $value );
}

function sanitize_key( mixed $key ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function wpautop( string $text ): string {
	return '<p>' . $text . '</p>';
}

function get_post( mixed $post = null ): ?WP_Post {
	return WP_Stub::$posts[ (int) $post ] ?? null;
}

function current_user_can( string $capability, mixed ...$args ): bool {
	return 'edit_post' === $capability && isset( WP_Stub::$posts[ (int) ( $args[0] ?? 0 ) ] ) && ! in_array( (int) $args[0], WP_Stub::$read_only, true );
}

function get_current_user_id(): int {
	return 7;
}

function get_edit_post_link( int $post_id, string $context = 'display' ): string {
	return 'https://example.test/wp-admin/post.php?post=' . $post_id . '&action=edit';
}

function register_rest_route( string $route_namespace, string $route, array $args = array() ): bool {
	WP_Stub::$routes[ $route_namespace . $route ] = $args;
	return true;
}

function rest_ensure_response( mixed $response ): WP_REST_Response|WP_Error {
	return $response instanceof WP_Error ? $response : new WP_REST_Response( $response );
}

function pll_default_language(): string {
	return (string) array_key_first( WP_Stub::$languages );
}

function pll_languages_list( array $args = array() ): array {
	return 'name' === ( $args['fields'] ?? 'slug' ) ? array_values( WP_Stub::$languages ) : array_keys( WP_Stub::$languages );
}

function pll_get_post_language( int $post_id ): string|false {
	return WP_Stub::$post_language[ $post_id ] ?? false;
}

function pll_is_translated_post_type( string $post_type ): bool {
	return in_array( $post_type, WP_Stub::$translated_types, true );
}

/** Language slug => post id for the post and its translations. */
function pll_get_post_translations( int $post_id ): array {
	foreach ( WP_Stub::$groups as $group ) {
		if ( in_array( $post_id, $group, true ) ) {
			$translations = array();
			foreach ( $group as $id ) {
				$translations[ WP_Stub::$post_language[ $id ] ] = $id;
			}
			return $translations;
		}
	}
	return isset( WP_Stub::$post_language[ $post_id ] ) ? array( WP_Stub::$post_language[ $post_id ] => $post_id ) : array();
}

function plugin_basename( string $file ): string {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function plugin_dir_path( string $file ): string {
	return dirname( $file ) . '/';
}

function plugin_dir_url( string $file ): string {
	return 'https://example.test/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
}

class PLL_Base {}

require dirname( __DIR__ ) . '/polylang-retranslate.php';
}
