<?php
/**
 * Predictive search drawer and public REST search endpoint.
 *
 * Adapted from Shopify KS Origin's `search-dialog` + `predictive-search`:
 * - Outputs a page-cache-safe `<ks-search-drawer>` in `wp_footer` only when the header Search
 *   button (`ks-origin/search-button`) rendered on the page.
 * - Exposes `GET /wp-json/ks-origin/v1/search?q=<query>` returning matching products (respecting
 *   WooCommerce catalog visibility), product categories, posts, and pages in one small response.
 * - Works gracefully when WooCommerce is inactive by searching posts and pages only.
 */

/**
 * Registers the public predictive search REST endpoint.
 */
function ks_origin_register_search_rest_route() {
	register_rest_route(
		'ks-origin/v1',
		'/search',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'ks_origin_rest_predictive_search',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ks_origin_register_search_rest_route' );

/**
 * Formats a WooCommerce price number into plain text (with currency symbol, no HTML tags) for
 * safe DOM rendering in the predictive search drawer.
 *
 * @param float|string $amount Price value.
 * @return string Plain formatted price string.
 */
function ks_origin_format_plain_price( $amount ) {
	if ( '' === $amount || null === $amount || ! function_exists( 'wc_price' ) ) {
		return '';
	}

	return trim( html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Handles `GET /wp-json/ks-origin/v1/search?q=<query>`.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response Predictive search results payload.
 */
function ks_origin_rest_predictive_search( $request ) {
	$query = trim( (string) $request->get_param( 'q' ) );

	if ( '' === $query ) {
		return rest_ensure_response(
			array(
				'query'      => '',
				'products'   => array(),
				'categories' => array(),
				'posts'      => array(),
				'pages'      => array(),
			)
		);
	}

	if ( function_exists( 'mb_substr' ) ) {
		$query = mb_substr( $query, 0, 100 );
	} else {
		$query = substr( $query, 0, 100 );
	}

	$limit      = 4;
	$products   = array();
	$categories = array();
	$posts      = array();
	$pages      = array();

	if ( function_exists( 'wc_get_product' ) && post_type_exists( 'product' ) ) {
		$product_query = new WP_Query(
			array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				's'                   => $query,
				'posts_per_page'      => $limit,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'tax_query'           => array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => 'exclude-from-search',
						'operator' => 'NOT IN',
					),
				),
			)
		);

		foreach ( $product_query->posts as $post ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product ) {
				continue;
			}

			$image_id  = $product->get_image_id();
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : '';
			$price     = '';
			$compare   = '';
			$varies    = false;

			if ( $product->is_type( 'variable' ) ) {
				$min = $product->get_variation_price( 'min', true );
				$max = $product->get_variation_price( 'max', true );

				if ( '' !== $min ) {
					$price  = ks_origin_format_plain_price( $min );
					$varies = (float) $min !== (float) $max;
				}
			} elseif ( '' !== $product->get_price() ) {
				$display_price = wc_get_price_to_display( $product );
				$price         = ks_origin_format_plain_price( $display_price );

				if ( $product->is_on_sale() && '' !== $product->get_regular_price() ) {
					$regular_display = wc_get_price_to_display(
						$product,
						array( 'price' => $product->get_regular_price() )
					);
					if ( (float) $regular_display > (float) $display_price ) {
						$compare = ks_origin_format_plain_price( $regular_display );
					}
				}
			}

			$products[] = array(
				'id'           => $product->get_id(),
				'title'        => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
				'url'          => $product->get_permalink(),
				'image'        => $image_url ? $image_url : '',
				'price'        => $price,
				'comparePrice' => $compare,
				'priceVaries'  => $varies,
			);
		}
	}

	if ( taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'name__like' => $query,
				'hide_empty' => true,
				'number'     => $limit,
			)
		);

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$url = get_term_link( $term );
				if ( is_wp_error( $url ) ) {
					continue;
				}

				$categories[] = array(
					'id'   => $term->term_id,
					'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
					'url'  => $url,
				);
			}
		}
	}

	$post_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			's'                   => $query,
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	foreach ( $post_query->posts as $post ) {
		$posts[] = array(
			'id'    => $post->ID,
			'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'url'   => get_permalink( $post ),
		);
	}

	$excluded_pages = array();
	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
			$page_id = wc_get_page_id( $wc_page );
			if ( $page_id > 0 ) {
				$excluded_pages[] = $page_id;
			}
		}
	}

	$page_query = new WP_Query(
		array(
			'post_type'           => 'page',
			'post_status'         => 'publish',
			's'                   => $query,
			'posts_per_page'      => $limit,
			'post__not_in'        => $excluded_pages,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		)
	);

	foreach ( $page_query->posts as $post ) {
		$pages[] = array(
			'id'    => $post->ID,
			'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'url'   => get_permalink( $post ),
		);
	}

	$data = array(
		'query'      => $query,
		'products'   => $products,
		'categories' => $categories,
		'posts'      => $posts,
		'pages'      => $pages,
	);

	/**
	 * Filters the predictive search REST payload returned to `<ks-search-drawer>`.
	 *
	 * @param array           $data    Search results grouped by products, categories, posts, pages.
	 * @param string          $query   Sanitized search query.
	 * @param WP_REST_Request $request REST request.
	 */
	$data = apply_filters( 'ks_origin_predictive_search_results', $data, $query, $request );

	$response = rest_ensure_response( $data );
	$response->header( 'Cache-Control', 'public, max-age=60' );

	return $response;
}

