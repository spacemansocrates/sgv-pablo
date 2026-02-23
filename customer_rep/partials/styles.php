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

    /* Layout: sidebar + main */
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

    /* Sidebar */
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
    .sideBrand{
      display:flex;
      gap:10px;
      align-items:center;
      margin-bottom: 10px;
    }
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

    /* Top header in main */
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

    /* Buttons */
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

    /* Grids & sections */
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

    /* KPI strip */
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
    .tinyTag.live{  background: rgba(52,211,153,0.14); box-shadow: 0 0 0 1px rgba(52,211,153,0.22); }
    .tinyTag.pay{   background: rgba(99,102,241,0.16); box-shadow: 0 0 0 1px rgba(99,102,241,0.22); }
    .tinyTag.due{   background: rgba(251,191,36,0.12); box-shadow: 0 0 0 1px rgba(251,191,36,0.22); }
    .tinyTag.new{   background: rgba(124,58,237,0.16); box-shadow: 0 0 0 1px rgba(124,58,237,0.22); }
    .tinyTag.grow{  background: rgba(99,102,241,0.16); box-shadow: 0 0 0 1px rgba(99,102,241,0.22); }
    .tinyTag.fast{  background: rgba(124,58,237,0.16); box-shadow: 0 0 0 1px rgba(124,58,237,0.22); }
    .tinyTag.win{   background: rgba(52,211,153,0.14); box-shadow: 0 0 0 1px rgba(52,211,153,0.22); }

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
      align-self:flex-start;
    }
    .pill.scheduled{ background: rgba(99,102,241,0.18); }
    .pill.urgent{ background: rgba(251,191,36,0.14); }
    .pill.new{ background: rgba(52,211,153,0.14); }
    .pill.high{ background: rgba(251,113,133,0.14); }
    .pill.med{ background: rgba(251,191,36,0.12); }
    .pill.low{ background: rgba(255,255,255,0.06); }
    .pill.draft{ background: rgba(255,255,255,0.06); }
    .pill.sent{ background: rgba(99,102,241,0.18); }
    .pill.approved{ background: rgba(52,211,153,0.14); }
    .pill.unpaid{ background: rgba(251,191,36,0.14); }
    .pill.overdue{ background: rgba(251,113,133,0.14); }
    .pill.hold{ background: rgba(251,191,36,0.14); }
    .pill.ok{ background: rgba(52,211,153,0.14); }
    .pill.late{ background: rgba(251,113,133,0.14); }
    .pill.assigned{ background: rgba(99,102,241,0.18); }
    .pill.in_progress{ background: rgba(251,191,36,0.14); }

    /* Terminal (AI window) */
    .terminal{
      background: rgba(0,0,0,0.22);
      box-shadow: 0 0 0 1px rgba(255,255,255,0.08) inset;
      padding: 14px;
      min-height: 220px;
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
    .msg{ font-size: 12px; line-height: 1.6; color: var(--muted); flex:1; white-space: pre-wrap; }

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

    /* Permissions */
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

    /* Sparkline */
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

    /* Modal: AI Console overlay */
    .modal{
      position: fixed; inset:0; z-index: 50;
      display:none; align-items:center; justify-content:center;
      padding: 18px;
    }
    .modal.open{ display:flex; }
    .backdrop{ position:absolute; inset:0; background: rgba(0,0,0,0.82); }
    .sheet{ position: relative; width: min(980px, 96vw); max-height: 90vh; overflow:auto; z-index:1; }

    /* Responsive */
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
    }
  </style>

