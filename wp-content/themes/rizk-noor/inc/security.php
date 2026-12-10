<?php
/**
 * Basic hardening for a store: no XML-RPC, no public user listing, no version leak.
 */

add_filter( 'xmlrpc_enabled', '__return_false' );

// Refuse every XML-RPC request outright (system.listMethods and friends still answer when only the filter is set).
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	exit;
}
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/** Hide the user list from the public REST API (logged-in users who can list users still see it). */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! current_user_can( 'list_users' ) ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

/** Block ?author=1 enumeration. */
add_action( 'template_redirect', function () {
	if ( is_author() || ( isset( $_GET['author'] ) && ! is_admin() ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

/** Generic login error so usernames cannot be probed. */
add_filter( 'login_errors', function () {
	return 'ইউজারনেম বা পাসওয়ার্ড ঠিক নয়।';
} );
