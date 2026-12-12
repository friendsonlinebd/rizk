<?php
/**
 * Theme auto-updates from GitHub Releases.
 *
 * Each tagged release (vX.Y.Z) built by .github/workflows/release.yml has an asset
 * named rizk-noor.zip whose root folder is rizk-noor/. Client sites see it under
 * Dashboard > Updates like any wordpress.org theme.
 *
 * Override the source per site in wp-config.php:
 *   define( 'RIZK_UPDATE_REPO', 'owner/repo' );   // public releases repo
 *   define( 'RIZK_UPDATE_DISABLE', true );        // turn updates off
 */

if ( defined( 'RIZK_UPDATE_DISABLE' ) && RIZK_UPDATE_DISABLE ) {
	return;
}

function rizk_update_release() {
	$cached = get_site_transient( 'rizk_update_release' );
	if ( false !== $cached ) {
		return $cached;
	}
	$repo = defined( 'RIZK_UPDATE_REPO' ) ? RIZK_UPDATE_REPO : 'friendsonlinebd/rizk';
	$res  = wp_remote_get( "https://api.github.com/repos/$repo/releases/latest", array(
		'timeout' => 8,
		'headers' => array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'rizk-noor-updater' ),
	) );
	$out = array();
	if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		foreach ( (array) ( $body['assets'] ?? array() ) as $a ) {
			if ( 'rizk-noor.zip' === ( $a['name'] ?? '' ) ) {
				$out = array(
					'version' => ltrim( (string) $body['tag_name'], 'v' ),
					'package' => $a['browser_download_url'],
					'url'     => $body['html_url'],
				);
			}
		}
	}
	set_site_transient( 'rizk_update_release', $out, $out ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $out;
}

add_filter( 'pre_set_site_transient_update_themes', function ( $transient ) {
	if ( empty( $transient->checked ) ) {
		return $transient;
	}
	$theme = wp_get_theme( 'rizk-noor' );
	$rel   = rizk_update_release();
	if ( $theme->exists() && $rel && version_compare( $rel['version'], $theme->get( 'Version' ), '>' ) ) {
		$transient->response['rizk-noor'] = array(
			'theme'       => 'rizk-noor',
			'new_version' => $rel['version'],
			'url'         => $rel['url'],
			'package'     => $rel['package'],
		);
	}
	return $transient;
} );

/** "Check again" on the Updates screen also refreshes our cache. */
add_action( 'load-update-core.php', function () {
	if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		delete_site_transient( 'rizk_update_release' );
	}
} );
