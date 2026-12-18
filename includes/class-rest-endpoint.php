<?php
/**
 * REST API endpoint for re-translating posts.
 *
 * @package WP_Syntex\Polylang_Retranslate
 * @since 1.0.0
 */

namespace WP_Syntex\Polylang_Retranslate;

defined( 'ABSPATH' ) || exit;

use PLL_Base;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use PLL_Export_Container;
use PLL_Export_Data_From_Posts;
use WP_Syntex\Polylang_Pro\Modules\Machine_Translation\Processor;
use WP_Syntex\Polylang_Pro\Modules\Machine_Translation\Data;
use WP_Syntex\Polylang_Pro\Modules\Machine_Translation\Services\Service_Interface;

/**
 * REST API endpoint class for re-translating posts.
 *
 * Lists the translations a post has and re-translates one of them using
 * Polylang Pro's machine translation infrastructure.
 *
 * Only a post in the site's default language is a source. A translation is
 * never translated back, so the original cannot be overwritten through here.
 *
 * @since 1.0.0
 */
class REST_Endpoint {

	/**
	 * REST API namespace.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Renamed from NAMESPACE, a name PHP 8.6 deprecates for a class constant.
	 * @var string
	 */
	const REST_NAMESPACE = 'pll-retranslate/v1';

	/**
	 * Polylang instance.
	 *
	 * @since 1.0.0
	 * @var PLL_Base
	 */
	private $polylang;

	/**
	 * Active machine translation service.
	 *
	 * @since 1.0.0
	 * @var Service_Interface
	 */
	private $service;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param PLL_Base          $polylang The Polylang instance.
	 * @param Service_Interface $service  The active machine translation service.
	 */
	public function __construct( PLL_Base $polylang, Service_Interface $service ) {
		$this->polylang = $polylang;
		$this->service  = $service;
	}

