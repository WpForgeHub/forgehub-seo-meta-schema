<?php
/**
 * Settings helper and sanitizer for ForgeHub SEO Meta & Schema.
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SEO_Settings
 */
final class WPFH_SEO_Settings {

	const OPTION_KEY = 'wpfh_seo_settings';

	/**
	 * Allowed title separators.
	 *
	 * @return array
	 */
	public static function get_separators() {
		return array(
			'|'  => '|',
			'-'  => '-',
			'–'  => '–',
			'—'  => '—',
			'•'  => '•',
			'·'  => '·',
			'/'  => '/',
			'»'  => '»',
		);
	}

	/**
	 * Default Free settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'separator'         => '|',
			'title_template'    => '%title% %sep% %sitename%',
			'home_title'        => '',
			'home_description'  => '',
			'default_og_image'  => '',
			'twitter_handle'    => '',
			'twitter_card'      => 'summary_large_image',
			'enable_og'         => 1,
			'enable_twitter'    => 1,
			'enable_schema'     => 1,
			'noindex_search'    => 1,
			'noindex_404'       => 1,
			'noindex_paged'     => 0,
			'org_type'          => 'Organization',
			'org_name'          => '',
			'org_logo'          => '',
			'social_same_as'    => '',
			'post_types'        => array( 'post', 'page' ),
		);
	}

	/**
	 * Return merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize settings array before saving.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		if ( ! is_array( $raw ) ) {
			return self::get_defaults();
		}

		$defaults   = self::get_defaults();
		$separators = self::get_separators();
		$sep        = isset( $raw['separator'] ) ? sanitize_text_field( (string) $raw['separator'] ) : $defaults['separator'];
		if ( ! isset( $separators[ $sep ] ) ) {
			$sep = $defaults['separator'];
		}

		$title_tpl = isset( $raw['title_template'] ) ? sanitize_text_field( (string) $raw['title_template'] ) : $defaults['title_template'];
		if ( '' === trim( $title_tpl ) ) {
			$title_tpl = $defaults['title_template'];
		}

		$twitter_card = isset( $raw['twitter_card'] ) && 'summary' === $raw['twitter_card'] ? 'summary' : 'summary_large_image';
		$org_type     = isset( $raw['org_type'] ) && 'Person' === $raw['org_type'] ? 'Person' : 'Organization';

		$twitter_handle = isset( $raw['twitter_handle'] ) ? sanitize_text_field( (string) $raw['twitter_handle'] ) : '';
		$twitter_handle = ltrim( trim( $twitter_handle ), '@' );
		if ( '' !== $twitter_handle ) {
			$twitter_handle = '@' . preg_replace( '/[^A-Za-z0-9_]/', '', $twitter_handle );
		}

		$same_as_lines = array();
		if ( isset( $raw['social_same_as'] ) ) {
			$lines = preg_split( '/\r\n|\r|\n/', (string) $raw['social_same_as'] );
			foreach ( (array) $lines as $line ) {
				$url = esc_url_raw( trim( $line ) );
				if ( '' !== $url ) {
					$same_as_lines[] = $url;
				}
			}
		}

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'] );
		$selected_types = array();
		if ( isset( $raw['post_types'] ) && is_array( $raw['post_types'] ) ) {
			foreach ( $raw['post_types'] as $pt ) {
				$pt_key = sanitize_key( (string) $pt );
				if ( isset( $public_types[ $pt_key ] ) ) {
					$selected_types[] = $pt_key;
				}
			}
		}
		if ( empty( $selected_types ) ) {
			$selected_types = array( 'post', 'page' );
		}

		return array(
			'separator'         => $sep,
			'title_template'    => $title_tpl,
			'home_title'        => isset( $raw['home_title'] ) ? sanitize_text_field( (string) $raw['home_title'] ) : '',
			'home_description'  => isset( $raw['home_description'] ) ? sanitize_textarea_field( (string) $raw['home_description'] ) : '',
			'default_og_image'  => isset( $raw['default_og_image'] ) ? esc_url_raw( (string) $raw['default_og_image'] ) : '',
			'twitter_handle'    => $twitter_handle,
			'twitter_card'      => $twitter_card,
			'enable_og'         => ! empty( $raw['enable_og'] ) ? 1 : 0,
			'enable_twitter'    => ! empty( $raw['enable_twitter'] ) ? 1 : 0,
			'enable_schema'     => ! empty( $raw['enable_schema'] ) ? 1 : 0,
			'noindex_search'    => ! empty( $raw['noindex_search'] ) ? 1 : 0,
			'noindex_404'       => ! empty( $raw['noindex_404'] ) ? 1 : 0,
			'noindex_paged'     => ! empty( $raw['noindex_paged'] ) ? 1 : 0,
			'org_type'          => $org_type,
			'org_name'          => isset( $raw['org_name'] ) ? sanitize_text_field( (string) $raw['org_name'] ) : '',
			'org_logo'          => isset( $raw['org_logo'] ) ? esc_url_raw( (string) $raw['org_logo'] ) : '',
			'social_same_as'    => implode( "\n", $same_as_lines ),
			'post_types'        => $selected_types,
		);
	}

	/**
	 * Read per-post SEO meta with safe defaults.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get_post_meta( $post_id ) {
		$post_id = (int) $post_id;
		return array(
			'title'        => (string) get_post_meta( $post_id, '_wpfh_seo_title', true ),
			'description'  => (string) get_post_meta( $post_id, '_wpfh_seo_description', true ),
			'canonical'    => (string) get_post_meta( $post_id, '_wpfh_seo_canonical', true ),
			'noindex'      => (int) get_post_meta( $post_id, '_wpfh_seo_noindex', true ),
			'nofollow'     => (int) get_post_meta( $post_id, '_wpfh_seo_nofollow', true ),
			'og_title'     => (string) get_post_meta( $post_id, '_wpfh_seo_og_title', true ),
			'og_desc'      => (string) get_post_meta( $post_id, '_wpfh_seo_og_desc', true ),
			'og_image'     => (string) get_post_meta( $post_id, '_wpfh_seo_og_image', true ),
			'twitter_card' => (string) get_post_meta( $post_id, '_wpfh_seo_twitter_card', true ),
		);
	}
}
