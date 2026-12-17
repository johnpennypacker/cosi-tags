<?php
/**
 * Description: Create the per-site admin settings screen
 */

// Block direct requests
if ( ! defined( 'ABSPATH' ) ) {
	die( '-1' );
}

/**
 * Add the settings page to the settings menu.
 * @see https://developer.wordpress.org/reference/functions/add_options_page/
 */
function cosi_tags_settings_menu_item() {
	add_options_page(
		__( 'Così Tags', 'cosi-tags' ), // page title
		__( 'Così Tags', 'cosi-tags' ), // menu title
		'manage_options', // capability
		'cosi-tags-settings', // menu slug
		'cosi_tags_settings_page' // callback
	);
}
add_action( 'admin_menu', 'cosi_tags_settings_menu_item' );


/**
 * Add a "Settings" link to this plugin's row on the (per-site) Plugins screen.
 *
 * @param string[] $links
 * @return string[]
 */
function cosi_tags_plugin_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=cosi-tags-settings' ) ) . '">' . __( 'Settings', 'cosi-tags' ) . '</a>';
	array_push( $links, $settings_link );
	return $links;
}


/**
 * Register the settings with WordPress.
 *
 * Standalone (non-multisite) installs save through the Settings API / options.php.
 * On multisite the per-site form is saved by hand (see cosi_tags_settings_page) so it
 * can delete the site options when a site stops overriding the network.
 */
function cosi_tags_settings_init() {
	register_setting(
		'cosi_tags_settings', // option group
		'cosi_tags_id', // option name
		array(
			'sanitize_callback' => 'cosi_tags_sanitize_ids',
			'show_in_rest' => TRUE,
			'type' => 'string'
		)
	);
	register_setting(
		'cosi_tags_settings', // option group
		'cosi_tags_defer', // option name
		array(
			'sanitize_callback' => 'cosi_tags_sanitize_checkbox',
			'show_in_rest' => TRUE,
			'type' => 'boolean',
			'default' => FALSE
		)
	);

	register_setting(
		'cosi_tags_settings', // option group
		'cosi_tags_load_params', // option name
		array(
			'sanitize_callback' => 'cosi_tags_sanitize_load_params',
			'show_in_rest' => FALSE,
			'type' => 'string'
			// no default: a missing option means "use the built-in list"
		)
	);

	add_settings_section(
		'cosi_tags_settings_section', // section id
		'', // title (none — the page <h1> is enough)
		'__return_false', // no intro callback
		'cosi_tags_settings' // page slug (matches do_settings_sections)
	);

	add_settings_field(
		'cosi_tags_id', // field id
		'Container ID', // label (rendered in the <th>)
		'cosi_tags_field_id', // render callback
		'cosi_tags_settings', // page slug
		'cosi_tags_settings_section', // section id
		array( 'label_for' => 'cosi-tags-id' )
	);

	add_settings_field(
		'cosi_tags_defer', // field id
		'Defer loading', // label (rendered in the <th>)
		'cosi_tags_field_defer', // render callback
		'cosi_tags_settings', // page slug
		'cosi_tags_settings_section' // section id
	);

	add_settings_field(
		'cosi_tags_load_params', // field id
		'Load on arrival', // label (rendered in the <th>)
		'cosi_tags_field_load_params', // render callback
		'cosi_tags_settings', // page slug
		'cosi_tags_settings_section', // section id
		array(
			'label_for' => 'cosi-tags-load-params',
			// only relevant while loading is deferred; admin.js shows and hides it with the checkbox
			'class'     => cosi_tags_load_params_row_class( get_option( 'cosi_tags_defer', FALSE ) ),
		)
	);
}
add_action( 'admin_init', 'cosi_tags_settings_init' );


/**
 * Keep a list equal to the built-in one out of the database, so sites that never
 * customized it pick up future changes to the built-in list. Runs after options.php
 * (or any other code) writes the option.
 *
 * @param mixed $old_value Unused.
 * @param mixed $value
 */
function cosi_tags_forget_default_load_params( $old_value, $value = NULL ) {
	// add_option_{$option} passes ( $option, $value ); update_option_{$option} passes ( $old_value, $value, $option )
	if ( cosi_tags_is_default_load_params( cosi_tags_parse_load_params( $value ) ) ) {
		delete_option( 'cosi_tags_load_params' );
	}
}
add_action( 'add_option_cosi_tags_load_params', 'cosi_tags_forget_default_load_params', 10, 2 );
add_action( 'update_option_cosi_tags_load_params', 'cosi_tags_forget_default_load_params', 10, 2 );


