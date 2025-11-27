<?php
// Shim to forward includes to the API models folder. Some files include
// '../../models/User.php' while the canonical file lives under api/models/user.php
include_once __DIR__ . '/../api/models/user.php';
?>
