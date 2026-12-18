/**
 * Renders the editor panel once with stand-ins for the WordPress packages and
 * checks what it shows: node tests/panel.test.js
 *
 * The stand-ins give the panel a list of translations and the editor's state,
 * and collect the buttons, the notice and the links from what it renders.
 */

const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );

const script = path.join( __dirname, '..', 'js', 'retranslate-panel.js' );

const translations = [
	{ lang: 'en', name: 'English', post_id: 11, title: 'Beach', edit_url: 'https://example.test/wp/wp-admin/post.php?post=11&action=edit' },
	{ lang: 'uk', name: 'Українська', post_id: 12, title: '', edit_url: 'https://example.test/wp/wp-admin/post.php?post=12&action=edit' },
];

/**
 * @param {Object}      state
 * @param {boolean}     state.dirty The editor has unsaved changes.
 * @param {boolean}     state.saving The editor is saving.
 * @param {Array|null}  state.list The translations the server listed, null before it has answered.
 * @return {{hidden: boolean, buttons: string[], disabled: string[], notices: string[], links: string[], requests: string[]}} What the panel shows.
 */
function render( { dirty = false, saving = false, list = translations } = {} ) {
	const requests = [];
	let panel;
	let states = 0;

	const component = ( name ) => Object.assign( () => null, { displayName: name } );
	const element = ( type, props, ...children ) => ( {
		type: typeof type === 'string' ? type : type.displayName,
		props: props || {},
		children: children.flat(),
	} );

	global.window = {};
	global.wp = {
		element: {
			createElement: element,
			// The first state of the panel is the list of translations.
			useState: ( initial ) => [ states++ === 0 ? list : initial, () => {} ],
			useEffect: ( effect ) => effect(),
		},
		data: {
			useSelect: ( map ) =>
				map( () => ( {
					getCurrentPostId: () => 10,
					isEditedPostDirty: () => dirty,
					isSavingPost: () => saving,
				} ) ),
			useDispatch: () => ( {} ),
		},
		components: { Button: component( 'Button' ), Notice: component( 'Notice' ), Spinner: component( 'Spinner' ) },
		editor: { PluginDocumentSettingPanel: component( 'Panel' ) },
		apiFetch: ( options ) => {
			requests.push( options.path );
			return Promise.resolve( { translations: [] } );
		},
		i18n: { __: ( text ) => text, sprintf: ( text ) => text },
		plugins: {
			registerPlugin: ( name, settings ) => {
				panel = settings.render;
			},
		},
	};

	delete require.cache[ require.resolve( script ) ];
	require( script );

	const shown = { hidden: false, buttons: [], disabled: [], notices: [], links: [], requests };
	const tree = panel();
	if ( tree === null ) {
		shown.hidden = true;
		return shown;
	}
	( function collect( node ) {
		if ( ! node || typeof node !== 'object' ) {
			return;
		}
		const text = node.children.filter( ( child ) => typeof child === 'string' ).join( '' );
		if ( node.type === 'Button' ) {
			shown.buttons.push( text );
			if ( node.props.disabled ) {
				shown.disabled.push( text );
			}
		}
		if ( node.type === 'Notice' ) {
			shown.notices.push( text );
		}
		if ( node.type === 'a' ) {
			shown.links.push( node.props.href );
		}
		node.children.forEach( collect );
	} )( tree );
	return shown;
}

const tests = {
	'a saved page can be translated again, one language or all'() {
		const shown = render();

		assert.deepEqual( shown.buttons, [ 'Re-translate All', 'Re-translate', 'Re-translate' ] );
		assert.deepEqual( shown.disabled, [] );
		assert.deepEqual( shown.notices, [] );
	},

	'unsaved changes are saved first: the server translates the saved version'() {
		const shown = render( { dirty: true } );

		assert.deepEqual( shown.disabled, [ 'Re-translate All', 'Re-translate', 'Re-translate' ] );
		assert.deepEqual( shown.notices, [ 'Save your changes first. The translation is made from the saved version.' ] );
	},

	'the buttons wait while the page is being saved'() {
		const shown = render( { saving: true } );

		assert.equal( shown.disabled.length, 3 );
		assert.deepEqual( shown.notices, [] );
	},

	'the panel is hidden until the page has translations'() {
		assert.equal( render( { list: null } ).hidden, true, 'before the server has answered' );
		assert.equal( render( { list: [] } ).hidden, true, 'a page without translations, or a translation' );
	},

	'the translations are asked from the plugin, not read from Polylang'() {
		assert.deepEqual( render().requests, [ '/pll-retranslate/v1/translations?source_post_id=10' ] );
	},

	'the edit link is the one WordPress gives, also when WordPress is in a subfolder'() {
		assert.deepEqual( render().links, translations.map( ( translation ) => translation.edit_url ) );
	},
};

let failed = 0;
for ( const [ name, test ] of Object.entries( tests ) ) {
	try {
		test();
		console.log( `  ok   panel: ${ name }` );
	} catch ( error ) {
		failed++;
		console.log( `  FAIL panel: ${ name }\n       ${ error.message.split( '\n' ).join( '\n       ' ) }` );
	}
}
console.log( `\n${ Object.keys( tests ).length - failed } passed, ${ failed } failed` );
process.exit( failed > 0 ? 1 : 0 );
