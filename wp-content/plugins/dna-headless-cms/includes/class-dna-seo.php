<?php
/**
 * Built-in SEO meta box and REST formatter (replaces Yoast SEO).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DNA_CMS_SEO {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_box' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_box' ) );
	}

	public static function register_meta_box() {
		$post_types = array( 'page', 'post' );
		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'dna_cms_seo_box',
				'SEO Settings',
				array( __CLASS__, 'render_meta_box' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	public static function render_meta_box( WP_Post $post ) {
		wp_nonce_field( 'dna_cms_seo_save', 'dna_cms_seo_nonce' );

		$title       = get_post_meta( $post->ID, '_dna_seo_title', true );
		$description = get_post_meta( $post->ID, '_dna_seo_description', true );
		$keywords    = get_post_meta( $post->ID, '_dna_seo_keywords', true );
		$robots      = get_post_meta( $post->ID, '_dna_seo_robots', true ) ?: 'index, follow';
		$canonical   = get_post_meta( $post->ID, '_dna_seo_canonical', true );
		$og_image_id = (int) get_post_meta( $post->ID, '_dna_seo_og_image_id', true );
		$og_url      = $og_image_id ? wp_get_attachment_url( $og_image_id ) : '';
		?>
		<table class="form-table dna-cms-table">
			<tr>
				<th><label for="dna_seo_title">SEO Title</label></th>
				<td>
					<input type="text" id="dna_seo_title" name="dna_seo_title" value="<?php echo esc_attr( $title ); ?>" class="large-text" placeholder="<?php echo esc_attr( get_the_title( $post ) . ' - ' . get_bloginfo( 'name' ) ); ?>" />
				</td>
			</tr>
			<tr>
				<th><label for="dna_seo_description">Meta Description</label></th>
				<td>
					<textarea id="dna_seo_description" name="dna_seo_description" rows="3" class="large-text"><?php echo esc_textarea( $description ); ?></textarea>
				</td>
			</tr>
			<tr>
				<th><label for="dna_seo_keywords">Meta Keywords</label></th>
				<td>
					<input type="text" id="dna_seo_keywords" name="dna_seo_keywords" value="<?php echo esc_attr( $keywords ); ?>" class="large-text" placeholder="keyword1, keyword2" />
				</td>
			</tr>
			<tr>
				<th><label for="dna_seo_robots">Robots</label></th>
				<td>
					<select id="dna_seo_robots" name="dna_seo_robots">
						<?php
						$options = array(
							'index, follow'     => 'index, follow',
							'noindex, follow'   => 'noindex, follow',
							'index, nofollow'   => 'index, nofollow',
							'noindex, nofollow' => 'noindex, nofollow',
						);
						foreach ( $options as $val => $label ) :
							?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $robots, $val ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="dna_seo_canonical">Canonical URL</label></th>
				<td>
					<input type="url" id="dna_seo_canonical" name="dna_seo_canonical" value="<?php echo esc_attr( $canonical ); ?>" class="large-text" placeholder="Optional custom canonical URL" />
				</td>
			</tr>
			<tr>
				<th><label>OG Image</label></th>
				<td>
					<div class="dna-media-field">
						<input type="hidden" name="dna_seo_og_image_id" value="<?php echo esc_attr( $og_image_id ); ?>" class="dna-media-id" />
						<div class="dna-media-preview">
							<?php if ( $og_url ) : ?>
								<img src="<?php echo esc_url( $og_url ); ?>" alt="" />
							<?php endif; ?>
						</div>
						<button type="button" class="button dna-media-select">Select Image</button>
						<button type="button" class="button dna-media-remove" <?php echo $og_image_id ? '' : 'style="display:none;"'; ?>>Remove</button>
					</div>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function save_meta_box( $post_id ) {
		if ( ! isset( $_POST['dna_cms_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dna_cms_seo_nonce'] ) ), 'dna_cms_seo_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'dna_seo_title'       => array( '_dna_seo_title', 'sanitize_text_field' ),
			'dna_seo_description' => array( '_dna_seo_description', 'sanitize_textarea_field' ),
			'dna_seo_keywords'    => array( '_dna_seo_keywords', 'sanitize_text_field' ),
			'dna_seo_robots'      => array( '_dna_seo_robots', 'sanitize_text_field' ),
			'dna_seo_canonical'   => array( '_dna_seo_canonical', 'esc_url_raw' ),
		);

		foreach ( $fields as $input => $cfg ) {
			if ( isset( $_POST[ $input ] ) ) {
				$value = call_user_func( $cfg[1], wp_unslash( $_POST[ $input ] ) );
				update_post_meta( $post_id, $cfg[0], $value );
			}
		}

		if ( isset( $_POST['dna_seo_og_image_id'] ) ) {
			$og_id = absint( $_POST['dna_seo_og_image_id'] );
			if ( $og_id ) {
				update_post_meta( $post_id, '_dna_seo_og_image_id', $og_id );
			} else {
				delete_post_meta( $post_id, '_dna_seo_og_image_id' );
			}
		}
	}

	/**
	 * Format SEO data for REST API responses.
	 */
	public static function get_seo_data( WP_Post $post ) {
		$title       = get_post_meta( $post->ID, '_dna_seo_title', true );
		$description = get_post_meta( $post->ID, '_dna_seo_description', true );
		$keywords    = get_post_meta( $post->ID, '_dna_seo_keywords', true );
		$robots      = get_post_meta( $post->ID, '_dna_seo_robots', true ) ?: 'index, follow';
		$canonical   = get_post_meta( $post->ID, '_dna_seo_canonical', true );
		$og_image_id = (int) get_post_meta( $post->ID, '_dna_seo_og_image_id', true );

		return array(
			'title'       => $title ?: ( get_the_title( $post ) . ' - ' . get_bloginfo( 'name' ) ),
			'description' => $description ?: '',
			'keywords'    => $keywords ?: '',
			'robots'      => $robots,
			'canonical'   => $canonical ?: '',
			'og_image'    => $og_image_id ? wp_get_attachment_url( $og_image_id ) : null,
		);
	}
}
