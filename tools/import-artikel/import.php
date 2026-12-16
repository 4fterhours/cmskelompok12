<?php
if (PHP_SAPI !== 'cli') { exit; }
require dirname(__DIR__, 2) . '/wp-load.php';

$file = $argv[1] ?? '';
$write = in_array('--import', $argv, true);
$data = is_file($file) ? json_decode(file_get_contents($file), true) : null;
if (!$data) { exit("File JSON tidak terbaca.\n"); }
foreach (['bidang_hukum', 'topik', 'category'] as $tax) {
    if (!taxonomy_exists($tax)) { exit("Taxonomy $tax tidak ada.\n"); }
}
$admin = get_users(['role' => 'administrator', 'number' => 1]);
if (!$admin) { exit("Admin tidak ditemukan.\n"); }
wp_set_current_user($admin[0]->ID);

global $wpdb;
$ok = $skip = $fail = 0;
foreach ($data as $a) {
    foreach (['title','slug','bidang','category','topik','jenis','excerpt','content'] as $k) {
        if (empty($a[$k])) { echo "GAGAL (field $k kosong): " . ($a['slug'] ?? '?') . "\n"; $fail++; continue 2; }
    }
    if (!in_array($a['jenis'], ['artikel','panduan','checklist'], true)) { echo "GAGAL (jenis): {$a['slug']}\n"; $fail++; continue; }
    $dup = $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND (post_name IN (%s,%s) OR post_title=%s) LIMIT 1",
        $a['slug'], $a['slug'] . '__trashed', $a['title']
    ));
    if ($dup) { echo "DILEWATI (sudah ada, ID $dup): {$a['slug']}\n"; $skip++; continue; }
    if (!$write) { echo "AKAN DIBUAT: {$a['slug']}\n"; $ok++; continue; }

    $id = wp_insert_post(wp_slash([
        'post_type' => 'post', 'post_status' => 'draft',
        'post_title' => $a['title'], 'post_name' => $a['slug'],
        'post_excerpt' => $a['excerpt'], 'post_content' => $a['content'],
    ]), true);
    if (is_wp_error($id)) { echo "GAGAL: {$a['slug']} - " . $id->get_error_message() . "\n"; $fail++; continue; }

    $errors = [];
    foreach (['bidang_hukum' => $a['bidang'], 'topik' => $a['topik'], 'category' => $a['category']] as $tax => $name) {
        $term = term_exists($name, $tax) ?: wp_insert_term($name, $tax);
        if (is_wp_error($term)) { $errors[] = $tax; continue; }
        if (is_wp_error(wp_set_object_terms($id, (int) $term['term_id'], $tax))) { $errors[] = $tax; }
    }
    update_post_meta($id, 'eh_jenis_artikel', $a['jenis']);
    echo "DIBUAT (ID $id): {$a['slug']}" . ($errors ? ' | term bermasalah: ' . implode(',', $errors) : '') . "\n";
    $ok++;
}
echo ($write ? "IMPORT" : "DRY-RUN") . " selesai. Berhasil: $ok, dilewati: $skip, gagal: $fail\n";
