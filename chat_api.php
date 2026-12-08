<?php
require 'config.php';
require_role(['customer']);
require 'chat_logic.php';
header('Content-Type: application/json');
echo json_encode(['reply' => chat_reply(trim($_POST['message'] ?? ''))]);
