<?php
// workshop_supervisor_app.php — Workshop Supervisor UI (ALL-IN-ONE, STATIC DEMO)
// Style + structure matched to your Customer Rep page.
// Router: ?p=home/job_queue/technical_specs/parts_request/inventory_check/job_progress/quality_control/reports
// Includes: Sidebar + AI Window per page + action cards + AI modal.
// No real functionality. Wire to DB later.

declare(strict_types=1);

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
  if ($res['body'] === '') { $cache = []; return $cache; }

  $json = json_decode($res['body'], true);
  if (!is_array($json) || !isset($json['models']) || !is_array($json['models'])) { $cache = []; return $cache; }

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

    if (
      str_contains($lower, 'tts') ||
      str_contains($lower, 'image') ||
      str_contains($lower, 'computer-use') ||
      str_contains($lower, 'robotics') ||
      str_contains($lower, 'deep-research') ||
      str_contains($lower, 'banana')
    ) continue;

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
  // NOTE: swap this to env var on production
  $apiKey = trim((string)(getenv('GEMINI_API_KEY') ?: 'AIzaSyCtuk7dpdc9SO7xFWVglzjEzXkp-DNyt-w'));
  if ($apiKey === '') return ['ok' => false, 'error' => 'Missing Gemini API key'];

  $safePrompt = trim($prompt);
  if ($safePrompt === '') return ['ok' => false, 'error' => 'Empty prompt'];

  $systemText =
    "You are a helpful assistant inside a Workshop Supervisor dashboard for SGV Electric Mobility.\n" .
    "Focus on workshop execution: job progress, technical specs, QC checklists, parts requests, and time logs.\n" .
    "Guardrails:\n" .
    "- No pricing, no financial data, no quotations/invoices.\n" .
    "- No purchase approvals.\n" .
    "- No delivery release without payment confirmation.\n" .
    "- Do not modify customer info.\n" .
    "Answer briefly, operationally, and in workshop language.\n" .
    "If unsure, say so briefly.";

  $payload = [
    'systemInstruction' => [
      'parts' => [['text' => $systemText]],
    ],
    'contents' => [[
      'role' => 'user',
      'parts' => [[
        'text' => "Page: {$page}\nUser request: {$safePrompt}",
      ]],
    ]],
    'generationConfig' => [
      'temperature' => 0.25,
      'maxOutputTokens' => 260,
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
    if (!is_array($json)) { $lastError = 'Invalid JSON from Gemini'; continue; }
    if (isset($json['error']['message'])) { $lastError = (string)$json['error']['message']; continue; }

    $parts = $json['candidates'][0]['content']['parts'] ?? [];
    $texts = [];
    if (is_array($parts)) {
      foreach ($parts as $part) {
        if (is_array($part) && isset($part['text']) && is_string($part['text'])) $texts[] = trim($part['text']);
      }
    }

    $reply = trim(implode("\n", array_filter($texts, static fn($x) => $x !== '')));

    if ($reply !== '') return ['ok' => true, 'reply' => $reply];
    $lastError = 'Gemini returned an empty response';
  }

  return ['ok' => false, 'error' => $lastError];
}

/* ----------------------------
   AI endpoint
---------------------------- */
if (($_GET['ai'] ?? '') === 'chat') {
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') sendJson(['ok' => false, 'error' => 'POST required'], 405);

  $body = readJsonBody();
  $message = trim((string)($body['message'] ?? $_POST['message'] ?? ''));
  $page = strtolower(trim((string)($body['page'] ?? $_POST['page'] ?? 'home')));

  if ($message === '') sendJson(['ok' => false, 'error' => 'Message is required'], 422);

  $len = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
  if ($len > 1500) $message = function_exists('mb_substr') ? mb_substr($message, 0, 1500) : substr($message, 0, 1500);

  $reply = geminiSimpleReply($message, $page);
  if (!$reply['ok']) sendJson(['ok' => false, 'error' => (string)$reply['error']], 502);

  sendJson(['ok' => true, 'reply' => (string)$reply['reply']]);
}

/* ----------------------------
   Router + UI data
---------------------------- */
$p = strtolower((string)($_GET['p'] ?? 'home'));
$allowed = ['home','job_queue','technical_specs','parts_request','inventory_check','job_progress','quality_control','reports'];
if (!in_array($p, $allowed, true)) $p = 'home';

$app = [
  'name' => 'ServiceOps',
  'user' => 'PAUL • SUPERVISOR LVL 9',
  'status' => 'WORKSHOP • Bays active',
  'power' => 3
];

$nav = [
  'home'            => ['label' => 'Home Dashboard',        'icon' => 'layout-dashboard'],
  'job_queue'       => ['label' => 'Job Queue',             'icon' => 'clipboard-list'],
  'technical_specs' => ['label' => 'Technical Specs',       'icon' => 'wrench'],
  'parts_request'   => ['label' => 'Parts Request',         'icon' => 'package-plus'],
  'inventory_check' => ['label' => 'Inventory Check',       'icon' => 'boxes'],
  'job_progress'    => ['label' => 'Job Progress',          'icon' => 'activity'],
  'quality_control' => ['label' => 'Quality Control',       'icon' => 'shield-check'],
  'reports'         => ['label' => 'Reports',               'icon' => 'bar-chart-3'],
];

$pageTitle = $nav[$p]['label'] ?? 'Workshop Supervisor';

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

/* ----------------------------
   Static demo data
---------------------------- */

$kpis = [
  ['label' => "Active Jobs",          'value' => 9,  'tag' => 'LIVE'],
  ['label' => "Waiting on Parts",     'value' => 3,  'tag' => 'HOLD'],
  ['label' => "QC Pending",           'value' => 4,  'tag' => 'QC'],
  ['label' => "Delayed Jobs",         'value' => 2,  'tag' => 'DUE'],
];

$turnaroundSpark = [6.2, 5.8, 6.1, 5.2, 4.9, 5.0, 4.6]; // days

$inventoryAlerts = [
  ['item' => 'Brake Pads (Std)', 'level' => 'LOW',  'note' => 'Affects JC-2201, JC-2204'],
  ['item' => 'Throttle Cable',   'level' => 'OUT',  'note' => 'Affects JC-2196'],
  ['item' => 'Rear Tire 16"',    'level' => 'LOW',  'note' => 'Affects JC-2203'],
];

