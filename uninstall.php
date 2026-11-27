<?php
/**
 * Uninstall cleanup for ForgeHub SEO Meta & Schema (Free build).
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_seo_settings' );
delete_option( 'wpfh_seo_pro_settings' );
delete_option( 'wpfh_seo_review_nudge' );
