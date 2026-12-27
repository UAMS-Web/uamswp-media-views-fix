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

## 2026-12-07 Repairing the media enqueue by running it again (#7)

**Decision.** At `admin_enqueue_scripts` priority 0, when `wp_enqueue_media` has fired but `media-editor` is registered and neither enqueued nor done, the plugin lowers the action's count in `$wp_actions` by one and calls `wp_enqueue_media()` again, with the current post. It fires `uamswp_media_views_fix_media_repaired` and raises an `E_USER_NOTICE`, as the stylesheet repair does.

**Why.** The state check needs no knowledge of how the first run went missing, so it also covers any other code that calls `wp_enqueue_media()` against swapped registries. Priority 0 runs ahead of default-priority callbacks that expect the media scripts. Callbacks on `wp_enqueue_media` run a second time, which is correct, because their first run also went to the discarded registries. The localized `_wpMediaViewsL10n` data is attached twice, because the registered `_WP_Dependency` objects are shared with the throwaway registries; the second copy declares the same values.

**Rejected.** Bracketing `enqueue_block_assets` and restoring the count when the action fired inside it, which lets core's own call run in its place but depends on telling the iframe's call of that action from the page's. Patching ACF to skip `acf_enqueue_uploader()` while rendering a block, which is a vendor patch and leaves other callers exposed. Enqueuing the missing handles by name, which skips the localization, templates and callbacks `wp_enqueue_media()` sets up.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/7

## 2026-12-07 Keeping the repair notice as it is (#9)

**Decision.** `MediaEnqueueRepair` keeps raising an `E_USER_NOTICE` through `wp_trigger_error()` each time it runs `wp_enqueue_media()` again, and keeps firing `uamswp_media_views_fix_media_repaired`. No filter controls the notice.

**Why.** The repair runs once per request, so the notice is already once per request. `wp_trigger_error()` shows it only when `WP_DEBUG` is on, so production sites print nothing, and on a debug site it is the trace of the repair. The stylesheet repair in `MediaViewsStyle` already reports the same way. The plugin is temporary, and a filter adds API that would have to be retired with it.

**Rejected.** A filter such as `uamswp_media_views_fix_repair_notice` that lets a debug site silence the notice, because it adds public API to a plugin meant to be removed. Raising the notice once per request through other means, because the repair already runs once.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/9

## 2026-12-27 The jobs follow the runners of the shared chain, and the `legs` job goes (#86)

**Decision.** The `checks` call keeps `linux-only: false`, so each job runs on the systems the shared chain classifies it for: the unit suite on Linux, Windows and macOS, the other jobs on Linux. The `legs` job is removed. Both settings came with the plugin template, and no earlier entry here covers them.

**Why.** `UAMS-Web/uams-claude-skills#1387` sets one rule for each type of job in every public plugin. Unit tests use file paths and run commands, which differ between systems, and the plugins are developed on Windows and macOS. `legs` proves each release of the shared chain, which `UAMS-Web/wordpress-plugin-template` does for every repository. Until the chain moves the audit of the mutation annotations to Linux, that job runs on three systems as well.

**Rejected.** `all-platform-jobs: pest`, which keeps the audit of the annotations on Linux today, but has to be edited in each plugin that turns on another job the chain runs on three systems. Linux for every job, which `UAMS-Web/wordpress-plugin-template#117` chose and `UAMS-Web/uams-claude-skills#1387` supersedes.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/86

## 2026-12-27 The integration suite also runs at the floor, WordPress 6.8 on PHP 8.2 (#85)

**Decision.** `integration` gains a third leg, `Integration (floor)`: WordPress 6.8 on PHP 8.2, single site. `CI` needs it through the `integration` job. `tests/Integration/composer.json` resolves against PHP 8.2 (`config.platform.php` is `8.2.0`), which moves `doctrine/instantiator` from 2.1.0, which needs PHP 8.4, to 2.0.0. The leg does not install the root Composer setup, whose tools need PHP 8.4. The other legs keep WordPress 7.1.5 and `wp-phpunit` stays at `~7.1.0`, as decided on 2026-12-07. Two sets of assertions depend on the WordPress version: core reports an unregistered dependency since 6.9.1, and a test can record a `wp_trigger_error()` notice with `WP_DEBUG` off since 7.0. `minimum_supported_wp_version` in `phpcs.xml.dist` is now 6.8, to match the header.

**Why.** Static analysis against 6.8 stubs and a PHP 8.2 syntax check run no code, so nothing showed that the plugin works on the versions its header declares.

**Rejected.** The shared chain's own integration job, which has no multisite leg. Turning `WP_DEBUG` on for the suite so that 6.8 records the notices too, because core would then raise each notice inside PHPUnit.

**Companion.** https://github.com/UAMS-Web/uamswp-media-views-fix/issues/85
