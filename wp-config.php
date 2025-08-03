<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', '080225woo' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

if ( !defined('WP_CLI') ) {
    define( 'WP_SITEURL', $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] );
    define( 'WP_HOME',    $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] );
}



/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'XXmz8PmdiEVbfe7ng09uwhnUjgIlB5DmygTBASIOBHNp4wptjHCubXqZLr70Yd0I' );
define( 'SECURE_AUTH_KEY',  'uEz5poHjFTWXjnOpOcnYHG3v8id68DQ24O00ujjwmfMAgFvvwzgAQjQoYTVvPiAP' );
define( 'LOGGED_IN_KEY',    'PVGo5NYSqdadodAE5PZ4HNZmhR1Sptowi1H7GbVmb5jBiHnF7wL2b6a1yARpxb6g' );
define( 'NONCE_KEY',        'qhA3aF1pTMYa1OLVwHlhaWPFqa4MPrWDDxnFnvTjWkkUkneWc6H4FaX8fUUmLHiC' );
define( 'AUTH_SALT',        '2KlcLW1oNlUgUoS9OA7a21lLfc5Jfnc0o96gnXdZRsHL310Th29vusOTETCRVvec' );
define( 'SECURE_AUTH_SALT', '4J2PrRQR17dyi4k9z0cyyop4Jp4J1c6pvsB4BqTCEI15UohQuu0cIBfXMgmSM0Rm' );
define( 'LOGGED_IN_SALT',   'H3iJm5GYSG97KFL8NaSgdbMTW2WoZyQmLNWgaisl8S4UXlsDCGR4M7m808QoHTmF' );
define( 'NONCE_SALT',       'yGIGUepoUvN2s2eh7kLWVdQdrwbvyBNT4ONvZjvR9ifCkyrndAfu5TL5nolvjBKn' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
