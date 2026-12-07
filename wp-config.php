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
define( 'DB_NAME', 'headless_cms' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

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
define( 'AUTH_KEY',         'GYa!_8=u6YjHJbZ[N,%trc5roHM:qBRy!=[E$2Y~M?Gon#7p;rKRMo)TYVEM:8hR' );
define( 'SECURE_AUTH_KEY',  'zWU I!uMJI-47!:;MYmdR:e7|oeNI0)?9N0.V/l-7T`#[|6:l&j)_nvBN6Q^>!k[' );
define( 'LOGGED_IN_KEY',    ';Cr&Zhz@`4@%20vsK(tI<LHRpqliBYd7<+}<]flGsw*(OXI4<L&+Pgw6ht3{m7U%' );
define( 'NONCE_KEY',        '@)>sQd+9A$G3qc%)u4b/}vwp5X9f5~-u[/S-#RR,Cv#$@68Z*D%NiYX2]jVa(=_(' );
define( 'AUTH_SALT',        'SvgTf(98+6,r7Cbb=&VVe 4>>D?^gT/I#*RXIOe;MgWpD/>0PUaopT/~fBOT!1z}' );
define( 'SECURE_AUTH_SALT', '5=)YDg13gxmSNFo7F3Vh t6,zC~k[{gIL8 C_qI-I.pJ1/w)|38,Px9Abgmj~cI>' );
define( 'LOGGED_IN_SALT',   'MXpdTj:V9zyQd1dATRj&$mi8Mh@S7:vV(Q*`GH,?2]C-),|5i+f@%#|;.WO[bm!Q' );
define( 'NONCE_SALT',       '5r[;@9*G`DxQbsp[7*w}8>Q%lP94R5`q^EACb3zf`&4Bl<:L!JA)H69yZmMw)vpp' );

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
define('WP_ENVIRONMENT_TYPE', 'local');   // allows Application Passwords over http
define('WP_DEBUG', true);
// define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
define('DISALLOW_FILE_EDIT', true);
define('HEADLESS_API_KEY', 'g9NU1LJ77zVafzGyrU18W7PidEKu9fkEuaYYSWcyDZQdn9klVvlEQNV9yWga4dVy');

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
