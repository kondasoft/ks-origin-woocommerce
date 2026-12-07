# Changelog

All notable changes to KS Origin for WooCommerce are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow
[Semantic Versioning](https://semver.org/). Until 1.0.0, a minor version may include breaking
changes to templates, patterns, or settings.

## [Unreleased]

### Fixed

- **Variant picker**: an option is crossed out only when it makes no available variation with the
  options above it, like Shopify's option availability, so a later choice no longer crosses out an
  earlier option. Choosing an option whose combination with the later choices doesn't exist moves
  the later options to the first available variation (for example, a license offered only with
  longer support switches the support period instead of showing as unavailable).

## [0.2.0] - 2026-12-04

### Added

- Storefront screenshot for the KS Origin preview in WordPress under Appearance → Themes.
- Interactive **Product Swatches** block (`ks-origin/product-swatches`) on variable product cards,
  swapping card images and forwarding the chosen attribute to the product page and Quick View.
- **Quick View** modal (`<ks-quick-view>`) for variable product cards with on-demand PDP asset
  loading, preselected card swatches, live variation switching, and Cart drawer integration.
- **Button style** selector in the Site Editor for `woocommerce/product-button` alongside Button
  size.
- Blog index and archive templates (`home.html`, `archive.html`) with a centered surface header
  banner, breadcrumbs, post count and category filter toolbar, 1/2/3-column article card grid, and
  per-block core stylesheets.
- Single post template (`single-post.html`) with a wide landscape featured image, narrow reading
  column, breadcrumbs, date and author meta, dotted-divider tag pills, share bar (generalizing
  `ks-origin/product-share` for non-product posts), Previous/Next navigation cards, comments list
  and form (`core/comments`), and core editorial block styles (`image`, `quote`, `code`, `table`,
  `post-navigation-link`, `comments`).
- Reusable **Latest Posts** (`ks-origin/latest-posts`) 3-column *"From the blog"* pattern, included
  on the Front Page template.
- **Contact page** pattern (`ks-origin/contact`), offered when creating a page: a customer support
  card with email, phone, and opening hours rows and an Email us button, plus a card of quick links
  to the FAQ, shipping and returns policies, and order tracking.
- **Outline** style for the Group block: a card with a thin border instead of a background.
- Reusable **`<ks-carousel>`** scroll-snap carousel with Site Editor controls (mobile columns,
  mobile partial-slide peek, media-aligned navigation arrows, progress bar). Product Collection
  uses it when its Layout is set to **Carousel**, with the options on Product Collection; Query
  Loop's Post Template gets a **Display as carousel** toggle. The Site Editor previews the same
  columns as the storefront. Enabled by default on **Featured Products**, **Related Products**, and
  **Latest Posts**. Keyboard users reach Previous and Next first and tab only through the fully
  visible cards; screen readers still read every card.
- **Collection list** pattern (`ks-origin/collection-list`), included on the Front Page: a "Shop by
  category" section of product category cards (image, name, product count) built on core's Terms
  Query, so merchants choose the categories, their order, and how many. WooCommerce's default
  category is left out unless picked. Use **Display as carousel** in the Term Template settings.
- The **Product Category Image** block works inside a Terms Query, with an **Aspect ratio**
  setting. In lists it falls back to the category's newest product image, then WooCommerce's
  placeholder image.
- **Icon (KS Origin)** block with the theme's existing icon picker and custom image support.
- **Image with text** and **Video with text** homepage patterns with editable subheadings,
  full-width backgrounds, and media on alternating sides at desktop widths.
- Wide homepage dividers above **Video with text** and **Latest Posts**.

### Changed

- Featured Products and Latest Posts use spacing preset 60 above and below their content. Storefront
  Benefits uses preset 50.
- Image with text uses top and bottom spacing presets 60 and 30. Video with text uses 30 and 60.
- Pattern descriptions explain what each section offers and leave adjustable column counts to the
  block settings.
- **Storefront Benefits** places an editable icon beside each card's text and tightens the space
  below the heading.
- **Featured Products** has a subtitle under its heading, and shows *View all* as a small
  text-outline button that stays beside the heading on phones.
- Small Button blocks (`ks-button-sm`) keep their label on one line, and on phones drop the 10rem
  minimum width and use tighter padding.

### Fixed

- Remove the homepage's extra block gap and bottom padding so each section's padding controls the spacing.
- Keep Collection list card titles free of underlines on hover.
- Featured Products, Latest Posts, and Storefront Benefits support full-width section backgrounds
  while keeping their content aligned with the wide content area.
- Show social icons in the text color in the Site Editor, as on the storefront, instead of brand
  colors.
- Hide the footer menu dividers on desktop in the Site Editor, as on the storefront.
- Keep the product card Add to cart button inside cards narrower than the 10rem button minimum,
  such as two-column carousels on phones.
- Preserve product card widths when WooCommerce's Carousel layout is selected in the Site Editor.
- Show the default Read more label on blog cards in the Site Editor.
- Output WooCommerce's Product structured data (JSON-LD with price, availability, ratings, and
  reviews) on product pages, which the block single product template did not trigger.
- Ensure `woocommerce/product-image` uses `object-fit: cover` when an aspect ratio is set.
- Allow `<ks-product-gallery>` navigation clicks when rendered inside a parent `<dialog>` (such as
  Quick View).

## [0.1.0] - 2026-12-01

First public pre-release, in the last rounds of work before 1.0.0.

### Added

- Block theme for WooCommerce with templates, template parts, and patterns editable in the Site
  Editor, and global typography, color, spacing, and border settings in `theme.json`.
- Theme-owned storefront CSS, loaded per block and deferred for drawers and menus, in place of
  WordPress's and WooCommerce's front-end stylesheets.
- Header with sticky and hide-on-scroll options, mega menu, mobile menu, and predictive search
  drawer.
- Product page with media gallery, full-screen viewer with zoom, variation images, color
  swatches, live price, sale badge, stock and SKU, collapsible details and policy rows, trust
  badges, and sharing.
- Catalog with product cards, a product filters drawer with price range slider, sorting, and
  collection header.
- Cart drawer and styled cart, checkout, order confirmation, and My account pages.
- Store footer with mobile collapses, social links, payment icons, and policy bar.
- Home, blog, search results, 404, and coming soon templates.

[Unreleased]: https://github.com/kondasoft/ks-origin-woocommerce/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/kondasoft/ks-origin-woocommerce/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/kondasoft/ks-origin-woocommerce/releases/tag/v0.1.0
