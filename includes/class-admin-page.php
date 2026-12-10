<?php
/**
 * Admin screen: Tools > Quick CPT Manager.
 *
 * @package QuickCptManager
 */

declare( strict_types=1 );

namespace QuickCptManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the admin screen and handles its form submissions.
 */
final class Admin_Page {

	private const SLUG       = 'quick-cpt-manager';
	private const CAPABILITY = 'manage_options';

	/** Register admin hooks. */
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_qcm_save_post_type', array( $this, 'handle_save_post_type' ) );
		add_action( 'admin_post_qcm_save_taxonomy', array( $this, 'handle_save_taxonomy' ) );
		add_action( 'admin_post_qcm_delete', array( $this, 'handle_delete' ) );
	}

	/** Add the page under Tools. */
	public function add_menu(): void {
		add_management_page(
			__( 'Quick CPT Manager', 'quick-cpt-manager' ),
			__( 'Quick CPT Manager', 'quick-cpt-manager' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Load admin CSS on this page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'tools_page_' . self::SLUG !== $hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'qcm-admin', plugins_url( 'assets/css/admin.css', PLUGIN_FILE ), array(), VERSION );
	}

	// Form handlers.

	/** Save (add or update) a post type. */
	public function handle_save_post_type(): void {
		$this->authorize( 'qcm_save_post_type' );

		// Nonce verified in authorize().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$editing  = isset( $_POST['editing'] ) ? sanitize_key( wp_unslash( $_POST['editing'] ) ) : '';
		$key      = '' !== $editing ? $editing : ( isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '' );
		$singular = isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '';
		$plural   = isset( $_POST['plural'] ) ? sanitize_text_field( wp_unslash( $_POST['plural'] ) ) : '';
		$slug     = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';
		$icon     = isset( $_POST['menu_icon'] ) ? sanitize_text_field( wp_unslash( $_POST['menu_icon'] ) ) : '';
		$supports = isset( $_POST['supports'] ) && is_array( $_POST['supports'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['supports'] ) )
			: array();
		$flags    = $this->read_flags( array( 'public', 'has_archive', 'hierarchical' ) );
		// phpcs:enable

		$error = Store::validate_key( $key, 'post_type', $editing );
		if ( '' === $error && '' === $singular ) {
			$error = __( 'The singular label is required.', 'quick-cpt-manager' );
		}
		if ( '' !== $error ) {
			$this->redirect( 'error', $error, array( 'edit_pt' => $editing ) );
		}

		$data                       = Store::all();
		$data['post_types'][ $key ] = array_merge(
			array(
				'singular'  => $singular,
				'plural'    => '' !== $plural ? $plural : $singular,
				'slug'      => Store::clean_slug( $slug, $key ),
				'menu_icon' => Store::clean_icon( $icon ),
				'supports'  => array_values( array_intersect( $supports, Store::SUPPORTS ) ),
			),
			$flags
		);
		Store::save( $data );

		$this->redirect( 'success', __( 'Post type saved.', 'quick-cpt-manager' ) );
	}

	/** Save (add or update) a taxonomy. */
	public function handle_save_taxonomy(): void {
		$this->authorize( 'qcm_save_taxonomy' );

		// Nonce verified in authorize().
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$editing  = isset( $_POST['editing'] ) ? sanitize_key( wp_unslash( $_POST['editing'] ) ) : '';
		$key      = '' !== $editing ? $editing : ( isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '' );
		$singular = isset( $_POST['singular'] ) ? sanitize_text_field( wp_unslash( $_POST['singular'] ) ) : '';
		$plural   = isset( $_POST['plural'] ) ? sanitize_text_field( wp_unslash( $_POST['plural'] ) ) : '';
		$slug     = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : '';
		$types    = isset( $_POST['object_types'] ) && is_array( $_POST['object_types'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['object_types'] ) )
			: array();
		$flags    = $this->read_flags( array( 'public', 'hierarchical' ) );
		// phpcs:enable

		$error = Store::validate_key( $key, 'taxonomy', $editing );
		if ( '' === $error && '' === $singular ) {
			$error = __( 'The singular label is required.', 'quick-cpt-manager' );
		}
		if ( '' !== $error ) {
			$this->redirect( 'error', $error, array( 'edit_tax' => $editing ) );
		}

		$data                       = Store::all();
		$allowed                    = array_keys( $this->assignable_post_types( $data ) );
		$data['taxonomies'][ $key ] = array_merge(
			array(
				'singular'     => $singular,
				'plural'       => '' !== $plural ? $plural : $singular,
				'slug'         => Store::clean_slug( $slug, $key ),
				'object_types' => array_values( array_intersect( $types, $allowed ) ),
			),
			$flags
		);
		Store::save( $data );

		$this->redirect( 'success', __( 'Taxonomy saved.', 'quick-cpt-manager' ) );
	}

	/** Delete a post type or taxonomy definition (existing content is kept). */
	public function handle_delete(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce verified below with the item-specific action.
		$group = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : '';
		$key   = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable
		$this->authorize( 'qcm_delete_' . $group . '_' . $key );

		$data = Store::all();
		if ( ! in_array( $group, array( 'post_types', 'taxonomies' ), true ) || ! isset( $data[ $group ][ $key ] ) ) {
			$this->redirect( 'error', __( 'Item not found.', 'quick-cpt-manager' ) );
		}

		unset( $data[ $group ][ $key ] );
		if ( 'post_types' === $group ) {
			foreach ( $data['taxonomies'] as $tax_key => $tax ) {
				$data['taxonomies'][ $tax_key ]['object_types'] = array_values( array_diff( (array) ( $tax['object_types'] ?? array() ), array( $key ) ) );
			}
		}
		Store::save( $data );

		$this->redirect( 'success', __( 'Deleted. Existing posts and terms were not removed from the database.', 'quick-cpt-manager' ) );
	}

	/**
	 * Stop unless the user has the capability and a valid nonce.
	 *
	 * @param string $action Nonce action.
	 */
	private function authorize( string $action ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'quick-cpt-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Read checkbox flags from the submitted form.
	 *
	 * @param string[] $names Checkbox names.
	 * @return array<string, bool>
	 */
	private function read_flags( array $names ): array {
		$flags = array();
		foreach ( $names as $name ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called after authorize().
			$flags[ $name ] = ! empty( $_POST[ $name ] );
		}
		return $flags;
	}

	/**
	 * Save a one-time notice for the current user and go back to the page.
	 *
	 * @param string               $type    "success" or "error".
	 * @param string               $message Message text.
	 * @param array<string,string> $args    Extra query args.
	 * @return never
	 */
	private function redirect( string $type, string $message, array $args = array() ): never {
		set_transient( 'qcm_notice_' . get_current_user_id(), array( $type, $message ), MINUTE_IN_SECONDS );
		$url = add_query_arg( array_merge( array( 'page' => self::SLUG ), array_filter( $args ) ), admin_url( 'tools.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Post types a taxonomy can be attached to: posts, pages and our own types.
	 *
	 * @param array<string, mixed> $data Saved definitions.
	 * @return array<string, string> Key => label.
	 */
	private function assignable_post_types( array $data ): array {
		$types = array(
			'post' => __( 'Posts', 'quick-cpt-manager' ),
			'page' => __( 'Pages', 'quick-cpt-manager' ),
		);
		foreach ( $data['post_types'] as $key => $def ) {
			$types[ (string) $key ] = (string) ( $def['plural'] ?? $key );
		}
		return $types;
	}

	// Rendering.

	/** Render the page. */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$data = Store::all();
		// Read-only GET args that only choose which saved item to prefill.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit_pt  = isset( $_GET['edit_pt'] ) ? sanitize_key( wp_unslash( $_GET['edit_pt'] ) ) : '';
		$edit_tax = isset( $_GET['edit_tax'] ) ? sanitize_key( wp_unslash( $_GET['edit_tax'] ) ) : '';
		// phpcs:enable
		$pt  = $data['post_types'][ $edit_pt ] ?? null;
		$tax = $data['taxonomies'][ $edit_tax ] ?? null;
		?>
		<div class="wrap qcm-wrap">
			<h1><?php esc_html_e( 'Quick CPT Manager', 'quick-cpt-manager' ); ?></h1>
			<?php $this->render_notice(); ?>

			<div class="qcm-grid">
				<section class="qcm-card">
					<h2><?php echo $pt ? esc_html__( 'Edit post type', 'quick-cpt-manager' ) : esc_html__( 'Add post type', 'quick-cpt-manager' ); ?></h2>
					<?php $this->render_post_type_form( $pt ? $edit_pt : '', $pt ?? array() ); ?>
				</section>
				<section class="qcm-card">
					<h2><?php echo $tax ? esc_html__( 'Edit taxonomy', 'quick-cpt-manager' ) : esc_html__( 'Add taxonomy', 'quick-cpt-manager' ); ?></h2>
					<?php $this->render_taxonomy_form( $tax ? $edit_tax : '', $tax ?? array(), $this->assignable_post_types( $data ) ); ?>
				</section>
			</div>

			<h2><?php esc_html_e( 'Your post types', 'quick-cpt-manager' ); ?></h2>
			<?php $this->render_table( 'post_types', $data['post_types'], 'edit_pt' ); ?>

			<h2><?php esc_html_e( 'Your taxonomies', 'quick-cpt-manager' ); ?></h2>
			<?php $this->render_table( 'taxonomies', $data['taxonomies'], 'edit_tax' ); ?>

			<h2><?php esc_html_e( 'Export as PHP', 'quick-cpt-manager' ); ?></h2>
			<p><?php esc_html_e( 'Copy this into a theme or custom plugin if you want to stop using this plugin. Deactivate the plugin first to avoid registering the same items twice.', 'quick-cpt-manager' ); ?></p>
			<label class="screen-reader-text" for="qcm-export"><?php esc_html_e( 'Generated PHP code', 'quick-cpt-manager' ); ?></label>
			<textarea id="qcm-export" class="large-text code" rows="12" readonly><?php echo esc_textarea( Exporter::php() ); ?></textarea>
		</div>
		<?php
	}

	/** Print and clear the current user's notice. */
	private function render_notice(): void {
		$key    = 'qcm_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) || 2 !== count( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$class = 'error' === $notice[0] ? 'notice-error' : 'notice-success';
		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( (string) $notice[1] ) );
	}

	/**
	 * Post type form.
	 *
	 * @param string               $key Key being edited, or empty when adding.
	 * @param array<string, mixed> $def Saved values.
	 */
	private function render_post_type_form( string $key, array $def ): void {
		$supports = isset( $def['supports'] ) ? (array) $def['supports'] : array( 'title', 'editor', 'thumbnail' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="qcm_save_post_type">
			<input type="hidden" name="editing" value="<?php echo esc_attr( $key ); ?>">
			<?php wp_nonce_field( 'qcm_save_post_type' ); ?>
			<?php $this->text_field( 'pt-singular', 'singular', __( 'Singular label', 'quick-cpt-manager' ), (string) ( $def['singular'] ?? '' ), true, __( 'e.g. Project', 'quick-cpt-manager' ) ); ?>
			<?php $this->text_field( 'pt-plural', 'plural', __( 'Plural label', 'quick-cpt-manager' ), (string) ( $def['plural'] ?? '' ), false, __( 'e.g. Projects', 'quick-cpt-manager' ) ); ?>
			<?php $this->key_field( 'pt-key', $key, 20 ); ?>
			<?php $this->text_field( 'pt-slug', 'slug', __( 'URL slug', 'quick-cpt-manager' ), (string) ( $def['slug'] ?? '' ), false, __( 'e.g. portfolio', 'quick-cpt-manager' ) ); ?>
			<?php $this->text_field( 'pt-icon', 'menu_icon', __( 'Menu icon (Dashicons class)', 'quick-cpt-manager' ), (string) ( $def['menu_icon'] ?? 'dashicons-admin-post' ), false, 'dashicons-portfolio' ); ?>
			<fieldset class="qcm-field">
				<legend><?php esc_html_e( 'Options', 'quick-cpt-manager' ); ?></legend>
				<?php $this->checkbox( 'public', __( 'Public', 'quick-cpt-manager' ), $key ? ! empty( $def['public'] ) : true ); ?>
				<?php $this->checkbox( 'has_archive', __( 'Archive page', 'quick-cpt-manager' ), $key ? ! empty( $def['has_archive'] ) : true ); ?>
				<?php $this->checkbox( 'hierarchical', __( 'Hierarchical (like pages)', 'quick-cpt-manager' ), ! empty( $def['hierarchical'] ) ); ?>
			</fieldset>
			<fieldset class="qcm-field">
				<legend><?php esc_html_e( 'Supports', 'quick-cpt-manager' ); ?></legend>
				<?php foreach ( Store::SUPPORTS as $feature ) : ?>
					<label class="qcm-inline"><input type="checkbox" name="supports[]" value="<?php echo esc_attr( $feature ); ?>" <?php checked( in_array( $feature, $supports, true ) ); ?>> <?php echo esc_html( $feature ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<?php submit_button( $key ? __( 'Update post type', 'quick-cpt-manager' ) : __( 'Add post type', 'quick-cpt-manager' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Taxonomy form.
	 *
	 * @param string                $key   Key being edited, or empty when adding.
	 * @param array<string, mixed>  $def   Saved values.
	 * @param array<string, string> $types Assignable post types.
	 */
	private function render_taxonomy_form( string $key, array $def, array $types ): void {
		$selected = isset( $def['object_types'] ) ? (array) $def['object_types'] : array();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="qcm_save_taxonomy">
			<input type="hidden" name="editing" value="<?php echo esc_attr( $key ); ?>">
			<?php wp_nonce_field( 'qcm_save_taxonomy' ); ?>
			<?php $this->text_field( 'tax-singular', 'singular', __( 'Singular label', 'quick-cpt-manager' ), (string) ( $def['singular'] ?? '' ), true, __( 'e.g. Project Type', 'quick-cpt-manager' ) ); ?>
			<?php $this->text_field( 'tax-plural', 'plural', __( 'Plural label', 'quick-cpt-manager' ), (string) ( $def['plural'] ?? '' ), false, __( 'e.g. Project Types', 'quick-cpt-manager' ) ); ?>
			<?php $this->key_field( 'tax-key', $key, 32 ); ?>
			<?php $this->text_field( 'tax-slug', 'slug', __( 'URL slug', 'quick-cpt-manager' ), (string) ( $def['slug'] ?? '' ), false, __( 'e.g. project-type', 'quick-cpt-manager' ) ); ?>
			<fieldset class="qcm-field">
				<legend><?php esc_html_e( 'Attach to', 'quick-cpt-manager' ); ?></legend>
				<?php foreach ( $types as $type_key => $label ) : ?>
					<label class="qcm-inline"><input type="checkbox" name="object_types[]" value="<?php echo esc_attr( $type_key ); ?>" <?php checked( in_array( $type_key, $selected, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<fieldset class="qcm-field">
				<legend><?php esc_html_e( 'Options', 'quick-cpt-manager' ); ?></legend>
				<?php $this->checkbox( 'public', __( 'Public', 'quick-cpt-manager' ), $key ? ! empty( $def['public'] ) : true ); ?>
				<?php $this->checkbox( 'hierarchical', __( 'Hierarchical (like categories)', 'quick-cpt-manager' ), $key ? ! empty( $def['hierarchical'] ) : true ); ?>
			</fieldset>
			<?php submit_button( $key ? __( 'Update taxonomy', 'quick-cpt-manager' ) : __( 'Add taxonomy', 'quick-cpt-manager' ) ); ?>
		</form>
		<?php
	}

	/**
	 * List table of saved items.
	 *
	 * @param string                              $group    "post_types" or "taxonomies".
	 * @param array<string, array<string, mixed>> $items    Saved items.
	 * @param string                              $edit_arg Query arg used for editing.
	 */
	private function render_table( string $group, array $items, string $edit_arg ): void {
		if ( ! $items ) {
			echo '<p>' . esc_html__( 'Nothing added yet.', 'quick-cpt-manager' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Label', 'quick-cpt-manager' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Key', 'quick-cpt-manager' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Slug', 'quick-cpt-manager' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'quick-cpt-manager' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $items as $key => $def ) : ?>
				<?php
				$key        = (string) $key;
				$edit_url   = add_query_arg(
					array(
						'page'    => self::SLUG,
						$edit_arg => $key,
					),
					admin_url( 'tools.php' )
				);
				$delete_url = wp_nonce_url(
					add_query_arg(
						array(
							'action' => 'qcm_delete',
							'group'  => $group,
							'key'    => $key,
						),
						admin_url( 'admin-post.php' )
					),
					'qcm_delete_' . $group . '_' . $key
				);
				?>
				<tr>
					<td><?php echo esc_html( (string) ( $def['plural'] ?? $key ) ); ?></td>
					<td><code><?php echo esc_html( $key ); ?></code></td>
					<td><code>/<?php echo esc_html( (string) ( $def['slug'] ?? '' ) ); ?>/</code></td>
					<td>
						<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'quick-cpt-manager' ); ?></a> |
						<a class="qcm-delete" href="<?php echo esc_url( $delete_url ); ?>" onclick="return window.confirm(this.dataset.confirm);" data-confirm="<?php esc_attr_e( 'Delete this definition? Existing content stays in the database.', 'quick-cpt-manager' ); ?>"><?php esc_html_e( 'Delete', 'quick-cpt-manager' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Text input with label.
	 *
	 * @param string $id          Element id.
	 * @param string $name        Field name.
	 * @param string $label       Label text.
	 * @param string $value       Current value.
	 * @param bool   $required    Whether the field is required.
	 * @param string $placeholder Placeholder text.
	 */
	private function text_field( string $id, string $name, string $label, string $value, bool $required, string $placeholder ): void {
		printf(
			'<p class="qcm-field"><label for="%1$s">%2$s</label><input type="text" class="regular-text" id="%1$s" name="%3$s" value="%4$s" placeholder="%5$s"%6$s></p>',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			$required ? ' required' : ''
		);
	}

	/**
	 * Key input. Locked when editing, because changing a key would orphan existing content.
	 *
	 * @param string $id  Element id.
	 * @param string $key Current key.
	 * @param int    $max Max length.
	 */
	private function key_field( string $id, string $key, int $max ): void {
		?>
		<p class="qcm-field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Key (internal name)', 'quick-cpt-manager' ); ?></label>
			<?php if ( '' !== $key ) : ?>
				<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $key ); ?>" disabled>
				<span class="description"><?php esc_html_e( 'The key cannot change after creation. You can still change the URL slug.', 'quick-cpt-manager' ); ?></span>
			<?php else : ?>
				<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="key" maxlength="<?php echo esc_attr( (string) $max ); ?>" pattern="[a-z0-9_\-]+" required>
				<span class="description"><?php esc_html_e( 'Lowercase letters, numbers, dashes and underscores.', 'quick-cpt-manager' ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Checkbox with label.
	 *
	 * @param string $name    Field name.
	 * @param string $label   Label text.
	 * @param bool   $checked Whether checked.
	 */
	private function checkbox( string $name, string $label, bool $checked ): void {
		printf(
			'<label class="qcm-inline"><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label>',
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
	}
}
