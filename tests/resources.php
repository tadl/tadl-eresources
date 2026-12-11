<?php
/**
 * Exercise the Resource post type on a disposable WordPress installation.
 * Run: php tests/resources.php /path/to/wordpress/wp-load.php
 *
 * @package WP_EResources
 */

namespace TADL\EResources\Tests;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || ! is_file( $argv[1] ) ) {
	exit( 1 );
}

require $argv[1];
require_once ABSPATH . 'wp-admin/includes/user.php';

function check( $ok, $message ) {
	if ( ! $ok ) {
		throw new \RuntimeException( $message );
	}
}

function request( $method, $path, $params = array(), $collection = 'resources' ) {
	$request = new \WP_REST_Request( $method, '/wp/v2/' . $collection . $path );
	foreach ( $params as $key => $value ) {
		$request->set_param( $key, $value );
	}
	return rest_do_request( $request );
}

/** Exercise the front-end content filter in the context of the resource page. */
function resource_content( $id ) {
	global $wp_query;
	$previous = $wp_query;
	$wp_query = new \WP_Query(
		array(
			'post_type' => 'resource',
			'p'         => $id,
		)
	);
	try {
		$wp_query->the_post();
		return apply_filters( 'the_content', get_the_content() );
	} finally {
		$wp_query = $previous;
		wp_reset_postdata();
	}
}

$type = get_post_type_object( 'resource' );
check( $type && $type->public && $type->show_in_rest, 'Activate TADL EResources on the test installation.' );
foreach ( array( 'title', 'editor', 'thumbnail' ) as $feature ) {
	check( post_type_supports( 'resource', $feature ), 'Resource must support ' . $feature );
}
$taxonomy = get_taxonomy( 'resource_tag' );
check( $taxonomy && $taxonomy->public && is_taxonomy_viewable( $taxonomy ) && $taxonomy->show_in_rest, 'Resource Tags must be available in the editor and to public queries.' );
check( ! $taxonomy->hierarchical && array( 'resource' ) === $taxonomy->object_type, 'Resource Tags should be flat and belong only to Resources.' );
check( \TADL\EResources\register_resources() && $type === get_post_type_object( 'resource' ) && $taxonomy === get_taxonomy( 'resource_tag' ), 'Repeated registration must preserve both owned objects.' );

