<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RDSMLogFileHelper {

	/**
	 * Caminho absoluto do arquivo de log da instalação atual.
	 *
	 * @return string|false
	 */
	private static function get_log_file_path() {
		$basename = '';

		if ( class_exists( 'RDSMSecurityHelper', false ) ) {
			$basename = RDSMSecurityHelper::get_log_file_basename();
		} else {
			$refresh_token = get_option( 'rdsm_refresh_token', '' );
			if ( ! empty( $refresh_token ) ) {
				$basename = sanitize_file_name( $refresh_token ) . '.log';
			}
		}

		if ( empty( $basename ) ) {
			return false;
		}

		return trailingslashit( rdsm_log_file_path() ) . $basename;
	}

	/**
	 * Retorna a instância do WP_Filesystem.
	 *
	 * @return WP_Filesystem_Base|null
	 */
	private static function get_filesystem() {
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem;
	}

	/**
	 * Escreve no arquivo de log, garantindo a criação do diretório, controle de concorrência e limite de tamanho.
	 *
	 * @param string $value O valor a ser escrito no log.
	 * @return bool Retorna true se a escrita foi bem-sucedida, false caso contrário.
	 */
	public static function write_to_log_file( $value ) {
		$file_path = self::get_log_file_path();
		if ( false === $file_path ) {
			return false;
		}

		$dir_path = dirname( $file_path );

		if ( ! is_dir( $dir_path ) ) {
			if ( ! wp_mkdir_p( $dir_path ) ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( "Falha ao criar diretório de log: {$dir_path}" );
				}
				return false;
			}
		}

		$time = date_i18n( 'F jS Y, H:i P', current_time( 'timestamp' ) );
		$log  = "#$time\n";

		$lines = explode( "\n", trim( $value ) );
		foreach ( $lines as $line ) {
			$log .= trim( $line ) . "\n";
		}
		$log .= "\n";

		$filesystem = self::get_filesystem();
		if ( empty( $filesystem ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Falha ao inicializar WP_Filesystem para log: {$file_path}" );
			}
			return false;
		}

		$existing = '';
		if ( $filesystem->exists( $file_path ) ) {
			$existing = $filesystem->get_contents( $file_path );
			if ( false === $existing ) {
				$existing = '';
			}
		}

		if ( ! $filesystem->put_contents( $file_path, $existing . $log, FS_CHMOD_FILE ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Falha ao escrever no arquivo de log: {$file_path}" );
			}
			return false;
		}

		self::limit_log_file( $file_path );
		return true;
	}

	/**
	 * Obtém o conteúdo do arquivo de log.
	 *
	 * @return array Retorna o conteúdo do arquivo de log como um array de linhas, ou array vazio se o arquivo não existir.
	 */
	public static function get_log_file() {
		$file_path = self::get_log_file_path();
		if ( false === $file_path ) {
			return array();
		}

		$filesystem = self::get_filesystem();
		if ( empty( $filesystem ) || ! $filesystem->exists( $file_path ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Arquivo de log não encontrado ou não legível: {$file_path}" );
			}
			return array();
		}

		$content = $filesystem->get_contents( $file_path );
		if ( false === $content || '' === $content ) {
			return array();
		}

		$lines = preg_split( '/\r\n|\r|\n/', $content );
		return array_values( array_filter( $lines, 'strlen' ) );
	}

	/**
	 * Verifica se o arquivo de log contém erros.
	 *
	 * @return bool Retorna true se o arquivo de log contém a palavra "error", false caso contrário.
	 */
	public static function has_error() {
		$file_path = self::get_log_file_path();
		if ( false === $file_path ) {
			return false;
		}

		$filesystem = self::get_filesystem();
		if ( empty( $filesystem ) || ! $filesystem->exists( $file_path ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Arquivo de log não encontrado ou não legível: {$file_path}" );
			}
			return false;
		}

		$file_content = $filesystem->get_contents( $file_path );
		if ( false === $file_content ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Erro ao ler arquivo de log: {$file_path}" );
			}
			return false;
		}

		return ( stripos( $file_content, 'errors' ) !== false );
	}

	/**
	 * Filtra o log por tipo: all, errors ou success
	 *
	 * @param string $filter Tipo de filtro ('all', 'errors', 'success')
	 * @return array Linhas filtradas do log
	 */
	public static function get_filtered_logs( $filter = 'all' ) {
		$lines         = self::get_log_file();
		$blocks        = array();
		$current_block = array();

		foreach ( $lines as $line ) {
			if ( strpos( $line, '#' ) === 0 ) {
				if ( ! empty( $current_block ) ) {
					$blocks[] = $current_block;
				}
				$current_block = array( $line );
			} else {
				$current_block[] = $line;
			}
		}

		if ( ! empty( $current_block ) ) {
			$blocks[] = $current_block;
		}

		$blocks   = array_reverse( $blocks );
		$filtered = array();

		foreach ( $blocks as $block ) {
			if ( self::should_include_block( $block, $filter ) ) {
				$filtered = array_merge( $filtered, $block );
			}
		}

		return $filtered;
	}

	/**
	 * Determina se o bloco deve ser incluído no filtro
	 *
	 * @param array  $block Bloco de linhas
	 * @param string $filter Filtro aplicado
	 * @return bool
	 */
	private static function should_include_block( array $block, string $filter ): bool {
		$joined = implode( "\n", $block );
		switch ( $filter ) {
			case 'errors':
				return stripos( $joined, '"errors"' ) !== false;
			case 'success':
				return stripos( $joined, '"errors"' ) === false;
			default:
				return true;
		}
	}

	/**
	 * Limita o tamanho do arquivo de log, removendo as linhas mais antigas se necessário
	 *
	 * @param string $file_path Caminho do arquivo de log.
	 * @return void
	 */
	private static function limit_log_file( $file_path ) {
		$max_lines = defined( 'RDSM_LOG_FILE_LIMIT' ) ? RDSM_LOG_FILE_LIMIT : 10000;

		$filesystem = self::get_filesystem();
		if ( empty( $filesystem ) || ! $filesystem->exists( $file_path ) ) {
			return;
		}

		$content = $filesystem->get_contents( $file_path );
		if ( false === $content || '' === $content ) {
			return;
		}

		$lines = preg_split( '/\r\n|\r|\n/', $content );
		$lines = array_values( array_filter( $lines, 'strlen' ) );

		if ( count( $lines ) > $max_lines ) {
			$lines = array_slice( $lines, -$max_lines );
			$filesystem->put_contents( $file_path, implode( "\n", $lines ), FS_CHMOD_FILE );
		}
	}

	/**
	 * Limpa o arquivo de log, criando um novo arquivo vazio.
	 *
	 * @return bool Retorna true se a limpeza foi bem-sucedida, false caso contrário.
	 */
	public static function clear_log_file() {
		$file_path = self::get_log_file_path();
		if ( false === $file_path ) {
			return false;
		}

		$dir = dirname( $file_path );
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		$filesystem = self::get_filesystem();
		if ( empty( $filesystem ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( "Falha ao inicializar WP_Filesystem para limpar log: {$file_path}" );
			}
			return false;
		}

		$result = $filesystem->put_contents( $file_path, '', FS_CHMOD_FILE );

		if ( ! $result && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( "Falha ao limpar o arquivo de log: {$file_path}" );
		}

		return (bool) $result;
	}
}
