<?php
// index.php — AI Admin Dashboard UI (STATIC DATA ONLY)
// "Gamified Terminal" style: pixel frames, monospace, power bars, charts, loaders, SOLID modal, SQUARED pixel buttons.
// Added: Pixelated PNG icons (invoice/quote) + animations + working preview button.

declare(strict_types=1);

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// ----------------------------
// Static demo data (Admin Dashboard feel)
// ----------------------------
$app = [
  'name' => 'AI Admin',
  'user' => 'ADMIN • LVL 27',
  'status' => 'ONLINE • System Health: 100%',
  'power' => 3, // 0..3
];

$kpis = [
  ['label' => 'Drafts Today',        'value' => 14,        'tag' => 'LIVE'],
  ['label' => 'Awaiting Approval',   'value' => 6,         'tag' => 'REVIEW'],
  ['label' => 'Revenue (7d)',        'value' => '$4,250',  'tag' => 'GROW'],
  ['label' => 'Avg Draft Time',      'value' => '38s',     'tag' => 'FAST'],
];

// invoices vs quotations bars (7 days)
$days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
$chartInv = [6, 8, 4, 9, 7, 3, 5];
$chartQtn = [3, 5, 2, 6, 4, 1, 3];

// revenue sparkline (7 days)
$rev = [420, 610, 540, 900, 780, 650, 920];

$branches = [
  ['name' => 'Blantyre',  'segments' => 3, 'note' => 'Top conversion'],
  ['name' => 'Lilongwe',  'segments' => 2, 'note' => 'Stable pipeline'],
  ['name' => 'Mzuzu',     'segments' => 1, 'note' => 'Low activity'],
];

$chat = [
  ['role' => 'user', 'text' => 'Create an invoice for ABC Inc and prepare payment posting after review.'],
  ['role' => 'ai',   'text' => 'Invoice draft created for ABC Inc. Customer record matched successfully.'],
  ['role' => 'sys',  'text' => 'System health: 100%. Actions staged for review before posting.'],
  ['role' => 'ai',   'text' => 'Payment posting draft prepared. Waiting for user checklist confirmation.'],
];

// Added types so we can show contextual icons in the activity panel.
$aiOutputs = [
  ['type' => 'invoice', 'title' => 'Invoice created',   'detail' => 'Draft invoice INV-0192 generated for ABC Inc (USD 150.00).'],
  ['type' => 'quote',   'title' => 'Quotation created', 'detail' => 'Draft quotation QTN-0088 generated for MTC Ltd (MWK 2,450,000).'],
  ['type' => 'customer','title' => 'Customer created',  'detail' => 'Customer profile prepared/verified for ABC Inc.'],
  ['type' => 'payment', 'title' => 'Payment posted',    'detail' => 'Payment posting is staged and ready for final confirmation.'],
];

$userChecklist = [
  ['task' => 'Confirm customer details',   'hint' => 'Verify company name, contact, and billing email.', 'done' => true],
  ['task' => 'Review invoice line items',  'hint' => 'Check qty, rate, tax, and due date before approval.', 'done' => false],
  ['task' => 'Approve payment posting',    'hint' => 'Post only after payment method/reference is confirmed.', 'done' => false],
];

$missions = [
  ['title' => 'Generate Quotation: MTC Ltd', 'tag' => 'queued',       'hint' => 'Draft QTN with 6 line items'],
  ['title' => 'Create Client: ABC Inc',      'tag' => 'needs_review', 'hint' => 'Missing TPIN — request input'],
  ['title' => 'Upload LPO + mark won',       'tag' => 'running',      'hint' => 'Waiting for file + LPO number'],
  ['title' => 'Send Invoice Email',          'tag' => 'queued',       'hint' => 'Will attach PDF + payment details'],
];

$doneWork = [
  'doc_type' => 'Invoice',
  'doc_no' => 'INV-0192',
  'client' => 'ABC Inc',
  'currency' => 'USD',
  'total' => 150.00,
  'status' => 'needs_review',
  'items' => [
    ['desc' => 'Consulting work (3 hours)', 'qty' => 3, 'rate' => 50.00, 'amount' => 150.00],
  ],
  'notes' => 'Generated from terminal request. Pending approval to commit.',
];

