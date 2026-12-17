<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>PV HDSD ERP · API Reference</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" />
  <style>
    /*
     * Refactoring UI Token System (RUI-007..RUI-014, RUI-035, RUI-046, RUI-066, RUI-075)
     * - Cool-slate neutral ramp (no pure black)
     * - Constrained spacing scale: 4, 8, 12, 16, 24, 32, 48px
     * - Constrained type scale: 12, 14, 16, 20, 24px (no em)
     * - 2 UI weights: 400/500 normal + 600 emphasized
     * - 1 primary CTA, 0 "Show More" accordions, surface contrast over borders
     */
    :root {
      --bg: #ffffff;
      --bg-subtle: #f8fafc;
      --bg-elevated: #ffffff;
      --bg-hover: #f1f5f9;
      --bg-active: #eff6ff;
      --border: #e2e8f0;
      --border-soft: #f1f5f9;

      /* 3-tier cool-slate text hierarchy (RUI-017, WCAG AA >= 4.5:1) */
      --text-1: #0f172a;
      --text-2: #475569;
      --text-3: #64748b;

      /* Brand indigo-blue */
      --brand: #2563eb;
      --brand-hover: #1d4ed8;
      --brand-tint: #eff6ff;
      --brand-text: #1e40af;

      /* Flipped-contrast method pills: 900 on 100 (RUI-075 AAA 9-12:1) */
      --get-bg: #e0f2fe; --get-fg: #0c4a6e;
      --post-bg: #dcfce7; --post-fg: #14532d;
      --put-bg: #fef3c7; --put-fg: #78350f;
      --del-bg: #fee2e2; --del-fg: #7f1d1d;

      /* Auth pills */
      --auth-bg: #ffedd5; --auth-fg: #9a3412;
      --pub-bg: #ecfdf5; --pub-fg: #065f46;

      /* Code surface (deep cool-slate) */
      --code-bg: #0f172a;
      --code-head: #162033;
      --code-border: #1e293b;
      --code-fg: #e2e8f0;
      --tok-key: #7dd3fc;
      --tok-str: #86efac;
      --tok-num: #fcd34d;
      --tok-bool: #f9a8d4;
      --tok-punct: #64748b;

      --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.04);
      --radius: 6px;
      --sidebar-w: 256px;
      --topbar-h: 52px;
    }

    html.dark {
      --bg: #0b1120;
      --bg-subtle: #0f172a;
      --bg-elevated: #111c32;
      --bg-hover: #1e293b;
      --bg-active: rgba(37, 99, 235, 0.18);
      --border: #1e293b;
      --border-soft: #172033;

      --text-1: #f1f5f9;
      --text-2: #94a3b8;
      --text-3: #64748b;

      --brand: #3b82f6;
      --brand-hover: #2563eb;
      --brand-tint: rgba(59, 130, 246, 0.16);
      --brand-text: #93c5fd;

      --get-bg: rgba(14, 165, 233, 0.16); --get-fg: #7dd3fc;
      --post-bg: rgba(34, 197, 94, 0.16); --post-fg: #86efac;
      --put-bg: rgba(245, 158, 11, 0.16); --put-fg: #fcd34d;
      --del-bg: rgba(239, 68, 68, 0.18); --del-fg: #fca5a5;

      --auth-bg: rgba(249, 115, 22, 0.16); --auth-fg: #fdba74;
      --pub-bg: rgba(16, 185, 129, 0.16); --pub-fg: #6ee7b7;

      --code-bg: #070b14;
      --code-head: #0d1424;
      --code-border: #1e293b;
    }

    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      font-size: 14px;
      font-weight: 400;
      line-height: 1.5;
      color: var(--text-1);
      background: var(--bg);
      -webkit-font-smoothing: antialiased;
    }
    code, pre {
      font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    }
    button:focus-visible, a:focus-visible, input:focus-visible {
      outline: 2px solid var(--brand);
      outline-offset: 2px;
    }

    /* RUI-113: Subtle top brand accent bar */
    .accent-bar {
      position: fixed;
      top: 0; left: 0; right: 0;
      height: 3px;
      background: var(--brand);
      z-index: 60;
    }

    /* RUI-123: Sidebar differentiated by surface tint, not dark harsh slab */
    .sidebar {
      position: fixed;
      top: 3px; left: 0; bottom: 0;
      width: var(--sidebar-w);
      background: var(--bg-subtle);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      z-index: 40;
    }
    .sb-head {
      height: var(--topbar-h);
      padding: 0 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid var(--border);
      flex-shrink: 0;
    }
    .sb-brand {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 14px;
      font-weight: 600;
      color: var(--text-1);
      letter-spacing: -0.015em;
    }
    .sb-dot {
      width: 8px;
      height: 8px;
      border-radius: 99px;
      background: #16a34a;
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.16);
    }
    .sb-count {
      font-size: 12px;
      font-weight: 500;
      color: var(--text-3);
      font-variant-numeric: tabular-nums;
    }

    .sb-search-box {
      padding: 12px 12px 8px;
      flex-shrink: 0;
    }
    .sb-search {
      width: 100%;
      height: 32px;
      padding: 0 10px 0 30px;
      border-radius: var(--radius);
      border: 1px solid var(--border);
      background: var(--bg-elevated);
      color: var(--text-1);
      font-size: 12px;
      box-shadow: var(--shadow-sm);
    }
    .sb-search::placeholder { color: var(--text-3); }
    .sb-search-wrap { position: relative; }
    .sb-search-ico {
      position: absolute;
      left: 9px;
      top: 50%;
      transform: translateY(-50%);
      width: 14px;
      height: 14px;
      color: var(--text-3);
      pointer-events: none;
    }

    .sb-nav {
      flex: 1;
      overflow-y: auto;
      padding: 4px 8px 24px;
    }
    .sb-nav::-webkit-scrollbar { width: 4px; }
    .sb-nav::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    .sb-group {
      font-size: 12px;
      font-weight: 600;
      color: var(--text-3);
      padding: 16px 8px 4px;
      letter-spacing: -0.005em;
    }
    .sb-group:first-child { padding-top: 8px; }
    .sb-link {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 5px 8px;
      border-radius: var(--radius);
      text-decoration: none;
      font-size: 12px;
      font-weight: 400;
      color: var(--text-2);
      transition: background 0.1s, color 0.1s;
    }
    .sb-link:hover { background: var(--bg-hover); color: var(--text-1); }
    .sb-link.active {
      background: var(--bg-active);
      color: var(--brand-text);
      font-weight: 600;
    }
    .sb-label {
      flex: 1;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .sb-m {
      font-family: "JetBrains Mono", monospace;
      font-size: 10px;
      font-weight: 600;
      width: 32px;
      text-align: center;
      border-radius: 4px;
      padding: 1px 0;
      flex-shrink: 0;
      letter-spacing: 0.02em;
    }
    .sb-GET { background: var(--get-bg); color: var(--get-fg); }
    .sb-POST { background: var(--post-bg); color: var(--post-fg); }
    .sb-PUT { background: var(--put-bg); color: var(--put-fg); }
    .sb-DELETE { background: var(--del-bg); color: var(--del-fg); }

    /* Main Workspace */
    .main {
      margin-left: var(--sidebar-w);
      padding-top: 3px;
      min-height: 100vh;
    }

    /* RUI-031: Action pyramid — 1 solid primary CTA, secondary ghost/outline */
    .topbar {
      position: sticky;
      top: 3px;
      z-index: 30;
      height: var(--topbar-h);
      padding: 0 24px;
      background: color-mix(in srgb, var(--bg) 92%, transparent);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }
    .tb-left {
      display: flex;
      align-items: center;
      gap: 12px;
      min-width: 0;
    }
    .seg {
      display: inline-flex;
      padding: 3px;
      border-radius: var(--radius);
      background: var(--bg-subtle);
      border: 1px solid var(--border);
      gap: 2px;
    }
    .seg-btn {
      border: 0;
      background: transparent;
      color: var(--text-2);
      font-size: 12px;
      font-weight: 500;
      padding: 4px 10px;
      border-radius: 4px;
      cursor: pointer;
    }
    .seg-btn.active {
      background: var(--bg-elevated);
      color: var(--text-1);
      font-weight: 600;
      box-shadow: var(--shadow-sm);
    }
    .base-pill {
      font-size: 12px;
      color: var(--text-2);
      background: var(--bg-subtle);
      padding: 4px 8px;
      border-radius: var(--radius);
      white-space: nowrap;
    }

    .tb-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      height: 32px;
      padding: 0 12px;
      border-radius: var(--radius);
      border: 1px solid var(--border);
      background: var(--bg-elevated);
      color: var(--text-1);
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
      text-decoration: none;
      transition: background 0.12s, border-color 0.12s;
      white-space: nowrap;
    }
    .btn:hover { background: var(--bg-hover); }
    .btn-ghost {
      border-color: transparent;
      background: transparent;
      color: var(--text-2);
    }
    .btn-ghost:hover { background: var(--bg-hover); color: var(--text-1); }
    .btn-primary {
      background: var(--brand);
      border-color: var(--brand);
      color: #ffffff;
      font-weight: 600;
      box-shadow: var(--shadow-sm);
    }
    .btn-primary:hover { background: var(--brand-hover); border-color: var(--brand-hover); }
    .btn-icon {
      width: 32px;
      padding: 0;
      justify-content: center;
    }
    .btn svg { width: 14px; height: 14px; flex-shrink: 0; }

    /* Container */
    .container {
      max-width: 1280px;
      padding: 24px 32px 64px;
    }

    /* Overview Strip — clean surface contrast, zero heavy boxes (RUI-123) */
    .hero {
      padding-bottom: 24px;
      border-bottom: 1px solid var(--border);
    }
    .hero-top {
      display: flex;
      flex-wrap: wrap;
      align-items: baseline;
      justify-content: space-between;
      gap: 12px;
    }
    .hero h1 {
      margin: 0;
      font-size: 24px;
      font-weight: 600;
      letter-spacing: -0.025em;
      color: var(--text-1);
    }
    .hero-sub {
      margin: 4px 0 0;
      font-size: 14px;
      color: var(--text-2);
      max-width: 68ch;
    }
    .meta-strip {
      margin-top: 16px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
    }
    .meta-cell {
      background: var(--bg-subtle);
      border-radius: var(--radius);
      padding: 12px 14px;
    }
    .meta-k {
      font-size: 12px;
      font-weight: 500;
      color: var(--text-3);
    }
    .meta-v {
      margin-top: 4px;
      font-size: 12px;
      font-weight: 600;
      color: var(--text-1);
      word-break: break-all;
    }

    /* RUI-111: Vertical side accent border for contract rules */
    .contract-note {
      margin-top: 16px;
      padding: 12px 16px;
      border-left: 3px solid var(--brand);
      background: var(--brand-tint);
      border-radius: 0 var(--radius) var(--radius) 0;
      font-size: 12px;
      line-height: 1.6;
      color: var(--brand-text);
    }
    .contract-note b { font-weight: 600; }
    .contract-note code {
      background: color-mix(in srgb, var(--bg) 75%, transparent);
      padding: 1px 5px;
      border-radius: 4px;
      font-size: 11.5px;
    }

    /* Group Header (RUI-043: 48px above group, 16px inside) */
    .group-section {
      margin-top: 48px;
      scroll-margin-top: 68px;
    }
    .group-head {
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border);
    }
    .group-head h2 {
      margin: 0;
      font-size: 20px;
      font-weight: 600;
      letter-spacing: -0.02em;
      color: var(--text-1);
    }
    .group-head p {
      margin: 4px 0 0;
      font-size: 14px;
      color: var(--text-2);
      max-width: 70ch;
    }

    /* Endpoint Row — Apiato 2-column dense flat layout, ZERO Show More */
    .ep {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
      gap: 24px;
      padding: 24px 0;
      border-bottom: 1px solid var(--border-soft);
      scroll-margin-top: 64px;
      align-items: start;
    }
    .ep:last-child { border-bottom-color: var(--border); }
    .ep-left, .ep-right { min-width: 0; }
    .ep-right { display: flex; flex-direction: column; gap: 12px; }

    .ep-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
      margin-bottom: 8px;
    }
    .ep-title {
      margin: 0;
      font-size: 16px;
      font-weight: 600;
      letter-spacing: -0.01em;
      color: var(--text-1);
    }
    .pill {
      font-size: 11px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 99px;
      line-height: 1.4;
    }
    .pill-auth { background: var(--auth-bg); color: var(--auth-fg); }
    .pill-pub { background: var(--pub-bg); color: var(--pub-fg); }
    .pill-ct { background: var(--bg-subtle); color: var(--text-2); border: 1px solid var(--border); }

    /* Endpoint URL Bar */
    .url-bar {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 6px 8px;
      border-radius: var(--radius);
      background: var(--bg-subtle);
      margin-bottom: 12px;
    }
    .m-pill {
      font-family: "JetBrains Mono", monospace;
      font-size: 11px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 4px;
      min-width: 54px;
      text-align: center;
      flex-shrink: 0;
    }
    .m-GET { background: var(--get-bg); color: var(--get-fg); }
    .m-POST { background: var(--post-bg); color: var(--post-fg); }
    .m-PUT { background: var(--put-bg); color: var(--put-fg); }
    .m-DELETE { background: var(--del-bg); color: var(--del-fg); }

    .url-path {
      font-size: 13px;
      font-weight: 500;
      color: var(--text-1);
      flex: 1;
      overflow-x: auto;
      white-space: nowrap;
    }
    .mini-btn {
      border: 0;
      background: transparent;
      color: var(--text-3);
      font-size: 11px;
      font-weight: 600;
      padding: 3px 6px;
      border-radius: 4px;
      cursor: pointer;
      flex-shrink: 0;
    }
    .mini-btn:hover { background: var(--bg-hover); color: var(--text-1); }

    .ep-desc {
      margin: 0 0 12px;
      font-size: 13px;
      color: var(--text-2);
      max-width: 60ch;
      line-height: 1.55;
    }

    /* Borderless clean parameter tables (RUI-122, RUI-124) */
    .tbl-title {
      font-size: 12px;
      font-weight: 600;
      color: var(--text-3);
      margin: 12px 0 4px;
    }
    table.params {
      width: 100%;
      border-collapse: collapse;
      font-size: 12px;
    }
    table.params td {
      padding: 6px 8px 6px 0;
      border-top: 1px solid var(--border-soft);
      vertical-align: top;
    }
    table.params tr:first-child td { border-top-color: var(--border); }
    table.params td:first-child {
      width: 132px;
      font-weight: 600;
      color: var(--brand-text);
      white-space: nowrap;
    }
    table.params td:last-child { color: var(--text-2); }

    /* Syntax-Highlighted Code Blocks (Always Expanded) */
    .code-card {
      border-radius: var(--radius);
      overflow: hidden;
      background: var(--code-bg);
      box-shadow: var(--shadow-sm);
      border: 1px solid var(--code-border);
    }
    .code-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 6px 12px;
      background: var(--code-head);
      border-bottom: 1px solid var(--code-border);
      font-size: 11px;
      font-weight: 600;
      color: #94a3b8;
      letter-spacing: 0.02em;
    }
    .code-status {
      color: #4ade80;
      font-family: "JetBrains Mono", monospace;
      font-variant-numeric: tabular-nums;
      margin-left: 6px;
    }
    .code-copy {
      border: 0;
      background: rgba(255, 255, 255, 0.06);
      color: #cbd5e1;
      border-radius: 4px;
      padding: 2px 8px;
      font-size: 11px;
      font-weight: 500;
      cursor: pointer;
    }
    .code-copy:hover { background: rgba(255, 255, 255, 0.14); color: #ffffff; }
    .code-card pre {
      margin: 0;
      padding: 12px 14px;
      font-size: 12px;
      line-height: 1.5;
      color: var(--code-fg);
      overflow-x: auto;
      max-height: 320px;
      overflow-y: auto;
    }
    .code-card pre::-webkit-scrollbar { width: 5px; height: 5px; }
    .code-card pre::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }

    .j-key { color: var(--tok-key); }
    .j-str { color: var(--tok-str); }
    .j-num { color: var(--tok-num); }
    .j-bool { color: var(--tok-bool); }

    /* Raw Markdown Pane */
    .raw-area {
      width: 100%;
      height: calc(100vh - 110px);
      background: var(--code-bg);
      color: var(--code-fg);
      border: 1px solid var(--code-border);
      border-radius: var(--radius);
      padding: 16px;
      font-family: "JetBrains Mono", monospace;
      font-size: 12px;
      line-height: 1.55;
      resize: vertical;
    }

    .toast {
      position: fixed;
      bottom: 20px;
      right: 24px;
      z-index: 999;
      background: #0f172a;
      color: #f8fafc;
      border: 1px solid #334155;
      padding: 8px 14px;
      border-radius: var(--radius);
      font-size: 12px;
      font-weight: 600;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.24);
      opacity: 0;
      transform: translateY(6px);
      pointer-events: none;
      transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .toast.show { opacity: 1; transform: translateY(0); }
    .hidden { display: none !important; }

    @media (max-width: 1120px) {
      .ep { grid-template-columns: 1fr; gap: 16px; }
    }
    @media (max-width: 820px) {
      .sidebar { position: static; width: 100%; height: auto; border-right: 0; border-bottom: 1px solid var(--border); }
      .sb-nav { max-height: 220px; }
      .main { margin-left: 0; }
      .topbar { padding: 0 16px; height: auto; padding-top: 8px; padding-bottom: 8px; flex-wrap: wrap; }
      .container { padding: 16px 16px 48px; }
    }
    @media (prefers-reduced-motion: reduce) {
      html { scroll-behavior: auto; }
      * { transition: none !important; }
    }
  </style>
