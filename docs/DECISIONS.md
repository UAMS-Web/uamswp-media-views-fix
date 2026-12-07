# Decision log

The canonical record of why the plugin is the way it is: the reasoning and the rejected alternatives behind decisions that have closed. It guards against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question or picking an approach, check here first.

**When a decision closes, record the verdict in both places.** Here (the cross-ticket index) and in the GitHub issue's `## Decision` section (the per-ticket record).

## How to add an entry

Entries run oldest first, so a new entry is appended to the end of the file. Every heading is `## YYYY-MM-DD`, a space, and a short title, with exactly one blank line above it.

```markdown
## YYYY-MM-DD <short decision title> (<#issue or area>)

**Decision.** <what was decided>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the docs/ companion or the GitHub issue>
```

## 2026-12-07 Built from the plugin template, as a regular plugin (#1)

**Decision.** The plugin takes `UAMS-Web/wordpress-plugin-template`'s layout: slug and text domain `uamswp-media-views-fix`, namespace `UAMSWeb\MediaViewsFix`, prefix `uamswp_media_views_fix` (constants `UAMSWP_MEDIA_VIEWS_FIX_`). The code moves from one mu-plugin file of global functions into `includes/Plugin.php` and `includes/MediaViewsStyle.php`, loaded by the template's autoloader. It deploys as a regular plugin, network activated, with `Network: true` in the header. It keeps no data, so the template's `uninstall.php`, its activation option and its `languages/` folder are left out.

**Why.** Every UAMS-Web plugin starts from the template, so this one gets the shared CI chain, the download keep-list, release ZIPs and both test suites. A class under `includes/` can be tested with the Unit suite's stand-in registry, which the global functions could not.

**Rejected.** Keeping the single-file mu-plugin, which needs no activation but has no place in the template's layout, keep-list or tests. An mu-plugin loader beside a regular plugin folder, which adds a second deployment path for a temporary plugin.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/1

## 2026-12-07 WordPress pin 7.1.5 (#1)

**Decision.** The integration suite pins `wp-phpunit` `~7.1.0` (locked at 7.1.5) and CI downloads WordPress 7.1.5. `.github/dependabot.yml` ignores `wp-phpunit` 7.2.0 and later. The header's `Requires at least` stays at the template's 6.8, and `php-stubs/wordpress-stubs` stays at `~6.8.0`.

**Why.** 7.1.5 is the release the defect was found on, and the plugin's behavior depends on that release's real style registry: the dependencies core gives `media-views`, and that WordPress drops a handle with an unregistered dependency. The template's 7.0.8 pin would test against a release without the defect. On an older release the plugin enqueues a stylesheet core would print anyway, so the floor needs no change.

**Rejected.** The template's 7.0.8 pin. Raising the floor to 7.1, which blocks activation on the sites still on 6.8 for no gain.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/1

## 2026-12-07 Reporting a repaired registration (#1)

**Decision.** When the handle is registered again, the plugin fires `uamswp_media_views_fix_reregistered` with the reason and the dependencies used, and raises an `E_USER_NOTICE` through `wp_trigger_error()`.

**Why.** Whether the registration was broken or only the enqueue came too late is the fact a core bug report needs. `wp_trigger_error()` raises the notice only when `WP_DEBUG` is on, so production sites log nothing, and its filters let the Integration suite record the notice instead of failing on it.

**Rejected.** `error_log()` behind a `WP_DEBUG` check, which the Unit suite cannot reach both sides of in one process. No report at all.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/1
