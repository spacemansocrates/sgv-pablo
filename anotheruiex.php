<?php
// workshop_supervisor_app.php — Workshop Supervisor UI (ALL-IN-ONE, STATIC DEMO)
// DESIGN: Holy Grail Dashboard (80px nav | fluid main | 350px AI panel) + soft cards + Inter typography.
// Router: ?p=home/job_queue/technical_specs/parts_request/inventory_check/job_progress/quality_control/reports
// Includes: Persistent AI Assistant panel (right), demo bento cards (center), icon-only global nav (left).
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
  if ($json === false) return ['ok' => false, 'status' => 0, 'body' => '', 'error' => 'Failed to encode request payload'];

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
    return ['ok' => $body !== false && $status >= 200 && $status < 300, 'status' => $status, 'body' => is_string($body) ? $body : '', 'error' => $err ?: ''];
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
    if (preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m)) { $status = (int)$m[1]; break; }
  }
  return ['ok' => $body !== false && $status >= 200 && $status < 300, 'status' => $status, 'body' => is_string($body) ? $body : '', 'error' => $body === false ? 'HTTP request failed' : ''];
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
    return ['ok' => $body !== false && $status >= 200 && $status < 300, 'status' => $status, 'body' => is_string($body) ? $body : '', 'error' => $err ?: ''];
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
    if (preg_match('/HTTP\/\S+\s+(\d{3})/', $line, $m)) { $status = (int)$m[1]; break; }
  }
  return ['ok' => $body !== false && $status >= 200 && $status < 300, 'status' => $status, 'body' => is_string($body) ? $body : '', 'error' => $body === false ? 'HTTP request failed' : ''];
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
    "- Inventory is read-only for supervisor.\n" .
    "Be brief, practical, and workshop-oriented.\n" .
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
      'maxOutputTokens' => 280,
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
    if ($res['body'] === '') { $lastError = $res['error'] ?: ('Request failed (HTTP ' . (int)$res['status'] . ')'); continue; }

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
  'user' => 'Paul • Workshop Supervisor',
  'status' => 'Bays active',
];

$nav = [
  'home'            => ['label' => 'Home',             'icon' => 'home'],
  'job_queue'       => ['label' => 'Jobs',             'icon' => 'clipboard-list'],
  'technical_specs' => ['label' => 'Specs',            'icon' => 'wrench'],
  'parts_request'   => ['label' => 'Parts',            'icon' => 'package-plus'],
  'inventory_check' => ['label' => 'Stock',            'icon' => 'boxes'],
  'job_progress'    => ['label' => 'Progress',         'icon' => 'activity'],
  'quality_control' => ['label' => 'QC',               'icon' => 'shield-check'],
  'reports'         => ['label' => 'Reports',          'icon' => 'bar-chart-3'],
];

$pageTitle = $nav[$p]['label'] ?? 'Workshop Supervisor';

/* ----------------------------
   Static demo data
---------------------------- */
$kpis = [
  ['label' => "Active Jobs",      'value' => 9,  'tone' => 'good'],
  ['label' => "Waiting on Parts", 'value' => 3,  'tone' => 'warn'],
  ['label' => "QC Pending",       'value' => 4,  'tone' => 'info'],
  ['label' => "Delayed Jobs",     'value' => 2,  'tone' => 'bad'],
];

$inventoryAlerts = [
  ['item' => 'Brake Pads (Std)', 'level' => 'LOW', 'pct' => 22, 'note' => 'Affects JC-2201, JC-2204'],
  ['item' => 'Throttle Cable',   'level' => 'OUT', 'pct' => 0,  'note' => 'Affects JC-2196'],
  ['item' => 'Rear Tire 16"',    'level' => 'LOW', 'pct' => 18, 'note' => 'Affects JC-2203'],
];

$jobQueue = [
  ['jc'=>'JC-2201','customer'=>'Chikondi','issue'=>'Brake squeal + weak grip','status'=>'pending','bay'=>'B2','eta'=>'Today','blocker'=>'parts_check','progress'=>10],
  ['jc'=>'JC-2199','customer'=>'ABC Inc','issue'=>'Service check','status'=>'in_progress','bay'=>'B1','eta'=>'Today','blocker'=>'—','progress'=>65],
  ['jc'=>'JC-2196','customer'=>'Kabaza #07','issue'=>'Range drop','status'=>'delayed','bay'=>'B3','eta'=>'Tomorrow','blocker'=>'throttle_cable','progress'=>45],
  ['jc'=>'JC-2200','customer'=>'Mzuzu Bikes','issue'=>'Controller overheating','status'=>'pending','bay'=>'B4','eta'=>'Tomorrow','blocker'=>'diagnostics','progress'=>0],
  ['jc'=>'JC-2192','customer'=>'MTC Ltd','issue'=>'Brake cable set','status'=>'completed','bay'=>'B2','eta'=>'—','blocker'=>'—','progress'=>100],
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
  ['jc'=>'JC-2192','customer'=>'MTC Ltd','checklist'=>'12/12','state'=>'pass','note'=>'QC passed. Handoff gated by payment confirmation.'],
  ['jc'=>'JC-2199','customer'=>'ABC Inc','checklist'=>'9/12','state'=>'pending','note'=>'Road test + brake pull to finish'],
  ['jc'=>'JC-2200','customer'=>'Mzuzu Bikes','checklist'=>'0/12','state'=>'hold','note'=>'Awaiting diagnostics before QC'],
];

