/**
 * Opsional: jalankan pengujian migrasi tanpa PHP terpasang, memakai
 * PHP WebAssembly di Node.js. XAMPP (PHP asli) tetap cara utama.
 *
 * Prasyarat (sekali, hanya di mesin tanpa PHP):
 *   npm install --no-save php-wasm
 *
 * Jalankan:
 *   node tools/migration/tests/run-node.cjs
 *
 * Skrip ini hanya menyalin file dari tools/migration/ ke filesystem virtual
 * PHP-WASM; tidak menyentuh WordPress maupun database. Setiap skrip uji
 * dijalankan di instans PHP terpisah karena run-tests.php berakhir exit().
 */
'use strict';

const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const SCRIPTS = ['tests/run-tests.php', 'tests/run-cli-tests.php'];

/**
 * Cari file .php/.json yang dibutuhkan uji (kecuali entry point web).
 *
 * @returns {string[]} Path relatif terhadap tools/migration.
 */
function collectFiles() {
	const out = [];
	const walk = (rel) => {
		const abs = path.join(ROOT, rel);
		for (const entry of fs.readdirSync(abs, { withFileTypes: true })) {
			const childRel = rel ? rel + '/' + entry.name : entry.name;
			if (entry.isDirectory()) {
				if (entry.name === 'node_modules' || entry.name === '.cache') {
					continue;
				}
				walk(childRel);
				continue;
			}
			if (entry.name.endsWith('.php') || entry.name.endsWith('.json')) {
				out.push(childRel);
			}
		}
	};
	walk('lib');
	walk('tests');
	walk('data');
	return out;
}

/**
 * Buat direktori bertingkat di filesystem PHP-WASM (mkdir tidak rekursif).
 *
 * @param {object} php Instans PhpNode.
 * @param {string} remoteFile Path file tujuan.
 */
async function ensureDir(php, remoteFile) {
	const parts = path.posix.dirname(remoteFile).split('/').filter(Boolean);
	let current = '';
	for (const part of parts) {
		current += '/' + part;
		try {
			await php.mkdir(current);
		} catch (e) {
			// Direktori sudah ada.
		}
	}
}

/**
 * Jalankan satu skrip uji di instans PHP baru.
 *
 * @param {Function} PhpNode Kelas runtime.
 * @param {string[]} files File yang disalin.
 * @param {string} script Path skrip di filesystem virtual.
 * @returns {Promise<{output:string, threw:boolean}>} Hasil.
 */
async function runScript(PhpNode, files, script) {
	const php = new PhpNode();
	let output = '';
	php.addEventListener('output', (event) => {
		const chunk = event.detail[0];
		output += chunk;
		process.stdout.write(chunk);
	});

	await php.run('<?php echo "";');
	await ensureDir(php, '/migration/x');
	for (const rel of files) {
		const remote = '/migration/' + rel;
		await ensureDir(php, remote);
		await php.writeFile(remote, fs.readFileSync(path.join(ROOT, rel), 'utf8'));
	}

	let threw = false;
	try {
		// php.run() menangkap exit() sebagai akhir eksekusi; kegagalan
		// ditandai lewat pola "N gagal" pada output.
		await php.run('<?php require "/migration/' + script + '";');
	} catch (e) {
		threw = true;
	}
	return { output, threw };
}

async function main() {
	let PhpNode;
	try {
		// eslint-disable-next-line global-require
		({ PhpNode } = require('php-wasm/PhpNode'));
	} catch (e) {
		console.error('php-wasm belum terpasang. Jalankan: npm install --no-save php-wasm');
		console.error('Atau jalankan pengujian dengan PHP XAMPP:');
		console.error('  php tools/migration/tests/run-tests.php');
		console.error('  php tools/migration/tests/run-cli-tests.php');
		process.exit(2);
	}

	const files = collectFiles();
	let failed = false;
	for (const script of SCRIPTS) {
		console.log('=== ' + script + ' ===');
		const res = await runScript(PhpNode, files, script);
		const failedRun = /(^|\n)\s*(GAGAL:|[1-9][0-9]* gagal\.)/u.test(res.output);
		if (res.threw || failedRun) {
			failed = true;
		}
	}
	if (failed) {
		console.error('Ada pengujian yang gagal.');
		process.exit(1);
	}
	console.log('Semua skrip uji selesai tanpa kegagalan.');
	process.exit(0);
}

main().catch((e) => {
	console.error(e);
	process.exit(1);
});
