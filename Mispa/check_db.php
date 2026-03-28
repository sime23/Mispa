<?php
require_once __DIR__ . '/config/db.php';
$db = getDB();
$stmt = $db->query("SELECT * FROM site_settings WHERE setting_key = 'accent_color'");
print_r($stmt->fetch(PDO::FETCH_ASSOC));
