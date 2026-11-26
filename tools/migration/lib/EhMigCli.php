<?php
/**
 * Logika CLI alat migrasi (dipisah agar dapat diuji end-to-end).
 *
 * Kontrak utama:
 *  - Mode default: dry-run (tidak menulis database).
 *  - `--import` menulis konten baru sebagai Draft; tidak pernah memperbarui
 *    atau menghapus konten existing.
 *  - `--rollback` hanya menghapus post hasil impor yang identitas sumbernya
 *    terverifikasi; default rollback juga dry-run (butuh `--execute`).
 *  - Semua akses memerlukan `--as-user` login administrator yang sudah ada.
 *
 * @package Edukasi_Hukum_Migration
 */

if ( ! defined( 'EH_MIG_LOADED' ) ) {
	require_once __DIR__ . '/EhMig.php';
}

/**
 * Tulis ke stderr tanpa bergantung pada konstanta STDERR (aman di web/WASM).
 *
 * @param string $msg Pesan.
 * @return void
 */
function eh_mig_cli_err( $msg ) {
	// Saat diuji, stderr tidak dapat ditangkap ob_start(); kumpulkan bila diminta.
	if ( ! empty( $GLOBALS['eh_mig_capture_stderr'] ) ) {
		$GLOBALS['eh_mig_stderr'][] = $msg;
		return;
	}
	$stream = defined( 'STDERR' ) ? STDERR : fopen( 'php://stderr', 'wb' );
	if ( is_resource( $stream ) ) {
		fwrite( $stream, $msg . "\n" );
	}
}

/**
 * Parse argumen CLI sederhana (--key=value, --key value, --flag).
 *
 * @param array $argv Argumen mentah.
 * @return array
 */
function eh_mig_cli_args( $argv ) {
	$args = array();
	$n    = count( (array) $argv );
	for ( $i = 1; $i < $n; $i++ ) {
		$a = (string) $argv[ $i ];
		if ( 0 !== strpos( $a, '--' ) ) {
			continue;
		}
		$a = substr( $a, 2 );
		if ( '' === $a ) {
			continue;
		}
		$eq = strpos( $a, '=' );
		if ( false !== $eq ) {
			$args[ substr( $a, 0, $eq ) ] = substr( $a, $eq + 1 );
		} elseif ( $i + 1 < $n && 0 !== strpos( (string) $argv[ $i + 1 ], '--' ) ) {
			$args[ $a ] = (string) $argv[ $i + 1 ];
			$i++;
		} else {
			$args[ $a ] = true;
		}
	}
	return $args;
}

/**
 * Teks bantuan.
 *
 * @return string
 */
function eh_mig_cli_help() {
	$out   = array();
	$out[] = 'Alat migrasi Edukasi Hukum (sekali-pakai)';
	$out[] = '========================================';
	$out[] = '';
	$out[] = 'Mode default: dry-run (tidak menulis database).';
	$out[] = '';
	$out[] = 'Dry-run:';
	$out[] = '  php migrate.php --manifest=data/manifest.json --as-user=admin [--result=data/result.json]';
	$out[] = '';
	$out[] = 'Import bertahap (selalu Draft; tidak menimpa konten existing):';
	$out[] = '  php migrate.php --import --manifest=data/manifest.json --as-user=admin [--only=kasus] [--limit=5] [--offset=0]';
	$out[] = '';
	$out[] = 'Rollback (default dry-run):';
	$out[] = '  php migrate.php --rollback --result=data/result.json --as-user=admin';
	$out[] = '  php migrate.php --rollback --result=data/result.json --as-user=admin --execute';
	$out[] = '';
	$out[] = 'Opsi:';
	$out[] = '  --manifest=PATH   File manifest sumber (JSON)';
	$out[] = '  --result=PATH     File manifest hasil (default: data/result-YYYYMMDD-HHMMSS.json)';
	$out[] = '  --only=TYPE       Hanya tipe: media-edukasi | kasus | post';
	$out[] = '  --source-id=ID    Hanya satu source_id';
	$out[] = '  --limit=N         Batasi jumlah item (setelah filter)';
	$out[] = '  --offset=N        Lewati N item pertama (setelah filter)';
	$out[] = '  --as-user=LOGIN   Login admin target yang sudah ada (wajib)';
	$out[] = '  --wp-load=PATH    Path wp-load.php (opsional, dicari otomatis)';
	$out[] = '  --help            Tampilkan bantuan ini';
	$out[] = '';
	return implode( "\n", $out ) . "\n";
}

