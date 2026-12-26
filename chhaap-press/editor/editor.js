( function ( wp ) {
	const { createElement: el, Fragment, useState, useEffect } = wp.element;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls, RichText } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl, Button, ColorPalette } = wp.components;
	const { useSelect } = wp.data;
	const { useEntityRecord, useEntityProp } = wp.coreData;
	const { registerPlugin } = wp.plugins;
	const { PluginDocumentSettingPanel, store: editorStore } = wp.editor;
	const { addQueryArgs } = wp.url;
	const { __ } = wp.i18n;
	const settings = window.chhaap;

	const toOptions = ( labels, first ) =>
		( first ? [ { value: '', label: first } ] : [] ).concat(
			Object.entries( labels ).map( ( [ value, label ] ) => ( { value, label } ) )
		);

	const previewUrl = ( title, design, format ) => {
		const chosen = Object.fromEntries( Object.entries( design || {} ).filter( ( [ , value ] ) => value ) );
		return addQueryArgs( settings.preview, { title, format, ...chosen } );
	};

	const useSettled = ( value ) => {
		const [ settled, settle ] = useState( value );
		useEffect( () => {
			const timer = setTimeout( () => settle( value ), 300 );
			return () => clearTimeout( timer );
		}, [ value ] );
		return settled;
	};

	const Preview = ( { url, style } ) =>
		el( 'img', { src: useSettled( url ), alt: '', style: { display: 'block', width: '100%', height: 'auto', ...style } } );

	const usePostPoster = ( { postId, postType }, format ) => {
		const { editedRecord } = useEntityRecord( 'postType', postType || 'post', postId || 0, { enabled: !! postId } );
		const title = editedRecord?.title || __( 'Your post title', 'chhaap-press' );
		return previewUrl( title, editedRecord?.meta?.[ settings.metaKey ], format );
	};

	registerBlockType( 'chhaap/poster', {
		edit( { attributes, setAttributes, context } ) {
			const url = usePostPoster( context, attributes.format );
			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Poster', 'chhaap-press' ) },
						el( SelectControl, {
							label: __( 'Size', 'chhaap-press' ),
							value: attributes.format,
							options: toOptions( settings.formats ),
							onChange: ( format ) => setAttributes( { format } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( ToggleControl, {
							label: __( 'Link to the post', 'chhaap-press' ),
							checked: attributes.linked,
							onChange: ( linked ) => setAttributes( { linked } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( 'figure', useBlockProps(), el( Preview, { url } ) )
			);
		},
	} );

	const SizePreview = ( { context, format } ) =>
		el(
			'li',
			null,
			el( Preview, { url: usePostPoster( context, format ), style: { width: 'auto', height: '180px' } } ),
			el( 'strong', null, settings.formats[ format ] )
		);

	registerBlockType( 'chhaap/formats', {
		edit( { context } ) {
			return el(
				'ul',
				useBlockProps(),
				Object.keys( settings.formats ).map( ( format ) => el( SizePreview, { key: format, context, format } ) )
			);
		},
	} );

	registerBlockType( 'chhaap/press', {
		edit( { attributes, setAttributes } ) {
			return el(
				'section',
				useBlockProps(),
				el(
					'div',
					{ className: 'chhaap-press-desk' },
					el( RichText, {
						tagName: 'h1',
						value: attributes.heading,
						allowedFormats: [],
						onChange: ( heading ) => setAttributes( { heading } ),
						placeholder: __( 'Heading', 'chhaap-press' ),
					} ),
					el( TextControl, {
						label: __( 'First headline to print', 'chhaap-press' ),
						value: attributes.title,
						onChange: ( title ) => setAttributes( { title } ),
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} )
				),
				el( 'div', { className: 'chhaap-press-bed' }, el( Preview, { url: previewUrl( attributes.title, {}, 'portrait' ), style: { width: 'auto' } } ) )
			);
		},
	} );

	const DesignPanel = ( { postType } ) => {
		const [ meta, setMeta ] = useEntityProp( 'postType', postType, 'meta' );
		const postTitle = useSelect( ( select ) => select( editorStore ).getEditedPostAttribute( 'title' ), [] );
		const design = meta?.[ settings.metaKey ] || {};
		const title = design.title || postTitle || __( 'Your post title', 'chhaap-press' );
		const change = ( part ) => setMeta( { ...meta, [ settings.metaKey ]: { ...design, ...part } } );
		const papers = Object.entries( settings.papers );
		const active = settings.papers[ design.paper ];

		return el(
			PluginDocumentSettingPanel,
			{ name: 'chhaap-design', title: __( 'Poster', 'chhaap-press' ), className: 'chhaap-design' },
			el(
				'div',
				{ style: { display: 'grid', gap: '16px' } },
				el( Preview, { url: previewUrl( title, design, 'portrait' ) } ),
				el( Button, { variant: 'secondary', onClick: () => change( { seed: Math.floor( Math.random() * 99999 ) + 1 } ), __next40pxDefaultSize: true }, __( 'Shuffle', 'chhaap-press' ) ),
				el( TextControl, {
					label: __( 'Poster headline', 'chhaap-press' ),
					help: __( 'Leave empty to use the post title.', 'chhaap-press' ),
					value: design.title || '',
					maxLength: 90,
					onChange: ( value ) => change( { title: value } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( SelectControl, {
					label: __( 'Artwork', 'chhaap-press' ),
					value: design.motif || '',
					options: toOptions( settings.motifs, __( 'Match the headline', 'chhaap-press' ) ),
					onChange: ( motif ) => change( { motif } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el( SelectControl, {
					label: __( 'Layout', 'chhaap-press' ),
					value: design.layout || '',
					options: toOptions( settings.layouts, __( 'Automatic', 'chhaap-press' ) ),
					onChange: ( layout ) => change( { layout } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				el(
					'div',
					null,
					el( 'p', { style: { margin: '0 0 8px' } }, __( 'Paper', 'chhaap-press' ) ),
					el( ColorPalette, {
						'aria-label': __( 'Paper', 'chhaap-press' ),
						colors: papers.map( ( [ , stock ] ) => ( { name: stock.label, color: stock.paper } ) ),
						value: active?.paper,
						disableCustomColors: true,
						onChange: ( color ) => change( { paper: papers.find( ( [ , stock ] ) => stock.paper === color )?.[ 0 ] || '' } ),
					} )
				)
			)
		);
	};

	registerPlugin( 'chhaap-design', {
		render() {
			const postType = useSelect( ( select ) => select( editorStore ).getCurrentPostType(), [] );
			return settings.postTypes.includes( postType ) ? el( DesignPanel, { postType } ) : null;
		},
	} );
} )( window.wp );