</head>
<body>
  <div class="accent-bar" aria-hidden="true"></div>

  <aside class="sidebar">
    <div class="sb-head">
      <div class="sb-brand">
        <span class="sb-dot" aria-hidden="true"></span>
        <span>PV HDSD ERP</span>
      </div>
      <span class="sb-count">{{ $totalEndpoints }} endpoints</span>
    </div>

    <div class="sb-search-box">
      <div class="sb-search-wrap">
        <svg class="sb-search-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="search" type="search" class="sb-search" placeholder="Filter endpoints..." oninput="filterDocs(this.value)" />
      </div>
    </div>

    <nav class="sb-nav" id="sbNav" aria-label="API Navigation">
      <div class="sb-group">Overview</div>
      <a class="sb-link active" href="#overview" onclick="setMode('docs')"><span class="sb-label">Quickstart &amp; Contract</span></a>
      <a class="sb-link" href="#typescript" onclick="setMode('docs')"><span class="sb-label">TypeScript Types</span></a>

      @foreach ($groups as $g)
        <div class="sb-group">{{ $g['title'] }}</div>
        @foreach ($g['endpoints'] as $idx => $ep)
          @php $epId = $g['id'].'-'.$idx; @endphp
          <a class="sb-link" href="#{{ $epId }}" data-ep="{{ $epId }}" data-s="{{ strtolower($ep['method'].' '.$ep['path'].' '.$ep['summary']) }}" onclick="setMode('docs')">
            <span class="sb-m sb-{{ $ep['method'] }}">{{ $ep['method'] === 'DELETE' ? 'DEL' : $ep['method'] }}</span>
            <span class="sb-label" title="{{ $ep['path'] }}">{{ $ep['summary'] }}</span>
          </a>
        @endforeach
      @endforeach
    </nav>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="tb-left">
        <div class="seg" role="tablist">
          <button type="button" class="seg-btn active" id="tabDocs" role="tab" aria-selected="true" onclick="setMode('docs')">Reference</button>
          <button type="button" class="seg-btn" id="tabRaw" role="tab" aria-selected="false" onclick="setMode('raw')">Markdown</button>
        </div>
        <code class="base-pill">{{ $baseUrl }}</code>
      </div>

      <div class="tb-actions">
        <button type="button" class="btn btn-primary" onclick="copyText(FULL_MD, 'Copied full Markdown spec!')">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
          Copy Full .md
        </button>
        <button type="button" class="btn" onclick="copyText(AI_PROMPT, 'Copied AI Agent prompt + full spec!')">
          AI Prompt
        </button>
        <button type="button" class="btn btn-ghost" onclick="downloadMd()">Download</button>
        <a class="btn btn-ghost" href="{{ $markdownUrl }}" target="_blank" rel="noopener">Raw .md</a>
        <a class="btn btn-ghost" href="{{ $openapiUrl }}" target="_blank" rel="noopener">OpenAPI</a>
        <button type="button" class="btn btn-ghost btn-icon" onclick="toggleTheme()" title="Toggle dark/light theme" aria-label="Toggle dark/light theme">
          <svg id="themeIco" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>
      </div>
    </header>

    <main class="container">
      <div id="docsPane">
        <section class="hero" id="overview">
          <div class="hero-top">
            <div>
              <h1>API Reference</h1>
              <p class="hero-sub">Laravel 13 REST API &amp; Storage contract for PV HDSD ERP. Flat, scannable layout — everything expanded, zero hidden accordions.</p>
            </div>
          </div>

          <div class="meta-strip">
            <div class="meta-cell">
              <div class="meta-k">Base URL</div>
              <div class="meta-v"><code>{{ $baseUrl }}</code></div>
            </div>
            <div class="meta-cell">
              <div class="meta-k">Admin Auth (Sanctum · 7d)</div>
              <div class="meta-v"><code>Authorization: Bearer &lt;token&gt;</code></div>
            </div>
            <div class="meta-cell">
              <div class="meta-k">Default Seeded Credentials</div>
              <div class="meta-v"><code>ntnhan</code> / <code>Nhan6483@4836483</code></div>
            </div>
            <div class="meta-cell">
              <div class="meta-k">JSON Convention</div>
              <div class="meta-v"><code>camelCase</code> · <code>Accept: application/json</code></div>
            </div>
          </div>

          <div class="contract-note">
            <b>Frontend / AI Agent Contract:</b>
            Public <code>/api/public/companies/{slug}</code> resolves by <code>company.slug</code>; all Admin routes use <code>company.id</code>.
            Always store relative <code>/uploads/...</code> paths inside Tiptap JSON.
            <code>PUT /api/admin/articles/{id}</code> auto-prunes unreferenced files (<code>pruneUnusedMedia: true</code>);
            <code>DELETE</code> auto-removes menu nodes and disk files.
          </div>
        </section>

        @foreach ($groups as $g)
          <section class="group-section" id="{{ $g['id'] }}">
            <div class="group-head">
              <h2>{{ $g['title'] }}</h2>
              <p>{{ $g['description'] }}</p>
            </div>

            @foreach ($g['endpoints'] as $idx => $ep)
              @php
                $epId = $g['id'].'-'.$idx;
                $s = strtolower($ep['method'].' '.$ep['path'].' '.$ep['summary'].' '.($ep['notes'] ?? ''));
                $curl = "curl -X {$ep['method']} \"{$baseUrl}{$ep['path']}\" -H \"Accept: application/json\"";
                if ($ep['auth']) $curl .= " -H \"Authorization: Bearer YOUR_TOKEN\"";
                if (!empty($ep['request'])) $curl .= " -H \"Content-Type: application/json\" -d '".json_encode($ep['request'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."'";
                $reqJson = !empty($ep['request']) ? json_encode($ep['request'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
                $resJson = isset($ep['response']) ? json_encode($ep['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
              @endphp
              <article class="ep" id="{{ $epId }}" data-s="{{ $s }}">
                <div class="ep-left">
                  <div class="ep-header">
                    <h3 class="ep-title">{{ $ep['summary'] }}</h3>
                    <span class="pill {{ $ep['auth'] ? 'pill-auth' : 'pill-pub' }}">{{ $ep['auth'] ? 'Bearer' : 'Public' }}</span>
                    @if (!empty($ep['contentType']))
                      <span class="pill pill-ct">{{ $ep['contentType'] }}</span>
                    @endif
                  </div>

                  <div class="url-bar">
                    <span class="m-pill m-{{ $ep['method'] }}">{{ $ep['method'] }}</span>
                    <code class="url-path">{{ $ep['path'] }}</code>
                    <button type="button" class="mini-btn" data-c="{{ $curl }}" onclick="copyText(this.dataset.c, 'Copied cURL command!')">cURL</button>
                  </div>

                  @if (!empty($ep['notes']))
                    <p class="ep-desc">{{ $ep['notes'] }}</p>
                  @endif

                  @if (!empty($ep['query']))
                    <div class="tbl-title">Query Parameters</div>
                    <table class="params">
                      @foreach ($ep['query'] as $k => $desc)
                        <tr><td><code>{{ $k }}</code></td><td>{{ $desc }}</td></tr>
                      @endforeach
                    </table>
                  @endif

                  @if (!empty($ep['formFields']))
                    <div class="tbl-title">Form Data (multipart/form-data)</div>
                    <table class="params">
                      @foreach ($ep['formFields'] as $k => $desc)
                        <tr><td><code>{{ $k }}</code></td><td>{{ $desc }}</td></tr>
                      @endforeach
                    </table>
                  @endif

                  @if (!empty($ep['errors']))
                    <div class="tbl-title">Error Responses</div>
                    <table class="params">
                      @foreach ($ep['errors'] as $code => $body)
                        <tr><td><code>HTTP {{ $code }}</code></td><td><code>{{ $body }}</code></td></tr>
                      @endforeach
                    </table>
                  @endif
                </div>

                <div class="ep-right">
                  @if ($reqJson)
                    <div class="code-card">
                      <div class="code-head">
                        <span>REQUEST BODY</span>
                        <button type="button" class="code-copy" data-j="{{ $reqJson }}" onclick="copyText(this.dataset.j, 'Copied request JSON!')">Copy</button>
                      </div>
                      <pre><code class="json-hl">{{ $reqJson }}</code></pre>
                    </div>
                  @endif

                  <div class="code-card">
                    <div class="code-head">
                      <span>RESPONSE<span class="code-status">{{ $ep['responseStatus'] ?? 200 }}</span></span>
                      @if ($resJson)
                        <button type="button" class="code-copy" data-j="{{ $resJson }}" onclick="copyText(this.dataset.j, 'Copied response JSON!')">Copy</button>
                      @endif
                    </div>
                    <pre><code class="{{ $resJson ? 'json-hl' : '' }}">{{ $ep['responseRaw'] ?? $resJson }}</code></pre>
                  </div>
                </div>
              </article>
            @endforeach
          </section>
        @endforeach

        <section class="group-section" id="typescript">
          <div class="group-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <div>
              <h2>TypeScript Interfaces</h2>
              <p>Drop-in types matching every API payload.</p>
            </div>
            <button type="button" class="btn" onclick="copyText(TS_TYPES, 'Copied TypeScript types!')">Copy types.ts</button>
          </div>
          <div class="code-card" style="margin-top:16px;">
            <div class="code-head">
              <span>types.ts</span>
              <button type="button" class="code-copy" onclick="copyText(TS_TYPES, 'Copied TypeScript types!')">Copy</button>
            </div>
            <pre style="max-height:none;"><code>{{ $tsTypes }}</code></pre>
          </div>
        </section>
      </div>

      <div id="rawPane" class="hidden">
        <textarea class="raw-area" readonly>{{ $fullMarkdown }}</textarea>
      </div>
    </main>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite"></div>

  <script>
    const FULL_MD = @json($fullMarkdown);
    const AI_PROMPT = @json($aiPrompt);
    const TS_TYPES = @json($tsTypes);

    // Lightweight JSON syntax highlighter (zero CDN dependency)
    function highlightJson(text) {
      const esc = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      return esc.replace(
        /("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g,
        (match) => {
          if (/^"/.test(match)) {
            if (/:$/.test(match)) return '<span class="j-key">' + match.slice(0, -1) + '</span>:';
            return '<span class="j-str">' + match + '</span>';
          }
          if (/true|false|null/.test(match)) return '<span class="j-bool">' + match + '</span>';
          return '<span class="j-num">' + match + '</span>';
        }
      );
    }
    document.querySelectorAll('code.json-hl').forEach((el) => {
      el.innerHTML = highlightJson(el.textContent || '');
    });

    // Scroll-spy for sidebar active highlight
    const links = Array.from(document.querySelectorAll('#sbNav a.sb-link[data-ep]'));
    const linkMap = new Map(links.map((a) => [a.dataset.ep, a]));
    const observer = new IntersectionObserver((entries) => {
      const visible = entries.find((e) => e.isIntersecting);
      if (!visible) return;
      document.querySelectorAll('#sbNav a.sb-link.active').forEach((a) => a.classList.remove('active'));
      const hit = linkMap.get(visible.target.id);
      if (hit) hit.classList.add('active');
    }, { rootMargin: '-80px 0px -70% 0px', threshold: 0 });
    document.querySelectorAll('article.ep').forEach((el) => observer.observe(el));

    // Toast & Clipboard
    let toastTimer;
    function showToast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.classList.add('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.remove('show'), 2200);
    }

    async function copyText(text, msg) {
      try {
        await navigator.clipboard.writeText(text);
        showToast(msg || 'Copied!');
      } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        showToast(msg || 'Copied!');
      }
    }

    function downloadMd() {
      const blob = new Blob([FULL_MD], { type: 'text/markdown;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = 'PV-HDSD-ERP-API-DOCS.md';
      a.click();
      URL.revokeObjectURL(url);
      showToast('Downloaded PV-HDSD-ERP-API-DOCS.md');
    }

    function setMode(mode) {
      const raw = mode === 'raw';
      document.getElementById('docsPane').classList.toggle('hidden', raw);
      document.getElementById('rawPane').classList.toggle('hidden', !raw);
      document.getElementById('tabDocs').classList.toggle('active', !raw);
      document.getElementById('tabRaw').classList.toggle('active', raw);
      document.getElementById('tabDocs').setAttribute('aria-selected', String(!raw));
      document.getElementById('tabRaw').setAttribute('aria-selected', String(raw));
    }

    function filterDocs(val) {
      const q = (val || '').trim().toLowerCase();
      document.querySelectorAll('.group-section[id]').forEach((sec) => {
        if (sec.id === 'typescript') return;
        let visible = 0;
        sec.querySelectorAll('article.ep').forEach((ep) => {
          const ok = !q || (ep.dataset.s || '').includes(q);
          ep.classList.toggle('hidden', !ok);
          if (ok) visible++;
        });
        sec.classList.toggle('hidden', visible === 0);
      });
      links.forEach((a) => {
        const ok = !q || (a.dataset.s || '').includes(q);
        a.classList.toggle('hidden', !ok);
      });
    }

    function toggleTheme() {
      const isDark = document.documentElement.classList.toggle('dark');
      try { localStorage.setItem('hdsd-docs-theme', isDark ? 'dark' : 'light'); } catch {}
    }
    try {
      if (localStorage.getItem('hdsd-docs-theme') === 'dark') {
        document.documentElement.classList.add('dark');
      }
    } catch {}
  </script>
</body>
</html>