/**
 * Sanitize a checkbox value into a boolean.
 *
 * @param string $value
 * @return bool
 */
function cosi_tags_sanitize_checkbox( $value ) {
	return ! empty( $value );
}


/**
 * Sanitize a comma-separated list of GTM Container IDs.
 *
 * Splits on commas, trims, upper-cases, validates each against the GTM-XXXX
 * shape, drops anything invalid or duplicated, and returns a normalized,
 * comma-separated string.
 *
 * @param string $value
 * @return string
 */
function cosi_tags_sanitize_ids( $value ) {
	$ids   = array_map( 'trim', explode( ',', (string) $value ) );
	$valid = array();
	foreach ( $ids as $id ) {
		$id = strtoupper( $id );
		if ( preg_match( '/^GTM-[A-Z0-9]+$/', $id ) && ! in_array( $id, $valid, TRUE ) ) {
			$valid[] = $id;
		}
	}
	return implode( ', ', $valid );
}


/**
 * The CSS class for the "Load on arrival" table row: hidden while loading isn't deferred.
 * The textarea still submits while hidden, so unchecking Defer loading keeps the list.
 *
 * @param bool $defer Whether Defer loading is on.
 * @return string
 */
function cosi_tags_load_params_row_class( $defer ) {
	return 'cosi-tags-load-params-row' . ( $defer ? '' : ' hidden' );
}


/**
 * Sanitize the "Load on arrival" list into one clean parameter name per line.
 *
 * @param string $value
 * @return string
 */
function cosi_tags_sanitize_load_params( $value ) {
	return implode( "\n", cosi_tags_parse_load_params( $value ) );
}


/**
 * Print the "Load on arrival" textarea, shared by the site, network and override screens.
 *
 * @param string[] $params The list to show.
 * @param string   $note   Extra HTML for the end of the description (already escaped).
 */
function cosi_tags_load_params_textarea( $params, $note = '' ) {
	$defaults = implode( "\n", cosi_tags_default_load_params() );
	?>
	<textarea class="regular-text code" rows="8" aria-describedby="cosi-tags-load-params-desc" name="cosi_tags_load_params" id="cosi-tags-load-params" spellcheck="false" autocapitalize="off"><?php echo esc_textarea( implode( "\n", $params ) ); ?></textarea>
	<p><button type="button" class="button-link" id="cosi-tags-load-params-reset" data-defaults="<?php echo esc_attr( $defaults ); ?>" hidden>Restore the built-in list</button></p>
	<p class="description" id="cosi-tags-load-params-desc">When loading is deferred, a page whose address includes one of these URL parameters loads Google Tag Manager as soon as the page has loaded, without waiting for an interaction. The end result is that campaign tags and ad click IDs are recorded more accurately. Enter one parameter per line; you can use * as a wild card match at the end of a name. Tip: leave out common WordPress parameters like <strong>s</strong> or <strong>page</strong>. Empty the box and save to turn this off.<?php echo $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- callers pass escaped HTML. ?></p>
	<?php
}


/**
 * A short, read-only rendering of a list, for "Network default" notes and the locked view.
 *
 * @param string|false|null $stored The raw option value.
 * @return string Escaped HTML.
 */
function cosi_tags_load_params_summary( $stored ) {
	if ( NULL === $stored || FALSE === $stored ) {
		return 'the built-in list';
	}
	$params = cosi_tags_parse_load_params( $stored );
	return $params ? '<code>' . esc_html( implode( ', ', $params ) ) . '</code>' : 'none (off)';
}


/**
 * Enqueue the settings screen script and styles.
 */
function cosi_tags_enqueue_admin_assets() {
	wp_enqueue_script( 'cosi_tags_admin', COSITAGS_URL . 'assets/admin.js',  [], COSITAGS_VERSION, TRUE );
	wp_enqueue_style(  'cosi_tags_admin', COSITAGS_URL . 'assets/admin.css', [], COSITAGS_VERSION );
}


/**
 * Render the Container ID field (Settings API callback, standalone installs).
 */
