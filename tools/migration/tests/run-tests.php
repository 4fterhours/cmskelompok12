<?php
/**
 * Pengujian alat migrasi — tanpa WordPress, tanpa akses database.
 *
 * Jalankan:
 *   C:\xampp\php\php.exe tools\migration\tests\run-tests.php
 *   (atau) node tools/migration/tests/run-node.cjs
 *
 * Cakupan: parsing manifest, validasi kebijakan, ekstraksi YouTube,
 * deteksi duplikasi, idempotensi (identitas/hash), filter rollback,
 * dan manifest hasil. Tidak ada import/DB yang disentuh.
 *
 * @package Edukasi_Hukum_Migration
 */

require_once dirname( __DIR__ ) . '/lib/EhMig.php';

$GLOBALS['eh_t'] = array( 'pass' => 0, 'fail' => 0, 'failures' => array() );

/**
 * Assert sederhana.
 *
 * @param bool $cond Kondisi.
 * @param string $label Nama uji.
 * @param string $detail Detail saat gagal.
 * @return void
 */
function t_assert( $cond, $label, $detail = '' ) {
	if ( $cond ) {
		$GLOBALS['eh_t']['pass']++;
		return;
	}
	$GLOBALS['eh_t']['fail']++;
	$GLOBALS['eh_t']['failures'][] = $label . ( '' !== $detail ? ' — ' . $detail : '' );
}

/**
 * Assert sama persis.
 *
 * @param mixed $expected Harapan.
 * @param mixed $actual Aktual.
 * @param string $label Nama uji.
 * @return void
 */
function t_same( $expected, $actual, $label ) {
	t_assert(
		$expected === $actual,
		$label,
		'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true )
	);
}

/**
 * Item manifest dasar.
 *
 * @param array $over Override.
 * @return array
 */
function t_item( $over = array() ) {
	$base = array(
		'source_id'   => 10,
		'source_type' => 'kasus',
		'title'       => 'Judul Uji',
		'slug'        => 'judul-uji',
		'content'     => '<!-- wp:paragraph --><p>Isi.</p><!-- /wp:paragraph -->',
		'excerpt'     => '',
		'date'        => '2024-01-01 09:00:00',
		'terms'       => array( 'bidang_hukum' => array( 'pidana' ) ),
		'meta'        => array(),
	);
	return array_merge( $base, $over );
}

/* ------------------------------------------------------------------ */
/* 1. Parsing manifest                                                 */
/* ------------------------------------------------------------------ */
$p = eh_mig_parse_manifest_json( '' );
t_same( false, $p['ok'], 'JSON kosong ditolak' );

$p = eh_mig_parse_manifest_json( '{"items": [' );
t_same( false, $p['ok'], 'JSON rusak ditolak' );

$p = eh_mig_parse_manifest_json( '[1,2]' );
t_same( true, $p['ok'], 'JSON array valid ter-parse' );

$p = eh_mig_parse_manifest_json( '{"items":[]}' );
t_same( true, $p['ok'], 'JSON objek valid ter-parse' );

$p = eh_mig_parse_manifest_json( 'null' );
t_same( false, $p['ok'], 'JSON null ditolak' );

$v = eh_mig_validate_manifest( array( 'foo' => 1 ) );
t_same( false, $v['ok'], 'Manifest tanpa items ditolak' );

$v = eh_mig_validate_manifest( array( 'items' => array( t_item() ) ) );
t_same( true, $v['ok'], 'Manifest dengan satu item valid' );
t_same( 'would-import', $v['items'][0]['action'], 'Item valid => would-import' );

$sample_path = dirname( __DIR__ ) . '/data/sample-manifest.json';
$sample = eh_mig_parse_manifest_json( (string) file_get_contents( $sample_path ) );
t_same( true, $sample['ok'], 'sample-manifest.json valid' );
$sv = eh_mig_validate_manifest( $sample['data'] );
$actions = array();
foreach ( $sv['items'] as $it ) {
	$actions[] = $it['action'];
}
t_same( array( 'would-import', 'would-import', 'would-import', 'would-import', 'would-import', 'would-import', 'would-import' ), $actions, 'Semua item sample => would-import' );

/* ------------------------------------------------------------------ */
/* 2. Kebijakan tipe & pengecualian agenda                             */
/* ------------------------------------------------------------------ */
$plan = eh_mig_validate_item( t_item( array( 'source_type' => 'agenda', 'title' => 'wr4', 'slug' => 'wr4' ) ) );
t_same( 'skip-agenda', $plan['action'], 'Agenda wr4 dikecualikan' );

$plan = eh_mig_validate_item( t_item( array( 'source_type' => 'agenda', 'title' => 'Agenda Lain', 'slug' => 'agenda-lain' ) ) );
t_same( 'skip-type', $plan['action'], 'Agenda lain tidak didukung' );

$plan = eh_mig_validate_item( t_item( array( 'source_type' => 'page' ) ) );
t_same( 'skip-type', $plan['action'], 'Tipe page ditolak' );

$plan = eh_mig_validate_item( t_item( array( 'source_type' => 'eh_pertanyaan' ) ) );
t_same( 'skip-type', $plan['action'], 'eh_pertanyaan ditolak' );

$plan = eh_mig_validate_item( t_item( array( 'source_type' => 'attachment' ) ) );
t_same( 'skip-type', $plan['action'], 'attachment ditolak (tanpa sideload)' );

/* ------------------------------------------------------------------ */
/* 3. Validasi field wajib                                             */
/* ------------------------------------------------------------------ */
$plan = eh_mig_validate_item( t_item( array( 'source_id' => '' ) ) );
t_same( 'error', $plan['action'], 'source_id kosong => error' );

