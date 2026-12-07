Written against v1.1.0.

The plugin publishes a GitHub release for each version, and the release carries an upload ZIP for a site that installs by hand.

## Steps

1. Raise `Version` in the plugin header, and `Stable tag` and the changelog in `readme.txt`. The main file reads `UAMSWP_MEDIA_VIEWS_FIX_VERSION` from the header with `get_file_data()`, so the header is the one place the number is written.
2. Merge to `main`, then publish a GitHub release whose tag is the version (`v1.2.3`).
3. `release.yml` runs the download-archive check, builds `uamswp-media-views-fix-1.2.3.zip` from the tag with the download keep-list, and attaches it to the release.

To build the ZIP locally, run `composer build`. It lands in `build/`, which is ignored.

**Note:** sites deploy a branch through WP Pusher, so nothing is built at deploy time and no `dist/` directory is committed. Runtime libraries the plugin needs are committed.

## Reference

- The download keep-list the ZIP is built from is in `.gitattributes`; `composer check:archive` fails a change that ships anything else.
