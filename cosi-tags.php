<?php
/*
Plugin Name: Così Tags
Plugin URI: 
Description: A simple Google Tag Manager code inserter
Version: 1.1
Author: John Pennypacker
Author URI: https://pennypacker.net
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: cosi-tags
*/

// Block direct requests
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

define( 'COSITAGS_PATH', plugin_dir_path( __FILE__ ) );
define( 'COSITAGS_URL', plugin_dir_url( __FILE__ ) );
define( 'COSITAGS_VERSION', get_file_data( __FILE__, ['Version'], false )[0] );

// the settings screen
if ( is_admin() ) {
	include( 'inc/settings.php' );
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'cosi_tags_plugin_action_links' );
	// the network-wide settings screen only exists on multisite
	if ( is_multisite() ) {
		include( 'inc/network-settings.php' );
		add_filter( 'network_admin_plugin_action_links_' . plugin_basename( __FILE__ ), 'cosi_tags_network_plugin_action_links' );
	}
}

/**
 * Resolve a stored setting, honoring multisite network defaults and per-site overrides.
 *
 * On a single-site install this is simply get_option(). On multisite a site
 * inherits every network value unless it has opted to override them — and the
 * network admin can forbid overrides entirely.
 */
function cosi_tags_get_option( $key, $default = FALSE ) {
	if ( ! is_multisite() ) {
		return get_option( $key, $default );
	}
	// The network can force its values on every site.
	if ( get_site_option( 'cosi_tags_prevent_overrides', FALSE ) ) {
		return get_site_option( $key, $default );
	}
	// Otherwise the site inherits the network value unless it overrides.
	if ( get_option( 'cosi_tags_override', FALSE ) ) {
		return get_option( $key, $default );
	}
	return get_site_option( $key, $default );
}

/**
 * Get the resolved Container IDs as an array of individual, trimmed IDs.
 * The value is stored as a comma-separated string but may hold several IDs.
 */
function cosi_tags_get_ids() {
	$raw = cosi_tags_get_option( 'cosi_tags_id', FALSE );
	if ( empty( $raw ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ) ) );
}

/**
 * A wrapper to get the resolved Defer loading flag.
 */
function cosi_tags_get_defer() {
	return (bool) cosi_tags_get_option( 'cosi_tags_defer', FALSE );
}

/**
 * The built-in list of URL parameters that make deferred GTM load as soon as the page
 * has loaded: campaign tags and ad click IDs (recorded before the visitor moves on and
 * they leave the URL), plus testing switches. A trailing * matches a prefix.
 *
 * @return string[]
 */
function cosi_tags_default_load_params() {
	return array(
		'utm_*',     // campaign tags
		'gclid',     // Google Ads
		'gbraid',    // Google Ads (iOS app to web)
		'wbraid',    // Google Ads (web to app)
		'msclkid',   // Microsoft Ads
		'fbclid',    // Meta
		'ttclid',    // TikTok
		'li_fat_id', // LinkedIn
		'rdt_cid',   // Reddit
		'_gl',       // Google cross-domain linker
		'gtm_debug', // Google Tag Manager preview mode
		'sgtm',      // legacy testing switch (?sgtm=nodefer)
		'cosi-tags', // testing switch (?cosi-tags=nodefer)
	);
}

/**
 * Turn a stored or submitted list into clean parameter names: one per line (commas
 * and spaces also separate), lower-cased, letters/digits/_/-/. with an optional
 * trailing *, no duplicates. Anything else is dropped.
 *
 * @param string|string[] $value
 * @return string[]
 */
function cosi_tags_parse_load_params( $value ) {
	$items  = is_array( $value ) ? $value : preg_split( '/[\s,]+/', (string) $value );
	$params = array();
	foreach ( $items as $item ) {
		$item = strtolower( trim( (string) $item ) );
		if ( preg_match( '/^[a-z0-9_.\-]+\*?$/', $item ) && ! in_array( $item, $params, TRUE ) ) {
			$params[] = $item;
		}
	}
	return $params;
}

/**
 * Whether a list is the built-in default (order doesn't matter).
 *
 * @param string[] $params
 * @return bool
 */
