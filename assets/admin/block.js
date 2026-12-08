/**
 * Easy G Maps - editor block (no build step).
 *
 * A dynamic block: edit() shows sidebar controls plus a live ServerSideRender
 * preview (which reuses the PHP renderer), and save() returns null so the
 * server renders the final output. Strings, defaults and map types come from
 * PHP in window.egmBlock (Admin_Hooks::enqueue_block_editor_assets()).
 */
( function ( blocks, element, blockEditor, components, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var registerBlockType = blocks.registerBlockType;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var RangeControl = components.RangeControl;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var Notice = components.Notice;
	var ServerSideRender = serverSideRender;

	var config = window.egmBlock || {};
	var strings = config.i18n || {};
	var defaults = config.defaults || {};
	var hasKey = !! config.hasKey;

	registerBlockType( 'easy-g-maps/map', {
		apiVersion: 2,
		title: strings.title,
		description: strings.description,
		icon: 'location-alt',
		category: 'embed',
		attributes: {
			mapName: { type: 'string', default: '' },
			address: { type: 'string', default: '' },
			lat: { type: 'string', default: '' },
			lng: { type: 'string', default: '' },
			placeId: { type: 'string', default: '' },
			zoom: { type: 'number', default: defaults.zoom },
			height: { type: 'string', default: defaults.height },
			mapType: { type: 'string', default: defaults.mapType },
			marker: { type: 'boolean', default: true },
			markerTitle: { type: 'string', default: '' },
			markerText: { type: 'string', default: '' }
		},

		edit: function ( props ) {
			var attributes = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var update = {};
					update[ key ] = value;
					props.setAttributes( update );
				};
			};

			var inspector = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: strings.locationPanel, initialOpen: true },
					el( TextControl, {
						label: strings.address,
						value: attributes.address,
						onChange: set( 'address' ),
						help: strings.addressHelp
					} ),
					el( TextControl, { label: strings.latitude, value: attributes.lat, onChange: set( 'lat' ) } ),
					el( TextControl, { label: strings.longitude, value: attributes.lng, onChange: set( 'lng' ) } ),
					el( TextControl, { label: strings.placeId, value: attributes.placeId, onChange: set( 'placeId' ) } )
				),
				el(
					PanelBody,
					{ title: strings.mapPanel, initialOpen: false },
					el( RangeControl, {
						label: strings.zoom,
						value: attributes.zoom,
						min: defaults.zoomMin,
						max: defaults.zoomMax,
						onChange: set( 'zoom' )
					} ),
					el( SelectControl, {
						label: strings.mapType,
						value: attributes.mapType,
						options: config.mapTypes || [],
						onChange: set( 'mapType' )
					} ),
					el( TextControl, {
						label: strings.height,
						value: attributes.height,
						onChange: set( 'height' ),
						help: strings.heightHelp
					} ),
					el( TextControl, {
						label: strings.mapName,
						value: attributes.mapName,
						onChange: set( 'mapName' ),
						help: strings.mapNameHelp
					} )
				),
				el(
					PanelBody,
					{ title: strings.markerPanel, initialOpen: false },
					el( ToggleControl, { label: strings.showMarker, checked: attributes.marker, onChange: set( 'marker' ) } ),
					el( TextControl, { label: strings.markerTitle, value: attributes.markerTitle, onChange: set( 'markerTitle' ) } ),
					el( TextControl, { label: strings.markerText, value: attributes.markerText, onChange: set( 'markerText' ) } )
				)
			);

			var hasLocation = attributes.address || attributes.placeId || ( attributes.lat && attributes.lng );

			var preview;
			if ( ! hasKey ) {
				preview = el( Notice, { status: 'warning', isDismissible: false }, strings.noKey );
			} else if ( ! hasLocation ) {
				preview = el( Notice, { status: 'info', isDismissible: false }, strings.noLocation );
			} else {
				preview = el( ServerSideRender, { block: 'easy-g-maps/map', attributes: attributes } );
			}

			return el( 'div', useBlockProps(), inspector, preview );
		},

		save: function () {
			return null;
		}
	} );
}(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.serverSideRender
) );
