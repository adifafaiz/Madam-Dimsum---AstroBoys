<?php
// Sidik jari database (hanya membaca): jumlah & total transaksi, item, stok, pergerakan stok, hash file.
// Pemakaian: php sidik-jari.php <path sqlite>
$path = $argv[1];
$db = new PDO('sqlite:' . $path, null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
$q = fn ($sql) => $db->query($sql)->fetch(PDO::FETCH_NUM);
[$jo, $tot, $bayar, $kemb] = $q('SELECT COUNT(*), SUM(total), SUM(dibayar), SUM(kembalian) FROM orders');
[$ji, $sub] = $q('SELECT COUNT(*), SUM(subtotal) FROM order_items');
[$jp, $stok] = $q('SELECT COUNT(*), SUM(stok) FROM products');
[$jm] = $q('SELECT COUNT(*) FROM stock_movements');
[$kode] = $q('SELECT MAX(kode) FROM orders');
echo json_encode([
    'orders' => (int) $jo, 'total' => (float) $tot, 'dibayar' => (float) $bayar, 'kembalian' => (float) $kemb,
    'kode_terakhir' => $kode, 'order_items' => (int) $ji, 'subtotal' => (float) $sub,
    'products' => (int) $jp, 'jumlah_stok' => (int) $stok, 'stock_movements' => (int) $jm,
    'sha256' => hash_file('sha256', $path), 'diubah' => date('Y-m-d H:i:s', filemtime($path)),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
