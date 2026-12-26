<?php
require_once __DIR__ . '/config/db.php';
$pdo = getDB();

$p = $pdo->query("SELECT * FROM site_profile WHERE id = 1")->fetch() ?: [];

if (isset($_GET['download_resume'])) {
    $rel = ltrim((string)($p['resume_file'] ?? 'uploads/Zameer-Resume.pdf'), '/');
    $full = __DIR__ . '/' . $rel;
    if (!is_file($full)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Resume file not found.');
    }
    header('Content-Type: application/pdf');
    $dlName = str_replace(['"', "\r", "\n"], '', basename($full));
    header('Content-Disposition: attachment; filename="' . $dlName . '"');
    header('Content-Length: ' . filesize($full));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($full);
    exit;
}

$specializations = $pdo->query("SELECT * FROM specializations ORDER BY sort_order ASC, id ASC")->fetchAll();
$projects        = $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, id ASC")->fetchAll();
$skills          = $pdo->query("SELECT * FROM skill_groups ORDER BY sort_order ASC, id ASC")->fetchAll();
$education       = $pdo->query("SELECT * FROM education ORDER BY sort_order ASC, id ASC")->fetchAll();

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function assetUrl($relPath) {
    if (!$relPath) return '';
    if (preg_match('#^https?://#i', $relPath)) return $relPath;
    $full = __DIR__ . '/' . ltrim($relPath, '/');
    $v = file_exists($full) ? filemtime($full) : time();
    return $relPath . '?v=' . $v;
}

$resumePdfUrl  = assetUrl($p['resume_file'] ?? 'uploads/Zameer-Resume.pdf');
$resumePreview = !empty($p['resume_preview']) && file_exists(__DIR__ . '/' . $p['resume_preview'])
    ? assetUrl($p['resume_preview'])
    : '';
$fullName = trim(($p['first_name'] ?? 'Zameer Ahmad') . ' ' . ($p['last_name'] ?? 'Mir'));
$seoName  = ucwords(strtolower($fullName));
$displayEmail = $p['email'] ?? 'zameermir7051@gmail.com';
$displayPhone = $p['phone'] ?? '+91 7051647544';
$displayLoc   = $p['location_short'] ?? 'Anantnag, Kashmir, India';

// Count total individual technical skills for the kinetic counter
$totalSkillItems = 0;
foreach ($skills as $g) {
    $items = array_values(array_filter(array_map('trim', explode(',', (string)($g['items'] ?? '')))));
    $totalSkillItems += count($items);
}

// Prepare JSON-safe project dataset for interactive hover previews & fullscreen case-study modal
$projectsClient = [];
foreach ($projects as $idx => $proj) {
    $highlights = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($proj['highlights'] ?? '')))));
    $tags       = array_values(array_filter(array_map('trim', explode(',', (string)($proj['tags'] ?? '')))));
    $imgUrl     = (!empty($proj['image']) && file_exists(__DIR__ . '/' . $proj['image'])) ? assetUrl($proj['image']) : '';
    $projectsClient[] = [
        'index'       => str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT),
        'title'       => (string)($proj['title'] ?? ''),
        'tagline'     => (string)($proj['tagline'] ?? ''),
        'type'        => (string)($proj['type'] ?? 'Web Application'),
        'badge'       => (string)($proj['badge'] ?? 'Featured'),
        'description' => (string)($proj['description'] ?? ''),
        'url'         => (string)($proj['url'] ?? ''),
        'display_url' => (string)($proj['display_url'] ?: ($proj['url'] ?? '')),
        'image'       => $imgUrl,
        'highlights'  => $highlights,
        'tags'        => $tags,
    ];
}