	/**
	 * Registers the REST API routes.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Registers the list of translations as well.
	 *
	 * @return void
	 */
	public function register(): void {
		$source = array(
			'source_post_id' => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'description'       => __( 'The ID of the source post to translate from.', 'polylang-retranslate' ),
			),
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/translations',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'translations' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => $source,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/translate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'translate' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => $source + array(
					'target_language' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
						'description'       => __( 'The target language slug.', 'polylang-retranslate' ),
					),
				),
			)
		);
	}

	/**
	 * Checks if the current user may edit the source post.
	 *
	 * The permission to edit the translation is checked when it is listed and
	 * when it is re-translated.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return bool|WP_Error True if the user has permission, WP_Error otherwise.
	 */
	public function permission_check( WP_REST_Request $request ) {
		if ( current_user_can( 'edit_post', absint( $request->get_param( 'source_post_id' ) ) ) ) {
			return true;
		}

		return self::error(
			'rest_forbidden',
			__( 'You do not have permission to edit the source post.', 'polylang-retranslate' ),
			403
		);
	}

	/**
	 * Lists the translations of a post that the user may re-translate.
	 *
	 * The list is empty for anything that is not a source: a translation, a
	 * post type Polylang does not translate, a post without translations.
	 *
	 * @since 1.2.0
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error The response or error.
	 */
	public function translations( WP_REST_Request $request ) {
		$source_post = get_post( absint( $request->get_param( 'source_post_id' ) ) );
		$names       = array_combine( pll_languages_list(), pll_languages_list( array( 'fields' => 'name' ) ) );
		$list        = array();

		if ( $source_post instanceof WP_Post && $this->is_source( $source_post ) ) {
			foreach ( $this->translations_of( $source_post ) as $lang => $tr_id ) {
				if ( ! current_user_can( 'edit_post', $tr_id ) ) {
					continue;
				}
				$list[] = array(
					'lang'     => $lang,
					'name'     => isset( $names[ $lang ] ) ? (string) $names[ $lang ] : $lang,
					'post_id'  => $tr_id,
					'title'    => (string) get_post( $tr_id )->post_title,
					'edit_url' => (string) get_edit_post_link( $tr_id, 'raw' ),
				);
			}
		}

		return rest_ensure_response( array( 'translations' => $list ) );
	}

	/**
	 * Handles the translation request.
	 *
	 * Translates the saved content of the source post and saves it over the
	 * existing translation post.
	 *
	 * @since 1.0.0
	 * @since 1.2.0 Only a post in the default language is translated.
	 *
	 * @param WP_REST_Request $request The REST request object.
	 * @return WP_REST_Response|WP_Error The response or error.
	 */
	public function translate( WP_REST_Request $request ) {
		$source_post = get_post( absint( $request->get_param( 'source_post_id' ) ) );
		$lang        = sanitize_key( $request->get_param( 'target_language' ) );

		if ( ! $source_post instanceof WP_Post ) {
			return self::error( 'invalid_source_post', __( 'Source post not found.', 'polylang-retranslate' ), 404 );
		}

		if ( ! pll_is_translated_post_type( $source_post->post_type ) ) {
			return self::error( 'invalid_post_type', __( 'This post type does not support translations.', 'polylang-retranslate' ), 400 );
		}

		if ( ! $this->is_source( $source_post ) ) {
			return self::error( 'not_default_language', __( 'Only a post in the default language can be translated again.', 'polylang-retranslate' ), 400 );
		}

		if ( pll_default_language() === $lang || ! in_array( $lang, pll_languages_list(), true ) ) {
			return self::error( 'invalid_language', __( 'Invalid target language.', 'polylang-retranslate' ), 400 );
		}

		$translations = $this->translations_of( $source_post );
		if ( empty( $translations[ $lang ] ) ) {
			return self::error(
				'no_translation',
				__( 'No existing translation found. This plugin only re-translates existing translations.', 'polylang-retranslate' ),
				404
			);
		}
		$tr_id = $translations[ $lang ];

		if ( ! current_user_can( 'edit_post', $tr_id ) ) {
			return self::error( 'rest_forbidden', __( 'You do not have permission to edit the translation post.', 'polylang-retranslate' ), 403 );
		}

		$user_id = get_current_user_id();
		$this->log(
			sprintf(
				'Re-translation started: user #%d, source post #%d ("%s") -> %s (target post #%d)',
				$user_id,
				$source_post->ID,
				$source_post->post_title,
				$lang,
				$tr_id
			)
		);

		$failure = $this->retranslate( $source_post, $lang );

		if ( $failure instanceof WP_Error ) {
			$this->log(
				sprintf(
					'Re-translation failed: post #%d -> %s, error: %s',
					$source_post->ID,
					$lang,
					$failure->get_error_message()
				)
			);
			return self::error(
				'translation_failed',
				sprintf(
					/* translators: %s: error message */
					__( 'Translation failed: %s', 'polylang-retranslate' ),
					$failure->get_error_message()
				),
				500
			);
		}

		$this->log(
			sprintf(
				'Re-translation completed: post #%d -> %s (post #%d) by user #%d',
				$source_post->ID,
				$lang,
				$tr_id,
				$user_id
			)
		);

		return rest_ensure_response(
			array(
				'success'    => true,
				'post_id'    => $tr_id,
				'post_title' => (string) get_post( $tr_id )->post_title,
			)
		);
	}

	/**
	 * Translates the source post and saves it over its translation.
	 *
	 * Uses Polylang Pro's machine translation: the post is exported, sent to
	 * the translation service and saved, which keeps the status of the
	 * translation. These are Polylang's internal classes, not a public API.
	 *
	 * @since 1.2.0
	 *
	 * @param WP_Post $source_post The post in the default language.
	 * @param string  $lang        Slug of a language the post has a translation in.
	 * @return WP_Error|null Null when the translation was saved.
	 */
	protected function retranslate( $source_post, $lang ) {
		$polylang        = $this->polylang; // Polylang takes its instance by reference.
		$target_language = $polylang->model->get_language( $lang );

		if ( ! $target_language ) {
			return new WP_Error( 'invalid_language', __( 'Invalid target language.', 'polylang-retranslate' ) );
		}

		$processor = new Processor( $polylang, $this->service->get_client() );
		$container = new PLL_Export_Container( Data::class );

		// Without 'include_translated_items' Polylang skips a post that has a
		// translation. With it Polylang would also translate again everything
		// the post links to, which Linked_Items leaves out.
		Linked_Items::leave_out(
			function () use ( $polylang, $container, $source_post, $target_language ) {
				$exporter = new PLL_Export_Data_From_Posts( $polylang->model );
				$exporter->send_to_export(
					$container,
					array( $source_post ),
					$target_language,
					array( 'include_translated_items' => true )
				);
			}
		);

		$failure = self::failure( $processor->translate( $container ) );
		if ( null !== $failure ) {
			return $failure;
		}

		// This calls PLL_Translation_Post_Model::update_post_translation()
		// which preserves the post_status.
		return self::failure( $processor->save( $container ) );
	}

	/**
	 * Tells what went wrong according to Polylang's result.
	 *
	 * Polylang reports notices in the same WP_Error as errors: since 3.9 a
	 * successful translation carries the number of characters DeepL billed.
	 * The type of an entry is its data, and an entry without a type is an
	 * error, as in Polylang's own pll_add_notice().
	 *
	 * @since 1.2.0
	 *
	 * @param WP_Error $result What Polylang's processor returned.
	 * @return WP_Error|null The errors of the result under its first error code, null when there are none.
	 */
	public static function failure( WP_Error $result ) {
		$code     = '';
		$messages = array();

		foreach ( $result->get_error_codes() as $entry ) {
			$type = $result->get_error_data( $entry );
			if ( is_string( $type ) && '' !== $type && 'error' !== $type ) {
				continue;
			}
			if ( '' === $code ) {
				$code = (string) $entry;
			}
			$messages = array_merge( $messages, $result->get_error_messages( $entry ) );
		}

		return '' === $code ? null : new WP_Error( $code, implode( ' ', $messages ) );
	}

	/**
	 * Tells if a post can be translated again: a post of a translated type in
	 * the default language.
	 *
	 * @since 1.2.0
	 *
	 * @param WP_Post $post The post.
	 * @return bool
	 */
	private function is_source( WP_Post $post ): bool {
		return pll_is_translated_post_type( $post->post_type ) && pll_default_language() === pll_get_post_language( $post->ID );
	}

	/**
	 * Gets the translations of a source post, without the post itself.
	 *
	 * @since 1.2.0
	 *
	 * @param WP_Post $source_post The source post.
	 * @return int[] Post ids keyed by language slug.
	 */
	private function translations_of( WP_Post $source_post ): array {
		$translations = array();

		foreach ( (array) pll_get_post_translations( $source_post->ID ) as $lang => $tr_id ) {
			if ( (int) $tr_id !== (int) $source_post->ID && get_post( (int) $tr_id ) instanceof WP_Post ) {
				$translations[ (string) $lang ] = (int) $tr_id;
			}
		}

		return $translations;
	}

	/**
	 * Creates a REST error.
	 *
	 * @since 1.2.0
	 *
	 * @param string $code    Error code.
	 * @param string $message Error message.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	private static function error( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Logs a message to the debug log if WP_DEBUG is enabled.
	 *
	 * @since 1.0.0
	 *
	 * @param string $message The message to log.
	 * @return void
	 */
	private function log( string $message ): void {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Polylang Re-translate] ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
