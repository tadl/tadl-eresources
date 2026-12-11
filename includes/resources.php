<?php
/**
 * Resource content, tags, editor fields, and public destination links.
 *
 * @package WP_EResources
 */

namespace TADL\EResources;

defined( 'ABSPATH' ) || exit;

const POST_TYPE      = 'resource';
const TAG_TAXONOMY   = 'resource_tag';
const URL_META       = 'resource_url';
const LINK_TEXT_META = 'resource_link_text';

function register_resources() {
	static $type = null, $tags = null;
	$existing    = get_post_type_object( POST_TYPE );
	$taxonomy    = get_taxonomy( TAG_TAXONOMY );
	if ( $existing || $taxonomy ) {
		if ( $existing && $taxonomy && $type === $existing && $tags === $taxonomy ) {
			return true;
		}
		add_action( 'admin_notices', __NAMESPACE__ . '\\type_conflict_notice' );
		return false;
	}

	$type = register_post_type(
		POST_TYPE,
		array(
			'labels'       => array(
				'name'               => __( 'Resources', 'wp-eresources' ),
				'singular_name'      => __( 'Resource', 'wp-eresources' ),
				'add_new'            => __( 'Add Resource', 'wp-eresources' ),
				'add_new_item'       => __( 'Add Resource', 'wp-eresources' ),
				'edit_item'          => __( 'Edit Resource', 'wp-eresources' ),
				'new_item'           => __( 'New Resource', 'wp-eresources' ),
				'view_item'          => __( 'View Resource', 'wp-eresources' ),
				'view_items'         => __( 'View Resources', 'wp-eresources' ),
				'search_items'       => __( 'Search Resources', 'wp-eresources' ),
				'all_items'          => __( 'All Resources', 'wp-eresources' ),
				'not_found'          => __( 'No resources found.', 'wp-eresources' ),
				'not_found_in_trash' => __( 'No resources found in Trash.', 'wp-eresources' ),
				'archives'           => __( 'Resources', 'wp-eresources' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'rest_base'    => 'resources',
			'has_archive'  => true,
			'rewrite'      => array(
				'slug'       => 'resources',
				'with_front' => false,
			),
			'menu_icon'    => 'dashicons-book',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'revisions' ),
		)
	);
	if ( is_wp_error( $type ) ) {
		return false;
	}

	$tags = register_taxonomy(
		TAG_TAXONOMY,
		POST_TYPE,
		array(
			'labels'            => array(
				'name'          => __( 'Resource Tags', 'wp-eresources' ),
				'singular_name' => __( 'Resource Tag', 'wp-eresources' ),
			),
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'resource-tags',
			// Tag archives use the native query parameter, so upgrades need no rewrite flush.
			'rewrite'           => false,
		)
	);

	register_post_meta(
		POST_TYPE,
		URL_META,
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'label'             => __( 'Destination URL', 'wp-eresources' ),
			'description'       => __( 'The public web address for opening this resource.', 'wp-eresources' ),
			'show_in_rest'      => true,
			'revisions_enabled' => true,
			'sanitize_callback' => __NAMESPACE__ . '\\destination_url',
		)
	);

	register_post_meta(
		POST_TYPE,
		LINK_TEXT_META,
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '',
			'label'             => __( 'Resource link text', 'wp-eresources' ),
			'description'       => __( 'Optional text for the link to the resource provider.', 'wp-eresources' ),
			'show_in_rest'      => true,
			'revisions_enabled' => true,
			'sanitize_callback' => 'sanitize_text_field',
		)
	);

	if ( ! current_theme_supports( 'post-thumbnails', POST_TYPE ) ) {
		$supported = get_theme_support( 'post-thumbnails' );
		$types     = $supported ? (array) $supported[0] : array();
		$types[]   = POST_TYPE;
		add_theme_support( 'post-thumbnails', $types );
		add_filter( 'the_content', __NAMESPACE__ . '\\prepend_resource_image' );
	}

	add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editor' );
	add_action( 'add_meta_boxes_resource', __NAMESPACE__ . '\\classic_link_box' );
	add_action( 'load-post.php', __NAMESPACE__ . '\\validate_classic_form' );
	add_action( 'save_post_resource', __NAMESPACE__ . '\\save_classic_link' );
	add_filter( 'rest_pre_insert_resource', __NAMESPACE__ . '\\validate_rest_link', 10, 2 );
	add_filter( 'rest_prepare_resource', __NAMESPACE__ . '\\protect_rest_link', 10, 3 );
	add_filter( 'the_content', __NAMESPACE__ . '\\append_resource_link' );
	register_deactivation_hook(
		WP_ERESOURCES_FILE,
		static function () use ( $type, $tags ) {
			if ( get_taxonomy( TAG_TAXONOMY ) === $tags ) {
				unregister_taxonomy( TAG_TAXONOMY );
			}
			if ( get_post_type_object( POST_TYPE ) === $type ) {
				unregister_post_type( POST_TYPE );
				flush_rewrite_rules( false );
			}
		}
	);
	return true;
}

