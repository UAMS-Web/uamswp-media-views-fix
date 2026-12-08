Written against v1.2.1.

The plugin publishes a GitHub release for each version, and the release carries an upload ZIP for a site that installs by hand.

## Steps

1. Raise `Version` in the plugin header, and `Stable tag` and the changelog in `readme.txt`. The main file reads `UAMSWP_MEDIA_VIEWS_FIX_VERSION` from the header with `get_file_data()`, so the header is the one place the number is written.
2. Raise the wiki's markers before the tag is cut. In `docs/wiki/`, set the footer to `Written against v1.2.3.`, and do the same on each page the release's changes leave accurate; a page whose subject the release changed keeps its old marker until it is rewritten. The wiki publishes when the release does, and it republishes whatever `main` says, so a footer still naming the previous release would go live with the new one.
3. Merge to `main`, then publish a GitHub release whose tag is the version (`v1.2.3`).
4. `release.yml` runs the download-archive check, builds `uamswp-media-views-fix-1.2.3.zip` from the tag with the download keep-list, and attaches it to the release.
5. `publish-wiki.yml` runs on the published release. It first runs `check-wiki-current.mjs`, which fails the run when a page is behind the release (an older major or minor version) or still holds template text, and then publishes `docs/wiki/`. A failed check leaves the wiki published earlier in place: raise the markers, merge, and run **Publish wiki** by hand from the Actions tab.

To build the ZIP locally, run `composer build`. It lands in `build/`, which is ignored.

**Note:** sites deploy a branch through WP Pusher, so nothing is built at deploy time and no `dist/` directory is committed. Runtime libraries the plugin needs are committed.

## Reference

- The download keep-list the ZIP is built from is in `.gitattributes`; `composer check:archive` fails a change that ships anything else.
