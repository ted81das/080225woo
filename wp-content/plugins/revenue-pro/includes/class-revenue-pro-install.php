<?php

/**
 * Installation related functions and actions.
 *
 * @package RevenueX
 * @version 1.0.0
 */

namespace RevenuePro;

class Revenue_Pro_Install
{

	/**
	 * Perform Installation
	 *
	 * @return void
	 */
	public function install()
	{
		// Set installation time if user install it first time
		$this->set_installed_time();
	}
	/**
	 * Set installed time
	 *
	 * @return void
	 */
	public function set_installed_time()
	{
		if ( empty( get_option( 'revenue_pro_installed_time' ) ) ) {
			update_option( 'revenue_pro_installed_time', time() );
		}
	}

	public function install_dependent_plugin() {
		if (is_plugin_active('revenue/revenue.php')) {
			return;
		}

		if(in_array('revenue/revenue.php', array_keys(get_plugins()), true)) {
			return;
		}

		
		$plugin_zip_url = 'https://www.wowrevenue.com/wp-content/uploads/2024/09/revenue.zip';
		$tmp_file = download_url($plugin_zip_url);

		// Check for download errors
		if (is_wp_error($tmp_file)) {
			wp_die('Error downloading the plugin: ' . $tmp_file->get_error_message());
		}

		// Install the plugin
		$result = $this->install_plugin($tmp_file);

		// Check for installation errors
		if (is_wp_error($result)) {
			return false;
			wp_die('Error installing the plugin: ' . $result->get_error_message());

		}

		// Activate the plugin
		activate_plugin('revenue/revenue.php');

		exit;
	}

	public function install_plugin($tmp_file) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	
		// Initialize the upgrader
		$upgrader = new \Plugin_Upgrader();
		$install_result = $upgrader->install($tmp_file);
	
		return $install_result;
	}
}