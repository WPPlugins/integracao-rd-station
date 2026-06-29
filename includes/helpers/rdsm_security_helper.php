<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RDSMSecurityHelper {

	/**
	 * Valida requisição AJAX de administrador com nonce dedicado.
	 * @param string   $nonce_action Ação usada em wp_create_nonce / check_ajax_referer.
	 * @param string   $nonce_key    Nome do campo POST/GET com o nonce.
	 * @param string   $capability   Capability exigida (padrão: manage_options).
	 * @param int|null $object_id    ID do objeto para capabilities meta (ex.: edit_post).
	 */
	public static function verify_admin_ajax( $nonce_action, $nonce_key, $capability = 'manage_options', $object_id = null ) {
		check_ajax_referer( $nonce_action, $nonce_key );

		$allowed = ( null !== $object_id )
			? current_user_can( $capability, $object_id )
			: current_user_can( $capability );

		if ( ! $allowed ) {
			wp_die(
				esc_html__( 'Unauthorized', 'integracao-rd-station' ),
				esc_html__( 'Forbidden', 'integracao-rd-station' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Valida AJAX para telas que exigem admin ou editor com permissão de post.
	 * @param string $nonce_action Ação do nonce.
	 * @param string $nonce_key    Campo do nonce.
	 */
	public static function verify_editor_or_admin_ajax( $nonce_action, $nonce_key ) {
		check_ajax_referer( $nonce_action, $nonce_key );

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'edit_posts' ) ) {
			wp_die(
				esc_html__( 'Unauthorized', 'integracao-rd-station' ),
				esc_html__( 'Forbidden', 'integracao-rd-station' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Valida formato do refresh token OAuth.
	 * @param mixed $raw_token Valor bruto recebido.
	 * @return string|false Token sanitizado ou false se inválido.
	 */
	public static function validate_refresh_token( $raw_token ) {
		if ( ! is_string( $raw_token ) ) {
			return false;
		}

		$token = sanitize_text_field( wp_unslash( $raw_token ) );

		if ( ! preg_match( '/^[a-zA-Z0-9_\-]{10,128}$/', $token ) ) {
			return false;
		}

		return $token;
	}

	/**
	 * Gera hash estável para nome de arquivo de log (nunca expõe o token).
	 *
	 * @param string $refresh_token Refresh token validado.
	 * @return string Hash MD5 em hexadecimal.
	 */
	public static function hash_refresh_token_for_log( $refresh_token ) {
		return md5( $refresh_token );
	}

	/**
	 * Retorna nome do arquivo de log (.log) baseado no hash armazenado.
	 *
	 * @return string Nome do arquivo ou string vazia se não houver credencial.
	 */
	public static function get_log_file_basename() {
		$hash = get_option( 'rdsm_refresh_token_file_hash', '' );

		if ( ! empty( $hash ) && preg_match( '/^[a-f0-9]{32}$/', $hash ) ) {
			return $hash . '.log';
		}

		$legacy_token = get_option( 'rdsm_refresh_token', '' );
		if ( empty( $legacy_token ) ) {
			return '';
		}

		$validated = self::validate_refresh_token( $legacy_token );
		if ( false === $validated ) {
			return '';
		}

		$hash = self::hash_refresh_token_for_log( $validated );
		update_option( 'rdsm_refresh_token_file_hash', $hash, false );

		return $hash . '.log';
	}

	/**
	 * Persiste hash do refresh token para uso em arquivos de log.
	 *
	 * @param string $refresh_token Refresh token já validado.
	 */
	public static function update_log_file_hash( $refresh_token ) {
		update_option(
			'rdsm_refresh_token_file_hash',
			self::hash_refresh_token_for_log( $refresh_token ),
			false
		);
	}

	/**
	 * Protege diretório de logs contra acesso HTTP direto.
	 *
	 * @param string $directory Caminho absoluto do diretório.
	 */
	public static function protect_log_directory( $directory ) {
		if ( ! is_dir( $directory ) ) {
			wp_mkdir_p( $directory );
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		global $wp_filesystem;
		if ( empty( $wp_filesystem ) ) {
			WP_Filesystem();
		}

		if ( empty( $wp_filesystem ) ) {
			return;
		}

		$chmod_file = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;

		$htaccess_path = trailingslashit( $directory ) . '.htaccess';
		if ( ! $wp_filesystem->exists( $htaccess_path ) ) {
			$wp_filesystem->put_contents(
				$htaccess_path,
				"Order deny,allow\nDeny from all\n",
				$chmod_file
			);
		}

		$index_path = trailingslashit( $directory ) . 'index.php';
		if ( ! $wp_filesystem->exists( $index_path ) ) {
			$wp_filesystem->put_contents(
				$index_path,
				"<?php\n// Silence is golden.\n",
				$chmod_file
			);
		}
	}

	/**
	 * Configuração localizada para scripts admin (nonces por ação AJAX).
	 *
	 * @return array
	 */
	public static function get_admin_ajax_config() {
		$definitions = array(
			'persistTokens'           => array(
				'action'       => 'rd-persist-tokens',
				'nonce_action' => 'rd-persist-tokens-nonce',
				'nonce_key'    => 'rd_persist_tokens_nonce',
			),
			'persistLegacyTokens'     => array(
				'action'       => 'rd-persist-legacy-tokens',
				'nonce_action' => 'rd-persist-legacy-tokens-nonce',
				'nonce_key'    => 'rd_persist_legacy_tokens_nonce',
			),
			'disconnectOauth'         => array(
				'action'       => 'rdsm-disconnect-oauth',
				'nonce_action' => 'rdsm-disconnect-oauth-nonce',
				'nonce_key'    => 'rdsm_disconnect_oauth_nonce',
			),
			'authorizationCheck'      => array(
				'action'       => 'rdsm-authorization-check',
				'nonce_action' => 'rdsm-authorization-check-nonce',
				'nonce_key'    => 'rdsm_authorization_check_nonce',
			),
			'updateTrackingCode'      => array(
				'action'       => 'rdsm-update-tracking-code-status',
				'nonce_action' => 'rdsm-update-tracking-code-status-nonce',
				'nonce_key'    => 'rdsm_update_tracking_code_nonce',
			),
			'loadLogFile'             => array(
				'action'       => 'rdsm-log-file',
				'nonce_action' => 'rdsm-log-file-nonce',
				'nonce_key'    => 'rdsm_log_file_nonce',
			),
			'clearLogFile'            => array(
				'action'       => 'rdsm-clear-log-file',
				'nonce_action' => 'rdsm-clear-log-file-nonce',
				'nonce_key'    => 'rdsm_clear_log_file_nonce',
			),
			'getLogByFilter'          => array(
				'action'       => 'rdsm_get_log_by_filter',
				'nonce_action' => 'rdsm-get-log-by-filter-nonce',
				'nonce_key'    => 'rdsm_get_log_by_filter_nonce',
			),
			'customFields'            => array(
				'action'       => 'rdsm-custom-fields',
				'nonce_action' => 'rdsm-custom-fields-nonce',
				'nonce_key'    => 'rdsm_custom_fields_nonce',
			),
			'woocommerceFields'       => array(
				'action'       => 'rdsm-woocommerce-fields',
				'nonce_action' => 'rdsm-woocommerce-fields-nonce',
				'nonce_key'    => 'rdsm_woocommerce_fields_nonce',
			),
		);

		$nonces = array();
		foreach ( $definitions as $key => $definition ) {
			$nonces[ $key ] = array_merge(
				$definition,
				array( 'value' => wp_create_nonce( $definition['nonce_action'] ) )
			);
		}

		return array( 'nonces' => $nonces );
	}
}