function cosi_tags_field_id() {
	?>
	<input type="text" class="regular-text" aria-describedby="cosi-tags-id-desc" name="cosi_tags_id" id="cosi-tags-id" value="<?php echo esc_attr( get_option( 'cosi_tags_id', '' ) ); ?>">
	<p class="description" id="cosi-tags-id-desc">Enter your Google Tag Manager Container ID. It should look like GTM-Z3V1L. Separate multiple IDs with commas.</p>
	<?php
}


/**
 * Render the Defer loading field (Settings API callback, standalone installs).
 */
function cosi_tags_field_defer() {
	?>
	<label for="cosi-tags-defer">
		<input type="checkbox" aria-describedby="cosi-tags-defer-desc" name="cosi_tags_defer" id="cosi-tags-defer" value="1" <?php checked( get_option( 'cosi_tags_defer', FALSE ) ); ?>>
		Load Google Tag Manager after the user interacts with the page.
	</label>
	<p class="description" id="cosi-tags-defer-desc">Improves page speed by waiting to load GTM until after the visitor interacts with the page. This allows the page to load first, but your pageview and session counts may drop as a result, this setting filters out bounces and bots. Visitors who have interacted on an earlier page get it as soon as each later page has loaded.</p>
	<?php
}


/**
 * Render the Load on arrival field (Settings API callback, standalone installs).
 */
function cosi_tags_field_load_params() {
	cosi_tags_load_params_textarea( cosi_tags_load_params_from_option( get_option( 'cosi_tags_load_params', NULL ) ) );
}


/**
 * Render the settings page.
 *
 * Three shapes:
 *   - standalone install      → plain Container ID + Defer fields
 *   - multisite, can override → one override toggle that activates the fields
 *   - multisite, locked       → read-only view of the enforced network values
 */
function cosi_tags_settings_page() {

	if ( ! current_user_can( 'manage_options' ) ) {
		echo '<div id="setting-message-denied" class="updated settings-error notice is-dismissible">
<p><strong>You do not have permission to use this form.</strong></p>
<button type="button" class="notice-dismiss"><span class="screen-reader-text">Dismiss this notice.</span></button></div>';
		return;
	}

	if ( is_multisite() ) {
		cosi_tags_settings_page_network_member();
		return;
	}

	cosi_tags_settings_page_standalone();
}


/**
 * Per-site settings on a standalone (non-multisite) install: just the fields.
 */
function cosi_tags_settings_page_standalone() {
	cosi_tags_enqueue_admin_assets();
?>
<div class="wrap">
<h1>Così Tags settings</h1>

<form method="post" action="options.php">
	<?php settings_fields( 'cosi_tags_settings' ); ?>
	<?php do_settings_sections( 'cosi_tags_settings' ); ?>
	<?php submit_button( 'Save Settings' ); ?>
</form>

</div>
<?php
}


/**
 * Per-site settings for a site that belongs to a network.
 */
