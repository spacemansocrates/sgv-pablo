<?php
// customer_rep_app.php - Customer Representative UI (ALL-IN-ONE, STATIC DEMO)
// Includes: Sidebar (all pages), page router (?p=home/job_cards/customers/quotations/invoices/kabaza/followups/delivery/reports)
// Each page includes an AI window + action cards.
// No real functionality. Wire to DB later.

declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

function sendJson(array $payload, int $status = 200): never {
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

function readJsonBody(): array {
  $raw = file_get_contents('php://input');
  if ($raw === false || trim($raw) === '') return [];
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function httpPostJson(string $url, array $payload, int $timeoutSeconds = 20): array {
  $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if ($json === false) {
    return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Failed to encode request payload'];
  }

  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_POST => true,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
      CURLOPT_POSTFIELDS => $json,
      CURLOPT_TIMEOUT => $timeoutSeconds,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
      'ok' => $body !== false && $status >= 200 && $status < 300,
      'status' => $status,
      'body' => is_string($body) ? $body : '',
      'error' => $err ?: '',
    ];
  }

  $ctx = stream_context_create([
    'http' => [
      'method' => 'POST',
      'header' => "Content-Type: application/json\r\n",
      'content' => $json,
      'timeout' => $timeoutSeconds,
      'ignore_errors' => true,
    ]
  ]);
  $body = @file_get_contents($url, false, $ctx);
  $status = 0;
  foreach (($http_response_header ?? []) as $line) {
    if (preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m)) {
      $status = (int)$m[1];
      break;
    }
  }
  return [
    'ok' => $body !== false && $status >= 200 && $status < 300,
    'status' => $status,
    'body' => is_string($body) ? $body : '',
    'error' => $body === false ? 'HTTP request failed' : '',
  ];
}

function httpGetText(string $url, int $timeoutSeconds = 20): array {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => $timeoutSeconds,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
      'ok' => $body !== false && $status >= 200 && $status < 300,
      'status' => $status,
      'body' => is_string($body) ? $body : '',
      'error' => $err ?: '',
    ];
  }

  $ctx = stream_context_create([
    'http' => [
      'method' => 'GET',
      'timeout' => $timeoutSeconds,
      'ignore_errors' => true,
    ]
  ]);
  $body = @file_get_contents($url, false, $ctx);
  $status = 0;
  foreach (($http_response_header ?? []) as $line) {
    if (preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m)) {
      $status = (int)$m[1];
      break;
    }
  }
  return [
    'ok' => $body !== false && $status >= 200 && $status < 300,
    'status' => $status,
    'body' => is_string($body) ? $body : '',
    'error' => $body === false ? 'HTTP request failed' : '',
  ];
}

function discoverGeminiGenerateModels(string $apiKey): array {
  static $cache = null;
  if (is_array($cache)) return $cache;

  $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode($apiKey);
  $res = httpGetText($url, 15);
  if ($res['body'] === '') {
    $cache = [];
    return $cache;
  }

  $json = json_decode($res['body'], true);
  if (!is_array($json) || !isset($json['models']) || !is_array($json['models'])) {
    $cache = [];
    return $cache;
  }

  $candidates = [];
  foreach ($json['models'] as $m) {
    if (!is_array($m)) continue;
    $name = (string)($m['name'] ?? '');
    if ($name === '') continue;

    $methods = $m['supportedGenerationMethods'] ?? [];
    $supportsGenerate = is_array($methods) && in_array('generateContent', $methods, true);
    if (!$supportsGenerate) continue;

    $short = str_starts_with($name, 'models/') ? substr($name, 7) : $name;
    $lower = strtolower($short);
    // Prefer text chat-capable models; skip obviously non-chat/specialized variants.
    if (
      str_contains($lower, 'tts') ||
      str_contains($lower, 'image') ||
      str_contains($lower, 'computer-use') ||
      str_contains($lower, 'robotics') ||
      str_contains($lower, 'deep-research') ||
      str_contains($lower, 'banana')
    ) {
      continue;
    }
    if ($short !== '') $candidates[] = $short;
  }

  usort($candidates, static function(string $a, string $b): int {
    $score = static function(string $name): int {
      $n = strtolower($name);
      $s = 0;
      if (str_contains($n, 'flash')) $s += 100;
      if (str_contains($n, '2.5')) $s += 30;
      if (str_contains($n, '2.0')) $s += 20;
      if (str_contains($n, 'latest')) $s += 10;
      if (str_contains($n, 'exp')) $s -= 5;
      return $s;
    };
    return $score($b) <=> $score($a);
  });

  $cache = array_values(array_unique($candidates));
  return $cache;
}

