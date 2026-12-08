<?php
/**
 * Plugin Name:       TADL EResources
 * Description:       Publish electronic resources with a description, a destination link, and an image.
 * Version:           0.3.4
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  tadl-site-versions
 * Author:            Traverse Area District Library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-eresources
 * Update URI:        https://wordpress.tools.tadl.org/plugins/tadl-eresources
 */

defined( 'ABSPATH' ) || exit;

( require __DIR__ . '/includes/tadl-plugin-updates.php' )( __FILE__ );

define( 'WP_ERESOURCES_FILE', __FILE__ );
define( 'WP_ERESOURCES_VERSION', '0.3.4' );

require_once __DIR__ . '/includes/resources.php';

add_action( 'init', 'TADL\\EResources\\register_resources', 20 );
register_activation_hook(
	__FILE__,
	static function () {
		if ( \TADL\EResources\register_resources() ) {
			flush_rewrite_rules( false );
		}
	}
);
