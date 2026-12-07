# UAMSWP Media Views CSS Fix

Loads the classic media modal stylesheet, `/wp-includes/css/media-views.min.css`, on block editor screens, so the `wp.media` modal that ACF image, gallery and file fields open is styled on WordPress 7.1.

This plugin is temporary. Remove it once a WordPress release, or a fix to whatever drops the stylesheet, puts it back on the block editor screen (see [Upstream status](#upstream-status)).

## The problem

After the update to WordPress 7.1.5, the classic media modal opens unstyled when it is launched from the block editor: no overlay, no positioning, and the library renders inline in the page.

| | Page with ACF media fields | New page with core blocks only |
| --- | --- | --- |
| `media-views-css` in the admin `<head>` | no | no |
| `media-views-css` inside the editor iframe | no | no |
| `media-views` script and `tmpl-media-*` templates | yes, in the footer | yes, in the footer |
| `wp-media-utils-css` (the new 7.1 media modal) | yes | yes |
| The modal is styled | no | yes |

- Core blocks (Image, Gallery and the rest) open the new modal from `@wordpress/media-utils`, which has its own stylesheet, so a page with only core blocks looks fine.
- ACF image, gallery and file fields still open the classic `wp.media` modal. It needs `media-views.css`, which does not reach the page.
- The media scripts and templates still print in the footer, so the modal opens, without its stylesheet.

Any page with an ACF block that holds a media field gets an unstyled modal. Older pages are affected because that is where those blocks are, not because of their age. Turning off `CONCATENATE_SCRIPTS` does not change it, so the cause is not a failed `load-styles.php` request.

### What is known about the cause

WordPress 7.1.5 still asks for the stylesheet: `wp-admin/edit-form-blocks.php` calls `wp_enqueue_media()`, which enqueues the `media-views` style, registered in `wp_default_styles()` with the dependencies `buttons`, `dashicons` and `wp-mediaelement`. So the style is dropped somewhere between that enqueue and the admin head printing it. WordPress drops an enqueued handle without a message when one of its dependencies is not registered, which is one way that happens; something dequeuing the handle is another. The notice described under [What the plugin does](#what-the-plugin-does) tells the two apart on a real site, and the answer belongs in the core report.

## What the plugin does

1. **Enqueues the stylesheet early.** On `admin_enqueue_scripts`, at priority 1, on every block editor screen, so it prints in the admin `<head>`.
2. **Repairs the registration.** If the `media-views` handle is not registered, or is registered with a dependency that is not, it registers the handle again with core's dependencies (`buttons`, `dashicons`, `wp-mediaelement`), keeping only those that exist. WordPress drops a handle with an unregistered dependency without a message, so a broken registration would print nothing even when enqueued.
3. **Falls back to the footer.** On `admin_print_footer_scripts`, at priority 1, it prints the stylesheet when the style or the `media-views` script was enqueued after the head printed and the stylesheet has not printed yet.

When it has to register the handle again, it fires the `uamswp_media_views_fix_reregistered` action with the reason and the dependencies it used, and raises a notice through `wp_trigger_error()`, which WordPress shows only when `WP_DEBUG` is on:

```
The media-views style was not registered; registered again with: buttons, dashicons, wp-mediaelement.
```

No notice means the registration was fine and only the late enqueue was the problem, which is the detail a core bug report needs.

## Install

Deploy the branch to `wp-content/plugins/uamswp-media-views-fix/` (WP Pusher), or upload the release ZIP, and **network activate** it. It stores nothing and has no settings.

Remove any earlier single-file copy from `wp-content/mu-plugins/` first, so the hooks are not registered twice.

## Verify

1. Open a page that has an ACF block with an image field.
2. In the browser console, `document.getElementById('media-views-css')` returns a `<link>` element, not `null`.
3. Open the ACF image field: the media modal opens as an overlay with the usual library layout.

## Other screens

By default the plugin runs on block editor screens only. If ACF media fields on another screen (an options page, a term edit screen) show the same problem, add the screen with the `uamswp_media_views_fix_load` filter:

```php
add_filter('uamswp_media_views_fix_load', function (bool $load, ?WP_Screen $screen): bool {
    return $load || ($screen !== null && str_contains($screen->id, 'acf-options'));
}, 10, 2);
```

## Upstream status

- **WordPress core:** not yet reported on Trac. Core ticket [#65794](https://core.trac.wordpress.org/ticket/65794) fixed a similar defect in 7.1 for the new modal's `wp-media-utils` style handle; this plugin covers the classic modal's `media-views` handle.
- **Fixed in:** not yet. To check a new WordPress release, deactivate the plugin on a test site and run the steps under [Verify](#verify).

## Develop

```bash
composer install
composer setup:integration            # the integration suite's own Composer setup
composer test:unit                    # Pest
composer test:integration             # PHPUnit 9.6 against WordPress 7.1.5 and a database
composer stan                         # PHPStan
composer test:pint                    # formatting (composer fix:pint to apply)
composer test:phpcs                   # WordPress security sniffs
composer test:refactor                # Rector, dry run
composer check:archive                # the download holds only what the plugin runs
npm ci && npm run spell               # cspell, with cspell.json and project-words.txt
```

The integration suite boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**. Create one that nothing else uses (`mysql -u root -e 'CREATE DATABASE uamswp_media_views_fix_tests'`), check the plugin out inside a WordPress install or point `WP_TESTS_ABSPATH` at a core copy, and set `WP_MULTISITE=1` to run it as a multisite.

The checks that run on every pull request, releases and the download keep-list are on the wiki: [Continuous integration](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Continuous-integration) and [Cutting a release](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Cutting-a-release).

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Todd McKee

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
