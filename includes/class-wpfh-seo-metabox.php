<?php
/**
 * Post/Page/CPT SEO Meta Box with Live SERP Preview and Character Counters.
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SEO_Metabox
 */
final class WPFH_SEO_Metabox {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SEO_Metabox|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SEO_Metabox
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
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
		add_action( 'save_post', array( $this, 'save_metabox' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the SEO metabox for enabled public post types.
	 *
	 * @return void
	 */
	public function register_metabox() {
		$settings   = WPFH_SEO_Settings::get_settings();
		$post_types = ! empty( $settings['post_types'] ) ? (array) $settings['post_types'] : array( 'post', 'page' );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'wpfh_seo_metabox',
				__( 'ForgeHub SEO Meta & Schema', 'forgehub-seo-meta-schema' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Enqueue metabox assets only on post edit screens.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		$screen   = get_current_screen();
		$settings = WPFH_SEO_Settings::get_settings();
		if ( ! $screen || ! in_array( $screen->post_type, (array) $settings['post_types'], true ) ) {
			return;
		}

		wp_enqueue_media();

		$css_path = WPFH_SEO_PATH . 'assets/admin.css';
		$js_path  = WPFH_SEO_PATH . 'assets/admin.js';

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
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'siteName'   => get_bloginfo( 'name' ),
				'separator'  => $settings['separator'],
				'nonce'      => wp_create_nonce( 'wpfh_seo_admin_ajax' ),
				'i18n'       => array(
					'selectImage' => __( 'Select Social Image', 'forgehub-seo-meta-schema' ),
					'useImage'    => __( 'Use Image', 'forgehub-seo-meta-schema' ),
					'generating'  => __( 'Generating AI suggestion...', 'forgehub-seo-meta-schema' ),
					'saving'      => __( 'Saving...', 'forgehub-seo-meta-schema' ),
					'saved'       => __( 'Saved', 'forgehub-seo-meta-schema' ),
				),
			)
		);
	}

	/**
	 * Render the SEO metabox UI.
	 *
	 * @param WP_Post $post Current post object.
	 * @return void
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'wpfh_seo_save_metabox', 'wpfh_seo_metabox_nonce' );

		$meta       = WPFH_SEO_Settings::get_post_meta( $post->ID );
		$settings   = WPFH_SEO_Settings::get_settings();
		$site_name  = get_bloginfo( 'name' );
		$sep        = $settings['separator'];
		$post_title = '' !== $post->post_title ? $post->post_title : __( 'Sample Post Title', 'forgehub-seo-meta-schema' );
		$preview_t  = '' !== $meta['title'] ? $meta['title'] : ( $post_title . ' ' . $sep . ' ' . $site_name );
		$preview_d  = '' !== $meta['description'] ? $meta['description'] : __( 'Add a compelling meta description to improve search click-through rates.', 'forgehub-seo-meta-schema' );
		$permalink  = get_permalink( $post->ID );
		if ( ! $permalink ) {
			$permalink = home_url( '/' );
		}
		?>
		<div class="wpfh-seo-metabox-wrap">
			<div class="wpfh-seo-serp-preview" aria-live="polite">
				<div class="wpfh-seo-serp-label"><?php esc_html_e( 'Google Search Preview', 'forgehub-seo-meta-schema' ); ?></div>
				<div class="wpfh-seo-serp-url" id="wpfh-seo-preview-url"><?php echo esc_html( '' !== $meta['canonical'] ? $meta['canonical'] : $permalink ); ?></div>
				<div class="wpfh-seo-serp-title" id="wpfh-seo-preview-title"><?php echo esc_html( $preview_t ); ?></div>
				<div class="wpfh-seo-serp-desc" id="wpfh-seo-preview-desc"><?php echo esc_html( $preview_d ); ?></div>
			</div>

			<?php
			/**
			 * Allow Pro module to render AI Meta Suggestion toolbar inside the metabox.
			 *
			 * @param WP_Post $post Current post object.
			 */
			do_action( 'wpfh_seo_metabox_top', $post );
			?>

			<div class="wpfh-seo-field">
				<div class="wpfh-seo-field-header">
					<label for="wpfh_seo_title"><strong><?php esc_html_e( 'SEO Meta Title', 'forgehub-seo-meta-schema' ); ?></strong></label>
					<span class="wpfh-seo-counter" data-for="wpfh_seo_title" data-max="60">0 / 60</span>
				</div>
				<input type="text" id="wpfh_seo_title" name="wpfh_seo_title" class="widefat wpfh-seo-live-input" value="<?php echo esc_attr( $meta['title'] ); ?>" placeholder="<?php echo esc_attr( $post_title . ' ' . $sep . ' ' . $site_name ); ?>" />
				<p class="description">
					<?php esc_html_e( 'Recommended length: 50-60 characters. Supported tokens:', 'forgehub-seo-meta-schema' ); ?>
					<code>%title%</code>, <code>%sep%</code>, <code>%sitename%</code>.
				</p>
			</div>

			<div class="wpfh-seo-field">
				<div class="wpfh-seo-field-header">
					<label for="wpfh_seo_description"><strong><?php esc_html_e( 'Meta Description', 'forgehub-seo-meta-schema' ); ?></strong></label>
					<span class="wpfh-seo-counter" data-for="wpfh_seo_description" data-max="155">0 / 155</span>
				</div>
				<textarea id="wpfh_seo_description" name="wpfh_seo_description" rows="3" class="widefat wpfh-seo-live-input" placeholder="<?php esc_attr_e( 'Write a concise summary of this page for search engines...', 'forgehub-seo-meta-schema' ); ?>"><?php echo esc_textarea( $meta['description'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Recommended length: 120-155 characters. Falls back to excerpt if left blank.', 'forgehub-seo-meta-schema' ); ?></p>
			</div>

			<div class="wpfh-seo-grid-2">
				<div class="wpfh-seo-field">
					<label for="wpfh_seo_canonical"><strong><?php esc_html_e( 'Canonical URL Override', 'forgehub-seo-meta-schema' ); ?></strong></label>
					<input type="url" id="wpfh_seo_canonical" name="wpfh_seo_canonical" class="widefat wpfh-seo-live-input" value="<?php echo esc_url( $meta['canonical'] ); ?>" placeholder="<?php echo esc_attr( $permalink ); ?>" />
				</div>

				<div class="wpfh-seo-field">
					<span class="wpfh-seo-field-title"><strong><?php esc_html_e( 'Search Engine Robots', 'forgehub-seo-meta-schema' ); ?></strong></span>
					<div class="wpfh-seo-checkbox-row">
						<label>
							<input type="checkbox" name="wpfh_seo_noindex" value="1" <?php checked( 1, $meta['noindex'] ); ?> />
							<?php esc_html_e( 'noindex (hide from search results)', 'forgehub-seo-meta-schema' ); ?>
						</label>
						<label>
							<input type="checkbox" name="wpfh_seo_nofollow" value="1" <?php checked( 1, $meta['nofollow'] ); ?> />
							<?php esc_html_e( 'nofollow (do not follow links)', 'forgehub-seo-meta-schema' ); ?>
						</label>
					</div>
				</div>
			</div>

			<details class="wpfh-seo-details">
				<summary><?php esc_html_e( 'Social Sharing (OpenGraph & Twitter Card Overrides)', 'forgehub-seo-meta-schema' ); ?></summary>
				<div class="wpfh-seo-details-body">
					<div class="wpfh-seo-field">
						<label for="wpfh_seo_og_title"><strong><?php esc_html_e( 'OpenGraph / Social Title', 'forgehub-seo-meta-schema' ); ?></strong></label>
						<input type="text" id="wpfh_seo_og_title" name="wpfh_seo_og_title" class="widefat" value="<?php echo esc_attr( $meta['og_title'] ); ?>" />
					</div>
					<div class="wpfh-seo-field">
						<label for="wpfh_seo_og_desc"><strong><?php esc_html_e( 'OpenGraph / Social Description', 'forgehub-seo-meta-schema' ); ?></strong></label>
						<textarea id="wpfh_seo_og_desc" name="wpfh_seo_og_desc" rows="2" class="widefat"><?php echo esc_textarea( $meta['og_desc'] ); ?></textarea>
					</div>
					<div class="wpfh-seo-grid-2">
						<div class="wpfh-seo-field">
							<label for="wpfh_seo_og_image"><strong><?php esc_html_e( 'Social Share Image URL (1200x630)', 'forgehub-seo-meta-schema' ); ?></strong></label>
							<div class="wpfh-seo-media-row">
								<input type="url" id="wpfh_seo_og_image" name="wpfh_seo_og_image" class="widefat" value="<?php echo esc_url( $meta['og_image'] ); ?>" />
								<button type="button" class="button wpfh-seo-media-btn" data-target="wpfh_seo_og_image"><?php esc_html_e( 'Choose Image', 'forgehub-seo-meta-schema' ); ?></button>
							</div>
						</div>
						<div class="wpfh-seo-field">
							<label for="wpfh_seo_twitter_card"><strong><?php esc_html_e( 'Twitter Card Type', 'forgehub-seo-meta-schema' ); ?></strong></label>
							<select id="wpfh_seo_twitter_card" name="wpfh_seo_twitter_card" class="widefat">
								<option value=""><?php esc_html_e( 'Use Global Default', 'forgehub-seo-meta-schema' ); ?></option>
								<option value="summary_large_image" <?php selected( 'summary_large_image', $meta['twitter_card'] ); ?>><?php esc_html_e( 'Summary with Large Image', 'forgehub-seo-meta-schema' ); ?></option>
								<option value="summary" <?php selected( 'summary', $meta['twitter_card'] ); ?>><?php esc_html_e( 'Summary', 'forgehub-seo-meta-schema' ); ?></option>
							</select>
						</div>
					</div>
				</div>
			</details>

			<?php
			/**
			 * Allow Pro module to render FAQPage / HowTo schema sections in the metabox.
			 *
			 * @param WP_Post $post Current post object.
			 */
			do_action( 'wpfh_seo_metabox_after', $post );
			?>
		</div>
		<?php
	}

	/**
	 * Save metabox fields securely.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save_metabox( $post_id, $post ) {
		if ( ! isset( $_POST['wpfh_seo_metabox_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['wpfh_seo_metabox_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'wpfh_seo_save_metabox' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$text_fields = array(
			'wpfh_seo_title'        => '_wpfh_seo_title',
			'wpfh_seo_og_title'     => '_wpfh_seo_og_title',
			'wpfh_seo_twitter_card' => '_wpfh_seo_twitter_card',
		);

		$has_value = false;

		foreach ( $text_fields as $field => $meta_key ) {
			$val = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
			if ( 'wpfh_seo_twitter_card' === $field && ! in_array( $val, array( '', 'summary', 'summary_large_image' ), true ) ) {
				$val = '';
			}
			if ( '' !== $val ) {
				update_post_meta( $post_id, $meta_key, $val );
				$has_value = true;
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}

		$textarea_fields = array(
			'wpfh_seo_description' => '_wpfh_seo_description',
			'wpfh_seo_og_desc'     => '_wpfh_seo_og_desc',
		);

		foreach ( $textarea_fields as $field => $meta_key ) {
			$val = isset( $_POST[ $field ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) : '';
			if ( '' !== $val ) {
				update_post_meta( $post_id, $meta_key, $val );
				$has_value = true;
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}

		$url_fields = array(
			'wpfh_seo_canonical' => '_wpfh_seo_canonical',
			'wpfh_seo_og_image'  => '_wpfh_seo_og_image',
		);

		foreach ( $url_fields as $field => $meta_key ) {
			$val = isset( $_POST[ $field ] ) ? esc_url_raw( wp_unslash( $_POST[ $field ] ) ) : '';
			if ( '' !== $val ) {
				update_post_meta( $post_id, $meta_key, $val );
				$has_value = true;
			} else {
				delete_post_meta( $post_id, $meta_key );
			}
		}

		$noindex  = ! empty( $_POST['wpfh_seo_noindex'] ) ? 1 : 0;
		$nofollow = ! empty( $_POST['wpfh_seo_nofollow'] ) ? 1 : 0;

		if ( $noindex ) {
			update_post_meta( $post_id, '_wpfh_seo_noindex', 1 );
		} else {
			delete_post_meta( $post_id, '_wpfh_seo_noindex' );
		}

		if ( $nofollow ) {
			update_post_meta( $post_id, '_wpfh_seo_nofollow', 1 );
		} else {
			delete_post_meta( $post_id, '_wpfh_seo_nofollow' );
		}

		if ( $has_value && class_exists( 'WPFH_Review_Nudge' ) ) {
			WPFH_Review_Nudge::track_success( 'wpfh_seo' );
		}

		/**
		 * Allow Pro module to save FAQPage / HowTo schema meta.
		 *
		 * @param int     $post_id Post ID.
		 * @param WP_Post $post    Post object.
		 */
		do_action( 'wpfh_seo_save_post_meta', $post_id, $post );
	}
}
