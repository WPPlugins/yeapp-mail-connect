<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * @package YeappMailConnect
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'yeappmc_settings' );
