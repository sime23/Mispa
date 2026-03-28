<?php
header('Content-Type: text/plain');
echo "Starting Database Diagnostic...\n";

echo "Check 1: Including db.php... ";
require_once __DIR__ . '/../config/db.php';
echo "Done.\n";

echo "Check 2: Testing Database Connection... ";
try {
    $start = microtime(true);
    $db = getDB();
    $end = microtime(true);
    echo "Connected Successfully! Time: " . round($end - $start, 4) . "s\n";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
    exit;
}

echo "Check 3: Testing Simple Query... ";
try {
    $res = $db->query("SELECT 1")->fetch();
    echo "Success!\n";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

echo "Check 4: Testing site_settings Query... ";
try {
    $res = $db->query("SELECT COUNT(*) FROM site_settings")->fetchColumn();
    echo "Success! Count: " . $res . "\n";
} catch (Exception $e) {
    echo "FAILED: " . $e->getMessage() . "\n";
}

echo "Diagnostic Complete.\n";
?>
