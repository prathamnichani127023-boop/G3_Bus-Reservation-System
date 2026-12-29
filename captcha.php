<?php
require __DIR__ . '/config/config.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode(['q' => captcha_question(true)], JSON_UNESCAPED_UNICODE);