function geminiSimpleReply(string $prompt, string $page = 'home'): array {
  $apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: 'AIzaSyCtuk7dpdc9SO7xFWVglzjEzXkp-DNyt-w'));
  if ($apiKey === '') {
    return ['ok' => false, 'error' => 'Missing Gemini API key'];
  }

  $safePrompt = trim($prompt);
  if ($safePrompt === '') {
    return ['ok' => false, 'error' => 'Empty prompt'];
  }

  $systemText = "You are a helpful assistant inside a customer representative dashboard for SGV Electric Mobility.\n" .
    "Answer simple questions briefly and clearly.\n" .
    "Prefer practical business/admin wording.\n" .
    "If you are unsure, say so briefly.";

  $payload = [
    'systemInstruction' => [
      'parts' => [['text' => $systemText]],
    ],
    'contents' => [[
      'role' => 'user',
      'parts' => [[
        'text' => "Page: {$page}\nUser question: {$safePrompt}",
      ]],
    ]],
    'generationConfig' => [
      'temperature' => 0.3,
      'maxOutputTokens' => 220,
    ],
  ];

  $models = discoverGeminiGenerateModels($apiKey);
  foreach ([
    'gemini-2.5-flash',
    'gemini-2.5-flash-lite',
    'gemini-2.0-flash',
    'gemini-2.0-flash-lite',
    'gemini-flash-latest',
    'gemini-flash-lite-latest',
  ] as $m) {
    if (!in_array($m, $models, true)) $models[] = $m;
  }
  $lastError = 'No response from Gemini';

  foreach ($models as $model) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
    $res = httpPostJson($url, $payload);
    if ($res['body'] === '') {
      $lastError = $res['error'] ?: ('Request failed (HTTP ' . (int)$res['status'] . ')');
      continue;
    }

    $json = json_decode($res['body'], true);
    if (!is_array($json)) {
      $lastError = 'Invalid JSON from Gemini';
      continue;
    }
    if (isset($json['error']['message'])) {
      $lastError = (string)$json['error']['message'];
      continue;
    }

    $parts = $json['candidates'][0]['content']['parts'] ?? [];
    $texts = [];
    if (is_array($parts)) {
      foreach ($parts as $part) {
        if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
          $texts[] = trim($part['text']);
        }
      }
    }

    $reply = trim(implode("\n", array_filter($texts, static fn($x) => $x !== '')));
    if ($reply !== '') {
      return ['ok' => true, 'reply' => $reply];
    }

    $lastError = 'Gemini returned an empty response';
  }

  return ['ok' => false, 'error' => $lastError];
}

require_once __DIR__ . '/quote_ai.php';

if (($_GET['ai'] ?? '') === 'chat') {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sendJson(['ok' => false, 'error' => 'POST required'], 405);
  }

  $body = readJsonBody();
  $message = trim((string)($body['message'] ?? $_POST['message'] ?? ''));
  $page = strtolower(trim((string)($body['page'] ?? $_POST['page'] ?? 'home')));

  if ($message === '') {
    sendJson(['ok' => false, 'error' => 'Message is required'], 422);
  }

  $messageLen = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
  if ($messageLen > 1500) {
    $message = function_exists('mb_substr') ? mb_substr($message, 0, 1500) : substr($message, 0, 1500);
  }

  $quoteFlow = customerRepQuoteAiHandleChat($message, $page);
  if (is_array($quoteFlow) && isset($quoteFlow['ok'])) {
    sendJson([
      'ok' => (bool)$quoteFlow['ok'],
      'reply' => (string)($quoteFlow['reply'] ?? ''),
      'mode' => 'quotation_workflow',
    ], !empty($quoteFlow['ok']) ? 200 : 422);
  }

  $reply = geminiSimpleReply($message, $page);
  if (!$reply['ok']) {
    sendJson(['ok' => false, 'error' => (string)$reply['error']], 502);
  }

  sendJson(['ok' => true, 'reply' => (string)$reply['reply']]);
}

$p = strtolower((string)($_GET['p'] ?? 'home'));
$allowed = ['home','job_cards','customers','quotations','invoices','kabaza','followups','delivery','reports'];
if (!in_array($p, $allowed, true)) $p = 'home';

$app = [
  'name' => 'ServiceOps',
  'user' => 'PAUL - REP LVL 12',
  'status' => 'ONLINE - Queue stable',
  'power' => 2
];

