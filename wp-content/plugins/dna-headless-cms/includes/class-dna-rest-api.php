<?php
/**
 * Clean Headless REST API endpoints + Transient Caching + Admin Clear Cache UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DNA_CMS_REST_API {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );

		// Auto-clear API cache on content, field group, or taxonomy term changes
		add_action( 'save_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'delete_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'trashed_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'clear_cache' ) );
		add_action( 'created_term', array( __CLASS__, 'clear_cache' ) );
		add_action( 'edited_term', array( __CLASS__, 'clear_cache' ) );
		add_action( 'delete_term', array( __CLASS__, 'clear_cache' ) );

		// Admin Clear Cache UI
		add_action( 'admin_bar_menu', array( __CLASS__, 'add_admin_bar_button' ), 100 );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_post_dna_clear_api_cache', array( __CLASS__, 'handle_clear_cache_action' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_clear_cache_notice' ) );
	}

	public static function register_routes() {
		// Pages
		register_rest_route(
			'cms/v1',
			'/pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_pages' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'per_page' => array(
						'default'           => 20,
						'sanitize_callback' => 'absint',
					),
					'page'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'slug'     => array(
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			'cms/v1',
			'/pages/(?P<identifier>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_single_page' ),
				'permission_callback' => '__return_true',
			)
		);

		// Posts
		register_rest_route(
			'cms/v1',
			'/posts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_posts' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'per_page' => array(
						'default'           => 20,
						'sanitize_callback' => 'absint',
					),
					'page'     => array(
						'default'           => 1,
						'sanitize_callback' => 'absint',
					),
					'slug'     => array(
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'category' => array(
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'taxonomy' => array(
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'term'     => array(
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			'cms/v1',
			'/posts/(?P<identifier>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_single_post' ),
				'permission_callback' => '__return_true',
			)
		);

		// Taxonomies
		register_rest_route(
			'cms/v1',
			'/taxonomies',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_taxonomies' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'cms/v1',
			'/taxonomies/(?P<taxonomy>[a-zA-Z0-9_-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_single_taxonomy' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function get_pages( WP_REST_Request $request ) {
		return self::get_collection( 'page', $request );
	}

	public static function get_single_page( WP_REST_Request $request ) {
		return self::get_single_item( 'page', $request );
	}

	public static function get_posts( WP_REST_Request $request ) {
		return self::get_collection( 'post', $request );
	}

	public static function get_single_post( WP_REST_Request $request ) {
		return self::get_single_item( 'post', $request );
	}

	private static function get_collection( $post_type, WP_REST_Request $request ) {
		$per_page = min( max( 1, (int) $request->get_param( 'per_page' ) ), 100 );
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$slug     = sanitize_title( (string) $request->get_param( 'slug' ) );
		$category = sanitize_title( (string) $request->get_param( 'category' ) );
		$taxonomy = sanitize_key( (string) $request->get_param( 'taxonomy' ) );
		$term     = sanitize_title( (string) $request->get_param( 'term' ) );

		$cache_key = 'dna_api_cache_' . $post_type . '_' . md5( $per_page . '|' . $page . '|' . $slug . '|' . $category . '|' . $taxonomy . '|' . $term );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return self::cached_response( $cached, true );
		}

		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'orderby'        => 'page' === $post_type ? 'menu_order date' : 'date',
			'order'          => 'page' === $post_type ? 'ASC' : 'DESC',
		);

		if ( ! empty( $slug ) ) {
			$args['name'] = $slug;
		}
		if ( 'post' === $post_type && ! empty( $category ) ) {
			$args['category_name'] = $category;
		}
		if ( 'post' === $post_type && ! empty( $taxonomy ) && taxonomy_exists( $taxonomy ) ) {
			if ( ! empty( $term ) ) {
				$args['tax_query'] = array(
					array(
						'taxonomy' => $taxonomy,
						'field'    => 'slug',
						'terms'    => $term,
					),
				);
			} else {
				$args['tax_query'] = array(
					array(
						'taxonomy' => $taxonomy,
						'operator' => 'EXISTS',
					),
				);
			}
		}

		$query = new WP_Query( $args );
		$items = array();

		foreach ( $query->posts as $post ) {
			$items[] = self::format_item( $post );
		}

		set_transient( $cache_key, $items, HOUR_IN_SECONDS );

		return self::cached_response( $items, false );
	}

	private static function get_single_item( $post_type, WP_REST_Request $request ) {
		$identifier = $request->get_param( 'identifier' );
		$cache_key  = 'dna_api_cache_single_' . $post_type . '_' . md5( (string) $identifier );
		$cached     = get_transient( $cache_key );

		if ( false !== $cached ) {
			return self::cached_response( $cached, true );
		}

		if ( is_numeric( $identifier ) ) {
			$post = get_post( (int) $identifier );
		} else {
			$post = get_page_by_path( sanitize_title( $identifier ), OBJECT, $post_type );
		}

		if ( ! $post || $post_type !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'not_found', ucfirst( $post_type ) . ' not found.', array( 'status' => 404 ) );
		}

		$formatted = self::format_item( $post );
		set_transient( $cache_key, $formatted, HOUR_IN_SECONDS );

		return self::cached_response( $formatted, false );
	}

	public static function get_taxonomies() {
		$cache_key = 'dna_api_cache_taxonomies_all';
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return self::cached_response( $cached, true );
		}

		$result = array();
		foreach ( DNA_CMS_Taxonomies::get_taxonomies() as $slug => $cfg ) {
			$result[] = self::format_taxonomy_with_terms( $slug, $cfg );
		}

		set_transient( $cache_key, $result, HOUR_IN_SECONDS );
		return self::cached_response( $result, false );
	}

	public static function get_single_taxonomy( WP_REST_Request $request ) {
		$slug       = sanitize_key( (string) $request->get_param( 'taxonomy' ) );
		$taxonomies = DNA_CMS_Taxonomies::get_taxonomies();

		if ( ! isset( $taxonomies[ $slug ] ) ) {
			return new WP_Error( 'taxonomy_not_found', 'Taxonomy not found.', array( 'status' => 404 ) );
		}

		$cache_key = 'dna_api_cache_taxonomy_' . $slug;
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return self::cached_response( $cached, true );
		}

		$data = self::format_taxonomy_with_terms( $slug, $taxonomies[ $slug ] );
		set_transient( $cache_key, $data, HOUR_IN_SECONDS );

		return self::cached_response( $data, false );
	}

	private static function format_taxonomy_with_terms( $slug, $cfg ) {
		$terms      = get_terms(
			array(
				'taxonomy'   => $slug,
				'hide_empty' => false,
			)
		);
		$term_items = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$term_items[] = array(
					'id'    => (int) $t->term_id,
					'slug'  => $t->slug,
					'name'  => $t->name,
					'count' => (int) $t->count,
				);
			}
		}

		return array(
			'slug'         => $slug,
			'label'        => $cfg['label'] ?? ucfirst( $slug ),
			'hierarchical' => ! empty( $cfg['hierarchical'] ),
			'terms'        => $term_items,
		);
	}

	private static function format_item( WP_Post $post ) {
		$data = array(
			'id'      => $post->ID,
			'slug'    => $post->post_name,
			'title'   => get_the_title( $post ),
			'content' => apply_filters( 'the_content', $post->post_content ),
		);

		if ( 'post' === $post->post_type ) {
			$cats = array();
			foreach ( wp_get_post_categories( $post->ID, array( 'fields' => 'all' ) ) as $cat ) {
				$cats[] = array(
					'id'   => (int) $cat->term_id,
					'slug' => $cat->slug,
					'name' => $cat->name,
				);
			}
			$data['categories'] = $cats;

			$custom_tax = array();
			foreach ( array_keys( DNA_CMS_Taxonomies::get_taxonomies() ) as $tax_slug ) {
				$terms      = wp_get_post_terms( $post->ID, $tax_slug );
				$term_items = array();
				if ( ! is_wp_error( $terms ) ) {
					foreach ( $terms as $t ) {
						$term_items[] = array(
							'id'   => (int) $t->term_id,
							'slug' => $t->slug,
							'name' => $t->name,
						);
					}
				}
				$custom_tax[ $tax_slug ] = $term_items;
			}
			$data['taxonomies'] = ! empty( $custom_tax ) ? $custom_tax : new stdClass();
		}

		$data['seo']    = DNA_CMS_SEO::get_seo_data( $post );
		$data['fields'] = DNA_CMS_Custom_Fields::get_fields_data( $post );
		$data['media']  = self::get_media_data( $post->ID );

		return $data;
	}

	private static function get_media_data( $post_id ) {
		$thumbnail_id = get_post_thumbnail_id( $post_id );
		$featured     = $thumbnail_id ? self::format_attachment( $thumbnail_id ) : null;

		$attached_posts = get_attached_media( '', $post_id );
		$attachments    = array();

		foreach ( $attached_posts as $attachment ) {
			if ( (int) $attachment->ID === (int) $thumbnail_id ) {
				continue;
			}
			$formatted = self::format_attachment( $attachment->ID );
			if ( $formatted ) {
				$attachments[] = $formatted;
			}
		}

		return array(
			'featured'    => $featured,
			'attachments' => $attachments,
		);
	}

	public static function format_attachment( $attachment_id ) {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return null;
		}

		$meta = wp_get_attachment_metadata( $attachment_id );

		return array(
			'id'     => (int) $attachment_id,
			'url'    => $url,
			'alt'    => get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ?: '',
			'width'  => isset( $meta['width'] ) ? (int) $meta['width'] : null,
			'height' => isset( $meta['height'] ) ? (int) $meta['height'] : null,
		);
	}

	private static function cached_response( $data, $is_hit ) {
		$response = rest_ensure_response( $data );
		$response->header( 'Cache-Control', 'public, max-age=60, stale-while-revalidate=300' );
		$response->header( 'X-CMS-Cache', $is_hit ? 'HIT' : 'MISS' );
		return $response;
	}

	public static function clear_cache() {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_dna_api_cache_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_dna_api_cache_' ) . '%'
			)
		);

		wp_cache_flush();

		if ( function_exists( 'opcache_reset' ) ) {
			@opcache_reset();
		}
	}

	public static function add_admin_bar_button( WP_Admin_Bar $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$clear_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=dna_clear_api_cache' ),
			'dna_clear_api_cache_nonce'
		);

		$wp_admin_bar->add_node(
			array(
				'id'    => 'dna-clear-api-cache',
				'title' => 'Clear API Cache',
				'href'  => $clear_url,
			)
		);
	}

	public static function add_settings_page() {
		add_options_page(
			'API Cache',
			'API Cache',
			'manage_options',
			'dna-api-cache',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$clear_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=dna_clear_api_cache' ),
			'dna_clear_api_cache_nonce'
		);
		?>
		<div class="wrap">
			<h1>DNA Headless API Cache</h1>
			<p>Clears cached REST API responses (<code>/wp-json/cms/v1/pages</code> &amp; <code>/posts</code>), WordPress object cache, and OPcache (if enabled).</p>
			<p>
				<a href="<?php echo esc_url( $clear_url ); ?>" class="button button-primary">Clear API Cache Now</a>
			</p>
		</div>
		<?php
	}

	public static function handle_clear_cache_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 403 );
		}

		check_admin_referer( 'dna_clear_api_cache_nonce' );
		self::clear_cache();

		$redirect = wp_get_referer() ?: admin_url( 'options-general.php?page=dna-api-cache' );
		$redirect = add_query_arg( 'dna_cache_cleared', '1', $redirect );
		wp_safe_redirect( $redirect );
		exit;
	}

	public static function render_clear_cache_notice() {
		if ( isset( $_GET['dna_cache_cleared'] ) && '1' === $_GET['dna_cache_cleared'] && current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>DNA Headless API cache cleared successfully.</p></div>';
		}
	}
}
