<?php
/**
 * Frontend Meta Tags, Canonical, OpenGraph, Twitter Cards & JSON-LD Schema output.
 *
 * @package ForgeHub_SEO_Meta_Schema
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_SEO_Frontend
 */
final class WPFH_SEO_Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_SEO_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_SEO_Frontend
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
		add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 20 );
		add_filter( 'document_title_separator', array( $this, 'filter_title_separator' ), 20 );
		add_action( 'wp', array( $this, 'maybe_remove_core_canonical' ), 20 );
		add_action( 'wp_head', array( $this, 'render_head_tags' ), 2 );
	}

	/**
	 * Filter document title separator.
	 *
	 * @param string $sep Default separator.
	 * @return string
	 */
	public function filter_title_separator( $sep ) {
		$settings = WPFH_SEO_Settings::get_settings();
		return ! empty( $settings['separator'] ) ? $settings['separator'] : $sep;
	}

	/**
	 * Filter full document title when custom SEO title is defined.
	 *
	 * @param string $title Existing title.
	 * @return string
	 */
	public function filter_document_title( $title ) {
		$resolved = $this->resolve_seo_title();
		if ( '' !== $resolved ) {
			return $resolved;
		}
		return $title;
	}

	/**
	 * Remove core rel_canonical when a singular post has a custom canonical URL.
	 *
	 * @return void
	 */
	public function maybe_remove_core_canonical() {
		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
			if ( '' !== trim( $meta['canonical'] ) ) {
				remove_action( 'wp_head', 'rel_canonical' );
			}
		}
	}

	/**
	 * Render SEO meta tags, OpenGraph, Twitter Cards, and JSON-LD schema in wp_head.
	 *
	 * @return void
	 */
	public function render_head_tags() {
		if ( is_admin() || is_feed() ) {
			return;
		}

		$settings    = WPFH_SEO_Settings::get_settings();
		$title       = $this->resolve_seo_title( true );
		$description = $this->resolve_meta_description();
		$canonical   = $this->resolve_canonical_url();
		$robots      = $this->resolve_robots_directive( $settings );

		echo "\n<!-- ForgeHub SEO Meta & Schema v" . esc_html( WPFH_SEO_VERSION ) . " -->\n";

		if ( '' !== $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
		}

		if ( '' !== $robots ) {
			echo '<meta name="robots" content="' . esc_attr( $robots ) . '" />' . "\n";
		}

		if ( '' !== $canonical && is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
			if ( '' !== trim( $meta['canonical'] ) ) {
				echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
			}
		}

		$og_data = $this->resolve_social_data( $settings, $title, $description, $canonical );

		if ( ! empty( $settings['enable_og'] ) ) {
			echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '" />' . "\n";
			echo '<meta property="og:type" content="' . esc_attr( $og_data['type'] ) . '" />' . "\n";
			echo '<meta property="og:title" content="' . esc_attr( $og_data['og_title'] ) . '" />' . "\n";
			if ( '' !== $og_data['og_desc'] ) {
				echo '<meta property="og:description" content="' . esc_attr( $og_data['og_desc'] ) . '" />' . "\n";
			}
			if ( '' !== $canonical ) {
				echo '<meta property="og:url" content="' . esc_url( $canonical ) . '" />' . "\n";
			}
			echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";
			if ( '' !== $og_data['og_image'] ) {
				echo '<meta property="og:image" content="' . esc_url( $og_data['og_image'] ) . '" />' . "\n";
			}
			if ( 'article' === $og_data['type'] && is_singular() ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post ) {
					echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C, $post ) ) . '" />' . "\n";
					echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C, $post ) ) . '" />' . "\n";
				}
			}
		}

		if ( ! empty( $settings['enable_twitter'] ) ) {
			echo '<meta name="twitter:card" content="' . esc_attr( $og_data['twitter_card'] ) . '" />' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $og_data['og_title'] ) . '" />' . "\n";
			if ( '' !== $og_data['og_desc'] ) {
				echo '<meta name="twitter:description" content="' . esc_attr( $og_data['og_desc'] ) . '" />' . "\n";
			}
			if ( '' !== $og_data['og_image'] ) {
				echo '<meta name="twitter:image" content="' . esc_url( $og_data['og_image'] ) . '" />' . "\n";
			}
			if ( '' !== $settings['twitter_handle'] ) {
				echo '<meta name="twitter:site" content="' . esc_attr( $settings['twitter_handle'] ) . '" />' . "\n";
			}
		}

		if ( ! empty( $settings['enable_schema'] ) ) {
			$this->render_json_ld( $settings, $title, $description, $canonical, $og_data['og_image'] );
		}

		echo "<!-- /ForgeHub SEO Meta & Schema -->\n";
	}

	/**
	 * Resolve SEO title for current context.
	 *
	 * @param bool $fallback_to_wp Whether to fallback to wp_get_document_title().
	 * @return string
	 */
	public function resolve_seo_title( $fallback_to_wp = false ) {
		$settings = WPFH_SEO_Settings::get_settings();
		$site     = get_bloginfo( 'name' );
		$sep      = ! empty( $settings['separator'] ) ? $settings['separator'] : '|';

		if ( is_front_page() || is_home() ) {
			if ( '' !== trim( $settings['home_title'] ) ) {
				return $this->parse_tokens( $settings['home_title'], $site, $sep );
			}
			if ( is_front_page() && is_page() ) {
				$post_id = get_queried_object_id();
				$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
				if ( '' !== trim( $meta['title'] ) ) {
					return $this->parse_tokens( $meta['title'], get_the_title( $post_id ), $sep );
				}
			}
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
			if ( '' !== trim( $meta['title'] ) ) {
				return $this->parse_tokens( $meta['title'], get_the_title( $post_id ), $sep );
			}
			if ( $fallback_to_wp ) {
				return $this->parse_tokens( $settings['title_template'], get_the_title( $post_id ), $sep );
			}
		}

		if ( $fallback_to_wp ) {
			return wp_get_document_title();
		}

		return '';
	}

	/**
	 * Resolve meta description for current context.
	 *
	 * @return string
	 */
	public function resolve_meta_description() {
		$settings = WPFH_SEO_Settings::get_settings();

		if ( is_front_page() || is_home() ) {
			if ( '' !== trim( $settings['home_description'] ) ) {
				return trim( $settings['home_description'] );
			}
			if ( is_front_page() && is_page() ) {
				$meta = WPFH_SEO_Settings::get_post_meta( get_queried_object_id() );
				if ( '' !== trim( $meta['description'] ) ) {
					return trim( $meta['description'] );
				}
			}
			return trim( (string) get_bloginfo( 'description' ) );
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
			if ( '' !== trim( $meta['description'] ) ) {
				return trim( $meta['description'] );
			}
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$raw = ! empty( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
				$raw = wp_strip_all_tags( strip_shortcodes( $raw ) );
				$raw = preg_replace( '/\s+/', ' ', trim( $raw ) );
				if ( '' !== $raw ) {
					return wp_html_excerpt( $raw, 155, '...' );
				}
			}
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term_desc = wp_strip_all_tags( (string) term_description() );
			if ( '' !== trim( $term_desc ) ) {
				return wp_html_excerpt( preg_replace( '/\s+/', ' ', trim( $term_desc ) ), 155, '...' );
			}
		}

		return '';
	}

	/**
	 * Resolve canonical URL for current context.
	 *
	 * @return string
	 */
	public function resolve_canonical_url() {
		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );
			if ( '' !== trim( $meta['canonical'] ) ) {
				return esc_url_raw( $meta['canonical'] );
			}
			return (string) get_permalink( $post_id );
		}

		if ( is_front_page() ) {
			return home_url( '/' );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term_link = get_term_link( get_queried_object() );
			if ( ! is_wp_error( $term_link ) ) {
				return (string) $term_link;
			}
		}

		global $wp;
		if ( isset( $wp->request ) ) {
			return home_url( user_trailingslashit( $wp->request ) );
		}

		return home_url( '/' );
	}

	/**
	 * Resolve robots meta directive if non-default.
	 *
	 * @param array $settings Plugin settings.
	 * @return string
	 */
	public function resolve_robots_directive( $settings ) {
		$directives = array();

		if ( is_search() && ! empty( $settings['noindex_search'] ) ) {
			$directives[] = 'noindex';
			$directives[] = 'follow';
		} elseif ( is_404() && ! empty( $settings['noindex_404'] ) ) {
			$directives[] = 'noindex';
			$directives[] = 'follow';
		} elseif ( is_paged() && ! empty( $settings['noindex_paged'] ) ) {
			$directives[] = 'noindex';
			$directives[] = 'follow';
		} elseif ( is_singular() ) {
			$meta = WPFH_SEO_Settings::get_post_meta( get_queried_object_id() );
			if ( ! empty( $meta['noindex'] ) ) {
				$directives[] = 'noindex';
			}
			if ( ! empty( $meta['nofollow'] ) ) {
				$directives[] = 'nofollow';
			}
			if ( ! empty( $directives ) ) {
				if ( ! in_array( 'noindex', $directives, true ) ) {
					array_unshift( $directives, 'index' );
				}
				if ( ! in_array( 'nofollow', $directives, true ) ) {
					$directives[] = 'follow';
				}
			}
		}

		return implode( ', ', array_unique( $directives ) );
	}

	/**
	 * Resolve OpenGraph and Twitter Card data.
	 *
	 * @param array  $settings    Plugin settings.
	 * @param string $title       Resolved SEO title.
	 * @param string $description Resolved SEO description.
	 * @param string $canonical   Resolved canonical URL.
	 * @return array
	 */
	private function resolve_social_data( $settings, $title, $description, $canonical ) {
		$type         = ( is_singular( 'post' ) ) ? 'article' : 'website';
		$og_title     = $title;
		$og_desc      = $description;
		$og_image     = $settings['default_og_image'];
		$twitter_card = ! empty( $settings['twitter_card'] ) ? $settings['twitter_card'] : 'summary_large_image';

		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$meta    = WPFH_SEO_Settings::get_post_meta( $post_id );

			if ( '' !== trim( $meta['og_title'] ) ) {
				$og_title = trim( $meta['og_title'] );
			}
			if ( '' !== trim( $meta['og_desc'] ) ) {
				$og_desc = trim( $meta['og_desc'] );
			}
			if ( '' !== trim( $meta['og_image'] ) ) {
				$og_image = trim( $meta['og_image'] );
			} elseif ( has_post_thumbnail( $post_id ) ) {
				$thumb_url = get_the_post_thumbnail_url( $post_id, 'large' );
				if ( $thumb_url ) {
					$og_image = $thumb_url;
				}
			}
			if ( '' !== trim( $meta['twitter_card'] ) ) {
				$twitter_card = $meta['twitter_card'];
			}
		}

		return array(
			'type'         => $type,
			'og_title'     => $og_title,
			'og_desc'      => $og_desc,
			'og_image'     => $og_image,
			'twitter_card' => $twitter_card,
			'canonical'    => $canonical,
		);
	}

	/**
	 * Build and print JSON-LD @graph structured data.
	 *
	 * @param array  $settings    Plugin settings.
	 * @param string $title       Resolved title.
	 * @param string $description Resolved description.
	 * @param string $canonical   Resolved canonical URL.
	 * @param string $image_url   Resolved primary image URL.
	 * @return void
	 */
	private function render_json_ld( $settings, $title, $description, $canonical, $image_url ) {
		$home_url = trailingslashit( home_url( '/' ) );
		$org_name = '' !== trim( $settings['org_name'] ) ? trim( $settings['org_name'] ) : get_bloginfo( 'name' );
		$org_id   = $home_url . '#organization';
		$site_id  = $home_url . '#website';

		$publisher = array(
			'@type' => ( 'Person' === $settings['org_type'] ) ? 'Person' : 'Organization',
			'@id'   => $org_id,
			'name'  => $org_name,
			'url'   => $home_url,
		);

		$logo_url = trim( $settings['org_logo'] );
		if ( '' === $logo_url && function_exists( 'get_custom_logo' ) ) {
			$custom_logo_id = get_theme_mod( 'custom_logo' );
			if ( $custom_logo_id ) {
				$logo_src = wp_get_attachment_image_url( $custom_logo_id, 'full' );
				if ( $logo_src ) {
					$logo_url = $logo_src;
				}
			}
		}
		if ( '' !== $logo_url ) {
			$publisher['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => esc_url_raw( $logo_url ),
			);
		}

		if ( '' !== trim( $settings['social_same_as'] ) ) {
			$same_as = array_values( array_filter( array_map( 'trim', explode( "\n", $settings['social_same_as'] ) ) ) );
			if ( ! empty( $same_as ) ) {
				$publisher['sameAs'] = $same_as;
			}
		}

		$website = array(
			'@type'           => 'WebSite',
			'@id'             => $site_id,
			'url'             => $home_url,
			'name'            => get_bloginfo( 'name' ),
			'description'     => get_bloginfo( 'description' ),
			'publisher'       => array( '@id' => $org_id ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => $home_url . '?s={search_term_string}',
				'query-input' => 'required name=search_term_string',
			),
		);

		$webpage_id = trailingslashit( $canonical ) . '#webpage';
		$webpage    = array(
			'@type'      => 'WebPage',
			'@id'        => $webpage_id,
			'url'        => $canonical,
			'name'       => $title,
			'isPartOf'   => array( '@id' => $site_id ),
			'inLanguage' => get_bloginfo( 'language' ),
		);
		if ( '' !== $description ) {
			$webpage['description'] = $description;
		}

		$graph = array( $publisher, $website, $webpage );

		if ( is_singular( 'post' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$author_name = get_the_author_meta( 'display_name', $post->post_author );
				$article     = array(
					'@type'            => 'Article',
					'@id'              => trailingslashit( $canonical ) . '#article',
					'headline'         => wp_strip_all_tags( get_the_title( $post ) ),
					'datePublished'    => get_the_date( DATE_W3C, $post ),
					'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
					'mainEntityOfPage' => array( '@id' => $webpage_id ),
					'publisher'        => array( '@id' => $org_id ),
					'author'           => array(
						'@type' => 'Person',
						'name'  => $author_name ? $author_name : $org_name,
					),
				);
				if ( '' !== $description ) {
					$article['description'] = $description;
				}
				if ( '' !== $image_url ) {
					$article['image'] = esc_url_raw( $image_url );
				}
				$graph[] = $article;
			}
		}

		/**
		 * Filter the JSON-LD @graph nodes before output.
		 *
		 * @param array $graph    Array of schema nodes.
		 * @param array $settings Plugin settings.
		 */
		$graph = apply_filters( 'wpfh_seo_json_ld_graph', $graph, $settings );

		if ( empty( $graph ) || ! is_array( $graph ) ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $graph ),
		);

		$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! $json ) {
			return;
		}

		if ( function_exists( 'wp_print_inline_script_tag' ) ) {
			wp_print_inline_script_tag(
				$json,
				array(
					'type'  => 'application/ld+json',
					'class' => 'wpfh-seo-schema-graph',
				)
			);
		}
	}

	/**
	 * Replace simple title template tokens.
	 *
	 * @param string $template Title template.
	 * @param string $title    Post or site title.
	 * @param string $sep      Separator.
	 * @return string
	 */
	private function parse_tokens( $template, $title, $sep ) {
		$replacements = array(
			'%title%'    => wp_strip_all_tags( (string) $title ),
			'%sep%'      => (string) $sep,
			'%sitename%' => wp_strip_all_tags( (string) get_bloginfo( 'name' ) ),
			'%tagline%'  => wp_strip_all_tags( (string) get_bloginfo( 'description' ) ),
		);
		$out = strtr( (string) $template, $replacements );
		return trim( preg_replace( '/\s+/', ' ', $out ) );
	}
}
