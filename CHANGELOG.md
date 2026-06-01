# JS Addons GLPI Plugin CHANGELOG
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