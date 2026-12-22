/**
 * Headline and summary suggestions in their own block editor sidebar, opened from the toolbar.
 * A click on a suggestion sets the post title or the excerpt.
 */
( function ( wp, strings ) {
	'use strict';

	const { createElement: el, useState } = wp.element;
	const { Button, Notice, PanelBody, RadioControl } = wp.components;
	const { dispatch, select, subscribe, useDispatch, useSelect } = wp.data;
	const { PluginSidebar, store: editorStore } = wp.editor;

	// A light bulb, drawn like the WordPress icons.
	const icon = el(
		'svg',
		{ xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: 24, height: 24, fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, strokeLinecap: 'round', strokeLinejoin: 'round' },
		el( 'path', { d: 'M12 3.75a5.25 5.25 0 0 0-3 9.56v2.19h6v-2.19a5.25 5.25 0 0 0-3-9.56Z' } ),
		el( 'path', { d: 'M9.5 18.25h5M10.5 20.75h3' } )
	);

	// The post field each kind of suggestion fills.
	const fields = { headlines: 'title', summaries: 'excerpt' };

	// One panel per kind: a button, then the suggestions as a choice. The chosen one is the one in the post.
	function Section( { type, state, suggest } ) {
		const { editPost } = useDispatch( editorStore );
		const current = useSelect( ( s ) => s( editorStore ).getEditedPostAttribute( fields[ type ] ), [ type ] );
		const { list = [], error = '', busy = false } = state[ type ] || {};
		return el(
			PanelBody,
			{ title: strings[ type + 'Title' ] },
			el(
				Button,
				{
					variant: 'secondary',
					__next40pxDefaultSize: true,
					style: { width: '100%', justifyContent: 'center' },
					isBusy: busy,
					disabled: Object.values( state ).some( ( s ) => s.busy ),
					onClick: () => suggest( type ),
				},
				strings[ type ]
			),
			( error || list.length > 0 ) &&
				el(
					'div',
					{ style: { marginTop: '16px' } },
					error
						? el( Notice, { status: 'error', isDismissible: false }, error )
						: el( RadioControl, {
								label: strings[ type + 'Title' ],
								hideLabelFromVision: true,
								help: strings.help,
								selected: current,
								options: list.map( ( text ) => ( { label: text, value: text } ) ),
								onChange: ( text ) => editPost( { [ fields[ type ] ]: text } ),
						  } )
				)
		);
	}

	// Kept above the sidebar, which unmounts its contents when another panel opens.
	function Suggestions() {
		const [ state, setState ] = useState( {} );
		// "Edit original" on a synced pattern switches the editor to the pattern in place.
		const isPost = useSelect( ( s ) => s( editorStore ).getCurrentPostType() === 'post', [] );
		if ( ! isPost ) {
			return null;
		}

		async function suggest( type ) {
			const editor = select( editorStore );
			const yoast = select( 'yoast-seo/editor' );
			const set = ( value ) => setState( ( old ) => ( { ...old, [ type ]: value } ) );
			set( { busy: true } );
			try {
				const list = await wp.apiFetch( {
					path: '/wp-abilities/v1/abilities/zw-koppen/suggest/run',
					method: 'POST',
					data: {
						input: {
							post_id: editor.getCurrentPostId(),
							type,
							title: editor.getEditedPostAttribute( 'title' ) || '',
							content: editor.getEditedPostContent(),
							regions: editor.getEditedPostAttribute( 'regio' ) || [],
							primary: parseInt( yoast?.getPrimaryTaxonomyId( 'regio' ), 10 ) || 0,
						},
					},
				} );
				set( { list } );
			} catch ( error ) {
				set( { error: error.message || strings.error } );
			}
		}

		return el(
			PluginSidebar,
			{
				name: 'zw-koppen',
				title: strings.panel,
				// A header of its own leaves out the star that unpins the light bulb.
				header: strings.pinned ? el( 'h2', { className: 'interface-complementary-area-header__title' }, strings.panel ) : undefined,
			},
			Object.keys( fields ).map( ( type ) => el( Section, { key: type, type, state, suggest } ) )
		);
	}

	wp.plugins.registerPlugin( 'zw-koppen', { icon, render: Suggestions } );

	// With the setting on, the light bulb is pinned again for editors who unpinned it before,
	// now and whenever the saved preferences change.
	if ( strings.pinned ) {
		const item = 'zw-koppen/zw-koppen'; // Plugin name, then sidebar name.
		const pin = () => {
			if ( ! select( 'core/interface' ).isItemPinned( 'core', item ) ) {
				dispatch( 'core/interface' ).pinItem( 'core', item );
			}
		};
		pin();
		subscribe( pin, 'core/preferences' );
	}
} )( window.wp, window.zwKoppen );
