<?php
/**
 * Sponsor logos from the four "Sponsor logos" widget areas, shown as one list.
 *
 * @package LMSA
 */

?>
<ul class="sponsor-logos">
	<?php
	foreach ( lmsa_sponsor_areas() as $lmsa_area ) {
		dynamic_sidebar( $lmsa_area );
	}
	?>
</ul>
