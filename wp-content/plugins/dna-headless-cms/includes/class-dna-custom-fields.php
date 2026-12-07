<?php
/**
 * Built-in Custom Fields Manager with Location Rules (replaces ACF).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DNA_CMS_Custom_Fields {

	const GROUP_CPT = 'dna_field_group';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_field_group_cpt' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post_' . self::GROUP_CPT, array( __CLASS__, 'save_field_group' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post_custom_fields' ) );
	}

	public static function register_field_group_cpt() {
		register_post_type(
			self::GROUP_CPT,
			array(
				'labels'          => array(
					'name'          => 'Custom Fields',
					'singular_name' => 'Field Group',
					'add_new'       => 'Add Field Group',
					'add_new_item'  => 'Add New Field Group',
					'edit_item'     => 'Edit Field Group',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-forms',
				'menu_position'   => 25,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
			)
		);
	}

	public static function register_meta_boxes() {
		// Builder meta boxes on Field Group editor
		add_meta_box(
			'dna_cf_fields_builder',
			'Fields',
			array( __CLASS__, 'render_fields_builder' ),
			self::GROUP_CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'dna_cf_location_rules',
			'Location Rules (Where to render)',
			array( __CLASS__, 'render_location_rules' ),
			self::GROUP_CPT,
			'normal',
			'default'
		);

		// Render matching field groups on Page & Post editors
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'page', 'post' ), true ) ) {
			return;
		}

		global $post;
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$groups = self::get_matching_groups_for_post( $post );
		foreach ( $groups as $group ) {
			$fields = get_post_meta( $group->ID, '_dna_cf_fields', true );
			if ( empty( $fields ) || ! is_array( $fields ) ) {
				continue;
			}

			add_meta_box(
				'dna_cf_group_' . $group->ID,
				$group->post_title ?: 'Custom Fields',
				array( __CLASS__, 'render_post_fields_box' ),
				$post->post_type,
				'normal',
				'default',
				array(
					'group_id' => $group->ID,
					'fields'   => $fields,
				)
			);
		}
	}

	public static function render_fields_builder( WP_Post $post ) {
		wp_nonce_field( 'dna_cf_group_save', 'dna_cf_group_nonce' );
		$fields = get_post_meta( $post->ID, '_dna_cf_fields', true );
		if ( ! is_array( $fields ) ) {
			$fields = array();
		}
		?>
		<div id="dna-fields-container">
			<?php
			foreach ( $fields as $index => $field ) {
				self::render_field_builder_row( $index, $field );
			}
			?>
		</div>
		<p>
			<button type="button" id="dna-add-field-row" class="button button-secondary">+ Add Field</button>
		</p>

		<script type="text/html" id="dna-field-row-template">
			<?php self::render_field_builder_row( '__INDEX__', array() ); ?>
		</script>
		<?php
	}

	private static function render_field_builder_row( $index, $field ) {
		$label   = $field['label'] ?? '';
		$key     = $field['key'] ?? '';
		$type    = $field['type'] ?? 'text';
		$choices = $field['choices'] ?? '';

		$types = array(
			'text'     => 'Text',
			'textarea' => 'Textarea',
			'number'   => 'Number',
			'url'      => 'URL',
			'email'    => 'Email',
			'checkbox' => 'Checkbox (Boolean)',
			'image'    => 'Image (Media)',
			'select'   => 'Select (Dropdown)',
		);
		?>
		<div class="dna-field-row">
			<div>
				<label>Field Label</label>
				<input type="text" class="dna-field-label" name="dna_fields[<?php echo esc_attr( $index ); ?>][label]" value="<?php echo esc_attr( $label ); ?>" placeholder="e.g. Hero Title" required />
			</div>
			<div>
				<label>Field Key (API key)</label>
				<input type="text" class="dna-field-key" name="dna_fields[<?php echo esc_attr( $index ); ?>][key]" value="<?php echo esc_attr( $key ); ?>" placeholder="e.g. hero_title" required />
			</div>
			<div>
				<label>Type</label>
				<select name="dna_fields[<?php echo esc_attr( $index ); ?>][type]">
					<?php foreach ( $types as $val => $name ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $type, $val ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label>Choices (for Select, comma-separated)</label>
				<input type="text" name="dna_fields[<?php echo esc_attr( $index ); ?>][choices]" value="<?php echo esc_attr( $choices ); ?>" placeholder="option1, option2" />
			</div>
			<div>
				<button type="button" class="button dna-remove-field-row">Remove</button>
			</div>
		</div>
		<?php
	}

	public static function render_location_rules( WP_Post $post ) {
		$rule    = get_post_meta( $post->ID, '_dna_cf_location_rule', true ) ?: 'all_pages';
		$targets = get_post_meta( $post->ID, '_dna_cf_location_targets', true );
		if ( ! is_array( $targets ) ) {
			$targets = array();
		}

		$rules = array(
			'all_pages'      => 'All Pages',
			'specific_pages' => 'Specific Page(s)',
			'all_posts'      => 'All Posts',
			'specific_posts' => 'Specific Post(s)',
			'post_category'  => 'Posts in Specific Category',
		);

		$all_pages      = get_pages( array( 'post_status' => array( 'publish', 'draft', 'private' ) ) );
		$all_posts      = get_posts(
			array(
				'post_type'      => 'post',
				'posts_per_page' => 200,
				'post_status'    => array( 'publish', 'draft', 'private' ),
			)
		);
		$all_categories = get_categories( array( 'hide_empty' => false ) );
		?>
		<p>
			<label for="dna_location_rule"><strong>Show this field group on:</strong></label><br />
			<select id="dna_location_rule" name="dna_location_rule" style="min-width: 280px; margin-top: 6px;">
				<?php foreach ( $rules as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $rule, $val ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<div class="dna-location-targets dna-target-group" data-rule="specific_pages" style="<?php echo 'specific_pages' === $rule ? '' : 'display:none;'; ?>">
			<strong>Select Pages:</strong><br /><br />
			<?php foreach ( $all_pages as $p ) : ?>
				<label>
					<input type="checkbox" name="dna_location_targets[]" value="<?php echo esc_attr( $p->ID ); ?>" <?php checked( in_array( (int) $p->ID, $targets, true ) ); ?> />
					<?php echo esc_html( $p->post_title . ' (/' . $p->post_name . ')' ); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="dna-location-targets dna-target-group" data-rule="specific_posts" style="<?php echo 'specific_posts' === $rule ? '' : 'display:none;'; ?>">
			<strong>Select Posts:</strong><br /><br />
			<?php foreach ( $all_posts as $p ) : ?>
				<label>
					<input type="checkbox" name="dna_location_targets[]" value="<?php echo esc_attr( $p->ID ); ?>" <?php checked( in_array( (int) $p->ID, $targets, true ) ); ?> />
					<?php echo esc_html( $p->post_title ); ?>
				</label>
			<?php endforeach; ?>
		</div>

		<div class="dna-location-targets dna-target-group" data-rule="post_category" style="<?php echo 'post_category' === $rule ? '' : 'display:none;'; ?>">
			<strong>Select Post Categories:</strong><br /><br />
			<?php foreach ( $all_categories as $cat ) : ?>
				<label>
					<input type="checkbox" name="dna_location_targets[]" value="<?php echo esc_attr( $cat->term_id ); ?>" <?php checked( in_array( (int) $cat->term_id, $targets, true ) ); ?> />
					<?php echo esc_html( $cat->name ); ?>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function save_field_group( $post_id ) {
		if ( ! isset( $_POST['dna_cf_group_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dna_cf_group_nonce'] ) ), 'dna_cf_group_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw_fields = isset( $_POST['dna_fields'] ) && is_array( $_POST['dna_fields'] ) ? wp_unslash( $_POST['dna_fields'] ) : array();
		$clean      = array();

		foreach ( $raw_fields as $item ) {
			$label = sanitize_text_field( $item['label'] ?? '' );
			$key   = sanitize_key( $item['key'] ?? '' );
			if ( ! $label || ! $key ) {
				continue;
			}
			$clean[] = array(
				'label'   => $label,
				'key'     => $key,
				'type'    => sanitize_key( $item['type'] ?? 'text' ),
				'choices' => sanitize_text_field( $item['choices'] ?? '' ),
			);
		}

		update_post_meta( $post_id, '_dna_cf_fields', $clean );

		$rule = isset( $_POST['dna_location_rule'] ) ? sanitize_key( wp_unslash( $_POST['dna_location_rule'] ) ) : 'all_pages';
		update_post_meta( $post_id, '_dna_cf_location_rule', $rule );

		$targets = isset( $_POST['dna_location_targets'] ) && is_array( $_POST['dna_location_targets'] )
			? array_map( 'absint', wp_unslash( $_POST['dna_location_targets'] ) )
			: array();
		update_post_meta( $post_id, '_dna_cf_location_targets', array_values( array_unique( $targets ) ) );
	}

	public static function render_post_fields_box( WP_Post $post, $callback_args ) {
		wp_nonce_field( 'dna_cf_post_save', 'dna_cf_post_nonce' );
		$fields = $callback_args['args']['fields'] ?? array();
		?>
		<table class="form-table dna-cms-table">
			<?php
			foreach ( $fields as $field ) :
				$key   = $field['key'];
				$label = $field['label'];
				$type  = $field['type'];
				$name  = 'dna_cf_values[' . $key . ']';
				$val   = get_post_meta( $post->ID, '_dna_cf_' . $key, true );
				?>
				<tr>
					<th><label for="dna_cf_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td>
						<?php if ( 'textarea' === $type ) : ?>
							<textarea id="dna_cf_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4" class="large-text"><?php echo esc_textarea( $val ); ?></textarea>
						<?php elseif ( 'checkbox' === $type ) : ?>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0" />
							<input type="checkbox" id="dna_cf_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $val, '1' ); ?> />
						<?php elseif ( 'select' === $type ) : ?>
							<select id="dna_cf_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>">
								<option value="">-- Select --</option>
								<?php
								$choices = array_filter( array_map( 'trim', explode( ',', $field['choices'] ?? '' ) ) );
								foreach ( $choices as $choice ) :
									?>
									<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $val, $choice ); ?>><?php echo esc_html( $choice ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php elseif ( 'image' === $type ) : ?>
							<?php
							$img_id  = absint( $val );
							$img_url = $img_id ? wp_get_attachment_url( $img_id ) : '';
							?>
							<div class="dna-media-field">
								<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $img_id ); ?>" class="dna-media-id" />
								<div class="dna-media-preview">
									<?php if ( $img_url ) : ?>
										<img src="<?php echo esc_url( $img_url ); ?>" alt="" />
									<?php endif; ?>
								</div>
								<button type="button" class="button dna-media-select">Select Image</button>
								<button type="button" class="button dna-media-remove" <?php echo $img_id ? '' : 'style="display:none;"'; ?>>Remove</button>
							</div>
						<?php else : ?>
							<input type="<?php echo esc_attr( in_array( $type, array( 'number', 'url', 'email' ), true ) ? $type : 'text' ); ?>" id="dna_cf_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>" class="regular-text" />
						<?php endif; ?>
						<p class="description">API key: <code><?php echo esc_html( $key ); ?></code></p>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	public static function save_post_custom_fields( $post_id ) {
		if ( ! isset( $_POST['dna_cf_post_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dna_cf_post_nonce'] ) ), 'dna_cf_post_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['dna_cf_values'] ) || ! is_array( $_POST['dna_cf_values'] ) ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$allowed_types = array();
		foreach ( self::get_matching_groups_for_post( $post ) as $group ) {
			$fields = get_post_meta( $group->ID, '_dna_cf_fields', true );
			if ( is_array( $fields ) ) {
				foreach ( $fields as $f ) {
					$allowed_types[ $f['key'] ] = $f['type'];
				}
			}
		}

		$values = wp_unslash( $_POST['dna_cf_values'] );
		foreach ( $values as $key => $raw_val ) {
			$key = sanitize_key( $key );
			if ( ! isset( $allowed_types[ $key ] ) ) {
				continue;
			}
			$type = $allowed_types[ $key ];
			if ( 'textarea' === $type ) {
				$clean = sanitize_textarea_field( $raw_val );
			} elseif ( 'url' === $type ) {
				$clean = esc_url_raw( $raw_val );
			} elseif ( 'email' === $type ) {
				$clean = sanitize_email( $raw_val );
			} elseif ( 'image' === $type ) {
				$clean = absint( $raw_val );
			} elseif ( 'checkbox' === $type ) {
				$clean = '1' === (string) $raw_val ? '1' : '0';
			} else {
				$clean = sanitize_text_field( $raw_val );
			}

			update_post_meta( $post_id, '_dna_cf_' . $key, $clean );
		}
	}

	/**
	 * Find all Field Groups matching a given post's type, ID, or categories.
	 */
	public static function get_matching_groups_for_post( WP_Post $post ) {
		$groups = get_posts(
			array(
				'post_type'      => self::GROUP_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'menu_order date',
				'order'          => 'ASC',
			)
		);

		$matching = array();
		$post_cats = 'post' === $post->post_type ? wp_get_post_categories( $post->ID ) : array();

		foreach ( $groups as $group ) {
			$rule    = get_post_meta( $group->ID, '_dna_cf_location_rule', true ) ?: 'all_pages';
			$targets = get_post_meta( $group->ID, '_dna_cf_location_targets', true );
			$targets = is_array( $targets ) ? array_map( 'intval', $targets ) : array();

			$is_match = false;
			if ( 'all_pages' === $rule && 'page' === $post->post_type ) {
				$is_match = true;
			} elseif ( 'specific_pages' === $rule && 'page' === $post->post_type && in_array( (int) $post->ID, $targets, true ) ) {
				$is_match = true;
			} elseif ( 'all_posts' === $rule && 'post' === $post->post_type ) {
				$is_match = true;
			} elseif ( 'specific_posts' === $rule && 'post' === $post->post_type && in_array( (int) $post->ID, $targets, true ) ) {
				$is_match = true;
			} elseif ( 'post_category' === $rule && 'post' === $post->post_type && ! empty( array_intersect( $post_cats, $targets ) ) ) {
				$is_match = true;
			}

			if ( $is_match ) {
				$matching[] = $group;
			}
		}

		return $matching;
	}

	/**
	 * Format all matching custom fields for REST API responses.
	 */
	public static function get_fields_data( WP_Post $post ) {
		$groups = self::get_matching_groups_for_post( $post );
		$output = array();

		foreach ( $groups as $group ) {
			$fields = get_post_meta( $group->ID, '_dna_cf_fields', true );
			if ( ! is_array( $fields ) ) {
				continue;
			}

			foreach ( $fields as $field ) {
				$key  = $field['key'];
				$type = $field['type'];
				$raw  = get_post_meta( $post->ID, '_dna_cf_' . $key, true );

				if ( 'checkbox' === $type ) {
					$output[ $key ] = ( '1' === (string) $raw );
				} elseif ( 'number' === $type ) {
					$output[ $key ] = '' === $raw ? null : ( is_numeric( $raw ) ? $raw + 0 : null );
				} elseif ( 'image' === $type ) {
					$img_id         = absint( $raw );
					$output[ $key ] = $img_id ? DNA_CMS_REST_API::format_attachment( $img_id ) : null;
				} else {
					$output[ $key ] = (string) $raw;
				}
			}
		}

		return ! empty( $output ) ? $output : new stdClass();
	}
}