function cosi_tags_is_default_load_params( $params ) {
	$defaults = cosi_tags_default_load_params();
	sort( $params );
	sort( $defaults );
	return $params === $defaults;
}

/**
 * The list as stored for one scope, for showing in a settings field: the built-in
 * defaults when nothing is stored (so new defaults reach sites that never customized
 * the list), otherwise the saved list, which may be empty.
 *
 * @param string|false|null $stored The raw option value, NULL or FALSE when absent.
 * @return string[]
 */
function cosi_tags_load_params_from_option( $stored ) {
	if ( NULL === $stored || FALSE === $stored ) {
		return cosi_tags_default_load_params();
	}
	return cosi_tags_parse_load_params( $stored );
}

/**
 * The resolved list for the current site, honoring network defaults and overrides.
 *
 * @return string[]
 */
function cosi_tags_get_load_params() {
	$params = cosi_tags_load_params_from_option( cosi_tags_get_option( 'cosi_tags_load_params', NULL ) );
	/**
	 * Adjust the URL parameters that load deferred GTM as soon as the page has loaded.
	 * Return an empty array to turn this off.
	 *
	 * @param string[] $params
	 */
	return cosi_tags_parse_load_params( (array) apply_filters( 'cosi_tags_load_params', $params ) );
}

/**
 * Save a submitted list for one scope. A list equal to the defaults is not stored, so
 * future changes to the defaults still apply; an empty list is stored as "none".
 *
 * @param string $raw    The submitted textarea value.
 * @param string $scope  'site' for this site's option, 'network' for the network option.
 */
function cosi_tags_save_load_params( $raw, $scope = 'site' ) {
	$params = cosi_tags_parse_load_params( $raw );
	$delete = 'network' === $scope ? 'delete_site_option' : 'delete_option';
	$update = 'network' === $scope ? 'update_site_option' : 'update_option';
	if ( cosi_tags_is_default_load_params( $params ) ) {
		$delete( 'cosi_tags_load_params' );
	} else {
		$update( 'cosi_tags_load_params', implode( "\n", $params ) );
	}
}

/**
 * Adds the js version of the GTM code to the <head>.
 * Per GTM's instructions, " Paste this code as high in the <head> of the page as possible"
 * this is a close as you can get.
 */
function cosi_tags_head() {
	$ids = cosi_tags_get_ids();

	if ( empty( $ids ) ) {
		return;
	}

	// One initGTM() call per container, so multiple IDs all load.
	$init_calls = '';
	foreach ( $ids as $id ) {
		$init_calls .= '	initGTM( window, document, "script", "dataLayer", "' . esc_js( $id ) . '" );' . "\n";
	}

	// Everything runs inside one function, so none of its names can clash with the page's own scripts.
	// initGTM() is the body of Google's standard snippet; defer keeps gtm.js from holding up the page.
	$js = '(function() {
function initGTM( w, d, s, l, i ) {
	w[l] = w[l] || [];
	w[l].push( { "gtm.start": new Date().getTime(), event: "gtm.js" } );
	var f = d.getElementsByTagName( s )[0],
		j = d.createElement( s ),
		dl = l != "dataLayer" ? "&l=" + l : "";
	j.defer = true;
	j.src = "https://www.googletagmanager.com/gtm.js?id=" + i + dl;
	f.parentNode.insertBefore( j, f );
}
';
	if ( cosi_tags_get_defer() ) {
		$js .= cosi_tags_deferred_loader( $init_calls );
	} else {
		// Not deferred: load right away, like Google's own snippet.
		$js .= preg_replace( '/^\t/m', '', $init_calls );
	}
	$js .= '})();';

	echo "<!-- Così Tags -->\n<script>\n" . $js . "\n</script>\n<!-- End Così Tags -->\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each ID went through esc_js() and the parameter list through wp_json_encode() with the JSON_HEX_* flags.
}
add_action( 'wp_head', 'cosi_tags_head', 0 );

/**
 * The JavaScript that holds GTM back until a person shows up. The comments live here,
 * in PHP, so the page gets only the code.
 *
 * @param string $init_calls The initGTM() calls, one per container.
 * @return string
 */