function type_conflict_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'TADL EResources could not register Resources. Check other plugins and themes for a conflict with the resource post type or resource_tag taxonomy.', 'wp-eresources' ) . '</p></div>';
	}
}

/** The destination is a visitor-facing link, never a server-side fetch. */
function destination_url( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = trim( $value );
	if ( ! preg_match( '~^https?://~i', $value ) || false === filter_var( $value, FILTER_VALIDATE_URL ) || false !== strpos( $value, '\\' ) ) {
		return '';
	}
	$parts = wp_parse_url( $value );
	if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	return esc_url_raw( $value, array( 'http', 'https' ) );
}

function link_error_message() {
	return __( 'Enter an absolute http:// or https:// destination URL without a username or password, or leave the field blank.', 'wp-eresources' );
}

function validate_rest_link( $prepared_post, $request ) {
	$meta = $request->get_param( 'meta' );
	if ( is_array( $meta ) && isset( $meta[ URL_META ] ) && '' !== $meta[ URL_META ] && '' === destination_url( $meta[ URL_META ] ) ) {
		return new \WP_Error( 'invalid_resource_url', link_error_message(), array( 'status' => 400 ) );
	}
	return $prepared_post;
}

function protect_rest_link( $response, $post, $request ) {
	if ( '' !== $post->post_password && ! get_post_type_object( POST_TYPE )->get_rest_controller()->can_access_password_content( $post, $request ) ) {
		$data = $response->get_data();
		unset( $data['meta'][ URL_META ], $data['meta'][ LINK_TEXT_META ] );
		$response->set_data( $data );
	}
	return $response;
}

function enqueue_editor() {
	$screen = get_current_screen();
	if ( $screen && POST_TYPE === $screen->post_type ) {
		wp_enqueue_script(
			'wp-eresources-editor',
			plugins_url( 'assets/editor.js', WP_ERESOURCES_FILE ),
			array( 'wp-components', 'wp-core-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins' ),
			WP_ERESOURCES_VERSION,
			true
		);
	}
}

function classic_link_box() {
	remove_meta_box( 'postcustom', POST_TYPE, 'normal' );
	add_meta_box(
		'wp-eresources-link',
		__( 'Resource link', 'wp-eresources' ),
		__NAMESPACE__ . '\\render_classic_link',
		POST_TYPE,
		'normal',
		'high',
		array( '__back_compat_meta_box' => true )
	);
}

