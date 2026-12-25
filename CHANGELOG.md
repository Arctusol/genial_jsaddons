# JS Addons GLPI Plugin CHANGELOG
## 3.5.0 - Unreleased
### Features
- GLPI 12.0 compatibility. GLPI 10.0 and 11.0 are still supported.
### Fixes
- GLPI 12 refused the plugin: the maximum supported version is now 12.0.x.
- GLPI 12 types `CommonGLPI::$rightname`, which made the plugin class fail to load. The property is now declared with the type the running GLPI version expects.
- The widget never appeared when the plugin was installed in the `marketplace` folder: its script was only looked up under `plugins/`. On GLPI 10, the settings menu link was wrong too.
- The GLPI context could be lost when the chat page was slow to start. It is now also sent when the chat says it is ready.
- Auto-open closed a chat the user had left open on the previous page.
- GLPI 12 has no CSRF tokens any more, which would have silently disabled drag & drop repositioning. The plugin no longer asks for one there; GLPI itself refuses cross-site requests. GLPI 10 and 11 still check the token.

## 3.4.0 - 2026-07-27
### Features
- Per-user drag & drop widget repositioning: any logged-in user can move the Genial bubble by dragging it, from any page, at any time. A plain click still opens the chat (5px threshold). While dragging, a visual clone follows the cursor (the real widget never moves mid-drag, so the CDN bundle's own CSS cannot interfere); on drop the position is applied in place — no page reload.
- Positions are stored per user in a new `glpi_plugin_genial_user_positions` table (side + pixel offsets, upserted via the new `ajax/position.php` endpoint, session + CSRF checked, each user can only write their own row). The plugin settings (`Widget position`, bottom/side offsets, incl. new `widget_side_offset` field) become the global default for users who never moved their bubble.
### Fixes
- Widget selectors updated to the current CDN bundle class names (`.chat-widget-*` → `.bubble-widget-*`): the existing bottom-offset/side settings and auto-open targeted elements that no longer exist.
- Widget placement is now applied as an absolute, clamped position on the widget's fixed container instead of re-applied deltas, which could drift the bubble off screen.
- CSRF on GLPI 11: the position save request now sends the page's own `glpi:csrf_token` meta token via the `X-Glpi-Csrf-Token` header (validated kernel-side with preserve_token, AJAX-marked request), fixing 403 on drop.

## 3.0.1 - 2026-06-01
### Fixes
- Fix Genial Agent context injection: the `postMessage` targetOrigin was hardcoded to the CDN host (`cdn.wearegenial.com`) instead of the chat iframe's origin, so the browser silently dropped the context. Reverted to `'*'` because the message is sent before the iframe finishes loading (while it still inherits the parent GLPI origin), and we target a single first-party contentWindow.

## 2.0.0 - 2022-07-27
### Features
- GLPI 10 Compatibility #10338

## 1.0.0
### Features
Analytics:
* Metricool
* Google Analytics

Chat:
* Tawk.to