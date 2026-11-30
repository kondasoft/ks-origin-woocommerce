<?php
/**
 * Mobile drill-down navigation drawer parsed from the header Navigation block.
 */

/**
 * Replaces the header Navigation block's mobile toggle icon with KS Origin's 3-line menu icon and
 * captures its resolved menu items so the KS Origin mobile drill-down drawer can render in the footer.
 *
 * @param string   $block_content Rendered Navigation block markup.
 * @param array    $block         Parsed block.
 * @param WP_Block $instance      Block instance with resolved context.
 * @return string Filtered block markup.
 */
function ks_origin_enhance_header_navigation( $block_content, $block, $instance ) {
	if ( empty( $instance->context['ksOriginHeaderNav'] ) || '' === trim( $block_content ) || ! class_exists( 'DOMDocument' ) ) {
		return $block_content;
	}

	$items = ks_origin_extract_mobile_nav_items( $block_content );
	if ( empty( $items ) ) {
		return $block_content;
	}

	$GLOBALS['ks_origin_mobile_menu_items'] = $items;
	wp_enqueue_script( 'ks-origin-mobile-menu' );

	$toggle_button = sprintf(
		'<button type="button" class="wp-block-navigation__responsive-container-open ks-mobile-menu-button" aria-controls="ks-mobile-menu-panel" aria-expanded="false" aria-haspopup="dialog" aria-label="%s" data-ks-mobile-menu-toggle><svg aria-hidden="true" class="ks-mobile-menu-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><line x1="3" y1="12" x2="21" y2="12" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/><line x1="3" y1="6" x2="21" y2="6" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/><line x1="3" y1="18" x2="21" y2="18" stroke="currentColor" stroke-linecap="round" stroke-width="1.5"/></svg></button>',
		esc_attr__( 'Menu', 'ks-origin' )
	);

	return (string) preg_replace(
		'/<button\b[^>]*\bclass="[^"]*\bwp-block-navigation__responsive-container-open\b[^"]*"[^>]*>.*?<\/button>/s',
		$toggle_button,
		$block_content,
		1
	);
}
add_filter( 'render_block_core/navigation', 'ks_origin_enhance_header_navigation', 10, 3 );

/**
 * Extracts a recursive menu item tree from the rendered `core/navigation` container HTML.
 *
 * Parsing the rendered container preserves WordPress's resolved URLs, block bindings, fallback
 * page lists, and `current-menu-item` active states without duplicating menu resolution logic.
 *
 * @param string $block_content Rendered `core/navigation` HTML.
 * @return array List of menu item arrays (`label`, `url`, `current`, `active`, `target`, `rel`, `children`).
 */
function ks_origin_extract_mobile_nav_items( $block_content ) {
	$previous_errors = libxml_use_internal_errors( true );
	$dom             = new DOMDocument();
	$loaded          = $dom->loadHTML( '<?xml encoding="UTF-8">' . $block_content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous_errors );

	if ( ! $loaded ) {
		return array();
	}

	$xpath = new DOMXPath( $dom );
	$lists = $xpath->query( '//ul[contains(concat(" ", normalize-space(@class), " "), " wp-block-navigation__container ")]' );
	if ( ! $lists || 0 === $lists->length ) {
		return array();
	}

	$root_ul = $lists->item( 0 );
	return $root_ul instanceof DOMElement ? ks_origin_parse_mobile_nav_ul( $root_ul ) : array();
}

/**
 * Recursively parses direct `<li>` elements of a navigation `<ul>` into mobile menu item arrays.
 *
 * @param DOMElement $ul Navigation list element.
 * @return array Parsed items.
 */
function ks_origin_parse_mobile_nav_ul( DOMElement $ul ) {
	$items = array();

	foreach ( $ul->childNodes as $child ) {
		if ( ! ( $child instanceof DOMElement ) || 'li' !== strtolower( $child->tagName ) ) {
			continue;
		}

		$content_el = null;
		$sub_ul     = null;

		foreach ( $child->childNodes as $node ) {
			if ( ! ( $node instanceof DOMElement ) ) {
				continue;
			}
			$tag   = strtolower( $node->tagName );
			$class = ' ' . $node->getAttribute( 'class' ) . ' ';

			if ( null === $content_el && in_array( $tag, array( 'a', 'button', 'span' ), true ) && ( false !== strpos( $class, ' wp-block-navigation-item__content ' ) || false !== strpos( $class, ' wp-block-pages-list__item__link ' ) ) ) {
				$content_el = $node;
			} elseif ( 'ul' === $tag ) {
				$sub_ul = $node;
			}
		}

		if ( ! $content_el ) {
			continue;
		}

		$label = trim( preg_replace( '/\s+/', ' ', $content_el->textContent ) );
		if ( '' === $label ) {
			continue;
		}

		$children     = $sub_ul ? ks_origin_parse_mobile_nav_ul( $sub_ul ) : array();
		$li_class     = ' ' . $child->getAttribute( 'class' ) . ' ';
		$is_current   = 'page' === $content_el->getAttribute( 'aria-current' );
		$is_active    = $is_current || false !== strpos( $li_class, ' current-menu-item ' );
		$child_active = false;

		foreach ( $children as $sub_item ) {
			if ( ! empty( $sub_item['active'] ) ) {
				$child_active = true;
				break;
			}
		}

		$items[] = array(
			'label'    => $label,
			'url'      => 'a' === strtolower( $content_el->tagName ) ? $content_el->getAttribute( 'href' ) : '',
			'current'  => $is_current,
			'active'   => $is_active || $child_active,
			'target'   => $content_el->getAttribute( 'target' ),
			'rel'      => $content_el->getAttribute( 'rel' ),
			'children' => $children,
		);
	}

	return $items;
}