function render_classic_link( $post ) {
	wp_nonce_field( 'wp_eresources_link_' . $post->ID, 'wp_eresources_nonce' );
	?>
	<label for="wp-eresources-url"><?php esc_html_e( 'Destination URL', 'wp-eresources' ); ?></label>
	<input class="widefat" type="url" id="wp-eresources-url" name="wp_eresources_url" placeholder="https://" value="<?php echo esc_attr( get_post_meta( $post->ID, URL_META, true ) ); ?>" aria-describedby="wp-eresources-url-help">
	<p id="wp-eresources-url-help" class="description"><?php echo esc_html( link_error_message() ); ?></p>
	<p><label for="wp-eresources-link-text"><?php esc_html_e( 'Link text', 'wp-eresources' ); ?></label>
		<input class="widefat" type="text" id="wp-eresources-link-text" name="wp_eresources_link_text" value="<?php echo esc_attr( get_post_meta( $post->ID, LINK_TEXT_META, true ) ); ?>" aria-describedby="wp-eresources-link-text-help">
		<span id="wp-eresources-link-text-help" class="description"><?php esc_html_e( 'Describe the destination, or leave blank to use the resource title in the link.', 'wp-eresources' ); ?></span></p>
	<?php
}

/** Check the classic form before WordPress changes the post's title, body or status. */
function validate_classic_form() {
	if ( 'editpost' !== ( $_POST['action'] ?? '' ) || ! isset( $_POST['post_ID'], $_POST['wp_eresources_url'] ) ) {
		return;
	}
	$id = absint( $_POST['post_ID'] );
	if ( POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	check_admin_referer( 'wp_eresources_link_' . $id, 'wp_eresources_nonce' );
	$value = wp_unslash( $_POST['wp_eresources_url'] );
	if ( '' !== $value && '' === destination_url( $value ) ) {
		wp_die(
			esc_html( link_error_message() ),
			esc_html__( 'Invalid destination URL', 'wp-eresources' ),
			array(
				'response'  => 400,
				'back_link' => true,
			)
		);
	}
}

function save_classic_link( $id ) {
	if ( ! isset( $_POST['wp_eresources_url'], $_POST['wp_eresources_nonce'] ) || ! is_string( $_POST['wp_eresources_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wp_eresources_nonce'] ) ), 'wp_eresources_link_' . $id )
		|| ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$value = wp_unslash( $_POST['wp_eresources_url'] );
	if ( '' === $value ) {
		delete_post_meta( $id, URL_META );
	} else {
		$url = destination_url( $value );
		if ( '' !== $url ) {
			update_post_meta( $id, URL_META, wp_slash( $url ) );
		}
	}
	if ( isset( $_POST['wp_eresources_link_text'] ) && is_string( $_POST['wp_eresources_link_text'] ) ) {
		$text = sanitize_text_field( wp_unslash( $_POST['wp_eresources_link_text'] ) );
		if ( '' === $text ) {
			delete_post_meta( $id, LINK_TEXT_META );
		} else {
			update_post_meta( $id, LINK_TEXT_META, wp_slash( $text ) );
		}
	}
}

function is_resource_content() {
	return is_singular( POST_TYPE ) && get_queried_object_id() === get_the_ID() && ! post_password_required() && ! doing_filter( 'get_the_excerpt' );
}

function prepend_resource_image( $content ) {
	if ( is_resource_content() && has_post_thumbnail() ) {
		return get_the_post_thumbnail( get_the_ID(), 'large' ) . $content;
	}
	return $content;
}

function append_resource_link( $content ) {
	if ( is_resource_content() ) {
		$url = destination_url( get_post_meta( get_the_ID(), URL_META, true ) );
		if ( '' !== $url ) {
			$text = get_post_meta( get_the_ID(), LINK_TEXT_META, true );
			if ( '' === $text ) {
				$title = trim( wp_strip_all_tags( get_the_title() ) );
				/* translators: %s: resource title. */
				$text = '' !== $title ? sprintf( __( 'Open %s', 'wp-eresources' ), $title ) : __( 'Open resource', 'wp-eresources' );
			}
			$content .= '<p class="wp-eresources-link"><a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a></p>';
		}
	}
	return $content;
}