$jobQueue = [
  ['jc'=>'JC-2201','customer'=>'Chikondi','issue'=>'Brake squeal + weak grip','status'=>'pending','bay'=>'B2','eta'=>'Today','blocker'=>'parts_check'],
  ['jc'=>'JC-2199','customer'=>'ABC Inc','issue'=>'Service check','status'=>'in_progress','bay'=>'B1','eta'=>'Today','blocker'=>'—'],
  ['jc'=>'JC-2196','customer'=>'Kabaza #07','issue'=>'Range drop','status'=>'delayed','bay'=>'B3','eta'=>'Tomorrow','blocker'=>'throttle_cable'],
  ['jc'=>'JC-2200','customer'=>'Mzuzu Bikes','issue'=>'Controller overheating','status'=>'pending','bay'=>'B4','eta'=>'Tomorrow','blocker'=>'diagnostics'],
  ['jc'=>'JC-2192','customer'=>'MTC Ltd','issue'=>'Brake cable set','status'=>'completed','bay'=>'B2','eta'=>'—','blocker'=>'—'],
];

$specs = [
  [
    'jc'=>'JC-2199',
    'diagnosis'=>'General service: chain tension + brake alignment + electrical check.',
    'tests'=>['Brake pull test', 'Wheel free-spin check', 'Battery connector inspection'],
    'notes'=>'No abnormal controller heat. Recommend cable replacement next service interval.'
  ],
  [
    'jc'=>'JC-2196',
    'diagnosis'=>'Range drop: suspected throttle cable intermittency + battery balancing required.',
    'tests'=>['Voltage sag check', 'Throttle continuity test', 'Load test @ 15A'],
    'notes'=>'Throttle continuity unstable. Waiting for replacement cable.'
  ],
];

$partsRequests = [
  ['req'=>'PR-1041','jc'=>'JC-2196','items'=>'Throttle cable x1','status'=>'requested','priority'=>'high','note'=>'Job delayed until received'],
  ['req'=>'PR-1042','jc'=>'JC-2201','items'=>'Brake pads x2','status'=>'planned','priority'=>'med','note'=>'Verify pad spec before request'],
  ['req'=>'PR-1039','jc'=>'JC-2200','items'=>'Thermal paste x1, heatshrink set','status'=>'approved','priority'=>'low','note'=>'Ready for issue (not by supervisor)'],
];

$inventory = [
  ['item'=>'Brake Pads (Std)','sku'=>'BP-STD','on_hand'=>4,'uom'=>'pairs','state'=>'low'],
  ['item'=>'Throttle Cable','sku'=>'TC-01','on_hand'=>0,'uom'=>'pcs','state'=>'out'],
  ['item'=>'Rear Tire 16"','sku'=>'RT-16','on_hand'=>2,'uom'=>'pcs','state'=>'low'],
  ['item'=>'Controller 36V','sku'=>'CTR-36','on_hand'=>6,'uom'=>'pcs','state'=>'ok'],
  ['item'=>'Cable Set (Brake)','sku'=>'CS-BRK','on_hand'=>9,'uom'=>'sets','state'=>'ok'],
];

$progressLogs = [
  ['jc'=>'JC-2199','status'=>'in_progress','time'=>'2h 10m','last_note'=>'Bay B1: chain tension set, brake aligned. Testing ride pending.','flag'=>'—'],
  ['jc'=>'JC-2201','status'=>'pending','time'=>'0h 20m','last_note'=>'Initial inspection complete. Needs brake pads spec confirmation.','flag'=>'parts'],
  ['jc'=>'JC-2196','status'=>'delayed','time'=>'1h 40m','last_note'=>'Throttle cable continuity failed. Waiting on part.','flag'=>'blocked'],
];

$qcQueue = [
  ['jc'=>'JC-2192','customer'=>'MTC Ltd','checklist'=>'12/12','state'=>'pass','note'=>'Ready for handoff (payment gate applies)'],
  ['jc'=>'JC-2199','customer'=>'ABC Inc','checklist'=>'9/12','state'=>'pending','note'=>'Road test + brake pull to finish'],
  ['jc'=>'JC-2200','customer'=>'Mzuzu Bikes','checklist'=>'0/12','state'=>'hold','note'=>'Awaiting diagnostics before QC'],
];

$reports = [
  ['label'=>'Completion Rate (7d)','value'=>'83%','tag'=>'WIN'],
  ['label'=>'Avg Turnaround','value'=>'4.6 days','tag'=>'FAST'],
  ['label'=>'Top Issue','value'=>'Brake wear','tag'=>'LIVE'],
  ['label'=>'Delays Caused by Parts','value'=>'38%','tag'=>'DUE'],
];

$permissions_can = [
  'View all incoming job cards',
  'Update job progress status (pending / in-progress / delayed / canceled)',
  'Mark jobs as complete',
  'Flag issues or additional requirements discovered during work',
  'Request additional parts mid-job',
  'View inventory levels (read-only)',
  'Log time spent on each job',
  'Request job card revisions if customer is unsatisfied',
  'Add/edit technical specifications and diagnostics notes for active jobs',
  'Run QC checklist and record pass/fail (does not release delivery)',
];

$permissions_cannot = [
  'Create or edit quotations/invoices',
  'Release final delivery without payment confirmation',
  'Approve purchases',
  'Access financial data or pricing',
  'Delete completed job cards',
  'Modify customer information',
  'Access accounting reports',
];