/**
 * Whether the Search drawer should be rendered and have its deferred assets enqueued.
 *
 * @return bool
 */
function ks_origin_should_render_search_drawer() {
	if ( is_admin() ) {
		return false;
	}

	return did_action( 'ks_origin_render_search_button' ) > 0;
}

/**
 * Enqueues the deferred Search drawer stylesheet and script when `ks-origin/search-button` rendered.
 */
function ks_origin_enqueue_search_drawer_assets() {
	if ( ! ks_origin_should_render_search_drawer() ) {
		return;
	}

	wp_enqueue_style( 'ks-origin-search-drawer-lazy' );
	wp_enqueue_script( 'ks-origin-search-drawer' );

	$config = array(
		'endpoint' => esc_url_raw( rest_url( 'ks-origin/v1/search' ) ),
		'i18n'     => array(
			'searching'    => __( 'Searching…', 'ks-origin' ),
			'products'     => __( 'Products', 'ks-origin' ),
			'categories'   => __( 'Categories', 'ks-origin' ),
			'posts'        => __( 'Posts', 'ks-origin' ),
			'pages'        => __( 'Pages', 'ks-origin' ),
			/* translators: %s: search query */
			'viewAll'      => __( 'Search for “%s”', 'ks-origin' ),
			/* translators: %s: search query */
			'noResults'    => __( 'No results found for “%s”.', 'ks-origin' ),
			/* translators: %s: minimum product price */
			'fromPrice'    => __( 'From %s', 'ks-origin' ),
			/* translators: %d: total number of results */
			'resultsFound' => __( '%d results found', 'ks-origin' ),
			'oneResult'    => __( '1 result found', 'ks-origin' ),
			'errorText'    => __( 'Search is temporarily unavailable. Press Enter to view search results.', 'ks-origin' ),
		),
	);

	wp_add_inline_script(
		'ks-origin-search-drawer',
		'window.ksOriginSearchConfig = ' . wp_json_encode( $config ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'ks_origin_enqueue_search_drawer_assets' );

/**
 * Outputs the `<ks-search-drawer>` shell in `wp_footer`.
 */
function ks_origin_render_search_drawer() {
	if ( ! ks_origin_should_render_search_drawer() ) {
		return;
	}

	$close_svg  = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	$clear_svg  = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	$search_svg = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none"><circle cx="9" cy="9" r="4.75" stroke="currentColor" stroke-width="1.5"/><path d="m12.5 12.5 3.25 3.25" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"/></svg>';
	$is_wc      = function_exists( 'WC' );
	?>
	<ks-search-drawer class="ks-search-drawer-host">
		<dialog
			id="ks-search-drawer"
			class="ks-dialog ks-drawer ks-drawer-right ks-search-drawer"
			aria-labelledby="ks-search-drawer-title"
		>
			<div class="ks-dialog-header">
				<h2 id="ks-search-drawer-title" class="ks-dialog-title">
					<?php esc_html_e( 'Search', 'ks-origin' ); ?>
				</h2>
				<button
					type="button"
					class="ks-dialog-close"
					data-ks-dialog-close
					aria-label="<?php esc_attr_e( 'Close', 'ks-origin' ); ?>"
				>
					<?php echo $close_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
				</button>
			</div>

			<div class="ks-dialog-body">
				<form
					id="ks-search-drawer-form"
					class="ks-search-form"
					action="<?php echo esc_url( home_url( '/' ) ); ?>"
					method="get"
					role="search"
				>
					<?php if ( $is_wc ) : ?>
						<input type="hidden" name="post_type" value="product">
					<?php endif; ?>

					<div class="ks-search-input-wrap">
						<label class="screen-reader-text" for="ks-search-drawer-input">
							<?php esc_html_e( 'Search', 'ks-origin' ); ?>
						</label>
						<input
							id="ks-search-drawer-input"
							class="ks-search-input"
							type="search"
							name="s"
							placeholder="<?php esc_attr_e( 'Start typing to search…', 'ks-origin' ); ?>"
							role="combobox"
							aria-expanded="false"
							aria-controls="ks-search-results"
							aria-haspopup="listbox"
							aria-autocomplete="list"
							autocomplete="off"
							autocapitalize="off"
							autocorrect="off"
							spellcheck="false"
						>

						<button
							type="reset"
							class="ks-search-icon-button ks-search-reset"
							aria-label="<?php esc_attr_e( 'Clear search', 'ks-origin' ); ?>"
							hidden
						>
							<?php echo $clear_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
						</button>

						<button
							type="submit"
							class="ks-search-icon-button ks-search-submit"
							aria-label="<?php esc_attr_e( 'Search', 'ks-origin' ); ?>"
						>
							<span data-ks-search-submit-icon>
								<?php echo $search_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed theme SVG. ?>
							</span>
							<span class="ks-search-spinner-wrap" data-ks-search-spinner aria-hidden="true" hidden>
								<span class="ks-search-spinner"></span>
							</span>
						</button>
					</div>
				</form>

				<div class="ks-search-loading" data-ks-search-loading aria-hidden="true" hidden>
					<?php for ( $i = 0; $i < 4; $i++ ) : ?>
						<div class="ks-search-loading-item">
							<span class="ks-search-loading-media"></span>
							<span class="ks-search-loading-content">
								<span class="ks-search-loading-line"></span>
								<span class="ks-search-loading-line ks-search-loading-line-short"></span>
							</span>
						</div>
					<?php endfor; ?>
				</div>

				<div
					id="ks-search-results"
					class="ks-search-results"
					role="listbox"
					aria-label="<?php esc_attr_e( 'Search suggestions', 'ks-origin' ); ?>"
					data-ks-search-results
					hidden
				></div>

				<p
					class="screen-reader-text"
					role="status"
					aria-live="polite"
					data-ks-search-status
				></p>
			</div>

			<div class="ks-dialog-footer ks-search-footer" data-ks-search-footer hidden>
				<button
					type="submit"
					form="ks-search-drawer-form"
					class="wp-element-button ks-button-accent-outline ks-search-view-all"
				>
					<span data-ks-search-footer-label></span>
				</button>
			</div>
		</dialog>
	</ks-search-drawer>
	<?php
}
add_action( 'wp_footer', 'ks_origin_render_search_drawer' );
