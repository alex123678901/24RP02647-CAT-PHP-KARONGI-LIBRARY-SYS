<?php
require_once __DIR__ . '/includes/db.php';
start_session_once();
session_unset();
session_destroy();
header('Location: /KARONGI%20LIBRARY%2024RP02647/index.php');
exit;
