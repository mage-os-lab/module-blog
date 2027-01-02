# Browser tests

Playwright tests of the storefront on a desktop, tablet and phone screen. They make their own posts through the REST API
and delete them at the end.

The CI runs them on Luma (`.github/check-extension.json`), and the CI of `mage-os/module-blog-hyva` runs them on Hyvä.
They select by the `mageos-blog-*` class names and not by text, so they work on both and in any language.

## Run them on your shop

The shop needs the blog enabled and shown in the main menu, the sidebar on, the default URL segments and an admin who can sign in without a second
factor. Use a development shop.

```bash
npm ci && npx playwright install chromium
PLAYWRIGHT_BASE_URL=https://shop.test/ MAGENTO_ADMIN_USER=admin MAGENTO_ADMIN_PASSWORD=… npm run test:e2e
```

Run this in a separate clone, not in a module directory of the shop: `setup:di:compile` reads `node_modules` too.
