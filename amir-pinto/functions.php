<?php
/**
 * Amir Pinto theme setup.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMIR_PINTO_VERSION', wp_get_theme( 'amir-pinto' )->get( 'Version' ) );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/theme.css' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 186, 'flex-width' => true, 'flex-height' => true ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'amir-pinto', get_theme_file_uri( 'assets/css/theme.css' ), array(), AMIR_PINTO_VERSION );
} );

// Pattern category and block styles used by the patterns.
add_action( 'init', function () {
	register_block_pattern_category( 'amir-pinto', array( 'label' => 'אמיר פינטו' ) );
	register_block_style( 'core/group', array( 'name' => 'card', 'label' => 'כרטיס' ) );
	register_block_style( 'core/image', array( 'name' => 'arch', 'label' => 'קשת' ) );
	register_block_style( 'core/button', array( 'name' => 'sun', 'label' => 'כתום' ) );
} );

// If no logo was uploaded yet, fall back to the logo bundled with the theme.
add_filter( 'render_block_core/site-logo', function ( $html ) {
	if ( '' !== trim( $html ) ) {
		return $html;
	}
	return sprintf(
		'<div class="wp-block-site-logo"><a href="%s" rel="home" class="custom-logo-link"><img src="%s" alt="%s" class="custom-logo" width="140" height="90"></a></div>',
		esc_url( home_url( '/' ) ),
		esc_url( get_theme_file_uri( 'assets/images/logo.png' ) ),
		esc_attr( get_bloginfo( 'name' ) )
	);
} );

// Old Wix URLs that have no direct equivalent.
add_action( 'template_redirect', function () {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
	$path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
	$map  = array(
		'blog-feed.xml' => home_url( '/feed/' ),
		'event'         => home_url( '/eventlist/' ),
		'orders'        => home_url( '/orderalecture/' ),
	);
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( $map[ $path ], 301 );
		exit;
	}
}, 1 );

require get_theme_file_path( 'inc/forms.php' );
require get_theme_file_path( 'inc/updater.php' );
require get_theme_file_path( 'inc/accessibility.php' );
require get_theme_file_path( 'inc/seo.php' );
