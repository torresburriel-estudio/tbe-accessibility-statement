<?php
/**
 * Plugin Name:       TBE Accessibility Statement
 * Plugin URI:        https://github.com/torresburriel-estudio/tbe-accessibility-statement
 * Description:       Write, publish and keep up to date the accessibility statement of your website, in several languages, following the European model statement.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Torresburriel Estudio
 * Author URI:        https://torresburriel.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain:       tbe-accessibility-statement
 * Domain Path:       /languages
 *
 * @package TBE_Accessibility_Statement
 */

defined( 'ABSPATH' ) || exit;

define( 'TBE_AS_VERSION', '1.0.0' );
define( 'TBE_AS_FILE', __FILE__ );
define( 'TBE_AS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TBE_AS_URL', plugin_dir_url( __FILE__ ) );

require_once TBE_AS_DIR . 'includes/class-tbe-as-store.php';
require_once TBE_AS_DIR . 'includes/class-tbe-as-renderer.php';
require_once TBE_AS_DIR . 'includes/class-tbe-as-admin.php';

/**
 * Loads the plugin translations for a locale. The plugin keeps track of the
 * locale it has loaded, so the statement can be rendered in a language other
 * than the one of the dashboard or the site, even when WordPress does not have
 * that language installed.
 *
 * @param string|null $locale Locale, or null for the current one.
 * @return string The locale loaded.
 */
function tbe_as_use_locale( $locale = null ) {
	global $tbe_as_locale;
	$locale = $locale ? (string) $locale : determine_locale();
	unload_textdomain( 'tbe-accessibility-statement' );
	$mofile = TBE_AS_DIR . 'languages/tbe-accessibility-statement-' . $locale . '.mo';
	if ( ! is_readable( $mofile ) ) {
		$mofile = WP_LANG_DIR . '/plugins/tbe-accessibility-statement-' . $locale . '.mo';
	}
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'tbe-accessibility-statement', $mofile, $locale );
	}
	$tbe_as_locale = $locale;
	return $locale;
}

/**
 * Locale of the translations currently loaded.
 *
 * @return string
 */
function tbe_as_current_locale() {
	global $tbe_as_locale;
	return $tbe_as_locale ? (string) $tbe_as_locale : determine_locale();
}

add_action(
	'init',
	static function () {
		tbe_as_use_locale();
	},
	1
);
add_action(
	'change_locale',
	static function ( $locale ) {
		tbe_as_use_locale( $locale );
	}
);

/**
 * Capability needed to edit the statement. Filterable.
 *
 * @return string
 */
function tbe_as_capability() {
	return (string) apply_filters( 'tbe_as_capability', 'manage_options' );
}

add_action(
	'init',
	static function () {
		add_shortcode( 'tbe_accessibility_statement', array( 'TBE_AS_Renderer', 'shortcode' ) );
		add_shortcode( 'tbe_accessibility_statement_link', array( 'TBE_AS_Renderer', 'link_shortcode' ) );
	}
);

if ( is_admin() ) {
	TBE_AS_Admin::init();
}

register_activation_hook(
	__FILE__,
	static function () {
		if ( false === get_option( TBE_AS_Store::OPTION, false ) ) {
			add_option( TBE_AS_Store::OPTION, TBE_AS_Store::defaults(), '', false );
		}
	}
);
