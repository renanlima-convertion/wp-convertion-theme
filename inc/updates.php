<?php
/**
 * Atualizador de releases assinadas do tema. Somente o WordPress instala.
 * Não contém tokens, chaves privadas, credenciais nem endpoints configuráveis.
 */
defined( 'ABSPATH' ) || exit;

define( 'CVTB_UPDATE_REPOSITORY', 'renanlima-convertion/wp-convertion-theme' );
define( 'CVTB_UPDATE_SLUG', 'convertion-wp-tema-base' );
define( 'CVTB_UPDATE_BASE', 'https://github.com/' . CVTB_UPDATE_REPOSITORY );
define( 'CVTB_UPDATE_MARKER', 'https://convertion-update.invalid/theme/v' );
define( 'CVTB_UPDATE_CACHE', 'cvtb_signed_release_v1' );
define( 'CVTB_UPDATE_MAX_ZIP', 20 * 1024 * 1024 );

function cvtb_update_error( $code ) {
	// Não expõe URLs temporárias do CDN ou respostas remotas.
	return new WP_Error( 'cvtb_update_' . $code, __( 'A atualização do WP Convertion Theme foi bloqueada: não foi possível verificar uma versão oficial e compatível. Confira a documentação e repita a verificação.', 'convertion-wp-tema-base' ) );
}

/** A autoridade é a chave pública provisionada pelo administrador via canal confiável. */
function cvtb_update_key() {
	if ( ! defined( 'CVTB_UPDATE_PUBLIC_KEY' ) || ! is_string( CVTB_UPDATE_PUBLIC_KEY )
		|| ! function_exists( 'sodium_crypto_sign_verify_detached' ) || ! class_exists( 'ZipArchive' ) ) {
		return false;
	}
	$key = base64_decode( CVTB_UPDATE_PUBLIC_KEY, true );
	return is_string( $key ) && 32 === strlen( $key ) && base64_encode( $key ) === CVTB_UPDATE_PUBLIC_KEY ? $key : false;
}

/** Versões estáveis, sem pre-release, metacaracteres ou componentes gigantes. */
function cvtb_update_version( $value, $minimum = false ) {
	return is_string( $value ) && preg_match( $minimum
		? '/^(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})(?:\.(?:0|[1-9][0-9]{0,7}))?$/D'
		: '/^(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})\.(?:0|[1-9][0-9]{0,7})$/D', $value );
}

function cvtb_update_package_url( $version ) {
	return CVTB_UPDATE_BASE . '/releases/download/v' . $version . '/wp-convertion-theme-' . $version . '.zip';
}

/** Verifica assinatura sobre os bytes originais ANTES de interpretar qualquer JSON. */
function cvtb_update_validate( $raw, $signature, $key, $installed, $wordpress, $php ) {
	if ( ! is_string( $raw ) || strlen( $raw ) > 16384 || ! is_string( $signature ) || strlen( $signature ) > 256
		|| ! is_string( $key ) || 32 !== strlen( $key ) || ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
		return cvtb_update_error( 'signature' );
	}
	$encoded = trim( $signature );
	$sig = base64_decode( $encoded, true );
	if ( ! is_string( $sig ) || 64 !== strlen( $sig ) || base64_encode( $sig ) !== $encoded ) {
		return cvtb_update_error( 'signature' );
	}
	try {
		if ( ! sodium_crypto_sign_verify_detached( $sig, $raw, $key ) ) {
			return cvtb_update_error( 'signature' );
		}
		$data = json_decode( $raw, true, 8, JSON_THROW_ON_ERROR );
	} catch ( Throwable $error ) {
		return cvtb_update_error( 'signature' );
	}
	if ( ! is_array( $data ) || 7 !== count( $data ) || 1 !== ( $data['schema'] ?? null )
		|| CVTB_UPDATE_REPOSITORY !== ( $data['repository'] ?? null )
		|| ! cvtb_update_version( $data['version'] ?? null )
		|| ! cvtb_update_version( $data['requires_wp'] ?? null, true )
		|| ! cvtb_update_version( $data['requires_php'] ?? null, true )
		|| ( $data['package'] ?? null ) !== cvtb_update_package_url( $data['version'] )
		|| ! is_string( $data['sha256'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $data['sha256'] ) ) {
		return cvtb_update_error( 'manifest' );
	}
	if ( ! cvtb_update_version( $installed ) || version_compare( $data['version'], $installed, '<=' ) ) {
		return cvtb_update_error( 'version' );
	}
	if ( version_compare( $wordpress, $data['requires_wp'], '<' ) || version_compare( $php, $data['requires_php'], '<' ) ) {
		return cvtb_update_error( 'compatibility' );
	}
	return $data;
}

/** Somente URLs HTTPS do GitHub e CDNs oficiais de assets de Releases. */
function cvtb_update_safe_url( $url ) {
	if ( ! is_string( $url ) || strlen( $url ) > 8192 || preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ) {
		return false;
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' )
		|| isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) || isset( $parts['fragment'] ) ) {
		return false;
	}
	$host = $parts['host'] ?? '';
	if ( 'github.com' === $host ) {
		return ! isset( $parts['query'] ) && 0 === strpos( $parts['path'] ?? '', '/' . CVTB_UPDATE_REPOSITORY . '/releases/' );
	}
	return in_array( $host, array( 'release-assets.githubusercontent.com', 'objects.githubusercontent.com', 'github-releases.githubusercontent.com' ), true );
}