/**
 * Outputs the KS Origin mobile drill-down menu drawer in the footer when header nav items exist.
 */
function ks_origin_render_mobile_menu() {
	$items = $GLOBALS['ks_origin_mobile_menu_items'] ?? array();
	if ( empty( $items ) ) {
		return;
	}
	?>
	<ks-mobile-menu class="ks-mobile-menu" data-ks-mobile-menu>
		<div class="ks-mobile-menu-backdrop" data-ks-mobile-menu-backdrop aria-hidden="true" hidden></div>
		<nav id="ks-mobile-menu-panel" class="ks-mobile-menu-panel" data-ks-mobile-menu-panel aria-label="<?php esc_attr_e( 'Mobile navigation', 'ks-origin' ); ?>" hidden>
			<div class="ks-mobile-menu-body">
				<ul class="ks-mobile-menu-list">
					<?php echo ks_origin_render_mobile_menu_items( $items, 'ks-mobile-submenu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside ks_origin_render_mobile_menu_items(). ?>
				</ul>
			</div>
		</nav>
	</ks-mobile-menu>
	<?php
}
add_action( 'wp_footer', 'ks_origin_render_mobile_menu' );

/**
 * Recursively renders `<li>` items and slide-in drill-down submenus for the KS Origin mobile menu.
 *
 * @param array  $items     Parsed menu items.
 * @param string $id_prefix Unique ID prefix for nested `aria-controls` submenu lists.
 * @return string Escaped HTML markup.
 */
function ks_origin_render_mobile_menu_items( $items, $id_prefix ) {
	$arrow_right = '<svg aria-hidden="true" class="ks-mobile-menu-arrow" width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 10h11m-4-4 4 4-4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
	$arrow_left  = '<svg aria-hidden="true" class="ks-mobile-menu-arrow" width="18" height="18" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M16 10H5m4-4-4 4 4 4" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
	$html        = '';

	foreach ( $items as $index => $item ) {
		$active_class = ! empty( $item['active'] ) ? ' is-active' : '';
		$html        .= '<li>';

		if ( empty( $item['children'] ) ) {
			$extra_attrs = '';
			if ( ! empty( $item['current'] ) ) {
				$extra_attrs .= ' aria-current="page"';
			}
			if ( ! empty( $item['target'] ) ) {
				$extra_attrs .= ' target="' . esc_attr( $item['target'] ) . '"';
			}
			if ( ! empty( $item['rel'] ) ) {
				$extra_attrs .= ' rel="' . esc_attr( $item['rel'] ) . '"';
			}

			$html .= sprintf(
				'<a class="ks-mobile-menu-link%1$s" href="%2$s"%3$s>%4$s</a>',
				$active_class,
				esc_url( $item['url'] ? $item['url'] : '#' ),
				$extra_attrs,
				esc_html( $item['label'] )
			);
		} else {
			$submenu_id = sprintf( '%s-%d', $id_prefix, $index + 1 );
			$back_label = sprintf(
				/* translators: %s: parent submenu title. */
				__( 'Back to %s', 'ks-origin' ),
				$item['label']
			);

			$html .= sprintf(
				'<button class="ks-mobile-menu-link%1$s" type="button" aria-controls="%2$s" aria-expanded="false" data-ks-submenu-toggle><span>%3$s</span>%4$s</button>',
				$active_class,
				esc_attr( $submenu_id ),
				esc_html( $item['label'] ),
				$arrow_right
			);

			$html .= sprintf(
				'<ul id="%1$s" class="ks-mobile-menu-submenu" hidden><li><button class="ks-mobile-menu-link ks-mobile-menu-back" type="button" data-ks-submenu-back aria-label="%2$s">%3$s<span>%4$s</span></button></li>%5$s</ul>',
				esc_attr( $submenu_id ),
				esc_attr( $back_label ),
				$arrow_left,
				esc_html( $item['label'] ),
				ks_origin_render_mobile_menu_items( $item['children'], $submenu_id )
			);
		}

		$html .= '</li>';
	}

	return $html;
}