// Map each education record to its privacy-safe digital marksheet / transcript key
$eduKeys = ['graduation', 'higher_secondary', 'secondary'];
$educationClient = [];
foreach (array_values($education) as $idx => $edu) {
    $lvl = strtolower((string)($edu['level'] ?? '') . ' ' . (string)($edu['title'] ?? ''));
    if (strpos($lvl, 'higher') !== false || strpos($lvl, '12') !== false || strpos($lvl, '2019') !== false) {
        $tKey = 'higher_secondary';
    } elseif (strpos($lvl, 'secondary') !== false || strpos($lvl, '10') !== false || strpos($lvl, '2016') !== false) {
        $tKey = 'secondary';
    } elseif (strpos($lvl, 'grad') !== false || strpos($lvl, 'bca') !== false || strpos($lvl, 'bachelor') !== false) {
        $tKey = 'graduation';
    } else {
        $tKey = $eduKeys[$idx] ?? 'graduation';
    }
    $edu['transcript_key'] = $tKey;
    $educationClient[] = $edu;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= h($seoName) ?> (Zameer Mir) — Software &amp; Web Developer | Portfolio</title>
  <meta name="description" content="<?= h($seoName) ?> (Zameer Mir / Zameer Ahmad) — BCA Graduate, Software &amp; Web Developer from Kashmir, India. Skilled in Java, Python, C++, PHP, MySQL, React, Node.js, and Cloud Computing. Explore live projects, academic marks, and resume." />
  <meta name="keywords" content="Zameer Ahmad Mir, Zameer Mir, Zameer Ahmad, Zameer, Software Developer Kashmir, Web Developer Anantnag, BCA Graduate University of Kashmir, Portfolio, zameer.site.je" />
  <meta name="author" content="<?= h($seoName) ?>" />
  <meta name="robots" content="index, follow, max-image-preview:large" />
  <link rel="canonical" href="https://zameer.site.je/" />

  <!-- Open Graph / Social Sharing -->
  <meta property="og:type" content="website" />
  <meta property="og:url" content="https://zameer.site.je/" />
  <meta property="og:title" content="<?= h($seoName) ?> (Zameer Mir) — Software &amp; Web Developer" />
  <meta property="og:description" content="Official portfolio of <?= h($seoName) ?> (Zameer Mir), BCA Graduate &amp; Software/Web Developer from Kashmir, India." />
  <meta property="og:site_name" content="<?= h($seoName) ?> Portfolio" />
  <meta name="twitter:card" content="summary" />
  <meta name="twitter:title" content="<?= h($seoName) ?> (Zameer Mir) — Software &amp; Web Developer" />
  <meta name="twitter:description" content="Official portfolio of <?= h($seoName) ?> featuring live full-stack projects, skills, academic transcripts, and resume." />

  <!-- Structured Data (JSON-LD) for Google Search -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Person",
    "name": <?= json_encode($seoName, JSON_UNESCAPED_UNICODE) ?>,
    "alternateName": ["Zameer Mir", "Zameer Ahmad", "Zameer", "mirzameer"],
    "url": "https://zameer.site.je/",
    "jobTitle": "Software & Web Developer",
    "description": <?= json_encode($p['bio'] ?? 'BCA graduate and software & web developer proficient in Java, Python, C++, web development, databases, and cloud.', JSON_UNESCAPED_UNICODE) ?>,
    "alumniOf": {
      "@type": "CollegeOrUniversity",
      "name": "University of Kashmir"
    },
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "Anantnag",
      "addressRegion": "Jammu & Kashmir",
      "addressCountry": "IN"
    },
    "sameAs": <?= json_encode(array_values(array_filter([
      $p['github'] ?? '',
      $p['linkedin'] ?? '',
      $p['facebook'] ?? ''
    ])), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
  <style>
    :root {
      --obsidian: #0B0B0C;
      --obsidian-deep: #070708;
      --paper: #F2F1ED;
      --paper-line: rgba(11, 11, 12, 0.11);
      --dark-line: rgba(255, 255, 255, 0.11);
      --accent: #FF4D2E;
      --muted-dark: #7A7A7E;
      --muted-light: #71706B;
    }

    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; background: var(--obsidian); }
    body {
      margin: 0;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: var(--obsidian);
      color: #F4F3EF;
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }
    .font-mono-tech { font-family: 'JetBrains Mono', monospace; }

    /* Preloader */
    #preloader {
      position: fixed;
      inset: 0;
      z-index: 120;
      background: #080809;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 24px 28px;
      transition: transform 0.85s cubic-bezier(0.77, 0, 0.175, 1), opacity 0.6s ease;
    }
    #preloader.done {
      transform: translateY(-100%);
      opacity: 0;
      pointer-events: none;
    }
    .preloader-path {
      stroke-dasharray: 640;
      stroke-dashoffset: 640;
      animation: drawMonogram 1.15s cubic-bezier(0.65, 0, 0.35, 1) forwards;
    }
    @keyframes drawMonogram {
      to { stroke-dashoffset: 0; }
    }

    /* Adaptive Header (switches dark <-> light as you scroll sections) */
    #siteHeader {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 60;
      transition: background-color 0.35s ease, color 0.35s ease, border-color 0.35s ease;
    }
    #siteHeader.theme-dark {
      background: rgba(11, 11, 12, 0.72);
      color: #F4F3EF;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(14px);
    }
    #siteHeader.theme-light {
      background: rgba(242, 241, 237, 0.86);
      color: #0B0B0C;
      border-bottom: 1px solid rgba(11, 11, 12, 0.09);
      backdrop-filter: blur(14px);
    }
    .nav-pill-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 18px;
      border-radius: 9999px;
      font-size: 12px;
      font-weight: 500;
      letter-spacing: 0.01em;
      transition: all 0.25s ease;
    }
    .theme-dark .nav-pill-btn {
      border: 1px solid rgba(255, 255, 255, 0.25);
      color: #fff;
      background: rgba(255, 255, 255, 0.04);
    }
    .theme-dark .nav-pill-btn:hover {
      background: #fff;
      color: #0B0B0C;
      border-color: #fff;
    }
    .theme-light .nav-pill-btn {
      border: 1px solid rgba(11, 11, 12, 0.25);
      color: #0B0B0C;
      background: transparent;
    }
    .theme-light .nav-pill-btn:hover {
      background: #0B0B0C;
      color: #F2F1ED;
      border-color: #0B0B0C;
    }
    .nav-item-link {
      font-size: 13px;
      font-weight: 400;
      opacity: 0.68;
      transition: opacity 0.2s ease, color 0.2s ease;
      position: relative;
    }
    .nav-item-link:hover, .nav-item-link.active { opacity: 1; }
    .nav-item-link.active::after {
      content: '';
      position: absolute;
      left: 50%;
      bottom: -6px;
      width: 4px;
      height: 4px;
      border-radius: 9999px;
      background: var(--accent);
      transform: translateX(-50%);
    }

    /* Sticky Scroll-Driven 3D Hero + Story Stage */
    #heroStoryTrack {
      position: relative;
      height: 360vh;
      background: var(--obsidian);
    }
    @media (max-width: 768px) {
      #heroStoryTrack { height: 280vh; }
    }
    #heroStickyStage {
      position: sticky;
      top: 0;
      height: 100vh;
      width: 100%;
      overflow: hidden;
      background: var(--obsidian);
      transition: background-color 0.25s linear;
    }
    #monogramCanvas {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
    }
    .hero-statement {
      font-size: clamp(2.1rem, 4.8vw, 4.5rem);
      font-weight: 400;
      letter-spacing: -0.035em;
      line-height: 1.05;
      color: #F4F3EF;
    }
    .story-slide {
      position: absolute;
      left: clamp(20px, 5vw, 64px);
      top: 50%;
      transform: translateY(-50%);
      max-width: min(460px, 86vw);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.45s ease, transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .story-slide.is-visible {
      opacity: 1;
      transform: translateY(-50%) translateX(0);
    }
    .story-slide.is-above {
      opacity: 0;
      transform: translateY(calc(-50% - 28px));
    }
    .story-slide.is-below {
      opacity: 0;
      transform: translateY(calc(-50% + 28px));
    }

    /* Light Editorial Paper Section */
    .paper-section {
      background: var(--paper);
      color: #0B0B0C;
    }
    .editorial-h2 {
      font-size: clamp(2.25rem, 5.2vw, 4.6rem);
      font-weight: 400;
      letter-spacing: -0.038em;
      line-height: 1.04;
    }

    /* Project Rows (Drawn, then shipped) */
    .project-row {
      border-top: 1px solid var(--paper-line);
      transition: background-color 0.28s ease;
      cursor: pointer;
    }
    .project-row:last-child { border-bottom: 1px solid var(--paper-line); }
    .project-row-title {
      font-size: clamp(2rem, 5.4vw, 4.75rem);
      font-weight: 400;
      letter-spacing: -0.04em;
      line-height: 1.06;
      color: #C4C2BC;
      transition: color 0.3s ease, transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .project-row:hover .project-row-title,
    .project-row:focus-within .project-row-title {
      color: #0B0B0C;
      transform: translateX(8px);
    }
    .project-row:hover .project-row-cta {
      color: var(--accent);
    }

    /* Floating Cursor Project Preview (Desktop) */
    #floatingProjectPreview {
      position: fixed;
      top: 0;
      left: 0;
      width: 340px;
      z-index: 55;
      pointer-events: none;
      opacity: 0;
      transform: translate3d(-50%, -50%, 0) scale(0.92);
      transition: opacity 0.25s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
      box-shadow: 0 28px 70px rgba(11, 11, 12, 0.22), 0 4px 16px rgba(11, 11, 12, 0.1);
    }
    #floatingProjectPreview.active {
      opacity: 1;
    }

    /* Architectural Blueprint Grid (About & Specialization) */
    .blueprint-grid-bg {
      background-image:
        linear-gradient(to right, rgba(11, 11, 12, 0.055) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(11, 11, 12, 0.055) 1px, transparent 1px);
      background-size: 64px 64px;
    }

    /* Dark X-Ray Blueprint Section (Skills) */
    .xray-section {
      background: #09090B;
      color: #F4F3EF;
      position: relative;
      background-image:
        linear-gradient(to right, rgba(255, 77, 46, 0.075) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255, 77, 46, 0.075) 1px, transparent 1px);
      background-size: 48px 48px;
    }
    .xray-card {
      background: rgba(14, 14, 17, 0.86);
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: border-color 0.25s ease, transform 0.28s ease, box-shadow 0.28s ease;
    }
    .xray-card:hover {
      border-color: rgba(255, 77, 46, 0.55);
      transform: translateY(-3px);
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45), 0 0 0 1px rgba(255, 77, 46, 0.2);
    }
    .filter-pill-dark {
      border: 1px solid rgba(255, 255, 255, 0.16);
      color: #A0A0A6;
      background: rgba(255, 255, 255, 0.02);
      transition: all 0.2s ease;
    }
    .filter-pill-dark:hover { border-color: rgba(255, 255, 255, 0.45); color: #fff; }
    .filter-pill-dark.active {
      background: var(--accent);
      border-color: var(--accent);
      color: #fff;
    }

    /* Education Interactive Tabs (Hover preview + Click Certificate Lightbox) */
    .edu-tab {
      position: relative;
      border-top: 1px solid var(--paper-line);
      padding: 16px 12px 14px 12px;
      margin: 0 -12px;
      border-radius: 6px;
      text-align: left;
      transition: background-color 0.28s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), color 0.25s ease;
      cursor: pointer;
    }
    .edu-tab::before {
      content: '';
      position: absolute;
      top: -1px;
      left: 0;
      height: 2px;
      width: 0;
      background: var(--accent);
      transition: width 0.42s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .edu-tab:hover {
      background-color: rgba(11, 11, 12, 0.045);
      transform: translateY(-3px);
    }
    .edu-tab:hover::before,
    .edu-tab.active::before { width: 100%; }
    .edu-tab .edu-cert-hint {
      opacity: 0.45;
      transform: translateX(0);
      transition: opacity 0.25s ease, color 0.25s ease, transform 0.25s ease;
    }
    .edu-tab:hover .edu-cert-hint,
    .edu-tab.active .edu-cert-hint {
      opacity: 1;
      color: var(--accent);
      transform: translateX(2px);
    }

    /* Floating Cursor Certificate Preview (Desktop) */
    #floatingCertPreview {
      position: fixed;
      top: 0;
      left: 0;
      width: 300px;
      z-index: 65;
      pointer-events: none;
      opacity: 0;
      transform: translate3d(-50%, -50%, 0) scale(0.9);
      transition: opacity 0.24s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
      box-shadow: 0 26px 65px rgba(11, 11, 12, 0.28), 0 4px 14px rgba(11, 11, 12, 0.14);
    }
    #floatingCertPreview.active { opacity: 1; }

    /* Certificate Lightbox Pop-In */
    @keyframes certPopIn {
      from { opacity: 0; transform: scale(0.93) translateY(10px); }
      to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    .cert-modal-card {
      animation: certPopIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    /* Kinetic Counter Rows (Video 00:36–00:38 style) */
    .metric-row {
      border-top: 1px solid var(--paper-line);
      padding: clamp(22px, 3.2vw, 38px) 0;
    }
    .metric-row:last-child { border-bottom: 1px solid var(--paper-line); }
    .metric-num {
      font-size: clamp(3rem, 7.6vw, 6.8rem);
      font-weight: 300;
      letter-spacing: -0.045em;
      line-height: 0.95;
      color: #0B0B0C;
    }

    /* Reveal Animations */
    .reveal-up {
      opacity: 0;
      transform: translateY(24px);
      transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .reveal-up.in-view {
      opacity: 1;
      transform: translateY(0);
    }

    /* Modals */
    .modal-backdrop {
      background: rgba(7, 7, 8, 0.88);
      backdrop-filter: blur(12px);
    }

    /* Reduced Motion */
    @media (prefers-reduced-motion: reduce) {
      #preloader { display: none; }
      .reveal-up { opacity: 1; transform: none; transition: none; }
    }
  </style>
</head>
<body class="selection:bg-[#FF4D2E] selection:text-white">
  <div id="toastContainer" class="fixed bottom-5 right-5 z-[110] flex flex-col gap-2 pointer-events-none"></div>

  <!-- 1. ARCHITECTURAL PRELOADER (00:01–00:03) -->
  <div id="preloader" aria-hidden="true">
    <div class="flex items-center justify-between text-[11px] font-mono-tech text-zinc-500">
      <span>zameer.site.je</span>
      <span>Portfolio <?= date('Y') ?></span>
    </div>
    <div class="flex items-center justify-center">
      <svg width="110" height="110" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path class="preloader-path" d="M18 30 L58 14 L58 32 L34 62 L58 62 L58 80 L18 96 L18 78 L42 48 L18 48 Z" stroke="#F4F3EF" stroke-width="1.3" />
        <path class="preloader-path" d="M66 96 L66 30 L84 22 L92 50 L100 16 L112 22 L112 88 L98 94 L98 46 L89 72 L80 50 L80 90 Z" stroke="#F4F3EF" stroke-width="1.3" style="animation-delay:0.15s;" />
        <circle cx="60" cy="56" r="2.5" fill="#FF4D2E" />
      </svg>
    </div>
    <div class="flex items-end justify-between">
      <div id="preloaderDeg" class="text-4xl sm:text-5xl font-light tracking-tight text-white font-mono-tech">000°</div>
      <div class="text-[11px] font-mono-tech text-zinc-500">Initializing build</div>
    </div>
  </div>

  <!-- 2. ADAPTIVE MINIMAL HEADER -->
  <header id="siteHeader" class="theme-dark">
    <div class="max-w-7xl mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
      <a href="#home" class="flex items-center gap-2.5 group" aria-label="Home">
        <svg width="24" height="24" viewBox="0 0 32 32" fill="none" class="transition-transform duration-300 group-hover:rotate-12">
          <path d="M4 6H15V10.5L9.5 19H15V24H4V19.5L9.5 11H4V6Z" fill="currentColor" />
          <path d="M17.5 24V8L21.5 6L23.5 14L25.5 6L29 8V24H25.5V13.5L23.5 19.5L21.5 13.5V24H17.5Z" fill="currentColor" />
          <rect x="14.5" y="14.5" width="3" height="3" fill="#FF4D2E" />
        </svg>
        <span class="text-xs font-mono-tech tracking-wider uppercase hidden sm:inline opacity-80"><?= h($fullName) ?></span>
      </a>

      <nav class="hidden md:flex items-center gap-8">
        <a href="#work" class="nav-item-link">Work</a>
        <a href="#about" class="nav-item-link">About</a>
        <a href="#skills" class="nav-item-link">Skills</a>
        <a href="#resume" class="nav-item-link">Resume</a>
        <a href="#contact" class="nav-item-link">Contact</a>
      </nav>

      <div class="flex items-center gap-2.5">
        <button id="navResumeBtn" type="button" class="hidden sm:inline-flex text-xs opacity-75 hover:opacity-100 px-3 py-1.5 transition">
          Resume
        </button>
        <button id="navHireBtn" type="button" class="nav-pill-btn">
          <span>Get in touch</span>
          <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </button>
        <button id="mobileMenuBtn" type="button" aria-label="Menu" class="md:hidden p-2 rounded-full border border-current/20">
          <i data-lucide="menu" class="w-4 h-4"></i>
        </button>
      </div>
    </div>

    <!-- Mobile Menu -->
    <div id="mobileMenu" class="hidden md:hidden border-t border-white/10 bg-[#0B0B0C] text-white px-5 py-5 space-y-2">
      <a href="#work" class="mobile-nav-item block py-2 text-base font-light border-b border-white/10">Work</a>
      <a href="#about" class="mobile-nav-item block py-2 text-base font-light border-b border-white/10">About</a>
      <a href="#skills" class="mobile-nav-item block py-2 text-base font-light border-b border-white/10">Skills</a>
      <a href="#resume" class="mobile-nav-item block py-2 text-base font-light border-b border-white/10">Resume</a>
      <a href="#contact" class="mobile-nav-item block py-2 text-base font-light">Contact</a>
      <div class="pt-3 grid grid-cols-2 gap-2.5">
        <button id="mobileResumeBtn" type="button" class="py-2.5 rounded-full border border-white/25 text-xs font-medium">View Resume</button>
        <button id="mobileHireBtn" type="button" class="py-2.5 rounded-full bg-white text-black text-xs font-medium">Hire Me</button>
      </div>
    </div>
  </header>

  <main>
    <!-- 3. HERO + SCROLL-DRIVEN 3D WIREFRAME STORY (00:00–00:12, ZERO PROFILE IMAGE) -->
    <section id="home" data-header-theme="dark">
      <div id="heroStoryTrack">
        <div id="heroStickyStage">
          <!-- Real-time 3D Isometric ZM Monogram + Wireframe Extrusion Canvas -->
          <canvas id="monogramCanvas"></canvas>

          <!-- Top Sub-bar inside Hero -->
          <div class="relative z-10 max-w-7xl mx-auto px-5 sm:px-8 pt-20 sm:pt-24 flex items-center justify-between text-[11px] sm:text-xs text-zinc-400">
            <h1 id="heroRoleLabel" class="text-[11px] sm:text-xs font-normal tracking-wide text-zinc-300 transition-opacity duration-300"><?= h($seoName) ?> <span class="text-zinc-500">• <?= h($p['subtitle'] ?? 'Software & Web Developer') ?></span></h1>
            <span id="liveClock" class="font-mono-tech text-zinc-400">Kashmir, IST</span>
          </div>

          <!-- HERO LAYER (Visible at scroll 0% – 24%) -->
          <div id="heroOverlayLayer" class="absolute inset-0 z-10 max-w-7xl mx-auto px-5 sm:px-8 pointer-events-none flex flex-col justify-between pt-28 pb-8 sm:pb-10 transition-opacity duration-500">
            <!-- Flanking Statements -->
            <div class="my-auto grid grid-cols-1 md:grid-cols-2 items-center gap-40 sm:gap-56 md:gap-12">
              <div class="text-left">
                <p class="hero-statement">I design it.</p>
              </div>
              <div class="text-right">
                <p class="hero-statement">I build it.</p>
              </div>
            </div>

            <!-- Bottom Hero Row -->
            <div class="grid grid-cols-1 md:grid-cols-3 items-end gap-5">
              <div class="max-w-sm pointer-events-auto">
                <p class="text-xs sm:text-[13px] leading-relaxed text-zinc-300">
                  <?= h($p['bio'] ?? 'BCA graduate & software developer proficient in Java, Python, C++, full-stack web development, databases, and cloud.') ?>
                </p>
                <p class="text-[11px] font-mono-tech text-zinc-500 mt-2">
                  <?= h($fullName) ?> — <?= h($displayLoc) ?>
                </p>
              </div>

              <div class="hidden md:flex flex-col items-center justify-end text-center">
                <span class="story-deg-readout font-mono-tech text-2xl sm:text-3xl font-light text-[#FF4D2E] tracking-tight">000°</span>
                <span class="story-stage-label text-[11px] text-zinc-500 mt-1">Scroll through the work</span>
              </div>

              <div class="flex items-center justify-between md:justify-end gap-2.5 pointer-events-auto">
                <button id="heroResumeBtn" type="button" class="px-4 py-2.5 rounded-full border border-white/20 text-xs font-medium text-zinc-200 hover:border-white hover:text-white transition inline-flex items-center gap-1.5">
                  <span>Resume</span>
                  <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </button>
                <button id="heroHireBtn" type="button" class="px-5 py-2.5 rounded-full bg-[#F2F1ED] text-[#0B0B0C] text-xs font-medium hover:bg-white transition inline-flex items-center gap-2">
                  <span>Get in touch</span>
                  <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </button>
              </div>
            </div>
          </div>

          <!-- SCROLL STORY CHAPTERS (Visible at scroll 25% – 96%) -->
          <div id="storySlide1" class="story-slide is-below z-10">
            <p class="font-mono-tech text-[11px] text-zinc-500 mb-3 flex items-center gap-2">
              <span class="text-[#FF4D2E]">01</span>
              <span>•</span>
              <span>architecture</span>
            </p>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-normal tracking-tight text-white leading-[1.08]">
              Every product starts as clean logic.
            </h2>
          </div>

          <div id="storySlide2" class="story-slide is-below z-10">
            <p class="font-mono-tech text-[11px] text-zinc-500 mb-3 flex items-center gap-2">
              <span class="text-[#FF4D2E]">02</span>
              <span>•</span>
              <span>full-stack</span>
            </p>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-normal tracking-tight text-white leading-[1.08]">
              Most ideas stop at a static mockup.
            </h2>
          </div>

          <div id="storySlide3" class="story-slide is-below z-10">
            <p class="font-mono-tech text-[11px] text-zinc-500 mb-3 flex items-center gap-2">
              <span class="text-[#FF4D2E]">03</span>
              <span>•</span>
              <span>production</span>
            </p>
            <h2 class="text-3xl sm:text-4xl md:text-5xl font-normal tracking-tight text-white leading-[1.08]">
              I don't hand it over. I build it myself.
            </h2>
          </div>

          <!-- Persistent Center Bottom Degree Gauge during scroll chapters -->
          <div id="storyBottomGauge" class="pointer-events-none absolute bottom-7 left-1/2 -translate-x-1/2 z-10 text-center opacity-0 transition-opacity duration-300">
            <div class="story-deg-readout font-mono-tech text-2xl sm:text-3xl font-light text-[#FF4D2E]">000°</div>
            <div id="storyPhaseTag" class="font-mono-tech text-[11px] text-zinc-500 mt-1">↗ design</div>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. PROJECTS SHOWCASE — WARM PAPER EDITORIAL (00:12–00:21) -->
    <section id="work" data-header-theme="light" class="paper-section py-24 sm:py-32">
      <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end mb-14 sm:mb-20 reveal-up">
          <div class="lg:col-span-7">
            <h2 class="editorial-h2 text-[#0B0B0C]">Drawn, then shipped.</h2>
          </div>
          <div class="lg:col-span-5 lg:pl-8">
            <p class="text-sm sm:text-[15px] text-[#5C5B57] leading-relaxed">
              Live web applications and systems built from architecture to deployment. Hover any project to preview, or click to inspect the full build.
            </p>
          </div>
        </div>

        <div id="projectsList">
          <?php foreach ($projectsClient as $idx => $proj): ?>
            <article
              class="project-row py-7 sm:py-9 grid grid-cols-1 md:grid-cols-12 items-center gap-4 sm:gap-6"
              data-project-index="<?= $idx ?>"
              tabindex="0"
              role="button"
              aria-label="Inspect <?= h($proj['title']) ?>"
            >
              <div class="md:col-span-7 flex items-baseline gap-4 sm:gap-7">
                <span class="font-mono-tech text-xs text-[#9C9A93] shrink-0"><?= h($proj['index']) ?></span>
                <h3 class="project-row-title"><?= h($proj['title']) ?></h3>
              </div>

              <div class="md:col-span-5 md:text-right space-y-1.5 pl-8 md:pl-0">
                <p class="text-xs font-medium text-[#0B0B0C]"><?= h($proj['type']) ?></p>
                <p class="text-xs sm:text-[13px] text-[#6A6964] line-clamp-2">
                  <?= h($proj['tagline'] ?: $proj['description']) ?>
                </p>
                <div class="pt-1 inline-flex items-center gap-1.5 text-xs font-mono-tech text-[#5C5B57] project-row-cta transition-colors">
                  <span>Inspect build</span>
                  <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 5. ARCHITECTURAL BLUEPRINT — ABOUT & SPECIALIZATION (00:22–00:24) -->
    <section id="about" data-header-theme="light" class="paper-section blueprint-grid-bg relative py-24 sm:py-32 border-t border-black/10 overflow-hidden">
      <!-- Subtle Geometric Construction Lines (Video 00:23–00:24) -->
      <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-35" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice" fill="none">
        <circle cx="600" cy="350" r="180" stroke="#0B0B0C" stroke-opacity="0.14" stroke-width="1" />
        <circle cx="600" cy="350" r="290" stroke="#0B0B0C" stroke-opacity="0.09" stroke-width="1" />
        <line x1="0" y1="350" x2="1200" y2="350" stroke="#0B0B0C" stroke-opacity="0.08" />
        <line x1="600" y1="0" x2="600" y2="700" stroke="#0B0B0C" stroke-opacity="0.08" />
        <line x1="120" y1="680" x2="1080" y2="20" stroke="#0B0B0C" stroke-opacity="0.1" />
        <circle cx="600" cy="350" r="3.5" fill="#FF4D2E" />
      </svg>

      <div class="relative z-10 max-w-7xl mx-auto px-5 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-14 items-start">
          <div class="lg:col-span-5 space-y-6 reveal-up">
            <p class="font-mono-tech text-[11px] uppercase tracking-wider text-[#71706B]">
              01 • The Craft &amp; Discipline
            </p>
            <h2 class="editorial-h2 text-[#0B0B0C]">
              Clean code,<br />sharp interfaces.
            </h2>
            <p class="text-sm sm:text-base text-[#4A4945] leading-relaxed">
              <?= h($p['bio'] ?? '') ?>
            </p>
            <div class="pt-4 border-t border-black/10 grid grid-cols-2 gap-4 text-xs">
              <div>
                <p class="font-mono-tech text-[#8A8882] uppercase text-[10px]">Based in</p>
                <p class="font-medium text-[#0B0B0C] mt-1"><?= h($displayLoc) ?></p>
              </div>
              <div>
                <p class="font-mono-tech text-[#8A8882] uppercase text-[10px]">Degree</p>
                <p class="font-medium text-[#0B0B0C] mt-1">BCA, University of Kashmir</p>
              </div>
            </div>
          </div>

          <div class="lg:col-span-6 lg:col-start-7 reveal-up">
            <div class="bg-[#F7F6F2]/90 backdrop-blur-sm border border-black/10 p-7 sm:p-10 space-y-7">
              <div class="flex items-center justify-between border-b border-black/10 pb-4">
                <span class="font-mono-tech text-xs text-[#71706B]">SPECIALIZATION MATRIX</span>
                <span class="font-mono-tech text-xs text-[#FF4D2E]">ANGLE • 26.6°</span>
              </div>

              <div class="space-y-6">
                <?php foreach ($specializations as $idx => $spec):
                  $pct = max(0, min(100, (int)$spec['percent']));
                ?>
                  <div class="spec-bar-item" data-percent="<?= $pct ?>">
                    <div class="flex items-baseline justify-between mb-2">
                      <span class="text-sm sm:text-base font-medium text-[#0B0B0C]">
                        <span class="font-mono-tech text-xs text-[#9C9A93] mr-2.5"><?= str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <?= h($spec['label']) ?>
                      </span>
                      <span class="font-mono-tech text-sm text-[#0B0B0C]"><?= $pct ?>%</span>
                    </div>
                    <div class="h-[3px] w-full bg-black/10 overflow-hidden">
                      <div class="spec-bar-fill h-full bg-[#FF4D2E] transition-all duration-1000 ease-out" style="width: 0%;"></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="pt-3 flex items-center justify-between text-[11px] font-mono-tech text-[#71706B]">
                <span>01 • Design to Production</span>
                <span>Status: Open to Work</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 6. DARK X-RAY BLUEPRINT — SKILLS & STACK (00:25–00:28) -->
    <section id="skills" data-header-theme="dark" class="xray-section py-24 sm:py-32 border-t border-white/10">
      <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end mb-12 reveal-up">
          <div class="lg:col-span-7">
            <p class="font-mono-tech text-[11px] uppercase tracking-wider text-[#FF4D2E] mb-3">
              02 • Technical Architecture
            </p>
            <h2 class="editorial-h2 text-white">
              One developer.<br /><span class="text-zinc-500">Both sides of the stack.</span>
            </h2>
          </div>
          <div class="lg:col-span-5 flex flex-wrap lg:justify-end gap-2" id="skillFilters">
            <button type="button" data-filter="all" class="filter-pill-dark active px-4 py-1.5 rounded-full text-xs font-mono-tech">All</button>
            <button type="button" data-filter="languages" class="filter-pill-dark px-4 py-1.5 rounded-full text-xs font-mono-tech">Languages</button>
            <button type="button" data-filter="web-mobile" class="filter-pill-dark px-4 py-1.5 rounded-full text-xs font-mono-tech">Web &amp; Mobile</button>
            <button type="button" data-filter="db-cloud" class="filter-pill-dark px-4 py-1.5 rounded-full text-xs font-mono-tech">DB &amp; Cloud</button>
            <button type="button" data-filter="tools" class="filter-pill-dark px-4 py-1.5 rounded-full text-xs font-mono-tech">Tools</button>
          </div>
        </div>

        <div id="skillsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          <?php foreach ($skills as $idx => $grp):
            $items = array_values(array_filter(array_map('trim', explode(',', (string)$grp['items']))));
          ?>
            <div class="skill-card xray-card p-6 sm:p-7 flex flex-col justify-between gap-6 reveal-up" data-category="<?= h($grp['category']) ?>">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <span class="font-mono-tech text-[11px] text-[#FF4D2E]"><?= str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                  <h3 class="text-base sm:text-lg font-medium text-white mt-1"><?= h($grp['title']) ?></h3>
                </div>
                <span class="w-9 h-9 border border-white/15 flex items-center justify-center text-zinc-400 shrink-0">
                  <i data-lucide="<?= h($grp['icon'] ?: 'code-2') ?>" class="w-4 h-4"></i>
                </span>
              </div>

              <div class="flex flex-wrap gap-2">
                <?php foreach ($items as $item): ?>
                  <span class="px-3 py-1.5 text-xs font-mono-tech text-zinc-200 bg-white/[0.04] border border-white/10">
                    <?= h($item) ?>
                  </span>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- 7. EDUCATION TABS, RESUME & KINETIC COUNTERS — WARM PAPER (00:30–00:38) -->
    <section id="resume" data-header-theme="light" class="paper-section py-24 sm:py-32">
      <div class="max-w-7xl mx-auto px-5 sm:px-8 space-y-24">

        <!-- Interactive Education Switcher (Video 00:30–00:35 style) -->
        <div class="reveal-up">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start min-h-[210px]">
            <div class="lg:col-span-7">
              <div class="text-4xl text-[#FF4D2E] font-serif leading-none mb-3">“</div>
              <h2 id="eduActiveTitle" class="text-3xl sm:text-5xl font-normal tracking-tight text-[#0B0B0C] leading-[1.08]">
                <?= h($education[0]['title'] ?? 'Bachelor of Computer Applications (BCA)') ?>
              </h2>
            </div>
            <div class="lg:col-span-5 lg:pt-8 space-y-4">
              <p id="eduActiveInst" class="text-sm sm:text-base text-[#4A4945] leading-relaxed">
                <?= h($education[0]['institution'] ?? 'GDC Boys Anantnag, University of Kashmir') ?>
              </p>
              <div id="eduActiveMeta" class="font-mono-tech text-xs text-[#71706B]">
                <?= h(($education[0]['level'] ?? 'Undergraduate') . ' • ' . ($education[0]['period'] ?? '2020 – 2024')) ?>
              </div>
              <div id="eduActiveCoursework" class="flex flex-wrap gap-1.5 pt-1"></div>
              <div class="pt-2">
                <button id="eduActiveCertBtn" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-black/20 text-xs font-mono-tech text-[#0B0B0C] hover:bg-[#0B0B0C] hover:text-[#F2F1ED] transition">
                  <i data-lucide="award" class="w-3.5 h-3.5 text-[#FF4D2E]"></i>
                  <span>View Marks &amp; Transcript</span>
                  <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mt-12">
            <?php foreach ($educationClient as $idx => $edu): ?>
              <button
                type="button"
                class="edu-tab <?= $idx === 0 ? 'active' : '' ?>"
                data-edu-index="<?= $idx ?>"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="truncate">
                    <span class="font-mono-tech text-[11px] text-[#8A8882] mr-2">
                      <?= str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT) ?> / <?= str_pad((string)count($educationClient), 2, '0', STR_PAD_LEFT) ?>
                    </span>
                    <span class="text-sm font-medium text-[#0B0B0C]"><?= h($edu['level'] ?: $edu['period']) ?></span>
                  </div>
                  <span class="edu-cert-hint font-mono-tech text-[10px] shrink-0 inline-flex items-center gap-1">
                    Marks <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                  </span>
                </div>
                <p class="text-xs text-[#71706B] mt-1.5 truncate"><?= h($edu['period']) ?></p>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Clean Resume Bar (No Portrait, Crisp Actions + Cookie-Safe PDF Download) -->
        <div class="border border-black/15 bg-[#EAE9E4] p-7 sm:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6 reveal-up">
          <div class="space-y-1.5">
            <p class="font-mono-tech text-[11px] uppercase tracking-wider text-[#FF4D2E]">Curriculum Vitae</p>
            <h3 class="text-2xl sm:text-3xl font-normal tracking-tight text-[#0B0B0C]">
              <?= h(basename($p['resume_file'] ?? 'Zameer-Resume.pdf')) ?>
            </h3>
            <p class="text-xs sm:text-sm text-[#5C5B57]">
              Up-to-date resume covering education, technical stack, and shipped projects.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button id="sectionResumeViewBtn" type="button" class="px-5 py-3 rounded-full border border-black/25 text-xs font-medium text-[#0B0B0C] hover:bg-[#0B0B0C] hover:text-white transition inline-flex items-center gap-2">
              <i data-lucide="eye" class="w-4 h-4"></i>
              <span>Preview Resume</span>
            </button>
            <a href="index.php?download_resume=1" class="download-resume-btn px-6 py-3 rounded-full bg-[#0B0B0C] text-[#F2F1ED] text-xs font-medium hover:bg-[#FF4D2E] transition inline-flex items-center gap-2">
              <i data-lucide="download" class="w-4 h-4"></i>
              <span>Download PDF</span>
            </a>
          </div>
        </div>

        <!-- Monumental Kinetic Counters (Video 00:36–00:38 style) -->
        <div class="pt-4">
          <div class="metric-row flex items-end justify-between gap-4 reveal-up">
            <div class="metric-num"><span class="count-up" data-target="<?= max(1, count($projects)) ?>">0</span>+</div>
            <div class="text-right">
              <p class="text-sm sm:text-base font-medium text-[#0B0B0C]">Shipped Projects</p>
              <p class="font-mono-tech text-[11px] text-[#71706B]">Live &amp; Production</p>
            </div>
          </div>

          <div class="metric-row flex items-end justify-between gap-4 reveal-up">
            <div class="text-left">
              <p class="text-sm sm:text-base font-medium text-[#0B0B0C]">Technologies</p>
              <p class="font-mono-tech text-[11px] text-[#71706B]">Languages, Web, DB &amp; Cloud</p>
            </div>
            <div class="metric-num"><span class="count-up" data-target="<?= max(12, $totalSkillItems) ?>">0</span>+</div>
          </div>

          <div class="metric-row flex items-end justify-between gap-4 reveal-up">
            <div class="metric-num"><span class="count-up" data-target="2024">2020</span></div>
            <div class="text-right">
              <p class="text-sm sm:text-base font-medium text-[#0B0B0C]">BCA Graduate</p>
              <p class="font-mono-tech text-[11px] text-[#71706B]">University of Kashmir</p>
            </div>
          </div>

          <div class="metric-row flex items-end justify-between gap-4 reveal-up">
            <div class="text-left">
              <p class="text-sm sm:text-base font-medium text-[#0B0B0C]">Availability</p>
              <p class="font-mono-tech text-[11px] text-[#71706B]">Full-time &amp; Freelance</p>
            </div>
            <div class="metric-num"><span class="count-up" data-target="100">0</span>%</div>
          </div>
        </div>

      </div>
    </section>

    <!-- 8. MONUMENTAL OBSIDIAN FOOTER & CONTACT (00:40–00:42, ZERO ADMIN LINKS) -->
    <footer id="contact" data-header-theme="dark" class="bg-[#080809] text-white pt-16 sm:pt-24 pb-12 border-t border-white/10">
      <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <!-- Status Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4 pb-12 border-b border-white/10 text-xs text-zinc-400">
          <div class="flex items-center gap-2.5">
            <span class="w-2 h-2 rounded-full bg-[#FF4D2E] animate-pulse"></span>
            <span>Open for software roles &amp; freelance builds</span>
          </div>
          <span class="font-mono-tech text-zinc-500"><?= h($displayLoc) ?> • IST (UTC+5:30)</span>
        </div>

        <!-- Giant Two-Tone Headline -->
        <div class="py-14 sm:py-20 space-y-8 reveal-up">
          <h2 class="text-5xl sm:text-7xl md:text-[5.5rem] font-normal tracking-[-0.04em] leading-[0.98]">
            <span class="block text-white">Something</span>
            <span class="block text-zinc-500 sm:pl-16 md:pl-32">worth building?</span>
          </h2>

          <div class="flex flex-wrap items-center gap-4 pt-4">
            <a href="mailto:<?= h($displayEmail) ?>" class="group inline-flex items-center gap-3.5 text-xl sm:text-3xl md:text-4xl font-light tracking-tight text-white hover:text-[#FF4D2E] transition break-all">
              <span class="w-3.5 h-3.5 bg-white group-hover:bg-[#FF4D2E] transition rotate-45 shrink-0"></span>
              <span><?= h($displayEmail) ?></span>
            </a>
            <button type="button" data-copy-text="<?= h($displayEmail) ?>" class="copy-trigger px-3 py-1 rounded-full border border-white/15 text-[11px] font-mono-tech text-zinc-400 hover:text-white hover:border-white/40 transition">
              Copy
            </button>
          </div>
        </div>

        <!-- Inline Contact Form (Wired to MySQL + ntfy + Email/Telegram) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 py-12 border-t border-white/10 reveal-up">
          <div class="lg:col-span-5 space-y-5">
            <p class="font-mono-tech text-[11px] uppercase tracking-wider text-[#FF4D2E]">Direct Message</p>
            <h3 class="text-2xl font-normal tracking-tight text-white">Send a note directly.</h3>
            <p class="text-sm text-zinc-400 leading-relaxed">
              Have a project, role, or collaboration in mind? Drop a message here and I'll receive an instant notification.
            </p>
            <div class="pt-2 flex flex-wrap gap-3">
              <button id="contactHireModalBtn" type="button" class="px-5 py-2.5 rounded-full bg-[#F2F1ED] text-[#0B0B0C] text-xs font-medium hover:bg-white transition inline-flex items-center gap-2">
                <span>Open Hire Form</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </button>
              <?php if (!empty($p['whatsapp'])): ?>
                <a href="https://wa.me/<?= h($p['whatsapp']) ?>" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 rounded-full border border-white/20 text-xs font-medium text-zinc-200 hover:border-white hover:text-white transition inline-flex items-center gap-2">
                  <span>WhatsApp</span>
                  <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <div class="lg:col-span-7">
            <form id="contactForm" class="space-y-4">
              <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off" />
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input id="cName" type="text" required placeholder="Your Name *" class="w-full px-4 py-3 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-[#FF4D2E] transition" />
                <input id="cEmail" type="email" required placeholder="Your Email *" class="w-full px-4 py-3 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-[#FF4D2E] transition" />
              </div>
              <input id="cPhone" type="text" placeholder="Phone / WhatsApp (Optional)" class="w-full px-4 py-3 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-[#FF4D2E] transition" />
              <textarea id="cMessage" rows="4" required placeholder="Tell me about your project or opportunity *" class="w-full px-4 py-3 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-[#FF4D2E] transition"></textarea>
              <button id="cSubmitBtn" type="submit" class="px-6 py-3 rounded-full bg-white text-black text-xs font-medium hover:bg-[#FF4D2E] hover:text-white transition inline-flex items-center gap-2">
                <span>Send Message</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </button>
            </form>
            <div id="contactStatusBox" class="hidden mt-4 p-4 text-xs border"></div>
          </div>
        </div>

        <!-- Bottom 4-Column Navigation Grid (Video 00:41–00:42 style) -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 pt-12 border-t border-white/10 text-xs">
          <div class="space-y-2.5">
            <p class="font-mono-tech text-[10px] uppercase tracking-wider text-zinc-500 mb-3">Explore</p>
            <a href="#home" class="block text-zinc-300 hover:text-white transition">Home</a>
            <a href="#work" class="block text-zinc-300 hover:text-white transition">Work</a>
            <a href="#about" class="block text-zinc-300 hover:text-white transition">About</a>
            <a href="#skills" class="block text-zinc-300 hover:text-white transition">Skills</a>
            <a href="#resume" class="block text-zinc-300 hover:text-white transition">Resume</a>
          </div>

          <div class="space-y-2.5">
            <p class="font-mono-tech text-[10px] uppercase tracking-wider text-zinc-500 mb-3">Connect</p>
            <?php if (!empty($p['github'])): ?><a href="<?= h($p['github']) ?>" target="_blank" rel="noopener noreferrer" class="block text-zinc-300 hover:text-white transition">GitHub</a><?php endif; ?>
            <?php if (!empty($p['linkedin'])): ?><a href="<?= h($p['linkedin']) ?>" target="_blank" rel="noopener noreferrer" class="block text-zinc-300 hover:text-white transition">LinkedIn</a><?php endif; ?>
            <?php if (!empty($p['facebook'])): ?><a href="<?= h($p['facebook']) ?>" target="_blank" rel="noopener noreferrer" class="block text-zinc-300 hover:text-white transition">Facebook</a><?php endif; ?>
            <?php if (!empty($p['whatsapp'])): ?><a href="https://wa.me/<?= h($p['whatsapp']) ?>" target="_blank" rel="noopener noreferrer" class="block text-zinc-300 hover:text-white transition">WhatsApp</a><?php endif; ?>
          </div>

          <div class="space-y-2.5">
            <p class="font-mono-tech text-[10px] uppercase tracking-wider text-zinc-500 mb-3">Contact</p>
            <a href="mailto:<?= h($displayEmail) ?>" class="block text-zinc-300 hover:text-white transition break-all"><?= h($displayEmail) ?></a>
            <a href="tel:<?= h(preg_replace('/\s+/', '', $displayPhone)) ?>" class="block text-zinc-300 hover:text-white transition"><?= h($displayPhone) ?></a>
            <p class="text-zinc-500"><?= h($p['location_full'] ?: $displayLoc) ?></p>
          </div>

          <div class="flex flex-col justify-between items-start md:items-end gap-4">
            <button id="footerHireBtn" type="button" class="px-5 py-2.5 rounded-full bg-[#F2F1ED] text-[#0B0B0C] text-xs font-medium hover:bg-white transition inline-flex items-center gap-2">
              <span>Get in touch</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </button>
            <p class="text-[11px] font-mono-tech text-zinc-600">
              &copy; <?= date('Y') ?> <?= h($fullName) ?>
            </p>
          </div>
        </div>
      </div>
    </footer>
  </main>

  <!-- FLOATING PROJECT HOVER PREVIEW CARD (Desktop only) -->
  <div id="floatingProjectPreview" class="hidden lg:block bg-[#0E0E11] text-white border border-black/15 overflow-hidden">
    <div id="fpVisual" class="h-44 bg-[#141418] relative overflow-hidden flex flex-col justify-between p-5">
      <div class="flex items-center justify-between text-[10px] font-mono-tech text-zinc-400">
        <span id="fpBadge" class="text-[#FF4D2E] uppercase">FEATURED</span>
        <span id="fpUrl" class="truncate max-w-[190px]"></span>
      </div>
      <div>
        <p id="fpTitle" class="text-lg font-medium text-white leading-tight"></p>
        <p id="fpTagline" class="text-xs text-zinc-400 mt-1 line-clamp-2"></p>
      </div>
    </div>
    <div class="px-4 py-3 bg-[#F7F6F2] text-[#0B0B0C] flex items-center justify-between text-[11px] font-mono-tech">
      <span id="fpType">Web Application</span>
      <span class="text-[#FF4D2E]">Click to inspect ↗</span>
    </div>
  </div>

  <!-- FULLSCREEN PROJECT CASE-STUDY MODAL (Video 00:17–00:21 style) -->
  <div id="projectModal" class="hidden fixed inset-0 z-[80] modal-backdrop flex items-center justify-center p-3 sm:p-6">
    <div class="w-full max-w-4xl bg-[#0B0B0C] border border-white/15 text-white max-h-[90vh] flex flex-col overflow-hidden">
      <div class="px-5 sm:px-7 py-4 border-b border-white/10 flex items-center justify-between text-xs font-mono-tech">
        <div class="flex items-center gap-3">
          <span id="pmCounter" class="text-[#FF4D2E]">01 / 01</span>
          <span id="pmHeaderTitle" class="text-zinc-300 uppercase">PROJECT</span>
        </div>
        <button id="closeProjectModalBtn" type="button" class="text-zinc-400 hover:text-white tracking-wider">CLOSE ✕</button>
      </div>

      <div class="flex-1 overflow-y-auto p-6 sm:p-9 space-y-7">
        <div id="pmImageWrap" class="hidden border border-white/10 bg-black overflow-hidden aspect-video">
          <img id="pmImage" src="" alt="" class="w-full h-full object-cover" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-8">
          <div class="md:col-span-7 space-y-4">
            <span id="pmBadge" class="inline-block font-mono-tech text-[11px] uppercase text-[#FF4D2E]">FEATURED</span>
            <h3 id="pmTitle" class="text-3xl sm:text-4xl font-normal tracking-tight text-white"></h3>
            <p id="pmDescription" class="text-sm text-zinc-300 leading-relaxed"></p>
          </div>
          <div class="md:col-span-5 space-y-5 border-t md:border-t-0 md:border-l border-white/10 pt-5 md:pt-0 md:pl-7">
            <div>
              <p class="font-mono-tech text-[10px] uppercase text-zinc-500 mb-2.5">Key Highlights</p>
              <ul id="pmHighlights" class="space-y-2 text-xs text-zinc-300"></ul>
            </div>
            <div>
              <p class="font-mono-tech text-[10px] uppercase text-zinc-500 mb-2.5">Stack</p>
              <div id="pmTags" class="flex flex-wrap gap-1.5"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="px-5 sm:px-7 py-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-4 text-xs font-mono-tech">
          <button id="pmPrevBtn" type="button" class="text-zinc-400 hover:text-white transition">← PREV</button>
          <button id="pmNextBtn" type="button" class="text-zinc-400 hover:text-white transition">NEXT →</button>
        </div>
        <div class="flex items-center gap-2.5">
          <button id="pmCopyBtn" type="button" class="px-4 py-2 rounded-full border border-white/20 text-xs font-mono-tech text-zinc-300 hover:text-white hover:border-white transition">Copy URL</button>
          <a id="pmVisitLink" href="#" target="_blank" rel="noopener noreferrer" class="px-5 py-2 rounded-full bg-[#F2F1ED] text-[#0B0B0C] text-xs font-medium hover:bg-[#FF4D2E] hover:text-white transition inline-flex items-center gap-1.5">
            <span>Open Live Site</span>
            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- HIRE ME MODAL -->
  <div id="hireModal" class="hidden fixed inset-0 z-[85] modal-backdrop flex items-center justify-center p-4">
    <div class="w-full max-w-xl bg-[#0B0B0C] border border-white/15 text-white max-h-[92vh] flex flex-col overflow-hidden">
      <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between">
        <div>
          <p class="font-mono-tech text-[10px] uppercase text-[#FF4D2E]">Start a Conversation</p>
          <h3 class="text-lg font-medium text-white mt-0.5">Hire <?= h($fullName) ?></h3>
        </div>
        <button id="closeHireModalBtn" type="button" class="p-1.5 text-zinc-400 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <form id="hireForm" class="p-6 space-y-4 overflow-y-auto">
        <input type="text" name="website_hp" class="hidden" tabindex="-1" autocomplete="off" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <input id="hName" type="text" required placeholder="Your Name *" class="w-full px-3.5 py-2.5 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:border-[#FF4D2E] focus:outline-none" />
          <input id="hEmail" type="email" required placeholder="Email Address *" class="w-full px-3.5 py-2.5 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:border-[#FF4D2E] focus:outline-none" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <select id="hType" class="w-full px-3.5 py-2.5 bg-[#0B0B0C] border border-white/15 text-sm text-white">
            <option value="Full-Time Software / Web Role">Full-Time Role</option>
            <option value="Freelance Web Development">Freelance Web Development</option>
            <option value="Frontend / UI Design">Frontend / UI Design</option>
            <option value="Mobile / Cloud / DB Project">Mobile / Cloud / DB Project</option>
          </select>
          <select id="hBudget" class="w-full px-3.5 py-2.5 bg-[#0B0B0C] border border-white/15 text-sm text-white">
            <option value="Discuss on Call">Budget: Discuss on Call</option>
            <option value="Entry-Level CTC">Entry-Level / Graduate CTC</option>
            <option value="Under ₹15,000">Under &#8377;15,000</option>
            <option value="₹15,000 – ₹50,000">&#8377;15,000 – &#8377;50,000</option>
            <option value="₹50,000+">&#8377;50,000+</option>
          </select>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <input id="hCompany" type="text" placeholder="Company / Organization (Optional)" class="w-full px-3.5 py-2.5 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:border-[#FF4D2E] focus:outline-none" />
          <select id="hTimeline" class="w-full px-3.5 py-2.5 bg-[#0B0B0C] border border-white/15 text-sm text-white">
            <option value="Immediate / ASAP">Timeline: Immediate / ASAP</option>
            <option value="Within 2–4 Weeks">Within 2–4 Weeks</option>
            <option value="1–3 Months">1–3 Months</option>
            <option value="Flexible">Flexible</option>
          </select>
        </div>
        <textarea id="hBrief" rows="3" required placeholder="Tell me about the role or project *" class="w-full px-3.5 py-2.5 bg-white/[0.03] border border-white/15 text-sm text-white placeholder-zinc-500 focus:border-[#FF4D2E] focus:outline-none"></textarea>
        <div id="hireStatusBox" class="hidden p-3.5 text-xs border"></div>
        <div class="flex flex-wrap gap-2.5 pt-3 border-t border-white/10">
          <button id="hSubmitBtn" type="submit" class="px-5 py-2.5 rounded-full bg-white text-black text-xs font-medium hover:bg-[#FF4D2E] hover:text-white transition inline-flex items-center gap-1.5">
            <span>Submit Hire Request</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </button>
          <a href="https://wa.me/<?= h($p['whatsapp'] ?? '917051647544') ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-full border border-white/20 text-xs font-medium text-zinc-200 hover:border-white transition inline-flex items-center gap-1.5">
            <span>WhatsApp Directly</span>
            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- RESUME VIEWER MODAL (Lazy-loaded, zero auto-download popup on mobile) -->
  <div id="resumeModal" class="hidden fixed inset-0 z-[90] modal-backdrop flex items-center justify-center p-3 sm:p-5">
    <div class="w-full max-w-4xl bg-[#0B0B0C] border border-white/15 h-[90vh] flex flex-col overflow-hidden">
      <div class="px-5 py-3.5 border-b border-white/10 flex flex-wrap items-center justify-between gap-3">
        <h3 class="font-mono-tech text-xs sm:text-sm text-white"><?= h(basename($p['resume_file'] ?? 'Zameer-Resume.pdf')) ?></h3>
        <div class="flex items-center gap-2">
          <a href="index.php?download_resume=1" class="download-resume-btn px-4 py-1.5 rounded-full bg-white text-black text-xs font-medium hover:bg-[#FF4D2E] hover:text-white transition inline-flex items-center gap-1.5">
            <i data-lucide="download" class="w-3.5 h-3.5"></i> Download PDF
          </a>
          <a href="<?= h($resumePdfUrl) ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full border border-white/20 text-xs text-zinc-200 hover:border-white transition">Open Tab</a>
          <button id="closeResumeModalBtn" type="button" class="p-1.5 text-zinc-400 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
      </div>
      <div class="flex-1 bg-[#070708] overflow-auto">
        <iframe id="resumePdfFrame" data-src="<?= h($resumePdfUrl) ?>" title="Resume PDF" class="hidden w-full h-full border-0"></iframe>
        <div id="resumeMobileView" class="hidden p-4 flex flex-col items-center gap-4">
          <?php if ($resumePreview): ?>
            <img src="<?= h($resumePreview) ?>" alt="Resume Preview" class="w-full max-w-2xl h-auto shadow-2xl" />
          <?php else: ?>
            <div class="text-center py-14 space-y-3">
              <i data-lucide="file-text" class="w-10 h-10 text-[#FF4D2E] mx-auto"></i>
              <p class="text-sm text-white font-medium">PDF Resume Ready</p>
              <p class="text-xs text-zinc-400">Tap Download PDF or Open Tab above to view your resume.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- FLOATING MARKS HOVER PREVIEW CARD (Desktop, Privacy-Safe) -->
  <div id="floatingCertPreview" class="hidden lg:block bg-[#0E0E11] text-white border border-black/20 overflow-hidden rounded-sm">
    <div class="p-4 space-y-3">
      <div class="flex items-center justify-between text-[10px] font-mono-tech">
        <span id="fcBadge" class="text-[#FF4D2E] uppercase">ACADEMIC RECORD</span>
        <span id="fcPeriod" class="text-zinc-400"></span>
      </div>
      <div>
        <div id="fcHeadline" class="text-2xl font-light tracking-tight text-white"></div>
        <div id="fcSub" class="text-[11px] font-mono-tech text-zinc-400 mt-0.5"></div>
      </div>
      <ul id="fcList" class="space-y-1.5 pt-2 border-t border-white/10 text-[11px] text-zinc-300"></ul>
    </div>
    <div class="px-4 py-2.5 bg-[#F7F6F2] text-[#0B0B0C] flex items-center justify-between text-[10px] font-mono-tech">
      <span id="fcLabel" class="truncate">Transcript</span>
      <span class="text-[#FF4D2E] shrink-0 ml-2">Click for full marks ↗</span>
    </div>
  </div>

  <!-- DIGITAL ACADEMIC TRANSCRIPT & MARKS MODAL (Privacy-Safe, No Images) -->
  <div id="certModal" class="hidden fixed inset-0 z-[95] modal-backdrop flex items-center justify-center p-3 sm:p-6">
    <div class="cert-modal-card w-full max-w-4xl bg-[#0B0B0C] border border-white/15 text-white max-h-[92vh] flex flex-col overflow-hidden">
      <div class="px-5 sm:px-7 py-4 border-b border-white/10 flex items-center justify-between gap-3 text-xs font-mono-tech">
        <div class="flex items-center gap-3 min-w-0">
          <span id="cmCounter" class="text-[#FF4D2E] shrink-0">01 / 03</span>
          <span id="cmTitle" class="text-zinc-200 uppercase truncate">Academic Transcript</span>
        </div>
        <button id="closeCertModalBtn" type="button" class="text-zinc-400 hover:text-white tracking-wider shrink-0">CLOSE ✕</button>
      </div>

      <div class="flex-1 overflow-y-auto p-5 sm:p-8 space-y-6">
        <!-- Header & KPI Strip -->
        <div class="space-y-4">
          <div>
            <p id="cmSubtitle" class="text-xl sm:text-2xl font-normal tracking-tight text-white"></p>
            <p id="cmInst" class="text-xs sm:text-sm text-zinc-400 mt-1"></p>
          </div>
          <div id="cmKpis" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
        </div>

        <!-- Optional Semester Filter Pills (Graduation only) -->
        <div id="cmSemFilters" class="hidden flex flex-wrap gap-2 pt-1"></div>

        <!-- Subject Marks / Grades Breakdown -->
        <div id="cmBody" class="space-y-5"></div>
      </div>

      <div class="px-5 sm:px-7 py-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 text-xs font-mono-tech">
        <div class="flex items-center gap-5">
          <button id="cmPrevBtn" type="button" class="text-zinc-400 hover:text-white transition">← PREV</button>
          <button id="cmNextBtn" type="button" class="text-zinc-400 hover:text-white transition">NEXT →</button>
        </div>
        <span id="cmMeta" class="text-zinc-400 truncate"></span>
      </div>
    </div>
  </div>

  <script>
    const PROJECTS_DATA = <?= json_encode($projectsClient, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    const EDUCATION_DATA = <?= json_encode($educationClient, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    const TRANSCRIPTS_DATA = {"graduation": {"key": "graduation", "label": "Graduation", "subtitle": "Bachelor of Computer Applications (Honours) — Regular Mode", "institution": "Govt. Degree College Boys Anantnag • University of Kashmir", "period": "Batch 2020 – 2024 • Declared Aug 2024", "finalHeadline": "6.47 CGPA", "finalSub": "64.70% • 148 Credits", "hoverBadge": "958 / 148 Credit Points", "hoverHighlights": ["Sem 1 SGPA: 8.27 (A+ in Discrete Structures)", "A+ in Web Developer (WDP)-I • A in C/C++ & Internet Tech", "B in Cloud Computing, Java, Data Structures & Project Work"], "kpis": [{"label": "Final CGPA", "value": "6.47"}, {"label": "Percentage", "value": "64.70%"}, {"label": "Credits Earned", "value": "148"}, {"label": "Credit Points", "value": "958"}], "mode": "semesters", "semesters": [{"name": "Semester 1", "sgpa": "8.27", "credits": 22, "points": 182, "courses": [{"code": "EVS120", "name": "Environmental Studies", "cr": 4, "grade": "A", "gp": 8, "cp": 32}, {"code": "BCA120C1", "name": "Programming Fundamentals Using C / C++", "cr": 6, "grade": "A", "gp": 8, "cp": 48}, {"code": "BCA120C2", "name": "Discrete Structures", "cr": 6, "grade": "A+", "gp": 9, "cp": 54}, {"code": "ST120", "name": "Statistics: Descriptive Statistics", "cr": 6, "grade": "A", "gp": 8, "cp": 48}]}, {"name": "Semester 2", "sgpa": "6.54", "credits": 22, "points": 144, "courses": [{"code": "ECS220", "name": "English Communication Skills", "cr": 4, "grade": "C", "gp": 6, "cp": 24}, {"code": "PIJ216", "name": "Programming in Java", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "BCA220", "name": "Computer System Architecture", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "ST220", "name": "Statistics: Probability Theory & Distributions", "cr": 6, "grade": "C", "gp": 6, "cp": 36}]}, {"name": "Semester 3", "sgpa": "6.64", "credits": 28, "points": 186, "courses": [{"code": "CNS320", "name": "Computer Networks", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "DAS320", "name": "Data Structure", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "OS320", "name": "Operating Systems", "cr": 6, "grade": "C", "gp": 6, "cp": 36}, {"code": "ST320", "name": "Statistics", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "WDP320", "name": "Web Developer (WDP)-I", "cr": 4, "grade": "A+", "gp": 9, "cp": 36}]}, {"name": "Semester 4", "sgpa": "5.21", "credits": 28, "points": 146, "courses": [{"code": "DBM420", "name": "Database Management System", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "DAA420", "name": "Design and Analysis of Algorithms", "cr": 6, "grade": "C", "gp": 6, "cp": 36}, {"code": "SWE420", "name": "Software Engineering", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "ST420", "name": "Statistics", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "DMG418S", "name": "Disaster Management (Skill Course)", "cr": 4, "grade": "P", "gp": 5, "cp": 20}]}, {"name": "Semester 5", "sgpa": "6.25", "credits": 24, "points": 150, "courses": [{"code": "ITH520", "name": "Internet Technologies", "cr": 6, "grade": "A", "gp": 8, "cp": 48}, {"code": "TOC520", "name": "Theory of Computation", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "DMD521", "name": "Data Mining", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "ISD520", "name": "Information Security", "cr": 6, "grade": "P", "gp": 5, "cp": 30}]}, {"name": "Semester 6", "sgpa": "6.25", "credits": 24, "points": 150, "courses": [{"code": "AI620", "name": "Artificial Intelligence", "cr": 6, "grade": "P", "gp": 5, "cp": 30}, {"code": "CG620", "name": "Computer Graphics", "cr": 6, "grade": "C", "gp": 6, "cp": 36}, {"code": "CCD620", "name": "Cloud Computing", "cr": 6, "grade": "B", "gp": 7, "cp": 42}, {"code": "DPWD620", "name": "Dissertation / Project Work", "cr": 6, "grade": "B", "gp": 7, "cp": 42}]}]}, "higher_secondary": {"key": "higher_secondary", "label": "Higher-Secondary School", "subtitle": "Higher Secondary Part Two (Class 12th — Science)", "institution": "Govt. Higher Secondary School Hakura • JKBOSE", "period": "Annual 2019", "finalHeadline": "346 / 500", "finalSub": "69.20% • First Division", "hoverBadge": "Science Stream • First Division", "hoverHighlights": ["Computer Science: 83 / 100 (Theory 54 + Practical 29)", "General English: 80 / 100", "Physics: 69 / 100 • Mathematics: 59 / 100 • Chemistry: 55 / 100"], "kpis": [{"label": "Total Marks", "value": "346 / 500"}, {"label": "Percentage", "value": "69.20%"}, {"label": "Division", "value": "First Division"}, {"label": "Stream", "value": "Science (CS)"}], "mode": "marks", "subjects": [{"name": "Computer Science", "theory": "54", "practical": "29 (9+20)", "total": 83, "max": 100}, {"name": "General English", "theory": "80", "practical": "—", "total": 80, "max": 100}, {"name": "Physics", "theory": "40", "practical": "29 (10+19)", "total": 69, "max": 100}, {"name": "Mathematics", "theory": "59", "practical": "—", "total": 59, "max": 100}, {"name": "Chemistry", "theory": "27", "practical": "28 (9+19)", "total": 55, "max": 100}], "footerTotal": {"obtained": 346, "max": 500, "note": "First Division • 69.20%"}}, "secondary": {"key": "secondary", "label": "Secondary School", "subtitle": "Secondary School Examination (Class 10th)", "institution": "Public Model High School Hakura • JKBOSE", "period": "Annual Regular 2016", "finalHeadline": "433 / 500", "finalSub": "9.20 CAGP • Grade A2", "hoverBadge": "86.60% • Qualified", "hoverHighlights": ["Grade A1 (10 GP) in English, Mathematics & Urdu", "Science: Grade A2 (Theory A2, Practical A1 • 09 GP)", "Social Science: Grade B2 (07 GP) • 433 / 500 Total"], "kpis": [{"label": "Total Marks", "value": "433 / 500"}, {"label": "Percentage", "value": "86.60%"}, {"label": "CAGP", "value": "9.20"}, {"label": "Overall Grade", "value": "A2 (Qualified)"}], "mode": "grades", "subjects": [{"name": "English", "detail": "Grade Point 10", "grade": "A1", "gp": "10"}, {"name": "Mathematics", "detail": "Grade Point 10", "grade": "A1", "gp": "10"}, {"name": "Urdu", "detail": "Grade Point 10", "grade": "A1", "gp": "10"}, {"name": "Science", "detail": "Theory: A2 • Practical: A1", "grade": "A2", "gp": "09"}, {"name": "Social Science", "detail": "Grade Point 07", "grade": "B2", "gp": "07"}], "footerTotal": {"marks": "433 / 500 (86.60%)", "cagp": "9.20", "grade": "A2 • Qualified"}}};

    function showToast(msg, isError = false) {
      const c = document.getElementById('toastContainer');
      const d = document.createElement('div');
      d.className = 'pointer-events-auto px-4 py-3 border text-xs font-mono-tech text-white shadow-2xl ' +
        (isError ? 'bg-[#1a0a09] border-[#FF4D2E]' : 'bg-[#0E0E11] border-white/25');
      d.textContent = msg;
      c.appendChild(d);
      setTimeout(() => d.remove(), 3500);
    }

    async function sendInquiry(payload, statusBox, btn, formEl) {
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.textContent = 'Sending...';
      try {
        const res = await fetch('api/submit_inquiry.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        statusBox.classList.remove('hidden');
        if (data.ok) {
          statusBox.className = 'mt-4 p-4 border border-emerald-500/40 bg-emerald-500/10 text-xs text-emerald-200';
          statusBox.textContent = data.message;
          showToast(data.message);
          formEl.reset();
        } else {
          statusBox.className = 'mt-4 p-4 border border-[#FF4D2E]/60 bg-[#FF4D2E]/10 text-xs text-red-200';
          statusBox.textContent = data.error || 'Could not send message.';
          showToast(data.error || 'Submission failed', true);
        }
      } catch (err) {
        statusBox.classList.remove('hidden');
        statusBox.className = 'mt-4 p-4 border border-[#FF4D2E]/60 bg-[#FF4D2E]/10 text-xs text-red-200';
        statusBox.textContent = 'Network error. Please try again or email directly.';
        showToast('Network error', true);
      } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }

    /* =========================================================================
       REAL-TIME 3D ISOMETRIC "ZM" MONOGRAM & WIREFRAME ENGINE (HTML5 Canvas)
       Replicates the sculptural rotating 3D monogram + wireframe extrusion
       and scroll-scrubbed dark-to-light transition from the reference video.
       ========================================================================= */
    function initMonogram3D() {
      const canvas = document.getElementById('monogramCanvas');
      const track  = document.getElementById('heroStoryTrack');
      const stage  = document.getElementById('heroStickyStage');
      if (!canvas || !track || !stage) return;
      const ctx = canvas.getContext('2d');

      let W = 0, H = 0, DPR = Math.min(window.devicePixelRatio || 1, 2);
      function resize() {
        W = stage.clientWidth;
        H = stage.clientHeight;
        canvas.width  = W * DPR;
        canvas.height = H * DPR;
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
      }
      resize();
      window.addEventListener('resize', resize);

      // 2D Polygons for geometric Z and M blocks (centered around 0,0)
      const shapes = [
        // Stylized architectural "Z" (left slab)
        [
          [-1.55, -1.25], [-0.22, -1.25], [-0.22, -0.78],
          [-0.98,  0.48], [-0.22,  0.48], [-0.22,  1.05],
          [-1.55,  1.05], [-1.55,  0.58], [-0.78, -0.68],
          [-1.55, -0.68]
        ],
        // Stylized architectural "M" (right interlocking slab)
        [
          [ 0.16,  1.25], [ 0.16, -0.95], [ 0.62, -1.18],
          [ 0.90, -0.20], [ 1.18, -1.18], [ 1.62, -0.95],
          [ 1.62,  1.25], [ 1.18,  1.25], [ 1.18, -0.18],
          [ 0.90,  0.58], [ 0.62, -0.18], [ 0.62,  1.25]
        ]
      ];

      // Build extruded 3D faces for each polygon
      const depth = 0.56;
      function buildExtruded(poly, zOff = 0) {
        const front = poly.map(([x, y]) => [x, y, depth / 2 + zOff]);
        const back  = poly.map(([x, y]) => [x, y, -depth / 2 + zOff]);
        const faces = [];
        faces.push({ pts: front, type: 'front' });
        faces.push({ pts: back.slice().reverse(), type: 'back' });
        for (let i = 0; i < poly.length; i++) {
          const j = (i + 1) % poly.length;
          faces.push({
            pts: [front[i], front[j], back[j], back[i]],
            type: 'side'
          });
        }
        return faces;
      }

      const solidFaces = [...buildExtruded(shapes[0]), ...buildExtruded(shapes[1])];

      let mouseX = 0, mouseY = 0, curMX = 0, curMY = 0;
      window.addEventListener('mousemove', e => {
        mouseX = (e.clientX / window.innerWidth - 0.5) * 2;
        mouseY = (e.clientY / window.innerHeight - 0.5) * 2;
      });

      function rotate3D([x, y, z], rx, ry, rz) {
        // Rotate Y
        let x1 = x * Math.cos(ry) - z * Math.sin(ry);
        let z1 = x * Math.sin(ry) + z * Math.cos(ry);
        // Rotate X
        let y2 = y * Math.cos(rx) - z1 * Math.sin(rx);
        let z2 = y * Math.sin(rx) + z1 * Math.cos(rx);
        // Rotate Z
        let x3 = x1 * Math.cos(rz) - y2 * Math.sin(rz);
        let y3 = x1 * Math.sin(rz) + y2 * Math.cos(rz);
        return [x3, y3, z2];
      }

      function faceNormal(pts) {
        const [a, b, c] = pts;
        const ux = b[0] - a[0], uy = b[1] - a[1], uz = b[2] - a[2];
        const vx = c[0] - a[0], vy = c[1] - a[1], vz = c[2] - a[2];
        const nx = uy * vz - uz * vy;
        const ny = uz * vx - ux * vz;
        const nz = ux * vy - uy * vx;
        const len = Math.hypot(nx, ny, nz) || 1;
        return [nx / len, ny / len, nz / len];
      }

      const heroOverlay = document.getElementById('heroOverlayLayer');
      const storyGauge  = document.getElementById('storyBottomGauge');
      const phaseTag    = document.getElementById('storyPhaseTag');
      const degEls      = document.querySelectorAll('.story-deg-readout');
      const slides      = [
        document.getElementById('storySlide1'),
        document.getElementById('storySlide2'),
        document.getElementById('storySlide3')
      ];

      let scrollProgress = 0;
      function updateScroll() {
        const rect = track.getBoundingClientRect();
        const total = Math.max(1, track.offsetHeight - window.innerHeight);
        scrollProgress = Math.max(0, Math.min(1, -rect.top / total));

        // Degree readout 000° -> 180°
        const deg = Math.round(scrollProgress * 180);
        const degText = String(deg).padStart(3, '0') + '°';
        degEls.forEach(el => el.textContent = degText);

        // Hero vs Story Layer visibility
        if (scrollProgress < 0.16) {
          heroOverlay.style.opacity = String(1 - scrollProgress / 0.16);
          storyGauge.style.opacity = '0';
        } else {
          heroOverlay.style.opacity = '0';
          storyGauge.style.opacity = scrollProgress > 0.96 ? '0' : '1';
        }

        // Story chapter slides
        const activeIdx = scrollProgress < 0.18 ? -1 : (scrollProgress < 0.44 ? 0 : (scrollProgress < 0.70 ? 1 : 2));
        slides.forEach((el, i) => {
          el.classList.remove('is-visible', 'is-above', 'is-below');
          if (i === activeIdx) el.classList.add('is-visible');
          else if (i < activeIdx) el.classList.add('is-above');
          else el.classList.add('is-below');
        });

        if (phaseTag) {
          if (scrollProgress < 0.45) phaseTag.textContent = '↗ wireframe';
          else if (scrollProgress < 0.75) phaseTag.textContent = '↗ architecture';
          else phaseTag.textContent = '↗ production';
        }

        // Smooth background fade from Obsidian (#0B0B0C) -> Warm Paper (#F2F1ED) at the end (0.84 -> 1.0)
        if (scrollProgress > 0.84) {
          const t = (scrollProgress - 0.84) / 0.16;
          const r = Math.round(11 + (242 - 11) * t);
          const g = Math.round(11 + (241 - 11) * t);
          const b = Math.round(12 + (237 - 12) * t);
          stage.style.backgroundColor = `rgb(${r},${g},${b})`;
        } else {
          stage.style.backgroundColor = '#0B0B0C';
        }
      }
      window.addEventListener('scroll', updateScroll, { passive: true });
      updateScroll();

      let t = 0;
      function render() {
        t += 0.012;
        curMX += (mouseX - curMX) * 0.06;
        curMY += (mouseY - curMY) * 0.06;

        ctx.clearRect(0, 0, W, H);

        const cx = W * 0.5;
        const cy = H * 0.5;
        const baseScale = Math.min(W, H) * (W < 640 ? 0.155 : 0.195);

        // Volumetric spotlight glow behind monogram (shifts right-top like reference)
        const lightFade = scrollProgress > 0.84 ? Math.max(0, 1 - (scrollProgress - 0.84) / 0.16) : 1;
        if (lightFade > 0.02) {
          const gx = cx + baseScale * 0.85 + curMX * 35;
          const gy = cy - baseScale * 0.55 + curMY * 25;
          const grad = ctx.createRadialGradient(gx, gy, 4, gx, gy, baseScale * 2.4);
          grad.addColorStop(0, `rgba(255, 255, 255, ${0.42 * lightFade})`);
          grad.addColorStop(0.28, `rgba(235, 232, 224, ${0.14 * lightFade})`);
          grad.addColorStop(1, 'rgba(11, 11, 12, 0)');
          ctx.fillStyle = grad;
          ctx.fillRect(0, 0, W, H);
        }

        // Scroll-driven rotation + subtle ambient hover
        const rx = -0.34 + curMY * 0.22 + Math.sin(scrollProgress * Math.PI) * 0.42;
        const ry = -0.42 + curMX * 0.32 + scrollProgress * Math.PI * 1.15 + Math.sin(t) * 0.06;
        const rz = -0.14 + scrollProgress * 0.45;

        // Wireframe blend peaks in middle of scroll story (0.22 -> 0.64)
        const wireIntensity = scrollProgress > 0.18 && scrollProgress < 0.72
          ? Math.sin(((scrollProgress - 0.18) / 0.54) * Math.PI)
          : 0;

        // Draw trailing wireframe blueprint echo layers (just like 00:04–00:06)
        const echoCount = 3;
        for (let e = echoCount; e >= 1; e--) {
          const offset = e * 0.26;
          ctx.strokeStyle = `rgba(255, 255, 255, ${(0.09 + wireIntensity * 0.16) * (1 - e * 0.22) * lightFade})`;
          ctx.lineWidth = 0.85;
          shapes.forEach(poly => {
            ctx.beginPath();
            poly.forEach(([x, y], idx) => {
              const p = rotate3D([x + offset * 1.15, y - offset * 0.55, -depth * 0.7 - offset], rx, ry, rz);
              const persp = 6.5 / (6.5 - p[2]);
              const sx = cx + p[0] * baseScale * persp;
              const sy = cy + p[1] * baseScale * persp;
              if (idx === 0) ctx.moveTo(sx, sy);
              else ctx.lineTo(sx, sy);
            });
            ctx.closePath();
            ctx.stroke();
          });
        }

        // Project and depth-sort solid faces
        const projected = solidFaces.map(f => {
          const rPts = f.pts.map(pt => rotate3D(pt, rx, ry, rz));
          const avgZ = rPts.reduce((s, p) => s + p[2], 0) / rPts.length;
          const n = faceNormal(rPts);
          const screenPts = rPts.map(p => {
            const persp = 6.5 / (6.5 - p[2]);
            return [cx + p[0] * baseScale * persp, cy + p[1] * baseScale * persp];
          });
          return { screenPts, avgZ, n, type: f.type };
        });

        projected.sort((a, b) => a.avgZ - b.avgZ);

        // Light vector from top-right-front
        const L = [0.55, -0.5, 0.66];
        const solidAlpha = Math.max(0.08, 1 - wireIntensity * 0.88) * (scrollProgress > 0.94 ? Math.max(0, 1 - (scrollProgress - 0.94) / 0.06) : 1);

        projected.forEach(f => {
          ctx.beginPath();
          f.screenPts.forEach(([x, y], i) => {
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
          });
          ctx.closePath();

          if (solidAlpha > 0.1) {
            const dot = Math.max(0, f.n[0] * L[0] + f.n[1] * L[1] + f.n[2] * L[2]);
            const shade = Math.round(115 + dot * 135);
            ctx.fillStyle = `rgba(${shade}, ${shade}, ${Math.min(255, shade + 2)}, ${solidAlpha})`;
            ctx.fill();
          }

          const edgeAlpha = wireIntensity > 0.1
            ? (0.28 + wireIntensity * 0.55)
            : 0.14;
          ctx.strokeStyle = `rgba(255, 255, 255, ${edgeAlpha * lightFade})`;
          ctx.lineWidth = wireIntensity > 0.2 ? 1.05 : 0.7;
          ctx.stroke();
        });

        // Subtle vermilion center crosshair dot
        ctx.fillStyle = `rgba(255, 77, 46, ${0.85 * lightFade})`;
        ctx.beginPath();
        ctx.arc(cx, cy, 2.5, 0, Math.PI * 2);
        ctx.fill();

        requestAnimationFrame(render);
      }
      requestAnimationFrame(render);
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();

      // 1. Preloader animation (000° -> 180°)
      const preloader = document.getElementById('preloader');
      const preDeg    = document.getElementById('preloaderDeg');
      let pVal = 0;
      const preTimer = setInterval(() => {
        pVal += 9;
        if (pVal >= 180) {
          pVal = 180;
          clearInterval(preTimer);
          setTimeout(() => preloader.classList.add('done'), 220);
        }
        preDeg.textContent = String(pVal).padStart(3, '0') + '°';
      }, 45);

      // 2. Live IST Clock
      const clockEl = document.getElementById('liveClock');
      function tickClock() {
        try {
          const now = new Date();
          const fmt = new Intl.DateTimeFormat('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
          }).format(now);
          if (clockEl) clockEl.textContent = `Kashmir • ${fmt} IST`;
        } catch (e) {}
      }
      tickClock();
      setInterval(tickClock, 1000);

      // 3. Init 3D Monogram Engine
      initMonogram3D();

      // 4. Adaptive Header Dark/Light Theme Switcher
      const header = document.getElementById('siteHeader');
      const themedSections = document.querySelectorAll('[data-header-theme]');
      function updateHeaderTheme() {
        const y = window.scrollY + 40;
        let currentTheme = 'dark';
        themedSections.forEach(sec => {
          if (sec.offsetTop <= y) {
            currentTheme = sec.dataset.headerTheme;
          }
        });
        header.classList.toggle('theme-dark', currentTheme === 'dark');
        header.classList.toggle('theme-light', currentTheme === 'light');
      }
      window.addEventListener('scroll', updateHeaderTheme, { passive: true });
      updateHeaderTheme();

      // 5. Scroll Reveal + Specialization Bars + Kinetic Count-Up Numbers
      const revealObs = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('in-view');

          // Animate specialization bars inside
          entry.target.querySelectorAll('.spec-bar-item').forEach(bar => {
            const fill = bar.querySelector('.spec-bar-fill');
            if (fill) fill.style.width = bar.dataset.percent + '%';
          });

          // Animate count-up numbers inside
          entry.target.querySelectorAll('.count-up').forEach(el => {
            if (el.dataset.counted) return;
            el.dataset.counted = '1';
            const target = parseInt(el.dataset.target, 10) || 0;
            const start = target > 1900 ? target - 20 : 0;
            const duration = 900;
            const startTime = performance.now();
            function step(now) {
              const prog = Math.min(1, (now - startTime) / duration);
              const eased = 1 - Math.pow(1 - prog, 3);
              el.textContent = Math.round(start + (target - start) * eased);
              if (prog < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
          });
        });
      }, { threshold: 0.18 });
      document.querySelectorAll('.reveal-up').forEach(el => revealObs.observe(el));

      // 6. Floating Cursor Project Preview & Fullscreen Case-Study Modal
      const fp = document.getElementById('floatingProjectPreview');
      const fpVisual = document.getElementById('fpVisual');
      let fpTargetX = 0, fpTargetY = 0, fpCurX = 0, fpCurY = 0, fpVisible = false;

      function animateFP() {
        fpCurX += (fpTargetX - fpCurX) * 0.14;
        fpCurY += (fpTargetY - fpCurY) * 0.14;
        if (fp) {
          fp.style.transform = `translate3d(${fpCurX + 24}px, ${fpCurY - 90}px, 0) scale(${fpVisible ? 1 : 0.92})`;
        }
        requestAnimationFrame(animateFP);
      }
      animateFP();

      window.addEventListener('mousemove', e => {
        fpTargetX = e.clientX;
        fpTargetY = e.clientY;
      });

      let currentProjIdx = 0;
      const openM = id => { document.getElementById(id).classList.remove('hidden'); document.body.style.overflow = 'hidden'; };
      const closeM = id => { document.getElementById(id).classList.add('hidden'); document.body.style.overflow = ''; };

      function openProjectModal(idx) {
        if (!PROJECTS_DATA.length) return;
        currentProjIdx = (idx + PROJECTS_DATA.length) % PROJECTS_DATA.length;
        const p = PROJECTS_DATA[currentProjIdx];
        document.getElementById('pmCounter').textContent = `${p.index} / ${String(PROJECTS_DATA.length).padStart(2, '0')}`;
        document.getElementById('pmHeaderTitle').textContent = p.title;
        document.getElementById('pmBadge').textContent = `${p.badge} • ${p.type}`;
        document.getElementById('pmTitle').textContent = p.title;
        document.getElementById('pmDescription').textContent = p.description || p.tagline;

        const imgWrap = document.getElementById('pmImageWrap');
        const imgEl = document.getElementById('pmImage');
        if (p.image) {
          imgEl.src = p.image;
          imgEl.alt = p.title;
          imgWrap.classList.remove('hidden');
        } else {
          imgWrap.classList.add('hidden');
        }

        const hlList = document.getElementById('pmHighlights');
        hlList.innerHTML = '';
        (p.highlights.length ? p.highlights : ['Responsive modern architecture', 'Live production deployment']).forEach(h => {
          const li = document.createElement('li');
          li.className = 'flex items-start gap-2';
          li.innerHTML = '<span class="text-[#FF4D2E] mt-0.5">→</span><span></span>';
          li.querySelector('span:last-child').textContent = h;
          hlList.appendChild(li);
        });

        const tagsWrap = document.getElementById('pmTags');
        tagsWrap.innerHTML = '';
        p.tags.forEach(tag => {
          const sp = document.createElement('span');
          sp.className = 'px-2.5 py-1 text-[11px] font-mono-tech bg-white/5 border border-white/10 text-zinc-300';
          sp.textContent = tag;
          tagsWrap.appendChild(sp);
        });

        const visitLink = document.getElementById('pmVisitLink');
        const copyBtn = document.getElementById('pmCopyBtn');
        if (p.url) {
          visitLink.href = p.url;
          visitLink.classList.remove('hidden');
          copyBtn.dataset.copyUrl = p.url;
          copyBtn.classList.remove('hidden');
        } else {
          visitLink.classList.add('hidden');
          copyBtn.classList.add('hidden');
        }

        openM('projectModal');
      }

      document.querySelectorAll('.project-row').forEach(row => {
        const idx = parseInt(row.dataset.projectIndex, 10);
        const proj = PROJECTS_DATA[idx];
        row.addEventListener('mouseenter', () => {
          if (!proj || !fp) return;
          document.getElementById('fpBadge').textContent = proj.badge || 'PROJECT';
          document.getElementById('fpUrl').textContent = proj.display_url || '';
          document.getElementById('fpTitle').textContent = proj.title;
          document.getElementById('fpTagline').textContent = proj.tagline || proj.description;
          document.getElementById('fpType').textContent = proj.type || 'Web App';
          if (proj.image) {
            fpVisual.style.backgroundImage = `linear-gradient(to top, rgba(11,11,12,0.9), rgba(11,11,12,0.25)), url('${proj.image}')`;
            fpVisual.style.backgroundSize = 'cover';
            fpVisual.style.backgroundPosition = 'center';
          } else {
            fpVisual.style.backgroundImage = 'radial-gradient(circle at 80% 20%, rgba(255,77,46,0.22), #141418 70%)';
          }
          fpVisible = true;
          fp.classList.add('active');
        });
        row.addEventListener('mouseleave', () => {
          fpVisible = false;
          if (fp) fp.classList.remove('active');
        });
        row.addEventListener('click', () => openProjectModal(idx));
        row.addEventListener('keydown', e => {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openProjectModal(idx); }
        });
      });

      document.getElementById('closeProjectModalBtn').addEventListener('click', () => closeM('projectModal'));
      document.getElementById('pmPrevBtn').addEventListener('click', () => openProjectModal(currentProjIdx - 1));
      document.getElementById('pmNextBtn').addEventListener('click', () => openProjectModal(currentProjIdx + 1));
      document.getElementById('pmCopyBtn').addEventListener('click', e => {
        const u = e.currentTarget.dataset.copyUrl;
        if (u) navigator.clipboard?.writeText(u).then(() => showToast('Project URL copied'));
      });

      // 7. Interactive Education Tabs + Hover Marks Summary + Digital Transcript Modal
      let activeEduIdx = 0;
      let activeSemFilter = 'all';
      const fcEl = document.getElementById('floatingCertPreview');
      let fcVisible = false, fcCurX = 0, fcCurY = 0;

      function animateFC() {
        fcCurX += (fpTargetX - fcCurX) * 0.16;
        fcCurY += (fpTargetY - fcCurY) * 0.16;
        if (fcEl) {
          const x = Math.min(window.innerWidth - 320, Math.max(16, fcCurX + 20));
          const y = Math.max(16, fcCurY - 250);
          fcEl.style.transform = `translate3d(${x}px, ${y}px, 0) scale(${fcVisible ? 1 : 0.92})`;
        }
        requestAnimationFrame(animateFC);
      }
      animateFC();

      function getTranscriptFor(idx) {
        const edu = EDUCATION_DATA[idx];
        const fallbackKeys = ['graduation', 'higher_secondary', 'secondary'];
        const key = (edu && edu.transcript_key) || fallbackKeys[idx] || 'graduation';
        return TRANSCRIPTS_DATA[key] || TRANSCRIPTS_DATA.graduation;
      }

      function renderEducationTab(idx) {
        const edu = EDUCATION_DATA[idx];
        if (!edu) return;
        activeEduIdx = idx;
        const tr = getTranscriptFor(idx);
        document.getElementById('eduActiveTitle').textContent = edu.title || tr.subtitle || '';
        document.getElementById('eduActiveInst').textContent  = edu.institution || tr.institution || '';
        document.getElementById('eduActiveMeta').textContent  =
          [edu.level, edu.period, tr ? (tr.finalHeadline + ' (' + tr.finalSub + ')') : ''].filter(Boolean).join(' • ');
        const cwWrap = document.getElementById('eduActiveCoursework');
        cwWrap.innerHTML = '';
        const items = (edu.coursework || '').split(',').map(s => s.trim()).filter(Boolean);
        items.forEach(c => {
          const sp = document.createElement('span');
          sp.className = 'px-2.5 py-1 text-[11px] font-mono-tech bg-black/[0.06] text-[#3A3935]';
          sp.textContent = c;
          cwWrap.appendChild(sp);
        });
        document.querySelectorAll('.edu-tab').forEach((btn, i) => btn.classList.toggle('active', i === idx));
      }

      function renderTranscriptBody(tr) {
        const body = document.getElementById('cmBody');
        const semFilters = document.getElementById('cmSemFilters');
        body.innerHTML = '';

        if (tr.mode === 'semesters') {
          semFilters.classList.remove('hidden');
          semFilters.innerHTML = '';
          const pills = [{ id: 'all', label: 'All 6 Semesters' }].concat(
            tr.semesters.map((s, i) => ({ id: String(i), label: `${s.name} (${s.sgpa})` }))
          );
          pills.forEach(pl => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'px-3 py-1.5 rounded-full text-[11px] font-mono-tech border transition ' +
              (activeSemFilter === pl.id
                ? 'bg-[#FF4D2E] border-[#FF4D2E] text-white'
                : 'border-white/15 text-zinc-400 hover:border-white/40 hover:text-white');
            b.textContent = pl.label;
            b.addEventListener('click', () => { activeSemFilter = pl.id; renderTranscriptBody(tr); });
            semFilters.appendChild(b);
          });

          const list = activeSemFilter === 'all'
            ? tr.semesters
            : [tr.semesters[parseInt(activeSemFilter, 10)]].filter(Boolean);

          list.forEach(sem => {
            const card = document.createElement('div');
            card.className = 'border border-white/10 bg-white/[0.02] overflow-hidden';
            let rowsHtml = sem.courses.map(c => {
              const gColor = (c.grade === 'A+' || c.grade === 'A') ? 'text-[#FF4D2E] font-semibold' : (c.grade === 'B' ? 'text-white' : 'text-zinc-300');
              return `<tr class="border-t border-white/[0.07]">
                <td class="py-2.5 px-3 font-mono-tech text-[11px] text-zinc-400 whitespace-nowrap">${c.code}</td>
                <td class="py-2.5 px-3 text-xs sm:text-sm text-zinc-100">${c.name}</td>
                <td class="py-2.5 px-3 font-mono-tech text-xs text-zinc-400 text-center">${c.cr}</td>
                <td class="py-2.5 px-3 font-mono-tech text-xs text-center ${gColor}">${c.grade}</td>
                <td class="py-2.5 px-3 font-mono-tech text-xs text-zinc-300 text-center">${c.gp}</td>
                <td class="py-2.5 px-3 font-mono-tech text-xs text-zinc-200 text-right">${c.cp}</td>
              </tr>`;
            }).join('');

            card.innerHTML = `
              <div class="px-4 py-2.5 bg-white/[0.04] border-b border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs font-mono-tech">
                <span class="text-white font-medium">${sem.name}</span>
                <span class="text-zinc-400">Credits: <strong class="text-white">${sem.credits}</strong> • Points: <strong class="text-white">${sem.points}</strong> • SGPA: <strong class="text-[#FF4D2E]">${sem.sgpa}</strong></span>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                  <thead>
                    <tr class="text-[10px] font-mono-tech uppercase text-zinc-500">
                      <th class="py-2 px-3">Code</th>
                      <th class="py-2 px-3">Course</th>
                      <th class="py-2 px-3 text-center">Cr</th>
                      <th class="py-2 px-3 text-center">Grade</th>
                      <th class="py-2 px-3 text-center">GP</th>
                      <th class="py-2 px-3 text-right">CP</th>
                    </tr>
                  </thead>
                  <tbody>${rowsHtml}</tbody>
                </table>
              </div>`;
            body.appendChild(card);
          });

          const totalBar = document.createElement('div');
          totalBar.className = 'p-4 border border-[#FF4D2E]/40 bg-[#FF4D2E]/[0.07] flex flex-wrap items-center justify-between gap-3 text-xs font-mono-tech';
          totalBar.innerHTML = `<span class="text-zinc-200 uppercase">Cumulative Final Performance</span><span class="text-white">Credits: <strong>148</strong> • Points: <strong>958</strong> • CGPA: <strong class="text-[#FF4D2E]">6.47</strong> (64.70%)</span>`;
          body.appendChild(totalBar);

        } else if (tr.mode === 'marks') {
          semFilters.classList.add('hidden');
          const rowsHtml = tr.subjects.map(s => `
            <tr class="border-t border-white/[0.07]">
              <td class="py-3 px-4 text-xs sm:text-sm text-white font-medium">${s.name}</td>
              <td class="py-3 px-4 font-mono-tech text-xs text-zinc-300 text-center">${s.theory}</td>
              <td class="py-3 px-4 font-mono-tech text-xs text-zinc-400 text-center">${s.practical}</td>
              <td class="py-3 px-4 font-mono-tech text-xs text-right">
                <span class="${s.total >= 80 ? 'text-[#FF4D2E] font-semibold' : 'text-white'}">${s.total}</span>
                <span class="text-zinc-500"> / ${s.max}</span>
              </td>
            </tr>`).join('');

          body.innerHTML = `
            <div class="border border-white/10 bg-white/[0.02] overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-white/[0.04] text-[10px] font-mono-tech uppercase text-zinc-400">
                    <th class="py-2.5 px-4">Subject</th>
                    <th class="py-2.5 px-4 text-center">Theory</th>
                    <th class="py-2.5 px-4 text-center">Practical</th>
                    <th class="py-2.5 px-4 text-right">Total Marks</th>
                  </tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
                <tfoot>
                  <tr class="border-t border-[#FF4D2E]/40 bg-[#FF4D2E]/[0.07] font-mono-tech text-xs">
                    <td colspan="3" class="py-3 px-4 text-zinc-200 uppercase">Final Result — ${tr.footerTotal.note}</td>
                    <td class="py-3 px-4 text-right text-white font-semibold">${tr.footerTotal.obtained} / ${tr.footerTotal.max}</td>
                  </tr>
                </tfoot>
              </table>
            </div>`;

        } else if (tr.mode === 'grades') {
          semFilters.classList.add('hidden');
          const rowsHtml = tr.subjects.map(s => `
            <tr class="border-t border-white/[0.07]">
              <td class="py-3 px-4 text-xs sm:text-sm text-white font-medium">${s.name}</td>
              <td class="py-3 px-4 text-xs text-zinc-400">${s.detail}</td>
              <td class="py-3 px-4 font-mono-tech text-xs text-center ${s.grade === 'A1' ? 'text-[#FF4D2E] font-semibold' : 'text-white'}">${s.grade}</td>
              <td class="py-3 px-4 font-mono-tech text-xs text-right text-zinc-200">${s.gp} / 10</td>
            </tr>`).join('');

          body.innerHTML = `
            <div class="border border-white/10 bg-white/[0.02] overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="bg-white/[0.04] text-[10px] font-mono-tech uppercase text-zinc-400">
                    <th class="py-2.5 px-4">Subject</th>
                    <th class="py-2.5 px-4">Breakdown</th>
                    <th class="py-2.5 px-4 text-center">Grade</th>
                    <th class="py-2.5 px-4 text-right">Grade Point</th>
                  </tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
                <tfoot>
                  <tr class="border-t border-[#FF4D2E]/40 bg-[#FF4D2E]/[0.07] font-mono-tech text-xs">
                    <td colspan="2" class="py-3 px-4 text-zinc-200 uppercase">Final Marks: ${tr.footerTotal.marks}</td>
                    <td class="py-3 px-4 text-center text-[#FF4D2E] font-semibold">${tr.footerTotal.grade}</td>
                    <td class="py-3 px-4 text-right text-white font-semibold">CAGP ${tr.footerTotal.cagp}</td>
                  </tr>
                </tfoot>
              </table>
            </div>`;
        }
      }

      function openCertModal(idx) {
        if (!EDUCATION_DATA.length) return;
        const safeIdx = (idx + EDUCATION_DATA.length) % EDUCATION_DATA.length;
        renderEducationTab(safeIdx);
        const tr = getTranscriptFor(safeIdx);
        activeSemFilter = 'all';
        fcVisible = false;
        if (fcEl) fcEl.classList.remove('active');

        document.getElementById('cmCounter').textContent =
          `${String(safeIdx + 1).padStart(2, '0')} / ${String(EDUCATION_DATA.length).padStart(2, '0')}`;
        document.getElementById('cmTitle').textContent    = tr.label;
        document.getElementById('cmSubtitle').textContent = tr.subtitle;
        document.getElementById('cmInst').textContent     = `${tr.institution} • ${tr.period}`;
        document.getElementById('cmMeta').textContent     = `${tr.finalHeadline} • ${tr.finalSub}`;

        const kpiWrap = document.getElementById('cmKpis');
        kpiWrap.innerHTML = tr.kpis.map(k => `
          <div class="p-3.5 border border-white/10 bg-white/[0.03]">
            <p class="font-mono-tech text-[10px] uppercase text-zinc-500">${k.label}</p>
            <p class="text-lg sm:text-xl font-normal text-white mt-1">${k.value}</p>
          </div>`).join('');

        renderTranscriptBody(tr);
        openM('certModal');
      }

      if (EDUCATION_DATA.length) renderEducationTab(0);
      document.querySelectorAll('.edu-tab').forEach(btn => {
        const idx = parseInt(btn.dataset.eduIndex, 10);
        btn.addEventListener('mouseenter', () => {
          renderEducationTab(idx);
          const tr = getTranscriptFor(idx);
          if (tr && fcEl) {
            document.getElementById('fcBadge').textContent    = tr.hoverBadge;
            document.getElementById('fcPeriod').textContent   = tr.period.split('•')[0].trim();
            document.getElementById('fcHeadline').textContent = tr.finalHeadline;
            document.getElementById('fcSub').textContent      = tr.finalSub;
            document.getElementById('fcLabel').textContent    = tr.label;
            const ul = document.getElementById('fcList');
            ul.innerHTML = tr.hoverHighlights.map(h => `<li class="flex items-start gap-1.5"><span class="text-[#FF4D2E]">→</span><span>${h}</span></li>`).join('');
            fcVisible = true;
            fcEl.classList.add('active');
          }
        });
        btn.addEventListener('mouseleave', () => {
          fcVisible = false;
          if (fcEl) fcEl.classList.remove('active');
        });
        btn.addEventListener('click', () => openCertModal(idx));
      });
      document.getElementById('eduActiveCertBtn')?.addEventListener('click', () => openCertModal(activeEduIdx));
      document.getElementById('closeCertModalBtn')?.addEventListener('click', () => closeM('certModal'));
      document.getElementById('cmPrevBtn')?.addEventListener('click', () => openCertModal(activeEduIdx - 1));
      document.getElementById('cmNextBtn')?.addEventListener('click', () => openCertModal(activeEduIdx + 1));
      document.getElementById('certModal')?.addEventListener('click', e => {
        if (e.target.id === 'certModal') closeM('certModal');
      });
      // 8. Skill Category Filters
      document.querySelectorAll('#skillFilters button').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('#skillFilters button').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          const f = btn.dataset.filter;
          document.querySelectorAll('.skill-card').forEach(card => {
            card.classList.toggle('hidden', f !== 'all' && card.dataset.category !== f);
          });
        });
      });

      // 9. Mobile Menu
      const mobileMenu = document.getElementById('mobileMenu');
      document.getElementById('mobileMenuBtn').addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
      document.querySelectorAll('.mobile-nav-item').forEach(a => a.addEventListener('click', () => mobileMenu.classList.add('hidden')));

      // 10. Cookie-Safe Resume Download (InfinityFree Android Fix)
      document.querySelectorAll('.download-resume-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
          e.preventDefault();
          showToast('Preparing resume PDF...');
          try {
            const res = await fetch('index.php?download_resume=1&t=' + Date.now(), { credentials: 'same-origin' });
            const ctype = (res.headers.get('content-type') || '').toLowerCase();
            if (!res.ok || !ctype.includes('pdf')) {
              window.location.href = 'index.php?download_resume=1';
              return;
            }
            const blob = await res.blob();
            const blobUrl = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = blobUrl;
            const dlFileName = <?= json_encode(basename($p['resume_file'] ?? 'Zameer-Resume.pdf'), JSON_UNESCAPED_UNICODE) ?>;
            a.download = dlFileName;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 3000);
            showToast('Downloading ' + dlFileName);
          } catch (err) {
            window.location.href = 'index.php?download_resume=1';
          }
        });
      });

      // 11. Copy Triggers
      document.querySelectorAll('.copy-trigger').forEach(btn => {
        btn.addEventListener('click', () => {
          navigator.clipboard?.writeText(btn.dataset.copyText).then(() => showToast('Copied to clipboard'));
        });
      });

      // 12. Hire & Resume Modals
      ['navHireBtn','mobileHireBtn','heroHireBtn','contactHireModalBtn','footerHireBtn'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', () => { mobileMenu.classList.add('hidden'); openM('hireModal'); });
      });

      const openResumeViewer = () => {
        mobileMenu.classList.add('hidden');
        const frame = document.getElementById('resumePdfFrame');
        const mobView = document.getElementById('resumeMobileView');
        const isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) || window.innerWidth < 768;
        if (isMobile) {
          frame.classList.add('hidden');
          frame.removeAttribute('src');
          mobView.classList.remove('hidden');
        } else {
          mobView.classList.add('hidden');
          frame.classList.remove('hidden');
          if (!frame.getAttribute('src')) frame.setAttribute('src', frame.dataset.src);
        }
        openM('resumeModal');
      };
      ['navResumeBtn','mobileResumeBtn','heroResumeBtn','sectionResumeViewBtn'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', openResumeViewer);
      });

      document.getElementById('closeHireModalBtn').addEventListener('click', () => closeM('hireModal'));
      document.getElementById('closeResumeModalBtn').addEventListener('click', () => {
        document.getElementById('resumePdfFrame').removeAttribute('src');
        closeM('resumeModal');
      });

      // ESC key closes modals
      document.addEventListener('keydown', e => {
        const certOpen = !document.getElementById('certModal').classList.contains('hidden');
        if (e.key === 'Escape') {
          closeM('projectModal');
          closeM('hireModal');
          closeM('certModal');
          document.getElementById('resumePdfFrame').removeAttribute('src');
          closeM('resumeModal');
        } else if (certOpen && e.key === 'ArrowRight') {
          openCertModal(activeEduIdx + 1);
        } else if (certOpen && e.key === 'ArrowLeft') {
          openCertModal(activeEduIdx - 1);
        }
      });

      // 13. Contact & Hire Form Submissions
      document.getElementById('contactForm').addEventListener('submit', e => {
        e.preventDefault();
        sendInquiry({
          source_type: 'Contact',
          engagement_type: 'Direct Contact Message',
          name: document.getElementById('cName').value.trim(),
          email: document.getElementById('cEmail').value.trim(),
          phone: document.getElementById('cPhone').value.trim(),
          message: document.getElementById('cMessage').value.trim()
        }, document.getElementById('contactStatusBox'), document.getElementById('cSubmitBtn'), e.target);
      });

      document.getElementById('hireForm').addEventListener('submit', e => {
        e.preventDefault();
        sendInquiry({
          source_type: 'Hire',
          engagement_type: document.getElementById('hType').value,
          name: document.getElementById('hName').value.trim(),
          email: document.getElementById('hEmail').value.trim(),
          company: document.getElementById('hCompany').value.trim(),
          budget: document.getElementById('hBudget').value,
          timeline: document.getElementById('hTimeline').value,
          message: document.getElementById('hBrief').value.trim()
        }, document.getElementById('hireStatusBox'), document.getElementById('hSubmitBtn'), e.target);
      });
    });
  </script>
</body>
</html>
