/**
 * Editor script for the Product Filters block. Plain JavaScript on WordPress's own block editor globals (wp.blocks,
 * wp.element, wp.serverSideRender): nothing is bundled and no build step is needed. The block renders on the server.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var Notice = wp.components.Notice;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'maze-product-filters/filters', {
		edit: function ( props ) {
			var preset = props.attributes.preset || '';
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Preset', 'maze-product-filters' ) },
						el( TextControl, {
							label: __( 'Preset (optional)', 'maze-product-filters' ),
							help: __( 'Leave empty to show the preset placed on each page. Or enter a preset’s slug from Product Filters › Presets.', 'maze-product-filters' ),
							value: preset,
							onChange: function ( value ) {
								props.setAttributes( { preset: value.trim() } );
							},
						} )
					)
				),
				el(
					Notice,
					{ status: 'info', isDismissible: false },
					__( 'Product filters show on shop, category, tag, brand and attribute pages and on product search results. The preview below is how the block looks outside those pages.', 'maze-product-filters' )
				),
				el( ServerSideRender, { block: 'maze-product-filters/filters', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