$nav = [
  'home'      => ['label' => 'Home Dashboard', 'icon' => 'layout-dashboard'],
  'job_cards' => ['label' => 'Job Cards',      'icon' => 'clipboard-list'],
  'customers' => ['label' => 'Customers',      'icon' => 'users'],
  'quotations'=> ['label' => 'Quotations',     'icon' => 'file-text'],
  'invoices'  => ['label' => 'Invoices',       'icon' => 'receipt'],
  'kabaza'    => ['label' => 'Kabaza Program', 'icon' => 'bike'],
  'followups' => ['label' => 'Follow-ups',     'icon' => 'phone-call'],
  'delivery'  => ['label' => 'Delivery Notes', 'icon' => 'package'],
  'reports'   => ['label' => 'Reports',        'icon' => 'bar-chart-3'],
];

$pageTitle = $nav[$p]['label'] ?? 'Customer Rep';

function sparkPoints(array $vals, int $w=220, int $h=46, int $pad=6): string {
  $min = min($vals); $max = max($vals);
  $span = max(1, $max - $min);
  $n = count($vals);
  $dx = ($w - 2*$pad) / max(1, $n-1);
  $pts = [];
  foreach($vals as $i => $v){
    $x = $pad + $i*$dx;
    $y = $pad + ($h - 2*$pad) * (1 - (($v - $min)/$span));
    $pts[] = number_format($x,2,'.','') . ',' . number_format($y,2,'.','');
  }
  return implode(' ', $pts);
}

// ----------------------------
// Static demo data shared
// ----------------------------
$kpis = [
  ['label' => "Today's Appointments", 'value' => 5, 'tag' => 'LIVE'],
  ['label' => "Pending Payments",     'value' => 8, 'tag' => 'PAY'],
  ['label' => "Overdue Accounts",     'value' => 3, 'tag' => 'DUE'],
  ['label' => "New Inquiry Tickets",  'value' => 6, 'tag' => 'NEW'],
];

$todayAppointments = [
  ['time' => '09:30', 'customer' => 'MTC Ltd',    'reason' => 'Quotation review',        'status' => 'scheduled'],
  ['time' => '11:00', 'customer' => 'ABC Inc',    'reason' => 'Payment follow-up',       'status' => 'urgent'],
  ['time' => '13:15', 'customer' => 'Kabaza #14', 'reason' => 'Rental payment check-in', 'status' => 'scheduled'],
  ['time' => '15:40', 'customer' => 'Chikondi',   'reason' => 'New complaint intake',    'status' => 'new'],
];

$newInquiries = [
  ['ticket' => 'TCK-1021', 'customer' => 'Chikondi',   'summary' => 'Brake squeal + weak grip', 'priority' => 'high', 'state' => 'needs_job_card'],
  ['ticket' => 'TCK-1022', 'customer' => 'Kabaza #07', 'summary' => 'Battery range drop',       'priority' => 'med',  'state' => 'needs_quote'],
  ['ticket' => 'TCK-1023', 'customer' => 'NICE Foods', 'summary' => 'New e-bike quote request', 'priority' => 'low',  'state' => 'quote_sales'],
];

$pendingPayments = [
  ['customer' => 'ABC Inc',     'doc' => 'INV-0192', 'amount' => 'USD 150.00',    'age' => '2d',  'action' => 'remind'],
  ['customer' => 'MTC Ltd',     'doc' => 'INV-0177', 'amount' => 'MWK 1,250,000', 'age' => '6d',  'action' => 'call'],
  ['customer' => 'Kabaza #14',  'doc' => 'KZ-014',   'amount' => 'MWK 85,000',    'age' => '4d',  'action' => 'visit'],
  ['customer' => 'Mzuzu Bikes', 'doc' => 'INV-0169', 'amount' => 'MWK 540,000',   'age' => '11d', 'action' => 'escalate'],
];

$aiDemoChat = [
  ['role'=>'rep','text'=>'New inquiry received. Converting complaint into technical specs + parts list draft.'],
  ['role'=>'ai','text'=>'Suggested parts: brake pads, cable set. Draft job card ready. Assign a technician?'],
  ['role'=>'sys','text'=>'Reminder: quotations require customer approval before invoice conversion.'],
];

$conversionSpark = [12, 18, 16, 22, 20, 25, 23];

