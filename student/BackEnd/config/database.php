<?php
// Shim to load the real database config which lives under api/config/database
// This allows older include paths (../../config/database.php) to continue working.
include_once __DIR__ . '/../api/config/database';
?>
