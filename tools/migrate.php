<?php
require_once __DIR__ . '/../config/db.php';

$sql = file_get_contents(__DIR__ . '/../database/full_migration.sql');
if ($sql === false) {
    fwrite(STDERR, "Could not read database/full_migration.sql\n");
    exit(1);
}

$parts = array_map('trim', explode(';', $sql));
$pdo = getDB();
$ok = 0;
$skipped = 0;

foreach ($parts as $part) {
    if ($part === '') continue;
    if (preg_match('/^\s*--/m', $part) && !preg_match('/[^;\-\s#]/', preg_replace('/^\s*--.*$/m', '', $part))) {
        // Pure comment block
        continue;
    }
    try {
        $pdo->exec($part);
        $ok++;
    } catch (PDOException $e) {
        $message = $e->getMessage();
        if (stripos($message, 'already exists') !== false
            || stripos($message, 'Duplicate column name') !== false
            || stripos($message, 'Duplicate key name') !== false) {
            $skipped++;
            continue;
        }
        fwrite(STDERR, "FAILED: " . $message . "\nIn: " . substr($part, 0, 200) . "\n");
        exit(1);
    }
}

echo "full_migration.sql applied: {$ok} statement(s) executed, {$skipped} already-present statement(s) skipped.\n";