$editor = wp_insert_user(
	array(
		'user_login' => 'eresources-test-' . wp_generate_uuid4(),
		'user_pass'  => wp_generate_password( 32 ),
		'role'       => 'editor',
	)
);
check( ! is_wp_error( $editor ), 'Could not create the fixture editor.' );
$id     = 0;
$tag_id = 0;
$url    = 'https://example.org/collections/maps?branch=central&lang=en';
try {
	wp_set_current_user( $editor );
	$response = request(
		'POST',
		'',
		array(
			'title'   => 'Local History Atlas',
			'content' => 'Historical maps from the public collection.',
			'status'  => 'publish',
			'meta'    => array( 'resource_url' => $url ),
		)
	);
	$data     = $response->get_data();
	$id       = isset( $data['id'] ) ? (int) $data['id'] : 0;
	check( 201 === $response->get_status() && $id, 'An editor should be able to publish a resource.' );
	$path = '/' . $id;
	check( array() === $data['resource-tags'], 'Resources should start without any tags.' );
	$tag_response = request( 'POST', '', array( 'name' => 'Local history ' . wp_generate_uuid4() ), 'resource-tags' );
	$tag_id       = (int) ( $tag_response->get_data()['id'] ?? 0 );
	check( 201 === $tag_response->get_status() && $tag_id, 'An editor should be able to create a Resource Tag.' );
	$response = request( 'POST', $path, array( 'resource-tags' => array( $tag_id ) ) );
	check( 200 === $response->get_status() && array( $tag_id ) === $response->get_data()['resource-tags'], 'An editor should be able to tag an existing resource.' );

	check( false !== strpos( resource_content( $id ), '>Open Local History Atlas</a>' ), 'The default link caption identifies the resource.' );
	$caption  = 'Browse maps & atlases';
	$response = request( 'POST', $path, array( 'meta' => array( 'resource_link_text' => '<b>Browse</b> maps & atlases' ) ) );
	check( 200 === $response->get_status() && get_post_meta( $id, 'resource_link_text', true ) === $caption, 'Store optional link text as plain text.' );
	check( false !== strpos( resource_content( $id ), '>' . esc_html( $caption ) . '</a>' ), 'Render an escaped provider link caption.' );
	check( get_post_meta( $id, 'resource_url', true ) === $url, 'Store the destination including its query parameters.' );

	wp_set_current_user( 0 );
	$data = request( 'GET', $path )->get_data();
	check( 'Local History Atlas' === $data['title']['rendered'] && $url === $data['meta']['resource_url'], 'The published entry should expose its title and destination.' );
	check( $caption === $data['meta']['resource_link_text'], 'Published resource link text should be available through REST.' );
	check( false !== strpos( $data['content']['rendered'], 'Historical maps' ), 'Retain the resource description.' );
	check( request( 'POST', $path, array( 'meta' => array( 'resource_url' => '' ) ) )->get_status() >= 400, 'Anonymous requests must not change the link.' );
	$tagged = request( 'GET', '', array( 'resource-tags' => array( $tag_id ) ) );
	check( 200 === $tagged->get_status() && array( $id ) === wp_list_pluck( $tagged->get_data(), 'id' ), 'The public Resource collection should filter by Resource Tag.' );

	wp_set_current_user( $editor );
	foreach ( array( 'Not a URL', 'ftp://example.org/collections', 'https://user@example.org/maps' ) as $invalid ) {
		$response = request( 'POST', $path, array( 'meta' => array( 'resource_url' => $invalid ) ) );
		check( 400 === $response->get_status() && get_post_meta( $id, 'resource_url', true ) === $url, 'Reject invalid destinations while retaining the saved URL.' );
	}

	$password = wp_generate_password();
	check( 200 === request( 'POST', $path, array( 'password' => $password ) )->get_status(), 'The resource should support password protection.' );
	wp_set_current_user( 0 );
	$locked = request( 'GET', $path )->get_data();
	check( empty( $locked['meta']['resource_url'] ) && empty( $locked['meta']['resource_link_text'] ), 'A locked resource should withhold the destination and link text from public REST responses.' );
	$unlocked = request( 'GET', $path, array( 'password' => $password ) )->get_data();
	check( $url === $unlocked['meta']['resource_url'] && $caption === $unlocked['meta']['resource_link_text'], 'The correct password should unlock the provider link.' );

	wp_set_current_user( $editor );
	$response = request(
		'POST',
		$path,
		array(
			'password' => '',
			'meta'     => array( 'resource_link_text' => '' ),
		)
	);
	check( 200 === $response->get_status() && false !== strpos( resource_content( $id ), '>Open Local History Atlas</a>' ), 'Clearing just the caption restores a link with the resource title.' );
	$response = request( 'POST', $path, array( 'meta' => array( 'resource_url' => '' ) ) );
	check( 200 === $response->get_status() && '' === get_post_meta( $id, 'resource_url', true ), 'Clearing the link should persist.' );
	$response = request( 'POST', $path, array( 'resource-tags' => array() ) );
	check( 200 === $response->get_status() && array() === $response->get_data()['resource-tags'], 'An editor should be able to remove the tag.' );
	echo "Resource registration, tags, editor and visitor access, REST fields, URL validation, link captions, password protection, and clearing the link passed.\n";
} finally {
	wp_set_current_user( 0 );
	if ( $id ) {
		wp_delete_post( $id, true );
	}
	if ( $tag_id ) {
		wp_delete_term( $tag_id, 'resource_tag' );
	}
	wp_delete_user( $editor );
}

// Exercise a second plugin registering the taxonomy first. Registry changes last only this request.
unregister_taxonomy( 'resource_tag' );
unregister_post_type( 'resource' );
$owner = register_taxonomy( 'resource_tag', 'post', array( 'public' => false, 'rewrite' => false ) );
check( ! is_wp_error( $owner ), 'Could not simulate the existing taxonomy.' );
check( ! \TADL\EResources\register_resources(), 'A taxonomy collision must stop registration.' );
check( ! post_type_exists( 'resource' ) && $owner === get_taxonomy( 'resource_tag' ), 'Leave the other owner intact without creating the post type.' );
check( false !== has_action( 'admin_notices', 'TADL\\EResources\\type_conflict_notice' ), 'Warn administrators when registration is skipped.' );
echo "Repeated registration and taxonomy collision checks passed.\n";
