Written against v1.1.0.

UAMSWP Media Views CSS Fix keeps the classic `wp.media` modal working on WordPress 7.1.5 block editor screens. When an ACF field calls `wp_enqueue_media()` while core collects the editor iframe's assets, that call goes to registries core discards and the page's own call does nothing. The plugin runs `wp_enqueue_media()` again, and loads the media modal stylesheet (`media-views.css`) so the modal that ACF image, gallery and file fields open is styled. It is a temporary workaround for a core defect and is removed once a WordPress release fixes it.

The [README](https://github.com/UAMS-Web/uamswp-media-views-fix#readme) covers the problem, what the plugin does, installing and verifying it, the filter for other screens, the hooks it fires, and the upstream status.

## Guides

- [Cutting a release](Cutting-a-release.md): raise the version, publish a release, and get the upload ZIP.

## Reference

- [Continuous integration](Continuous-integration.md): the jobs in `ci.yml`, the shared chain it calls, and the `CI` check.

## Project

- [Project](Project.md): where the plugin is developed, the decision log, and how to report a problem.
