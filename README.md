# UAMSWP Media Views CSS Fix

A must-use plugin that restores the classic media modal stylesheet
(`/wp-includes/css/media-views.min.css`) in the block editor on WordPress 7.1.x.

**Temporary.** Remove once WordPress core ships a fix.

## The problem

After updating to WordPress **7.1.5**, the classic `wp.media` modal opens
unstyled (no overlay, no positioning, the library renders inline in the page)
when it is launched from the block editor.

What we found on `publichealth.uams.edu`:

| | Old pages (e.g. post 10869) | Brand-new page, core blocks only |
|---|---|---|
| `media-views-css` in admin `<head>` | ❌ | ❌ |
| `media-views-css` inside the editor iframe | ❌ | ❌ |
| `media-views` JS + `tmpl-media-*` templates | ✅ (footer) | ✅ (footer) |
| `wp-media-utils-css` (new 7.1 media modal) | ✅ | ✅ |
| Modal looks right | ❌ | ✅ |

- Core blocks (Image, Gallery, etc.) in 7.1 use the new modal-based media UI from
  `@wordpress/media-utils`, which has its own stylesheet (`wp-media-utils-css`).
  That's why a new page with only core blocks looks fine.
- **ACF fields** (image, gallery, file) still open the **classic `wp.media`
  modal**. That needs `media-views.css`, which is no longer printed on the block
  editor screen.
- The media JS and templates are enqueued **late** (footer), most likely by ACF
  calling `wp_enqueue_media()`, but the matching stylesheet never makes it onto
  the page.

So any page that contains ACF blocks with media fields (`acf/image-side`,
`acf/action-bar`, `acf/uams-news`, …) gets an unstyled modal. Older pages are
affected because that's where those blocks live, not because of their age.

`CONCATENATE_SCRIPTS` is already `false` on this network, so this is not a
`load-styles.php` concatenation failure.

## What the plugin does

1. **Checks the registration.** If the `media-views` style handle is missing, or
   registered with a dependency that isn't registered (`WP_Dependencies`
   silently drops such handles), it re-registers it with core's dependencies
   (`buttons`, `dashicons`, `wp-mediaelement`), keeping only those that exist.
   RTL and `.min` suffix data are set the same way core does.
2. **Enqueues it early** on `admin_enqueue_scripts` (priority 1) on every block
   editor screen, so it prints in the admin `<head>`.
3. **Footer safety net.** If something enqueues `media-views` after the head
   has already printed and it still hasn't been output, it prints it in the
   footer.

With `WP_DEBUG` on, it writes a line to the error log whenever it had to
re-register the handle:

```
[uamswp-media-views-fix] media-views was not registered; re-registered with deps: buttons, dashicons, wp-mediaelement
```

No log line means the registration was fine and only the late enqueue was the
problem. That distinction is useful for the core bug report.

## Install

Copy `uamswp-media-views-fix.php` into `wp-content/mu-plugins/`. It runs on
every site in the network; there's nothing to activate.

> Make sure the file starts with `<?php`. A partial copy without the opening
> tag gets echoed as text on every request, which puts the editor into Quirks
> Mode and breaks REST/AJAX responses (`invalid_json`, `Unexpected token 'a',
> "add_action"... is not valid JSON`).

## Verify

1. Open a page that has an ACF block with an image field (e.g. post 10869 on
   publichealth.uams.edu).
2. In the browser console:
   ```js
   document.getElementById('media-views-css') // should return a <link>, not null
   ```
3. Open the ACF image field: the media modal should open as an overlay with the
   normal library layout.

## Loading on other screens

By default it only runs on block editor screens. If ACF media fields on other
screens (options pages, term edit, etc.) show the same problem, add them with
the filter:

```php
add_filter( 'uamswp_media_views_fix_load', function ( $load, $screen ) {
	return $load || ( $screen && str_contains( $screen->id, 'acf-options' ) );
}, 10, 2 );
```

## Removing it

Delete the file once a WordPress release restores `media-views.css` on the
block editor screen. To check whether core has fixed it, temporarily rename
the file to `uamswp-media-views-fix.php.off` and run the verify steps above.

## Environment where this was found

- WordPress 7.1.5, multisite
- Theme: Genesis + `uams-2020` child theme
- ACF Pro 6.8.12, ACF Extended 0.9.2.8
- Block editor iframed (all blocks on the affected pages are API v3)

## Related

- [Core #65794](https://core.trac.wordpress.org/ticket/65794): media-utils
  modal styles not enqueued in 7.1 (fixed by registering `wp-media-utils`).
  Similar symptom for the *new* modal; this plugin covers the *classic* one.
