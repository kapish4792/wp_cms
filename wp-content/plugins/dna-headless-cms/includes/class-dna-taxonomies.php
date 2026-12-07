<?php
/**
 * Dynamic Custom Taxonomies Manager (under Appearance -> Taxonomies).
 * Registered taxonomies automatically attach to Posts and appear in the REST API.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DNA_CMS_Taxonomies {

	const OPTION_KEY = 'dna_cms_custom_taxonomies';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_saved_taxonomies' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'add_appearance_submenu' ) );
		add_action( 'admin_post_dna_save_taxonomy', array( __CLASS__, 'handle_save_taxonomy' ) );
		add_action( 'admin_post_dna_delete_taxonomy', array( __CLASS__, 'handle_delete_taxonomy' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_notices' ) );
	}

	/**
	 * Retrieve all saved custom taxonomies.
	 */
	public static function get_taxonomies() {
		$items = get_option( self::OPTION_KEY, array() );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Register all custom taxonomies for 'post'.
	 */
	public static function register_saved_taxonomies() {
		foreach ( self::get_taxonomies() as $slug => $cfg ) {
			$label        = $cfg['label'] ?? ucfirst( $slug );
			$hierarchical = ! empty( $cfg['hierarchical'] );

			register_taxonomy(
				$slug,
				array( 'post' ),
				array(
					'labels'            => array(
						'name'          => $label,
						'singular_name' => $label,
						'menu_name'     => $label,
						'all_items'     => 'All ' . $label,
						'add_new_item'  => 'Add New ' . $label,
						'edit_item'     => 'Edit ' . $label,
					),
					'public'            => true,
					'hierarchical'      => $hierarchical,
					'show_ui'           => true,
					'show_in_menu'      => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => $slug ),
				)
			);
		}
	}

	/**
	 * Add Appearance -> Taxonomies submenu.
	 */
	public static function add_appearance_submenu() {
		add_theme_page(
			'Taxonomies',
			'Taxonomies',
			'manage_options',
			'dna-taxonomies',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$taxonomies = self::get_taxonomies();
		?>
		<div class="wrap">
			<h1>Custom Taxonomies (Posts)</h1>
			<p>Create custom taxonomies (e.g. <strong>Blog</strong>, <strong>Newsletter</strong>). All taxonomies created here are automatically added to <strong>Posts</strong> and exposed in the REST API.</p>

			<div style="display: grid; grid-template-columns: 360px 1fr; gap: 24px; margin-top: 20px; align-items: start;">
				<div class="card" style="padding: 16px; margin: 0;">
					<h2 style="margin-top: 0;">Add New Taxonomy</h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="dna_save_taxonomy" />
						<?php wp_nonce_field( 'dna_save_taxonomy_nonce' ); ?>

						<p>
							<label for="dna_tax_label"><strong>Name (Label)</strong></label><br />
							<input type="text" id="dna_tax_label" name="label" class="regular-text" style="width:100%;" placeholder="e.g. Blog or Newsletter" required />
						</p>

						<p>
							<label for="dna_tax_slug"><strong>Slug (optional)</strong></label><br />
							<input type="text" id="dna_tax_slug" name="slug" class="regular-text" style="width:100%;" placeholder="e.g. blog, newsletter" />
							<span class="description">Lowercase letters, numbers, underscores/hyphens.</span>
						</p>

						<p>
							<label>
								<input type="checkbox" name="hierarchical" value="1" checked />
								Hierarchical (checkboxes like Categories)
							</label>
						</p>

						<p>
							<button type="submit" class="button button-primary">Create Taxonomy</button>
						</p>
					</form>
				</div>

				<div>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th>Label</th>
								<th>Slug</th>
								<th>Type</th>
								<th>Manage Terms</th>
								<th style="width: 100px;">Action</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $taxonomies ) ) : ?>
								<tr>
									<td colspan="5">No custom taxonomies created yet.</td>
								</tr>
							<?php else : ?>
								<?php foreach ( $taxonomies as $slug => $cfg ) : ?>
									<?php
									$del_url   = wp_nonce_url(
										admin_url( 'admin-post.php?action=dna_delete_taxonomy&slug=' . urlencode( $slug ) ),
										'dna_delete_taxonomy_' . $slug
									);
									$terms_url = admin_url( 'edit-tags.php?taxonomy=' . urlencode( $slug ) . '&post_type=post' );
									?>
									<tr>
										<td><strong><?php echo esc_html( $cfg['label'] ); ?></strong></td>
										<td><code><?php echo esc_html( $slug ); ?></code></td>
										<td><?php echo ! empty( $cfg['hierarchical'] ) ? 'Hierarchical' : 'Flat (Tags)'; ?></td>
										<td><a href="<?php echo esc_url( $terms_url ); ?>">Manage <?php echo esc_html( $cfg['label'] ); ?> Terms</a></td>
										<td>
											<a href="<?php echo esc_url( $del_url ); ?>" class="button button-small" onclick="return confirm('Delete taxonomy <?php echo esc_attr( $cfg['label'] ); ?>?');">Delete</a>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	public static function handle_save_taxonomy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 403 );
		}
		check_admin_referer( 'dna_save_taxonomy_nonce' );

		$label        = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$raw_slug     = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';
		$slug         = sanitize_key( $raw_slug ?: $label );
		$hierarchical = ! empty( $_POST['hierarchical'] );

		if ( ! $label || ! $slug || in_array( $slug, array( 'category', 'post_tag', 'post_format' ), true ) ) {
			wp_safe_redirect( add_query_arg( 'dna_tax_error', '1', admin_url( 'themes.php?page=dna-taxonomies' ) ) );
			exit;
		}

		$taxonomies          = self::get_taxonomies();
		$taxonomies[ $slug ] = array(
			'label'        => $label,
			'hierarchical' => $hierarchical,
		);
		update_option( self::OPTION_KEY, $taxonomies );

		DNA_CMS_REST_API::clear_cache();
		flush_rewrite_rules();

		wp_safe_redirect( add_query_arg( 'dna_tax_saved', '1', admin_url( 'themes.php?page=dna-taxonomies' ) ) );
		exit;
	}

	public static function handle_delete_taxonomy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 403 );
		}

		$slug = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
		check_admin_referer( 'dna_delete_taxonomy_' . $slug );

		$taxonomies = self::get_taxonomies();
		unset( $taxonomies[ $slug ] );
		update_option( self::OPTION_KEY, $taxonomies );

		DNA_CMS_REST_API::clear_cache();
		flush_rewrite_rules();

		wp_safe_redirect( add_query_arg( 'dna_tax_deleted', '1', admin_url( 'themes.php?page=dna-taxonomies' ) ) );
		exit;
	}

	public static function render_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['dna_tax_saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>Custom taxonomy created and attached to Posts.</p></div>';
		} elseif ( isset( $_GET['dna_tax_deleted'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>Custom taxonomy deleted.</p></div>';
		} elseif ( isset( $_GET['dna_tax_error'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>Invalid or reserved taxonomy slug.</p></div>';
		}
	}
}
