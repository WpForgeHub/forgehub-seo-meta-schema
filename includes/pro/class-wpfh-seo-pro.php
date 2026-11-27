<?php
/**
 * Pro Module for ForgeHub SEO Meta & Schema.
 *
 * Includes WooCommerce Product Schema, BreadcrumbList Schema, FAQPage & HowTo Schema,
 * Bulk Meta Editor, and BYOK AI Meta Suggestions (OpenAI, Anthropic Claude, Google Gemini).
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SEO_Pro
 */
final class WPFH_SEO_Pro {

	const PRO_OPTION_KEY = 'wpfh_seo_pro_settings';

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SEO_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SEO_Pro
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
		add_filter( 'wpfh_seo_json_ld_graph', array( $this, 'append_pro_schemas' ), 20, 2 );
		add_filter( 'wpfh_seo_admin_tabs', array( $this, 'register_pro_tabs' ) );
		add_action( 'wpfh_seo_admin_tab_content', array( $this, 'render_pro_tab_content' ) );
		add_action( 'admin_init', array( $this, 'handle_save_pro_settings' ) );
		add_action( 'wpfh_seo_metabox_top', array( $this, 'render_metabox_ai_bar' ) );
		add_action( 'wpfh_seo_metabox_after', array( $this, 'render_metabox_schema_fields' ) );
		add_action( 'wpfh_seo_save_post_meta', array( $this, 'save_pro_post_meta' ), 10, 2 );
		add_action( 'wp_ajax_wpfh_seo_bulk_save', array( $this, 'ajax_bulk_save' ) );
		add_action( 'wp_ajax_wpfh_seo_ai_suggest', array( $this, 'ajax_ai_suggest' ) );
	}

	/**
	 * Default Pro settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enable_product_schema'    => 1,
			'enable_breadcrumb_schema' => 1,
			'enable_faq_schema'        => 1,
			'enable_howto_schema'      => 1,
			'ai_provider'              => 'openai',
			'ai_api_key'               => '',
			'ai_model'                 => 'gpt-4o-mini',
			'ai_language'              => 'English',
		);
	}

	/**
	 * Return merged Pro settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::PRO_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Register Pro tabs in Settings > SEO Meta & Schema.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function register_pro_tabs( $tabs ) {
		$tabs['bulk']       = __( 'Bulk Meta Editor', 'forgehub-seo-meta-schema' );
		$tabs['pro_schema'] = __( 'Rich Schema & AI (BYOK)', 'forgehub-seo-meta-schema' );
		return $tabs;
	}

	/**
	 * Save Pro Schema & BYOK AI settings.
	 *
	 * @return void
	 */
	public function handle_save_pro_settings() {
		if ( ! isset( $_POST['wpfh_seo_action'] ) || 'save_pro_settings' !== sanitize_key( wp_unslash( $_POST['wpfh_seo_action'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'forgehub-seo-meta-schema' ) );
		}

		check_admin_referer( 'wpfh_seo_save_pro_settings', 'wpfh_seo_pro_nonce' );

		$raw = isset( $_POST['wpfh_seo_pro'] ) && is_array( $_POST['wpfh_seo_pro'] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			? wp_unslash( $_POST['wpfh_seo_pro'] )
			: array();

		$existing = self::get_settings();
		$provider = isset( $raw['ai_provider'] ) && in_array( $raw['ai_provider'], array( 'openai', 'anthropic', 'gemini' ), true )
			? $raw['ai_provider']
			: 'openai';

		$api_key_input = isset( $raw['ai_api_key'] ) ? trim( sanitize_text_field( (string) $raw['ai_api_key'] ) ) : '';
		$api_key_final = '' !== $api_key_input ? $api_key_input : $existing['ai_api_key'];
		if ( ! empty( $raw['clear_ai_key'] ) ) {
			$api_key_final = '';
		}

		$clean = array(
			'enable_product_schema'    => ! empty( $raw['enable_product_schema'] ) ? 1 : 0,
			'enable_breadcrumb_schema' => ! empty( $raw['enable_breadcrumb_schema'] ) ? 1 : 0,
			'enable_faq_schema'        => ! empty( $raw['enable_faq_schema'] ) ? 1 : 0,
			'enable_howto_schema'      => ! empty( $raw['enable_howto_schema'] ) ? 1 : 0,
			'ai_provider'              => $provider,
			'ai_api_key'               => $api_key_final,
			'ai_model'                 => isset( $raw['ai_model'] ) ? sanitize_text_field( (string) $raw['ai_model'] ) : 'gpt-4o-mini',
			'ai_language'              => isset( $raw['ai_language'] ) ? sanitize_text_field( (string) $raw['ai_language'] ) : 'English',
		);

		update_option( self::PRO_OPTION_KEY, $clean );

		$redirect = add_query_arg(
			array(
				'page'    => 'forgehub-seo-meta-schema',
				'tab'     => 'pro_schema',
				'updated' => '1',
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render Pro tab content.
	 *
	 * @param string $active_tab Active tab slug.
	 * @return void
	 */
	public function render_pro_tab_content( $active_tab ) {
		if ( 'bulk' === $active_tab ) {
			$this->render_bulk_editor_tab();
		} elseif ( 'pro_schema' === $active_tab ) {
			$this->render_pro_settings_tab();
		}
	}

	/**
	 * Render Pro Schema & BYOK AI settings tab.
	 *
	 * @return void
	 */
	private function render_pro_settings_tab() {
		$pro         = self::get_settings();
		$const_key   = defined( 'WPFH_SEO_AI_API_KEY' ) && '' !== (string) WPFH_SEO_AI_API_KEY;
		$has_key     = $const_key || '' !== $pro['ai_api_key'];
		?>
		<form method="post" action="">
			<input type="hidden" name="wpfh_seo_action" value="save_pro_settings" />
			<?php wp_nonce_field( 'wpfh_seo_save_pro_settings', 'wpfh_seo_pro_nonce' ); ?>

			<div class="wpfh-seo-card">
				<h2><?php esc_html_e( 'Pro Rich JSON-LD Schemas', 'forgehub-seo-meta-schema' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Active Pro Schemas', 'forgehub-seo-meta-schema' ); ?></th>
						<td>
							<fieldset class="wpfh-seo-fieldset">
								<label><input type="checkbox" name="wpfh_seo_pro[enable_product_schema]" value="1" <?php checked( 1, $pro['enable_product_schema'] ); ?> /> <?php esc_html_e( 'WooCommerce Product Schema (price, currency, SKU, stock, ratings)', 'forgehub-seo-meta-schema' ); ?></label>
								<label><input type="checkbox" name="wpfh_seo_pro[enable_breadcrumb_schema]" value="1" <?php checked( 1, $pro['enable_breadcrumb_schema'] ); ?> /> <?php esc_html_e( 'Automatic BreadcrumbList Schema on posts, pages, products & archives', 'forgehub-seo-meta-schema' ); ?></label>
								<label><input type="checkbox" name="wpfh_seo_pro[enable_faq_schema]" value="1" <?php checked( 1, $pro['enable_faq_schema'] ); ?> /> <?php esc_html_e( 'FAQPage Schema builder in post metabox', 'forgehub-seo-meta-schema' ); ?></label>
								<label><input type="checkbox" name="wpfh_seo_pro[enable_howto_schema]" value="1" <?php checked( 1, $pro['enable_howto_schema'] ); ?> /> <?php esc_html_e( 'HowTo Schema builder in post metabox', 'forgehub-seo-meta-schema' ); ?></label>
							</fieldset>
						</td>
					</tr>
				</table>
			</div>

			<div class="wpfh-seo-card">
				<h2><?php esc_html_e( 'AI Meta Suggestions (BYOK — Bring Your Own Key)', 'forgehub-seo-meta-schema' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Connect directly to your own OpenAI, Anthropic Claude, or Google Gemini API key. Requests go directly from your server to your chosen AI provider with zero middleman.', 'forgehub-seo-meta-schema' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wpfh_seo_ai_provider"><?php esc_html_e( 'AI Provider', 'forgehub-seo-meta-schema' ); ?></label></th>
						<td>
							<select id="wpfh_seo_ai_provider" name="wpfh_seo_pro[ai_provider]">
								<option value="openai" <?php selected( 'openai', $pro['ai_provider'] ); ?>>OpenAI (ChatGPT)</option>
								<option value="anthropic" <?php selected( 'anthropic', $pro['ai_provider'] ); ?>>Anthropic (Claude)</option>
								<option value="gemini" <?php selected( 'gemini', $pro['ai_provider'] ); ?>>Google Gemini</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh_seo_ai_model"><?php esc_html_e( 'Model ID (Freely Editable)', 'forgehub-seo-meta-schema' ); ?></label></th>
						<td>
							<input type="text" id="wpfh_seo_ai_model" name="wpfh_seo_pro[ai_model]" class="regular-text" value="<?php echo esc_attr( $pro['ai_model'] ); ?>" placeholder="gpt-4o-mini" />
							<p class="description"><?php esc_html_e( 'Examples: gpt-4o-mini, claude-3-5-haiku-latest, gemini-2.0-flash. Enter any model ID supported by your provider.', 'forgehub-seo-meta-schema' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh_seo_ai_api_key"><?php esc_html_e( 'Provider API Key', 'forgehub-seo-meta-schema' ); ?></label></th>
						<td>
							<?php if ( $const_key ) : ?>
								<p><strong><?php esc_html_e( 'Defined via WPFH_SEO_AI_API_KEY constant in wp-config.php.', 'forgehub-seo-meta-schema' ); ?></strong></p>
							<?php else : ?>
								<input type="password" id="wpfh_seo_ai_api_key" name="wpfh_seo_pro[ai_api_key]" class="regular-text" value="" autocomplete="new-password" placeholder="<?php echo $has_key ? esc_attr__( 'Key saved (leave blank to keep)', 'forgehub-seo-meta-schema' ) : esc_attr__( 'Paste your API key...', 'forgehub-seo-meta-schema' ); ?>" />
								<?php if ( $has_key ) : ?>
									<label style="margin-left:10px;"><input type="checkbox" name="wpfh_seo_pro[clear_ai_key]" value="1" /> <?php esc_html_e( 'Clear saved key', 'forgehub-seo-meta-schema' ); ?></label>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="wpfh_seo_ai_language"><?php esc_html_e( 'Output Language', 'forgehub-seo-meta-schema' ); ?></label></th>
						<td>
							<input type="text" id="wpfh_seo_ai_language" name="wpfh_seo_pro[ai_language]" class="regular-text" value="<?php echo esc_attr( $pro['ai_language'] ); ?>" placeholder="English" />
						</td>
					</tr>
				</table>
			</div>

			<p class="submit">
				<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Pro Settings', 'forgehub-seo-meta-schema' ); ?></button>
			</p>
		</form>
		<?php
	}

	/**
	 * Render Bulk Meta Editor tab.
	 *
	 * @return void
	 */
	private function render_bulk_editor_tab() {
		$settings   = WPFH_SEO_Settings::get_settings();
		$post_types = ! empty( $settings['post_types'] ) ? (array) $settings['post_types'] : array( 'post', 'page' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_pt  = isset( $_GET['pt'] ) ? sanitize_key( wp_unslash( $_GET['pt'] ) ) : $post_types[0];
		if ( ! in_array( $filter_pt, $post_types, true ) ) {
			$filter_pt = $post_types[0];
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;

		$query = new WP_Query(
			array(
				'post_type'      => $filter_pt,
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'paged'          => $paged,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		?>
		<div class="wpfh-seo-card">
			<div class="wpfh-seo-bulk-toolbar">
				<h2><?php esc_html_e( 'Bulk SEO Meta Editor', 'forgehub-seo-meta-schema' ); ?></h2>
				<div class="wpfh-seo-bulk-filters">
					<?php foreach ( $post_types as $pt ) : ?>
						<?php
						$pt_obj = get_post_type_object( $pt );
						$pt_url = add_query_arg(
							array(
								'page' => 'forgehub-seo-meta-schema',
								'tab'  => 'bulk',
								'pt'   => $pt,
							),
							admin_url( 'options-general.php' )
						);
						?>
						<a href="<?php echo esc_url( $pt_url ); ?>" class="button <?php echo $filter_pt === $pt ? 'button-primary' : 'button-secondary'; ?>">
							<?php echo esc_html( $pt_obj ? $pt_obj->labels->name : $pt ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>

			<table class="widefat striped wpfh-seo-bulk-table">
				<thead>
					<tr>
						<th style="width:22%;"><?php esc_html_e( 'Post / Page', 'forgehub-seo-meta-schema' ); ?></th>
						<th style="width:28%;"><?php esc_html_e( 'SEO Meta Title', 'forgehub-seo-meta-schema' ); ?></th>
						<th style="width:36%;"><?php esc_html_e( 'Meta Description', 'forgehub-seo-meta-schema' ); ?></th>
						<th style="width:14%;"><?php esc_html_e( 'Actions', 'forgehub-seo-meta-schema' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( $query->have_posts() ) : ?>
						<?php while ( $query->have_posts() ) : ?>
							<?php
							$query->the_post();
							$pid  = get_the_ID();
							$meta = WPFH_SEO_Settings::get_post_meta( $pid );
							?>
							<tr data-post-id="<?php echo esc_attr( (string) $pid ); ?>">
								<td>
									<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $pid ) ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></a></strong>
									<div class="row-actions"><span>ID: <?php echo esc_html( (string) $pid ); ?></span></div>
								</td>
								<td>
									<input type="text" class="widefat wpfh-seo-bulk-title" value="<?php echo esc_attr( $meta['title'] ); ?>" placeholder="<?php echo esc_attr( get_the_title( $pid ) ); ?>" />
								</td>
								<td>
									<textarea rows="2" class="widefat wpfh-seo-bulk-desc" placeholder="<?php esc_attr_e( 'Enter meta description...', 'forgehub-seo-meta-schema' ); ?>"><?php echo esc_textarea( $meta['description'] ); ?></textarea>
								</td>
								<td>
									<button type="button" class="button button-primary wpfh-seo-bulk-save-btn"><?php esc_html_e( 'Save', 'forgehub-seo-meta-schema' ); ?></button>
									<button type="button" class="button button-secondary wpfh-seo-ai-btn" data-post-id="<?php echo esc_attr( (string) $pid ); ?>" data-context="bulk"><?php esc_html_e( 'AI Suggest', 'forgehub-seo-meta-schema' ); ?></button>
									<div class="wpfh-seo-bulk-status" aria-live="polite"></div>
								</td>
							</tr>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					<?php else : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No published items found for this post type.', 'forgehub-seo-meta-schema' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render AI Meta Suggestion bar inside post metabox.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_metabox_ai_bar( $post ) {
		?>
		<div class="wpfh-seo-ai-bar">
			<button type="button" class="button button-secondary wpfh-seo-ai-btn" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>" data-context="metabox">
				<?php esc_html_e( 'Generate AI Meta Suggestion (BYOK)', 'forgehub-seo-meta-schema' ); ?>
			</button>
			<span class="wpfh-seo-ai-status" id="wpfh-seo-ai-status" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * Render FAQPage & HowTo Schema fields in post metabox.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_metabox_schema_fields( $post ) {
		$pro       = self::get_settings();
		$faq_raw   = (string) get_post_meta( $post->ID, '_wpfh_seo_faq_pairs', true );
		$howto_t   = (string) get_post_meta( $post->ID, '_wpfh_seo_howto_title', true );
		$howto_tm  = (string) get_post_meta( $post->ID, '_wpfh_seo_howto_time', true );
		$howto_stp = (string) get_post_meta( $post->ID, '_wpfh_seo_howto_steps', true );

		if ( ! empty( $pro['enable_faq_schema'] ) ) :
			?>
			<details class="wpfh-seo-details">
				<summary><?php esc_html_e( 'Pro Schema: FAQPage JSON-LD', 'forgehub-seo-meta-schema' ); ?></summary>
				<div class="wpfh-seo-details-body">
					<div class="wpfh-seo-field">
						<label for="wpfh_seo_faq_pairs"><strong><?php esc_html_e( 'Questions & Answers (one per line: Question | Answer)', 'forgehub-seo-meta-schema' ); ?></strong></label>
						<textarea id="wpfh_seo_faq_pairs" name="wpfh_seo_faq_pairs" rows="4" class="widefat" placeholder="What is ForgeHub SEO? | A lightweight SEO meta and JSON-LD schema plugin."><?php echo esc_textarea( $faq_raw ); ?></textarea>
					</div>
				</div>
			</details>
			<?php
		endif;

		if ( ! empty( $pro['enable_howto_schema'] ) ) :
			?>
			<details class="wpfh-seo-details">
				<summary><?php esc_html_e( 'Pro Schema: HowTo JSON-LD', 'forgehub-seo-meta-schema' ); ?></summary>
				<div class="wpfh-seo-details-body">
					<div class="wpfh-seo-grid-2">
						<div class="wpfh-seo-field">
							<label for="wpfh_seo_howto_title"><strong><?php esc_html_e( 'HowTo Guide Title', 'forgehub-seo-meta-schema' ); ?></strong></label>
							<input type="text" id="wpfh_seo_howto_title" name="wpfh_seo_howto_title" class="widefat" value="<?php echo esc_attr( $howto_t ); ?>" />
						</div>
						<div class="wpfh-seo-field">
							<label for="wpfh_seo_howto_time"><strong><?php esc_html_e( 'Total Time (ISO 8601, e.g. PT10M)', 'forgehub-seo-meta-schema' ); ?></strong></label>
							<input type="text" id="wpfh_seo_howto_time" name="wpfh_seo_howto_time" class="widefat" value="<?php echo esc_attr( $howto_tm ); ?>" placeholder="PT10M" />
						</div>
					</div>
					<div class="wpfh-seo-field">
						<label for="wpfh_seo_howto_steps"><strong><?php esc_html_e( 'Steps (one per line: Step Name | Step Instructions)', 'forgehub-seo-meta-schema' ); ?></strong></label>
						<textarea id="wpfh_seo_howto_steps" name="wpfh_seo_howto_steps" rows="4" class="widefat" placeholder="Install Plugin | Upload and activate the plugin from wp-admin."><?php echo esc_textarea( $howto_stp ); ?></textarea>
					</div>
				</div>
			</details>
			<?php
		endif;
	}

	/**
	 * Save Pro FAQPage & HowTo post meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save_pro_post_meta( $post_id, $post ) {
		if ( ! isset( $_POST['wpfh_seo_metabox_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['wpfh_seo_metabox_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'wpfh_seo_save_metabox' ) ) {
			return;
		}

		$fields = array(
			'wpfh_seo_faq_pairs'   => '_wpfh_seo_faq_pairs',
			'wpfh_seo_howto_steps' => '_wpfh_seo_howto_steps',
		);
		foreach ( $fields as $field => $meta_key ) {
			if ( isset( $_POST[ $field ] ) ) {
				$val = sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
				if ( '' !== trim( $val ) ) {
					update_post_meta( $post_id, $meta_key, $val );
				} else {
					delete_post_meta( $post_id, $meta_key );
				}
			}
		}

		$text_fields = array(
			'wpfh_seo_howto_title' => '_wpfh_seo_howto_title',
			'wpfh_seo_howto_time'  => '_wpfh_seo_howto_time',
		);
		foreach ( $text_fields as $field => $meta_key ) {
			if ( isset( $_POST[ $field ] ) ) {
				$val = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				if ( '' !== trim( $val ) ) {
					update_post_meta( $post_id, $meta_key, $val );
				} else {
					delete_post_meta( $post_id, $meta_key );
				}
			}
		}
	}

	/**
	 * Append Pro schemas (WooCommerce Product, BreadcrumbList, FAQPage, HowTo) to JSON-LD @graph.
	 *
	 * @param array $graph    Existing graph nodes.
	 * @param array $settings Free settings.
	 * @return array
	 */
	public function append_pro_schemas( $graph, $settings ) {
		$pro = self::get_settings();

		if ( ! empty( $pro['enable_breadcrumb_schema'] ) ) {
			$breadcrumb = $this->build_breadcrumb_node();
			if ( ! empty( $breadcrumb ) ) {
				$graph[] = $breadcrumb;
			}
		}

		if ( ! empty( $pro['enable_product_schema'] ) && is_singular( 'product' ) && function_exists( 'wc_get_product' ) ) {
			$product_node = $this->build_product_node( get_queried_object_id() );
			if ( ! empty( $product_node ) ) {
				$graph[] = $product_node;
			}
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();

			if ( ! empty( $pro['enable_faq_schema'] ) ) {
				$faq_node = $this->build_faq_node( $post_id );
				if ( ! empty( $faq_node ) ) {
					$graph[] = $faq_node;
				}
			}

			if ( ! empty( $pro['enable_howto_schema'] ) ) {
				$howto_node = $this->build_howto_node( $post_id );
				if ( ! empty( $howto_node ) ) {
					$graph[] = $howto_node;
				}
			}
		}

		return $graph;
	}

	/**
	 * Build BreadcrumbList schema node.
	 *
	 * @return array
	 */
	private function build_breadcrumb_node() {
		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => get_bloginfo( 'name' ),
				'item'     => home_url( '/' ),
			),
		);

		$pos = 2;
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				if ( 'post' === $post->post_type ) {
					$cats = get_the_category( $post->ID );
					if ( ! empty( $cats ) ) {
						$cat_link = get_category_link( $cats[0]->term_id );
						if ( ! is_wp_error( $cat_link ) ) {
							$items[] = array(
								'@type'    => 'ListItem',
								'position' => $pos++,
								'name'     => $cats[0]->name,
								'item'     => $cat_link,
							);
						}
					}
				} elseif ( 'product' === $post->post_type && function_exists( 'wc_get_page_permalink' ) ) {
					$items[] = array(
						'@type'    => 'ListItem',
						'position' => $pos++,
						'name'     => __( 'Shop', 'forgehub-seo-meta-schema' ),
						'item'     => wc_get_page_permalink( 'shop' ),
					);
				}

				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $pos,
					'name'     => wp_strip_all_tags( get_the_title( $post ) ),
					'item'     => get_permalink( $post ),
				);
			}
		}

		if ( count( $items ) < 2 ) {
			return array();
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
	}

	/**
	 * Build WooCommerce Product schema node.
	 *
	 * @param int $product_id Product post ID.
	 * @return array
	 */
	private function build_product_node( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}

		$node = array(
			'@type'       => 'Product',
			'name'        => wp_strip_all_tags( $product->get_name() ),
			'url'         => get_permalink( $product_id ),
			'description' => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
		);

		$sku = $product->get_sku();
		if ( '' !== $sku ) {
			$node['sku'] = $sku;
		}

		$img = get_the_post_thumbnail_url( $product_id, 'full' );
		if ( $img ) {
			$node['image'] = esc_url_raw( $img );
		}

		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
		$price    = $product->get_price();
		if ( '' !== $price ) {
			$node['offers'] = array(
				'@type'         => 'Offer',
				'priceCurrency' => $currency,
				'price'         => (string) $price,
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'url'           => get_permalink( $product_id ),
			);
		}

		$rating_count = (int) $product->get_rating_count();
		if ( $rating_count > 0 ) {
			$node['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (string) $product->get_average_rating(),
				'reviewCount' => $rating_count,
			);
		}

		return $node;
	}

	/**
	 * Build FAQPage schema node from per-post Q|A lines.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function build_faq_node( $post_id ) {
		$raw = trim( (string) get_post_meta( $post_id, '_wpfh_seo_faq_pairs', true ) );
		if ( '' === $raw ) {
			return array();
		}

		$entities = array();
		$lines    = preg_split( '/\r\n|\r|\n/', $raw );
		foreach ( (array) $lines as $line ) {
			$parts = explode( '|', $line, 2 );
			if ( count( $parts ) === 2 ) {
				$q = trim( $parts[0] );
				$a = trim( $parts[1] );
				if ( '' !== $q && '' !== $a ) {
					$entities[] = array(
						'@type'          => 'Question',
						'name'           => $q,
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => $a,
						),
					);
				}
			}
		}

		if ( empty( $entities ) ) {
			return array();
		}

		return array(
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
	}

	/**
	 * Build HowTo schema node from per-post HowTo meta.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private function build_howto_node( $post_id ) {
		$raw_steps = trim( (string) get_post_meta( $post_id, '_wpfh_seo_howto_steps', true ) );
		if ( '' === $raw_steps ) {
			return array();
		}

		$steps = array();
		$lines = preg_split( '/\r\n|\r|\n/', $raw_steps );
		foreach ( (array) $lines as $line ) {
			$parts = explode( '|', $line, 2 );
			$name  = trim( $parts[0] );
			$text  = isset( $parts[1] ) ? trim( $parts[1] ) : $name;
			if ( '' !== $name ) {
				$steps[] = array(
					'@type' => 'HowToStep',
					'name'  => $name,
					'text'  => $text,
				);
			}
		}

		if ( empty( $steps ) ) {
			return array();
		}

		$title = trim( (string) get_post_meta( $post_id, '_wpfh_seo_howto_title', true ) );
		$time  = trim( (string) get_post_meta( $post_id, '_wpfh_seo_howto_time', true ) );

		$node = array(
			'@type' => 'HowTo',
			'name'  => '' !== $title ? $title : wp_strip_all_tags( get_the_title( $post_id ) ),
			'step'  => $steps,
		);

		if ( '' !== $time ) {
			$node['totalTime'] = $time;
		}

		return $node;
	}

	/**
	 * AJAX handler for Bulk Meta Editor inline save.
	 *
	 * @return void
	 */
	public function ajax_bulk_save() {
		check_ajax_referer( 'wpfh_seo_admin_ajax', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied or invalid post ID.', 'forgehub-seo-meta-schema' ) ), 403 );
		}

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$desc  = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';

		if ( '' !== $title ) {
			update_post_meta( $post_id, '_wpfh_seo_title', $title );
		} else {
			delete_post_meta( $post_id, '_wpfh_seo_title' );
		}

		if ( '' !== $desc ) {
			update_post_meta( $post_id, '_wpfh_seo_description', $desc );
		} else {
			delete_post_meta( $post_id, '_wpfh_seo_description' );
		}

		wp_send_json_success( array( 'message' => __( 'Saved', 'forgehub-seo-meta-schema' ) ) );
	}

	/**
	 * AJAX handler for BYOK AI Meta Title & Description suggestion.
	 *
	 * @return void
	 */
	public function ajax_ai_suggest() {
		check_ajax_referer( 'wpfh_seo_admin_ajax', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'forgehub-seo-meta-schema' ) ), 403 );
		}

		$pro     = self::get_settings();
		$api_key = ( defined( 'WPFH_SEO_AI_API_KEY' ) && '' !== (string) WPFH_SEO_AI_API_KEY )
			? (string) WPFH_SEO_AI_API_KEY
			: (string) $pro['ai_api_key'];

		if ( '' === trim( $api_key ) ) {
			wp_send_json_error( array( 'message' => __( 'No AI API key configured. Add your BYOK API key under Settings > SEO Meta & Schema > Rich Schema & AI.', 'forgehub-seo-meta-schema' ) ) );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_send_json_error( array( 'message' => __( 'Post not found.', 'forgehub-seo-meta-schema' ) ) );
		}

		$excerpt = wp_html_excerpt( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 1200, '' );
		$prompt  = sprintf(
			'Generate an SEO meta title (max 58 chars) and meta description (max 152 chars) in %s for this web page. Return ONLY valid JSON with keys "title" and "description". Page title: %s. Content: %s',
			$pro['ai_language'],
			$post->post_title,
			$excerpt
		);

		$result = $this->call_ai_provider( $pro['ai_provider'], $pro['ai_model'], $api_key, $prompt );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Call user-configured AI provider (OpenAI / Anthropic / Gemini) via wp_remote_post.
	 *
	 * @param string $provider Provider slug.
	 * @param string $model    Model ID.
	 * @param string $api_key  User API key.
	 * @param string $prompt   Prompt string.
	 * @return array|WP_Error
	 */
	private function call_ai_provider( $provider, $model, $api_key, $prompt ) {
		if ( 'anthropic' === $provider ) {
			$model    = '' !== $model ? $model : 'claude-3-5-haiku-latest';
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
			$response = wp_remote_post(
				'https://api.anthropic.com/v1/messages',
				array(
					'timeout' => 25,
					'headers' => array(
						'x-api-key'         => $api_key,
						'anthropic-version' => '2023-06-01',
						'content-type'      => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'model'      => $model,
							'max_tokens' => 250,
							'messages'   => array(
								array(
									'role'    => 'user',
									'content' => $prompt,
								),
							),
						)
					),
				)
			);
		} elseif ( 'gemini' === $provider ) {
			$model    = '' !== $model ? $model : 'gemini-2.0-flash';
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
			$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent?key=' . rawurlencode( $api_key );
			$response = wp_remote_post(
				$endpoint,
				array(
					'timeout' => 25,
					'headers' => array( 'content-type' => 'application/json' ),
					'body'    => wp_json_encode(
						array(
							'contents' => array(
								array(
									'parts' => array(
										array( 'text' => $prompt ),
									),
								),
							),
						)
					),
				)
			);
		} else {
			$model    = '' !== $model ? $model : 'gpt-4o-mini';
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration
			$response = wp_remote_post(
				'https://api.openai.com/v1/chat/completions',
				array(
					'timeout' => 25,
					'headers' => array(
						'Authorization' => 'Bearer ' . $api_key,
						'Content-Type'  => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'model'       => $model,
							'temperature' => 0.4,
							'messages'    => array(
								array(
									'role'    => 'user',
									'content' => $prompt,
								),
							),
						)
					),
				)
			);
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$err_msg = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'wpfh_seo_ai_error', $err_msg );
		}

		$text = '';
		if ( 'anthropic' === $provider && isset( $body['content'][0]['text'] ) ) {
			$text = (string) $body['content'][0]['text'];
		} elseif ( 'gemini' === $provider && isset( $body['candidates'][0]['content']['parts'][0]['text'] ) ) {
			$text = (string) $body['candidates'][0]['content']['parts'][0]['text'];
		} elseif ( isset( $body['choices'][0]['message']['content'] ) ) {
			$text = (string) $body['choices'][0]['message']['content'];
		}

		if ( preg_match( '/\{.*\}/s', $text, $m ) ) {
			$parsed = json_decode( $m[0], true );
			if ( is_array( $parsed ) && ( ! empty( $parsed['title'] ) || ! empty( $parsed['description'] ) ) ) {
				return array(
					'title'       => isset( $parsed['title'] ) ? sanitize_text_field( (string) $parsed['title'] ) : '',
					'description' => isset( $parsed['description'] ) ? sanitize_textarea_field( (string) $parsed['description'] ) : '',
				);
			}
		}

		return new WP_Error( 'wpfh_seo_ai_parse', __( 'AI provider returned an unexpected format.', 'forgehub-seo-meta-schema' ) );
	}
}
