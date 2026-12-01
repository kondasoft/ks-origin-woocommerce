<?php
/**
 * Blog archive enhancements for WordPress core blocks.
 */

/**
 * Adds the configured Posts page ("Blog") to `core/breadcrumbs` on post archives (categories,
 * tags, author, and date archives), matching single post breadcrumbs and giving shoppers a direct
 * link back to the blog index.
 *
 * @param array[] $items Breadcrumb items from `core/breadcrumbs`.
 * @return array[]
 */
function ks_origin_add_blog_archive_breadcrumb( $items ) {
	if ( ! ( is_category() || is_tag() || is_author() || is_date() ) ) {
		return $items;
	}

	$posts_page_id = (int) get_option( 'page_for_posts' );
	if ( ! $posts_page_id ) {
		return $items;
	}

	$blog_url   = get_permalink( $posts_page_id );
	$blog_title = get_the_title( $posts_page_id );
	if ( ! $blog_url || '' === $blog_title ) {
		return $items;
	}

	foreach ( $items as $item ) {
		if ( ! empty( $item['url'] ) && untrailingslashit( $item['url'] ) === untrailingslashit( $blog_url ) ) {
			return $items;
		}
	}

	$home_url   = untrailingslashit( home_url( '/' ) );
	$insert_pos = ( ! empty( $items[0]['url'] ) && untrailingslashit( $items[0]['url'] ) === $home_url ) ? 1 : 0;

	array_splice(
		$items,
		$insert_pos,
		0,
		array(
			array(
				'label' => $blog_title,
				'url'   => $blog_url,
			),
		)
	);

	return $items;
}
add_filter( 'block_core_breadcrumbs_items', 'ks_origin_add_blog_archive_breadcrumb' );
