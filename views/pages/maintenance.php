<?php
declare(strict_types=1);
/**
 * Halaman maintenance standalone (HTTP 503).
 * Selaras penuh dengan design system Titip Dulu & public/errors/50x.html.
 * TIDAK BOLEH memanggil View::render(), Database, SettingService, GameService, atau Session.
 */
$pageTitle = (string) ($maintenanceTitle ?? 'Sedang Dalam Pemeliharaan');
$heading = (string) ($maintenanceHeading ?? 'Kami sedang melakukan pemeliharaan singkat');
$message = (string) ($maintenanceMessage ?? 'Tenang, seluruh data pesanan, dana escrow, dan saldo kamu tetap aman. Sistem kami sedang memulihkan layanan secara otomatis.');
$refreshSeconds = max(30, (int) ($retrySeconds ?? 60));
$debugInfo = isset($debugMessage) && is_string($debugMessage) && $debugMessage !== '' ? $debugMessage : null;
$esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$timestampWib = date('d M Y, H:i') . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <meta name="theme-color" content="#F4F6F9">
  <meta http-equiv="refresh" content="<?= $refreshSeconds ?>">
  <title><?= $esc($pageTitle) ?> | Titip Dulu</title>
  <link rel="icon" type="image/png" sizes="64x64" href="/favicon.png?v=4">
  <link rel="shortcut icon" type="image/png" href="/favicon.png?v=4">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script>
    (function () {
      try {
        var pref = localStorage.getItem("td_theme") || "system";
        var isDark = pref === "dark" || (pref === "system" && window.matchMedia("(prefers-color-scheme: dark)").matches);
        document.documentElement.classList.toggle("dark", isDark);
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute("content", isDark ? "#0B1120" : "#F4F6F9");
      } catch (e) {}
    })();
  </script>
  <style>
    :root {
      --bg: #F4F6F9;
      --bg-accent: #EAF2F7;
      --surface: #FFFFFF;
      --stage: #F4F6F9;
      --stage-border: #E5E9F0;
      --border: #E5E9F0;
      --ink: #111827;
      --ink-secondary: #5B6578;
      --navy: #0B3B5C;
      --emerald: #00B65E;
      --emerald-hover: #009E52;
      --emerald-soft: #E8F8F0;
      --emerald-ink: #047857;
      --amber-soft: #FEF6E7;
      --amber-border: #FDE68A;
      --amber-ink: #B45309;
      --btn-sec-bg: #F1F5F9;
      --btn-sec-hover: #E2E8F0;
      --btn-sec-ink: #0B3B5C;
      --track: #E2E8F0;
      --shadow: 0 20px 50px -24px rgba(11, 59, 92, 0.18), 0 4px 14px rgba(20, 33, 61, 0.04);
    }

    html.dark {
      --bg: #0B1120;
      --bg-accent: #102038;
      --surface: #111827;
      --stage: #162033;
      --stage-border: #243247;
      --border: #243247;
      --ink: #F1F5F9;
      --ink-secondary: #94A3B8;
      --navy: #7DD3FC;
      --emerald: #00C466;
      --emerald-hover: #00A857;
      --emerald-soft: #0B2E21;
      --emerald-ink: #34D399;
      --amber-soft: #2A200B;
      --amber-border: #6B4F14;
      --amber-ink: #FCD34D;
      --btn-sec-bg: #162033;
      --btn-sec-hover: #1E293B;
      --btn-sec-ink: #F1F5F9;
      --track: #243247;
      --shadow: 0 24px 60px -20px rgba(0, 0, 0, 0.65);
    }

    *, *::before, *::after { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      color: var(--ink);
      background:
        radial-gradient(900px 480px at 10% 0%, var(--bg-accent) 0%, transparent 65%),
        radial-gradient(700px 420px at 90% 100%, var(--emerald-soft) 0%, transparent 62%),
        var(--bg);
      -webkit-font-smoothing: antialiased;
    }

    .shell {
      width: 100%;
      max-width: 920px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 22px;
      box-shadow: var(--shadow);
      overflow: hidden;
    }

    .topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 16px 24px;
      border-bottom: 1px solid var(--border);
      flex-wrap: wrap;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--ink);
      font-weight: 800;
      font-size: 16px;
      letter-spacing: -0.02em;
    }

    .brand img, .brand svg {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      object-fit: contain;
      display: block;
    }

    .brand-accent { color: var(--emerald); }

    .topbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 6px 12px;
      border-radius: 999px;
      background: var(--amber-soft);
      border: 1px solid var(--amber-border);
      color: var(--amber-ink);
      font-size: 12px;
      font-weight: 700;
      white-space: nowrap;
    }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: currentColor;
      animation: pulse 1.8s ease-in-out infinite;
    }

    .theme-btn {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--btn-sec-bg);
      color: var(--ink-secondary);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background 0.15s ease, color 0.15s ease;
    }

    .theme-btn:hover { background: var(--btn-sec-hover); color: var(--ink); }
    .icon-sun { display: none; }
    html.dark .icon-sun { display: block; }
    html.dark .icon-moon { display: none; }

    .content {
      display: grid;
      grid-template-columns: 1fr 1.15fr;
      gap: 32px;
      padding: 36px 32px;
      align-items: center;
    }

    .stage {
      background: var(--stage);
      border: 1px solid var(--stage-border);
      border-radius: 18px;
      padding: 24px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
    }

    .stage-img, .stage-svg {
      width: 100%;
      max-width: 280px;
      height: auto;
      border-radius: 16px;
      display: block;
      animation: floatY 4.5s ease-in-out infinite;
    }

    .stage-img { aspect-ratio: 1 / 1; object-fit: cover; }

    .stage-caption {
      margin: 14px 0 0;
      font-size: 12px;
      font-weight: 600;
      color: var(--ink-secondary);
    }

    .code-label {
      margin: 0 0 8px;
      font-size: 12px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--amber-ink);
    }

    h1 {
      margin: 0 0 12px;
      font-size: 28px;
      font-weight: 800;
      line-height: 1.2;
      letter-spacing: -0.025em;
      color: var(--ink);
    }

    .desc {
      margin: 0 0 20px;
      font-size: 15px;
      line-height: 1.65;
      color: var(--ink-secondary);
    }

    .chips {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin: 0 0 20px;
    }

    .chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 11px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 600;
    }

    .chip-emerald { background: var(--emerald-soft); color: var(--emerald-ink); }
    .chip-navy { background: var(--bg-accent); color: var(--navy); }
    .chip-amber { background: var(--amber-soft); color: var(--amber-ink); }

    .refresh-box {
      margin: 0 0 22px;
      padding: 12px 14px;
      border-radius: 12px;
      background: var(--stage);
      border: 1px solid var(--border);
      font-size: 13px;
      color: var(--ink-secondary);
    }

    .refresh-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 8px;
    }

    .refresh-track {
      width: 100%;
      height: 5px;
      border-radius: 999px;
      background: var(--track);
      overflow: hidden;
    }

    .refresh-bar {
      height: 100%;
      width: 100%;
      border-radius: 999px;
      background: var(--emerald);
      transition: width 1s linear;
    }

    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin: 0 0 18px;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 44px;
      padding: 0 20px;
      border-radius: 12px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid transparent;
      transition: background 0.15s ease, transform 0.12s ease;
    }

    .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--emerald); color: #FFFFFF; }
    .btn-primary:hover { background: var(--emerald-hover); }
    .btn-secondary { background: var(--btn-sec-bg); color: var(--btn-sec-ink); border-color: var(--border); }
    .btn-secondary:hover { background: var(--btn-sec-hover); }

    .help-link { font-size: 13px; color: var(--ink-secondary); margin: 0; }
    .help-link a { color: var(--emerald); font-weight: 700; text-decoration: none; }
    .help-link a:hover { text-decoration: underline; }

    .debug {
      margin: 0 32px 24px;
      padding: 12px 14px;
      border-radius: 12px;
      background: #FEF2F2;
      border: 1px solid #FECACA;
      color: #991B1B;
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 11px;
      text-align: left;
      overflow-x: auto;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding: 14px 24px;
      border-top: 1px solid var(--border);
      background: var(--stage);
      font-size: 12px;
      color: var(--ink-secondary);
    }

    @keyframes floatY {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-6px); }
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.45; transform: scale(0.85); }
    }

    @media (max-width: 768px) {
      .content { grid-template-columns: 1fr; padding: 24px 20px; gap: 22px; text-align: center; }
      .topbar, .footer { padding: 14px 18px; }
      .debug { margin: 0 20px 20px; }
      h1 { font-size: 22px; }
      .desc { font-size: 14px; }
      .chips, .actions { justify-content: center; }
      .btn { flex: 1 1 auto; }
      .stage { padding: 18px; }
      .stage-img, .stage-svg { max-width: 210px; }
    }

    @media (prefers-reduced-motion: reduce) {
      .stage-img, .stage-svg, .dot { animation: none; }
    }
  </style>