function cosi_tags_settings_page_network_member() {

	// When the network forbids overrides, this page is read-only.
	if ( get_site_option( 'cosi_tags_prevent_overrides', FALSE ) ) {
		cosi_tags_settings_page_locked();
		return;
	}

	// Handle our own save so we can delete the site options when not overriding.
	if ( isset( $_POST['cosi_tags_settings_submit'] ) ) {
		check_admin_referer( 'cosi_tags_site_settings' );
		if ( ! empty( $_POST['cosi_tags_override'] ) ) {
			update_option( 'cosi_tags_override', TRUE );
			update_option( 'cosi_tags_id', cosi_tags_sanitize_ids( isset( $_POST['cosi_tags_id'] ) ? wp_unslash( $_POST['cosi_tags_id'] ) : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cosi_tags_sanitize_ids() validates each ID against the GTM-XXXX pattern.
			update_option( 'cosi_tags_defer', cosi_tags_sanitize_checkbox( isset( $_POST['cosi_tags_defer'] ) ? wp_unslash( $_POST['cosi_tags_defer'] ) : FALSE ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cosi_tags_sanitize_checkbox() casts the value to a boolean.
			cosi_tags_save_load_params( isset( $_POST['cosi_tags_load_params'] ) ? wp_unslash( $_POST['cosi_tags_load_params'] ) : '', 'site' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cosi_tags_parse_load_params() keeps only letters, digits, _ - . and a trailing *.
		} else {
			// Stop overriding: fall back to the network by removing the site values.
			delete_option( 'cosi_tags_override' );
			delete_option( 'cosi_tags_id' );
			delete_option( 'cosi_tags_defer' );
			delete_option( 'cosi_tags_load_params' );
		}
		echo '<div id="setting-message" class="updated notice is-dismissible"><p><strong>Settings saved.</strong></p></div>';
	}

	$overriding = get_option( 'cosi_tags_override', FALSE );
	$net_id     = get_site_option( 'cosi_tags_id', '' );
	$net_defer  = get_site_option( 'cosi_tags_defer', FALSE );

	cosi_tags_enqueue_admin_assets();

?>
<div class="wrap">
<h1>Così Tags settings</h1>

<form method="post" action="">
	<?php wp_nonce_field( 'cosi_tags_site_settings' ); ?>

	<p>
		<label for="cosi-tags-override">
			<input type="checkbox" id="cosi-tags-override" name="cosi_tags_override" value="1" <?php checked( $overriding ); ?>>
			Override the network Così Tags settings for this site.
		</label>
	</p>

	<fieldset id="cosi-tags-fields"<?php disabled( ! $overriding ); ?>>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="cosi-tags-id">Container ID</label></th>
				<td>
					<input type="text" class="regular-text" aria-describedby="cosi-tags-id-desc" name="cosi_tags_id" id="cosi-tags-id" value="<?php echo esc_attr( get_option( 'cosi_tags_id', '' ) ); ?>">
					<p class="description" id="cosi-tags-id-desc">Enter your Google Tag Manager Container ID. It should look like GTM-Z3V1L. Separate multiple IDs with commas.<br>Network default: <code><?php echo esc_html( $net_id ?: '(not set)' ); ?></code></p>
				</td>
			</tr>
			<tr>
				<th scope="row">Defer loading</th>
				<td>
					<label for="cosi-tags-defer">
						<input type="checkbox" aria-describedby="cosi-tags-defer-desc" name="cosi_tags_defer" id="cosi-tags-defer" value="1" <?php checked( get_option( 'cosi_tags_defer', FALSE ) ); ?>>
						Load Google Tag Manager after the user interacts with the page.
					</label>
					<p class="description" id="cosi-tags-defer-desc">Improves page speed by filtering out bots and bounce traffic — your pageview and session counts may drop as a result. Visitors who have interacted on an earlier page get it as soon as each later page has loaded.<br>Network default: <code><?php echo $net_defer ? 'On' : 'Off'; ?></code></p>
				</td>
			</tr>
			<tr class="<?php echo esc_attr( cosi_tags_load_params_row_class( get_option( 'cosi_tags_defer', FALSE ) ) ); ?>">
				<th scope="row"><label for="cosi-tags-load-params">Load on arrival</label></th>
				<td>
					<?php cosi_tags_load_params_textarea( cosi_tags_load_params_from_option( get_option( 'cosi_tags_load_params', NULL ) ), '<br>Network default: ' . cosi_tags_load_params_summary( get_site_option( 'cosi_tags_load_params', NULL ) ) ); ?>
				</td>
			</tr>
		</table>
	</fieldset>

	<input type="hidden" name="cosi_tags_settings_submit" value="1">
	<?php submit_button( 'Save Settings' ); ?>
</form>

</div>
<?php
}


/**
 * Read-only per-site view when the network has locked the settings.
 */
function cosi_tags_settings_page_locked() {
?>
<div class="wrap">
<h1>Così Tags settings</h1>

<div class="notice notice-info inline">
	<p>These settings are managed by your network administrator and can't be changed here.</p>
</div>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row">Container ID</th>
		<td><code><?php echo esc_html( get_site_option( 'cosi_tags_id', '' ) ?: '(not set)' ); ?></code></td>
	</tr>
	<tr>
		<th scope="row">Defer loading</th>
		<td><?php echo get_site_option( 'cosi_tags_defer', FALSE ) ? 'On' : 'Off'; ?></td>
	</tr>
	<?php if ( get_site_option( 'cosi_tags_defer', FALSE ) ) : ?>
	<tr>
		<th scope="row">Load on arrival</th>
		<td><?php echo cosi_tags_load_params_summary( get_site_option( 'cosi_tags_load_params', NULL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cosi_tags_load_params_summary() escapes the list. ?></td>
	</tr>
	<?php endif; ?>
</table>

</div>
<?php
}