/** Faz requisição segura; segue no máximo três redirects HTTPS autorizados. */
function cvtb_update_get( $url, $max, $filename = '' ) {
	$args = array(
		'timeout' => $filename ? 45 : 8,
		'redirection' => 0,
		'sslverify' => true,
		'reject_unsafe_urls' => true,
		'limit_response_size' => $max + 1,
		'decompress' => false,
		'headers' => array( 'Accept-Encoding' => 'identity' ),
	);
	if ( $filename ) {
		$args['stream'] = true;
		$args['filename'] = $filename;
	}
	for ( $hop = 0; $hop <= 3; ++$hop ) {
		if ( ! cvtb_update_safe_url( $url ) ) {
			return cvtb_update_error( 'url' );
		}
		$response = wp_safe_remote_get( $url, $args );
		if ( is_wp_error( $response ) ) {
			return cvtb_update_error( 'network' );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $status ) {
			if ( $filename ) {
				clearstatcache( true, $filename );
				$size = is_file( $filename ) ? filesize( $filename ) : false;
				return is_int( $size ) && $size > 0 && $size <= $max ? $filename : cvtb_update_error( 'size' );
			}
			$body = wp_remote_retrieve_body( $response );
			return is_string( $body ) && strlen( $body ) <= $max ? $body : cvtb_update_error( 'size' );
		}
		if ( ! in_array( $status, array( 301, 302, 303, 307, 308 ), true ) ) {
			return cvtb_update_error( 'http' );
		}
		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( is_string( $location ) && 0 === strpos( $location, '/' ) && 0 !== strpos( $location, '//' ) ) {
			$location = 'https://' . wp_parse_url( $url, PHP_URL_HOST ) . $location;
		}
		$url = $location;
	}
	return cvtb_update_error( 'redirects' );
}

/** Lê cache de bytes assinados ou busca a última release estável. Cache nunca substitui validação. */
function cvtb_update_manifest( $fresh = false ) {
	$key = cvtb_update_key();
	if ( false === $key ) {
		return cvtb_update_error( 'missing_key' );
	}
	$theme = wp_get_theme( CVTB_UPDATE_SLUG );
	$installed = $theme->get( 'Version' );
	$fingerprint = hash( 'sha256', $key );
	$cache = $fresh ? false : get_site_transient( CVTB_UPDATE_CACHE );
	if ( is_array( $cache ) && ( $cache['key'] ?? '' ) === $fingerprint ) {
		return isset( $cache['raw'], $cache['signature'] )
			? cvtb_update_validate( $cache['raw'], $cache['signature'], $key, $installed, get_bloginfo( 'version' ), PHP_VERSION )
			: cvtb_update_error( 'unavailable' );
	}
	$raw = cvtb_update_get( CVTB_UPDATE_BASE . '/releases/latest/download/update.json', 16384 );
	$signature = is_wp_error( $raw ) ? $raw : cvtb_update_get( CVTB_UPDATE_BASE . '/releases/latest/download/update.sig', 256 );
	if ( is_wp_error( $signature ) ) {
		set_site_transient( CVTB_UPDATE_CACHE, array( 'key' => $fingerprint ), 600 );
		return $signature;
	}
	$result = cvtb_update_validate( $raw, $signature, $key, $installed, get_bloginfo( 'version' ), PHP_VERSION );
	// Os dados brutos nunca serão aceitos sem nova verificação; falhas têm cache mais curto.
	set_site_transient( CVTB_UPDATE_CACHE, array( 'key' => $fingerprint, 'raw' => $raw, 'signature' => $signature ), is_wp_error( $result ) ? 600 : 900 );
	return $result;
}

/** Oferece dados ao atualizador nativo; não fornece uma URL de ZIP que possa contornar a verificação. */
function cvtb_update_response( $update, $theme_data, $stylesheet, $locales ) {
	if ( CVTB_UPDATE_SLUG !== $stylesheet || CVTB_UPDATE_BASE !== ( $theme_data['UpdateURI'] ?? null ) ) {
		return $update;
	}
	$data = cvtb_update_manifest();
	if ( is_wp_error( $data ) ) {
		return false;
	}
	return array(
		'id' => CVTB_UPDATE_BASE,
		'theme' => CVTB_UPDATE_SLUG,
		'version' => $data['version'],
		'url' => CVTB_UPDATE_BASE . '/releases/tag/v' . $data['version'],
		'package' => CVTB_UPDATE_MARKER . $data['version'],
		'requires' => $data['requires_wp'],
		'requires_php' => $data['requires_php'],
	);
}
add_filter( 'update_themes_github.com', 'cvtb_update_response', PHP_INT_MAX, 4 );