</head>
<body>
  <main class="shell" role="main">
    <header class="topbar">
      <a href="/" class="brand" aria-label="Titip Dulu">
        <img src="/assets/logo-icon.png?v=4" alt="Logo Titip Dulu" width="36" height="36"
          onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
        <svg viewBox="0 0 64 64" fill="none" aria-hidden="true" style="display:none">
          <rect width="64" height="64" rx="16" fill="#0B2235"/>
          <path d="M21 15H39.5C47.5 15 53 21.5 53 32C53 42.5 47.5 49 39.5 49H27.5V28.5H36.5" stroke="#FFFFFF" stroke-width="5.2" stroke-linecap="square" stroke-linejoin="miter"/>
          <path d="M11 24.5H21.5V49" stroke="#FFFFFF" stroke-width="5.2" stroke-linecap="square" stroke-linejoin="miter"/>
          <path d="M31 35.5L35.2 31.8C36.3 30.8 38 30.9 39 32L42.8 36.2" stroke="#00C466" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M45 34.5L40.8 38.5C39.7 39.5 38 39.4 37 38.3L33.5 34.8" stroke="#00C466" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span>Titip <span class="brand-accent">Dulu</span></span>
      </a>

      <div class="topbar-right">
        <span class="status-pill">
          <span class="dot" aria-hidden="true"></span>
          <span>Pemeliharaan &bull; 503</span>
        </span>
        <button type="button" class="theme-btn" id="tdThemeToggle" aria-label="Ganti tema terang/gelap" title="Ganti tema">
          <svg class="icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
          <svg class="icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        </button>
      </div>
    </header>

    <section class="content">
      <div class="stage">
        <img src="/assets/error-maintenance.png?v=1" alt="Tim Titip Dulu sedang memulihkan layanan"
          class="stage-img" width="280" height="280"
          onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
        <svg viewBox="0 0 360 300" fill="none" xmlns="http://www.w3.org/2000/svg" class="stage-svg" style="display:none" role="img" aria-label="Maskot Titip Squad menjaga brankas escrow">
          <ellipse cx="180" cy="268" rx="132" ry="11" fill="#0B3B5C" opacity="0.09"/>
          <rect x="118" y="102" width="124" height="156" rx="22" fill="#0B3B5C"/>
          <rect x="132" y="116" width="96" height="128" rx="14" fill="#134E75"/>
          <circle cx="180" cy="176" r="28" fill="#00B65E"/>
          <path d="M168 176l8 8 16-16" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
          <rect x="150" y="216" width="60" height="10" rx="5" fill="#7DD3FC" opacity="0.5"/>
          <rect x="44" y="110" width="68" height="148" rx="34" fill="#8B7AF9"/>
          <rect x="58" y="84" width="10" height="34" rx="5" transform="rotate(-14 58 84)" fill="#8B7AF9"/>
          <circle cx="69" cy="150" r="10" fill="#FFFFFF"/><circle cx="91" cy="148" r="11" fill="#FFFFFF"/>
          <circle cx="71" cy="150" r="4.5" fill="#141923"/><circle cx="93" cy="148" r="4.8" fill="#141923"/>
          <circle cx="69.5" cy="148.5" r="1.5" fill="#FFFFFF"/><circle cx="91.5" cy="146.5" r="1.5" fill="#FFFFFF"/>
          <path d="M72 172 Q80 179 88 172" stroke="#312E81" stroke-width="3" stroke-linecap="round"/>
          <path d="M238 258 V178 C238 148 258 132 282 132 C306 132 326 148 326 178 V258 Z" fill="#FBBF24"/>
          <circle cx="270" cy="178" r="10" fill="#FFFFFF"/><circle cx="295" cy="176" r="10.5" fill="#FFFFFF"/>
          <circle cx="268" cy="178" r="4.5" fill="#141923"/><circle cx="293" cy="176" r="4.8" fill="#141923"/>
          <circle cx="266.5" cy="176.5" r="1.5" fill="#FFFFFF"/><circle cx="291.5" cy="174.5" r="1.5" fill="#FFFFFF"/>
          <path d="M275 198 Q283 205 291 198" stroke="#78350F" stroke-width="3" stroke-linecap="round"/>
          <circle cx="92" cy="70" r="6" fill="#00B65E" opacity="0.8"/>
          <circle cx="272" cy="86" r="5" fill="#F2A93B" opacity="0.9"/>
          <circle cx="294" cy="112" r="3.5" fill="#8B7AF9" opacity="0.8"/>
        </svg>
        <p class="stage-caption">Titip Squad sedang menjaga keamanan data kamu</p>
      </div>

      <div>
        <p class="code-label">Status 503 &bull; Pemeliharaan Otomatis</p>
        <h1><?= $esc($heading) ?></h1>
        <p class="desc"><?= $esc($message) ?></p>

        <div class="chips" aria-label="Jaminan keamanan">
          <span class="chip chip-emerald">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
            Dana Escrow Aman
          </span>
          <span class="chip chip-navy">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Data Tercatat Utuh
          </span>
          <span class="chip chip-amber">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Pemulihan Otomatis
          </span>
        </div>

        <div class="refresh-box">
          <div class="refresh-row">
            <span>Memeriksa layanan otomatis</span>
            <strong><span id="tdCountdown"><?= $refreshSeconds ?></span> detik</strong>
          </div>
          <div class="refresh-track">
            <div class="refresh-bar" id="tdProgressBar"></div>
          </div>
        </div>

        <div class="actions">
          <button type="button" class="btn btn-primary" onclick="window.location.reload()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Muat Ulang Sekarang
          </button>
          <a href="/" class="btn btn-secondary">Kembali ke Beranda</a>
        </div>

        <p class="help-link">
          Perlu bantuan mendesak? <a href="/kontak">Hubungi Tim Titip Dulu</a>
        </p>
      </div>
    </section>

    <?php if ($debugInfo !== null): ?>
      <div class="debug"><?= $esc($debugInfo) ?></div>
    <?php endif; ?>

    <footer class="footer">
      <span>&copy; Titip Dulu &bull; Rekber Jual Beli Item &amp; Akun Game</span>
      <span><?= $esc($timestampWib) ?></span>
    </footer>
  </main>

  <script>
    (function () {
      var btn = document.getElementById("tdThemeToggle");
      if (btn) {
        btn.addEventListener("click", function () {
          var nextDark = !document.documentElement.classList.contains("dark");
          document.documentElement.classList.toggle("dark", nextDark);
          try { localStorage.setItem("td_theme", nextDark ? "dark" : "light"); } catch (e) {}
          var meta = document.querySelector('meta[name="theme-color"]');
          if (meta) meta.setAttribute("content", nextDark ? "#0B1120" : "#F4F6F9");
        });
      }

      var total = <?= $refreshSeconds ?>;
      var remaining = total;
      var cd = document.getElementById("tdCountdown");
      var bar = document.getElementById("tdProgressBar");
      setInterval(function () {
        remaining = Math.max(0, remaining - 1);
        if (cd) cd.textContent = String(remaining);
        if (bar) bar.style.width = ((remaining / total) * 100).toFixed(1) + "%";
        if (remaining === 0) window.location.reload();
      }, 1000);
    })();
  </script>
</body>
</html>