$dbItems = [
  ['sku' => 'SRV-001', 'name' => 'Consulting Hour', 'price' => 50.00],
  ['sku' => 'SRV-002', 'name' => 'Site Visit', 'price' => 120.00],
  ['sku' => 'SRV-003', 'name' => 'Maintenance Plan', 'price' => 300.00],
];

// helper for sparkline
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

$uiIconMap = [
  'invoice'  => 'file-text',
  'quote'    => 'files',
  'customer' => 'user-plus',
  'payment'  => 'credit-card',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= h($app['name']) ?> — UI Demo</title>

  <!-- Online assets -->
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
      --white:  #ffffff;

      --good:#34d399;
      --warn:#fbbf24;
      --bad:#fb7185;

      --shadow: 0 10px 28px rgba(0,0,0,.55);
      --shadow2: 0 14px 46px rgba(0,0,0,.62);

      --px: 10px;
      --px2: 6px;
      --pad: 22px;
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

    /* Background FX (not glass) */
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

    .wrap{
      position: relative;
      z-index:1;
      max-width: 1240px;
      margin: 0 auto;
      padding: 22px 18px 44px;
    }

    /* Pixel frame */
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

    /* Top status bar */
    .topbar{ display:flex; gap:12px; align-items:center; justify-content:space-between; margin: 4px 0 14px; }
    .brand{ display:flex; align-items:center; gap:10px; min-width: 240px; }
    .brand .mark{
      height: 42px;
      display:flex;
      align-items:center;
      background: transparent;
      box-shadow: none;
    }
    .brand .mark img{
      width: auto;
      height: 42px;
      object-fit: contain;
      display:block;
      padding: 0;
      filter: brightness(0) invert(1);
    }
    .brand .title{ line-height:1.05; }
    .brand .title b{ font-weight:800; color:#fff; font-size:14px; display:block; letter-spacing:.2px; }
    .brand .title span{ font-size:12px; color: var(--muted); }

    .statusline{
      flex: 1;
      display:flex;
      gap: 10px;
      align-items:center;
      justify-content:center;
      padding: 10px 12px;
      background: var(--panel2);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      min-height: 44px;
    }
    .chip{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding: 6px 10px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      font-size: 12px;
      color: var(--muted);
      white-space:nowrap;
    }
    .dot{ width:8px;height:8px; border-radius:50%; background: var(--good); box-shadow: 0 0 12px rgba(52,211,153,0.35); }

    .powerbar{ display:inline-flex; gap:6px; align-items:center; padding-left: 6px; }
    .seg{
      width: 18px; height: 10px;
      background: rgba(255,255,255,0.10);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset;
    }
    .seg.on.p1{ background: rgba(124,58,237,0.90); box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset, 0 0 14px rgba(124,58,237,0.22); }
    .seg.on.p2{ background: rgba(99,102,241,0.90); box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset, 0 0 14px rgba(99,102,241,0.22); }
    .seg.on.p3{ background: rgba(255,255,255,0.92); box-shadow: 0 0 0 1px rgba(255,255,255,0.12) inset, 0 0 16px rgba(255,255,255,0.18); }

    /* Buttons: NO radius + pixel corners */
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
    .btn.bad{  background: rgba(251,113,133,0.14); box-shadow: 0 0 0 1px rgba(251,113,133,0.30); }

    .actions{ min-width: 240px; display:flex; justify-content:flex-end; gap:10px; }

    /* Main grid */
    .grid{ display:grid; grid-template-columns: 1.35fr 0.85fr; gap: 16px; align-items:start; }

    /* KPI strip */
    .kpiGrid{
      display:grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
      margin-bottom: 16px;
    }
    .kpi{
      padding: 14px 14px;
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
    .tinyTag.live{  background: rgba(52,211,153,0.14); box-shadow: 0 0 0 1px rgba(52,211,153,0.22); }
    .tinyTag.review{background: rgba(251,191,36,0.12); box-shadow: 0 0 0 1px rgba(251,191,36,0.22); }
    .tinyTag.grow{  background: rgba(99,102,241,0.16); box-shadow: 0 0 0 1px rgba(99,102,241,0.22); }
    .tinyTag.fast{  background: rgba(124,58,237,0.16); box-shadow: 0 0 0 1px rgba(124,58,237,0.22); }

    .cardhead{ display:flex; align-items:flex-start; justify-content:space-between; gap: 14px; margin-bottom: 12px; }
    .cardhead h2{ margin:0; font-size: 13px; color:#fff; font-weight:800; letter-spacing: .2px; }
    .sub{ margin-top:6px; font-size: 12px; color: var(--muted); line-height: 1.55; }
    .divider{ height:1px; background: rgba(255,255,255,0.10); margin: 14px 0; }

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
    .tag.pro{ background: rgba(99,102,241,0.22); }

    /* Terminal chat */
    .terminal{
      background: rgba(0,0,0,0.22);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.08) inset;
      padding: 14px;
      min-height: 240px;
    }
    .line{
      display:flex; gap:10px; align-items:flex-start;
      padding: 8px 0;
      border-bottom: 1px dashed rgba(255,255,255,0.10);
    }
    .line:last-child{ border-bottom:0; }
    .prompt{ font-weight: 800; font-size: 12px; min-width: 54px; letter-spacing:.3px; }
    .prompt.user{ color: rgba(255,255,255,0.95); }
    .prompt.ai{ color: rgba(124,58,237,0.95); }
    .prompt.sys{ color: rgba(99,102,241,0.95); }
    .msg{ font-size: 12px; line-height: 1.6; color: var(--muted); flex:1; }

    /* Fun tiny loader: "casting dots" */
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

    /* Fun tiny loader: segmented sync bar */
    .syncbar{
      display:inline-flex; gap:6px; align-items:center;
      margin-left: 10px;
    }
    .syncbar span{
      width: 10px; height: 6px;
      background: rgba(255,255,255,0.12);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset;
      animation: sync 1.1s infinite linear;
    }
    .syncbar span:nth-child(2){ animation-delay:.12s; }
    .syncbar span:nth-child(3){ animation-delay:.24s; }
    .syncbar span:nth-child(4){ animation-delay:.36s; }
    @keyframes sync{
      0%{ background: rgba(255,255,255,0.12); }
      50%{ background: rgba(255,255,255,0.70); box-shadow: 0 0 12px rgba(255,255,255,0.10); }
      100%{ background: rgba(255,255,255,0.12); }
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

    /* Lists */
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
    }
    .pill.queued{ background: rgba(99,102,241,0.18); }
    .pill.running{ background: rgba(52,211,153,0.14); }
    .pill.needs_review{ background: rgba(251,191,36,0.14); }

    .todoList{ display:flex; flex-direction:column; gap:10px; }
    .todoItem{
      display:flex;
      gap:12px;
      align-items:flex-start;
      padding: 10px 12px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .todoBox{
      width:18px; height:18px;
      display:grid; place-items:center;
      margin-top: 1px;
      background: rgba(255,255,255,0.03);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.18) inset;
      flex: 0 0 auto;
    }
    .todoItem.done .todoBox{
      background: rgba(52,211,153,0.18);
      box-shadow: 0 0 0 1px rgba(52,211,153,0.35) inset;
    }
    .todoText{ min-width:0; }
    .todoText b{ display:block; color:#fff; font-size:12px; font-weight:800; }
    .todoText small{ display:block; margin-top:4px; color: var(--dim); font-size:11px; line-height:1.45; }

    /* Done work summary */
    .docgrid{ display:grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
    .kv{
      padding: 10px 12px;
      background: rgba(255,255,255,0.04);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
    }
    .kv span{ display:block; font-size: 11px; color: var(--dim); margin-bottom: 5px; }
    .kv b{ font-size: 12px; color:#fff; font-weight:800; }

    /* Table */
    .tbl{ width:100%; border-collapse: collapse; margin-top: 12px; font-size: 12px; }
    .tbl th,.tbl td{
      border-bottom: 1px solid rgba(255,255,255,0.10);
      padding: 10px 8px;
      text-align:left;
      color: var(--muted);
    }
    .tbl th{ color:#fff; font-weight:800; letter-spacing:.2px; }
    .tbl td:last-child, .tbl th:last-child{ text-align:right; }

    /* Modal (SOLID, not glass) */
    .modal{
      position: fixed; inset:0; z-index: 50;
      display:none; align-items:center; justify-content:center;
      padding: 18px;
    }
    .modal.open{ display:flex; }
    .backdrop{
      position:absolute; inset:0;
      background: rgba(0,0,0,0.82);
    }
    .sheet{
      position: relative;
      width: min(920px, 96vw);
      max-height: 90vh;
      overflow:auto;
      z-index:1;
    }
    .paper{
      background: rgba(0,0,0,0.18);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10) inset;
      padding: 14px;
    }

    /* ----------------------------
       Pixel PNG icons + animations
    ---------------------------- */
    .pxIcon{
      width: 34px;
      height: 34px;
      display:inline-block;
      flex: 0 0 auto;
      image-rendering: pixelated;
      image-rendering: crisp-edges;
      transform-origin: 50% 60%;
      filter: drop-shadow(0 6px 0 rgba(0,0,0,.28));
    }
    .pxIcon.wrap{
      width: 44px;
      height: 44px;
      display:grid;
      place-items:center;
      background: rgba(255,255,255,0.03);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.10);
      position:relative;
      overflow:hidden;
      clip-path: polygon(
        0 8px, 8px 8px, 8px 0,
        calc(100% - 8px) 0, calc(100% - 8px) 8px, 100% 8px,
        100% calc(100% - 8px), calc(100% - 8px) calc(100% - 8px), calc(100% - 8px) 100%,
        8px 100%, 8px calc(100% - 8px), 0 calc(100% - 8px)
      );
    }
    .pxIcon.wrap > img.pxIcon{
      position:absolute;
      inset:3px;
      width: calc(50% + 2px);
      height: calc(50% + 2px);
      object-fit: cover;
      display:block;
    }
    .pxIcon.wrap::after{
      content:"";
      position:absolute; inset:-40% -60%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.12), transparent);
      transform: rotate(18deg);
      opacity: .0;
      pointer-events:none;
    }
    .pxIcon.anim{
      animation: pxBob 2.2s ease-in-out infinite, pxGlow 1.8s ease-in-out infinite;
    }
    .pxIcon.pop{
      animation: pxPop .28s ease-out both, pxGlow 1.8s ease-in-out infinite, pxBob 2.2s ease-in-out infinite;
    }
    .row:hover .pxIcon{
      animation: pxGlitch .22s steps(2,end) 1, pxGlow 1.8s ease-in-out infinite, pxBob 2.2s ease-in-out infinite;
    }
    .row:hover .pxIcon.wrap::after{
      opacity: .75;
      animation: pxShimmer .55s linear 1;
    }
    @keyframes pxBob{
      0%,100%{ transform: translateY(0); }
      50%{ transform: translateY(-3px); }
    }
    @keyframes pxGlow{
      0%,100%{ filter: drop-shadow(0 6px 0 rgba(0,0,0,.28)); }
      50%{ filter: drop-shadow(0 6px 0 rgba(0,0,0,.28)) drop-shadow(0 0 14px rgba(124,58,237,.18)); }
    }
    @keyframes pxPop{
      0%{ transform: scale(.85) translateY(1px); opacity: .0; }
      100%{ transform: scale(1) translateY(0); opacity: 1; }
    }
    @keyframes pxGlitch{
      0%{ transform: translateX(0) translateY(0); }
      50%{ transform: translateX(2px) translateY(-1px); }
      100%{ transform: translateX(0) translateY(0); }
    }
    @keyframes pxShimmer{
      0%{ transform: translateX(-40%) rotate(18deg); }
      100%{ transform: translateX(40%) rotate(18deg); }
    }
    .pxFrame-invoice{ box-shadow: 0 0 0 1px rgba(124,58,237,0.22), 0 0 22px rgba(124,58,237,0.10); }
    .pxFrame-quote{   box-shadow: 0 0 0 1px rgba(99,102,241,0.22), 0 0 22px rgba(99,102,241,0.10); }

    /* Pixel mini icons inside buttons */
    .btn img.pxmini{
      width:16px; height:16px;
      image-rendering: pixelated;
      image-rendering: crisp-edges;
      display:block;
    }

    /* Responsive */
    @media (max-width: 1100px){
      .kpiGrid{ grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 980px){
      .grid{ grid-template-columns: 1fr; }
      .actions{ display:none; }
      .statusline{ justify-content:flex-start; flex-wrap:wrap; }
    }
    @media (max-width: 560px){
      .docgrid{ grid-template-columns: 1fr; }
      .kpiGrid{ grid-template-columns: 1fr; }
    }
  </style>
</head>

<body>
  <div class="bgfx"></div>

  <div class="wrap">
    <!-- Top bar -->
    <div class="topbar">
      <div class="brand">
        <div class="mark" aria-hidden="true">
          <img src="logo.png" alt="" />
        </div>
        <div class="title">
          <b><?= h($app['name']) ?></b>
          <span>Admin dashboard • Static UI</span>
        </div>
      </div>

      <div class="statusline">
        <span class="chip"><span class="dot"></span><?= h($app['status']) ?></span>
        <span class="chip"><i data-lucide="user-cog" style="width:14px;height:14px;"></i><?= h($app['user']) ?></span>
        <span class="chip">
          <i data-lucide="zap" style="width:14px;height:14px;"></i>POWER
          <span class="powerbar" aria-label="power">
            <?php for($i=1;$i<=3;$i++): ?>
              <?php $on = $i <= (int)$app['power']; $cls = $on ? "seg on p$i" : "seg"; ?>
              <span class="<?= $cls ?>"></span>
            <?php endfor; ?>
          </span>
        </span>

        <!-- tiny fun loader in status line -->
        <span class="chip">
          <i data-lucide="rotate-cw" style="width:14px;height:14px;"></i>SYNC
          <span class="syncbar" aria-hidden="true">
            <span></span><span></span><span></span><span></span>
          </span>
        </span>
      </div>

      <div class="actions">
        <button class="btn"><i data-lucide="shield-check" style="width:16px;height:16px;"></i>Paul Naho</button>
        <button class="btn primary"><i data-lucide="wand-2" style="width:16px;height:16px;"></i>New Invoice</button>
      </div>
    </div>

    <div class="grid">
      <!-- LEFT: Terminal Console -->
      <div class="leftcol">
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>Terminal Console</h2>
              <div class="sub">Invoice workflow console. AI drafts actions, and you confirm the final steps.</div>
            </div>
            <span class="tag pro"><i data-lucide="terminal" style="width:14px;height:14px;"></i>COMMAND</span>
          </div>

          <div class="terminal" role="log" aria-label="terminal chat">
            <?php foreach($chat as $c): ?>
              <?php $p = $c['role'] === 'user' ? 'USER' : ($c['role'] === 'ai' ? 'AI' : 'SYS'); ?>
              <div class="line">
                <div class="prompt <?= h($c['role']) ?>"><?= h($p) ?></div>
                <div class="msg"><?= h($c['text']) ?></div>
              </div>
            <?php endforeach; ?>

            <!-- Typing / thinking indicator -->
            <div class="casting">
              AI is casting…
              <span class="dots" aria-hidden="true"><i></i><i></i><i></i></span>
            </div>
          </div>

          <div class="inputrow">
            <input class="input" placeholder="e.g. Create invoice for customer and stage payment posting for review…" />
            <button class="btn primary" type="button"><i data-lucide="send" style="width:16px;height:16px;"></i>Send</button>
            <button class="btn" type="button"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i>Suggest</button>
            <button class="btn" type="button"><i data-lucide="trash-2" style="width:16px;height:16px;"></i>Clear</button>
          </div>
        </section>
      </div>

      <!-- RIGHT: AI output summary + user checklist -->
      <div class="rightcol">
        <section class="pxcard">
          <div class="cardhead">
            <div>
              <h2>AI Activity</h2>
              <div class="sub">What the AI has made in this workflow session.</div>
            </div>
            <span class="tag"><i data-lucide="sparkles" style="width:14px;height:14px;"></i>OUTPUT</span>
          </div>

          <div class="list">
            <?php foreach($aiOutputs as $item): ?>
              <?php
                $type = $item['type'] ?? 'other';
                $iconName = $uiIconMap[$type] ?? 'sparkles';
                $frameClass = $type === 'invoice' ? 'pxFrame-invoice' : ($type === 'quote' ? 'pxFrame-quote' : '');
              ?>
              <div class="row">
                <div style="display:flex; gap:12px; align-items:flex-start; min-width:0;">
                  <span class="pxIcon wrap <?= h($frameClass) ?>" aria-hidden="true">
                    <i data-lucide="<?= h($iconName) ?>" class="pxIcon anim pop" style="width:20px;height:20px;"></i>
                  </span>

                  <div style="min-width:0;">
                    <b><?= h($item['title']) ?></b>
                    <small><?= h($item['detail']) ?></small>
                  </div>
                </div>

                <span class="pill running">done</span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Buttons to open preview + show doc icons -->
          <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap;">
            <button class="btn primary" id="openPreview" type="button">
              <i data-lucide="file-text" style="width:16px;height:16px;"></i>
              Preview Draft
            </button>

            <button class="btn" type="button">
              <i data-lucide="files" style="width:16px;height:16px;"></i>
              Open Quotes
            </button>
          </div>

          <div class="divider"></div>

          <div class="cardhead" style="margin-bottom:10px;">
            <div>
              <h2>User Checklist</h2>
              <div class="sub">Complete these steps to finalize and post the transaction.</div>
            </div>
            <span class="tag"><i data-lucide="list-checks" style="width:14px;height:14px;"></i>TODO</span>
          </div>

          <div class="todoList">
            <?php foreach($userChecklist as $task): ?>
              <div class="todoItem <?= !empty($task['done']) ? 'done' : '' ?>">
                <div class="todoBox" aria-hidden="true">
                  <?php if(!empty($task['done'])): ?>
                    <i data-lucide="check" style="width:12px;height:12px;"></i>
                  <?php endif; ?>
                </div>
                <div class="todoText">
                  <b><?= h($task['task']) ?></b>
                  <small><?= h($task['hint']) ?></small>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </div>
  </div>

  <!-- Modal Preview (SOLID) -->
  <div class="modal" id="modal">
    <div class="backdrop" id="closeBackdrop"></div>
    <div class="sheet">
      <section class="pxcard glow">
        <div class="cardhead" style="margin-bottom:0;">
          <div>
            <h2>Preview — <?= h($doneWork['doc_type']) ?> #<?= h($doneWork['doc_no']) ?></h2>
            <div class="sub">Client: <?= h($doneWork['client']) ?> • Status: <?= h($doneWork['status']) ?></div>
          </div>
          <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn" id="closeBtn" type="button"><i data-lucide="x" style="width:16px;height:16px;"></i>Close</button>
            <button class="btn good" type="button"><i data-lucide="check" style="width:16px;height:16px;"></i>Accept</button>
          </div>
        </div>

        <div class="divider"></div>

        <div class="paper">
          <div class="docgrid">
            <div class="kv"><span>Bill To</span><b><?= h($doneWork['client']) ?></b></div>
            <div class="kv"><span>Currency</span><b><?= h($doneWork['currency']) ?></b></div>
            <div class="kv"><span>Issue Date</span><b><?= date('Y-m-d') ?></b></div>
            <div class="kv"><span>Due Date</span><b><?= date('Y-m-d', strtotime('+7 days')) ?></b></div>
          </div>

          <table class="tbl" style="margin-top:14px;">
            <thead>
              <tr>
                <th>Description</th>
                <th style="text-align:right;">Qty</th>
                <th style="text-align:right;">Rate</th>
                <th style="text-align:right;">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($doneWork['items'] as $it): ?>
                <tr>
                  <td><?= h($it['desc']) ?></td>
                  <td style="text-align:right;"><?= (float)$it['qty'] ?></td>
                  <td style="text-align:right;"><?= number_format((float)$it['rate'], 2) ?></td>
                  <td style="text-align:right;"><?= number_format((float)$it['amount'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
              <tr>
                <td colspan="3" style="text-align:right; color:#fff; font-weight:800;">Total</td>
                <td style="text-align:right; color:#fff; font-weight:800;">
                  <?= h($doneWork['currency']) ?> <?= number_format((float)$doneWork['total'], 2) ?>
                </td>
              </tr>
            </tbody>
          </table>

          <div class="divider"></div>
          <div class="sub"><b style="color:#fff;">Notes:</b> <?= h($doneWork['notes']) ?></div>
        </div>
      </section>
    </div>
  </div>

  <script>
    if (window.lucide) lucide.createIcons();

    // Modal open/close
    const modal = document.getElementById('modal');
    const openPreview = document.getElementById('openPreview');
    const closeBtn = document.getElementById('closeBtn');
    const closeBackdrop = document.getElementById('closeBackdrop');

    function openModal(){ modal.classList.add('open'); }
    function closeModal(){ modal.classList.remove('open'); }

    openPreview?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    closeBackdrop?.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e)=>{ if(e.key === 'Escape') closeModal(); });
  </script>
</body>
</html>