/** Exige ZIP válido, pasta canônica, caminhos seguros e cabeçalhos coerentes com o manifesto. */
function cvtb_update_check_zip( $file, $data ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return false;
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $file, ZipArchive::CHECKCONS ) ) {
		return false;
	}
	try {
		if ( $zip->numFiles < 2 || $zip->numFiles > 2000 ) {
			return false;
		}
		$seen = array();
		$total = 0;
		$root = CVTB_UPDATE_SLUG . '/';
		for ( $i = 0; $i < $zip->numFiles; ++$i ) {
			$stat = $zip->statIndex( $i );
			$name = $stat['name'] ?? '';
			if ( ! $stat || 0 !== strpos( $name, $root ) || ! preg_match( '#^[a-zA-Z0-9_./-]+$#D', $name )
				|| preg_match( '#(^|/)\.\.?(/|$)|//#', $name ) || isset( $seen[ strtolower( rtrim( $name, '/' ) ) ] ) ) {
				return false;
			}
			$seen[ strtolower( rtrim( $name, '/' ) ) ] = true;
			$total += (int) $stat['size'];
			if ( $total > 100 * 1024 * 1024 ) {
				return false;
			}
			if ( $zip->getExternalAttributesIndex( $i, $opsys, $attrs ) && 3 === $opsys ) {
				$mode = ( $attrs >> 16 ) & 0170000;
				if ( ! in_array( $mode, array( 0, 0100000, 0040000 ), true ) ) {
					return false;
				}
			}
		}
		$style = $zip->getFromName( $root . 'style.css', 8192 );
		return is_string( $style ) && false !== $zip->locateName( $root . 'functions.php' )
			&& preg_match( '/^Version:\s*([^\r\n]+)$/m', $style, $version ) && trim( $version[1] ) === $data['version']
			&& preg_match( '/^Requires at least:\s*([^\r\n]+)$/m', $style, $requires ) && trim( $requires[1] ) === $data['requires_wp']
			&& preg_match( '/^Requires PHP:\s*([^\r\n]+)$/m', $style, $requires_php ) && trim( $requires_php[1] ) === $data['requires_php']
			&& preg_match( '/^Update URI:\s*([^\r\n]+)$/m', $style, $uri ) && trim( $uri[1] ) === CVTB_UPDATE_BASE;
	} finally {
		$zip->close();
	}
}

/** Revalida release na hora de instalar, obtém ZIP temporário e verifica hash antes da extração. */
function cvtb_update_download( $reply, $package, $upgrader, $hook_extra ) {
	$our_marker = is_string( $package ) && 0 === strpos( $package, CVTB_UPDATE_MARKER );
	$target = CVTB_UPDATE_SLUG === ( $hook_extra['theme'] ?? null )
		&& 'theme' === ( $hook_extra['type'] ?? null ) && 'update' === ( $hook_extra['action'] ?? null );
	if ( ! $target ) {
		return $our_marker ? cvtb_update_error( 'target' ) : $reply;
	}
	if ( is_wp_error( $reply ) ) {
		return $reply;
	}
	if ( ! $our_marker || false !== $reply ) {
		return cvtb_update_error( 'package' );
	}
	$data = cvtb_update_manifest( true );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	if ( CVTB_UPDATE_MARKER . $data['version'] !== $package ) {
		return cvtb_update_error( 'refresh' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$file = wp_tempnam( 'wp-convertion-theme-' . $data['version'] . '.zip' );
	if ( ! is_string( $file ) || '' === $file ) {
		return cvtb_update_error( 'tempfile' );
	}
	$return = cvtb_update_get( $data['package'], CVTB_UPDATE_MAX_ZIP, $file );
	if ( is_wp_error( $return ) || ! is_file( $file ) || ! hash_equals( $data['sha256'], hash_file( 'sha256', $file ) ?: '' )
		|| ! cvtb_update_check_zip( $file, $data ) ) {
		if ( is_file( $file ) ) {
			wp_delete_file( $file );
		}
		return cvtb_update_error( 'integrity' );
	}
	return $file;
}
add_filter( 'upgrader_pre_download', 'cvtb_update_download', PHP_INT_MAX, 4 );

/** Respeita a seleção de autoatualização feita no painel, jamais a força. */
function cvtb_update_auto_allowed( $allowed, $item ) {
	if ( CVTB_UPDATE_SLUG !== ( $item->theme ?? null ) ) {
		return $allowed;
	}
	return is_string( $item->package ?? null ) && 0 === strpos( $item->package, CVTB_UPDATE_MARKER )
		&& false !== cvtb_update_key() ? $allowed : false;
}
add_filter( 'auto_update_theme', 'cvtb_update_auto_allowed', PHP_INT_MAX, 2 );