$aiDemoChat = [
  ['role'=>'rep','text'=>'Update JC-2196 as delayed. Reason: waiting on throttle cable.'],
  ['role'=>'ai','text'=>'Done. Suggested note: “Throttle continuity failed; part requested PR-1041; ETA 1–2 days.”'],
  ['role'=>'sys','text'=>'Guardrails: No pricing, no invoices/quotes, no delivery release. Inventory is read-only.'],
];

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= h($app['name']) ?> — <?= h($pageTitle) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>

  <style>
    :root{
      --bg:#120422;
      --panel:#17062b;
      --panel2:#140526;
      --line: rgba(255,255,255,0.10);
      --text: rgba(255,255,255,0.90);
      --muted: rgba(255,255,255,0.70);
      --dim: rgba(255,255,255,0.55);

      --purple: #7c3aed;
      --indigo: #6366f1;

      --good:#34d399;
      --warn:#fbbf24;
      --bad:#fb7185;

      --shadow: 0 10px 28px rgba(0,0,0,.55);
      --shadow2: 0 14px 46px rgba(0,0,0,.62);

      --px: 10px;
      --px2: 6px;
      --pad: 18px;
    }

    *{ box-sizing:border-box; }
    html,body{ height:100%; }
    body{
      margin:0;
      font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
      color: var(--text);
      background: var(--bg);
      overflow-x:hidden;
    }

    .bgfx{
      position: fixed; inset:0; pointer-events:none; z-index:0;
      background:
        radial-gradient(1200px 700px at 16% 14%, rgba(124,58,237,0.18), transparent 60%),
        radial-gradient(900px 560px at 84% 18%, rgba(99,102,241,0.12), transparent 60%),
        radial-gradient(1100px 720px at 50% 86%, rgba(255,255,255,0.06), transparent 60%),
        linear-gradient(to bottom, rgba(255,255,255,0.02), rgba(0,0,0,0.02));
      filter: saturate(1.05);
    }
    .bgfx::after{
      content:"";
      position:absolute; inset:0;
      background:
        repeating-linear-gradient(
          to bottom,
          rgba(255,255,255,0.06) 0px,
          rgba(255,255,255,0.06) 1px,
          rgba(0,0,0,0) 2px,
          rgba(0,0,0,0) 6px
        );
      opacity:.08;
      mix-blend-mode: soft-light;
    }

    .app{
      position: relative;
      z-index:1;
      display:grid;
      grid-template-columns: 270px 1fr;
      min-height: 100vh;
    }
    .main{
      padding: 18px 18px 44px;
      max-width: 1240px;
    }

    .pxcard{
      position: relative;
      padding: var(--pad);
      background: var(--panel);
      box-shadow: var(--shadow);
      isolation:isolate;
      clip-path: polygon(
        0 var(--px),
        var(--px) var(--px),
        var(--px) 0,
        calc(100% - var(--px)) 0,
        calc(100% - var(--px)) var(--px),
        100% var(--px),
        100% calc(100% - var(--px)),
        calc(100% - var(--px)) calc(100% - var(--px)),
        calc(100% - var(--px)) 100%,
        var(--px) 100%,
        var(--px) calc(100% - var(--px)),
        0 calc(100% - var(--px))
      );
      border: 1px solid rgba(255,255,255,0.12);
    }
    .pxcard::after{
      content:"";
      position:absolute; inset:8px;
      clip-path: polygon(
        0 var(--px2),
        var(--px2) var(--px2),
        var(--px2) 0,
        calc(100% - var(--px2)) 0,
        calc(100% - var(--px2)) var(--px2),
        100% var(--px2),
        100% calc(100% - var(--px2)),
        calc(100% - var(--px2)) calc(100% - var(--px2)),
        calc(100% - var(--px2)) 100%,
        var(--px2) 100%,
        var(--px2) calc(100% - var(--px2)),
        0 calc(100% - var(--px2))
      );
      box-shadow: 0 0 0 1px rgba(255,255,255,0.08) inset;
      pointer-events:none;
    }
    .pxcard.glow{
      box-shadow: var(--shadow2), 0 0 0 1px rgba(255,255,255,0.14), 0 0 36px rgba(255,255,255,0.10);
      border-color: rgba(255,255,255,0.16);
    }

    .sidebar{
      margin: 18px 0 18px 18px;
      padding: 16px;
      position: sticky;
      top: 18px;
      align-self: start;
      height: calc(100vh - 36px);
      overflow: auto;
      background: linear-gradient(180deg, rgba(0,0,0,0.12), rgba(0,0,0,0.04)), var(--panel);
    }
    .sideBrand{ display:flex; gap:10px; align-items:center; margin-bottom: 10px; }
    .sideLogo{
      width:40px; height:40px;
      display:grid; place-items:center;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .sideLogo img{
      width:28px; height:28px;
      object-fit:contain;
      filter: brightness(0) invert(1);
    }
    .sideText b{ display:block; color:#fff; font-size: 13px; font-weight:800; }
    .sideText small{ display:block; color: var(--muted); font-size: 11px; margin-top: 2px; }

    .chip{
      display:inline-flex; align-items:center; gap:8px;
      padding: 6px 10px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      font-size: 12px;
      color: var(--muted);
      white-space:nowrap;
    }
    .dot{ width:8px;height:8px; border-radius:50%; background: var(--good); box-shadow: 0 0 12px rgba(52,211,153,0.35); }
    .sideChips{ display:flex; flex-wrap:wrap; gap:8px; margin: 10px 0 12px; }

    .sideNav{ display:flex; flex-direction:column; gap:8px; margin-top: 8px; }
    .sideLink{
      text-decoration:none;
      color: rgba(255,255,255,0.85);
      display:flex;
      align-items:center;
      gap:10px;
      padding: 10px 10px;
      background: rgba(255,255,255,0.03);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      transition: transform .08s ease, background .15s ease;
      position: relative;
      clip-path: polygon(
        0 8px, 8px 8px, 8px 0,
        calc(100% - 8px) 0, calc(100% - 8px) 8px, 100% 8px,
        100% calc(100% - 8px), calc(100% - 8px) calc(100% - 8px), calc(100% - 8px) 100%,
        8px 100%, 8px calc(100% - 8px), 0 calc(100% - 8px)
      );
    }
    .sideLink:hover{ transform: translateY(-1px); background: rgba(255,255,255,0.05); }
    .sideLink.active{
      background: linear-gradient(135deg, rgba(124,58,237,0.28), rgba(99,102,241,0.18));
      box-shadow: 0 0 0 1px rgba(255,255,255,0.14), 0 14px 30px rgba(0,0,0,0.35);
    }
    .sidePing{
      position:absolute;
      right: 10px; top: 50%;
      transform: translateY(-50%);
      width: 10px; height: 10px;
      background: rgba(255,255,255,0.92);
      box-shadow: 0 0 16px rgba(255,255,255,0.18);
      clip-path: polygon(0 2px,2px 2px,2px 0,8px 0,8px 2px,10px 2px,10px 8px,8px 8px,8px 10px,2px 10px,2px 8px,0 8px);
    }

    .sideBottom{ margin-top: 12px; display:flex; flex-direction:column; gap:10px; }

    .topbar{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 12px;
      margin: 18px 0 14px;
    }
    .titleStack b{ display:block; color:#fff; font-size: 14px; font-weight:800; }
    .titleStack span{ display:block; color: var(--muted); font-size: 12px; margin-top: 5px; }

    .powerbar{ display:inline-flex; gap:6px; align-items:center; padding-left: 6px; }
    .seg{
      width: 18px; height: 10px;
      background: rgba(255,255,255,0.10);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset;
    }
    .seg.on.p1{ background: rgba(124,58,237,0.90); box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset, 0 0 14px rgba(124,58,237,0.22); }
    .seg.on.p2{ background: rgba(99,102,241,0.90); box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset, 0 0 14px rgba(99,102,241,0.22); }
    .seg.on.p3{ background: rgba(255,255,255,0.92); box-shadow: 0 0 0 1px rgba(255,255,255,0.12) inset, 0 0 16px rgba(255,255,255,0.18); }

    .btn{
      appearance:none;
      border:0;
      cursor:pointer;
      font-family: inherit;
      font-weight:800;
      font-size:12px;
      letter-spacing: .2px;
      color: rgba(255,255,255,0.92);
      background: rgba(255,255,255,0.05);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.12);
      padding: 10px 12px;
      user-select:none;
      display:inline-flex;
      align-items:center;
      gap:8px;
      transition: transform .08s ease, background .15s ease, box-shadow .15s ease;
      clip-path: polygon(
        0 8px, 8px 8px, 8px 0,
        calc(100% - 8px) 0, calc(100% - 8px) 8px, 100% 8px,
        100% calc(100% - 8px), calc(100% - 8px) calc(100% - 8px), calc(100% - 8px) 100%,
        8px 100%, 8px calc(100% - 8px), 0 calc(100% - 8px)
      );
    }
    .btn:hover{ background: rgba(255,255,255,0.07); transform: translateY(-1px); }
    .btn:active{ transform: translateY(0px); }
    .btn.primary{
      background: linear-gradient(135deg, rgba(124,58,237,0.38), rgba(99,102,241,0.24));
      box-shadow: 0 0 0 1px rgba(255,255,255,0.14), 0 12px 28px rgba(0,0,0,0.55);
    }
    .btn.good{ background: rgba(52,211,153,0.16); box-shadow: 0 0 0 1px rgba(52,211,153,0.30); }
    .btn.warn{ background: rgba(251,191,36,0.14); box-shadow: 0 0 0 1px rgba(251,191,36,0.26); }
    .btn.bad{  background: rgba(251,113,133,0.14); box-shadow: 0 0 0 1px rgba(251,113,133,0.30); }

    .grid{
      display:grid;
      grid-template-columns: 1.1fr 0.9fr;
      gap: 14px;
      align-items:start;
    }
    .divider{ height:1px; background: rgba(255,255,255,0.10); margin: 14px 0; }
    .cardhead{ display:flex; align-items:flex-start; justify-content:space-between; gap: 14px; margin-bottom: 12px; }
    .cardhead h2{ margin:0; font-size: 13px; color:#fff; font-weight:800; letter-spacing: .2px; }
    .sub{ margin-top:6px; font-size: 12px; color: var(--muted); line-height: 1.55; }

    .tag{
      font-size: 11px;
      font-weight: 800;
      letter-spacing: .6px;
      padding: 6px 10px;
      background: rgba(124,58,237,0.20);
      color: rgba(255,255,255,0.92);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.12);
      white-space:nowrap;
      display:inline-flex;
      align-items:center;
      gap:8px;
      text-transform: uppercase;
    }
    .tag.alt{ background: rgba(99,102,241,0.20); }
    .tag.warn{ background: rgba(251,191,36,0.14); }
    .tag.bad{ background: rgba(251,113,133,0.14); }

    .kpiGrid{
      display:grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
    }
    .kpi{
      padding: 12px;
      background: var(--panel2);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .kpi b{ display:block; color:#fff; font-size: 16px; font-weight: 800; letter-spacing:.2px; }
    .kpi span{ display:block; margin-top: 6px; color: var(--muted); font-size: 11px; }

    .tinyTag{
      display:inline-flex; align-items:center; gap:8px;
      margin-top: 10px;
      padding: 6px 10px;
      font-size: 11px;
      font-weight: 800;
      letter-spacing: .6px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      text-transform: uppercase;
    }
    .tinyTag.live{ background: rgba(52,211,153,0.14); box-shadow: 0 0 0 1px rgba(52,211,153,0.22); }
    .tinyTag.hold{ background: rgba(251,191,36,0.12); box-shadow: 0 0 0 1px rgba(251,191,36,0.22); }
    .tinyTag.qc{ background: rgba(99,102,241,0.16); box-shadow: 0 0 0 1px rgba(99,102,241,0.22); }
    .tinyTag.due{ background: rgba(251,113,133,0.14); box-shadow: 0 0 0 1px rgba(251,113,133,0.22); }
    .tinyTag.fast{ background: rgba(124,58,237,0.16); box-shadow: 0 0 0 1px rgba(124,58,237,0.22); }
    .tinyTag.win{ background: rgba(52,211,153,0.14); box-shadow: 0 0 0 1px rgba(52,211,153,0.22); }

    .list{ display:flex; flex-direction:column; gap:10px; }
    .row{
      display:flex; align-items:flex-start; justify-content:space-between; gap: 12px;
      padding: 10px 12px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .row b{ color:#fff; font-size: 12px; font-weight:800; display:block; margin-bottom: 4px; }
    .row small{ color: var(--dim); font-size: 11px; line-height: 1.5; }

    .pill{
      padding: 6px 10px;
      font-size: 11px;
      font-weight:800;
      letter-spacing: .4px;
      text-transform: uppercase;
      box-shadow: 0 0 0 1px rgba(255,255,255,0.12);
      white-space:nowrap;
      background: rgba(255,255,255,0.04);
      color: rgba(255,255,255,0.85);
      align-self:flex-start;
    }
    .pill.pending{ background: rgba(255,255,255,0.06); }
    .pill.in_progress{ background: rgba(251,191,36,0.14); }
    .pill.delayed{ background: rgba(251,113,133,0.14); }
    .pill.canceled{ background: rgba(251,113,133,0.14); }
    .pill.completed{ background: rgba(52,211,153,0.14); }
    .pill.requested{ background: rgba(251,191,36,0.14); }
    .pill.approved{ background: rgba(52,211,153,0.14); }
    .pill.planned{ background: rgba(255,255,255,0.06); }
    .pill.low{ background: rgba(251,191,36,0.12); }
    .pill.out{ background: rgba(251,113,133,0.14); }
    .pill.ok{ background: rgba(52,211,153,0.14); }
    .pill.pass{ background: rgba(52,211,153,0.14); }
    .pill.hold{ background: rgba(251,191,36,0.14); }

    .terminal{
      background: rgba(0,0,0,0.22);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.08) inset;
      padding: 14px;
      min-height: 220px;
      max-height: 360px;
      overflow:auto;
    }
    .line{
      display:flex; gap:10px; align-items:flex-start;
      padding: 8px 0;
      border-bottom: 1px dashed rgba(255,255,255,0.10);
    }
    .line:last-child{ border-bottom:0; }
    .prompt{ font-weight: 800; font-size: 12px; min-width: 60px; letter-spacing:.3px; }
    .prompt.rep{ color: rgba(255,255,255,0.95); }
    .prompt.ai{ color: rgba(124,58,237,0.95); }
    .prompt.sys{ color: rgba(99,102,241,0.95); }
    .msg{ font-size: 12px; line-height: 1.6; color: var(--muted); flex:1; }

    .casting{
      display:inline-flex; align-items:center; gap:8px;
      font-size: 11px; color: var(--dim);
      margin-top: 10px;
    }
    .dots{ display:inline-flex; gap:4px; }
    .dots i{
      width:6px; height:6px; background: rgba(255,255,255,0.40);
      display:inline-block;
      animation: dot 1s infinite ease-in-out;
    }
    .dots i:nth-child(2){ animation-delay: .15s; background: rgba(99,102,241,0.55); }
    .dots i:nth-child(3){ animation-delay: .3s; background: rgba(124,58,237,0.55); }
    @keyframes dot{
      0%, 100% { transform: translateY(0); opacity: .35; }
      50%      { transform: translateY(-3px); opacity: 1; }
    }

    .inputrow{ display:flex; gap:10px; margin-top: 12px; align-items:center; }
    .input{
      flex:1;
      padding: 11px 12px;
      background: rgba(255,255,255,0.04);
      color: rgba(255,255,255,0.86);
      border: 1px solid rgba(255,255,255,0.12);
      outline:none;
      font-family: inherit;
      font-size: 12px;
      clip-path: polygon(0 8px, 8px 8px, 8px 0, calc(100% - 8px) 0, calc(100% - 8px) 8px, 100% 8px,
        100% calc(100% - 8px), calc(100% - 8px) calc(100% - 8px), calc(100% - 8px) 100%, 8px 100%, 8px calc(100% - 8px), 0 calc(100% - 8px));
    }
    .input::placeholder{ color: rgba(255,255,255,0.35); }

    .sparkBox{
      display:flex; align-items:center; justify-content:space-between; gap: 12px;
      margin-top: 12px;
      padding: 10px 12px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .sparkBox .val{ color:#fff; font-weight:800; font-size: 12px; }
    svg.spark{ display:block; width: 220px; height: 46px; }
    .spark polyline{ fill:none; stroke: rgba(255,255,255,0.88); stroke-width: 2; }
    .spark .glow{ stroke: rgba(124,58,237,0.75); stroke-width: 4; opacity: .35; }

    .permBox{
      padding: 12px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      margin-top: 10px;
    }
    .permBox h3{
      margin:0 0 10px;
      font-size: 12px;
      color:#fff;
      letter-spacing:.2px;
    }
    .permList{ margin:0; padding-left: 16px; }
    .permList li{
      color: var(--muted);
      font-size: 11.5px;
      line-height: 1.65;
      margin: 6px 0;
    }

    .modal{
      position: fixed; inset:0; z-index: 50;
      display:none; align-items:center; justify-content:center;
      padding: 18px;
    }
    .modal.open{ display:flex; }
    .backdrop{ position:absolute; inset:0; background: rgba(0,0,0,0.82); }
    .sheet{ position: relative; width: min(980px, 96vw); max-height: 90vh; overflow:auto; z-index:1; }

    @media (max-width: 1100px){
      .kpiGrid{ grid-template-columns: repeat(2, 1fr); }
      .grid{ grid-template-columns: 1fr; }
      .app{ grid-template-columns: 1fr; }
      .sidebar{
        position: relative;
        height: auto;
        margin: 18px;
      }
      .main{ margin: 0; max-width: none; }
    }
    @media (max-width: 560px){
      .kpiGrid{ grid-template-columns: 1fr; }
      .inputrow{ flex-wrap:wrap; }
      .input{ flex-basis: 100%; }
    }
  </style>
</head>

<body>
  <div class="bgfx"></div>

  <div class="app">
    <!-- SIDEBAR -->
    <aside class="sidebar pxcard">
      <div class="sideBrand">
        <div class="sideLogo" aria-hidden="true">
          <img src="logo.png" alt="">
        </div>
        <div class="sideText">
          <b><?= h($app['name']) ?></b>
          <small>Workshop Supervisor</small>
        </div>
      </div>

      <div class="sideChips">
        <span class="chip"><span class="dot"></span><?= h($app['status']) ?></span>
        <span class="chip"><i data-lucide="badge-check" style="width:14px;height:14px;"></i><?= h($app['user']) ?></span>
      </div>

      <nav class="sideNav" aria-label="Navigation">
        <?php foreach($nav as $key => $item): ?>
          <a class="sideLink <?= $p === $key ? 'active' : '' ?>" href="?p=<?= h($key) ?>">
            <i data-lucide="<?= h($item['icon']) ?>" style="width:16px;height:16px;"></i>
            <span><?= h($item['label']) ?></span>
            <?php if($p === $key): ?><em class="sidePing"></em><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="sideBottom">
        <button class="btn primary" type="button" id="openAi">
          <i data-lucide="sparkles" style="width:16px;height:16px;"></i>AI Console
        </button>
        <button class="btn" type="button">
          <i data-lucide="clipboard-check" style="width:16px;height:16px;"></i>QC Checklist
        </button>
        <button class="btn warn" type="button">
          <i data-lucide="triangle-alert" style="width:16px;height:16px;"></i>Inventory Alerts
        </button>
      </div>
    </aside>

    <!-- MAIN -->
    <main class="main">
      <div class="topbar">
        <div class="titleStack">
          <b><?= h($pageTitle) ?></b>
          <span>Job execution • Technical specs • Parts requests • QC • Time logs</span>
        </div>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
          <span class="chip">
            <i data-lucide="zap" style="width:14px;height:14px;"></i>POWER
            <span class="powerbar" aria-label="power">
              <?php for($i=1;$i<=3;$i++): ?>
                <?php $on = $i <= (int)$app['power']; $cls = $on ? "seg on p$i" : "seg"; ?>
                <span class="<?= $cls ?>"></span>
              <?php endfor; ?>
            </span>
          </span>

          <button class="btn primary" type="button" id="openAi2">
            <i data-lucide="terminal" style="width:16px;height:16px;"></i>Ask AI
          </button>
        </div>
      </div>

      <?php if ($p === 'home'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Home Dashboard</h2>
              <div class="sub">Active jobs, parts blockers, QC pending, and inventory alerts.</div>
            </div>
            <span class="tag alt"><i data-lucide="factory" style="width:14px;height:14px;"></i>WORKSHOP</span>
          </div>

          <div class="kpiGrid">
            <?php foreach($kpis as $k): ?>
              <?php
                $t = strtolower($k['tag']);
                $cls = ($t==='live') ? 'live' : (($t==='hold') ? 'hold' : (($t==='qc') ? 'qc' : 'due'));
              ?>
              <div class="kpi">
                <b><?= h((string)$k['value']) ?></b>
                <span><?= h($k['label']) ?></span>
                <span class="tinyTag <?= h($cls) ?>"><?= h($k['tag']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="sparkBox">
            <div>
              <div class="val">Avg Turnaround (7d)</div>
              <div class="sub" style="margin-top:4px;">Trend in days (lower is better).</div>
            </div>
            <svg class="spark" viewBox="0 0 220 46" aria-hidden="true">
              <polyline class="glow" points="<?= h(sparkPoints($turnaroundSpark)) ?>"></polyline>
              <polyline points="<?= h(sparkPoints($turnaroundSpark)) ?>"></polyline>
            </svg>
          </div>

          <div class="divider"></div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Update job status, draft notes, QC steps, and parts requests (guardrails enforced).</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <?php foreach($aiDemoChat as $c): ?>
                  <div class="line">
                    <div class="prompt <?= h($c['role']) ?>"><?= strtoupper(h($c['role'])) ?></div>
                    <div class="msg"><?= h($c['text']) ?></div>
                  </div>
                <?php endforeach; ?>
                <div class="casting">
                  AI is scanning…
                  <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
                </div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Mark JC-2201 in_progress and add note..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i>Suggest</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Inventory Alerts</h2>
                  <div class="sub">Parts that are low/out and blocking jobs (demo).</div>
                </div>
                <span class="tag warn"><i data-lucide="triangle-alert" style="width:14px;height:14px;"></i>ALERT</span>
              </div>

              <div class="list">
                <?php foreach($inventoryAlerts as $a): ?>
                  <?php $lvl = strtolower($a['level']); $pill = ($lvl==='out') ? 'out' : 'low'; ?>
                  <div class="row">
                    <div>
                      <b><?= h($a['item']) ?></b>
                      <small><?= h($a['note']) ?></small>
                    </div>
                    <span class="pill <?= h($pill) ?>"><?= h($a['level']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div class="cardhead">
                <div>
                  <h2>Quick Job Snapshot</h2>
                  <div class="sub">Bays + blockers overview.</div>
                </div>
                <span class="tag alt"><i data-lucide="radar" style="width:14px;height:14px;"></i>QUEUE</span>
              </div>

              <div class="list">
                <?php foreach(array_slice($jobQueue, 0, 4) as $j): ?>
                  <div class="row">
                    <div>
                      <b><?= h($j['jc']) ?> • <?= h($j['customer']) ?></b>
                      <small>bay: <?= h($j['bay']) ?> • <?= h($j['issue']) ?> • blocker: <?= h($j['blocker']) ?></small>
                    </div>
                    <span class="pill <?= h($j['status']) ?>"><?= h(str_replace('_',' ',$j['status'])) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

            </section>
          </div>
        </section>

      <?php elseif ($p === 'job_queue'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Job Queue</h2>
              <div class="sub">All jobs by status (pending / in-progress / delayed / canceled / completed).</div>
            </div>
            <span class="tag alt"><i data-lucide="clipboard-list" style="width:14px;height:14px;"></i>JOBS</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Draft status updates, delay reasons, and workshop notes.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Mark JC-2200 as in progress. Add note: “diagnostics started; controller temp test.”</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Update prepared. Suggested checklist: connector check, thermal scan, load test, fuse inspection.</div></div>
                <div class="line"><div class="prompt sys">SYS</div><div class="msg">Guardrails: no pricing, no invoices/quotes, no purchase approval, no delivery release.</div></div>
                <div class="casting">AI is preparing… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Delay JC-2196 due to parts, add ETA..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="clipboard-plus" style="width:16px;height:16px;"></i>New Note</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>All Jobs</h2>
                  <div class="sub">Queue overview with bays + blockers (demo).</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>QUEUE</span>
              </div>

              <div class="list">
                <?php foreach($jobQueue as $j): ?>
                  <div class="row">
                    <div>
                      <b><?= h($j['jc']) ?> • <?= h($j['customer']) ?></b>
                      <small><?= h($j['issue']) ?> • bay: <?= h($j['bay']) ?> • ETA: <?= h($j['eta']) ?> • blocker: <?= h($j['blocker']) ?></small>
                    </div>
                    <span class="pill <?= h($j['status']) ?>"><?= h(str_replace('_',' ',$j['status'])) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn good" type="button"><i data-lucide="play" style="width:16px;height:16px;"></i>Start Job</button>
                <button class="btn warn" type="button"><i data-lucide="clock-3" style="width:16px;height:16px;"></i>Mark Delayed</button>
                <button class="btn" type="button"><i data-lucide="ban" style="width:16px;height:16px;"></i>Cancel</button>
                <button class="btn primary" type="button"><i data-lucide="check-check" style="width:16px;height:16px;"></i>Complete</button>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'technical_specs'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Technical Specifications</h2>
              <div class="sub">Add/edit technical details: diagnostics, tests, repair steps, and notes.</div>
            </div>
            <span class="tag alt"><i data-lucide="wrench" style="width:14px;height:14px;"></i>SPECS</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Convert symptoms into a structured diagnosis + tests + steps.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">For JC-2201: brake squeal + weak grip. Create diagnostics checklist.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Checklist: pad thickness, rotor alignment, cable tension, caliper centering, contamination check, bedding procedure.</div></div>
                <div class="casting">AI is drafting… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Draft repair steps + QC checks for JC-2199..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="file-plus" style="width:16px;height:16px;"></i>Add Spec</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Specs Library</h2>
                  <div class="sub">Current job diagnostics (demo).</div>
                </div>
                <span class="tag"><i data-lucide="file-text" style="width:14px;height:14px;"></i>DOCS</span>
              </div>

              <div class="list">
                <?php foreach($specs as $s): ?>
                  <div class="row">
                    <div>
                      <b><?= h($s['jc']) ?> • Diagnosis</b>
                      <small><?= h($s['diagnosis']) ?></small>
                      <small style="display:block; margin-top:6px;">
                        tests: <?= h(implode(' • ', $s['tests'])) ?>
                      </small>
                      <small style="display:block; margin-top:6px;">
                        notes: <?= h($s['notes']) ?>
                      </small>
                    </div>
                    <span class="pill ok">open</span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'parts_request'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Parts Request</h2>
              <div class="sub">Create materials lists linked to jobs. Request additional parts mid-job.</div>
            </div>
            <span class="tag alt"><i data-lucide="package-plus" style="width:14px;height:14px;"></i>PARTS</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Suggest parts lists from diagnosis + steps. (Supervisor cannot approve purchases.)</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">For JC-2196 (range drop), list possible parts + consumables.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Likely: throttle cable, connectors, heatshrink, contact cleaner. Optional: battery balance service items.</div></div>
                <div class="line"><div class="prompt sys">SYS</div><div class="msg">Guardrails: requests only. No approvals or issuing from inventory.</div></div>
                <div class="casting">AI is assembling… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Create parts request for JC-2201: brake pads x2..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn warn" type="button"><i data-lucide="package-plus" style="width:16px;height:16px;"></i>New Request</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Requests</h2>
                  <div class="sub">Planned → requested → approved (demo).</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>TRACK</span>
              </div>

              <div class="list">
                <?php foreach($partsRequests as $r): ?>
                  <?php $prio = strtolower($r['priority']); $prioPill = ($prio==='high') ? 'delayed' : (($prio==='med') ? 'in_progress' : 'pending'); ?>
                  <div class="row">
                    <div>
                      <b><?= h($r['req']) ?> • <?= h($r['jc']) ?></b>
                      <small><?= h($r['items']) ?> • note: <?= h($r['note']) ?></small>
                      <small style="display:block; margin-top:6px;">priority: <?= h($r['priority']) ?></small>
                    </div>
                    <span class="pill <?= h($r['status']) ?>"><?= h($r['status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn" type="button"><i data-lucide="clipboard" style="width:16px;height:16px;"></i>Build Materials List</button>
                <button class="btn warn" type="button"><i data-lucide="hand" style="width:16px;height:16px;"></i>Escalate Blocker</button>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'inventory_check'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Inventory Check</h2>
              <div class="sub">View stock availability (read-only). Highlight low/out items.</div>
            </div>
            <span class="tag alt"><i data-lucide="boxes" style="width:14px;height:14px;"></i>STOCK</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Ask for “jobs blocked by part” reasoning and alternative parts (no pricing).</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Throttle cable is out. Suggest temporary workaround steps (safe).</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Workaround: confirm cable failure; check connector seating; avoid unsafe repairs; prioritize replacement. If needed, swap from donor unit only with authorization.</div></div>
                <div class="casting">AI is thinking… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. List low stock items affecting today’s jobs..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="search" style="width:16px;height:16px;"></i>Search</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Stock List</h2>
                  <div class="sub">Read-only availability (demo).</div>
                </div>
                <span class="tag"><i data-lucide="list" style="width:14px;height:14px;"></i>READ</span>
              </div>

              <div class="list">
                <?php foreach($inventory as $it): ?>
                  <?php $st = strtolower($it['state']); $pill = ($st==='out')?'out':(($st==='low')?'low':'ok'); ?>
                  <div class="row">
                    <div>
                      <b><?= h($it['item']) ?> • <?= h($it['sku']) ?></b>
                      <small>on hand: <?= h((string)$it['on_hand']) ?> <?= h($it['uom']) ?></small>
                    </div>
                    <span class="pill <?= h($pill) ?>"><?= h($it['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div class="sub">Note: Supervisor can view stock only. Issuing is handled by stores/inventory role.</div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'job_progress'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Job Progress</h2>
              <div class="sub">Update status, add notes, log issues, and track time spent per job.</div>
            </div>
            <span class="tag alt"><i data-lucide="activity" style="width:14px;height:14px;"></i>TRACK</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Generate clean progress notes and issue logs from short messages.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Log for JC-2199: “aligned brakes; road test pending; 2h10m.”</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Formatted log created. Suggested next step: road test + brake pull + post-test bolt check.</div></div>
                <div class="casting">AI is formatting… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Mark JC-2201 in_progress. Add note + time..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="timer" style="width:16px;height:16px;"></i>Log Time</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Current Logs</h2>
                  <div class="sub">Last update per job (demo).</div>
                </div>
                <span class="tag"><i data-lucide="scroll-text" style="width:14px;height:14px;"></i>LOGS</span>
              </div>

              <div class="list">
                <?php foreach($progressLogs as $l): ?>
                  <?php $pill = $l['status']; ?>
                  <div class="row">
                    <div>
                      <b><?= h($l['jc']) ?> • time: <?= h($l['time']) ?></b>
                      <small><?= h($l['last_note']) ?></small>
                      <small style="display:block; margin-top:6px;">flag: <?= h($l['flag']) ?></small>
                    </div>
                    <span class="pill <?= h($pill) ?>"><?= h(str_replace('_',' ',$pill)) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn good" type="button"><i data-lucide="play" style="width:16px;height:16px;"></i>Start</button>
                <button class="btn warn" type="button"><i data-lucide="clock-4" style="width:16px;height:16px;"></i>Delay</button>
                <button class="btn bad" type="button"><i data-lucide="ban" style="width:16px;height:16px;"></i>Cancel</button>
                <button class="btn primary" type="button"><i data-lucide="check-check" style="width:16px;height:16px;"></i>Complete</button>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'quality_control'): ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Quality Control</h2>
              <div class="sub">Pre-delivery checklist and customer sign-off (QC pass does not release delivery).</div>
            </div>
            <span class="tag alt"><i data-lucide="shield-check" style="width:14px;height:14px;"></i>QC</span>
          </div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Generate QC checklist items based on job type. Record pass/fail notes.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">For brake service, create 12-step QC checklist.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Checklist: lever feel, cable tension, rotor true, pad bed-in, bolt torque check, road test, noise check, alignment, stopping distance, re-check after test, clean-up, sign-off.</div></div>
                <div class="line"><div class="prompt sys">SYS</div><div class="msg">QC pass ≠ delivery release. Payment confirmation gate applies.</div></div>
                <div class="casting">AI is composing… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. QC for JC-2199: mark pending items + notes..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn good" type="button"><i data-lucide="check" style="width:16px;height:16px;"></i>Pass</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>QC Queue</h2>
                  <div class="sub">Checklist completion and state (demo).</div>
                </div>
                <span class="tag"><i data-lucide="list-checks" style="width:14px;height:14px;"></i>QUEUE</span>
              </div>

              <div class="list">
                <?php foreach($qcQueue as $q): ?>
                  <?php $st = strtolower($q['state']); $pill = ($st==='pass')?'pass':(($st==='hold')?'hold':'pending'); ?>
                  <div class="row">
                    <div>
                      <b><?= h($q['jc']) ?> • <?= h($q['customer']) ?></b>
                      <small>checklist: <?= h($q['checklist']) ?> • <?= h($q['note']) ?></small>
                    </div>
                    <span class="pill <?= h($pill) ?>"><?= h($q['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="divider"></div>

              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn" type="button"><i data-lucide="clipboard-check" style="width:16px;height:16px;"></i>Open Checklist</button>
                <button class="btn warn" type="button"><i data-lucide="user-check" style="width:16px;height:16px;"></i>Customer Sign-off</button>
              </div>
            </section>
          </div>
        </section>

      <?php else: ?>
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Reports</h2>
              <div class="sub">Job completion rates, common issues, and turnaround time (demo).</div>
            </div>
            <span class="tag alt"><i data-lucide="bar-chart-3" style="width:14px;height:14px;"></i>STATS</span>
          </div>

          <div class="kpiGrid" style="margin-top:12px;">
            <?php foreach($reports as $r): ?>
              <?php
                $t = strtolower($r['tag']);
                $cls = ($t==='win') ? 'win' : (($t==='fast') ? 'fast' : (($t==='due') ? 'due' : 'live'));
              ?>
              <div class="kpi">
                <b><?= h($r['value']) ?></b>
                <span><?= h($r['label']) ?></span>
                <span class="tinyTag <?= h($cls) ?>"><?= h($r['tag']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="divider"></div>

          <div class="grid">
            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>AI Window</h2>
                  <div class="sub">Ask AI to summarize delays, recommend workflow fixes, and suggest QC focus points.</div>
                </div>
                <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>AI</span>
              </div>

              <div class="terminal">
                <div class="line"><div class="prompt rep">REP</div><div class="msg">Summarize top delay causes and how to reduce them this week.</div></div>
                <div class="line"><div class="prompt ai">AI</div><div class="msg">Main delay cause: parts stock-outs. Actions: daily low-stock review, pre-build common kits (pads/cables), fast-track PR approvals for blockers, add job pre-check before bay assignment.</div></div>
                <div class="casting">AI is analyzing… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
              </div>

              <div class="inputrow">
                <input class="input" placeholder="e.g. Create weekly plan: parts risk list + QC targets..." />
                <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
                <button class="btn" type="button"><i data-lucide="download" style="width:16px;height:16px;"></i>Export</button>
              </div>
            </section>

            <section class="pxcard">
              <div class="cardhead">
                <div>
                  <h2>Role Permissions</h2>
                  <div class="sub">Workshop Supervisor access boundaries.</div>
                </div>
                <span class="tag"><i data-lucide="shield" style="width:14px;height:14px;"></i>ACCESS</span>
              </div>

              <div class="permBox">
                <h3>✅ CAN DO</h3>
                <ul class="permList">
                  <?php foreach($permissions_can as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                </ul>
              </div>

              <div class="permBox">
                <h3>❌ CANNOT DO</h3>
                <ul class="permList">
                  <?php foreach($permissions_cannot as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                </ul>
              </div>
            </section>
          </div>
        </section>
      <?php endif; ?>

    </main>
  </div>

  <!-- AI CONSOLE MODAL -->
  <div class="modal" id="aiModal" aria-hidden="true">
    <div class="backdrop" id="aiBackdrop"></div>
    <div class="sheet">
      <section class="pxcard glow">
        <div class="cardhead" style="margin-bottom:0;">
          <div>
            <h2>AI Console</h2>
            <div class="sub">Draft job progress notes, QC checklists, parts requests, and technical specs. (UI demo)</div>
          </div>
          <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn" id="aiClose" type="button"><i data-lucide="x" style="width:16px;height:16px;"></i>Close</button>
            <button class="btn good" type="button"><i data-lucide="check" style="width:16px;height:16px;"></i>Use Draft</button>
          </div>
        </div>

        <div class="divider"></div>

        <div class="terminal">
          <div class="line"><div class="prompt rep">REP</div><div class="msg">Create QC checklist for JC-2199 and list missing items.</div></div>
          <div class="line"><div class="prompt ai">AI</div><div class="msg">QC list generated. Missing: road test, bolt re-check, brake pull test.</div></div>
          <div class="line"><div class="prompt sys">SYS</div><div class="msg">Guardrails: no pricing, no invoices/quotes, no purchase approval, no delivery release without payment confirmation.</div></div>
          <div class="casting">AI is ready… <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span></div>
        </div>

        <div class="inputrow">
          <input class="input" placeholder="Ask the AI to draft something..." />
          <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
          <button class="btn" type="button"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i>Suggest</button>
        </div>
      </section>
    </div>
  </div>

  <script>
    if (window.lucide) lucide.createIcons();

    const aiModal = document.getElementById('aiModal');
    const openAi = document.getElementById('openAi');
    const openAi2 = document.getElementById('openAi2');
    const aiClose = document.getElementById('aiClose');
    const aiBackdrop = document.getElementById('aiBackdrop');

    function openModal(){ aiModal.classList.add('open'); aiModal.setAttribute('aria-hidden','false'); }
    function closeModal(){ aiModal.classList.remove('open'); aiModal.setAttribute('aria-hidden','true'); }

    openAi?.addEventListener('click', openModal);
    openAi2?.addEventListener('click', openModal);
    aiClose?.addEventListener('click', closeModal);
    aiBackdrop?.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e)=>{ if(e.key === 'Escape') closeModal(); });

    const currentPage = <?= json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function appendTerminalLine(terminal, role, text) {
      if (!terminal) return null;
      const line = document.createElement('div');
      line.className = 'line';

      const prompt = document.createElement('div');
      prompt.className = `prompt ${role}`;
      prompt.textContent = role === 'rep' ? 'REP' : (role === 'ai' ? 'AI' : 'SYS');

      const msg = document.createElement('div');
      msg.className = 'msg';
      msg.textContent = text;

      line.append(prompt, msg);
      const casting = terminal.querySelector('.casting');
      if (casting) terminal.insertBefore(line, casting);
      else terminal.appendChild(line);

      terminal.scrollTop = terminal.scrollHeight;
      return line;
    }

    async function sendToAi(row) {
      const input = row.querySelector('.input');
      const sendBtn = row.querySelector('.btn.primary');
      if (!input || !sendBtn) return;

      const message = input.value.trim();
      if (!message) return;

      const panel = row.closest('.pxcard');
      const terminal = panel ? panel.querySelector('.terminal') : null;
      if (!terminal) return;

      appendTerminalLine(terminal, 'rep', message);
      input.value = '';

      const pendingLine = appendTerminalLine(terminal, 'ai', 'Thinking...');
      const pendingMsg = pendingLine ? pendingLine.querySelector('.msg') : null;

      sendBtn.disabled = true;
      input.disabled = true;

      try {
        const res = await fetch(window.location.pathname + '?ai=chat', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message, page: currentPage }),
        });

        let data = null;
        try { data = await res.json(); } catch (_) {}

        if (!res.ok || !data || !data.ok) {
          const errText = (data && data.error) ? data.error : `Request failed (${res.status})`;
          if (pendingLine) {
            pendingLine.querySelector('.prompt')?.classList.remove('ai');
            pendingLine.querySelector('.prompt')?.classList.add('sys');
          }
          if (pendingMsg) pendingMsg.textContent = `AI unavailable: ${errText}`;
          return;
        }

        if (pendingMsg) pendingMsg.textContent = data.reply || 'No response text received.';
      } catch (err) {
        if (pendingLine) {
          pendingLine.querySelector('.prompt')?.classList.remove('ai');
          pendingLine.querySelector('.prompt')?.classList.add('sys');
        }
        if (pendingMsg) pendingMsg.textContent = 'AI unavailable: Network error.';
      } finally {
        sendBtn.disabled = false;
        input.disabled = false;
        input.focus();
      }
    }

    document.querySelectorAll('.inputrow').forEach((row) => {
      const input = row.querySelector('.input');
      const sendBtn = row.querySelector('.btn.primary');
      if (!input || !sendBtn) return;

      sendBtn.addEventListener('click', () => sendToAi(row));
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          sendToAi(row);
        }
      });
    });
  </script>
</body>
</html>