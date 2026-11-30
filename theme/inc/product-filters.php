<?php
/**
 * Registers and renders the KS Origin Product Filters block (`ks-origin/product-filters`).
 *
 * Uses KS Origin's native `<dialog>` drawer (modeled after Shopify KS Origin's `facets-dialog`)
 * while delegating actual product filtering to WooCommerce's native archive query parameters
 * (`filter_stock_status`, `min_price`, `max_price`, `categories`, `brands`, `filter_<attribute>`,
 * `query_type_<attribute>`, `rating_filter`).
 */

/**
 * Registers the dynamic Product Filters block.
 */
function ks_origin_register_product_filters_block() {
	register_block_type(
		'ks-origin/product-filters',
		array(
			'api_version'     => 3,
			'title'           => __( 'Product Filters (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'supports'        => array( 'html' => false ),
			'attributes'      => array(
				'showAvailability' => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showPrice'        => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showCategories'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showBrands'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showAttributes'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'showRating'       => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'filterOrder'      => array(
					'type'    => 'array',
					'default' => array( 'categories', 'attributes', 'brands', 'rating', 'availability', 'price' ),
					'items'   => array(
						'type' => 'string',
					),
				),
			),
			'render_callback' => 'ks_origin_render_product_filters_block',
		)
	);

	register_block_type(
		'ks-origin/active-filters',
		array(
			'api_version'     => 3,
			'title'           => __( 'Active Product Filters (KS Origin)', 'ks-origin' ),
			'category'        => 'theme',
			'supports'        => array(
				'align' => array( 'wide', 'full' ),
				'html'  => false,
			),
			'render_callback' => 'ks_origin_render_active_filters_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_filters_block' );

/**
 * Prevents WooCommerce from redirecting a filtered product search to a single product page when
 * narrowing filters down to one match, which would break live filter updates in the drawer.
 *
 * @param bool $redirect Whether WooCommerce should redirect single search results.
 * @return bool
 */
function ks_origin_prevent_filtered_search_redirect( $redirect ) {
	if ( ! $redirect ) {
		return false;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	foreach ( array_keys( $_GET ) as $key ) {
		if (
			in_array( $key, array( 'min_price', 'max_price', 'rating_filter', 'categories', 'brands' ), true ) ||
			str_starts_with( $key, 'filter_' )
		) {
			return false;
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	return $redirect;
}
add_filter( 'woocommerce_redirect_single_search_result', 'ks_origin_prevent_filtered_search_redirect' );

/**
 * Returns WooCommerce's contextual FilterData helper when available, or null on fallback.
 *
 * Uses WooCommerce's built-in FilterDataProvider + QueryClauses (which power WooCommerce's own
 * Product Filters blocks and CacheController) so option counts and archive price bounds match
 * the active archive/search/filter query without custom SQL.
 *
 * @return object|null
 */
function ks_origin_get_product_filter_data() {
	if (
		! function_exists( 'wc_get_container' ) ||
		! class_exists( '\Automattic\WooCommerce\Internal\ProductFilters\FilterDataProvider' ) ||
		! class_exists( '\Automattic\WooCommerce\Internal\ProductFilters\QueryClauses' )
	) {
		return null;
	}

	try {
		$container = wc_get_container();
		return $container
			->get( \Automattic\WooCommerce\Internal\ProductFilters\FilterDataProvider::class )
			->with( $container->get( \Automattic\WooCommerce\Internal\ProductFilters\QueryClauses::class ) );
	} catch ( \Throwable $e ) {
		return null;
	}
}

/**
 * Renders the Product Filters toolbar trigger and right-hand `<dialog>` drawer.
 *
 * @param array $attributes Block attributes.
 * @return string Block HTML.
 */
function ks_origin_render_product_filters_block( $attributes ) {
	if ( ! function_exists( 'is_shop' ) || ! function_exists( 'wc_get_product_stock_status_options' ) ) {
		return '';
	}

	$is_product_archive = is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
	if ( ! $is_product_archive ) {
		return '';
	}

	$show_availability = ! isset( $attributes['showAvailability'] ) || (bool) $attributes['showAvailability'];
	$show_price        = ! isset( $attributes['showPrice'] ) || (bool) $attributes['showPrice'];
	$show_categories   = ! isset( $attributes['showCategories'] ) || (bool) $attributes['showCategories'];
	$show_brands       = ! isset( $attributes['showBrands'] ) || (bool) $attributes['showBrands'];
	$show_attributes   = ! isset( $attributes['showAttributes'] ) || (bool) $attributes['showAttributes'];
	$show_rating       = ! isset( $attributes['showRating'] ) || (bool) $attributes['showRating'];

	if ( ! $show_availability && ! $show_price && ! $show_categories && ! $show_brands && ! $show_attributes && ! $show_rating ) {
		return '';
	}

	// Current filter state from WooCommerce's standard URL query params.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$raw_stock      = isset( $_GET['filter_stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_stock_status'] ) ) : '';
	$raw_rating     = isset( $_GET['rating_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['rating_filter'] ) ) : '';
	$raw_categories = isset( $_GET['categories'] ) ? sanitize_text_field( wp_unslash( $_GET['categories'] ) ) : '';
	$raw_brands     = isset( $_GET['brands'] ) ? sanitize_text_field( wp_unslash( $_GET['brands'] ) ) : '';
	$min_price      = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? sanitize_text_field( wp_unslash( $_GET['min_price'] ) ) : '';
	$max_price      = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? sanitize_text_field( wp_unslash( $_GET['max_price'] ) ) : '';
	$orderby        = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
	$search         = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$post_type      = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';

	global $wp_query;
	// Strip empty WP_Query defaults (like `name => ''`, `p => 0`) to match ProductCollectionUtils::get_query_vars().
	$query_vars  = isset( $wp_query->query_vars ) && is_array( $wp_query->query_vars ) ? array_filter( $wp_query->query_vars ) : array();
	$filter_data = ks_origin_get_product_filter_data();

	$stock_options = wc_get_product_stock_status_options();
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		unset( $stock_options['outofstock'] );
	}

	$stock_counts = null;
	if ( $filter_data && $show_availability && ! empty( $stock_options ) ) {
		$stock_qv = $query_vars;
		unset( $stock_qv['filter_stock_status'] );
		$stock_counts = $filter_data->get_stock_status_counts( $stock_qv, array_keys( $stock_options ) );
	}

	$selected_stock = array_values(
		array_intersect(
			array_filter( array_map( 'trim', explode( ',', $raw_stock ) ) ),
			array_keys( $stock_options )
		)
	);

	$selected_ratings = array_values(
		array_intersect(
			array_map( 'absint', explode( ',', $raw_rating ) ),
			array( 1, 2, 3, 4, 5 )
		)
	);

	$rating_counts = null;
	if ( $filter_data && $show_rating ) {
		$rating_qv = $query_vars;
		unset( $rating_qv['rating_filter'] );
		$rating_counts = $filter_data->get_rating_counts( $rating_qv );
	}
	$rating_options = array();
	if ( $show_rating && ( ! function_exists( 'wc_review_ratings_enabled' ) || wc_review_ratings_enabled() ) ) {
		for ( $rating = 5; $rating >= 1; $rating-- ) {
			if ( is_array( $rating_counts ) ) {
				$count = (int) ( $rating_counts[ $rating ] ?? 0 );
			} else {
				$term  = get_term_by( 'slug', 'rated-' . $rating, 'product_visibility' );
				$count = $term ? (int) $term->count : 0;
			}
			if ( $count > 0 || in_array( $rating, $selected_ratings, true ) ) {
				$rating_options[ $rating ] = $count;
			}
		}
	}

	$price_min_placeholder = '0';
	$price_max_placeholder = '';
	if ( $filter_data && $show_price ) {
		$price_qv = $query_vars;
		unset( $price_qv['min_price'], $price_qv['max_price'] );
		$price_bounds = $filter_data->get_filtered_price( $price_qv );
		if ( is_array( $price_bounds ) ) {
			if ( isset( $price_bounds['min_price'] ) && null !== $price_bounds['min_price'] ) {
				$price_min_placeholder = (string) (int) floor( (float) $price_bounds['min_price'] );
			}
			if ( isset( $price_bounds['max_price'] ) && null !== $price_bounds['max_price'] ) {
				$price_max_placeholder = (string) (int) ceil( (float) $price_bounds['max_price'] );
			}
		}
	}

	$taxonomy_facets        = array();
	$taxonomies_active_count = 0;

	$taxonomy_configs = array(
		array(
			'enabled'  => $show_categories,
			'taxonomy' => 'product_cat',
			'param'    => 'categories',
			'label'    => __( 'Categories', 'ks-origin' ),
			'raw'      => $raw_categories,
		),
		array(
			'enabled'  => $show_brands,
			'taxonomy' => 'product_brand',
			'param'    => 'brands',
			'label'    => __( 'Brands', 'ks-origin' ),
			'raw'      => $raw_brands,
		),
	);

	foreach ( $taxonomy_configs as $config ) {
		if ( ! $config['enabled'] || ! taxonomy_exists( $config['taxonomy'] ) || is_tax( $config['taxonomy'] ) ) {
			continue;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $config['taxonomy'],
				'hide_empty' => true,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			continue;
		}

		$term_slugs = wp_list_pluck( $terms, 'slug' );
		$selected   = array_values(
			array_intersect(
				array_filter( array_map( 'sanitize_title', explode( ',', $config['raw'] ) ) ),
				$term_slugs
			)
		);

		$taxonomies_active_count += count( $selected );

		$tax_counts = null;
		if ( $filter_data ) {
			$tax_qv = $query_vars;
			unset( $tax_qv[ $config['param'] ] );
			$tax_counts = $filter_data->get_taxonomy_counts( $tax_qv, $config['taxonomy'] );
		}

		$taxonomy_facets[ $config['param'] ] = array(
			'key'      => $config['param'],
			'label'    => $config['label'],
			'param'    => $config['param'],
			'terms'    => $terms,
			'selected' => $selected,
			'counts'   => $tax_counts,
		);
	}

	$filter_params_to_remove = array( 'filter_stock_status', 'rating_filter', 'categories', 'brands', 'min_price', 'max_price', 'paged' );
	$attribute_facets        = array();
	$attributes_active_count = 0;

	if ( $show_attributes && function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$attr_name = $attribute->attribute_name;
			$taxonomy  = wc_attribute_taxonomy_name( $attr_name );

			if ( ! taxonomy_exists( $taxonomy ) || is_tax( $taxonomy ) ) {
				continue;
			}

			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => true,
				)
			);

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$param_name               = 'filter_' . $attr_name;
			$query_type_param         = 'query_type_' . $attr_name;
			$filter_params_to_remove[] = $param_name;
			$filter_params_to_remove[] = $query_type_param;

			$raw_attr   = isset( $_GET[ $param_name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_name ] ) ) : '';
			$term_slugs = wp_list_pluck( $terms, 'slug' );
			$selected   = array_values(
				array_intersect(
					array_filter( array_map( 'sanitize_title', explode( ',', $raw_attr ) ) ),
					$term_slugs
				)
			);

			$attributes_active_count += count( $selected );

			$attr_counts = null;
			if ( $filter_data ) {
				$attr_qv = $query_vars;
				unset( $attr_qv[ $param_name ], $attr_qv[ $query_type_param ] );
				$attr_counts = $filter_data->get_attribute_counts( $attr_qv, $taxonomy );
			}

			$attribute_facets[] = array(
				'name'             => $attr_name,
				'label'            => '' !== $attribute->attribute_label ? $attribute->attribute_label : $attr_name,
				'param'            => $param_name,
				'query_type_param' => $query_type_param,
				'terms'            => $terms,
				'selected'         => $selected,
				'counts'           => $attr_counts,
			);
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( ! ( $show_availability && ! empty( $stock_options ) ) && ! $show_price && empty( $taxonomy_facets ) && empty( $attribute_facets ) && empty( $rating_options ) ) {
		return '';
	}

	wp_enqueue_style( 'ks-origin-dialog-lazy' );
	wp_enqueue_style( 'ks-origin-filters-lazy' );
	wp_enqueue_script( 'ks-origin-dialog' );
	wp_enqueue_script( 'ks-origin-collapse' );
	wp_enqueue_script( 'ks-origin-product-filters' );

	$availability_active_count = count( $selected_stock );
	$price_active_count        = ( '' !== $min_price || '' !== $max_price ) ? 1 : 0;
	$rating_active_count       = count( $selected_ratings );
	$active_count              = ( $show_availability ? $availability_active_count : 0 ) + ( $show_price ? $price_active_count : 0 ) + $taxonomies_active_count + $attributes_active_count + ( $show_rating ? $rating_active_count : 0 );

	$form_action = get_pagenum_link( 1, false );
	$form_action = remove_query_arg( $filter_params_to_remove, $form_action );

	$clear_url = $form_action;
	if ( '' !== $orderby ) {
		$clear_url = add_query_arg( 'orderby', $orderby, $clear_url );
	}

	global $wp_query;
	$found_posts     = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
	$currency_symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, get_bloginfo( 'charset' ) );

	$dialog_id = wp_unique_id( 'ks-filters-dialog-' );
	$title_id  = $dialog_id . '-title';

	$chevron_svg = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
	$close_svg   = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';

	$default_order = array( 'categories', 'attributes', 'brands', 'rating', 'availability', 'price' );
	$raw_order     = isset( $attributes['filterOrder'] ) && is_array( $attributes['filterOrder'] ) ? $attributes['filterOrder'] : array();
	$filter_order  = array_values( array_unique( array_intersect( $raw_order, $default_order ) ) );
	foreach ( $default_order as $group_key ) {
		if ( ! in_array( $group_key, $filter_order, true ) ) {
			$filter_order[] = $group_key;
		}
	}

	ob_start();
	?>
	<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<button
			type="button"
			class="ks-filters-trigger"
			data-ks-dialog-open="<?php echo esc_attr( $dialog_id ); ?>"
			aria-controls="<?php echo esc_attr( $dialog_id ); ?>"
		>
			<span class="ks-filter-mobile-label"><?php esc_html_e( 'Filters', 'ks-origin' ); ?></span>
			<span class="ks-filter-desktop-label"><?php esc_html_e( 'Filter products', 'ks-origin' ); ?></span>
			<?php if ( $active_count > 0 ) : ?>
				<span class="ks-filters-count" aria-hidden="true">(<?php echo esc_html( (string) $active_count ); ?>)</span>
				<span class="screen-reader-text">
					<?php
					/* translators: %d: number of active filters. */
					echo esc_html( sprintf( _n( '%d active filter', '%d active filters', $active_count, 'ks-origin' ), $active_count ) );
					?>
				</span>
			<?php endif; ?>
		</button>

		<dialog
			id="<?php echo esc_attr( $dialog_id ); ?>"
			class="ks-dialog ks-drawer ks-drawer-right ks-filters-dialog"
			aria-labelledby="<?php echo esc_attr( $title_id ); ?>"
		>
			<div class="ks-dialog-header">
				<h2 id="<?php echo esc_attr( $title_id ); ?>" class="ks-dialog-title">
					<?php esc_html_e( 'Filters', 'ks-origin' ); ?>
				</h2>
				<button
					type="button"
					class="ks-dialog-close"
					data-ks-dialog-close
					aria-label="<?php esc_attr_e( 'Close', 'ks-origin' ); ?>"
				>
					<?php echo $close_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>

			<form
				class="ks-filters-form"
				method="get"
				action="<?php echo esc_url( $form_action ); ?>"
				data-ks-filters-form
			>
				<?php if ( '' !== $orderby ) : ?>
					<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
				<?php endif; ?>
				<?php if ( '' !== $search ) : ?>
					<input type="hidden" name="s" value="<?php echo esc_attr( $search ); ?>">
				<?php endif; ?>
				<?php if ( '' !== $post_type ) : ?>
					<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>">
				<?php endif; ?>

				<div class="ks-dialog-body ks-filters-body">
					<div class="ks-facets-groups">
						<?php foreach ( $filter_order as $group_key ) : ?>
							<?php if ( 'availability' === $group_key && $show_availability && ! empty( $stock_options ) ) : ?>
							<details class="ks-facet" data-ks-collapse data-ks-facet="availability" open>
								<summary class="ks-facet-summary">
									<span data-ks-facet-label>
										<?php esc_html_e( 'Availability', 'ks-origin' ); ?>
										<?php if ( $availability_active_count > 0 ) : ?>
											(<?php echo esc_html( (string) $availability_active_count ); ?>)
										<?php endif; ?>
									</span>
									<span class="ks-facet-chevron"><?php echo $chevron_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</summary>
								<div class="ks-facet-content">
									<ul class="ks-facet-list">
										<?php foreach ( $stock_options as $status_key => $status_label ) : ?>
											<?php
											$is_checked = in_array( $status_key, $selected_stock, true );
											$count      = is_array( $stock_counts ) ? (int) ( $stock_counts[ $status_key ] ?? 0 ) : null;
											?>
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="filter_stock_status"
														value="<?php echo esc_attr( $status_key ); ?>"
														data-ks-filter-param="filter_stock_status"
														<?php checked( $is_checked ); ?>
														<?php disabled( ! $is_checked && 0 === $count ); ?>
													>
													<span><?php echo esc_html( $status_label ); ?></span>
													<?php if ( null !== $count ) : ?>
														<span class="ks-facet-option-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
													<?php endif; ?>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						<?php elseif ( 'price' === $group_key && $show_price ) : ?>
							<?php
							$range_min     = (int) $price_min_placeholder;
							$range_max     = '' !== $price_max_placeholder ? (int) $price_max_placeholder : 0;
							$range_min_val = '' !== $min_price ? max( $range_min, min( $range_max, (int) floor( (float) $min_price ) ) ) : $range_min;
							$range_max_val = '' !== $max_price ? max( $range_min, min( $range_max, (int) ceil( (float) $max_price ) ) ) : $range_max;
							if ( $range_min_val > $range_max_val ) {
								$range_min_val = $range_max_val;
							}
							?>
							<details class="ks-facet" data-ks-collapse data-ks-facet="price" open>
								<summary class="ks-facet-summary">
									<span data-ks-facet-label>
										<?php esc_html_e( 'Price', 'ks-origin' ); ?>
										<?php if ( $price_active_count > 0 ) : ?>
											(1)
										<?php endif; ?>
									</span>
									<span class="ks-facet-chevron"><?php echo $chevron_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</summary>
								<div class="ks-facet-content">
									<ks-price-range
										class="ks-facet-price"
										data-ks-price-range
										data-ks-price-min="<?php echo esc_attr( (string) $range_min ); ?>"
										data-ks-price-max="<?php echo esc_attr( (string) $range_max ); ?>"
									>
										<div class="ks-facet-price-range">
											<label class="ks-facet-price-field">
												<span><?php esc_html_e( 'From', 'ks-origin' ); ?></span>
												<span class="ks-facet-price-input">
													<span class="ks-facet-price-currency" aria-hidden="true"><?php echo esc_html( $currency_symbol ); ?></span>
													<input
														type="number"
														class="ks-input-sm"
														name="min_price"
														min="0"
														step="any"
														inputmode="decimal"
														value="<?php echo esc_attr( $min_price ); ?>"
														placeholder="<?php echo esc_attr( $price_min_placeholder ); ?>"
														data-ks-price-input="min"
													>
												</span>
											</label>

											<label class="ks-facet-price-field">
												<span><?php esc_html_e( 'To', 'ks-origin' ); ?></span>
												<span class="ks-facet-price-input">
													<span class="ks-facet-price-currency" aria-hidden="true"><?php echo esc_html( $currency_symbol ); ?></span>
													<input
														type="number"
														class="ks-input-sm"
														name="max_price"
														min="0"
														step="any"
														inputmode="decimal"
														value="<?php echo esc_attr( $max_price ); ?>"
														placeholder="<?php echo esc_attr( $price_max_placeholder ); ?>"
														data-ks-price-input="max"
													>
												</span>
											</label>
										</div>

										<?php if ( $range_max > $range_min ) : ?>
											<div class="ks-facet-price-slider">
												<input
													type="range"
													value="<?php echo esc_attr( (string) $range_min_val ); ?>"
													min="<?php echo esc_attr( (string) $range_min ); ?>"
													max="<?php echo esc_attr( (string) $range_max_val ); ?>"
													step="1"
													data-ks-range-type="min"
													aria-label="<?php esc_attr_e( 'From', 'ks-origin' ); ?>"
												>
												<input
													type="range"
													value="<?php echo esc_attr( (string) $range_max_val ); ?>"
													min="<?php echo esc_attr( (string) $range_min_val ); ?>"
													max="<?php echo esc_attr( (string) $range_max ); ?>"
													step="1"
													data-ks-range-type="max"
													aria-label="<?php esc_attr_e( 'To', 'ks-origin' ); ?>"
												>
											</div>
										<?php endif; ?>
									</ks-price-range>
								</div>
							</details>
						<?php elseif ( ( 'categories' === $group_key || 'brands' === $group_key ) && isset( $taxonomy_facets[ $group_key ] ) ) : ?>
							<?php
							$facet              = $taxonomy_facets[ $group_key ];
							$facet_active_count = count( $facet['selected'] );
							?>
							<details class="ks-facet" data-ks-collapse data-ks-facet="<?php echo esc_attr( $facet['key'] ); ?>" open>
								<summary class="ks-facet-summary">
									<span data-ks-facet-label>
										<?php echo esc_html( $facet['label'] ); ?>
										<?php if ( $facet_active_count > 0 ) : ?>
											(<?php echo esc_html( (string) $facet_active_count ); ?>)
										<?php endif; ?>
									</span>
									<span class="ks-facet-chevron"><?php echo $chevron_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</summary>
								<div class="ks-facet-content">
									<ul class="ks-facet-list">
										<?php foreach ( $facet['terms'] as $term ) : ?>
											<?php
											$is_checked = in_array( $term->slug, $facet['selected'], true );
											$count      = is_array( $facet['counts'] ) ? (int) ( $facet['counts'][ $term->term_id ] ?? 0 ) : (int) $term->count;
											?>
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="<?php echo esc_attr( $facet['param'] ); ?>"
														value="<?php echo esc_attr( $term->slug ); ?>"
														data-ks-filter-param="<?php echo esc_attr( $facet['param'] ); ?>"
														<?php checked( $is_checked ); ?>
														<?php disabled( ! $is_checked && 0 === $count ); ?>
													>
													<span><?php echo esc_html( $term->name ); ?></span>
													<span class="ks-facet-option-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						<?php elseif ( 'attributes' === $group_key ) : ?>
							<?php foreach ( $attribute_facets as $facet ) : ?>
							<?php $facet_active_count = count( $facet['selected'] ); ?>
							<details class="ks-facet" data-ks-collapse data-ks-facet="<?php echo esc_attr( 'attribute-' . $facet['name'] ); ?>" open>
								<summary class="ks-facet-summary">
									<span data-ks-facet-label>
										<?php echo esc_html( $facet['label'] ); ?>
										<?php if ( $facet_active_count > 0 ) : ?>
											(<?php echo esc_html( (string) $facet_active_count ); ?>)
										<?php endif; ?>
									</span>
									<span class="ks-facet-chevron"><?php echo $chevron_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</summary>
								<div class="ks-facet-content">
									<ul class="ks-facet-list">
										<?php foreach ( $facet['terms'] as $term ) : ?>
											<?php
											$is_checked = in_array( $term->slug, $facet['selected'], true );
											$count      = is_array( $facet['counts'] ) ? (int) ( $facet['counts'][ $term->term_id ] ?? 0 ) : (int) $term->count;
											?>
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="<?php echo esc_attr( $facet['param'] ); ?>"
														value="<?php echo esc_attr( $term->slug ); ?>"
														data-ks-filter-param="<?php echo esc_attr( $facet['param'] ); ?>"
														data-ks-filter-query-type="<?php echo esc_attr( $facet['query_type_param'] ); ?>"
														<?php checked( $is_checked ); ?>
														<?php disabled( ! $is_checked && 0 === $count ); ?>
													>
													<span><?php echo esc_html( $term->name ); ?></span>
													<span class="ks-facet-option-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
							<?php endforeach; ?>
						<?php elseif ( 'rating' === $group_key && ! empty( $rating_options ) ) : ?>
							<details class="ks-facet" data-ks-collapse data-ks-facet="rating" open>
								<summary class="ks-facet-summary">
									<span data-ks-facet-label>
										<?php esc_html_e( 'Rating', 'ks-origin' ); ?>
										<?php if ( $rating_active_count > 0 ) : ?>
											(<?php echo esc_html( (string) $rating_active_count ); ?>)
										<?php endif; ?>
									</span>
									<span class="ks-facet-chevron"><?php echo $chevron_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</summary>
								<div class="ks-facet-content">
									<ul class="ks-facet-list">
										<?php foreach ( $rating_options as $rating => $count ) : ?>
											<?php $is_checked = in_array( $rating, $selected_ratings, true ); ?>
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="rating_filter"
														value="<?php echo esc_attr( (string) $rating ); ?>"
														data-ks-filter-param="rating_filter"
														<?php checked( $is_checked ); ?>
														<?php disabled( ! $is_checked && 0 === $count ); ?>
													>
													<span class="ks-facet-stars" style="--ks-rating: <?php echo esc_attr( (string) $rating ); ?>;" aria-hidden="true"></span>
													<span class="screen-reader-text">
														<?php
														/* translators: %d: star rating out of 5. */
														echo esc_html( sprintf( __( 'Rated %d out of 5', 'ks-origin' ), $rating ) );
														?>
													</span>
													<span class="ks-facet-option-count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="ks-dialog-footer ks-filters-actions">
					<button type="submit" class="wp-element-button">
						<?php
						/* translators: %s: number of matching products. */
						echo esc_html( sprintf( _n( 'Show %s product', 'Show %s products', $found_posts, 'ks-origin' ), number_format_i18n( $found_posts ) ) );
						?>
					</button>
					<?php if ( $active_count > 0 ) : ?>
						<a href="<?php echo esc_url( $clear_url ); ?>" class="ks-filters-clear">
							<?php esc_html_e( 'Clear filters', 'ks-origin' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</form>
		</dialog>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Builds a URL with one value removed from a comma-separated WooCommerce filter query param.
 *
 * @param string $base_url         Current archive URL with active query params.
 * @param string $param            Query parameter name (e.g. `filter_color`).
 * @param string $value_to_remove  Value to remove from the comma-separated list.
 * @param string $query_type_param Optional `query_type_<attribute>` parameter to clear when <= 1 value remains.
 * @return string Updated URL.
 */
function ks_origin_remove_filter_value_url( $base_url, $param, $value_to_remove, $query_type_param = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$raw    = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';
	$values = array_values(
		array_filter(
			array_map( 'trim', explode( ',', $raw ) ),
			static function ( $val ) use ( $value_to_remove ) {
				return '' !== $val && $val !== $value_to_remove;
			}
		)
	);

	if ( empty( $values ) ) {
		$to_remove = array( $param );
		if ( '' !== $query_type_param ) {
			$to_remove[] = $query_type_param;
		}
		return remove_query_arg( $to_remove, $base_url );
	}

	$url = add_query_arg( $param, implode( ',', $values ), $base_url );
	if ( count( $values ) <= 1 && '' !== $query_type_param ) {
		$url = remove_query_arg( $query_type_param, $url );
	}

	return $url;
}

/**
 * Renders removable active filter chips below the Collection Toolbar (`ks-origin/active-filters`).
 *
 * Always prints its wrapper element (with `hidden` when no filters are active) so live `fetch()`
 * updates in `product-filters.js` can populate and clear chips in place.
 *
 * @return string Block HTML.
 */
function ks_origin_render_active_filters_block() {
	if ( ! function_exists( 'is_shop' ) || ! function_exists( 'wc_get_product_stock_status_options' ) ) {
		return '';
	}

	$is_product_archive = is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
	if ( ! $is_product_archive ) {
		return '';
	}

	$base_url     = remove_query_arg( 'paged', get_pagenum_link( 1, false ) );
	$clear_params = array( 'filter_stock_status', 'min_price', 'max_price', 'categories', 'brands', 'rating_filter', 'paged' );
	$chips        = array();

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$raw_stock = isset( $_GET['filter_stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_stock_status'] ) ) : '';
	if ( '' !== $raw_stock ) {
		$stock_options = wc_get_product_stock_status_options();
		foreach ( array_filter( array_map( 'trim', explode( ',', $raw_stock ) ) ) as $status_key ) {
			if ( isset( $stock_options[ $status_key ] ) ) {
				$chips[] = array(
					'label'      => sprintf( '%s: %s', __( 'Availability', 'ks-origin' ), $stock_options[ $status_key ] ),
					'remove_url' => ks_origin_remove_filter_value_url( $base_url, 'filter_stock_status', $status_key ),
				);
			}
		}
	}

	$min_price = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? sanitize_text_field( wp_unslash( $_GET['min_price'] ) ) : '';
	$max_price = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? sanitize_text_field( wp_unslash( $_GET['max_price'] ) ) : '';
	if ( '' !== $min_price || '' !== $max_price ) {
		$currency = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, get_bloginfo( 'charset' ) );
		if ( '' !== $min_price && '' !== $max_price ) {
			$price_text = sprintf( '%s%s – %s%s', $currency, $min_price, $currency, $max_price );
		} elseif ( '' !== $min_price ) {
			/* translators: %s: formatted minimum price. */
			$price_text = sprintf( __( 'From %s', 'ks-origin' ), $currency . $min_price );
		} else {
			/* translators: %s: formatted maximum price. */
			$price_text = sprintf( __( 'Up to %s', 'ks-origin' ), $currency . $max_price );
		}
		$chips[] = array(
			'label'      => sprintf( '%s: %s', __( 'Price', 'ks-origin' ), $price_text ),
			'remove_url' => remove_query_arg( array( 'min_price', 'max_price' ), $base_url ),
		);
	}

	$taxonomy_map = array(
		'categories' => array(
			'taxonomy' => 'product_cat',
			'label'    => __( 'Categories', 'ks-origin' ),
		),
		'brands'     => array(
			'taxonomy' => 'product_brand',
			'label'    => __( 'Brands', 'ks-origin' ),
		),
	);
	foreach ( $taxonomy_map as $param => $config ) {
		$raw = isset( $_GET[ $param ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param ] ) ) : '';
		if ( '' === $raw || ! taxonomy_exists( $config['taxonomy'] ) ) {
			continue;
		}
		foreach ( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) as $slug ) {
			$term = get_term_by( 'slug', $slug, $config['taxonomy'] );
			if ( $term && ! is_wp_error( $term ) ) {
				$chips[] = array(
					'label'      => sprintf( '%s: %s', $config['label'], $term->name ),
					'remove_url' => ks_origin_remove_filter_value_url( $base_url, $param, $slug ),
				);
			}
		}
	}

	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$attr_name        = $attribute->attribute_name;
			$param_name       = 'filter_' . $attr_name;
			$query_type_param = 'query_type_' . $attr_name;
			$clear_params[]   = $param_name;
			$clear_params[]   = $query_type_param;

			$raw = isset( $_GET[ $param_name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $param_name ] ) ) : '';
			if ( '' === $raw ) {
				continue;
			}
			$taxonomy = wc_attribute_taxonomy_name( $attr_name );
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$attr_label = '' !== $attribute->attribute_label ? $attribute->attribute_label : $attr_name;
			foreach ( array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) ) as $slug ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					$chips[] = array(
						'label'      => sprintf( '%s: %s', $attr_label, $term->name ),
						'remove_url' => ks_origin_remove_filter_value_url( $base_url, $param_name, $slug, $query_type_param ),
					);
				}
			}
		}
	}

	$raw_rating = isset( $_GET['rating_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['rating_filter'] ) ) : '';
	if ( '' !== $raw_rating ) {
		foreach ( array_intersect( array_map( 'absint', explode( ',', $raw_rating ) ), array( 1, 2, 3, 4, 5 ) ) as $rating ) {
			$chips[] = array(
				/* translators: %d: star rating out of 5. */
				'label'      => sprintf( __( 'Rating: %d/5', 'ks-origin' ), $rating ),
				'remove_url' => ks_origin_remove_filter_value_url( $base_url, 'rating_filter', (string) $rating ),
			);
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$clear_url  = remove_query_arg( $clear_params, $base_url );
	$remove_svg = '<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>';

	$wrapper_attrs = array(
		'data-ks-active-filters' => '',
	);
	if ( empty( $chips ) ) {
		$wrapper_attrs['hidden'] = 'hidden';
	}

	ob_start();
	?>
	<div <?php echo get_block_wrapper_attributes( $wrapper_attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php foreach ( $chips as $chip ) : ?>
			<a
				href="<?php echo esc_url( $chip['remove_url'] ); ?>"
				class="ks-active-filter-chip"
				data-ks-filter-remove
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: active filter label. */ __( 'Remove %s', 'ks-origin' ), $chip['label'] ) ); ?>"
			>
				<span><?php echo esc_html( $chip['label'] ); ?></span>
				<span class="ks-active-filter-chip-remove"><?php echo $remove_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			</a>
		<?php endforeach; ?>

		<?php if ( count( $chips ) > 1 ) : ?>
			<a href="<?php echo esc_url( $clear_url ); ?>" class="ks-active-filters-clear" data-ks-filter-remove>
				<?php esc_html_e( 'Clear all', 'ks-origin' ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
