# KS Origin Agent Instructions

KS Origin is KondaSoft’s free WordPress block theme for WooCommerce. It must work as a standalone storefront and serve as the shared foundation for KondaSoft’s premium WooCommerce themes.

## Local context

- Read `.agents.local.md` at the repository root if it exists. It is ignored by Git and holds supplemental collaboration preferences and machine-specific context.

## Free base and premium themes

- Use Shopify KS Origin as the reference for storefront behavior, merchant customization, responsive design, and coding conventions. When a checkout is available, read its `AGENTS.md` and the relevant implementation when adapting a feature. Its `README.md` describes the feature set and product goals.
- Adapt Shopify patterns to WordPress and WooCommerce. Use the reference to understand what shoppers and merchants need, then build around the corresponding platform features. Shopify feature parity is a case-by-case decision.
- Build reusable storefront essentials in KS Origin. Keep industry-specific layouts, premium-only features, and demo content in the premium themes that need them. When a downstream fix applies to multiple themes, make the shared correction in KS Origin first.
- Keep shared template parts, pattern slugs, design tokens, and extension points predictable. Check downstream usage before changing a shared interface. Preserve compatibility where possible and document migration steps when a breaking change is necessary.

## WordPress and WooCommerce

- Put distributable theme files under `theme/`. Follow the block-theme structure as the theme grows. Use `theme.json` for global design settings and styles, `templates/` for page layouts, `parts/` for shared regions, and `patterns/` for reusable merchant-editable sections.
- Prefer core and WooCommerce blocks and supported extension points. Add custom PHP or JavaScript where the native features leave a concrete gap. Keep catalog data, pricing, stock, cart state, and checkout behavior under WooCommerce’s control. Keep PHP integrations small and guard WooCommerce-specific calls so the theme remains usable when the plugin is inactive.
- Keep merchant-facing layout and style controls available through the Site Editor where the platform supports them. Remember that saved editor customizations can override templates and styles shipped by the theme when diagnosing preview differences.
- Follow WordPress coding conventions. Prefix theme-owned PHP functions with `ks_origin_`, use the `ks-origin` text domain for translatable strings, escape dynamic output for its context, and enqueue assets through WordPress.
- Format block markup for readability: split any `<!-- wp:... { ... } -->` comment that has JSON attributes across multiple lines, and place multiline inline `style="..."` attributes and translatable PHP text inside headings, paragraphs, and links on indented lines.
- Build mobile-first with native CSS and JavaScript. Prefer global typography, color, and spacing settings for shared design choices and scope component styles to their blocks or patterns. Use kebab-case for theme-owned CSS classes. For theme-owned layouts, use the Shopify reference’s `600px` and `1200px` breakpoints where the layout calls for them. Respect the responsive behavior of core and WooCommerce blocks.
- Use rem for sizes and the theme.json border tokens instead of fixed values: `--wp--preset--border-radius--{small,medium,large,full}`, `--wp--custom--border--opacity` (mixed with `currentColor` or a palette color via `color-mix()`), and `--wp--custom--border--divider-style` for dividers between content items such as cart lines, collapsible rows, and filter groups. Borders that outline a control or panel (fields, fieldsets, buttons, drawers, dropdowns) stay `solid`.
- The theme writes all storefront CSS itself: `inc/block-styles.php` and `inc/woocommerce.php` remove WordPress's core block styles and WooCommerce's stylesheets on the front end (the Site Editor keeps them). A block or WooCommerce feature the theme has not restyled yet renders unstyled; rebuild what it needs in the theme's CSS, using Shopify KS Origin as the visual reference, or restore a stylesheet temporarily with the `ks_origin_kept_core_block_styles` or `ks_origin_kept_woocommerce_styles` filter.
- Style each block in its own file, `theme/assets/css/blocks/{namespace}/{block}.css` (for example `blocks/core/cover.css` for `core/cover`, `blocks/woocommerce/product-template.css` for `woocommerce/product-template`). `inc/assets.php` registers every file there for its block, so it loads inline only on pages that render the block, and adds it to the Site Editor; adding a file needs no PHP. A child theme can override or add one by using the same path. Keep only site-wide foundations in `style.css` (base elements), `forms.css`, `notices.css`, `header.css` (header and navigation), and `header-lazy.css`. Block files lay out shared elements but don't restyle them: for a smaller or larger form field, add `ks-input-sm` or `ks-input-lg` to the field or to its block's Additional CSS class(es) instead of overriding `forms.css`.
- Put styles visible on first paint in `style.css`, `header.css`, `collection.css`, or a block stylesheet, and styles for things that appear only after interaction (dropdowns, drawers, modals, overlays) in feature-scoped `*-lazy.css` files (such as `header-lazy.css` site-wide and `filters-lazy.css` only when Product Filters render). Any `ks-origin-*-lazy` handle is deferred automatically on the storefront (`media="print"` swapped to `all`). Start a lazy rule with `body:not(.editor-styles-wrapper)` when it must not apply in the editor, as the Mega menu and filter drawer rules do.
- Use semantic markup, visible keyboard focus, and accessible labels and feedback. Explain platform constraints and shared contracts in code comments when the reason would otherwise be easy to miss. Give new CSS and JavaScript files a short comment describing what they own.

## Local workflow and checks

- Follow `README.md` to run the local site with `npm run dev` on port `8083`. Use `npm run watch:css` for the optional CSS live preview on port `3000`. The ignored `wp/` install links to `theme/`. Keep local WordPress files, database content, and credentials out of theme changes and packages.
- Run targeted checks for the files and behavior changed. Use `php -l` on edited PHP files and validate edited JSON. For storefront changes, verify the affected flow in the browser on mobile and desktop. Check the Site Editor when changing templates, patterns, or global styles. Exercise WooCommerce flows affected by a change, including their empty or error states where applicable.

## Changelog and packaging

- Record changes that affect merchants, shoppers, or developers building on the theme under `## [Unreleased]` in `CHANGELOG.md` once release tracking is in place. Group entries under Added, Changed, Fixed, or Removed. Keep internal instructions and formatting-only changes out of release notes.
- When preparing a release, keep its version in sync with the `Version` header in `theme/style.css`. Build the installable ZIP from `theme/` with `ks-origin/style.css` at the expected path. Verify the archive contents and test installing and activating the ZIP on a clean WordPress site with WooCommerce.
