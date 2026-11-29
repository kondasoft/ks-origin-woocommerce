<?php
/**
 * Registers and renders the KS Origin Product Filters block (`ks-origin/product-filters`).
 *
 * Uses KS Origin's native `<dialog>` drawer (modeled after Shopify KS Origin's `facets-dialog`)
 * while delegating actual product filtering to WooCommerce's native archive query parameters
 * (`filter_stock_status`, `min_price`, `max_price`, `filter_<attribute>`, `query_type_<attribute>`).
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
				'showAttributes'   => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			'render_callback' => 'ks_origin_render_product_filters_block',
		)
	);
}
add_action( 'init', 'ks_origin_register_product_filters_block' );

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
	$show_attributes   = ! isset( $attributes['showAttributes'] ) || (bool) $attributes['showAttributes'];

	if ( ! $show_availability && ! $show_price && ! $show_attributes ) {
		return '';
	}

	// Current filter state from WooCommerce's standard URL query params.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$raw_stock = isset( $_GET['filter_stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_stock_status'] ) ) : '';
	$min_price = isset( $_GET['min_price'] ) && '' !== $_GET['min_price'] ? sanitize_text_field( wp_unslash( $_GET['min_price'] ) ) : '';
	$max_price = isset( $_GET['max_price'] ) && '' !== $_GET['max_price'] ? sanitize_text_field( wp_unslash( $_GET['max_price'] ) ) : '';
	$orderby   = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
	$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';

	$stock_options = wc_get_product_stock_status_options();
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		unset( $stock_options['outofstock'] );
	}

	$selected_stock = array_values(
		array_intersect(
			array_filter( array_map( 'trim', explode( ',', $raw_stock ) ) ),
			array_keys( $stock_options )
		)
	);

	$filter_params_to_remove = array( 'filter_stock_status', 'min_price', 'max_price', 'paged' );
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

			$attribute_facets[] = array(
				'name'             => $attr_name,
				'label'            => '' !== $attribute->attribute_label ? $attribute->attribute_label : $attr_name,
				'param'            => $param_name,
				'query_type_param' => $query_type_param,
				'terms'            => $terms,
				'selected'         => $selected,
			);
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( ! ( $show_availability && ! empty( $stock_options ) ) && ! $show_price && empty( $attribute_facets ) ) {
		return '';
	}

	wp_enqueue_style( 'ks-origin-dialog-lazy' );
	wp_enqueue_style( 'ks-origin-filters-lazy' );
	wp_enqueue_script( 'ks-origin-dialog' );
	wp_enqueue_script( 'ks-origin-collapse' );
	wp_enqueue_script( 'ks-origin-product-filters' );

	$filter_params_to_remove = array( 'filter_stock_status', 'min_price', 'max_price', 'paged' );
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

			$attribute_facets[] = array(
				'name'             => $attr_name,
				'label'            => '' !== $attribute->attribute_label ? $attribute->attribute_label : $attr_name,
				'param'            => $param_name,
				'query_type_param' => $query_type_param,
				'terms'            => $terms,
				'selected'         => $selected,
			);
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( ! ( $show_availability && ! empty( $stock_options ) ) && ! $show_price && empty( $attribute_facets ) ) {
		return '';
	}

	wp_enqueue_style( 'ks-origin-dialog-lazy' );
	wp_enqueue_style( 'ks-origin-filters-lazy' );
	wp_enqueue_script( 'ks-origin-dialog' );
	wp_enqueue_script( 'ks-origin-product-filters' );

	$availability_active_count = count( $selected_stock );
	$price_active_count        = ( '' !== $min_price || '' !== $max_price ) ? 1 : 0;
	$active_count              = ( $show_availability ? $availability_active_count : 0 ) + ( $show_price ? $price_active_count : 0 ) + $attributes_active_count;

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
						<?php if ( $show_availability && ! empty( $stock_options ) ) : ?>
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
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="filter_stock_status"
														value="<?php echo esc_attr( $status_key ); ?>"
														data-ks-filter-param="filter_stock_status"
														<?php checked( in_array( $status_key, $selected_stock, true ) ); ?>
													>
													<span><?php echo esc_html( $status_label ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						<?php endif; ?>

						<?php if ( $show_price ) : ?>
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
													placeholder="0"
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
													placeholder=""
												>
											</span>
										</label>
									</div>
								</div>
							</details>
						<?php endif; ?>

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
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="<?php echo esc_attr( $facet['param'] ); ?>"
														value="<?php echo esc_attr( $term->slug ); ?>"
														data-ks-filter-param="<?php echo esc_attr( $facet['param'] ); ?>"
														data-ks-filter-query-type="<?php echo esc_attr( $facet['query_type_param'] ); ?>"
														<?php checked( in_array( $term->slug, $facet['selected'], true ) ); ?>
													>
													<span><?php echo esc_html( $term->name ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
						<?php endforeach; ?>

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
											<li>
												<label class="ks-facet-option">
													<input
														type="checkbox"
														name="<?php echo esc_attr( $facet['param'] ); ?>"
														value="<?php echo esc_attr( $term->slug ); ?>"
														data-ks-filter-param="<?php echo esc_attr( $facet['param'] ); ?>"
														data-ks-filter-query-type="<?php echo esc_attr( $facet['query_type_param'] ); ?>"
														<?php checked( in_array( $term->slug, $facet['selected'], true ) ); ?>
													>
													<span><?php echo esc_html( $term->name ); ?></span>
												</label>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							</details>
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
