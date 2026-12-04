# KS Origin for WooCommerce

KS Origin is a free, fast WordPress block theme for WooCommerce, built from scratch by
[KondaSoft](https://www.kondasoft.com). It gives merchants a clean storefront they can customize
in the Site Editor, and gives developers a lightweight foundation for custom WooCommerce projects.

It is the WooCommerce counterpart of [KS Origin for Shopify](https://github.com/kondasoft/ks-origin),
adapted to WordPress blocks, `theme.json`, and WooCommerce's own features. It is written in plain
PHP, CSS, and JavaScript, with no build step and no front-end framework.

[![KS Origin storefront home page](.github/screenshot.png)](https://ks-origin-wc.kondasoft.com/)

[View the live demo](https://ks-origin-wc.kondasoft.com/)

> [!NOTE]
> **Status: 0.2.0, pre-release.** KS Origin is in its last rounds of work before 1.0.0. The
> storefront is usable and the demo runs on it, but templates, patterns, and settings may still
> change between 0.x versions. Test updates on a staging site before using it on a live store.
> Feedback and bug reports are welcome in [Issues](https://github.com/kondasoft/ks-origin-woocommerce/issues).

## Highlights

- Block theme with templates, template parts, and patterns that merchants edit in the Site Editor
- Speed first: the storefront loads only the CSS and JavaScript the theme uses. Each block's
  styles load only on pages that render it, and styles for drawers and menus load after first paint
- WooCommerce keeps control of catalog, prices, stock, cart, and checkout. The theme builds on
  WooCommerce blocks and adds small scripts only where they leave a gap
- Mobile-first, accessible markup with visible keyboard focus
- Clear conventions (see [AGENTS.md](AGENTS.md)) for developers and AI coding agents extending it

## Storefront features

- **Header:** sticky header that can hide on scroll, mega menu, mobile menu drawer, and a
  predictive search drawer
- **Product page:** media gallery with swipe, thumbnails, and a full-screen viewer with zoom;
  variation images, price, sale badge, stock, and SKU that follow the chosen variation; color
  swatches; collapsible product details and policy rows; trust badges and sharing
- **Catalog:** product cards, product filters in a drawer with a price range slider, sorting,
  and a collection header
- **Cart and checkout:** cart drawer, cart page, checkout, and order confirmation styled to match
  the theme
- **My account:** login, registration, orders, and address pages
- **Footer:** multi-column store footer that collapses on mobile, social links, payment icons, and
  a policy bar
- **Pages:** home, blog, search results, 404, and coming soon templates

## Requirements

- WordPress 7.1 or later
- WooCommerce (tested with 11.3)
- PHP 8.0 or later

## Install

1. Download the theme ZIP from the
   [latest release](https://github.com/kondasoft/ks-origin-woocommerce/releases/latest).
   Use the attached `ks-origin.zip`, not the Source code archives, which contain the whole
   repository.
2. In WordPress, go to **Appearance → Themes → Add New Theme → Upload Theme** and upload the ZIP.
3. Activate KS Origin, then customize it in **Appearance → Editor**.

## Local development

The theme lives in [`theme/`](theme/). To work on it, link that folder into any local WordPress
site that has WooCommerce installed:

```sh
ln -s "$PWD/theme" /path/to/wordpress/wp-content/themes/ks-origin
```

The theme has no build step: edit the files in `theme/` and reload the page. Read
[AGENTS.md](AGENTS.md) for the project's conventions before you change anything.

### KondaSoft's local setup

`npm run dev` (or `./start.sh`) runs the setup KondaSoft uses: a WordPress install in the
Git-ignored `wp/` folder, served by PHP's built-in server on port 8083 through `wp-router.php`,
with MySQL on `127.0.0.1:3307`. Startup messages and errors are written to `.dev-server.log`.
When on Wi-Fi, the script also prints a network URL for testing on a phone. The script expects
KondaSoft's local platform tools next to this repository, so on another machine the symlink above
is the easier route.

## Packaging

The installable ZIP holds the contents of `theme/` under a top-level `ks-origin/` folder, so
WordPress finds `ks-origin/style.css`:

```sh
rm -rf build && mkdir -p build && cp -R theme build/ks-origin
(cd build && zip -rq ks-origin.zip ks-origin -x '*.DS_Store')
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

KS Origin is free software, licensed under the
[GNU General Public License v2 or later](LICENSE), the same license as WordPress.

The bundled [Assistant](https://github.com/hafontia/Assistant) font is licensed under the
[SIL Open Font License 1.1](theme/assets/fonts/assistant/OFL.txt). Payment brand logos are
trademarks of their owners.
