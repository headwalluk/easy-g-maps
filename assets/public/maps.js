/**
 * Easy G Maps - front-end map rendering.
 *
 * Reads the map config from each .egm-map container's data-egm-map attribute,
 * resolves marker positions (lat/lng, Google Place ID, or address), and builds
 * the map. Google Maps calls window.egmInitMaps once its API has loaded; a
 * MutationObserver also picks up maps added after load (AJAX, block editor).
 * Each container is sized from config.size, as soon as this script runs.
 */
(function () {
	'use strict';

	function getString( key, fallback ) {
		var strings = ( window.egmMaps && window.egmMaps.i18n ) || {};
		return strings[ key ] || fallback;
	}

	function parseConfig( container ) {
		var config = null;
		try {
			config = JSON.parse( container.getAttribute( 'data-egm-map' ) || '{}' );
		} catch ( error ) {
			console.error( 'Easy G Maps: unreadable data-egm-map config.', error );
			container.textContent = getString( 'configError', 'This map could not be displayed.' );
		}
		return config;
	}

	function applySize( container, config ) {
		var size = ( config && config.size ) || {};
		if ( size.height ) {
			container.style.height = size.height;
		}
		if ( size.width ) {
			container.style.width = size.width;
		}
	}

	function escapeHtml( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text;
		return div.innerHTML;
	}

	function geocode( geocoder, request ) {
		return new Promise( function ( resolve ) {
			geocoder.geocode( request, function ( results, status ) {
				resolve( ( 'OK' === status && results && results[0] ) ? results[0].geometry.location : null );
			} );
		} );
	}

	function placeLocation( service, placeId ) {
		return new Promise( function ( resolve ) {
			service.getDetails( { placeId: placeId, fields: [ 'geometry' ] }, function ( place, status ) {
				var ok = google.maps.places && status === google.maps.places.PlacesServiceStatus.OK;
				resolve( ( ok && place && place.geometry ) ? place.geometry.location : null );
			} );
		} );
	}

	function resolvePosition( marker, geocoder, service ) {
		if ( 'number' === typeof marker.lat && 'number' === typeof marker.lng ) {
			return Promise.resolve( new google.maps.LatLng( marker.lat, marker.lng ) );
		}
		if ( marker.placeId && service ) {
			return placeLocation( service, marker.placeId );
		}
		if ( marker.address ) {
			return geocode( geocoder, { address: marker.address } );
		}
		return Promise.resolve( null );
	}

	function buildInfoContent( marker ) {
		var html = '<div class="egm-info">';
		if ( marker.title ) {
			html += '<strong>' + escapeHtml( marker.title ) + '</strong>';
		}
		if ( marker.text ) {
			html += '<span>' + escapeHtml( marker.text ) + '</span>';
		}
		html += '</div>';
		return html;
	}

	function buildMap( container ) {
		if ( container.dataset.egmInit ) {
			return;
		}
		container.dataset.egmInit = '1';

		var config = parseConfig( container );
		if ( ! config ) {
			return;
		}
		applySize( container, config );

		var options = config.options || {};
		var markers = Array.isArray( config.markers ) ? config.markers : [];

		var geocoder = new google.maps.Geocoder();
		var service = google.maps.places
			? new google.maps.places.PlacesService( document.createElement( 'div' ) )
			: null;

		var lookups = markers.map( function ( marker ) {
			return resolvePosition( marker, geocoder, service ).then( function ( position ) {
				return position ? { marker: marker, position: position } : null;
			} );
		} );

		Promise.all( lookups ).then( function ( resolved ) {
			resolved = resolved.filter( Boolean );

			var center = options.center || null;
			if ( ! center && resolved.length ) {
				center = resolved[0].position;
			}
			if ( ! center ) {
				center = { lat: 0, lng: 0 };
			}

			var map = new google.maps.Map( container, {
				center: center,
				zoom: options.zoom || 14,
				mapTypeId: options.mapTypeId || 'roadmap',
			} );

			var bounds = new google.maps.LatLngBounds();
			var infoWindow = new google.maps.InfoWindow();

			resolved.forEach( function ( item ) {
				var pin = new google.maps.Marker( {
					map: map,
					position: item.position,
					title: item.marker.title || '',
				} );
				bounds.extend( item.position );

				if ( item.marker.title || item.marker.text ) {
					pin.addListener( 'click', function () {
						infoWindow.setContent( buildInfoContent( item.marker ) );
						infoWindow.open( map, pin );
					} );
				}
			} );

			if ( resolved.length > 1 ) {
				map.fitBounds( bounds );
			}
		} );
	}

	function initAll() {
		if ( ! ( window.google && window.google.maps ) ) {
			return;
		}
		var containers = document.querySelectorAll( '.egm-map' );
		for ( var index = 0; index < containers.length; index++ ) {
			buildMap( containers[ index ] );
		}
	}

	function sizeAll() {
		var containers = document.querySelectorAll( '.egm-map:not([data-egm-init])' );
		for ( var index = 0; index < containers.length; index++ ) {
			var config = parseConfig( containers[ index ] );
			if ( config ) {
				applySize( containers[ index ], config );
			}
		}
	}

	function observe() {
		if ( window.egmObserver || ! window.MutationObserver ) {
			return;
		}
		window.egmObserver = new MutationObserver( function () {
			initAll();
		} );
		window.egmObserver.observe( document.body, { childList: true, subtree: true } );
	}

	// Google Maps calls this when the API has loaded.
	window.egmInitMaps = function () {
		initAll();
		observe();
	};

	sizeAll();

	// If the API is already present (e.g. re-enqueued in the editor), init now.
	if ( window.google && window.google.maps ) {
		window.egmInitMaps();
	}
}());
