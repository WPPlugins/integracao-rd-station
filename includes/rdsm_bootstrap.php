<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Caminho absoluto do diretório raiz do plugin (com trailing slash).
 *
 * @return string
 */
function rdsm_plugin_dir() {
	if ( defined( 'RDSM_PLUGIN_DIR' ) ) {
		return RDSM_PLUGIN_DIR;
	}

	if ( defined( 'RDSM_PLUGIN_FILE' ) ) {
		return plugin_dir_path( RDSM_PLUGIN_FILE );
	}

	return trailingslashit( dirname( __DIR__ ) );
}

/**
 * Carrega arquivo PHP do plugin por caminho relativo à raiz.
 *
 * @param string $relative_path Ex.: includes/helpers/rdsm_security_helper.php
 * @return bool True se o arquivo existir e foi carregado.
 */
function rdsm_load_include( $relative_path ) {
	$path = rdsm_plugin_dir() . ltrim( $relative_path, '/' );

	if ( ! file_exists( $path ) ) {
		return false;
	}

	require_once $path;

	return true;
}

/**
 * Carrega RDSMSecurityHelper com caminhos alternativos (compatível com variações de deploy).
 *
 * @return bool
 */
function rdsm_load_security_helper() {
	if ( class_exists( 'RDSMSecurityHelper', false ) ) {
		return true;
	}

	$candidates = array(
		'includes/helpers/rdsm_security_helper.php',
		'helpers/rdsm_security_helper.php',
	);

	foreach ( $candidates as $relative_path ) {
		if ( rdsm_load_include( $relative_path ) && class_exists( 'RDSMSecurityHelper', false ) ) {
			return true;
		}
	}

	if ( defined( 'RDSM_SRC_DIR' ) ) {
		$legacy_path = trailingslashit( RDSM_SRC_DIR ) . 'helpers/rdsm_security_helper.php';
		if ( file_exists( $legacy_path ) ) {
			require_once $legacy_path;
			return class_exists( 'RDSMSecurityHelper', false );
		}
	}

	return false;
}

/**
 * Aviso no admin quando arquivos obrigatórios do pacote estão ausentes.
 */
function rdsm_admin_notice_missing_security_helper() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="notice notice-error">
		<p>
			<strong>RD Station:</strong>
			<?php esc_html_e( 'Arquivo obrigatório ausente: includes/helpers/rdsm_security_helper.php. Reinstale o plugin ou atualize para a versão mais recente.', 'integracao-rd-station' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Retorna o diretório de logs resolvido (com fallback quando necessário).
 *
 * @param string|null $resolved_path Caminho resolvido em plugins_loaded.
 * @return string
 */
function rdsm_log_file_path( $resolved_path = null ) {
	static $path = null;

	if ( null !== $resolved_path ) {
		$path = $resolved_path;
		return $path;
	}

	if ( null === $path ) {
		$path = defined( 'RDSM_LOG_FILE_PATH' ) ? RDSM_LOG_FILE_PATH : WP_CONTENT_DIR . '/rdstation_logs';
	}

	return $path;
}

/**
 * Resolve caminho gravável e protege o diretório de logs após o WordPress carregar.
 */
function rdsm_init_log_directory_protection() {
	$default_path = WP_CONTENT_DIR . '/rdstation_logs';

	if ( ! is_dir( $default_path ) ) {
		wp_mkdir_p( $default_path );
	}

	$log_path = $default_path;

	if ( function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';

		global $wp_filesystem;
		if ( empty( $wp_filesystem ) ) {
			WP_Filesystem();
		}

		if ( ! empty( $wp_filesystem ) && ! $wp_filesystem->is_writable( $default_path ) ) {
			$log_path = WP_CONTENT_DIR . '/rdstation_logs_fallback';

			if ( ! $wp_filesystem->is_dir( $log_path ) ) {
				$chmod_dir = defined( 'FS_CHMOD_DIR' ) ? FS_CHMOD_DIR : 0755;
				$wp_filesystem->mkdir( $log_path, $chmod_dir );
			}
		}
	}

	rdsm_log_file_path( $log_path );

	if ( class_exists( 'RDSMSecurityHelper', false ) ) {
		RDSMSecurityHelper::protect_log_directory( $log_path );
	}
}

add_action( 'plugins_loaded', 'rdsm_init_log_directory_protection', 1 );
