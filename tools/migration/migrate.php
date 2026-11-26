<?php
/**
 * Alat migrasi sekali-pakai — entry point CLI (tanpa WP-CLI).
 *
 * Jalankan dengan PHP bawaan XAMPP dari root WordPress, contoh:
 *   C:\xampp\php\php.exe tools\migration\migrate.php --manifest=tools\migration\data\manifest.json --as-user=admin
 *
 * Mode default: dry-run (tidak menulis database). Import: --import (selalu
 * Draft). Rollback: --rollback (+ --execute). Dokumentasi lengkap: README.md.
 *
 * @package Edukasi_Hukum_Migration
 */

if ( PHP_SAPI !== 'cli' ) {
	header( 'Content-Type: text/plain; charset=UTF-8', true, 403 );
	echo "migrate.php hanya untuk CLI. Gunakan dry-run-web.php dari wp-admin.\n";
	exit( 1 );
}

require_once __DIR__ . '/lib/EhMigCli.php';

exit( eh_mig_cli_main( isset( $argv ) ? $argv : array() ) );
