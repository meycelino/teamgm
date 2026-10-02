<?php

/*
 * Menyalin seluruh data dari database SQLite ke database MySQL/MariaDB
 * yang strukturnya sudah dibuat lewat `php artisan migrate`.
 *
 * Pemakaian: php copy-sqlite-to-mysql.php <file.sqlite> <host> <port> <database> <user> [password]
 */

[$script, $sqliteFile, $host, $port, $database, $user] = array_pad($argv, 6, null);
$password = $argv[6] ?? '';

if (! $sqliteFile || ! $database || ! is_file($sqliteFile)) {
    fwrite(STDERR, "Pemakaian: php {$script} <file.sqlite> <host> <port> <database> <user> [password]\n");
    exit(1);
}

// Tabel sementara (sesi login, cache, antrian) tidak perlu dipindahkan; migrations sudah diisi oleh migrate.
$skip = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

$sqlite = new PDO("sqlite:{$sqliteFile}", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$mysql = new PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$mysql->exec('SET FOREIGN_KEY_CHECKS=0');

$mysqlTables = $mysql->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$tables = $sqlite->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
    ->fetchAll(PDO::FETCH_COLUMN);

$failed = false;

foreach ($tables as $table) {
    if (in_array($table, $skip, true)) {
        continue;
    }

    if (! in_array($table, $mysqlTables, true)) {
        fwrite(STDERR, "PERINGATAN: tabel {$table} tidak ada di MySQL, dilewati.\n");
        continue;
    }

    $mysqlColumns = $mysql->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
    $rows = $sqlite->query("SELECT * FROM \"{$table}\"")->fetchAll(PDO::FETCH_ASSOC);

    if (! $rows) {
        continue;
    }

    $columns = array_values(array_intersect(array_keys($rows[0]), $mysqlColumns));
    $dropped = array_diff(array_keys($rows[0]), $columns);
    if ($dropped) {
        fwrite(STDERR, "PERINGATAN: kolom {$table}.".implode(',', $dropped)." tidak ada di MySQL, dilewati.\n");
    }

    $mysql->exec("DELETE FROM `{$table}`");
    $sql = sprintf(
        'INSERT INTO `%s` (`%s`) VALUES (%s)',
        $table,
        implode('`,`', $columns),
        implode(',', array_fill(0, count($columns), '?'))
    );
    $insert = $mysql->prepare($sql);

    $mysql->beginTransaction();
    foreach ($rows as $row) {
        $insert->execute(array_map(fn ($column) => $row[$column], $columns));
    }
    $mysql->commit();

    $count = (int) $mysql->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    if ($count !== count($rows)) {
        $failed = true;
        fwrite(STDERR, "GAGAL: {$table} sumber=".count($rows)." tujuan={$count}\n");
    }

    echo str_pad($table, 28)." {$count} baris\n";
}

$mysql->exec('SET FOREIGN_KEY_CHECKS=1');
exit($failed ? 1 : 0);
