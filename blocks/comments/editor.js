( function ( blocks, element, blockEditor, components ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var SelectControl = components.SelectControl;

	blocks.registerBlockType( 'conversill/comments', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps( {
				style: {
					padding: '20px',
					border: '1px dashed #8c8f94',
					borderRadius: '6px',
					background: '#f6f7f7',
					color: '#1d2327',
					fontFamily: 'system-ui, -apple-system, sans-serif',
					fontSize: '14px',
				},
			} );

			var summaryParts = [];
			if ( attributes.slug ) {
				summaryParts.push( 'Slug override: ' + attributes.slug );
			} else {
				summaryParts.push( 'Thread mapping: plugin default' );
			}
			summaryParts.push( 'Theme: ' + ( attributes.theme || 'plugin default' ) );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Conversill Settings', initialOpen: true },
						el( TextControl, {
							label: 'Thread Slug Override',
							help: 'Optional. When set, uses specific mapping for this block.',
							value: attributes.slug || '',
							onChange: function ( value ) {
								setAttributes( { slug: value } );
							},
						} ),
						el( SelectControl, {
							label: 'Theme Override',
							value: attributes.theme || '',
							options: [
								{ label: 'Use plugin default', value: '' },
								{ label: 'Auto', value: 'auto' },
								{ label: 'Light', value: 'light' },
								{ label: 'Dark', value: 'dark' },
							],
							onChange: function ( value ) {
								setAttributes( { theme: value } );
							},
						} )
					)
				),
				el(
					'div',
					blockProps,
					el(
						'strong',
						{ style: { display: 'block', marginBottom: '4px' } },
						'Conversill Comments'
					),
					el(
						'span',
						{ style: { color: '#50575e', fontSize: '12px' } },
						'The live comment thread renders on the front end. ' + summaryParts.join( ' · ' )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components
);
