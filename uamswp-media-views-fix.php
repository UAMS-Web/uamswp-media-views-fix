<?php
/**
 * Plugin Name: UAMSWP Media Views CSS Fix
 * Description: Ensures /wp-includes/css/media-views.min.css loads in the block editor on WP 7.1.x, so the classic wp.media modal (used by ACF image/gallery/file fields inside ACF blocks) is styled.
 * Version:     1.0.0
 * Author:      UAMS Web
 * Network:     true
 *
 * Context:
 * On WP 7.1.5 the block editor no longer prints the `media-views` stylesheet.
 * Core blocks use the new media-utils modal (wp-media-utils-css) and look fine,
 * but ACF fields still open the classic wp.media modal, whose JS and templates
 * are enqueued late (footer) without the matching CSS.
 *
 * This mu-plugin:
 *  1. Re-registers `media-views` if it is missing or has a dependency that is
 *     not registered (WP_Dependencies silently drops such handles).
 *  2. Enqueues it early (before the admin <head> is printed) on block editor
 *     screens, plus any extra screens added via the filter below.
 *
 * Remove once core ships a fix; the plugin goes quiet on its own when it
 * detects that core already printed the stylesheet itself.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Core's own registration for media-views (see wp_default_styles()).
 */
function uamswp_mvfix_core_deps() {
	return array( 'buttons', 'dashicons', 'wp-mediaelement' );
}

/**
 * Make sure `media-views` is registered with dependencies that actually exist.
 *
 * @return bool True if the handle is usable.
 */
function uamswp_mvfix_ensure_registered() {
	$styles = wp_styles();
	$handle = 'media-views';

	$registered = $styles->query( $handle, 'registered' );
	$deps_ok    = true;

	if ( $registered ) {
		foreach ( (array) $registered->deps as $dep ) {
			if ( ! $styles->query( $dep, 'registered' ) ) {
				$deps_ok = false;
				break;
			}
		}
	}

	if ( $registered && $deps_ok ) {
		return true;
	}

	// Keep only dependencies that are registered, so the handle isn't dropped.
	$deps = array_values(
		array_filter(
			uamswp_mvfix_core_deps(),
			static function ( $dep ) use ( $styles ) {
				return (bool) $styles->query( $dep, 'registered' );
			}
		)
	);

	$suffix = SCRIPT_DEBUG ? '' : '.min';

	if ( $registered ) {
		wp_deregister_style( $handle );
	}

	wp_register_style(
		$handle,
		includes_url( "css/media-views{$suffix}.css" ),
		$deps,
		get_bloginfo( 'version' )
	);
	wp_style_add_data( $handle, 'rtl', 'replace' );
	wp_style_add_data( $handle, 'suffix', $suffix );

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log(
			sprintf(
				'[uamswp-media-views-fix] media-views was %s; re-registered with deps: %s',
				$registered ? 'registered with missing deps' : 'not registered',
				implode( ', ', $deps )
			)
		);
	}

	return true;
}

/**
 * Should the stylesheet be forced on this admin screen?
 *
 * @return bool
 */
function uamswp_mvfix_should_load() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	$load = $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();

	/**
	 * Filter whether to force media-views CSS on the current admin screen.
	 *
	 * Example: also load on ACF options pages.
	 *   add_filter( 'uamswp_media_views_fix_load', function ( $load, $screen ) {
	 *       return $load || ( $screen && str_contains( $screen->id, 'acf-options' ) );
	 *   }, 10, 2 );
	 *
	 * @param bool           $load   Default: true on block editor screens.
	 * @param WP_Screen|null $screen Current screen.
	 */
	return (bool) apply_filters( 'uamswp_media_views_fix_load', $load, $screen );
}

add_action(
	'admin_enqueue_scripts',
	static function () {
		if ( ! uamswp_mvfix_should_load() ) {
			return;
		}

		if ( uamswp_mvfix_ensure_registered() ) {
			wp_enqueue_style( 'media-views' );
		}
	},
	1
);

/**
 * Safety net: if something enqueues media-views late (after the head was
 * printed), make sure it is still printed in the footer.
 */
add_action(
	'admin_print_footer_scripts',
	static function () {
		$styles = wp_styles();

		if ( $styles->query( 'media-views', 'done' ) ) {
			return;
		}

		if ( $styles->query( 'media-views', 'enqueued' ) || wp_script_is( 'media-views', 'done' ) ) {
			uamswp_mvfix_ensure_registered();
			$styles->do_items( 'media-views' );
		}
	},
	1
);