$plan = eh_mig_validate_item( t_item( array( 'title' => '   ' ) ) );
t_same( 'error', $plan['action'], 'title kosong => error' );

$plan = eh_mig_validate_item( t_item( array( 'slug' => '!!!' ) ) );
t_same( 'error', $plan['action'], 'slug tidak menghasilkan slug valid => error' );

$plan = eh_mig_validate_item( t_item( array( 'date' => '2024-13-45 99:99:99' ) ) );
t_same( 'error', $plan['action'], 'Tanggal tidak valid => error' );

$plan = eh_mig_validate_item( t_item( array( 'date' => '2024-01-01' ) ) );
t_same( 'error', $plan['action'], 'Tanggal tanpa jam => error (format Y-m-d H:i:s)' );

$plan = eh_mig_validate_item( t_item() );
t_same( '2024-01-01 09:00:00', $plan['normalized']['date'], 'Tanggal asli dipertahankan apa adanya' );

/* ------------------------------------------------------------------ */
/* 4. Media Edukasi: jenis media & LINK MATERI                          */
/* ------------------------------------------------------------------ */
$media = t_item(
	array(
		'source_type' => 'media-edukasi',
		'title'       => 'Video Uji',
		'slug'        => 'video-uji',
		'terms'       => array( 'jenis_media' => array( 'video' ) ),
		'content'     => '',
	)
);
$no_jenis = $media;
$no_jenis['terms'] = array();
$plan = eh_mig_validate_item( $no_jenis );
t_same( 'error', $plan['action'], 'media-edukasi tanpa jenis_media => error' );

$plan = eh_mig_validate_item( $media );
t_same( 'would-import', $plan['action'], 'media-edukasi dengan satu jenis_media valid' );

$m2 = $media;
$m2['terms'] = array( 'jenis_media' => array( 'video', 'podcast' ) );
$plan = eh_mig_validate_item( $m2 );
t_same( 'error', $plan['action'], 'jenis_media lebih dari satu => error' );

$m3 = $media;
$m3['terms'] = array( 'jenis_media' => array( 'majalah' ) );
$plan = eh_mig_validate_item( $m3 );
t_same( 'error', $plan['action'], 'jenis_media non-kanonis => error' );

// Ekstraksi YouTube dari blok embed.
$yt_content = "<!-- wp:embed {\"url\":\"https://youtu.be/dQw4w9WgXcQ\",\"type\":\"video\"} -->\n<figure>https://youtu.be/dQw4w9WgXcQ</figure>\n<!-- /wp:embed -->";
t_same( array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ), eh_mig_extract_youtube_urls( $yt_content ), 'YouTube dari blok embed youtu.be' );
t_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', eh_mig_canonical_youtube( 'https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0' ), 'URL embed kanonis' );
t_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', eh_mig_canonical_youtube( 'https://youtube-nocookie.com/shorts/dQw4w9WgXcQ' ), 'URL shorts nocookie kanonis' );
t_same( '', eh_mig_canonical_youtube( 'https://vimeo.com/123456' ), 'Vimeo bukan YouTube' );
t_same( '', eh_mig_canonical_youtube( 'https://www.youtube.com/watch?v=pendek' ), 'ID YouTube tidak valid ditolak' );
t_same( array(), eh_mig_extract_youtube_urls( '' ), 'Konten kosong tanpa YouTube' );
t_same(
	array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ),
	eh_mig_extract_youtube_urls( $yt_content . "\n" . $yt_content ),
	'URL YouTube duplikat di-dedup'
);

$vid = $media;
$vid['content'] = $yt_content;
$plan = eh_mig_validate_item( $vid );
t_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $plan['normalized']['meta']['eh_link_materi'], 'Video: eh_link_materi diekstrak dari blok' );
t_same( '', $plan['normalized']['expected_cta'], 'Video: tanpa CTA khusus' );

