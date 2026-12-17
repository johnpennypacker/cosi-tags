( function() {
	// Multisite: the per-site fields only apply while "Override the network settings" is checked.
	var override = document.getElementById( 'cosi-tags-override' );
	var fields = document.getElementById( 'cosi-tags-fields' );
	if ( override && fields ) {
		var sync = function() {
			fields.disabled = ! override.checked;
		};
		override.addEventListener( 'change', sync );
		sync();
	}

	// "Load on arrival" only matters while loading is deferred, so it follows the Defer loading checkbox.
	// Hidden, the textarea still submits, so turning deferral off and on again keeps the list.
	var defer = document.getElementById( 'cosi-tags-defer' );
	var paramsRow = document.querySelector( '.cosi-tags-load-params-row' );
	if ( defer && paramsRow ) {
		var syncParams = function() {
			paramsRow.classList.toggle( 'hidden', ! defer.checked );
		};
		defer.addEventListener( 'change', syncParams );
		syncParams();
	}

	// "Restore the built-in list" fills the box; saving a list equal to the built-in one
	// stores nothing, so the site keeps getting future changes to the built-in list.
	var reset = document.getElementById( 'cosi-tags-load-params-reset' );
	var params = document.getElementById( 'cosi-tags-load-params' );
	if ( reset && params ) {
		reset.hidden = false;
		reset.addEventListener( 'click', function() {
			params.value = reset.getAttribute( 'data-defaults' );
			params.focus();
		} );
	}
} )();
