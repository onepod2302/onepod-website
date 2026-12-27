<?php
/**
 * Theme updates from GitHub releases, plus one-time content migrations.
 *
 * When a new release is published on GitHub (tag "v1.2.0" with an attached
 * amir-pinto.zip), WordPress shows "update available" for this theme in
 * Dashboard → Updates, and updates it with one click.
 *
 * @package amir-pinto
 */

defined( 'ABSPATH' ) || exit;

// "owner/repo" on GitHub. Empty = update checks are off.
const AMIR_THEME_REPO = '';

/**
 * Latest GitHub release, cached for 6 hours.
 *
 * @return array|null { version, package, url }
 */
function amir_theme_latest_release( $force = false ) {
	if ( '' === AMIR_THEME_REPO ) {
		return null;
	}
	$cached = get_site_transient( 'amir_theme_release' );
	if ( ! $force && is_array( $cached ) ) {
		return $cached ?: null;
	}
	$res     = wp_remote_get(
		'https://api.github.com/repos/' . AMIR_THEME_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	$release = array();
	if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
			if ( 'amir-pinto.zip' === ( $asset['name'] ?? '' ) ) {
				$release = array(
					'version' => ltrim( (string) $data['tag_name'], 'vV' ),
					'package' => $asset['browser_download_url'],
					'url'     => $data['html_url'],
				);
			}
		}
	}
	// Cache failures too (as an empty array), but for a shorter time.
	set_site_transient( 'amir_theme_release', $release, $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $release ?: null;
}

add_filter(
	'pre_set_site_transient_update_themes',
	function ( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$slug    = get_template();
		$release = amir_theme_latest_release();
		$current = wp_get_theme( $slug )->get( 'Version' );
		if ( $release && version_compare( $release['version'], $current, '>' ) ) {
			$transient->response[ $slug ] = array(
				'theme'       => $slug,
				'new_version' => $release['version'],
				'url'         => $release['url'],
				'package'     => $release['package'],
			);
		} else {
			unset( $transient->response[ $slug ] );
			$transient->no_update[ $slug ] = array(
				'theme'       => $slug,
				'new_version' => $current,
				'url'         => '',
				'package'     => '',
			);
		}
		return $transient;
	}
);

// "Check again" on Dashboard → Updates also refreshes the GitHub check.
add_action(
	'load-update-core.php',
	function () {
		if ( isset( $_GET['force-check'] ) ) {
			delete_site_transient( 'amir_theme_release' );
		}
	}
);

/**
 * One-time content migrations.
 *
 * Page structure lives in page content, which a theme update does not touch.
 * When a release must change existing pages, add a function to the list below
 * with the next number; it runs once, right after the update.
 *
 * @return array<int, callable>
 */
function amir_theme_migrations() {
	return array(
		// 1.0.1: hero buttons on the home page — details first, then "להזמנות".
		1 => function () {
			$id = (int) get_option( 'page_on_front' );
			$p  = $id ? get_post( $id ) : null;
			if ( ! $p ) {
				return;
			}
			$re = '#(<!-- wp:button -->\s*<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="([^"]*)">)להזמנת הרצאה(</a></div>\s*<!-- /wp:button -->)(\s*)(<!-- wp:button \{"className":"is-style-outline"\} -->\s*<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="[^"]*">)הרצאות ותוכניות ליווי(</a></div>\s*<!-- /wp:button -->)#u';
			$new = preg_replace( $re, '$5פירוט על הרצאות ותוכניות ליווי$6$4$1להזמנות$3', $p->post_content, 1, $count );
			if ( $count ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $new ) ) );
			}
		},
		// 1.0.2: the button in the orange section at the bottom of the home page → "להזמנות".
		2 => function () {
			$id = (int) get_option( 'page_on_front' );
			$p  = $id ? get_post( $id ) : null;
			if ( ! $p ) {
				return;
			}
			$re  = '#(<div class="wp-block-group[^"]*\bfinal-cta\b[^"]*".*?<a class="wp-block-button__link wp-element-button" href="[^"]*">)להזמנת הרצאה(</a>)#su';
			$new = preg_replace( $re, '$1להזמנות$2', $p->post_content, 1, $count );
			if ( $count ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $new ) ) );
			}
		},
	);
}

add_action(
	'admin_init',
	function () {
		$done = (int) get_option( 'amir_theme_migration', 0 );
		foreach ( amir_theme_migrations() as $n => $fn ) {
			if ( $n > $done ) {
				call_user_func( $fn );
				update_option( 'amir_theme_migration', $n );
				$done = $n;
			}
		}
	}
);

/**
 * Helper for migrations: find a page created by the import by its slug.
 */
function amir_theme_page( $slug ) {
	return get_page_by_path( $slug, OBJECT, 'page' );
}