/**
 * Ringkasan aksi plan.
 *
 * @param array $plans Plans.
 * @return array<string,int>
 */
function eh_mig_cli_counts( $plans ) {
	$counts = array();
	foreach ( (array) $plans as $plan ) {
		$a = isset( $plan['action'] ) ? (string) $plan['action'] : 'error';
		if ( ! isset( $counts[ $a ] ) ) {
			$counts[ $a ] = 0;
		}
		$counts[ $a ]++;
	}
	return $counts;
}

/**
 * Tulis manifest hasil ke disk (JSON rapi).
 *
 * @param string $path Path tujuan.
 * @param array $result Data hasil.
 * @return bool
 */
function eh_mig_cli_write_result( $path, $result ) {
	$dir = dirname( $path );
	if ( ! is_dir( $dir ) ) {
		mkdir( $dir, 0755, true );
	}
	$json = json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	return false !== file_put_contents( $path, $json . "\n" );
}

/**
 * Jalankan CLI. Mengembalikan exit code (0 = sukses).
 *
 * @param array $argv Argumen (default $GLOBALS['argv']).
 * @return int
 */
function eh_mig_cli_main( $argv = null ) {
	if ( null === $argv && isset( $GLOBALS['argv'] ) ) {
		$argv = $GLOBALS['argv'];
	}
	$args = eh_mig_cli_args( (array) $argv );

	if ( isset( $args['help'] ) ) {
		echo eh_mig_cli_help();
		return 0;
	}

	$rollback = isset( $args['rollback'] );
	$import   = isset( $args['import'] );
	$execute  = isset( $args['execute'] );
	// Dry-run bila tidak ada --import/--rollback; --execute hanya berlaku
	// bersama --rollback atau --import (tidak pernah berdiri sendiri).
	if ( $rollback && $import ) {
		eh_mig_cli_err( 'Pilih salah satu: --import atau --rollback.' );
		return 1;
	}
	if ( $execute && ! $rollback && ! $import ) {
		eh_mig_cli_err( '--execute hanya berlaku bersama --rollback (rollback nyata) atau --import.' );
		return 1;
	}

	$as_user = isset( $args['as-user'] ) ? (string) $args['as-user'] : '';
	$wp_load = isset( $args['wp-load'] ) ? (string) $args['wp-load'] : '';

	if ( $rollback ) {
		return eh_mig_cli_rollback( $args, $as_user, $wp_load );
	}
	return eh_mig_cli_migrate( $args, $as_user, $wp_load, $import );
}

/**
 * Alur import/dry-run.
 *
 * @param array $args Argumen.
 * @param string $as_user Login admin.
 * @param string $wp_load Path wp-load.
 * @param bool $import True = tulis Draft, false = dry-run.
 * @return int
 */
