<?php require_once __DIR__ . '/config/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Alipurduar Heritage Society – Digital Museum</title>
<meta name="theme-color" content="#144336">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='47' fill='%23144336'/><circle cx='50' cy='50' r='40' fill='%23f4f0e6'/><path d='M16 74 30 54 40 60 54 40 70 58 84 74Z' fill='%232d6353'/><rect x='40' y='48' width='20' height='20' fill='%23f4f0e6' stroke='%23144336' stroke-width='3'/><rect x='42' y='42' width='5' height='7' fill='%23144336'/><rect x='53' y='42' width='5' height='7' fill='%23144336'/><path d='M20 78h60' stroke='%23e5a73b' stroke-width='6' stroke-linecap='round'/></svg>">
<link rel="shortcut icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='47' fill='%23144336'/><circle cx='50' cy='50' r='40' fill='%23f4f0e6'/><path d='M16 74 30 54 40 60 54 40 70 58 84 74Z' fill='%232d6353'/><rect x='40' y='48' width='20' height='20' fill='%23f4f0e6' stroke='%23144336' stroke-width='3'/><rect x='42' y='42' width='5' height='7' fill='%23144336'/><rect x='53' y='42' width='5' height='7' fill='%23144336'/><path d='M20 78h60' stroke='%23e5a73b' stroke-width='6' stroke-linecap='round'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://commons.wikimedia.org">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Lora:ital,wght@0,400;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@500;700&family=Noto+Sans+Devanagari:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="top" id="home">
  <div class="brand">
    <svg width="58" height="58" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="47" fill="#f4f0e6" stroke="#164336" stroke-width="3"/><path d="M22 66 32 52 40 56 52 42 66 55 78 66Z" fill="#2d6353"/><rect x="42" y="47" width="16" height="15" fill="#f4f0e6" stroke="#164336"/><rect x="44" y="43" width="3" height="4" fill="#164336"/><rect x="53" y="43" width="3" height="4" fill="#164336"/><rect x="31" y="76" width="38" height="11" rx="2" fill="#164336"/><text x="50" y="83.5" font-size="6" font-weight="700" fill="#fff" text-anchor="middle">AHS · 2018</text></svg>
    <div><h1 id="brandTitle">ALIPURDUAR<br>HERITAGE SOCIETY</h1><p id="tag"></p></div>
  </div>
  <nav class="mnav" id="mnav" aria-label="Main"></nav>
  <div class="top-tools">
    <div class="lang" id="lang" role="group" aria-label="Language">
      <button data-l="1">বাংলা</button><button data-l="2">हिन्दी</button><button data-l="0">English</button>
    </div>
    <button class="icon-btn" id="themeBtn" title="Toggle theme" aria-label="Toggle theme">☀</button>
  </div>
  <button class="menu" id="menu" aria-label="Menu" aria-expanded="false">☰</button>
</header>
<nav class="sub" id="sub" aria-label="Digital Museum"></nav>
<main id="app"></main>
<footer id="siteFooter"></footer>
<div class="mod" id="mod" role="dialog" aria-modal="true"><div class="art" id="art"></div></div>

<!-- Admin Panel Overlay -->
<div class="adm-ov" id="adminOv" role="dialog" aria-modal="true" aria-label="Admin Panel"></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>window.LF=window.L&&window.L.noConflict?window.L.noConflict():null;</script>
<script src="assets/js/data.js"></script>
<script src="assets/js/map.js"></script>
<script src="assets/js/speech.js"></script>
<script src="assets/js/admin.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
