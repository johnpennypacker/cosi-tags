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
	$ids   = cosi_tags_get_ids();
	$defer = cosi_tags_get_defer();

	if ( empty( $ids ) ) {
		return;
	}

	// Build one init call per container so multiple IDs all load.
	$init_calls = '';
	foreach ( $ids as $id ) {
		$init_calls .= ' initGTM( window, document, "script", "dataLayer", "' . esc_js( $id ) . '" );' . "\n";
	}

	echo '<!-- Così Tags -->
<script>
	// this is the guts of the default anonymous function from the Googz.
	function initGTM( w, d, s, l, i ) {
		w[l] = w[l] || [];
		w[l].push({ "gtm.start": new Date().getTime(), event: "gtm.js" });
		var f = d.getElementsByTagName(s)[0],
			j = d.createElement(s),
			dl = l != "dataLayer" ? "&l=" + l : "";
		j.defer = true;
		j.src = "https://www.googletagmanager.com/gtm.js?id=" + i + dl;
		f.parentNode.insertBefore( j, f );
	}
';

	$output = "\n%s"; // default value calls initGTM immediately.
	if ( $defer ) {
		/**
		 * Whether a visitor who has interacted on an earlier page gets GTM as soon as
		 * the page is loaded and idle, instead of waiting for a new interaction.
		 * Lab tools (Lighthouse, PageSpeed Insights) start with empty storage and never
		 * interact, so they always see the deferred behaviour.
		 *
		 * @param bool $early Default TRUE.
		 */
		$early = (bool) apply_filters( 'cosi_tags_engaged_early_load', TRUE );

		// URL parameters that load GTM as soon as the page has loaded (campaign tags, ad click IDs, testing switches).
		// JSON_HEX_* keeps the list safe inside a <script>; %% because the template goes through sprintf().
		$load_params_json = str_replace( '%', '%%', wp_json_encode( cosi_tags_get_load_params(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) );

		// Note: this template goes through sprintf(), so it must not contain a percent sign.
		$output = '
// based on code from Monmouth, it works great.
window.addEventListener("loadTracking", function(event) {%s}, false);

const loadTracking = new Event( "loadTracking" );
const triggerEvents = [
	"keydown", "mousedown", "mousemove", "touchmove", "touchstart", "touchend", "wheel", "visibilitychange"
];
let trackingLoaded = false;

// load tracking exactly once, however many triggers fire
function loadTrackingNow() {
	if ( trackingLoaded ) {
		return;
	}
	trackingLoaded = true;
	// remove listeners for future loadTracking events
	triggerEvents.forEach( event => document.removeEventListener( event, triggerTrackingScriptLoad, false ) );
	// fire loadTracking event
	window.dispatchEvent( loadTracking );
}

function triggerTrackingScriptLoad() {
	loadTrackingNow();
}

// Parse the query string from the URL
const trackingURLParams = new URLSearchParams( window.location.search );

// by default, tracking waits for the first interaction
triggerEvents.forEach( event => document.addEventListener( event, triggerTrackingScriptLoad, {
	passive: true
}));

// ...but loads once the page is loaded and idle for a returning visitor or a URL with a listed parameter
{
	// someone who interacted on an earlier page gets tracking once this page is loaded and idle
	const rememberEngagement = ' . ( $early ? 'true' : 'false' ) . ';
	let engagedVisitor = false;
	if ( rememberEngagement ) {
		try {
			engagedVisitor = "1" === localStorage.getItem( "cosiTagsEngaged" );
		} catch ( e ) {}
		if ( ! engagedVisitor ) {
			// the first real interaction marks this browser as a person, for its later pages
			const markEngaged = function() {
				try {
					localStorage.setItem( "cosiTagsEngaged", "1" );
				} catch ( e ) {}
				triggerEvents.forEach( event => document.removeEventListener( event, markEngaged, false ) );
			};
			triggerEvents.forEach( event => document.addEventListener( event, markEngaged, {
				passive: true
			}));
		}
	}

	// a listed URL parameter (campaign tag, ad click ID, testing switch) gets tracking once this page
	// is loaded and idle, so campaign details are recorded before the visitor moves on and they
	// leave the URL (this does not mark the visitor engaged)
	const loadParams = ' . $load_params_json . ';
	let paramVisit = false;
	trackingURLParams.forEach( function( value, key ) {
		key = key.toLowerCase();
		loadParams.forEach( function( param ) {
			if ( "*" === param.slice( -1 ) ? 0 === key.indexOf( param.slice( 0, -1 ) ) : key === param ) {
				paramVisit = true;
			}
		});
	});

	if ( engagedVisitor || paramVisit ) {
		// Safari has no requestIdleCallback: load right after the load event there
		const whenIdle = window.requestIdleCallback || function( callback ) {
			return setTimeout( callback, 1 );
		};
		const loadWhenIdle = function() {
			whenIdle( loadTrackingNow, { timeout: 2000 } );
		};
		if ( "complete" === document.readyState ) {
			loadWhenIdle();
		} else {
			window.addEventListener( "load", loadWhenIdle );
		}
	}
}
		';
	}
	echo sprintf( $output, $init_calls ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each interpolated ID was already run through esc_js() when $init_calls was built above.

	echo '</script>
<!-- End Così Tags -->
';

}
add_action( 'wp_head', 'cosi_tags_head', 0 );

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

