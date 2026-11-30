# Portare Product Navigation

Small WordPress plugin adding **Previous Product** and **Next Product** links, side by side, to the main pages immediately under **Products** in the `main-menu` menu. The order is read from WordPress on every request; submenu fragments and separate leaf pages are excluded. Both ends loop.

## Install / rollback

Copy this folder (runtime PHP + `assets/`) to `wp-content/plugins/portare-product-navigation`, then activate through Plugins or `wp plugin activate portare-product-navigation`. No database setup, options, external services or dependencies. Only deploy to the verified isolated Portare staging application unless separately approved.

Deactivate to remove navigation. No content, menu, templates, quotes or media are deleted or modified by the plugin.

## Placement

JavaScript places server-rendered, escaped ordinary links before the Brizy/standard Related Products section, recognizing paragraph/span headings as well as heading tags. Pages without that section receive navigation at the end of main content. Links include destination names, keyboard focus rings and 44px+ touch targets; they remain side by side on phones. JavaScript is required for placement. Builder editor/preview requests are excluded. No authored builder content is rewritten.

## Develop / test

Requires PHP 7.4+, no Composer/npm runtime dependencies.

```sh
php -l portare-product-navigation.php
php tests/run-tests.php
node --check assets/navigation.js
# Browser test uses installed Chromium and an existing playwright-core module:
PPN_PLAYWRIGHT=/path/to/playwright-core node tests/staging-browser.cjs
```

`qa/staging.py before|deploy|after` is operator-specific Railway staging tooling. It guards the exact hostname/environment, privately snapshots protected page/template hashes and menu state, permits new installs only, verifies transfer and installed file hashes, and checks content preservation. Keep snapshots outside Git/webroot. No CI or auto-deployment is configured.
