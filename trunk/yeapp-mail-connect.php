<?php
/**
 * Plugin Name: Yeapp Mail Connect
 * Description: Send all WordPress emails through your Gmail account. Connect with Google in one click, no SMTP setup needed.
 * Version:     1.1.0
 * Requires at least: 5.7
 * Requires PHP: 7.4
 * Author:      Yeapp Digital
 * Author URI:  https://yeappdigital.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: yeapp-mail-connect
 * Domain Path: /languages
 *
 * @package YeappMailConnect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YEAPPMC_VERSION', '1.1.0' );
define( 'YEAPPMC_FILE', __FILE__ );
define( 'YEAPPMC_DIR', plugin_dir_path( __FILE__ ) );

require_once YEAPPMC_DIR . 'includes/class-yeappmc-admin.php';
require_once YEAPPMC_DIR . 'includes/class-yeappmc-plugin.php';

Yeappmc_Plugin::init();