$reports = [
  ['label'=>'Completion Rate (7d)','value'=>83,'tone'=>'good'],
  ['label'=>'Avg Turnaround (days)','value'=>4.6,'tone'=>'info'],
  ['label'=>'Delays due to Parts (%)','value'=>38,'tone'=>'warn'],
  ['label'=>'Rework Rate (%)','value'=>7,'tone'=>'bad'],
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

$aiSeed = [
  ['role'=>'system','text'=>'Guardrails: no pricing, no invoices/quotes, no purchase approvals, no delivery release without payment confirmation. Inventory is read-only for supervisor.'],
  ['role'=>'assistant','text'=>'Ready. Tell me the job card number and what you want to update (status, note, QC, parts request, time log).'],
];

$aiSuggestionsByPage = [
  'home' => [
    'Summarize today’s blockers and what to do first.',
    'List jobs at risk of delay and why.',
    'Draft a parts escalation note for stores.',
  ],
  'job_queue' => [
    'Mark JC-2196 delayed; add reason + ETA.',
    'Draft a status note for JC-2199 (road test pending).',
    'Prioritize the queue for today’s bays.',
  ],
  'technical_specs' => [
    'Turn symptoms into a diagnosis + test checklist.',
    'Draft repair steps + QC checks for a brake job.',
    'Write a clean technician note from messy text.',
  ],
  'parts_request' => [
    'Make a materials list for JC-2201.',
    'Request additional parts for JC-2196.',
    'Suggest consumables for controller overheating.',
  ],
  'inventory_check' => [
    'Which parts are blocking jobs right now?',
    'Suggest safe temporary workarounds (no hacks).',
    'Create a low-stock watchlist for this week.',
  ],
  'job_progress' => [
    'Create a progress note from: “aligned brakes; 2h10m”.',
    'Propose next steps for an in-progress service job.',
    'Draft a delay note that’s customer-friendly.',
  ],
  'quality_control' => [
    'Create a 12-step QC checklist for brake service.',
    'Summarize what’s missing for JC-2199 QC.',
    'Write a QC pass note (with payment gate reminder).',
  ],
  'reports' => [
    'Summarize top delay causes and fixes.',
    'Suggest a weekly improvement plan.',
    'List common failures and prevention checks.',
  ],
];

$todayLabel = date('l, j M Y');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= h($app['name']) ?> — Workshop Supervisor</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>

  <style>
    :root{
      --bg: #F4F5F7;
      --card: #FFFFFF;
      --text: #111827;
      --muted: #6B7280;
      --line: #E5E7EB;
      --soft: rgba(17,24,39,0.04);
      --shadow: 0px 4px 20px rgba(0,0,0,0.03), 0px 1px 4px rgba(0,0,0,0.02);

      --radius: 24px;
      --radius-sm: 18px;

      --good-bg: rgba(16,185,129,0.14);
      --good-tx: #065F46;

      --warn-bg: rgba(245,158,11,0.16);
      --warn-tx: #92400E;

      --bad-bg: rgba(239,68,68,0.12);
      --bad-tx: #991B1B;

      --info-bg: rgba(99,102,241,0.12);
      --info-tx: #3730A3;

      --nav-w: 80px;
      --ai-w: 350px;

      --gap: 18px;
      --pad: 22px;
    }

    *{ box-sizing:border-box; }
    html,body{ height:100%; }
    body{
      margin:0;
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: var(--text);
      background: var(--bg);
    }

    /* Holy Grail layout */
    .shell{
      height: 100vh;
      display: grid;
      grid-template-columns: var(--nav-w) 1fr var(--ai-w);
      gap: var(--gap);
      padding: var(--gap);
    }

    /* Left nav */
    .nav{
      background: var(--card);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 14px 10px;
      display:flex;
      flex-direction:column;
      align-items:center;
      gap: 10px;
      position: sticky;
      top: var(--gap);
      height: calc(100vh - (var(--gap) * 2));
    }
    .brandDot{
      width: 44px; height: 44px;
      border-radius: 16px;
      background: radial-gradient(circle at 30% 30%, rgba(99,102,241,.35), rgba(99,102,241,.08));
      display:grid; place-items:center;
      border: 1px solid var(--line);
    }
    .brandDot img{ width: 26px; height: 26px; object-fit:contain; }
    .navSep{ width: 100%; height: 1px; background: var(--line); margin: 6px 0; }

    .navIcon{
      width: 54px; height: 54px;
      border-radius: 18px;
      display:grid;
      place-items:center;
      color: var(--muted);
      text-decoration:none;
      border: 1px solid transparent;
      transition: transform .08s ease, background .12s ease, color .12s ease;
    }
    .navIcon:hover{ background: var(--soft); transform: translateY(-1px); color: var(--text); }
    .navIcon.active{
      background: rgba(99,102,241,0.10);
      color: #3730A3;
      border-color: rgba(99,102,241,0.18);
    }
    .navIcon i{ width: 22px; height: 22px; }

    /* Center main */
    .main{
      min-width: 0;
      display:flex;
      flex-direction:column;
      gap: var(--gap);
    }

    .topbar{
      display:flex;
      align-items:flex-end;
      justify-content:space-between;
      gap: 14px;
    }
    .hello h1{
      margin:0;
      font-size: 1.55rem;
      font-weight: 700;
      letter-spacing: -0.02em;
    }
    .hello p{
      margin:6px 0 0;
      color: var(--muted);
      font-size: 0.9rem;
    }

    .who{
      display:flex;
      gap: 10px;
      align-items:center;
      color: var(--muted);
      font-size: 0.88rem;
    }
    .who .pill{
      display:inline-flex;
      align-items:center;
      gap: 8px;
      padding: 8px 12px;
      border-radius: 9999px;
      background: #fff;
      border: 1px solid var(--line);
      box-shadow: 0 1px 2px rgba(0,0,0,0.02);
      color: var(--text);
      font-weight: 600;
    }
    .who .pill i{ width: 16px; height: 16px; color: var(--muted); }

    /* Card */
    .card{
      background: var(--card);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: var(--pad);
      border: 1px solid rgba(17,24,39,0.04);
      min-width:0;
    }
    .cardHead{
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap: 14px;
      margin-bottom: 14px;
    }
    .cardTitle{
      margin:0;
      font-size: 1.02rem;
      font-weight: 700;
      letter-spacing: -0.01em;
    }
    .cardSub{
      margin:6px 0 0;
      color: var(--muted);
      font-size: 0.9rem;
      line-height: 1.4;
    }

    .badge{
      display:inline-flex;
      align-items:center;
      gap: 8px;
      border-radius: 9999px;
      padding: 6px 12px;
      font-size: 0.75rem;
      font-weight: 600;
      border: 1px solid rgba(17,24,39,0.06);
      white-space:nowrap;
    }
    .badge.good{ background: var(--good-bg); color: var(--good-tx); }
    .badge.warn{ background: var(--warn-bg); color: var(--warn-tx); }
    .badge.bad{  background: var(--bad-bg);  color: var(--bad-tx); }
    .badge.info{ background: var(--info-bg); color: var(--info-tx); }
    .badge i{ width: 14px; height: 14px; }

    /* Bento grids */
    .grid2{
      display:grid;
      grid-template-columns: 1fr 1fr;
      gap: var(--gap);
    }
    .grid3{
      display:grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
    }
    @media (max-width: 1200px){
      .shell{ grid-template-columns: var(--nav-w) 1fr; }
      .ai{ display:none; }
    }
    @media (max-width: 860px){
      .shell{ grid-template-columns: 1fr; }
      .nav{ position:relative; height:auto; flex-direction:row; justify-content:space-between; padding: 12px; }
      .navSep{ display:none; }
      .navIcon{ width: 48px; height: 48px; border-radius: 16px; }
      .topbar{ flex-direction:column; align-items:flex-start; }
      .grid2{ grid-template-columns: 1fr; }
      .grid3{ grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 520px){
      .grid3{ grid-template-columns: 1fr; }
    }

    /* KPI mini cards */
    .kpi{
      padding: 16px;
      border-radius: 20px;
      border: 1px solid rgba(17,24,39,0.06);
      background: linear-gradient(180deg, rgba(17,24,39,0.015), rgba(17,24,39,0.00));
      min-width:0;
    }
    .kpiVal{
      font-size: 1.35rem;
      font-weight: 800;
      letter-spacing:-0.02em;
      margin:0;
    }
    .kpiLab{
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 0.88rem;
    }
    .kpiTop{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 10px;
    }

    /* Lists */
    .list{
      display:flex;
      flex-direction:column;
      gap: 10px;
    }
    .item{
      display:flex;
      gap: 12px;
      align-items:flex-start;
      justify-content:space-between;
      padding: 12px 14px;
      border-radius: 18px;
      border: 1px solid var(--line);
      background: #fff;
      min-width:0;
    }
    .itemMain{ min-width:0; }
    .itemMain b{
      display:block;
      font-size: 0.95rem;
      font-weight: 700;
      letter-spacing:-0.01em;
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }
    .itemMain small{
      display:block;
      margin-top: 5px;
      color: var(--muted);
      font-size: 0.86rem;
      line-height: 1.35;
    }

    .pillTag{
      display:inline-flex;
      align-items:center;
      gap: 8px;
      border-radius: 9999px;
      padding: 6px 12px;
      font-size: 0.75rem;
      font-weight: 600;
      border: 1px solid rgba(17,24,39,0.06);
      background: rgba(17,24,39,0.02);
      white-space:nowrap;
    }
    .pillTag.good{ background: var(--good-bg); color: var(--good-tx); border-color: rgba(16,185,129,0.18); }
    .pillTag.warn{ background: var(--warn-bg); color: var(--warn-tx); border-color: rgba(245,158,11,0.20); }
    .pillTag.bad{  background: var(--bad-bg);  color: var(--bad-tx);  border-color: rgba(239,68,68,0.18); }
    .pillTag.info{ background: var(--info-bg); color: var(--info-tx); border-color: rgba(99,102,241,0.18); }

    /* Progress bar */
    .barTrack{
      height: 6px;
      background: #E5E7EB;
      border-radius: 9999px;
      overflow:hidden;
      margin-top: 10px;
    }
    .barFill{
      height: 100%;
      border-radius: 9999px;
      background: #FBBF24;
      width: 50%;
    }
    .barMeta{
      display:flex;
      justify-content:space-between;
      gap: 10px;
      margin-top: 8px;
      color: var(--muted);
      font-size: 0.82rem;
    }

    /* Buttons */
    .btn{
      appearance:none;
      border: 1px solid rgba(17,24,39,0.10);
      background:#fff;
      color: var(--text);
      border-radius: 9999px;
      padding: 10px 14px;
      font-weight: 600;
      font-size: 0.9rem;
      cursor:pointer;
      display:inline-flex;
      align-items:center;
      gap: 10px;
      box-shadow: 0 1px 2px rgba(0,0,0,0.02);
      transition: transform .08s ease, background .12s ease;
    }
    .btn:hover{ background: rgba(17,24,39,0.02); transform: translateY(-1px); }
    .btn:active{ transform: translateY(0px); }
    .btn.primary{
      background: #111827;
      color:#fff;
      border-color: rgba(17,24,39,0.10);
    }
    .btn.primary:hover{ background: #0B1220; }
    .btn.ghost{
      background: transparent;
      border-color: transparent;
      color: var(--muted);
      box-shadow:none;
      padding: 10px 12px;
    }
    .btn.ghost:hover{ background: rgba(17,24,39,0.03); color: var(--text); }
    .btn i{ width: 18px; height: 18px; }

    /* Right AI panel */
    .ai{
      background: var(--card);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      padding: 14px;
      display:flex;
      flex-direction:column;
      min-width:0;
      height: calc(100vh - (var(--gap) * 2));
      position: sticky;
      top: var(--gap);
      border: 1px solid rgba(17,24,39,0.04);
    }
    .aiTop{
      padding: 10px 10px 12px;
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap: 10px;
      border-bottom: 1px solid var(--line);
    }
    .aiTop h3{
      margin:0;
      font-size: 1rem;
      font-weight: 700;
      letter-spacing:-0.01em;
    }
    .aiTop p{
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 0.86rem;
      line-height: 1.35;
    }

    .aiChat{
      flex:1;
      overflow:auto;
      padding: 12px 10px;
      display:flex;
      flex-direction:column;
      gap: 10px;
    }
    .bubble{
      max-width: 92%;
      border-radius: 18px;
      padding: 10px 12px;
      font-size: 0.9rem;
      line-height: 1.35;
      border: 1px solid rgba(17,24,39,0.06);
      background: rgba(17,24,39,0.02);
      color: var(--text);
      white-space: pre-wrap;
      word-break: break-word;
    }
    .bubble.me{ margin-left:auto; background: rgba(99,102,241,0.10); border-color: rgba(99,102,241,0.18); }
    .bubble.sys{ background: rgba(17,24,39,0.02); border-style:dashed; color: var(--muted); }

    .aiSuggestWrap{
      padding: 8px 10px 10px;
      border-top: 1px solid var(--line);
    }
    .aiSuggestRow{
      display:flex;
      gap: 8px;
      overflow-x:auto;
      padding-bottom: 6px;
    }
    .chipBtn{
      flex: 0 0 auto;
      border-radius: 9999px;
      padding: 8px 12px;
      border: 1px solid rgba(17,24,39,0.10);
      background: #fff;
      font-weight: 600;
      font-size: 0.82rem;
      color: var(--text);
      cursor:pointer;
      transition: background .12s ease, transform .08s ease;
      white-space:nowrap;
    }
    .chipBtn:hover{ background: rgba(17,24,39,0.02); transform: translateY(-1px); }

    .aiInputRow{
      display:flex;
      gap: 10px;
      align-items:center;
      padding: 10px;
      border-top: 1px solid var(--line);
    }
    .aiInput{
      flex:1;
      border-radius: 9999px;
      border: 1px solid rgba(17,24,39,0.10);
      padding: 12px 14px;
      font-size: 0.92rem;
      outline:none;
      background:#fff;
    }
    .aiInput:focus{ border-color: rgba(99,102,241,0.35); box-shadow: 0 0 0 4px rgba(99,102,241,0.12); }
    .sendBtn{
      border-radius: 9999px;
      padding: 12px 14px;
      border: 1px solid rgba(17,24,39,0.10);
      background: #111827;
      color:#fff;
      cursor:pointer;
      font-weight: 700;
      display:inline-flex;
      align-items:center;
      gap: 10px;
      transition: transform .08s ease, background .12s ease;
      white-space:nowrap;
    }
    .sendBtn:hover{ background:#0B1220; transform: translateY(-1px); }
    .sendBtn:active{ transform: translateY(0px); }
    .sendBtn i{ width: 18px; height: 18px; }

    /* tiny calendar (demo) */
    .cal{
      display:grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 8px;
      margin-top: 10px;
    }
    .day{
      height: 42px;
      border-radius: 14px;
      border: 1px solid var(--line);
      display:grid;
      place-items:center;
      position:relative;
      font-weight: 600;
      color: var(--muted);
      background:#fff;
    }
    .day.on{
      color: var(--text);
      background: rgba(99,102,241,0.08);
      border-color: rgba(99,102,241,0.18);
    }
    .day.dot::after{
      content:"";
      position:absolute;
      bottom: 7px;
      width: 6px; height: 6px;
      border-radius: 9999px;
      background: #FBBF24;
    }
  </style>
</head>

<body>
  <div class="shell">

    <!-- LEFT NAV (80px) -->
    <aside class="nav" aria-label="Global navigation">
      <div class="brandDot" title="<?= h($app['name']) ?>">
        <img src="logo.png" alt="">
      </div>

      <div class="navSep"></div>

      <?php foreach($nav as $key => $item): ?>
        <a class="navIcon <?= $p === $key ? 'active' : '' ?>" href="?p=<?= h($key) ?>" title="<?= h($item['label']) ?>">
          <i data-lucide="<?= h($item['icon']) ?>"></i>
        </a>
      <?php endforeach; ?>

      <div style="flex:1"></div>

      <a class="navIcon" href="?p=<?= h($p) ?>" title="Refresh (demo)">
        <i data-lucide="rotate-cw"></i>
      </a>
    </aside>

    <!-- CENTER MAIN (fluid) -->
    <main class="main" aria-label="Main content">

      <header class="topbar">
        <div class="hello">
          <h1><?= h($pageTitle) ?></h1>
          <p><?= h($todayLabel) ?> • Workshop execution, QC, parts blockers, and time logs</p>
        </div>
        <div class="who">
          <span class="pill"><i data-lucide="badge-check"></i><?= h($app['user']) ?></span>
          <span class="pill"><i data-lucide="activity"></i><?= h($app['status']) ?></span>
        </div>
      </header>

      <?php if ($p === 'home'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Overview</div>
              <div class="cardSub">Active jobs, parts blockers, QC pending, and quick health checks.</div>
            </div>
            <span class="badge info"><i data-lucide="sparkles"></i>Supervisor</span>
          </div>

          <div class="grid3">
            <?php foreach($kpis as $k): ?>
              <?php $tone = $k['tone']; ?>
              <div class="kpi">
                <div class="kpiTop">
                  <p class="kpiVal"><?= h((string)$k['value']) ?></p>
                  <span class="badge <?= h($tone) ?>">
                    <i data-lucide="<?= $tone==='good'?'check-circle':($tone==='warn'?'triangle-alert':($tone==='bad'?'x-circle':'info')) ?>"></i>
                    <?= h(strtoupper($tone)) ?>
                  </span>
                </div>
                <p class="kpiLab"><?= h($k['label']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="grid2">
          <section class="card">
            <div class="cardHead">
              <div>
                <div class="cardTitle">Job Queue Snapshot</div>
                <div class="cardSub">Bays, blockers, ETA, and a simple progress bar.</div>
              </div>
              <span class="badge info"><i data-lucide="clipboard-list"></i>Queue</span>
            </div>

            <div class="list">
              <?php foreach(array_slice($jobQueue, 0, 4) as $j): ?>
                <?php
                  $st = $j['status'];
                  $tone = $st === 'completed' ? 'good' : ($st === 'delayed' ? 'bad' : ($st === 'in_progress' ? 'warn' : 'info'));
                ?>
                <div class="item">
                  <div class="itemMain">
                    <b><?= h($j['jc']) ?> • <?= h($j['customer']) ?></b>
                    <small><?= h($j['issue']) ?> • bay <?= h($j['bay']) ?> • ETA: <?= h($j['eta']) ?> • blocker: <?= h($j['blocker']) ?></small>
                    <div class="barTrack" aria-hidden="true"><div class="barFill" style="width: <?= (int)$j['progress'] ?>%;"></div></div>
                    <div class="barMeta">
                      <span><?= h((string)$j['progress']) ?>% done</span>
                      <span>status: <?= h(str_replace('_',' ', $st)) ?></span>
                    </div>
                  </div>
                  <span class="pillTag <?= h($tone) ?>"><?= h(str_replace('_',' ', $st)) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <section class="card">
            <div class="cardHead">
              <div>
                <div class="cardTitle">Inventory Alerts</div>
                <div class="cardSub">Read-only visibility of stock risk (progress bar = availability).</div>
              </div>
              <span class="badge warn"><i data-lucide="triangle-alert"></i>Alerts</span>
            </div>

            <div class="list">
              <?php foreach($inventoryAlerts as $a): ?>
                <?php $tone = strtolower($a['level']) === 'out' ? 'bad' : 'warn'; ?>
                <div class="item">
                  <div class="itemMain">
                    <b><?= h($a['item']) ?></b>
                    <small><?= h($a['note']) ?></small>
                    <div class="barTrack" aria-hidden="true"><div class="barFill" style="width: <?= (int)$a['pct'] ?>%;"></div></div>
                    <div class="barMeta">
                      <span><?= h((string)$a['pct']) ?>% available</span>
                      <span><?= h($a['level']) ?></span>
                    </div>
                  </div>
                  <span class="pillTag <?= h($tone) ?>"><?= h($a['level']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        </section>

        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">This Month (demo calendar)</div>
              <div class="cardSub">CSS Grid calendar example with event dots.</div>
            </div>
            <span class="badge info"><i data-lucide="calendar"></i>Calendar</span>
          </div>
          <div class="cal" aria-label="calendar demo">
            <?php
              // minimal static grid (28 days)
              $eventDays = [3, 7, 12, 16, 23];
              for ($d=1;$d<=28;$d++):
                $isOn = in_array($d, [date('j')], true);
                $hasDot = in_array($d, $eventDays, true);
                $cls = 'day' . ($isOn ? ' on' : '') . ($hasDot ? ' dot' : '');
            ?>
              <div class="<?= h($cls) ?>"><?= h((string)$d) ?></div>
            <?php endfor; ?>
          </div>
        </section>

      <?php elseif ($p === 'job_queue'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Job Queue</div>
              <div class="cardSub">All jobs grouped by status (demo). Use the AI panel to draft clean status notes.</div>
            </div>
            <span class="badge info"><i data-lucide="clipboard-list"></i>Jobs</span>
          </div>

          <div class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Today’s Priorities</div>
                  <div class="cardSub">Quick actions (UI only).</div>
                </div>
                <span class="badge warn"><i data-lucide="zap"></i>Actions</span>
              </div>
              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn primary" type="button"><i data-lucide="play"></i>Start Job</button>
                <button class="btn" type="button"><i data-lucide="clock-3"></i>Mark Delayed</button>
                <button class="btn" type="button"><i data-lucide="ban"></i>Cancel</button>
                <button class="btn" type="button"><i data-lucide="check-check"></i>Complete</button>
              </div>
              <div style="margin-top:14px; color:var(--muted); font-size:.9rem; line-height:1.4;">
                Tip: keep blockers short and specific (e.g., “waiting: throttle cable”).
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Queue List</div>
                  <div class="cardSub">Bays • ETA • blocker • progress bar.</div>
                </div>
                <span class="badge info"><i data-lucide="list"></i>List</span>
              </div>

              <div class="list">
                <?php foreach($jobQueue as $j): ?>
                  <?php
                    $st = $j['status'];
                    $tone = $st === 'completed' ? 'good' : ($st === 'delayed' ? 'bad' : ($st === 'in_progress' ? 'warn' : 'info'));
                  ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($j['jc']) ?> • <?= h($j['customer']) ?></b>
                      <small><?= h($j['issue']) ?> • bay <?= h($j['bay']) ?> • ETA: <?= h($j['eta']) ?> • blocker: <?= h($j['blocker']) ?></small>
                      <div class="barTrack" aria-hidden="true"><div class="barFill" style="width: <?= (int)$j['progress'] ?>%;"></div></div>
                      <div class="barMeta"><span><?= h((string)$j['progress']) ?>%</span><span><?= h(str_replace('_',' ', $st)) ?></span></div>
                    </div>
                    <span class="pillTag <?= h($tone) ?>"><?= h(str_replace('_',' ', $st)) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'technical_specs'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Technical Specifications</div>
              <div class="cardSub">Diagnostics, tests, repair steps, and technician notes (demo).</div>
            </div>
            <span class="badge info"><i data-lucide="wrench"></i>Specs</span>
          </div>

          <div class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Specs Library</div>
                  <div class="cardSub">Use AI to convert symptoms → structured checklist.</div>
                </div>
                <span class="badge info"><i data-lucide="file-text"></i>Docs</span>
              </div>

              <div class="list">
                <?php foreach($specs as $s): ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($s['jc']) ?> • Diagnosis</b>
                      <small><?= h($s['diagnosis']) ?></small>
                      <small style="margin-top:8px;"><b style="font-weight:700;color:#111827;">Tests:</b> <?= h(implode(' • ', $s['tests'])) ?></small>
                      <small style="margin-top:6px;"><b style="font-weight:700;color:#111827;">Notes:</b> <?= h($s['notes']) ?></small>
                    </div>
                    <span class="pillTag info">open</span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Editing Panel (demo)</div>
                  <div class="cardSub">In real app: select job → edit specs → save.</div>
                </div>
                <span class="badge warn"><i data-lucide="edit-3"></i>Draft</span>
              </div>

              <div style="display:grid; gap:10px;">
                <div>
                  <div style="font-weight:700;">Job Card</div>
                  <div style="color:var(--muted); font-size:.9rem;">Select from list (not wired)</div>
                </div>
                <div style="display:grid; gap:8px;">
                  <input class="aiInput" value="JC-2201" aria-label="job card id" />
                  <input class="aiInput" value="Diagnosis (demo)" aria-label="diagnosis" />
                  <input class="aiInput" value="Tests (demo)" aria-label="tests" />
                  <input class="aiInput" value="Notes (demo)" aria-label="notes" />
                </div>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                  <button class="btn primary" type="button"><i data-lucide="save"></i>Save</button>
                  <button class="btn" type="button"><i data-lucide="clipboard"></i>Copy</button>
                  <button class="btn" type="button"><i data-lucide="sparkles"></i>Ask AI</button>
                </div>
                <div style="color:var(--muted); font-size:.9rem; line-height:1.4;">
                  Guardrail reminder: specs are operational only — no pricing or customer edits.
                </div>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'parts_request'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Parts Request</div>
              <div class="cardSub">Materials lists linked to jobs (demo). Supervisor can request, not approve/issue.</div>
            </div>
            <span class="badge warn"><i data-lucide="package-plus"></i>Parts</span>
          </div>

          <div class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Requests</div>
                  <div class="cardSub">Planned → requested → approved.</div>
                </div>
                <span class="badge info"><i data-lucide="route"></i>Track</span>
              </div>

              <div class="list">
                <?php foreach($partsRequests as $r): ?>
                  <?php
                    $st = strtolower($r['status']);
                    $tone = $st === 'approved' ? 'good' : ($st === 'requested' ? 'warn' : 'info');
                  ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($r['req']) ?> • <?= h($r['jc']) ?></b>
                      <small><?= h($r['items']) ?></small>
                      <small style="margin-top:6px;">priority: <?= h($r['priority']) ?> • note: <?= h($r['note']) ?></small>
                    </div>
                    <span class="pillTag <?= h($tone) ?>"><?= h($r['status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Create Request (demo)</div>
                  <div class="cardSub">In real app: link to job card, add items, submit to stores.</div>
                </div>
                <span class="badge warn"><i data-lucide="plus"></i>New</span>
              </div>

              <div style="display:grid; gap:10px;">
                <input class="aiInput" placeholder="Job card (e.g., JC-2201)" aria-label="job card" />
                <input class="aiInput" placeholder="Items (e.g., brake pads x2)" aria-label="items" />
                <input class="aiInput" placeholder="Priority (low/med/high)" aria-label="priority" />
                <input class="aiInput" placeholder="Note" aria-label="note" />
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                  <button class="btn primary" type="button"><i data-lucide="send"></i>Submit</button>
                  <button class="btn" type="button"><i data-lucide="sparkles"></i>Ask AI to build list</button>
                </div>
                <div style="color:var(--muted); font-size:.9rem; line-height:1.4;">
                  Approval + issuing happens in stores/inventory workflow.
                </div>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'inventory_check'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Inventory Check</div>
              <div class="cardSub">Read-only stock visibility for workshop supervisor.</div>
            </div>
            <span class="badge info"><i data-lucide="boxes"></i>Stock</span>
          </div>

          <section class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Stock List</div>
                  <div class="cardSub">Highlight low/out items (demo).</div>
                </div>
                <span class="badge info"><i data-lucide="list"></i>Read</span>
              </div>

              <div class="list">
                <?php foreach($inventory as $it): ?>
                  <?php
                    $st = strtolower($it['state']);
                    $tone = $st === 'ok' ? 'good' : ($st === 'low' ? 'warn' : 'bad');
                  ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($it['item']) ?> • <?= h($it['sku']) ?></b>
                      <small>on hand: <?= h((string)$it['on_hand']) ?> <?= h($it['uom']) ?></small>
                      <div class="barTrack" aria-hidden="true">
                        <?php
                          $pct = $st === 'ok' ? 78 : ($st === 'low' ? 22 : 0);
                        ?>
                        <div class="barFill" style="width: <?= (int)$pct ?>%;"></div>
                      </div>
                      <div class="barMeta"><span><?= h((string)$pct) ?>% availability</span><span>read-only</span></div>
                    </div>
                    <span class="pillTag <?= h($tone) ?>"><?= h($it['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Notes</div>
                  <div class="cardSub">In real app: “jobs blocked by part” and supplier ETA.</div>
                </div>
                <span class="badge warn"><i data-lucide="info"></i>Tips</span>
              </div>

              <div style="display:grid; gap:12px; color:var(--muted); font-size:.95rem; line-height:1.5;">
                <div><b style="color:#111827;">Rule:</b> supervisor can view, not issue.</div>
                <div><b style="color:#111827;">Best practice:</b> convert blockers into parts requests early to reduce bay idle time.</div>
                <div><b style="color:#111827;">Use AI panel:</b> ask for safe workarounds (no hacks).</div>
              </div>

              <div style="margin-top:14px;">
                <button class="btn" type="button"><i data-lucide="sparkles"></i>Ask AI about blockers</button>
              </div>
            </section>
          </section>
        </section>

      <?php elseif ($p === 'job_progress'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Job Progress</div>
              <div class="cardSub">Update status, add notes, log issues, track time spent (demo).</div>
            </div>
            <span class="badge info"><i data-lucide="activity"></i>Progress</span>
          </div>

          <div class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Latest Logs</div>
                  <div class="cardSub">Last update per job.</div>
                </div>
                <span class="badge info"><i data-lucide="scroll-text"></i>Logs</span>
              </div>

              <div class="list">
                <?php foreach($progressLogs as $l): ?>
                  <?php
                    $st = $l['status'];
                    $tone = $st === 'completed' ? 'good' : ($st === 'delayed' ? 'bad' : ($st === 'in_progress' ? 'warn' : 'info'));
                  ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($l['jc']) ?> • time: <?= h($l['time']) ?></b>
                      <small><?= h($l['last_note']) ?></small>
                      <small style="margin-top:6px;">flag: <?= h($l['flag']) ?></small>
                    </div>
                    <span class="pillTag <?= h($tone) ?>"><?= h(str_replace('_',' ', $st)) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Quick Update (demo)</div>
                  <div class="cardSub">In real app: choose job → set status → add note → log time.</div>
                </div>
                <span class="badge warn"><i data-lucide="edit-3"></i>Update</span>
              </div>

              <div style="display:grid; gap:10px;">
                <input class="aiInput" placeholder="Job card (e.g., JC-2199)" aria-label="job card" />
                <input class="aiInput" placeholder="Status (pending/in_progress/delayed/canceled/completed)" aria-label="status" />
                <input class="aiInput" placeholder="Time spent (e.g., 2h 10m)" aria-label="time" />
                <input class="aiInput" placeholder="Note" aria-label="note" />
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                  <button class="btn primary" type="button"><i data-lucide="save"></i>Save Update</button>
                  <button class="btn" type="button"><i data-lucide="sparkles"></i>Ask AI to format note</button>
                </div>
                <div style="color:var(--muted); font-size:.9rem; line-height:1.4;">
                  Tip: keep notes factual (what was checked, what failed, what’s next).
                </div>
              </div>
            </section>
          </div>
        </section>

      <?php elseif ($p === 'quality_control'): ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Quality Control</div>
              <div class="cardSub">Pre-delivery checklist and sign-off (QC pass ≠ delivery release).</div>
            </div>
            <span class="badge info"><i data-lucide="shield-check"></i>QC</span>
          </div>

          <div class="grid2">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">QC Queue</div>
                  <div class="cardSub">Checklist completion and state.</div>
                </div>
                <span class="badge info"><i data-lucide="list-checks"></i>Queue</span>
              </div>

              <div class="list">
                <?php foreach($qcQueue as $q): ?>
                  <?php
                    $st = strtolower($q['state']);
                    $tone = $st === 'pass' ? 'good' : ($st === 'hold' ? 'warn' : 'info');
                  ?>
                  <div class="item">
                    <div class="itemMain">
                      <b><?= h($q['jc']) ?> • <?= h($q['customer']) ?></b>
                      <small>checklist: <?= h($q['checklist']) ?> • <?= h($q['note']) ?></small>
                      <div class="barTrack" aria-hidden="true">
                        <?php
                          [$done,$all] = array_pad(explode('/', $q['checklist']), 2, '0');
                          $pct = (int)round(((int)$done / max(1,(int)$all)) * 100);
                        ?>
                        <div class="barFill" style="width: <?= (int)$pct ?>%;"></div>
                      </div>
                      <div class="barMeta"><span><?= h((string)$pct) ?>% complete</span><span>payment gate applies</span></div>
                    </div>
                    <span class="pillTag <?= h($tone) ?>"><?= h($q['state']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">QC Actions (demo)</div>
                  <div class="cardSub">Open checklist, mark pass/fail, add note.</div>
                </div>
                <span class="badge warn"><i data-lucide="check"></i>Actions</span>
              </div>

              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn primary" type="button"><i data-lucide="clipboard-check"></i>Open Checklist</button>
                <button class="btn" type="button"><i data-lucide="check-circle"></i>Mark Pass</button>
                <button class="btn" type="button"><i data-lucide="x-circle"></i>Mark Fail</button>
                <button class="btn" type="button"><i data-lucide="user-check"></i>Customer Sign-off</button>
              </div>

              <div style="margin-top:14px; color:var(--muted); font-size:.95rem; line-height:1.5;">
                Reminder: QC pass does not release delivery; payment confirmation required.
              </div>
            </section>
          </div>
        </section>

      <?php else: ?>
        <section class="card">
          <div class="cardHead">
            <div>
              <div class="cardTitle">Reports</div>
              <div class="cardSub">Completion rates, turnaround, common issues, and rework risk (demo).</div>
            </div>
            <span class="badge info"><i data-lucide="bar-chart-3"></i>Stats</span>
          </div>

          <div class="grid3">
            <?php foreach($reports as $r): ?>
              <?php $tone = $r['tone']; ?>
              <div class="kpi">
                <div class="kpiTop">
                  <p class="kpiVal"><?= h((string)$r['value']) ?></p>
                  <span class="badge <?= h($tone) ?>">
                    <i data-lucide="<?= $tone==='good'?'check-circle':($tone==='warn'?'triangle-alert':($tone==='bad'?'x-circle':'info')) ?>"></i>
                    <?= h(strtoupper($tone)) ?>
                  </span>
                </div>
                <p class="kpiLab"><?= h($r['label']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="grid2" style="margin-top: var(--gap);">
            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Role Permissions</div>
                  <div class="cardSub">Supervisor boundaries.</div>
                </div>
                <span class="badge info"><i data-lucide="shield"></i>Access</span>
              </div>

              <div class="grid2">
                <div class="card" style="box-shadow:none; border:1px solid var(--line);">
                  <div class="cardTitle" style="font-size:.95rem;">✅ CAN DO</div>
                  <ul style="margin:10px 0 0; padding-left: 18px; color: var(--muted); line-height:1.55;">
                    <?php foreach($permissions_can as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                  </ul>
                </div>
                <div class="card" style="box-shadow:none; border:1px solid var(--line);">
                  <div class="cardTitle" style="font-size:.95rem;">❌ CANNOT DO</div>
                  <ul style="margin:10px 0 0; padding-left: 18px; color: var(--muted); line-height:1.55;">
                    <?php foreach($permissions_cannot as $x): ?><li><?= h($x) ?></li><?php endforeach; ?>
                  </ul>
                </div>
              </div>
            </section>

            <section class="card">
              <div class="cardHead">
                <div>
                  <div class="cardTitle">Notes</div>
                  <div class="cardSub">Use the AI panel to summarize delay causes and propose fixes.</div>
                </div>
                <span class="badge warn"><i data-lucide="sparkles"></i>AI</span>
              </div>

              <div style="display:grid; gap:10px; color:var(--muted); font-size:.95rem; line-height:1.55;">
                <div><b style="color:#111827;">Suggested routine:</b> daily low-stock review → pre-empt parts requests → keep bays moving.</div>
                <div><b style="color:#111827;">Best metric:</b> turnaround + rework rate. Faster is good only if QC holds.</div>
              </div>

              <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                <button class="btn" type="button"><i data-lucide="download"></i>Export (demo)</button>
                <button class="btn primary" type="button"><i data-lucide="sparkles"></i>Ask AI</button>
              </div>
            </section>
          </div>
        </section>
      <?php endif; ?>

    </main>

    <!-- RIGHT AI PANEL (350px) -->
    <aside class="ai" aria-label="AI assistant panel">
      <div class="aiTop">
        <div>
          <h3>AI Assistant</h3>
          <p>Context: <b><?= h($pageTitle) ?></b><br>Ask for status notes, QC checklists, parts lists, and time logs.</p>
        </div>
        <button class="btn ghost" type="button" id="aiClear" title="Clear chat (local)">
          <i data-lucide="trash-2"></i>
        </button>
      </div>

      <div class="aiChat" id="aiChat" role="log" aria-live="polite"></div>

      <div class="aiSuggestWrap">
        <div class="aiSuggestRow" id="aiSuggestRow" aria-label="suggested prompts"></div>
      </div>

      <div class="aiInputRow">
        <input class="aiInput" id="aiInput" placeholder="Type a request… (e.g., Mark JC-2196 delayed, add reason + ETA)" />
        <button class="sendBtn" id="aiSend" type="button"><i data-lucide="send"></i>Send</button>
      </div>
    </aside>

  </div>

  <script>
    if (window.lucide) lucide.createIcons();

    const currentPage = <?= json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const seed = <?= json_encode($aiSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const suggestionsByPage = <?= json_encode($aiSuggestionsByPage, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const chatEl = document.getElementById('aiChat');
    const inputEl = document.getElementById('aiInput');
    const sendBtn = document.getElementById('aiSend');
    const clearBtn = document.getElementById('aiClear');
    const sugRow = document.getElementById('aiSuggestRow');

    function bubble(role, text) {
      const div = document.createElement('div');
      div.className = 'bubble ' + (role === 'user' ? 'me' : (role === 'system' ? 'sys' : ''));
      div.textContent = text;
      chatEl.appendChild(div);
      chatEl.scrollTop = chatEl.scrollHeight;
      return div;
    }

    function setSuggestions() {
      sugRow.innerHTML = '';
      const arr = suggestionsByPage[currentPage] || [];
      arr.forEach((t) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'chipBtn';
        b.textContent = t;
        b.addEventListener('click', () => {
          inputEl.value = t;
          inputEl.focus();
        });
        sugRow.appendChild(b);
      });
    }

    function resetChat() {
      chatEl.innerHTML = '';
      seed.forEach(m => bubble(m.role, m.text));
      setSuggestions();
    }

    async function send() {
      const msg = (inputEl.value || '').trim();
      if (!msg) return;

      bubble('user', msg);
      inputEl.value = '';

      const pending = bubble('assistant', 'Thinking…');

      sendBtn.disabled = true;
      inputEl.disabled = true;

      try {
        const res = await fetch(window.location.pathname + '?ai=chat', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: msg, page: currentPage }),
        });

        let data = null;
        try { data = await res.json(); } catch (_) {}

        if (!res.ok || !data || !data.ok) {
          const errText = (data && data.error) ? data.error : `Request failed (${res.status})`;
          pending.classList.add('sys');
          pending.classList.remove('me');
          pending.textContent = 'AI unavailable: ' + errText;
          return;
        }

        pending.textContent = data.reply || 'No response text received.';
      } catch (e) {
        pending.classList.add('sys');
        pending.textContent = 'AI unavailable: Network error.';
      } finally {
        sendBtn.disabled = false;
        inputEl.disabled = false;
        inputEl.focus();
      }
    }

    clearBtn?.addEventListener('click', resetChat);
    sendBtn?.addEventListener('click', send);
    inputEl?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); send(); }
    });

    resetChat();
  </script>
</body>
</html>