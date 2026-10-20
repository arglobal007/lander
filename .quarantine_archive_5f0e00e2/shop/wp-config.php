<?php
define( 'WP_CACHE', true );

/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'u156476271_3CHxN' );

/** Database username */
define( 'DB_USER', 'u156476271_YRy0i' );

/** Database password */
define( 'DB_PASSWORD', 'PdTcnUlP2t' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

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
define( 'AUTH_KEY',          '0Vn.pk@DonaBtMolRLDZt#Uqr4pbaTkhjbAik1M`cI4Vm60Q4Yon.JPp!),(g{F[' );
define( 'SECURE_AUTH_KEY',   ',kHHh,79}P@~RevoC~.+rY{bAi->2Cyr9MxoEc#Vq{<yhq,0sdewB7f0=}U>~73=' );
define( 'LOGGED_IN_KEY',     'x57r,Z0xR6&y89*8]m4j>EhirO+3wVHs|#+lj%RoNLQ[K#2Lw{kPUdm:fZ,]twc>' );
define( 'NONCE_KEY',         'vc(p[zrNU3elCR!+Qo.+6F![o0qE9S;w{L^#nP tc>;a F3W^UY%[-0OF33~CieA' );
define( 'AUTH_SALT',         '`%aE$,y<#5,2DgQnR+vXxno]&Ew+]y`Q?-]Hr^]X|NJ}fB,(=c~).e-{sl*G;xSu' );
define( 'SECURE_AUTH_SALT',  'c&>CmUDV+a_9)spV!{F{&a URS!FGmD|C-SJa+LnMxb_KPe<@F%FE+@OJVv9,hwq' );
define( 'LOGGED_IN_SALT',    'yC1(tZf30CE/[jq(S*fiw-bFFG*R<IyeNhj9$G2j4@w#/;Vjhbw~XAr2lbj#CJK2' );
define( 'NONCE_SALT',        '}y4FPM>=pZIJFdyuJWmy5G&p+Xn~41chW]DzSq*W/y7:dik(|_YtO99oL{ykLX6X' );
define( 'WP_CACHE_KEY_SALT', 'i:f[EMyjHHt3Ff<G3W5+c_6KSUj+g5)o}]/`bmG>*o?@Tahg[o.P2Dg6r]s=`ib9' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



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
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', '5024cc26236a7eb699d5900abe02c747' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
