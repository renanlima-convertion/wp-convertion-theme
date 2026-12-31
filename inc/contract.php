<?php
defined( 'ABSPATH' ) || exit;

function convertion_base_get_contract() {
	return array(
		'contract_id'      => 'convertion-wp-editor',
		'contract_version' => '1.0.0',
		'theme'            => array(
			'id'      => 'convertion-wp-tema-base',
			'version' => CONVERTION_BASE_VERSION,
		),
		'regions'          => array( 'navigation', 'body', 'footer' ),
		'menu_slots'       => array(
			'header_primary', 'header_secondary', 'header_auxiliary', 'mobile_primary',
			'sidebar_primary', 'sidebar_secondary', 'footer_primary', 'footer_secondary',
		),
		'capabilities'     => array(
			'contextual_templates', 'reusable_models', 'inclusion_exclusion_rules',
			'device_conditions', 'hero', 'sidebar', 'breadcrumbs', 'responsive_grid', 'popup_insertion',
		),
	);
}

function cvtb_context() {
	static $context;
	if ( isset( $context ) ) {
		return $context;
	}
	$context = array( 'type' => 'index', 'object_id' => (int) get_queried_object_id() );
	foreach ( array( '404', 'search', 'home', 'front_page', 'page', 'single', 'category', 'tag', 'author', 'date', 'archive', 'singular' ) as $type ) {
		if ( call_user_func( 'is_' . $type ) ) {
			$context['type'] = $type;
			break;
		}
	}
	$extra = apply_filters( 'convertion_base_context', $context );
	if ( is_array( $extra ) ) {
		$context += $extra;
	}
	return $context;
}

function cvtb_version_ok( $value ) {
	return is_string( $value ) && preg_match( '/^1\.[0-9]+\.[0-9]+$/D', $value );
}

function cvtb_manifest( $defaults ) {
	$context = cvtb_context();
	$manifest = convertion_editor_get_render_manifest( $context );
	if ( ! is_array( $manifest ) || ! cvtb_version_ok( $manifest['contract_version'] ?? null )
		|| ( $manifest['context']['type'] ?? null ) !== $context['type']
		|| ( $manifest['context']['object_id'] ?? null ) !== $context['object_id']
		|| ! is_array( $manifest['resolved'] ?? null ) ) {
		return array();
	}
	$resolved = $manifest['resolved'];
	$slots = array();
	foreach ( convertion_base_get_contract()['menu_slots'] as $key ) {
		$region = 0 === strpos( $key, 'footer_' ) ? 'footer' : ( 0 === strpos( $key, 'sidebar_' ) ? 'body' : 'navigation' );
		$slots[ $key ] = $resolved[ $region ][ $key ] ?? null;
	}
	foreach ( array( 'hero', 'content', 'sidebar', 'breadcrumbs' ) as $key ) {
		$slots[ $key ] = $resolved['body'][ $key ] ?? null;
	}
	foreach ( array( 'navigation', 'footer' ) as $key ) {
		$slots[ $key ] = $resolved[ $key ]['content'] ?? null;
	}
	$plan = array();
	$layout = $resolved['body']['layout'] ?? null;
	$settings = apply_filters( 'convertion_base_layout', $defaults, cvtb_model_id( $layout ), $context );
	if ( is_array( $settings ) ) {
		$plan = array_intersect_key( $settings, array_flip( array( 'width', 'sidebar', 'breadcrumb' ) ) );
	}
	foreach ( $slots as $slot => $id ) {
		$plan['slots'][ $slot ] = cvtb_model_id( $id );
	}
	$popups = $resolved['popup'] ?? array();
	if ( is_array( $popups ) ) {
		$plan['popups'] = array_unique( array_filter( array_map( 'cvtb_model_id', $popups ) ) );
	}
	return $plan;
}

function cvtb_model_id( $value ) {
	return is_string( $value ) && preg_match( '/^[A-Za-z0-9_-]{1,128}$/D', $value ) ? $value : '';
}

function cvtb_popup() {
	foreach ( cvtb_plan()['popups'] ?? array() as $id ) {
		cvtb_slot( 'popup', $id );
	}
}
add_action( 'wp_footer', 'cvtb_popup', 5 );