function eh_mig_cli_migrate( $args, $as_user, $wp_load, $import ) {
	require_once __DIR__ . '/EhMigWp.php';

	$manifest_path = isset( $args['manifest'] ) ? (string) $args['manifest'] : '';
	if ( '' === $manifest_path ) {
		eh_mig_cli_err( 'Manifest wajib diisi: --manifest=PATH' );
		return 1;
	}
	if ( ! is_file( $manifest_path ) ) {
		eh_mig_cli_err( 'File manifest tidak ditemukan: ' . $manifest_path );
		return 1;
	}
	if ( ! eh_mig_wp_load( $wp_load ) ) {
		eh_mig_cli_err( 'WordPress tidak ditemukan. Jalankan dari root WP atau gunakan --wp-load=PATH.' );
		return 1;
	}
	$admin = eh_mig_wp_require_admin( $as_user );
	if ( ! $admin['ok'] ) {
		eh_mig_cli_err( $admin['error'] );
		return 1;
	}
	$check = eh_mig_wp_check_cpt_taxonomy();
	if ( ! $check['ok'] ) {
		eh_mig_cli_err( 'CPT/taxonomy target belum lengkap: ' . implode( ', ', $check['missing'] ) );
		eh_mig_cli_err( 'Aktifkan plugin edukasi-hukum-core dan tema edukasi-hukum terlebih dahulu.' );
		return 1;
	}

	$parsed = eh_mig_parse_manifest_json( (string) file_get_contents( $manifest_path ) );
	if ( ! $parsed['ok'] ) {
		eh_mig_cli_err( $parsed['error'] );
		return 1;
	}
	$validated = eh_mig_validate_manifest( $parsed['data'] );
	$plans     = $validated['items'];

	// Filter bertahap (--only, --source-id, --limit, --offset).
	$only        = isset( $args['only'] ) ? trim( (string) $args['only'] ) : '';
	$source_id   = isset( $args['source-id'] ) ? (string) $args['source-id'] : '';
	$limit       = isset( $args['limit'] ) ? max( 0, (int) $args['limit'] ) : 0;
	$offset      = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
	if ( '' !== $only && ! in_array( $only, eh_mig_allowed_types(), true ) ) {
		eh_mig_cli_err( '--only harus salah satu dari: ' . implode( ', ', eh_mig_allowed_types() ) );
		return 1;
	}
	if ( '' !== $only || '' !== $source_id || $limit > 0 || $offset > 0 ) {
		$filtered = array();
		foreach ( $plans as $plan ) {
			if ( '' !== $only && ( ! isset( $plan['source_type'] ) || $plan['source_type'] !== $only ) ) {
				continue;
			}
			if ( '' !== $source_id && (string) $plan['source_id'] !== $source_id ) {
				continue;
			}
			$filtered[] = $plan;
		}
		if ( $offset > 0 ) {
			$filtered = array_slice( $filtered, $offset );
		}
		if ( $limit > 0 ) {
			$filtered = array_slice( $filtered, 0, $limit );
		}
		$plans = $filtered;
	}

	// Replace eksplisit (lima pemetaan) diterapkan lebih dulu agar ID target
	// dikenali sebagai tujuan replace, bukan konflik slug. Item lain tetap
	// insert-only dan melewati deteksi duplikasi seperti biasa.
	$existing = eh_mig_wp_list_existing();
	$plans    = eh_mig_apply_replace( $plans, $existing );
	$plans    = eh_mig_detect_duplicates( $plans, $existing );
	$mode     = $import ? 'import' : 'dry-run';
	// Ringkasan selalu menampilkan empat angka kunci (termasuk nol, urutan
	// tetap) agar hasil dry-run mudah dibandingkan dengan rencana yang
	// disetujui; aksi lain menyusul di belakangnya.
	$raw_counts = eh_mig_cli_counts( $plans );
	$counts     = array();
	foreach ( array( 'would-import', 'would-replace', 'skip-conflict-slug', 'error' ) as $key ) {
		$counts[ $key ] = isset( $raw_counts[ $key ] ) ? $raw_counts[ $key ] : 0;
	}
	foreach ( $raw_counts as $key => $n ) {
		if ( ! isset( $counts[ $key ] ) ) {
			$counts[ $key ] = $n;
		}
	}

	echo 'Mode: ' . $mode . ' | Item: ' . count( $plans ) . "\n";
	foreach ( $counts as $action => $count ) {
		echo '  ' . $action . ': ' . $count . "\n";
	}
	foreach ( $plans as $plan ) {
		$label  = isset( $plan['source_type'] ) ? $plan['source_type'] : '?';
		$title  = isset( $plan['title'] ) ? $plan['title'] : '(tanpa judul)';
		$action = isset( $plan['action'] ) ? $plan['action'] : 'error';
		$flags  = array();
		if ( ! empty( $plan['replace'] ) ) {
			$flags[] = 'REPLACE #' . (int) $plan['replace']['target_id'];
		}
		if ( ! empty( $plan['normalized']['blocked'] ) ) {
			$flags[] = 'BLOCKED/Draft';
		}
		if ( ! empty( $plan['normalized']['needs_url_mapping'] ) ) {
			$flags[] = 'PERLU PEMETAAN URL';
		}
		if ( ! empty( $plan['normalized']['expected_cta'] ) ) {
			$flags[] = 'CTA: ' . $plan['normalized']['expected_cta'];
		}
		echo ' - [' . $label . '] ' . $title . ' => ' . $action . ( $flags ? ' {' . implode( ', ', $flags ) . '}' : '' ) . "\n";
		foreach ( (array) ( isset( $plan['warnings'] ) ? $plan['warnings'] : array() ) as $w ) {
			echo '     ! ' . $w . "\n";
		}
		foreach ( (array) ( isset( $plan['errors'] ) ? $plan['errors'] : array() ) as $e ) {
			echo '     X ' . $e . "\n";
		}
	}

	$result_path = isset( $args['result'] ) ? (string) $args['result'] : '';
	if ( '' === $result_path ) {
		$result_path = __DIR__ . '/../data/result-' . gmdate( 'Ymd-His' ) . '.json';
	}

	if ( ! $import ) {
		$result = eh_mig_build_result( $plans, 'dry-run', array( 'manifest' => basename( $manifest_path ) ) );
		$ok     = eh_mig_cli_write_result( $result_path, $result );
		if ( ! $ok ) {
			eh_mig_cli_err( 'Gagal menulis rencana ke: ' . $result_path );
			return 1;
		}
		echo 'Dry-run selesai. Rencana ditulis ke: ' . $result_path . "\n";
		echo "Tidak ada data yang ditulis ke database.\n";
		return 0;
	}

	// Import: would-import selalu Draft; would-replace hanya untuk lima
	// pemetaan eksplisit yang targetnya sudah terverifikasi (ID dipertahankan).
	$imported = 0;
	$replaced = 0;
	$failed   = 0;
	foreach ( $plans as $i => $plan ) {
		$action = isset( $plan['action'] ) ? $plan['action'] : '';
		if ( empty( $plan['normalized'] ) || ! in_array( $action, array( 'would-import', 'would-replace' ), true ) ) {
			continue;
		}
		if ( 'would-replace' === $action ) {
			if ( empty( $plan['replace'] ) ) {
				$plans[ $i ]['action']   = 'error';
				$plans[ $i ]['errors'][] = 'Pemetaan replace tidak tersedia — dibatalkan.';
				$failed++;
				continue;
			}
			$r = eh_mig_wp_replace_item( $plan['normalized'], (int) $admin['user_id'], $plan['replace'] );
		} else {
			$r = eh_mig_wp_import_item( $plan['normalized'], (int) $admin['user_id'] );
		}
		if ( $r['ok'] ) {
			$plans[ $i ]['target_id'] = (int) $r['target_id'];
			if ( 'would-replace' === $action ) {
				$plans[ $i ]['action'] = 'replaced';
				$replaced++;
				echo ' ~ Diganti #' . $r['target_id'] . ' [post] ' . $plan['normalized']['title'] . " (ID dipertahankan, Draft)\n";
			} else {
				$plans[ $i ]['action'] = 'imported';
				$imported++;
				echo ' + Diimpor #' . $r['target_id'] . ' [' . $plan['normalized']['source_type'] . '] ' . $plan['normalized']['title'] . "\n";
			}
		} else {
			$plans[ $i ]['action']   = 'error';
			$plans[ $i ]['errors'][] = $r['error'];
			$failed++;
			eh_mig_cli_err( ' X Gagal ' . ( 'would-replace' === $action ? 'replace' : 'impor' ) . ' "' . $plan['normalized']['title'] . '": ' . $r['error'] );
		}
	}
	$result = eh_mig_build_result( $plans, 'import', array( 'manifest' => basename( $manifest_path ) ) );
	if ( ! eh_mig_cli_write_result( $result_path, $result ) ) {
		eh_mig_cli_err( 'Gagal menulis manifest hasil ke: ' . $result_path );
		return 1;
	}
	$blocked = 0;
	foreach ( $plans as $plan ) {
		if ( isset( $plan['action'] ) && 'error' === $plan['action'] ) {
			$blocked++;
		}
	}
	$summary = 'Import selesai: ' . $imported . ' Diimpor (Draft)';
	if ( $replaced > 0 ) {
		$summary .= ', ' . $replaced . ' Diganti (Draft, ID dipertahankan)';
	}
	if ( $blocked > 0 ) {
		$summary .= ', ' . $blocked . ' diblokir (tidak ditulis)';
	}
	echo $summary . ', ' . $failed . " gagal.\n";
	echo 'Manifest hasil: ' . $result_path . "\n";
	return ( $failed > 0 || $blocked > 0 ) ? 1 : 0;
}

