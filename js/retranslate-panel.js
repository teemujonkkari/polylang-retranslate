/**
 * The "Re-translate" panel of the block editor sidebar.
 *
 * Shown for a page in the default language that has translations. Each
 * translation can be translated again from the page, one language at a time
 * or all of them in a row. The translation is made on the server from the
 * saved version of the page, so the buttons wait until the page is saved.
 *
 * @package WP_Syntex\Polylang_Retranslate
 * @since 1.0.0
 * @since 1.2.0 Lists the translations through the plugin's own REST route and waits for unsaved changes.
 */

( function () {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var Button = wp.components.Button;
	var Notice = wp.components.Notice;
	var Spinner = wp.components.Spinner;
	// WordPress 6.6 moved the panel from wp.editPost to wp.editor.
	var PluginDocumentSettingPanel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
	var apiFetch = wp.apiFetch;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;

	var restBase = '/pll-retranslate/v1';

	/** Milliseconds between two languages when all are translated. */
	var PAUSE = 1000;

	function pause( ms ) {
		return new Promise( function ( resolve ) {
			setTimeout( resolve, ms );
		} );
	}

	function RetranslatePanel() {
		var editor = useSelect( function ( select ) {
			var store = select( 'core/editor' );
			return {
				postId: store.getCurrentPostId(),
				// The server translates what is saved, not what is on the screen.
				isDirty: store.isEditedPostDirty(),
				isSaving: store.isSavingPost(),
			};
		}, [] );
		var postId = editor.postId;
		var isDirty = editor.isDirty;
		var isSaving = editor.isSaving;

		var notices = useDispatch( 'core/notices' );

		// The page's translations: null until the server has answered.
		var translationsHook = useState( null );
		var translations = translationsHook[ 0 ];
		var setTranslations = translationsHook[ 1 ];

		// Per language: 'loading' | 'success' | 'error'.
		var statesHook = useState( {} );
		var states = statesHook[ 0 ];
		var setStates = statesHook[ 1 ];

		// null, or { current: 1, total: 3 } while all languages are translated.
		var progressHook = useState( null );
		var progress = progressHook[ 0 ];
		var setProgress = progressHook[ 1 ];

		useEffect(
			function () {
				var current = true;
				setTranslations( null );
				if ( ! postId ) {
					return;
				}
				apiFetch( { path: restBase + '/translations?source_post_id=' + postId } )
					.then( function ( response ) {
						if ( current ) {
							setTranslations( response.translations || [] );
						}
					} )
					.catch( function () {
						if ( current ) {
							setTranslations( [] );
						}
					} );
				return function () {
					current = false;
				};
			},
			[ postId ]
		);

		// The server lists translations only for a page that can be a source.
		if ( ! translations || translations.length === 0 ) {
			return null;
		}

		function setState( lang, state ) {
			setStates( function ( previous ) {
				var next = Object.assign( {}, previous );
				next[ lang ] = state;
				return next;
			} );
		}

		/**
		 * Translates one language again.
		 *
		 * @param {string} lang Language slug.
		 * @return {Promise<boolean>} Whether the translation was saved.
		 */
		function translate( lang ) {
			setState( lang, 'loading' );

			return apiFetch( {
				path: restBase + '/translate',
				method: 'POST',
				data: { source_post_id: postId, target_language: lang },
			} )
				.then( function ( response ) {
					setState( lang, 'success' );
					setTranslations( function ( previous ) {
						return ( previous || [] ).map( function ( tr ) {
							return tr.lang === lang ? Object.assign( {}, tr, { title: response.post_title } ) : tr;
						} );
					} );
					notices.createSuccessNotice(
						__( 'Translation updated: ', 'polylang-retranslate' ) + response.post_title,
						{ type: 'snackbar' }
					);
					return true;
				} )
				.catch( function ( error ) {
					setState( lang, 'error' );
					notices.createErrorNotice(
						__( 'Translation failed: ', 'polylang-retranslate' ) +
							( error.message || __( 'Unknown error', 'polylang-retranslate' ) ),
						{ type: 'snackbar' }
					);
					return false;
				} );
		}

		function translateOne( lang ) {
			var question = __(
				'Re-translate this translation? This will overwrite the current translation content.',
				'polylang-retranslate'
			);
			// eslint-disable-next-line no-alert
			if ( window.confirm( question ) ) {
				translate( lang );
			}
		}

		function translateAll() {
			var question = sprintf(
				/* translators: %d: number of translations */
				__(
					'Re-translate all %d translations? This will overwrite all existing translation content.',
					'polylang-retranslate'
				),
				translations.length
			);
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( question ) ) {
				return;
			}

			( async function () {
				var languages = translations.map( function ( tr ) {
					return tr.lang;
				} );
				var failed = 0;

				for ( var i = 0; i < languages.length; i++ ) {
					setProgress( { current: i + 1, total: languages.length } );
					if ( ! ( await translate( languages[ i ] ) ) ) {
						failed++;
					}
					if ( i < languages.length - 1 ) {
						await pause( PAUSE );
					}
				}

				setProgress( null );
				if ( failed === 0 ) {
					notices.createSuccessNotice(
						__( 'All translations updated!', 'polylang-retranslate' ),
						{ type: 'snackbar' }
					);
				}
			} )();
		}

		var isTranslating =
			progress !== null ||
			Object.keys( states ).some( function ( lang ) {
				return states[ lang ] === 'loading';
			} );
		var isDisabled = isTranslating || isDirty || isSaving;

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'pll-retranslate',
				title: __( 'Re-translate', 'polylang-retranslate' ),
				icon: 'translation',
			},
			el(
				'p',
				{ style: { fontSize: '12px', color: '#757575', marginTop: 0, marginBottom: '12px' } },
				__( 'Re-translate existing translations using DeepL.', 'polylang-retranslate' )
			),
			isDirty && ! isSaving && ! isTranslating
				? el(
						'div',
						{ style: { marginBottom: '12px' } },
						el(
							Notice,
							{ status: 'warning', isDismissible: false },
							__(
								'Save your changes first. The translation is made from the saved version.',
								'polylang-retranslate'
							)
						)
				  )
				: null,
			el(
				'div',
				{ style: { marginBottom: '12px' } },
				progress
					? el(
							'div',
							{ style: { display: 'flex', alignItems: 'center', gap: '8px' } },
							el( Spinner ),
							el(
								'span',
								null,
								sprintf(
									/* translators: 1: number of the language being translated, 2: number of languages */
									__( 'Translating %1$d / %2$d...', 'polylang-retranslate' ),
									progress.current,
									progress.total
								)
							)
					  )
					: el(
							Button,
							{
								variant: 'primary',
								onClick: translateAll,
								disabled: isDisabled,
								style: { width: '100%', justifyContent: 'center' },
							},
							__( 'Re-translate All', 'polylang-retranslate' )
					  )
			),
			translations.map( function ( tr ) {
				var state = states[ tr.lang ] || 'idle';
				var label = __( 'Re-translate', 'polylang-retranslate' );

				if ( state === 'success' ) {
					label = '✓ ' + __( 'Done', 'polylang-retranslate' );
				} else if ( state === 'error' ) {
					label = __( 'Retry', 'polylang-retranslate' );
				}

				return el(
					'div',
					{
						key: tr.lang,
						style: {
							display: 'flex',
							alignItems: 'center',
							justifyContent: 'space-between',
							marginBottom: '8px',
							padding: '8px',
							backgroundColor: '#f6f7f7',
							borderRadius: '2px',
						},
					},
					el(
						'div',
						{ style: { flex: 1, marginRight: '8px', overflow: 'hidden' } },
						el(
							'div',
							{ style: { display: 'flex', alignItems: 'center', gap: '4px', marginBottom: '2px' } },
							el( 'strong', null, tr.name ),
							el(
								'a',
								{
									href: tr.edit_url,
									target: '_blank',
									rel: 'noopener noreferrer',
									title: __( 'Edit translation', 'polylang-retranslate' ),
									'aria-label': __( 'Edit translation', 'polylang-retranslate' ),
									style: {
										color: '#0073aa',
										textDecoration: 'none',
										display: 'inline-flex',
										alignItems: 'center',
									},
								},
								el(
									'svg',
									{
										width: '12',
										height: '12',
										viewBox: '0 0 24 24',
										fill: 'none',
										stroke: 'currentColor',
										strokeWidth: '2',
										strokeLinecap: 'round',
										strokeLinejoin: 'round',
										'aria-hidden': 'true',
									},
									el( 'path', { d: 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6' } ),
									el( 'polyline', { points: '15 3 21 3 21 9' } ),
									el( 'line', { x1: '10', y1: '14', x2: '21', y2: '3' } )
								)
							)
						),
						el(
							'span',
							{
								style: {
									fontSize: '12px',
									color: '#757575',
									display: 'block',
									overflow: 'hidden',
									textOverflow: 'ellipsis',
									whiteSpace: 'nowrap',
								},
							},
							tr.title || __( '(no title)', 'polylang-retranslate' )
						)
					),
					state === 'loading'
						? el( Spinner )
						: el(
								Button,
								{
									variant: state === 'success' ? 'tertiary' : 'secondary',
									isSmall: true,
									onClick: function () {
										translateOne( tr.lang );
									},
									disabled: isDisabled,
								},
								label
						  )
				);
			} )
		);
	}

	wp.plugins.registerPlugin( 'pll-retranslate', {
		render: RetranslatePanel,
		icon: 'translation',
	} );
} )();
