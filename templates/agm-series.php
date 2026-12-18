<?php
/**
 * Page of a sermon series (/sermons/series/<slug>/). Loaded by includes/component-sermons.php.
 * Classic themes: their header and footer around the content. Block themes: their header and footer
 * template parts inside a minimal document.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$agm_term    = get_queried_object();
$agm_wrapper = (array) apply_filters( 'agm_series_wrapper', array(
	'<div id="primary" class="content-area"><main id="main" class="site-main">',
	'</main></div>',
) );
$agm_wrapper = array_pad( array_values( $agm_wrapper ), 2, '' );
$agm_page    = ( $agm_term instanceof WP_Term ) ? agm_render_series_page( $agm_term ) : '';

if ( wp_is_block_theme() ) {
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<?php block_template_part( 'header' ); ?>
<main class="wp-block-group agm-series-main">
<?php echo $agm_page; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in agm_render_series_page(). ?>
</main>
<?php block_template_part( 'footer' ); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
	<?php
	return;
}

get_header();
echo $agm_wrapper[0]; // phpcs:ignore WordPress.Security.EscapeOutput -- markup from the agm_series_wrapper filter.
echo $agm_page; // phpcs:ignore WordPress.Security.EscapeOutput
echo $agm_wrapper[1]; // phpcs:ignore WordPress.Security.EscapeOutput
get_footer();
