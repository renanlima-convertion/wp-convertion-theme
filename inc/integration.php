<?php
/** Contrato publico e estavel para plugins integradores. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Identificador e versao do contrato. Nao expor segredos nem dados privados.
 * Plugins devem detectar a existencia desta funcao antes de integrarem.
 */
function convertion_base_integration_contract() {
    return array(
        'theme' => 'convertion-wp-tema-base',
        'theme_version' => CONVERTION_BASE_VERSION,
        'contract_version' => '1.0.0',
        'regions' => array( 'site_header', 'site_main', 'site_footer' ),
        'slots' => array( 'navigation', 'hero', 'breadcrumbs', 'content', 'sidebar', 'footer', 'popup' ),
        'hooks' => array(
            'convertion_base_before_header',
            'convertion_base_after_header',
            'convertion_base_before_content',
            'convertion_base_after_content',
            'convertion_base_before_footer',
            'convertion_base_after_footer',
        ),
        'supports' => array( 'core-block-editor', 'classic-php-templates', 'theme-json' ),
    );
}

function convertion_base_render_region( $region ) {
    $allowed = array( 'site_header', 'site_main', 'site_footer' );
    if ( in_array( $region, $allowed, true ) ) {
        do_action( 'convertion_base_region_' . $region );
    }
}

function cvtb_ready() {
	$status = apply_filters( 'convertion_base_editor_status', array() );
	return function_exists( 'convertion_editor_get_render_manifest' )
		&& is_array( $status ) && 'active' === ( $status['state'] ?? '' )
		&& cvtb_version_ok( $status['contract_version'] ?? '' );
}

function cvtb_notice() {
	if ( ! current_user_can( 'switch_themes' ) || cvtb_ready() ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$file = apply_filters( 'convertion_base_editor_file', 'convertion-editor-visual/convertion-editor-visual.php' );
	$found = is_string( $file ) && isset( get_plugins()[ $file ] );
	$active = $found && is_plugin_active( $file );
	$message = __( 'Convertion Visual ausente. O tema usa a apresentação padrão.', 'convertion-wp-tema-base' );
	$url = '';
	if ( $active ) {
		$message = __( 'Convertion Visual incompatível. É necessário o contrato 1.x.', 'convertion-wp-tema-base' );
	} elseif ( $found ) {
		$message = __( 'Convertion Visual inativo. O tema usa a apresentação padrão.', 'convertion-wp-tema-base' );
		if ( current_user_can( 'activate_plugin', $file ) ) {
			$url = wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file );
			$label = __( 'Ativar Convertion Visual', 'convertion-wp-tema-base' );
		}
	} elseif ( current_user_can( 'upload_plugins' ) ) {
		$url = admin_url( 'plugin-install.php?tab=upload' );
		$label = __( 'Instalar pelo ZIP oficial de fonte verificada', 'convertion-wp-tema-base' );
	}
	echo '<div class="notice notice-warning"><p>' . esc_html( $message );
	if ( $url ) {
		echo ' <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</p></div>';
}
add_action( 'admin_notices', 'cvtb_notice' );

function cvtb_plan() {
	static $plan;
	if ( isset( $plan ) ) {
		return $plan;
	}
	$plan = array(
		'width' => 'boxed',
		'sidebar' => is_home() || is_archive() || is_singular( 'post' ) ? 'right' : 'none',
		'breadcrumb' => false,
		'slots' => array(),
	);
	if ( ! cvtb_ready() ) {
		return $plan;
	}
	try {
		$data = cvtb_manifest( $plan );
	} catch ( Throwable $error ) {
		return $plan;
	}
	foreach ( array( 'width' => array( 'full', 'boxed' ), 'sidebar' => array( 'none', 'left', 'right' ), 'breadcrumb' => array( true, false ) ) as $key => $valid ) {
		if ( in_array( $data[ $key ] ?? null, $valid, true ) ) {
			$plan[ $key ] = $data[ $key ];
		}
	}
	$plan['slots'] = $data['slots'] ?? array();
	$plan['popups'] = $data['popups'] ?? array();
	return $plan;
}

function cvtb_slot( $key, $model = null ) {
	$id = $model ?? cvtb_plan()['slots'][ $key ] ?? '';
	if ( '' === $id ) {
		return false;
	}
	$context = cvtb_context();
	try {
		$html = apply_filters( 'convertion_base_render_slot', '', $key, $id, $context );
		if ( in_array( $key, array( 'hero', 'sidebar', 'breadcrumbs' ), true ) ) {
			$html = apply_filters( 'convertion_base_' . $key, $html, $id, $context );
		}
		$html = is_string( $html ) ? trim( wp_kses_post( $html ) ) : '';
	} catch ( Throwable $error ) {
		return false;
	}
	if ( '' === $html ) {
		return false;
	}
	do_action( 'convertion_base_before_slot', $key, $id, $context );
	echo wp_kses_post( $html );
	do_action( 'convertion_base_after_slot', $key, $id, $context );
	return true;
}

function cvtb_menu( $key ) {
	if ( cvtb_slot( $key ) || ! has_nav_menu( $key ) ) {
		return;
	}
	add_filter( 'nav_menu_item_id', '__return_empty_string' );
	wp_nav_menu( array(
		'theme_location' => $key,
		'fallback_cb' => false,
		'container' => 'nav',
		'container_class' => 'cv-' . $key,
		'container_aria_label' => get_registered_nav_menus()[ $key ],
		'items_wrap' => '<ul class="menu">%3$s</ul>',
	) );
	remove_filter( 'nav_menu_item_id', '__return_empty_string' );
}

