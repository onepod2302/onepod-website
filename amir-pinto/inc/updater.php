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
const AMIR_THEME_REPO = 'onepod2302/onepod-website';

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
		// 1.0.3: the bike photo with the black background → the sunset photo, everywhere it appears.
		3 => function () {
			$old = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
				'meta_key' => '_amir_import_key', 'meta_value' => 'img:f44f9f_41aa67c68a5846e693577a19cecf0e92' ) );
			$new = amir_theme_add_image( 'amir-bike-sunset.jpg', 'אמיר מרים אופניים מעל הראש בשקיעה', 'img:amir-bike-sunset' );
			if ( ! $old || ! $new ) {
				return;
			}
			amir_theme_swap_image( (int) $old[0], $new );
		},
		// 1.1.0: accessibility – statement page, heading order on the services page, photo descriptions.
		4 => function () {
			if ( ! get_page_by_path( 'accessibility' ) ) {
				wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => 'accessibility',
					'post_title'   => 'הצהרת נגישות',
					'post_content' => wp_slash( amir_a11y_statement() ),
				) );
			}
			$services = amir_theme_page( 'eventlist' );
			if ( $services ) {
				$c = str_replace(
					array( '<!-- wp:heading {"level":4,"className":"detail-label"} -->', '<h4 class="wp-block-heading detail-label">' ),
					array( '<!-- wp:heading {"level":3,"className":"detail-label"} -->', '<h3 class="wp-block-heading detail-label">' ),
					$services->post_content
				);
				$c = preg_replace( '#(<h3 class="wp-block-heading detail-label">[^<]*)</h4>#u', '$1</h3>', $c );
				if ( $c !== $services->post_content ) {
					wp_update_post( array( 'ID' => $services->ID, 'post_content' => wp_slash( $c ) ) );
				}
			}
			amir_theme_set_alts( amir_theme_photo_alts() );
		},
	);
}

/**
 * Descriptions for photos that had none, by import key.
 */
function amir_theme_photo_alts() {
	return array(
		'f44f9f_cccf32a40b17435eaae14121a9441aaf' => 'אמיר עומד על רגל אחת על פסגה במדבר, הקביים פרושים לצדדים',
		'f44f9f_1f8586947a244fe09fce75ca175ee028' => 'אמיר מרים את הקביים בשמחה בכניסה למוזיאון הלובר, מוקף בתיירים',
		'f44f9f_d25c67597f83495bae92303f688e3265' => 'אמיר עומד על רגל אחת על סלעים במדבר, הקביים פרושים לצדדים',
		'amir-bike-sunset'                        => 'אמיר מרים אופניים מעל הראש בשקיעה',
		'f44f9f_bf80995c775043ef8d8771c97b21b5e0' => 'אמיר עומד על חבילות כותנה צהובות, הקביים פרושים לצדדים',
		'f44f9f_519f4f844aec430483ddf8d05d80eb60' => 'חולצה כחולה עם הכיתוב "איזה קט(ו)ע מושלם!"',
		'f44f9f_8ca093017e1d4b15b870a4c5ebc23f6e' => 'אמיר בגופייה אדומה מרים את הקביים לצדדים על רקע נוף מדברי',
		'f44f9f_bea1fc3aea3f4f78b7698c72a95f8ad5' => 'אמיר בגופייה אדומה מרים את הקביים לצדדים על רקע נוף מדברי',
		'c7b527_d930ff9fd423460aaa11e859ca603899' => 'אמיר עם הקביים מול שער הניצחון בפריז',
		'c7b527_8d54afb701a740feb62f2c2f80808d70' => 'איור: "חלק מהמוגבלויות נראות כך" עם סמלים של כיסא גלגלים, קביים, מקל והליכון, ו"חלק נראות כך" עם סמל של אדם בלי מוגבלות נראית לעין',
		'c7b527_bcdc076e734a4652adb9c7d10c3e9a39' => 'צילום מסך של פוסט בפייסבוק: טנדר לבן גדול חונה על משטח החניה המסומן לנכים',
		'c7b527_73c547befde84352945d20fd2445926e' => 'צילום מסך של שיחה באפליקציית היכרויות',
		'c7b527_53e88c9457434ad380b72496f6577336' => 'אמיר מחבק מאחור אישה מחייכת, הקביים שלו ביד',
	);
}

/**
 * Helper for migrations: give photos a description, in the media library and wherever they
 * appear in pages and posts with an empty one.
 */
function amir_theme_set_alts( $alts ) {
	$ids = array();
	foreach ( $alts as $key => $alt ) {
		$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
			'meta_key' => '_amir_import_key', 'meta_value' => 'img:' . $key ) );
		if ( $found ) {
			$ids[ (int) $found[0] ] = $alt;
			if ( ! get_post_meta( $found[0], '_wp_attachment_image_alt', true ) ) {
				update_post_meta( $found[0], '_wp_attachment_image_alt', $alt );
			}
		}
	}
	if ( ! $ids ) {
		return;
	}
	foreach ( get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
		$c = preg_replace_callback(
			'#<img\b[^>]*>#',
			function ( $m ) use ( $ids ) {
				if ( preg_match( '#wp-image-(\d+)#', $m[0], $id ) && isset( $ids[ (int) $id[1] ] ) && false !== strpos( $m[0], 'alt=""' ) ) {
					return str_replace( 'alt=""', 'alt="' . esc_attr( $ids[ (int) $id[1] ] ) . '"', $m[0] );
				}
				return $m[0];
			},
			$p->post_content
		);
		if ( $c !== $p->post_content ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $c ) ) );
		}
	}
}

/**
 * Helper for migrations: copy an image from the theme's assets/images folder into the media library (once).
 */
function amir_theme_add_image( $file, $alt, $key ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
		'meta_key' => '_amir_import_key', 'meta_value' => $key ) );
	if ( $found ) {
		return (int) $found[0];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	copy( get_theme_file_path( 'assets/images/' . $file ), $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_amir_import_key', $key );
	return (int) $id;
}

/**
 * Helper for migrations: replace one image with another in every page and post.
 */
function amir_theme_swap_image( $old, $new ) {
	$map = array();
	foreach ( array_merge( array( 'full' ), get_intermediate_image_sizes() ) as $size ) {
		$from = wp_get_attachment_image_url( $old, $size );
		$to   = wp_get_attachment_image_url( $new, $size );
		if ( $from && $to ) {
			$map[ $from ] = $to;
		}
	}
	uksort( $map, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	$map[ '"id":' . $old . ',' ]  = '"id":' . $new . ',';
	$map[ '"id":' . $old . '}' ]  = '"id":' . $new . '}';
	$map[ 'wp-image-' . $old . '"' ] = 'wp-image-' . $new . '"';
	$map[ 'wp-image-' . $old . ' ' ] = 'wp-image-' . $new . ' ';
	$posts = get_posts( array( 'post_type' => array( 'page', 'post', 'wp_template', 'wp_template_part' ), 'post_status' => 'any', 'numberposts' => -1 ) );
	foreach ( $posts as $p ) {
		$c = strtr( $p->post_content, $map );
		if ( $c !== $p->post_content ) {
			wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $c ) ) );
		}
		if ( (int) get_post_thumbnail_id( $p ) === $old ) {
			set_post_thumbnail( $p, $new );
		}
	}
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
