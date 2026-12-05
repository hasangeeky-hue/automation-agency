<?php
/**
 * Theme footer (v6). The redrawn pages end with their own closing section and
 * footer; every other template gets the shared closing block.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( function_exists( 'anthropos_rd_is_new' ) && ! anthropos_rd_is_new() ) {
	anthropos_rd_part( 'site-close' );
}
wp_footer();
?>
</body>
</html>
