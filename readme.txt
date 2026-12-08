=== UAMSWP Media Views CSS Fix ===
Contributors: uams
Tags: media, acf, block editor
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.2.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Loads the classic media modal stylesheet on block editor screens, so the wp.media modal that ACF media fields open is styled on WordPress 7.1.

== Description ==

On WordPress 7.1.5 `media-views.css` does not reach the block editor screen. Core blocks open the new media modal and are unaffected, but ACF image, gallery and file fields open the classic `wp.media` modal, which then renders unstyled.

The cause: while the block editor collects the editor iframe's assets, WordPress swaps its script and style registries for throwaway copies. An ACF field rendered then calls `wp_enqueue_media()`, whose enqueues are discarded but which still counts as fired, so the page's own call does nothing and none of the media scripts load. This plugin runs `wp_enqueue_media()` again when that happened. Callbacks on the `wp_enqueue_media` action therefore run twice on an affected screen: once into the discarded registries, and once for real.

It also enqueues the stylesheet early on block editor screens, registers it again when its registration is missing or has a missing dependency, and prints it in the footer when the media modal was asked for after the head printed. The `uamswp_media_views_fix_load` filter adds other admin screens.

It is a temporary workaround: remove it once a WordPress release prints the stylesheet again.

== Installation ==

1. Deploy the plugin folder to `/wp-content/plugins/`, or upload the release ZIP on the Plugins screen.
2. Activate it for the network. It stores nothing and has no settings.

== Changelog ==

= 1.2.1 =
* No change to what the plugin does: documentation, tests and the checks that run on it.

= 1.2.0 =
* Load the plugin's translations from its `languages` folder, and ship a language template for translators.

= 1.1.0 =
* Run `wp_enqueue_media()` again when its first run went to the registries collected for the editor iframe, which left the media scripts off the page.

= 1.0.0 =
* First version.