/**
 * Alur rollback (default dry-run, hapus hanya bila --execute).
 *
 * @param array $args Argumen.
 * @param string $as_user Login admin.
 * @param string $wp_load Path wp-load.
 * @return int
 */
function eh_mig_cli_rollback( $args, $as_user, $wp_load ) {
	require_once __DIR__ . '/EhMigWp.php';

	$result_path = isset( $args['result'] ) ? (string) $args['result'] : '';
	if ( '' === $result_path || ! is_file( $result_path ) ) {
		eh_mig_cli_err( 'Rollback memerlukan --result=PATH (manifest hasil impor yang ada).' );
		return 1;
	}
	if ( ! eh_mig_wp_load( $wp_load ) ) {
		eh_mig_cli_err( 'WordPress tidak ditemukan. Jalankan dari root WP atau gunakan --wp-load=PATH.' );
		return 1;
	}
	$admin = eh_mig_wp_require_admin( $as_user );
	if ( ! $admin['ok'] ) {
		eh_mig_cli_err( $admin['error'] );
		return 1;
	}
	$parsed = eh_mig_parse_manifest_json( (string) file_get_contents( $result_path ) );
	if ( ! $parsed['ok'] ) {
		eh_mig_cli_err( $parsed['error'] );
		return 1;
	}
	$entries   = isset( $parsed['data']['entries'] ) && is_array( $parsed['data']['entries'] ) ? $parsed['data']['entries'] : array();
	$to_delete = eh_mig_filter_rollback( $entries, 'eh_mig_wp_verify_rollback_entry' );
	$execute   = isset( $args['execute'] );

	// Entri yang dilewati: laporkan alasannya (mis. sudah diedit pengguna).
	$skipped = array();
	foreach ( $entries as $entry ) {
		if ( ! is_array( $entry ) || empty( $entry['target_id'] ) || (int) $entry['target_id'] <= 0 ) {
			continue;
		}
		$check = eh_mig_wp_rollback_check( $entry );
		if ( empty( $check['ok'] ) ) {
			$skipped[] = array( 'entry' => $entry, 'reason' => $check['reason'] );
		}
	}

	echo 'Rollback (' . ( $execute ? 'EXECUTE' : 'dry-run' ) . '): ' . count( $to_delete ) . " post terverifikasi.\n";
	foreach ( $to_delete as $entry ) {
		$tag = eh_mig_wp_is_replace_entry( $entry ) ? ' [dipulihkan]' : '';
		echo ' - [' . $entry['source_type'] . '] ' . $entry['title'] . ' (target #' . $entry['target_id'] . ')' . $tag . "\n";
	}
	foreach ( $skipped as $row ) {
		echo ' . DILEWATI #' . (int) $row['entry']['target_id'] . ' [' . $row['entry']['source_type'] . '] ' . $row['entry']['title'] . ' — ' . $row['reason'] . "\n";
	}
	if ( ! $execute ) {
		echo "Dry-run: belum ada yang dipulihkan/dihapus. Tambahkan --execute untuk menjalankan rollback.\n";
		return 0;
	}
	$restored = 0;
	$deleted  = 0;
	$fail     = 0;
	foreach ( $to_delete as $entry ) {
		$r = eh_mig_wp_rollback_entry( $entry );
		if ( ! $r['ok'] ) {
			$fail++;
			eh_mig_cli_err( 'Gagal rollback #' . $entry['target_id'] . ': ' . $r['error'] );
			continue;
		}
		if ( ! empty( $r['restored'] ) ) {
			$restored++;
		} else {
			$deleted++;
		}
	}
	if ( $restored > 0 ) {
		echo 'Rollback selesai: ' . $restored . ' dipulihkan, ' . $deleted . ' dihapus, ' . $fail . " gagal.\n";
	} else {
		echo 'Rollback selesai: ' . $deleted . ' dihapus, ' . $fail . " gagal.\n";
	}
	return $fail > 0 ? 1 : 0;
}