function cosi_tags_deferred_loader( $init_calls ) {
	// Interactions that show a person is here; the first one loads the tags.
	$js = '// based on code from Monmouth, it works great.
var triggerEvents = [ "keydown", "mousedown", "mousemove", "touchmove", "touchstart", "touchend", "wheel", "visibilitychange" ];
var tagsLoaded = false;
';

	// Load the tags exactly once, however many triggers fire, then stop listening.
	$js .= 'function loadTags() {
	if ( tagsLoaded ) {
		return;
	}
	tagsLoaded = true;
	triggerEvents.forEach( function( event ) {
		document.removeEventListener( event, loadTags, false );
	} );
' . $init_calls . '}
';

	// By default, the tags wait for the first interaction.
	$js .= 'triggerEvents.forEach( function( event ) {
	document.addEventListener( event, loadTags, { passive: true } );
} );
';

	/**
	 * Whether a visitor who has interacted on an earlier page gets GTM as soon as
	 * the page is loaded and idle, instead of waiting for a new interaction.
	 * Lab tools (Lighthouse, PageSpeed Insights) start with empty storage and never
	 * interact, so they always see the deferred behaviour.
	 *
	 * @param bool $early Default TRUE.
	 */
	$early       = (bool) apply_filters( 'cosi_tags_engaged_early_load', TRUE );
	$load_params = cosi_tags_get_load_params();
	$conditions  = array();

	if ( $early ) {
		// Someone who interacted on an earlier page gets the tags once this page is loaded and idle.
		// Otherwise the first real interaction marks this browser as a person, for its later pages.
		$js .= 'var engaged = false;
try {
	engaged = "1" === localStorage.getItem( "cosiTagsEngaged" );
} catch ( e ) {}
if ( ! engaged ) {
	var markEngaged = function() {
		try {
			localStorage.setItem( "cosiTagsEngaged", "1" );
		} catch ( e ) {}
		triggerEvents.forEach( function( event ) {
			document.removeEventListener( event, markEngaged, false );
		} );
	};
	triggerEvents.forEach( function( event ) {
		document.addEventListener( event, markEngaged, { passive: true } );
	} );
}
';
		$conditions[] = 'engaged';
	}

	if ( $load_params ) {
		// A listed URL parameter (campaign tag, ad click ID, testing switch) gets the tags once this page
		// is loaded and idle, so campaign details are recorded before the visitor moves on and they leave
		// the URL. This doesn't mark the visitor engaged. Names compare without case; a trailing * matches
		// the start of a name. JSON_HEX_* keeps the list safe inside a <script>.
		$js .= 'var loadParams = ' . wp_json_encode( $load_params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';
var listedParam = false;
new URLSearchParams( window.location.search ).forEach( function( value, key ) {
	key = key.toLowerCase();
	loadParams.forEach( function( param ) {
		if ( "*" === param.slice( -1 ) ? 0 === key.indexOf( param.slice( 0, -1 ) ) : key === param ) {
			listedParam = true;
		}
	} );
} );
';
		$conditions[] = 'listedParam';
	}

	if ( $conditions ) {
		// Load once the page is loaded and the browser is idle (at most two seconds later).
		// Safari has no requestIdleCallback, so there it loads right after the load event.
		$js .= 'if ( ' . implode( ' || ', $conditions ) . ' ) {
	var whenIdle = window.requestIdleCallback || function( callback ) {
		return setTimeout( callback, 1 );
	};
	var loadWhenIdle = function() {
		whenIdle( loadTags, { timeout: 2000 } );
	};
	if ( "complete" === document.readyState ) {
		loadWhenIdle();
	} else {
		window.addEventListener( "load", loadWhenIdle );
	}
}
';
	}

	return $js;
}

/**
 * Adds the non-js version of the GTM code to the <body>. 
 */
function cosi_tags_body() {
	$ids = cosi_tags_get_ids();
	if ( empty( $ids ) ) {
		return;
	}
	echo '<!-- Così Tags (noscript) -->';
	foreach ( $ids as $id ) {
		echo '
		<noscript><iframe src="' . esc_url( 'https://www.googletagmanager.com/ns.html?id=' . $id ) . '"
		height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
	}
	echo '
		<!-- End Così Tags (noscript) -->';
}
add_action( 'wp_body_open', 'cosi_tags_body' );

