<?php
/**
 * Search form.
 *
 * @package LMSA
 */

$lmsa_search_id = wp_unique_id( 'search-' );
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="search-label" for="<?php echo esc_attr( $lmsa_search_id ); ?>"><?php esc_html_e( 'Search the site', 'lmsa' ); ?></label>
	<div class="search-row">
		<input type="search" id="<?php echo esc_attr( $lmsa_search_id ); ?>" class="search-field" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
		<button type="submit" class="button button--primary"><?php esc_html_e( 'Search', 'lmsa' ); ?></button>
	</div>
</form>
