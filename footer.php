<?php
/**
 * Theme footer (v6.1). The redrawn pages end with their own consultation section;
 * the older templates get the shared one. Every page then gets the same footer.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( function_exists( 'anthropos_rd_is_new' ) && ! anthropos_rd_is_new() ) {
	anthropos_rd_part( 'site-close' );
}
if ( function_exists( 'anthropos_rd_part' ) ) {
	anthropos_rd_part( 'site-footer' );
}
wp_footer();
?>
</body>
</html>
