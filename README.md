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

### The cause

`wp-admin/edit-form-blocks.php` calls `wp_enqueue_media()` for the page, but on these pages the call returns before it enqueues anything. Earlier on the same request, `_wp_get_iframed_editor_assets()` (`wp-includes/block-editor.php`) swaps the global script and style registries for new instances, fires `enqueue_block_assets` to collect the editor iframe's assets, and then restores the originals. An ACF Blocks V3 block renders its fields during that action, and an ACF Link field calls `wp_enqueue_media()` there. Its enqueues land in the instances that are thrown away, but the `wp_enqueue_media` action still counts as fired, so core's own call stops at its `did_action()` check.

The page then has none of the media library's scripts and styles: `media-editor`, `media-audiovideo`, `mce-view` and `image-edit` are not enqueued, nor the `media-views` and `imgareaselect` styles. The missing stylesheet is the visible symptom. A missing `media-audiovideo` breaks code that opens the modal from a meta box, for example with `Cannot read properties of undefined (reading 'removeAllPlayers')` from `media-views.min.js`. A trace on a real page, with the registry each call reached, is in [#7](https://github.com/UAMS-Web/uamswp-media-views-fix/issues/7).

## What the plugin does

1. **Runs `wp_enqueue_media()` again.** On `admin_enqueue_scripts`, at priority 0, if the `wp_enqueue_media` action has fired but `media-editor` is registered and neither enqueued nor printed, it lowers the action's count by one and calls `wp_enqueue_media()` again, with the current post when there is one. Callbacks on `wp_enqueue_media` run again too, which is what they need: their first run went to the discarded registries as well. It then fires `uamswp_media_views_fix_media_repaired` with the arguments it used, and raises a notice through `wp_trigger_error()`.
2. **Enqueues the stylesheet early.** On `admin_enqueue_scripts`, at priority 1, on every block editor screen, so it prints in the admin `<head>`.
3. **Repairs the registration.** If the `media-views` handle is not registered, or is registered with a dependency that is not, it registers the handle again with core's dependencies (`buttons`, `dashicons`, `wp-mediaelement`), keeping only those that exist. WordPress drops a handle with an unregistered dependency without a message, so a broken registration would print nothing even when enqueued.
4. **Falls back to the footer.** On `admin_print_footer_scripts`, at priority 1, it prints the stylesheet when the style or the `media-views` script was enqueued after the head printed and the stylesheet has not printed yet.

The stylesheet steps cover any other way the style goes missing. When it has to register the handle again, it fires the `uamswp_media_views_fix_reregistered` action with the reason and the dependencies it used, and raises a notice through `wp_trigger_error()`, which WordPress shows only when `WP_DEBUG` is on:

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
3. In the same console, `typeof wp.media.mixin` returns `"object"`, which shows `media-editor` loaded.
4. Open the ACF image field, and a meta box image field: the media modal opens as an overlay with the usual library layout, with no console error.

## Other screens

By default the plugin runs on block editor screens only. If ACF media fields on another screen (an options page, a term edit screen) show the same problem, add the screen with the `uamswp_media_views_fix_load` filter:

```php
add_filter('uamswp_media_views_fix_load', function (bool $load, ?WP_Screen $screen): bool {
    return $load || ($screen !== null && str_contains($screen->id, 'acf-options'));
}, 10, 2);
```

## Upstream status

- **WordPress core:** not yet reported on Trac. The report is that `wp_enqueue_media()` counts as fired when its only run went to the registries `_wp_get_iframed_editor_assets()` discards. Core ticket [#65794](https://core.trac.wordpress.org/ticket/65794) fixed a similar defect in 7.1 for the new modal's `wp-media-utils` style handle; this plugin covers the classic modal's `media-views` handle.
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
LINT_PHP=/path/to/php8.2 composer lint:floor   # parse the shipped files on the PHP floor
```

The integration suite boots WordPress through `wp-phpunit` and **drops and rebuilds every table in its test database**. Create one that nothing else uses (`mysql -u root -e 'CREATE DATABASE uamswp_media_views_fix_tests'`), check the plugin out inside a WordPress install (`wp-content/plugins/<slug>`) or point `WP_TESTS_ABSPATH` at a core copy, such as one fetched with `wp core download --path=/tmp/wordpress --version=7.1.5`, and set `WP_MULTISITE=1` to run it as a multisite. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults, and the bootstrap refuses to run against the install's own database.

The wiki covers [Continuous integration](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Continuous-integration), [Cutting a release](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Cutting-a-release), [Adding a runtime folder](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Adding-a-runtime-folder) and [Troubleshooting](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Troubleshooting).

## The download keep-list

`.gitattributes` excludes everything from a branch download and names back only what the plugin runs, and `composer check:archive` and CI fail a change that ships anything else. [Adding a runtime folder](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Adding-a-runtime-folder) explains why and how to add a folder to it.

## Cut a release

[Cutting a release](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Cutting-a-release) covers raising the version, publishing the release, and the upload ZIP that `release.yml` attaches to it. Sites deploy a branch through WP Pusher, so nothing is built at deploy time.

## Public by default

The repository is public and runs its checks in GitHub Actions (`.github/workflows/ci.yml`), which calls the shared chain in `UAMS-Web/uams-ci-workflows`. [Continuous integration](https://github.com/UAMS-Web/uamswp-media-views-fix/wiki/Continuous-integration) lists its jobs, the pins and the checks a ruleset requires.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Josh Daugherty
- Todd McKee

## License

GPL-3.0-or-later. Copyright (C) 2026 University of Arkansas for Medical Sciences.