$vid_link = $vid;
$vid_link['meta'] = array( 'eh_link_materi' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' );
$plan = eh_mig_validate_item( $vid_link );
t_same( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $plan['normalized']['meta']['eh_link_materi'], 'Link eksplisit dipertahankan' );

$pod = $media;
$pod['title'] = 'Podcast Uji';
$pod['slug'] = 'podcast-uji';
$pod['terms'] = array( 'jenis_media' => array( 'podcast' ) );
$pod['content'] = $yt_content;
$plan = eh_mig_validate_item( $pod );
t_same( 'Tonton Podcast', $plan['normalized']['expected_cta'], 'Podcast YouTube: CTA "Tonton Podcast" ditandai' );
t_same( 'would-import', $plan['action'], 'Podcast YouTube tetap dapat diimpor' );

$pdf = $media;
$pdf['title'] = 'PDF Uji';
$pdf['slug'] = 'pdf-uji';
$pdf['terms'] = array( 'jenis_media' => array( 'pdf' ) );
$pdf['content'] = '<!-- wp:file {"href":"http://localhost/edukasihukum/wp-content/uploads/x.pdf"} --><div class="wp-block-file"><a href="http://localhost/edukasihukum/wp-content/uploads/x.pdf">Unduh</a></div><!-- /wp:file -->';
$plan = eh_mig_validate_item( $pdf );
t_same( true, $plan['normalized']['blocked'], 'PDF tanpa URL eksternal => blocked (tetap Draft)' );
t_same( '', $plan['normalized']['meta']['eh_link_materi'], 'PDF localhost tidak dijadikan Link Materi' );
t_same( 'would-import', $plan['action'], 'PDF blocked tetap tercatat, bukan error' );
$has_localhost_warning = false;
foreach ( $plan['warnings'] as $w ) {
	if ( false !== strpos( $w, 'localhost' ) ) {
		$has_localhost_warning = true;
	}
}
t_same( true, $has_localhost_warning, 'PDF: peringatan localhost muncul' );

$pdf_ext = $pdf;
$pdf_ext['meta'] = array( 'eh_link_materi' => 'https://example.org/materi.pdf' );
$plan = eh_mig_validate_item( $pdf_ext );
t_same( false, $plan['normalized']['blocked'], 'PDF dengan URL eksternal valid tidak diblokir' );
t_same( 'https://example.org/materi.pdf', $plan['normalized']['meta']['eh_link_materi'], 'PDF URL eksternal disimpan' );

$m_local = $media;
$m_local['terms'] = array( 'jenis_media' => array( 'video' ) );
$m_local['content'] = '';
$m_local['meta'] = array( 'eh_link_materi' => 'http://localhost/cms/video.mp4' );
$plan = eh_mig_validate_item( $m_local );
t_same( '', $plan['normalized']['meta']['eh_link_materi'], 'Link materi localhost ditolak' );

/* ------------------------------------------------------------------ */
/* 5. Validasi Link Materi (cermin plugin)                             */
/* ------------------------------------------------------------------ */
t_same( true, eh_mig_is_valid_link_materi( '' ), 'Link kosong valid (opsional)' );
t_same( true, eh_mig_is_valid_link_materi( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ), 'Link https valid' );
t_same( false, eh_mig_is_valid_link_materi( 'ftp://example.org/a' ), 'Skema ftp ditolak' );
t_same( false, eh_mig_is_valid_link_materi( '/relatif/path.pdf' ), 'URL relatif ditolak' );
t_same( false, eh_mig_is_valid_link_materi( 'http://localhost/x.pdf' ), 'localhost ditolak' );
t_same( false, eh_mig_is_valid_link_materi( 'http://127.0.0.1/x.pdf' ), '127.0.0.1 ditolak' );
t_same( false, eh_mig_is_valid_link_materi( 'http://intranet/x.pdf' ), 'Host tanpa titik ditolak' );
t_same( true, eh_mig_is_localhost_url( 'http://localhost:8080/x' ), 'Deteksi localhost ber-port' );
t_same( false, eh_mig_is_localhost_url( 'https://example.org/x' ), 'Host normal bukan localhost' );

/* ------------------------------------------------------------------ */
/* 6. Kasus: bidang_hukum & status_kasus                               */
/* ------------------------------------------------------------------ */
$kasus = t_item(
	array(
		'source_type' => 'kasus',
		'title'       => 'Dugaan penyadapan',
		'slug'        => 'dugaan-penyadapan',
		'terms'       => array( 'bidang_hukum' => array( 'pidana', 'ite' ) ),
	)
);
$plan = eh_mig_validate_item( $kasus );
t_same( array( 'pidana', 'ite' ), $plan['normalized']['terms']['bidang_hukum'], 'Kasus penyadapan: Pidana + ITE dipertahankan' );

$kasus_status = $kasus;
$kasus_status['terms'] = array( 'bidang_hukum' => array( 'pidana' ), 'status_kasus' => array( 'putusan' ) );
$plan = eh_mig_validate_item( $kasus_status );
t_same( array(), $plan['normalized']['terms']['status_kasus'], 'status_kasus tidak diisi otomatis' );

$kasus_meta = $kasus;
$kasus_meta['meta'] = array( 'eh_instansi' => '', 'eh_tahun' => '   ', 'eh_nomor_perkara' => '' );
$plan = eh_mig_validate_item( $kasus_meta );
t_same( array(), $plan['normalized']['meta'], 'Metadata kasus kosong tidak dikarang' );

$kasus_meta2 = $kasus;
$kasus_meta2['meta'] = array( 'eh_instansi' => 'Pengadilan Negeri X', 'eh_tahun' => '2023', 'eh_nomor_perkara' => '123/Pid/2023' );
$plan = eh_mig_validate_item( $kasus_meta2 );
t_same( 'Pengadilan Negeri X', $plan['normalized']['meta']['eh_instansi'], 'Metadata eksplisit diteruskan' );
t_same( '2023', $plan['normalized']['meta']['eh_tahun'], 'Tahun eksplisit diteruskan' );

/* ------------------------------------------------------------------ */
/* 7. Posts: kategori, tag, topik                                      */
/* ------------------------------------------------------------------ */
$post = t_item(
	array(
		'source_type' => 'post',
		'title'       => 'Artikel Uji',
		'slug'        => 'artikel-uji',
		'terms'       => array(
			'category' => array( 'Artikel' ),
			'post_tag' => array( 'Pidana', 'Pengantar' ),
			'topik'    => array( 'Pengantar' ),
		),
	)
);
$plan = eh_mig_validate_item( $post );
t_same( 'post', $plan['normalized']['source_type'], 'Posts tetap post (kategori artikel tidak mengubah tipe)' );
t_same( array( 'artikel' ), $plan['normalized']['terms']['category'], 'Kategori bawaan dipertahankan (slug lowercase)' );
t_same( array( 'pidana', 'pengantar' ), $plan['normalized']['terms']['post_tag'], 'Tag dipertahankan' );
t_same( array( 'pengantar' ), $plan['normalized']['terms']['topik'], 'Tag relevan dipetakan ke topik' );

/* ------------------------------------------------------------------ */
/* 8. Komentar & data sensitif                                         */
/* ------------------------------------------------------------------ */
$with_comments = t_item( array( 'comments' => array( array( 'author' => 'a@b.c' ) ) ) );
$plan = eh_mig_validate_item( $with_comments );
t_same( 'would-import', $plan['action'], 'Field comments tidak menggagalkan item' );
$found = false;
foreach ( $plan['warnings'] as $w ) {
	if ( false !== strpos( $w, 'komentar' ) ) {
		$found = true;
	}
}
t_same( true, $found, 'Komentar diabaikan dengan peringatan' );
$result = eh_mig_build_result( array( $plan ), 'dry-run' );
$json = json_encode( $result );
t_same( false, false !== strpos( $json, 'a@b.c' ), 'Email komentar tidak bocor ke manifest hasil' );

/* ------------------------------------------------------------------ */
/* 9. Idempotensi (identitas & hash)                                   */
/* ------------------------------------------------------------------ */
$item = t_item();
$a = eh_mig_validate_item( $item );
$b = eh_mig_validate_item( $item );
t_same( $a['normalized']['identity'], $b['normalized']['identity'], 'Identitas stabil untuk input sama' );
t_same( 'kasus:10', $a['normalized']['identity'], 'Identitas = tipe:source_id' );
t_same( $a['normalized']['hash'], $b['normalized']['hash'], 'Hash stabil untuk input sama' );

$c = eh_mig_validate_item( t_item( array( 'content' => '<!-- wp:paragraph --><p>Berubah.</p><!-- /wp:paragraph -->' ) ) );
t_same( false, $a['normalized']['hash'] === $c['normalized']['hash'], 'Hash berubah saat konten berubah' );
t_same( $a['normalized']['identity'], $c['normalized']['identity'], 'Identitas tetap meski konten berubah' );

// Duplikat identitas di dalam manifest.
$dup = eh_mig_validate_manifest( array( 'items' => array( t_item(), t_item() ) ) );
t_same( 'error', $dup['items'][1]['action'], 'source_id ganda di manifest => error item kedua' );
t_same( 'would-import', $dup['items'][0]['action'], 'Item pertama tetap valid' );

// Dua "Hukum Pidana" dengan slug berbeda bukan duplikat.
$two = eh_mig_validate_manifest(
	array(
		'items' => array(
			t_item( array( 'source_id' => 201, 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana-pengantar' ) ),
			t_item( array( 'source_id' => 202, 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana-lanjutan' ) ),
		),
	)
);
t_same( 'would-import', $two['items'][0]['action'], 'Hukum Pidana #1 valid' );
t_same( 'would-import', $two['items'][1]['action'], 'Hukum Pidana #2 valid (judul sama, slug beda)' );

// Duplikat slug di manifest.
$dup_slug = eh_mig_validate_manifest(
	array(
		'items' => array(
			t_item( array( 'source_id' => 1, 'slug' => 'sama' ) ),
			t_item( array( 'source_id' => 2, 'slug' => 'sama' ) ),
		),
	)
);
t_same( 'error', $dup_slug['items'][1]['action'], 'Slug ganda di manifest => error' );

/* ------------------------------------------------------------------ */
/* 10. Deteksi duplikasi vs konten target                              */
/* ------------------------------------------------------------------ */
$plans = eh_mig_validate_manifest(
	array(
		'items' => array(
			t_item( array( 'source_id' => 1, 'title' => 'Baru', 'slug' => 'baru' ) ),
			t_item( array( 'source_id' => 2, 'title' => 'Sudah', 'slug' => 'sudah' ) ),
			t_item( array( 'source_id' => 3, 'title' => 'Bentrok', 'slug' => 'bentrok' ) ),
		),
	)
)['items'];

$existing = array(
	array( 'id' => 50, 'type' => 'kasus', 'slug' => 'sudah', 'title' => 'Sudah', 'identity' => 'kasus:2' ),
	array( 'id' => 51, 'type' => 'kasus', 'slug' => 'bentrok', 'title' => 'Konten Lain', 'identity' => 'kasus:999' ),
);
$res = eh_mig_detect_duplicates( $plans, $existing );
t_same( 'would-import', $res[0]['action'], 'Slug baru => would-import' );
t_same( 'skip-already-imported', $res[1]['action'], 'Identitas sudah ada => skip idempoten' );
t_same( 50, $res[1]['existing_id'], 'ID existing dilaporkan' );
t_same( 'skip-conflict-slug', $res[2]['action'], 'Slug dipakai konten lain => skip (tidak menimpa)' );
t_same( 51, $res[2]['existing_id'], 'ID bentrok dilaporkan' );

// Judul sama, slug beda => tetap impor + warning.
$plans2 = eh_mig_validate_manifest(
	array( 'items' => array( t_item( array( 'source_id' => 7, 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana-lanjutan' ) ) ) )
)['items'];
$res2 = eh_mig_detect_duplicates(
	$plans2,
	array( array( 'id' => 60, 'type' => 'kasus', 'slug' => 'hukum-pidana-pengantar', 'title' => 'Hukum Pidana', 'identity' => 'kasus:6' ) )
);
t_same( 'would-import', $res2[0]['action'], 'Judul sama slug beda => tetap diimpor' );
$warn_title = false;
foreach ( $res2[0]['warnings'] as $w ) {
	if ( false !== strpos( $w, 'Judul sama' ) ) {
		$warn_title = true;
	}
}
t_same( true, $warn_title, 'Judul sama diberi peringatan (bukan duplikat)' );

/* ------------------------------------------------------------------ */
/* 11. Manifest hasil                                                  */
/* ------------------------------------------------------------------ */
$plans3 = eh_mig_validate_manifest( array( 'items' => array( t_item() ) ) )['items'];
$plans3[0]['target_id'] = 123;
$out = eh_mig_build_result( $plans3, 'dry-run', array( 'manifest' => 'manifest.json' ) );
t_same( 1, $out['version'], 'Manifest hasil punya version' );
t_same( 'dry-run', $out['mode'], 'Mode tercatat' );
t_same( 'manifest.json', $out['manifest'], 'Nama manifest tercatat' );
t_same( 1, count( $out['entries'] ), 'Satu entri hasil' );
t_same( 'kasus:10', $out['entries'][0]['identity'], 'Entri memuat identitas sumber' );
t_same( 123, $out['entries'][0]['target_id'], 'Entri memuat target_id' );

$out2 = eh_mig_build_result( eh_mig_validate_manifest( array( 'items' => array( t_item() ) ) )['items'], 'import' );
t_same( 0, $out2['entries'][0]['target_id'], 'Dry-run tanpa target_id (0)' );

/* ------------------------------------------------------------------ */
/* 12. Rollback: hanya ID hasil impor yang terverifikasi               */
/* ------------------------------------------------------------------ */
$entries = array(
	array( 'source_id' => 1, 'source_type' => 'kasus', 'target_id' => 10 ),
	array( 'source_id' => 2, 'source_type' => 'kasus', 'target_id' => 0 ),
	array( 'source_id' => 3, 'source_type' => 'post', 'target_id' => 30 ),
	array( 'source_id' => 4, 'source_type' => 'post', 'target_id' => 40 ),
	'rusak',
);
$safe = eh_mig_filter_rollback(
	$entries,
	function ( $e ) {
		return 40 !== (int) $e['target_id']; // Simulasi verifikasi meta gagal.
	}
);
t_same( 2, count( $safe ), 'Hanya ID valid & terverifikasi yang di-rollback' );
t_same( 10, $safe[0]['target_id'], 'Entri terverifikasi pertama' );
t_same( 30, $safe[1]['target_id'], 'Entri terverifikasi kedua' );

$none = eh_mig_filter_rollback( $entries, function ( $e ) {
	return false;
} );
t_same( 0, count( $none ), 'Verifikasi gagal semua => tidak ada yang dihapus' );

$no_callable = eh_mig_filter_rollback( $entries, null );
t_same( 0, count( $no_callable ), 'Tanpa verifikasi => tidak ada yang dihapus' );

/* ------------------------------------------------------------------ */
/* 13. Normalisasi slug & tanggal                                      */
/* ------------------------------------------------------------------ */
t_same( 'hukum-pidana', eh_mig_normalize_slug( 'Hukum Pidana' ), 'Normalisasi slug spasi' );
t_same( 'a-b', eh_mig_normalize_slug( '  --a___b-- ' ), 'Normalisasi slug pemisah ganda' );
t_same( true, eh_mig_is_valid_date( '2024-02-29 23:59:59' ), 'Tanggal kabisat valid' );
t_same( false, eh_mig_is_valid_date( '2023-02-29 00:00:00' ), 'Tanggal non-kabisat ditolak' );
t_same( false, eh_mig_is_valid_date( 'kemarin' ), 'Tanggal teks ditolak' );

/* ------------------------------------------------------------------ */
/* 14. URL lokal: deteksi, pemetaan, needs_url_mapping                 */
/* ------------------------------------------------------------------ */
$local_content = '<!-- wp:file {"href":"http://localhost/edukasihukum/wp-content/uploads/2024/01/x.pdf"} -->'
	. '<div class="wp-block-file"><a href="http://localhost/edukasihukum/wp-content/uploads/2024/01/x.pdf">Unduh</a></div>'
	. '<!-- /wp:file --><p>Lihat http://127.0.0.1:8080/cms/wp-content/uploads/y.png</p>';

t_same( true, eh_mig_contains_localhost( $local_content ), 'Konten dengan localhost/edukasihukum terdeteksi' );
t_same( false, eh_mig_contains_localhost( 'https://example.org/a.pdf' ), 'Konten tanpa URL lokal tidak ditandai' );

$found = eh_mig_find_local_urls( $local_content );
t_same( 2, count( $found ), 'Dua URL lokal ditemukan' );
t_same( 'http://localhost/edukasihukum/wp-content/uploads/2024/01/x.pdf', $found[0], 'URL localhost lengkap terdeteksi' );
t_same( 'http://127.0.0.1:8080/cms/wp-content/uploads/y.png', $found[1], 'URL 127.0.0.1 ber-port terdeteksi' );

t_same(
	'/wp-content/uploads/2024/01/x.pdf',
	eh_mig_suggest_mapped_path( 'http://localhost/edukasihukum/wp-content/uploads/2024/01/x.pdf' ),
	'Path pemetaan membuang folder instalasi lama'
);
t_same(
	'/wp-content/uploads/y.png',
	eh_mig_suggest_mapped_path( 'http://127.0.0.1:8080/cms/wp-content/uploads/y.png' ),
	'Path pemetaan membuang subdirektori /cms'
);
t_same( '/wp-content/a.pdf', eh_mig_suggest_mapped_path( 'http://localhost/wp-content/a.pdf' ), 'Path tanpa subdirektori tetap utuh' );
t_same( '', eh_mig_suggest_mapped_path( 'bukan-url' ), 'URL tanpa path tidak menghasilkan pemetaan' );

// Deteksi harus menandai item + menyimpan usulan pemetaan (bukan menulis ulang konten).
$plan = eh_mig_validate_item( t_item( array( 'content' => $local_content ) ) );
t_same( true, $plan['normalized']['needs_url_mapping'], 'Item dengan URL lokal => needs_url_mapping true' );
t_same( $local_content, $plan['normalized']['content'], 'Konten TIDAK ditulis ulang otomatis' );
t_same( 2, count( $plan['normalized']['url_mapping'] ), 'Dua usulan pemetaan dicatat' );
t_same( '/wp-content/uploads/2024/01/x.pdf', $plan['normalized']['url_mapping'][0]['suggested_path'], 'Usulan pemetaan pertama' );

$plan_clean = eh_mig_validate_item( t_item() );
t_same( false, $plan_clean['normalized']['needs_url_mapping'], 'Item tanpa URL lokal => needs_url_mapping false' );

// Manifest hasil memuat status & pemetaan (agar reviewer melihatnya di dry-run).
$out_local = eh_mig_build_result( array( eh_mig_validate_item( t_item( array( 'content' => $local_content ) ) ) ), 'dry-run' );
t_same( true, $out_local['entries'][0]['needs_url_mapping'], 'Manifest hasil menandai needs_url_mapping' );
t_same( 2, count( $out_local['entries'][0]['url_mapping'] ), 'Manifest hasil memuat url_mapping' );

// PDF + URL lokal: tetap blocked (tidak dapat diakses di target).
$pdf_local = t_item(
	array(
		'source_type' => 'media-edukasi',
		'title'       => 'PDF Lokal',
		'slug'        => 'pdf-lokal',
		'terms'       => array( 'jenis_media' => array( 'pdf' ) ),
		'content'     => $local_content,
	)
);
$plan_pdf_local = eh_mig_validate_item( $pdf_local );
t_same( true, $plan_pdf_local['normalized']['blocked'], 'PDF dengan URL lokal tetap blocked' );
t_same( true, $plan_pdf_local['normalized']['needs_url_mapping'], 'PDF dengan URL lokal perlu pemetaan' );
t_same( '', $plan_pdf_local['normalized']['meta']['eh_link_materi'], 'PDF tidak memakai URL localhost sebagai Link Materi' );

/* ------------------------------------------------------------------ */
/* 15. Sidik jari konten (dasar proteksi rollback)                     */
/* ------------------------------------------------------------------ */
t_same(
	eh_mig_post_fingerprint( 'Judul', 'Isi' ),
	eh_mig_post_fingerprint( 'Judul', 'Isi' ),
	'Sidik jari stabil untuk konten sama'
);
t_same( false, eh_mig_post_fingerprint( 'Judul', 'Isi' ) === eh_mig_post_fingerprint( 'Judul', 'Isi baru' ), 'Sidik jari berubah saat isi berubah' );
t_same( false, eh_mig_post_fingerprint( 'Judul', 'Isi' ) === eh_mig_post_fingerprint( 'Judul 2', 'Isi' ), 'Sidik jari berubah saat judul berubah' );

/* ------------------------------------------------------------------ */
/* 16. Replace eksplisit: lima mapping terbatas                        */
/* ------------------------------------------------------------------ */
$replace_map = eh_mig_replace_map();
t_same( 5, count( $replace_map ), 'Lima pemetaan replace' );
$map_ids = array();
$map_slugs = array();
foreach ( $replace_map as $row ) {
	$map_ids[]   = (int) $row['target_id'];
	$map_slugs[] = (string) $row['new_slug'];
}
t_same( array( 47, 49, 51, 53, 55 ), $map_ids, 'ID target replace sesuai keputusan' );
t_same(
	array( 'hukum-pidana', 'hukum-perdata-pengantar', 'hukum-ite-pengantar', 'hukum-konsumen-pengantar', 'hukum-ketenagakerjaan-pengantar' ),
	$map_slugs,
	'Empat slug angka diganti slug terbaca'
);
t_same( 'post', $replace_map[0]['target_type'], 'Replace hanya untuk tipe post' );
// Target #51 memakai judul sumber AKTUAL dari manifest, bukan singkatan.
t_same(
	'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)',
	$replace_map[2]['source_title'],
	'Judul sumber #51 memakai judul aktual manifest'
);
t_same( 51, (int) $replace_map[2]['target_id'], 'Pemetaan ITE tetap target #51' );
t_same( '2', $replace_map[2]['target_title'], 'Target #51 tetap harus berjudul "2"' );
t_same( '2', $replace_map[2]['target_slug'], 'Target #51 tetap harus berslug "2"' );
t_same( 'hukum-ite-pengantar', $replace_map[2]['new_slug'], 'Slug hasil #51 tetap hukum-ite-pengantar' );

$existing_replace = array(
	array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => '' ),
	array( 'id' => 49, 'type' => 'post', 'slug' => '1', 'title' => '1', 'identity' => '' ),
	array( 'id' => 51, 'type' => 'post', 'slug' => '2', 'title' => '2', 'identity' => '' ),
	array( 'id' => 53, 'type' => 'post', 'slug' => '3', 'title' => '3', 'identity' => '' ),
	array( 'id' => 55, 'type' => 'post', 'slug' => '4', 'title' => '4', 'identity' => '' ),
	array( 'id' => 90, 'type' => 'post', 'slug' => 'konten-lain', 'title' => 'Konten Lain', 'identity' => '' ),
);
$replace_titles = array( 'HUKUM PIDANA', 'HUKUM PERDATA', 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)', 'HUKUM PERLINDUNGAN KONSUMEN', 'HUKUM KETENAGAKERJAAN' );
$replace_items  = array();
foreach ( $replace_titles as $i => $source_title ) {
	$replace_items[] = t_item(
		array(
			'source_id'   => 5000 + $i,
			'source_type' => 'post',
			'title'       => $source_title,
			'slug'        => 'sumber-' . $i,
			'terms'       => array( 'category' => array( 'hukum' ) ),
		)
	);
}
$plans_replace = eh_mig_apply_replace(
	eh_mig_validate_manifest( array( 'items' => $replace_items ) )['items'],
	$existing_replace
);
t_same( 5, count( $plans_replace ), 'Lima item replace' );
foreach ( $plans_replace as $i => $plan ) {
	t_same( 'would-replace', $plan['action'], 'Item ' . ( $i + 1 ) . ' => would-replace' );
	t_same( $map_ids[ $i ], $plan['target_id'], 'Target ID ' . $map_ids[ $i ] . ' dipertahankan' );
	t_same( $map_slugs[ $i ], $plan['normalized']['slug'], 'Slug hasil replace ' . $map_ids[ $i ] );
}
t_same( 'hukum-pidana', $plans_replace[0]['slug'], 'Slug judul sumber diperbarui ke slug hasil' );

// Deteksi duplikasi tidak boleh mengubah would-replace menjadi skip-conflict-slug.
$after_dup = eh_mig_detect_duplicates( $plans_replace, $existing_replace );
t_same( 'would-replace', $after_dup[0]['action'], 'Replace tetap would-replace setelah deteksi duplikasi' );
t_same( 'would-replace', $after_dup[4]['action'], 'Replace #55 tetap would-replace setelah deteksi duplikasi' );

// Manifest hasil menandai replace untuk rollback (pulihkan, bukan hapus).
$res_replace = eh_mig_build_result( $plans_replace, 'dry-run' );
t_same( true, $res_replace['entries'][0]['replaced'], 'Entri hasil menandai replaced' );
t_same( 49, $res_replace['entries'][1]['target_id'], 'Entri hasil memuat target_id replace' );
t_same( '1', $res_replace['entries'][1]['previous_title'], 'Entri hasil mencatat judul lama' );
t_same( '1', $res_replace['entries'][1]['previous_slug'], 'Entri hasil mencatat slug lama' );

// Pencocokan judul tidak peka huruf besar/kecil; tipe lain tidak pernah replace.
$lower_plan = eh_mig_validate_manifest(
	array( 'items' => array( t_item( array( 'source_id' => 5010, 'source_type' => 'post', 'title' => 'Hukum Pidana', 'slug' => 'hukum-pidana' ) ) ) )
)['items'];
t_same( 'HUKUM PIDANA', eh_mig_replace_match( $lower_plan[0] )['source_title'], 'Pencocokan judul tidak peka huruf besar/kecil' );
$kasus_plan = eh_mig_validate_manifest(
	array( 'items' => array( t_item( array( 'source_id' => 5011, 'source_type' => 'kasus', 'title' => 'HUKUM PIDANA', 'slug' => 'hukum-pidana-kasus' ) ) ) )
)['items'];
t_same( null, eh_mig_replace_match( $kasus_plan[0] ), 'Tipe kasus tetap insert-only (bukan replace)' );

// Target #51: judul sumber aktual (dari manifest) dicocokkan sempit.
$ite_item = function ( $title ) {
	return t_item(
		array(
			'source_id'   => 5021,
			'source_type' => 'post',
			'title'       => $title,
			// Slug manifest untuk item ini adalah "2" (sama dengan slug target),
			// sehingga tanpa replace akan menjadi skip-conflict-slug.
			'slug'        => '2',
		)
	);
};
$ite_existing = array( array( 'id' => 51, 'type' => 'post', 'slug' => '2', 'title' => '2', 'identity' => '' ) );
$ite_plan     = eh_mig_validate_manifest( array( 'items' => array( $ite_item( 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)' ) ) ) )['items'];
$ite_match    = eh_mig_replace_match( $ite_plan[0] );
t_same( 51, (int) $ite_match['target_id'], 'Judul ITE aktual cocok ke target #51' );
$ite_applied = eh_mig_apply_replace( $ite_plan, $ite_existing );
t_same( 'would-replace', $ite_applied[0]['action'], 'Judul ITE aktual => would-replace' );
t_same( 51, $ite_applied[0]['target_id'], 'Target #51 dipertahankan pada rencana replace' );
t_same( 'hukum-ite-pengantar', $ite_applied[0]['normalized']['slug'], 'Slug angka "2" diganti slug ITE terbaca' );
t_same(
	'would-replace',
	eh_mig_detect_duplicates( $ite_applied, $ite_existing )[0]['action'],
	'Deteksi duplikasi tidak menjadikan ITE skip-conflict-slug'
);

// Singkatan lama TIDAK dicocokkan: pemetaan tetap sempit, bukan diperluas.
$short_plan    = eh_mig_validate_manifest( array( 'items' => array( $ite_item( 'HUKUM ITE' ) ) ) )['items'];
t_same( null, eh_mig_replace_match( $short_plan[0] ), 'Singkatan "HUKUM ITE" tidak memicu replace' );
$short_applied = eh_mig_apply_replace( $short_plan, $ite_existing );
t_same( 'would-import', $short_applied[0]['action'], 'Singkatan lama tetap insert-only sebelum deteksi duplikasi' );
t_same(
	'skip-conflict-slug',
	eh_mig_detect_duplicates( $short_applied, $ite_existing )[0]['action'],
	'Slug "2" tanpa replace tetap konflik (konten target tidak ditimpa)'
);

// Validasi exact target #51 tidak dilonggarkan.
$ite_wrong_title = eh_mig_apply_replace(
	eh_mig_validate_manifest( array( 'items' => array( $ite_item( 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)' ) ) ) )['items'],
	array( array( 'id' => 51, 'type' => 'post', 'slug' => '2', 'title' => 'HUKUM ITE', 'identity' => '' ) )
);
t_same( 'error', $ite_wrong_title[0]['action'], 'Judul target #51 bukan "2" => replace diblokir' );
$ite_wrong_slug = eh_mig_apply_replace(
	eh_mig_validate_manifest( array( 'items' => array( $ite_item( 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)' ) ) ) )['items'],
	array( array( 'id' => 51, 'type' => 'post', 'slug' => 'hukum-ite', 'title' => '2', 'identity' => '' ) )
);
t_same( 'error', $ite_wrong_slug[0]['action'], 'Slug target #51 bukan "2" => replace diblokir' );
$ite_wrong_type = eh_mig_apply_replace(
	eh_mig_validate_manifest( array( 'items' => array( $ite_item( 'HUKUM INFORMASI DAN TRANSAKSI ELEKTRONIK (ITE)' ) ) ) )['items'],
	array( array( 'id' => 51, 'type' => 'kasus', 'slug' => '2', 'title' => '2', 'identity' => '' ) )
);
t_same( 'error', $ite_wrong_type[0]['action'], 'post_type target #51 bukan post => replace diblokir' );

// Satu item, kondisi target dimanipulasi.
$one_replace = function ( $existing_rows, $title = 'HUKUM PIDANA' ) {
	$item = t_item(
		array(
			'source_id'   => 6001,
			'source_type' => 'post',
			'title'       => $title,
			'slug'        => 'hukum-pidana',
		)
	);
	return eh_mig_apply_replace( eh_mig_validate_manifest( array( 'items' => array( $item ) ) )['items'], $existing_rows )[0];
};
$only_47 = array( array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => '' ) );

$wrong_title = $one_replace( array( array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana Diedit', 'identity' => '' ) ) );
t_same( 'error', $wrong_title['action'], 'Judul target tidak cocok => replace diblokir' );
t_assert( false !== strpos( implode( ' ', $wrong_title['errors'] ), 'tidak cocok' ), 'Alasan blokir judul dilaporkan' );
t_assert( false !== strpos( implode( ' ', $wrong_title['errors'] ), 'judul' ), 'Field judul disebut pada alasan blokir' );

$wrong_slug = $one_replace( array( array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana-baru', 'title' => 'Hukum Pidana', 'identity' => '' ) ) );
t_same( 'error', $wrong_slug['action'], 'Slug target tidak cocok => replace diblokir' );
t_assert( false !== strpos( implode( ' ', $wrong_slug['errors'] ), 'slug' ), 'Field slug disebut pada alasan blokir' );

$wrong_type = $one_replace( array( array( 'id' => 47, 'type' => 'kasus', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => '' ) ) );
t_same( 'error', $wrong_type['action'], 'post_type target tidak cocok => replace diblokir' );

$missing = $one_replace( array() );
t_same( 'error', $missing['action'], 'Target replace tidak ada => diblokir' );
t_assert( false !== strpos( implode( ' ', $missing['errors'] ), 'tidak ditemukan' ), 'Alasan target tidak ditemukan dilaporkan' );

$same_identity = $one_replace( array( array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => 'post:6001' ) ) );
t_same( 'skip-already-imported', $same_identity['action'], 'Identitas sama => idempoten (bukan replace ulang)' );

$other_identity = $one_replace( array( array( 'id' => 47, 'type' => 'post', 'slug' => 'hukum-pidana', 'title' => 'Hukum Pidana', 'identity' => 'post:9999' ) ) );
t_same( 'error', $other_identity['action'], 'Identitas migrasi lain di target => diblokir' );

$good = $one_replace( $only_47, 'Hukum Pidana' );
t_same( 'would-replace', $good['action'], 'Kondisi target cocok => would-replace' );

// Dua item tidak boleh mengklaim satu target yang sama.
$dup_claim = eh_mig_validate_manifest(
	array(
		'items' => array(
			t_item( array( 'source_id' => 7001, 'source_type' => 'post', 'title' => 'HUKUM PIDANA', 'slug' => 'hukum-pidana-a' ) ),
			t_item( array( 'source_id' => 7002, 'source_type' => 'post', 'title' => 'HUKUM PIDANA', 'slug' => 'hukum-pidana-b' ) ),
		),
	)
)['items'];
$dup_claim = eh_mig_apply_replace( $dup_claim, $only_47 );
t_same( 'would-replace', $dup_claim[0]['action'], 'Item pertama mengklaim target replace' );
t_same( 'error', $dup_claim[1]['action'], 'Item kedua dengan target sama diblokir' );

// Item di luar lima mapping tetap insert-only.
$other_items = eh_mig_validate_manifest(
	array(
		'items' => array(
			t_item( array( 'source_id' => 7003, 'source_type' => 'post', 'title' => 'Artikel Lain', 'slug' => 'artikel-lain' ) ),
			t_item( array( 'source_id' => 7004, 'source_type' => 'kasus', 'title' => 'Kasus Lain', 'slug' => 'kasus-lain' ) ),
		),
	)
)['items'];
$other_applied = eh_mig_apply_replace( $other_items, $existing_replace );
t_same( 'would-import', $other_applied[0]['action'], 'Post di luar mapping tetap would-import' );
t_same( 'artikel-lain', $other_applied[0]['normalized']['slug'], 'Slug post di luar mapping tidak diubah' );
t_same( 'would-import', $other_applied[1]['action'], 'Kasus tetap would-import' );
t_same( false, isset( $other_applied[0]['replace'] ), 'Post di luar mapping tanpa penanda replace' );

/* ------------------------------------------------------------------ */
/* Ringkasan                                                           */
/* ------------------------------------------------------------------ */
$t = $GLOBALS['eh_t'];
echo "Test migrasi: " . $t['pass'] . " lulus, " . $t['fail'] . " gagal.\n";
if ( $t['fail'] > 0 ) {
	foreach ( $t['failures'] as $f ) {
		echo " GAGAL: " . $f . "\n";
	}
	exit( 1 );
}
echo "Semua pengujian lolos (tanpa database, tanpa import).\n";
exit( 0 );
