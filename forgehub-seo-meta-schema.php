<?php
/**
 * Plugin Name:       ForgeHub SEO Meta & Schema
 * Plugin URI:        https://wpforgehub.com/product/seo-meta-schema/
 * Description:       Lightweight SEO meta titles, descriptions, canonicals, OpenGraph, Twitter Cards, and clean JSON-LD structured data with zero bloat.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-seo-meta-schema
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_SEO_VERSION', '1.0.0' );
define( 'WPFH_SEO_FILE', __FILE__ );
define( 'WPFH_SEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_SEO_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_seo_fs' ) ) {
	function wpfh_seo_fs() {
		global $wpfh_seo_fs;

		if ( ! isset( $wpfh_seo_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_seo_fs_config',
				array(
					'id'         => get_option( 'wpfh_seo_fs_id', '' ),
					'public_key' => get_option( 'wpfh_seo_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_SEO_FORCE_PRO' ) && WPFH_SEO_FORCE_PRO;
			$fs_path   = WPFH_SEO_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_seo_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-seo-meta-schema',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-seo-meta-schema',
							'first-path' => 'options-general.php?page=forgehub-seo-meta-schema',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_seo_fs->add_action( 'after_uninstall', 'wpfh_seo_uninstall_cleanup' );
			} else {
				$wpfh_seo_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-seo-meta-schema', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-seo-meta-schema', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/seo-meta-schema/#pricing';
					}
				};
			}
		}

		return $wpfh_seo_fs;
	}

	wpfh_seo_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_seo_uninstall_cleanup() {
	delete_option( 'wpfh_seo_settings' );
	delete_option( 'wpfh_seo_pro_settings' );
	delete_option( 'wpfh_seo_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_seo_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/seo-meta-schema/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_seo_fs' ) ) {
		$url = wpfh_seo_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_seo_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_SEO_PATH . 'includes/pro/class-wpfh-seo-pro.php' )
		&& function_exists( 'wpfh_seo_fs' )
		&& wpfh_seo_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_SEO_Meta_Schema {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SEO_Meta_Schema|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SEO_Meta_Schema
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_SEO_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_SEO_PATH . 'includes/class-wpfh-review-nudge.php';
		require_once WPFH_SEO_PATH . 'includes/class-wpfh-seo-settings.php';
		require_once WPFH_SEO_PATH . 'includes/class-wpfh-seo-frontend.php';
		require_once WPFH_SEO_PATH . 'includes/class-wpfh-seo-metabox.php';
		require_once WPFH_SEO_PATH . 'includes/class-wpfh-seo-admin.php';

		WPFH_SEO_Frontend::get_instance();
		WPFH_SEO_Metabox::get_instance();
		WPFH_SEO_Admin::get_instance();

		if ( is_admin() ) {
			$this->review_nudge = new WPFH_Review_Nudge(
				array(
					'plugin_slug'   => 'forgehub-seo-meta-schema',
					'plugin_name'   => 'ForgeHub SEO Meta & Schema',
					'option_prefix' => 'wpfh_seo',
					'github_url'    => 'https://github.com/WpForgeHub/forgehub-seo-meta-schema',
					'min_actions'   => 5,
					'min_days'      => 7,
					'trigger_mode'  => 'or',
					'screens'       => array( 'settings_page_forgehub-seo-meta-schema' ),
					'strings'       => array(
						'heading'     => __( 'Enjoying ForgeHub SEO Meta & Schema?', 'forgehub-seo-meta-schema' ),
						'message'     => __( 'If ForgeHub SEO Meta & Schema has saved you time, a quick 5-star review helps other site owners discover it and keeps development active.', 'forgehub-seo-meta-schema' ),
						'rate_cta'    => __( 'Rate 5 Stars on WordPress.org', 'forgehub-seo-meta-schema' ),
						'github_cta'  => __( 'Star on GitHub', 'forgehub-seo-meta-schema' ),
						'later_cta'   => __( 'Maybe later', 'forgehub-seo-meta-schema' ),
						'dismiss_cta' => __( 'Already did / Dismiss', 'forgehub-seo-meta-schema' ),
					),
				)
			);
			$this->review_nudge->register();
		}

		// <wpfh-pro-only>
		if ( wpfh_seo_is_pro() ) {
			$pro_file = WPFH_SEO_PATH . 'includes/pro/class-wpfh-seo-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_SEO_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Add Settings and Priority Support & Pro links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-seo-meta-schema' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-seo-meta-schema' ) . '</a>',
		);

		if ( ! wpfh_seo_is_pro() ) {
			$custom_links[] = '<a href="' . esc_url( wpfh_seo_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer" style="color:#047857;font-weight:600;">' . esc_html__( 'Priority Support & Pro', 'forgehub-seo-meta-schema' ) . '</a>';
		}

		return array_merge( $custom_links, $links );
	}
}

WPFH_SEO_Meta_Schema::get_instance();
