<?php
/**
 * Admin Settings Page for ForgeHub SEO Meta & Schema.
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SEO_Admin
 */
final class WPFH_SEO_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SEO_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SEO_Admin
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register Settings > SEO Meta & Schema submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub SEO Meta & Schema', 'forgehub-seo-meta-schema' ),
			__( 'SEO Meta & Schema', 'forgehub-seo-meta-schema' ),
			'manage_options',
			'forgehub-seo-meta-schema',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue assets only on the plugin settings page.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_forgehub-seo-meta-schema' !== $hook ) {
			return;
		}

		wp_enqueue_media();

		$css_path = WPFH_SEO_PATH . 'assets/admin.css';
		$js_path  = WPFH_SEO_PATH . 'assets/admin.js';
		$settings = WPFH_SEO_Settings::get_settings();

		wp_enqueue_style(
			'wpfh-seo-admin',
			WPFH_SEO_URL . 'assets/admin.css',
			array(),
			file_exists( $css_path ) ? (string) filemtime( $css_path ) : WPFH_SEO_VERSION
		);

		wp_enqueue_script(
			'wpfh-seo-admin',
			WPFH_SEO_URL . 'assets/admin.js',
			array(),
			file_exists( $js_path ) ? (string) filemtime( $js_path ) : WPFH_SEO_VERSION,
			true
		);

		wp_localize_script(
			'wpfh-seo-admin',
			'wpfhSeoAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'siteName'  => get_bloginfo( 'name' ),
				'separator' => $settings['separator'],
				'nonce'     => wp_create_nonce( 'wpfh_seo_admin_ajax' ),
				'i18n'      => array(
					'selectImage' => __( 'Select Image', 'forgehub-seo-meta-schema' ),
					'useImage'    => __( 'Use Image', 'forgehub-seo-meta-schema' ),
					'generating'  => __( 'Generating AI suggestion...', 'forgehub-seo-meta-schema' ),
					'saving'      => __( 'Saving...', 'forgehub-seo-meta-schema' ),
					'saved'       => __( 'Saved', 'forgehub-seo-meta-schema' ),
				),
			)
		);
	}

	/**
	 * Handle settings form submission securely.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! isset( $_POST['wpfh_seo_action'] ) || 'save_settings' !== sanitize_key( wp_unslash( $_POST['wpfh_seo_action'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage SEO settings.', 'forgehub-seo-meta-schema' ) );
		}

		check_admin_referer( 'wpfh_seo_save_settings', 'wpfh_seo_nonce' );

		$raw = isset( $_POST['wpfh_seo'] ) && is_array( $_POST['wpfh_seo'] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			? wp_unslash( $_POST['wpfh_seo'] )
			: array();

		$clean = WPFH_SEO_Settings::sanitize( $raw );
		update_option( WPFH_SEO_Settings::OPTION_KEY, $clean );

		if ( class_exists( 'WPFH_Review_Nudge' ) ) {
			WPFH_Review_Nudge::track_success( 'wpfh_seo' );
		}

		$redirect = add_query_arg(
			array(
				'page'    => 'forgehub-seo-meta-schema',
				'updated' => '1',
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render the admin settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings     = WPFH_SEO_Settings::get_settings();
		$separators   = WPFH_SEO_Settings::get_separators();
		$public_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $public_types['attachment'] );

		$tabs = array(
			'general' => __( 'Meta, Social & Schema', 'forgehub-seo-meta-schema' ),
		);

		/**
		 * Filter available admin settings tabs (used by Pro for Bulk Meta Editor and Pro Schema/AI).
		 *
		 * @param array $tabs Key => Label array.
		 */
		$tabs = apply_filters( 'wpfh_seo_admin_tabs', $tabs );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! isset( $tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_updated = ! empty( $_GET['updated'] );
		?>
		<div class="wrap wpfh-seo-wrap">
			<div class="wpfh-seo-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub SEO Meta & Schema', 'forgehub-seo-meta-schema' ); ?></h1>
					<p class="wpfh-seo-subtitle"><?php esc_html_e( 'Lightweight SEO meta titles, descriptions, canonicals, OpenGraph, Twitter Cards, and clean JSON-LD structured data—zero bloat.', 'forgehub-seo-meta-schema' ); ?></p>
				</div>
				<div class="wpfh-seo-badges">
					<span class="wpfh-seo-badge wpfh-seo-badge-version">v<?php echo esc_html( WPFH_SEO_VERSION ); ?></span>
					<?php if ( wpfh_seo_is_pro() ) : ?>
						<span class="wpfh-seo-badge wpfh-seo-badge-pro"><?php esc_html_e( 'Pro Active', 'forgehub-seo-meta-schema' ); ?></span>
					<?php else : ?>
						<span class="wpfh-seo-badge wpfh-seo-badge-free"><?php esc_html_e( 'Free Core', 'forgehub-seo-meta-schema' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( $is_updated ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'SEO Meta & Schema settings saved.', 'forgehub-seo-meta-schema' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( count( $tabs ) > 1 ) : ?>
				<nav class="nav-tab-wrapper wpfh-seo-tabs" aria-label="<?php esc_attr_e( 'SEO Settings Sections', 'forgehub-seo-meta-schema' ); ?>">
					<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
						<?php
						$tab_url = add_query_arg(
							array(
								'page' => 'forgehub-seo-meta-schema',
								'tab'  => $tab_key,
							),
							admin_url( 'options-general.php' )
						);
						?>
						<a href="<?php echo esc_url( $tab_url ); ?>" class="nav-tab <?php echo $active_tab === $tab_key ? 'nav-tab-active' : ''; ?>">
							<?php echo esc_html( $tab_label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<?php if ( 'general' === $active_tab ) : ?>
				<form method="post" action="">
					<input type="hidden" name="wpfh_seo_action" value="save_settings" />
					<?php wp_nonce_field( 'wpfh_seo_save_settings', 'wpfh_seo_nonce' ); ?>

					<div class="wpfh-seo-card">
						<h2><?php esc_html_e( 'Titles, Homepage & Robots', 'forgehub-seo-meta-schema' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Title Separator', 'forgehub-seo-meta-schema' ); ?></th>
								<td>
									<div class="wpfh-seo-sep-group">
										<?php foreach ( $separators as $sep_val => $sep_label ) : ?>
											<label class="wpfh-seo-sep-option">
												<input type="radio" name="wpfh_seo[separator]" value="<?php echo esc_attr( $sep_val ); ?>" <?php checked( $settings['separator'], $sep_val ); ?> />
												<span><?php echo esc_html( $sep_label ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_title_template"><?php esc_html_e( 'Default Title Template', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<input type="text" id="wpfh_seo_title_template" name="wpfh_seo[title_template]" class="regular-text" value="<?php echo esc_attr( $settings['title_template'] ); ?>" />
									<p class="description">
										<?php esc_html_e( 'Supported tokens:', 'forgehub-seo-meta-schema' ); ?>
										<code>%title%</code>, <code>%sep%</code>, <code>%sitename%</code>, <code>%tagline%</code>.
									</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_home_title"><?php esc_html_e( 'Homepage SEO Title', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<input type="text" id="wpfh_seo_home_title" name="wpfh_seo[home_title]" class="large-text" value="<?php echo esc_attr( $settings['home_title'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) . ' ' . $settings['separator'] . ' ' . get_bloginfo( 'description' ) ); ?>" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_home_description"><?php esc_html_e( 'Homepage Meta Description', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<textarea id="wpfh_seo_home_description" name="wpfh_seo[home_description]" rows="3" class="large-text" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>"><?php echo esc_textarea( $settings['home_description'] ); ?></textarea>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Robots Protection', 'forgehub-seo-meta-schema' ); ?></th>
								<td>
									<fieldset class="wpfh-seo-fieldset">
										<label><input type="checkbox" name="wpfh_seo[noindex_search]" value="1" <?php checked( 1, $settings['noindex_search'] ); ?> /> <?php esc_html_e( 'Add noindex to internal search result pages', 'forgehub-seo-meta-schema' ); ?></label>
										<label><input type="checkbox" name="wpfh_seo[noindex_404]" value="1" <?php checked( 1, $settings['noindex_404'] ); ?> /> <?php esc_html_e( 'Add noindex to 404 error pages', 'forgehub-seo-meta-schema' ); ?></label>
										<label><input type="checkbox" name="wpfh_seo[noindex_paged]" value="1" <?php checked( 1, $settings['noindex_paged'] ); ?> /> <?php esc_html_e( 'Add noindex to paginated archive pages (/page/2/)', 'forgehub-seo-meta-schema' ); ?></label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable SEO Metabox On', 'forgehub-seo-meta-schema' ); ?></th>
								<td>
									<fieldset class="wpfh-seo-fieldset-inline">
										<?php foreach ( $public_types as $pt_slug => $pt_obj ) : ?>
											<label>
												<input type="checkbox" name="wpfh_seo[post_types][]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, (array) $settings['post_types'], true ) ); ?> />
												<?php echo esc_html( $pt_obj->labels->singular_name ); ?>
											</label>
										<?php endforeach; ?>
									</fieldset>
								</td>
							</tr>
						</table>
					</div>

					<div class="wpfh-seo-card">
						<h2><?php esc_html_e( 'OpenGraph & Twitter Cards', 'forgehub-seo-meta-schema' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Social Meta Modules', 'forgehub-seo-meta-schema' ); ?></th>
								<td>
									<fieldset class="wpfh-seo-fieldset">
										<label><input type="checkbox" name="wpfh_seo[enable_og]" value="1" <?php checked( 1, $settings['enable_og'] ); ?> /> <?php esc_html_e( 'Output OpenGraph tags (Facebook, LinkedIn, Slack, Discord)', 'forgehub-seo-meta-schema' ); ?></label>
										<label><input type="checkbox" name="wpfh_seo[enable_twitter]" value="1" <?php checked( 1, $settings['enable_twitter'] ); ?> /> <?php esc_html_e( 'Output Twitter / X Card meta tags', 'forgehub-seo-meta-schema' ); ?></label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_default_og_image"><?php esc_html_e( 'Default Social Share Image', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<div class="wpfh-seo-media-row">
										<input type="url" id="wpfh_seo_default_og_image" name="wpfh_seo[default_og_image]" class="regular-text" value="<?php echo esc_url( $settings['default_og_image'] ); ?>" placeholder="https://example.com/og-default.png" />
										<button type="button" class="button wpfh-seo-media-btn" data-target="wpfh_seo_default_og_image"><?php esc_html_e( 'Choose Image', 'forgehub-seo-meta-schema' ); ?></button>
									</div>
									<p class="description"><?php esc_html_e( 'Fallback image (recommended 1200x630) used when a page has no featured or custom social image.', 'forgehub-seo-meta-schema' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_twitter_card"><?php esc_html_e( 'Default Twitter Card', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<select id="wpfh_seo_twitter_card" name="wpfh_seo[twitter_card]">
										<option value="summary_large_image" <?php selected( 'summary_large_image', $settings['twitter_card'] ); ?>><?php esc_html_e( 'Summary with Large Image', 'forgehub-seo-meta-schema' ); ?></option>
										<option value="summary" <?php selected( 'summary', $settings['twitter_card'] ); ?>><?php esc_html_e( 'Summary', 'forgehub-seo-meta-schema' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_twitter_handle"><?php esc_html_e( 'Twitter / X Handle', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<input type="text" id="wpfh_seo_twitter_handle" name="wpfh_seo[twitter_handle]" class="regular-text" value="<?php echo esc_attr( $settings['twitter_handle'] ); ?>" placeholder="@yourbrand" />
								</td>
							</tr>
						</table>
					</div>

					<div class="wpfh-seo-card">
						<h2><?php esc_html_e( 'JSON-LD Structured Data (Knowledge Graph)', 'forgehub-seo-meta-schema' ); ?></h2>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable JSON-LD Graph', 'forgehub-seo-meta-schema' ); ?></th>
								<td>
									<label><input type="checkbox" name="wpfh_seo[enable_schema]" value="1" <?php checked( 1, $settings['enable_schema'] ); ?> /> <?php esc_html_e( 'Output WebSite, Organization/Person, WebPage, and Article JSON-LD schema', 'forgehub-seo-meta-schema' ); ?></label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_org_type"><?php esc_html_e( 'Publisher Type', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<select id="wpfh_seo_org_type" name="wpfh_seo[org_type]">
										<option value="Organization" <?php selected( 'Organization', $settings['org_type'] ); ?>><?php esc_html_e( 'Organization', 'forgehub-seo-meta-schema' ); ?></option>
										<option value="Person" <?php selected( 'Person', $settings['org_type'] ); ?>><?php esc_html_e( 'Person', 'forgehub-seo-meta-schema' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_org_name"><?php esc_html_e( 'Organization / Person Name', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<input type="text" id="wpfh_seo_org_name" name="wpfh_seo[org_name]" class="regular-text" value="<?php echo esc_attr( $settings['org_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_org_logo"><?php esc_html_e( 'Organization Logo URL', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<div class="wpfh-seo-media-row">
										<input type="url" id="wpfh_seo_org_logo" name="wpfh_seo[org_logo]" class="regular-text" value="<?php echo esc_url( $settings['org_logo'] ); ?>" />
										<button type="button" class="button wpfh-seo-media-btn" data-target="wpfh_seo_org_logo"><?php esc_html_e( 'Choose Image', 'forgehub-seo-meta-schema' ); ?></button>
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpfh_seo_social_same_as"><?php esc_html_e( 'Social Profiles (sameAs)', 'forgehub-seo-meta-schema' ); ?></label></th>
								<td>
									<textarea id="wpfh_seo_social_same_as" name="wpfh_seo[social_same_as]" rows="4" class="large-text" placeholder="https://x.com/yourbrand&#10;https://github.com/yourbrand&#10;https://linkedin.com/company/yourbrand"><?php echo esc_textarea( $settings['social_same_as'] ); ?></textarea>
									<p class="description"><?php esc_html_e( 'One full profile URL per line.', 'forgehub-seo-meta-schema' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<p class="submit">
						<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save SEO Settings', 'forgehub-seo-meta-schema' ); ?></button>
					</p>
				</form>
			<?php else : ?>
				<?php
				/**
				 * Render content for custom Pro tabs.
				 *
				 * @param string $active_tab Current active tab slug.
				 */
				do_action( 'wpfh_seo_admin_tab_content', $active_tab );
				?>
			<?php endif; ?>

			<?php if ( ! wpfh_seo_is_pro() ) : ?>
				<div class="wpfh-seo-footer-note">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: Link to optional Pro & Priority Support page */
							__( 'ForgeHub SEO Meta & Schema Free Core includes full meta titles, descriptions, canonicals, OpenGraph, Twitter Cards, and Article/Organization JSON-LD. Need WooCommerce Product/FAQ/HowTo/Breadcrumb schema, Bulk Meta Editor, BYOK AI suggestions, or priority support? %s.', 'forgehub-seo-meta-schema' ),
							'<a href="' . esc_url( wpfh_seo_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Explore Priority Support & Pro', 'forgehub-seo-meta-schema' ) . '</a>'
						),
						array(
							'a' => array(
								'href'   => true,
								'target' => true,
								'rel'    => true,
							),
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
