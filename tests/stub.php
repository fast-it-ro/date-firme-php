<?php
// Local stand-in for api.mentorsync.ro, used by tests/run.php.
header('Content-Type: application/json');
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($auth !== 'Bearer ms_' . str_repeat('a', 40)) { http_response_code(401); echo '{"valid":false,"error":"invalid_key"}'; return; }
$cui = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if ($cui === '19') { http_response_code(404); echo '{"error":"not_found","message":"ANAF nu are nicio firmă cu acest CUI."}'; return; }
if ($cui === '27') { http_response_code(429); echo '{"error":"quota_exceeded","message":"Limita lunară a cheii (100 căutări) a fost atinsă."}'; return; }
header('X-Quota-Remaining: 41');
echo json_encode(['cui' => $cui, 'name' => 'DANTE INTERNATIONAL SA', 'trade_register' => 'J2002000372404', 'source' => 'ANAF', 'stale' => false]);
