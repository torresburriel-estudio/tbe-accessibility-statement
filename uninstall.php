<?php
/**
 * Removes the data of the plugin. The pages that show the statement are
 * left in place, because they belong to the site.
 *
 * @package TBE_Accessibility_Statement
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tbe_as_settings' );

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_tbe\_as\_draft\_%' OR option_name LIKE '\_transient\_timeout\_tbe\_as\_draft\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