$permissions_can = [
  'Create initial job cards (customer complaints/requests)',
  'View and send quotations to customers',
  'Convert approved quotations to invoices',
  'Record customer payments',
  'Create and manage customer records',
  'View customer history and outstanding balances',
  'Make follow-up calls and log them in the system',
  'Track Kabaza rental payments',
  'Send payment reminders',
  'Generate delivery notes (view only until payment confirmed)',
  'Create sales quotations for new e-bikes',
  'Schedule customer visits/callbacks',
  'Convert customer complaints into technical specifications',
  'Create detailed parts and materials lists',
  'Oversee job execution',
  'Quality control and job completion verification',
];
$permissions_cannot = [
  'Edit technical job specifications (once supervisor assigns them)',
  'Approve quotations without customer approval',
  'Release items from inventory',
  'Approve purchases',
  'Access full financial reports',
  'Delete invoices or job cards',
  'Modify pricing without approval',
  "Access other users' performance metrics",
];

// Page-specific demo sets
$jobCards = [
  ['jc'=>'JC-2201','customer'=>'Chikondi','issue'=>'Brake squeal','stage'=>'draft','eta'=>'-','note'=>'Needs parts list'],
  ['jc'=>'JC-2199','customer'=>'ABC Inc','issue'=>'Service check','stage'=>'assigned','eta'=>'Today','note'=>'Waiting on customer approval'],
  ['jc'=>'JC-2196','customer'=>'Kabaza #07','issue'=>'Range drop','stage'=>'in_progress','eta'=>'Tomorrow','note'=>'Battery test pending'],
];

$customers = [
  ['name'=>'ABC Inc','phone'=>'+265 99 123 456','balance'=>'USD 150.00','last'=>'2 days ago','tier'=>'business'],
  ['name'=>'MTC Ltd','phone'=>'+265 88 444 000','balance'=>'MWK 1,250,000','last'=>'6 days ago','tier'=>'business'],
  ['name'=>'Kabaza #14','phone'=>'+265 99 777 143','balance'=>'MWK 85,000','last'=>'today','tier'=>'kabaza'],
  ['name'=>'Chikondi','phone'=>'+265 88 301 992','balance'=>'MWK 0','last'=>'today','tier'=>'individual'],
];

$quotes = [
  ['qtn'=>'QTN-0088','customer'=>'MTC Ltd','total'=>'MWK 2,450,000','status'=>'sent','follow'=>'today'],
  ['qtn'=>'QTN-0087','customer'=>'Kabaza #07','total'=>'MWK 380,000','status'=>'draft','follow'=>'-'],
  ['qtn'=>'QTN-0086','customer'=>'ABC Inc','total'=>'USD 150.00','status'=>'approved','follow'=>'-'],
];

$invoices = [
  ['inv'=>'INV-0192','customer'=>'ABC Inc','total'=>'USD 150.00','status'=>'unpaid','age'=>'2d'],
  ['inv'=>'INV-0177','customer'=>'MTC Ltd','total'=>'MWK 1,250,000','status'=>'unpaid','age'=>'6d'],
  ['inv'=>'INV-0169','customer'=>'Mzuzu Bikes','total'=>'MWK 540,000','status'=>'overdue','age'=>'11d'],
];

$kabaza = [
  ['unit'=>'KZ-014','renter'=>'Kabaza #14','weekly'=>'MWK 85,000','due'=>'today','state'=>'late'],
  ['unit'=>'KZ-007','renter'=>'Kabaza #07','weekly'=>'MWK 85,000','due'=>'in 2 days','state'=>'ok'],
  ['unit'=>'KZ-003','renter'=>'Kabaza #03','weekly'=>'MWK 85,000','due'=>'yesterday','state'=>'late'],
];

$followups = [
  ['task'=>'Call MTC Ltd','why'=>'INV-0177 payment','when'=>'10:30','state'=>'queued'],
  ['task'=>'WhatsApp Kabaza #14','why'=>'KZ-014 overdue','when'=>'Now','state'=>'urgent'],
  ['task'=>'Visit Mzuzu Bikes','why'=>'INV-0169 overdue','when'=>'Tomorrow','state'=>'scheduled'],
];

$deliveryNotes = [
  ['dn'=>'DN-0402','customer'=>'ABC Inc','ref'=>'INV-0192','state'=>'hold','note'=>'Release after payment confirmed'],
  ['dn'=>'DN-0401','customer'=>'MTC Ltd','ref'=>'INV-0177','state'=>'hold','note'=>'Awaiting transfer reference'],
];

$reportCards = [
  ['label'=>'Quote->Invoice Conversion (7d)','value'=>'71%','tag'=>'GROW'],
  ['label'=>'Avg Follow-up Time','value'=>'2h 14m','tag'=>'FAST'],
  ['label'=>'Collections Closed (7d)','value'=>'12','tag'=>'LIVE'],
  ['label'=>'Overdues Reduced','value'=>'-3','tag'=>'WIN'],
];

?>

