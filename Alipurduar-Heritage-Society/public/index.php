<?php
require_once __DIR__ . '/config.php';
$siteState = load_site_data();
$publicState = public_site_data($siteState);
$isAdmin = is_admin();
$sessionMeta = admin_session_meta();

// Build canonical URL & dynamic SEO / Open Graph values
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$siteUrl  = $scheme . '://' . $host . ($basePath ? $basePath . '/' : '/');
$ogImage  = $siteUrl . 'assets/logo.jpg';
$seoTitle = 'Alipurduar Heritage Society – Digital Museum';
$seoDesc  = 'Preserving the history, heritage, forts, railways, forests, tea gardens, and collective memory of Alipurduar and the Dooars. Multilingual Digital Museum in English, Bengali, and Hindi.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
<meta name="description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta name="keywords" content="Alipurduar Heritage Society, Dooars Digital Museum, Buxa Fort, Jaldapara, Chilapata, North Bengal Heritage, Toto community, West Bengal History">
<meta name="author" content="Alipurduar Heritage Society">
<meta name="robots" content="index, follow">
<link rel="canonical" href="<?= htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') ?>">
<meta name="theme-color" content="#144336">

<!-- Open Graph / Facebook / WhatsApp Meta Tags -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="Alipurduar Heritage Society">
<meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:url" content="<?= htmlspecialchars($siteUrl, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:image:alt" content="Alipurduar Heritage Society Logo">
<meta property="og:locale" content="en_IN">
<meta property="og:locale:alternate" content="bn_IN">
<meta property="og:locale:alternate" content="hi_IN">

<!-- Twitter Card Meta Tags -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<link rel="apple-touch-icon" href="assets/logo.jpg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://commons.wikimedia.org">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Noto+Sans+Display:wght@600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --g:#144336;--g2:#0d2d24;--g3:#1d5a4a;--gold:#e5a73b;--gold2:#c88a22;
  --bg:#f7f4ed;--bg2:#efe9dd;--card:#fff;--ink:#1b2622;--mut:#5e6d66;
  --line:#e5ded4;--sand:#e5ded2;--cb:#b0562b;--ok:#1f7a4c;--err:#b9382c;
  --sh:0 2px 6px rgba(20,67,54,.06),0 12px 28px rgba(20,67,54,.08);
  box-sizing:border-box
}
@media(prefers-color-scheme:dark){
  :root:not([data-theme="light"]){
    --bg:#101a16;--bg2:#14201b;--card:#18251f;--ink:#e8efeb;--mut:#9db2a8;
    --line:#2a3b33;--sand:#22332b;--cb:#e08a5c;--sh:0 4px 20px rgba(0,0,0,.35)
  }
}
:root[data-theme="dark"]{
  --bg:#101a16;--bg2:#14201b;--card:#18251f;--ink:#e8efeb;--mut:#9db2a8;
  --line:#2a3b33;--sand:#22332b;--cb:#e08a5c;--sh:0 4px 20px rgba(0,0,0,.35)
}
html{scroll-behavior:smooth;scroll-padding-top:64px}
*{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--ink);font:400 15px/1.65 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;transition:background .25s,color .25s}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);background:var(--g);z-index:60}
a{color:inherit;text-decoration:none}
button{cursor:pointer;border:0;background:none;font:inherit;color:inherit}
:focus-visible{outline:2px solid var(--gold);outline-offset:2px}

/* Header & Navigation */
.top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 28px;background:var(--card);border-bottom:1px solid var(--line);box-shadow:0 1px 0 var(--line)}
.brand{display:flex;gap:14px;align-items:center}
.brand-logo{width:58px;height:58px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);box-shadow:0 2px 8px rgba(0,0,0,.15);flex:none;background:#fff}
.brand h1{font:700 18px/1.1 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g);letter-spacing:.03em}
:root[data-theme="dark"] .brand h1{color:var(--gold)}
@media(prefers-color-scheme:dark){:root:not([data-theme="light"]) .brand h1{color:var(--gold)}}
.brand p{font:italic 12px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:var(--mut);margin-top:3px;max-width:46ch}
.mnav{display:flex;flex-wrap:wrap;gap:4px 16px;font-size:13.5px;font-weight:500;align-items:center}
.mnav a{padding:6px 4px;border-radius:6px;transition:color .2s}
.mnav a:hover{color:var(--gold)}
.mnav a.on{background:var(--g);color:#fff;padding:6px 14px}
.top-tools{display:flex;align-items:center;gap:8px}
.lang{display:flex;border:1px solid var(--g);border-radius:8px;overflow:hidden}
.lang button{padding:5px 11px;font-size:12.5px;transition:.2s}
.lang button[aria-pressed=true]{background:var(--g);color:#fff}
.icon-btn{height:34px;min-width:34px;padding:0 10px;border:1px solid var(--line);border-radius:8px;display:inline-flex;align-items:center;justify-content:center;gap:6px;font-size:12.5px;font-weight:600;background:var(--bg);color:var(--ink);transition:.2s}
.icon-btn:hover{border-color:var(--g);color:var(--g)}
:root[data-theme="dark"] .icon-btn:hover{border-color:var(--gold);color:var(--gold)}

.sub{position:sticky;top:env(safe-area-inset-top,0px);z-index:50;background:var(--g);color:#d1ded9;display:flex;align-items:center;gap:20px;padding:0 28px;height:48px;box-shadow:0 3px 14px rgba(0,0,0,.18);overflow-x:auto;scrollbar-width:none}
.sub b{font:600 16px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:#fff;white-space:nowrap;margin-right:8px}
.sub a{font-size:12.5px;font-weight:500;white-space:nowrap;padding:14px 2px;border-bottom:2px solid transparent;transition:.2s}
.sub a:hover{color:#fff}
.sub a.on{color:var(--gold);border-color:var(--gold)}
section{scroll-margin-top:60px}

/* Hero Carousel */
.hero{position:relative;height:clamp(440px,68vh,620px);overflow:hidden;background:#0b1a15;color:#fff;touch-action:pan-y}
.sl{position:absolute;inset:0;opacity:0;transition:opacity 1.1s ease;visibility:hidden}
.sl.on{opacity:1;visibility:visible}
.sl .bg{position:absolute;inset:0;z-index:0;transform:scale(1.02)}
.sl.on .bg{animation:kb 9s ease-out forwards}
@keyframes kb{to{transform:scale(1.12) translateX(-1.2%)}}
.bg svg{position:absolute;bottom:0;width:100%;height:60%}
.sl::after{content:"";position:absolute;inset:0;z-index:1;pointer-events:none;background:linear-gradient(90deg,rgba(8,20,15,.9),rgba(8,20,15,.35) 62%,rgba(8,20,15,.08)),linear-gradient(0deg,rgba(8,20,15,.6),transparent 42%)}
.sl .tx{position:absolute;z-index:3;left:max(28px,6vw);right:20px;top:clamp(40px,14vh,120px);max-width:540px;opacity:0;transform:translateY(24px);transition:.8s .35s}
.sl.on .tx{opacity:1;transform:none}
.chipa{display:inline-block;padding:4px 12px;border:1px solid rgba(229,167,59,.65);border-radius:20px;font-size:11.5px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin-bottom:12px;background:rgba(8,20,15,.4)}
.tx h2{font:700 clamp(32px,5.4vw,54px)/1.1 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:#fff;margin:0 0 14px;text-shadow:0 2px 18px rgba(0,0,0,.4)}
.tx p{max-width:46ch;color:#e5ece8;margin-bottom:24px}
.cta{display:inline-block;background:var(--gold);color:#11271f;padding:11px 24px;border-radius:26px;font-weight:700;font-size:13.5px;border:0;transition:.2s}
button.cta{cursor:pointer}.cta:hover{background:#f5b94e;transform:translateY(-1px)}
.cta.g{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.55);margin-left:8px}.cta.g:hover{background:rgba(255,255,255,.12)}
.arr{position:absolute;top:50%;z-index:6;width:42px;height:42px;border-radius:50%;background:rgba(18,38,30,.65);border:1px solid rgba(255,255,255,.3);color:#fff;transform:translateY(-50%);font-size:20px}
.arr:hover{border-color:var(--gold);color:var(--gold)}
.dots{position:absolute;bottom:20px;left:50%;transform:translateX(-50%);z-index:6;display:flex;gap:6px}
.dots button{width:22px;height:4px;border-radius:2px;background:rgba(255,255,255,.35);overflow:hidden;position:relative;min-height:0}
.dots button.on::after{content:"";position:absolute;inset:0;background:var(--gold);transform-origin:left;animation:pg 6s linear forwards}
@keyframes pg{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.cnt{position:absolute;z-index:6;right:max(28px,4vw);bottom:16px;color:#e5ece8;font:600 13px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;letter-spacing:.12em}
.cnt b{color:var(--gold);font-size:18px}

/* Heritage Stats Strip */
.stats-bar{background:var(--card);border-bottom:1px solid var(--line)}
.stats-in{max-width:1280px;margin:0 auto;padding:16px 24px;display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.stat-it{display:flex;align-items:center;gap:12px;padding:6px 10px}
.stat-num{font:700 24px/1 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g)}
:root[data-theme="dark"] .stat-num{color:var(--gold)}
@media(prefers-color-scheme:dark){:root:not([data-theme="light"]) .stat-num{color:var(--gold)}}
.stat-lbl{font-size:12.5px;color:var(--mut);line-height:1.3}

/* Layout & Cards */
.wrap{max-width:1280px;margin:0 auto;padding:56px 24px 10px}
.st{font:700 28px/1.2 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.st::after{content:"";display:block;width:48px;height:3px;background:linear-gradient(90deg,var(--g),var(--gold));margin:8px 0 16px;border-radius:2px}
.lead{max-width:70ch;color:var(--mut);margin-bottom:22px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px}
.c{background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;transition:transform .25s,box-shadow .25s;box-shadow:0 1px 3px rgba(0,0,0,.03)}
.c:hover{transform:translateY(-4px);box-shadow:var(--sh)}
.k{display:block;width:100%;text-align:left}
.c .im{height:150px}.c .bd{padding:15px}
.c h4{font:700 15.5px/1.35 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.c p{font-size:13px;color:var(--mut);margin-top:5px}
.badge{display:inline-block;font-size:11px;font-weight:600;padding:2px 9px;border-radius:12px;background:var(--bg2);color:var(--mut);margin-bottom:6px}

/* Map */
.mapbox{display:grid;grid-template-columns:2fr 1fr;gap:18px;align-items:start}
.map{position:relative;border:1px solid var(--line);border-radius:12px;overflow:hidden;box-shadow:0 1px 2px rgba(0,0,0,.08),0 12px 32px rgba(20,67,54,.14);background:var(--sand)}
.mtools{display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;margin-bottom:12px}
.mtools .chips{margin-bottom:0}
.seg{display:flex;border:1px solid var(--g);border-radius:20px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.12);background:var(--card)}
.seg button{padding:6px 14px;font-size:13px;min-height:36px}.seg button[aria-pressed=true]{background:var(--g);color:#fff}
#lmap{height:clamp(400px,64vh,620px);background:var(--sand);font:inherit;z-index:1}
.mfail{padding:40px 20px;text-align:center;color:var(--mut)}
.mctl{position:absolute;left:10px;top:10px;z-index:500;display:flex;flex-direction:column;gap:6px}
.mctl button{width:36px;height:36px;min-height:0;border-radius:8px;background:var(--card);color:var(--g);border:1px solid var(--line);box-shadow:0 2px 8px rgba(0,0,0,.2);font-size:18px;line-height:1}
.mctl button:hover{background:var(--g);color:#fff}
.mwrap.fs{position:fixed;inset:0;z-index:90;background:var(--bg);padding:12px;display:flex;flex-direction:column}
.mwrap.fs .map{flex:1;min-height:0;display:flex;flex-direction:column}.mwrap.fs #lmap{height:auto;flex:1}
.mkw{background:none;border:0}
.mk{width:34px;height:34px;border-radius:50%;border:3px solid #fff;background:var(--g);box-shadow:0 2px 4px rgba(0,0,0,.3),0 6px 14px rgba(0,0,0,.25);position:relative;transition:transform .2s,background .2s}
.mk.cb{background:var(--cb)}.mk.on{background:var(--gold);transform:scale(1.18)}
.mk.on svg{fill:#11271f}
.mk.on::after{content:"";position:absolute;inset:-10px;border-radius:50%;border:2px solid var(--gold);animation:pulse 1.6s ease-out infinite}
@keyframes pulse{from{transform:scale(.7);opacity:1}to{transform:scale(1.35);opacity:0}}
.mkw:hover .mk{transform:scale(1.12)}.mkw:hover .mk.on{transform:scale(1.18)}
.mkd{animation:drop .55s cubic-bezier(.2,.9,.3,1.3) both}
@keyframes drop{from{opacity:0;transform:translateY(-22px)}}
.mk i{position:absolute;inset:0;display:grid;place-items:center}
.mk svg{width:16px;height:16px;fill:#fff}
.mleg{position:absolute;left:10px;bottom:34px;z-index:500;background:var(--card);opacity:.96;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:12px;box-shadow:0 4px 14px rgba(0,0,0,.2);display:grid;gap:6px;max-width:230px}
.mleg b{font:700 11px 'Noto Sans',system-ui,-apple-system,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:var(--mut)}
.mleg .r{display:flex;align-items:center;gap:7px}.mleg .d{width:11px;height:11px;border-radius:50%;flex:none}.mleg .al{background:var(--g)}.mleg .cb{background:var(--cb)}
.mleg svg{width:13px;height:13px;fill:var(--g);flex:none}.mleg .ap{color:var(--mut);font-size:11px;border-top:1px solid var(--line);padding-top:6px}
.mnote{display:none;position:absolute;left:50%;top:14px;transform:translateX(-50%);z-index:500;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:6px 14px;font-size:12px;color:var(--mut);box-shadow:0 3px 10px rgba(0,0,0,.2);text-align:center;max-width:80%}
#lmap.notiles~.mnote{display:block}
#lmap.notiles{background:repeating-linear-gradient(0deg,transparent 0 39px,rgba(20,67,54,.09) 39px 40px),repeating-linear-gradient(90deg,transparent 0 39px,rgba(20,67,54,.09) 39px 40px),var(--sand)}
@media(min-width:641px){.legend{display:none}}
@media(max-width:640px){.mleg{display:none}}
.leaflet-tooltip.mtip{opacity:0!important;transition:opacity .2s;pointer-events:none;font:600 12px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;background:var(--card);color:var(--ink);border:0;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.3);padding:3px 8px;letter-spacing:.01em}
.zl .leaflet-tooltip.mtip,.leaflet-tooltip.mtip.hv{opacity:1!important}
.leaflet-tooltip-top.mtip::before{border-top-color:var(--card)}
.leaflet-popup-content-wrapper{border-radius:12px;padding:0;overflow:hidden;background:var(--card);color:var(--ink);box-shadow:0 10px 30px rgba(0,0,0,.3)}
.leaflet-popup-content{margin:0!important;width:240px!important;font:inherit}.leaflet-popup-tip{background:var(--card)}
.leaflet-container a.leaflet-popup-close-button{color:#fff;text-shadow:0 1px 4px rgba(0,0,0,.6);z-index:3}
.pthumb{position:relative;height:120px;overflow:hidden}.pthumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity .5s}.pthumb img.l{opacity:1}
.pop .pb{padding:12px 14px 14px}.pop b{display:block;font:700 15px/1.3 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}.pop span{font-size:12px;color:var(--mut)}
.pa{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
.pbtn{background:var(--g);color:#fff;border-radius:16px;padding:6px 14px;font-size:12px;font-weight:600;min-height:0}.pbtn.g{background:transparent;color:var(--ink);border:1px solid var(--mut)}
.leaflet-bar{border:1px solid var(--line)!important;box-shadow:0 2px 8px rgba(0,0,0,.2)!important;border-radius:8px!important;overflow:hidden}
.leaflet-bar a{background:var(--card);color:var(--g);border-bottom-color:var(--line);width:34px;height:34px;line-height:34px;font-size:18px}.leaflet-bar a:hover{background:var(--g);color:#fff}
.leaflet-control-attribution{background:rgba(255,255,255,.8)!important;border-radius:6px 0 0 0;font-size:10px;padding:1px 6px}
:root[data-theme="dark"] .leaflet-control-attribution{background:rgba(16,26,22,.85)!important;color:var(--mut)}
:root[data-theme="dark"] .leaflet-control-attribution a{color:var(--gold)}
.legend{font-size:12.5px;color:var(--mut);margin-top:10px}
.info{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:20px;box-shadow:var(--sh)}
.info h3{font:700 20px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin-bottom:6px}
.dthumb{height:130px;position:relative;border-radius:8px;overflow:hidden;margin-bottom:12px}
.plist{margin-top:18px;border-top:1px solid var(--line);padding-top:12px;max-height:260px;overflow:auto}
.plist h5{font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--mut);margin-bottom:6px}
.pi{display:block;width:100%;text-align:left;padding:7px 10px;border-radius:6px;font-size:13px;border-left:3px solid transparent;min-height:0}
.pi:hover{background:var(--bg)}.pi.on{background:var(--bg);border-color:var(--gold);font-weight:600}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;margin-top:14px;background:var(--g);color:#fff;padding:9px 18px;border-radius:20px;font-size:13px;font-weight:600;transition:.2s}
.btn:hover{background:var(--g3)}
.btn.sec{background:transparent;color:var(--ink);border:1px solid var(--line)}
.btn.sec:hover{border-color:var(--g);background:var(--bg2)}

/* Chronology Styles (4 Admin-Selectable Modes) */
.chrono-wrap{margin-top:34px;padding-top:26px;border-top:1px solid var(--line)}
.chrono-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:20px}
.chrono-head h3{font:700 22px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.chrono-tag{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gold2);background:rgba(229,167,59,.15);padding:3px 10px;border-radius:12px}
.chrono-vertical{position:relative;border-left:3px solid var(--g);margin:10px 0 0 12px;padding-left:26px;display:grid;gap:18px}
.chrono-vertical .ch-item{position:relative;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:16px 20px;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.chrono-vertical .ch-item::before{content:"";position:absolute;left:-35px;top:20px;width:14px;height:14px;border-radius:50%;background:var(--gold);border:3px solid var(--bg);box-shadow:0 0 0 2px var(--g)}
.ch-yr{font:700 15px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--gold2);letter-spacing:.04em}
:root[data-theme="dark"] .ch-yr{color:var(--gold)}
.ch-title{font:700 16px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin:4px 0}
.ch-desc{font-size:13.5px;color:var(--mut)}
.ch-era{display:inline-block;margin-left:8px;font-size:11px;padding:2px 8px;border-radius:10px;background:var(--bg2);color:var(--mut);font-weight:600}
.chrono-zigzag{position:relative;display:grid;gap:22px;padding:10px 0}
.chrono-zigzag::before{content:"";position:absolute;left:50%;top:0;bottom:0;width:3px;background:linear-gradient(var(--g),var(--gold),var(--g));transform:translateX(-50%)}
.chrono-zigzag .ch-item{width:calc(50% - 28px);position:relative;background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px 20px;box-shadow:var(--sh)}
.chrono-zigzag .ch-item:nth-child(odd){justify-self:start}
.chrono-zigzag .ch-item:nth-child(even){justify-self:end}
.chrono-zigzag .ch-item::before{content:"";position:absolute;top:22px;width:14px;height:14px;border-radius:50%;background:var(--gold);border:3px solid var(--card);box-shadow:0 0 0 2px var(--g)}
.chrono-zigzag .ch-item:nth-child(odd)::before{right:-36px}
.chrono-zigzag .ch-item:nth-child(even)::before{left:-36px}
@media(max-width:760px){
  .chrono-zigzag::before{left:14px;transform:none}
  .chrono-zigzag .ch-item{width:auto;margin-left:34px;justify-self:stretch!important}
  .chrono-zigzag .ch-item::before{left:-28px!important;right:auto!important}
}
.chrono-horizontal{display:flex;gap:16px;overflow-x:auto;padding:16px 4px 20px;scroll-snap-type:x mandatory;scrollbar-width:thin;position:relative}
.chrono-horizontal .ch-item{flex:0 0 min(82vw,290px);scroll-snap-align:start;background:var(--card);border:1px solid var(--line);border-top:4px solid var(--g);border-radius:12px;padding:18px;box-shadow:var(--sh);position:relative}
.chrono-horizontal .ch-item:nth-child(even){border-top-color:var(--gold)}
.chrono-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(260px,100%),1fr));gap:16px}
.chrono-grid .ch-item{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px;display:flex;flex-direction:column;gap:6px;transition:.2s}
.chrono-grid .ch-item:hover{border-color:var(--gold);transform:translateY(-2px)}

/* Reviews & Testimonials */
.rev-summary{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px 22px;margin-bottom:22px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.rev-score{display:flex;align-items:center;gap:14px}
.rev-big{font:700 36px/1 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g)}
:root[data-theme="dark"] .rev-big{color:var(--gold)}
.stars{color:#e5a73b;letter-spacing:2px;font-size:16px}
.rev-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));gap:18px}
.rev-card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:20px;display:flex;flex-direction:column;gap:10px;position:relative;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.rev-card.feat{border-color:var(--gold);box-shadow:0 6px 20px rgba(229,167,59,.12)}
.rev-feat{position:absolute;top:14px;right:14px;font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;background:rgba(229,167,59,.18);color:var(--gold2);padding:2px 8px;border-radius:10px}
.rev-text{font:400 14.5px/1.65 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:var(--ink)}
.rev-meta{margin-top:auto;padding-top:10px;border-top:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;font-size:12.5px}
.rev-author{font-weight:700}.rev-role{color:var(--mut);font-size:12px}
.rev-form-box{margin-top:24px;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:22px;max-width:640px}
.star-pick{display:flex;gap:6px;align-items:center}
.star-pick button{font-size:22px;color:var(--line);transition:.15s;padding:2px}
.star-pick button.on{color:var(--gold)}

/* Gallery Search & Filters */
.gal-bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px}
.gal-bar .chips{margin-bottom:0}
.search-in{padding:8px 14px;border:1px solid var(--line);border-radius:20px;background:var(--card);color:var(--ink);font-size:13.5px;min-width:210px}

/* Notice Board */
.notice-board{display:grid;gap:14px}
.notice-card{background:var(--card);border:1px solid var(--line);border-left:4px solid var(--g);border-radius:12px;padding:18px 20px;display:flex;flex-direction:column;gap:8px;box-shadow:0 2px 8px rgba(0,0,0,.04);transition:transform .2s,box-shadow .2s}
.notice-card:hover{transform:translateY(-2px);box-shadow:var(--sh)}
.notice-card.pinned{border-left-color:var(--gold);background:linear-gradient(135deg,rgba(229,167,59,.07),var(--card) 45%)}
.notice-meta{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:12px;color:var(--mut)}
.notice-cat{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;padding:2px 9px;border-radius:12px;background:var(--bg2);color:var(--g)}
:root[data-theme="dark"] .notice-cat{color:var(--gold)}
.notice-cat.urgent{background:rgba(185,56,44,.15);color:var(--err)}
.notice-pin{font-size:11px;font-weight:700;padding:2px 9px;border-radius:12px;background:rgba(229,167,59,.2);color:var(--gold2)}
:root[data-theme="dark"] .notice-pin{color:var(--gold)}
.notice-card h4{font:700 17px/1.35 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.notice-card p{font-size:14px;color:var(--mut);line-height:1.6}
.notice-media{position:relative;height:200px;border-radius:8px;overflow:hidden;margin-top:6px;background:var(--sand)}
.notice-pdf{display:flex;flex-wrap:wrap;gap:8px;margin-top:6px}
.notice-pdf .btn{margin:0;padding:7px 14px;font-size:12.5px}

/* Running Notice Panel */
.nt-panel{border:1px solid var(--line);border-radius:14px;background:var(--card);box-shadow:var(--sh);overflow:hidden}
.nt-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 16px;background:var(--g);color:#fff;font:700 13px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;letter-spacing:.06em;text-transform:uppercase}
.nt-head .live{display:inline-flex;align-items:center;gap:8px}
.nt-head .live::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--gold);animation:ntp 1.4s infinite}
@keyframes ntp{50%{opacity:.25}}
.nt-head button{border:1px solid rgba(255,255,255,.45);border-radius:14px;padding:3px 12px;font:600 12px 'Noto Sans',system-ui,-apple-system,sans-serif;color:#fff;min-height:0}
.nt-head button:hover{background:rgba(255,255,255,.15)}
.nt-view{padding:14px}
.nt-view.auto{max-height:330px;overflow-y:auto;scrollbar-width:thin}
.nt-list{display:grid;gap:12px}
.nt-view.auto .nt-clone{margin-top:12px}
.rm-btn{display:inline-flex;align-items:center;gap:4px;margin-left:4px;font-size:12.5px;font-weight:700;color:var(--g);text-decoration:underline;text-underline-offset:2px;min-height:0;vertical-align:baseline}
.rm-btn:hover{color:var(--gold2)}
:root[data-theme="dark"] .rm-btn{color:var(--gold)}

/* Watermark & Anti-Piracy Shield (Shutterstock-style) */
.wm-wrap{position:relative;overflow:hidden;user-select:none;-webkit-user-select:none}
.wm-wrap img,.wm-wrap video{user-select:none;-webkit-user-drag:none}
.wm-layer{position:absolute;inset:0;z-index:2;pointer-events:none;display:flex;flex-direction:column;justify-content:space-evenly;overflow:hidden;padding:4px 6px}
.wm-grid{display:flex;align-items:center;justify-content:space-around;gap:14px;opacity:.13;width:100%;white-space:nowrap}
.wm-cell{display:inline-flex;align-items:center;gap:4px;color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.8);font:600 8px/1 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;letter-spacing:.04em;white-space:nowrap}
.wm-cell img{width:11px;height:11px;border-radius:50%;object-fit:cover;opacity:.85!important;position:static!important;border:1px solid rgba(255,255,255,.6)}
.wm-badge{position:absolute;right:6px;bottom:6px;z-index:3;pointer-events:none;background:rgba(10,24,19,.62);color:#f3efe4;border:1px solid rgba(229,167,59,.35);border-radius:12px;padding:2px 7px;font-size:9.5px;font-weight:600;backdrop-filter:blur(2px);max-width:calc(100% - 12px);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;opacity:.85}

/* Blog data table + pagination */
.bl-tools{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:14px}
.bl-tools .grp{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.bl-tools select{padding:7px 10px;font-size:13px}
.bl-tw{border:1px solid var(--line);border-radius:12px;overflow:auto;background:var(--card);box-shadow:var(--sh)}
.bl-t{width:100%;border-collapse:collapse;font-size:13.5px;min-width:720px}
.bl-t th{position:sticky;top:0;background:var(--g);color:#fff;text-align:left;padding:11px 14px;font:700 12px 'Noto Sans',system-ui,-apple-system,sans-serif;letter-spacing:.06em;text-transform:uppercase;white-space:nowrap}
.bl-t th button{color:inherit;font:inherit;letter-spacing:inherit;text-transform:inherit;min-height:0;display:inline-flex;gap:5px;align-items:center}
.bl-t th button:hover{color:var(--gold)}
.bl-t td{padding:11px 14px;border-top:1px solid var(--line);vertical-align:middle}
.bl-t tbody tr:nth-child(even){background:var(--bg)}
.bl-t tbody tr:hover{background:rgba(229,167,59,.10)}
.bl-th{width:64px;height:44px;border-radius:6px;overflow:hidden;background:var(--sand);display:grid;place-items:center;font-size:18px}
.bl-th img{width:100%;height:100%;object-fit:cover}
.bl-ti{font:700 14.5px/1.35 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.bl-ex{font-size:12px;color:var(--mut);margin-top:2px;max-width:48ch}
.bl-t .btn{margin:0;padding:6px 14px;font-size:12px;min-height:0;white-space:nowrap}
.pager{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-top:14px}
.pager-info{font-size:12.5px;color:var(--mut)}
.pager-btns{display:flex;flex-wrap:wrap;gap:6px}
.pager-btns button{min-width:36px;height:36px;padding:0 10px;border:1px solid var(--line);border-radius:8px;background:var(--card);font-size:13px;font-weight:600;min-height:0}
.pager-btns button:hover:not(:disabled){border-color:var(--g)}
.pager-btns button[aria-current=page]{background:var(--g);color:#fff;border-color:var(--g)}
.pager-btns button:disabled{opacity:.4;cursor:not-allowed}
.pager-btns span{display:grid;place-items:center;min-width:24px;color:var(--mut)}
@media(max-width:640px){
  .bl-t{min-width:0}
  .bl-t thead{display:none}
  .bl-t,.bl-t tbody,.bl-t tr,.bl-t td{display:block;width:100%}
  .bl-t tr{padding:12px 14px;border-top:1px solid var(--line)}
  .bl-t td{border:0;padding:3px 0;display:flex;gap:10px;justify-content:space-between;align-items:center}
  .bl-t td::before{content:attr(data-l);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--mut)}
  .bl-t td.bl-c0{display:none}
  .pager{justify-content:center}
}
/* ===== Blog: professional responsive layout ===== */
.bl-top{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:14px}
.bl-top .search-in{flex:1 1 260px;max-width:420px}
.bl-ctl{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.bl-ctl select{padding:8px 10px;font-size:13px;border-radius:20px}
.bl-ctl label{font-size:12.5px;color:var(--mut);display:flex;gap:6px;align-items:center}
.bl-cats{display:flex;gap:8px;overflow-x:auto;padding:2px 2px 10px;margin-bottom:10px;scrollbar-width:none}
.bl-cats::-webkit-scrollbar{display:none}
.bl-cats button{flex:none;padding:7px 16px;border:1px solid var(--line);background:var(--card);border-radius:20px;font-size:13px;font-weight:600;min-height:0;transition:.2s}
.bl-cats button:hover{border-color:var(--g)}
.bl-cats button[aria-pressed=true]{background:var(--g);color:#fff;border-color:var(--g)}
.bl-cats button em{font-style:normal;opacity:.65;margin-left:6px;font-size:11.5px}

.bl-feat{position:relative;display:grid;grid-template-columns:1.15fr 1fr;background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden;box-shadow:var(--sh);margin-bottom:24px}
.bl-fm{position:relative;min-height:300px;height:100%;overflow:hidden}
.bl-fm.media-box{height:auto}
.bl-fb{padding:30px 32px;display:flex;flex-direction:column;gap:12px;justify-content:center}
.bl-fb h3{font:700 clamp(22px,2.4vw,30px)/1.25 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.bl-fb p{color:var(--mut);font-size:14.5px;line-height:1.7;display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden}
.bl-ftag{align-self:flex-start;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;background:var(--gold);color:#11271f;padding:3px 11px;border-radius:12px}

.bl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:22px}
.bl-card{position:relative;display:flex;flex-direction:column;background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.04);transition:transform .25s,box-shadow .25s,border-color .25s}
.bl-card:hover{transform:translateY(-4px);box-shadow:var(--sh);border-color:var(--gold)}
.bl-cm{position:relative;aspect-ratio:16/10;overflow:hidden;background:var(--sand)}
.bl-cm.media-box{height:auto}
.bl-cm img,.bl-cm video{transition:transform .5s}
.bl-card:hover .bl-cm img{transform:scale(1.05)}
.bl-cb{display:flex;flex-direction:column;gap:8px;padding:18px 20px 18px;flex:1}
.bl-meta{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center;font-size:12px;color:var(--mut)}
.bl-meta .badge{margin:0;background:rgba(229,167,59,.18);color:var(--gold2)}
.bl-cb h4,.bl-fb h3{overflow-wrap:anywhere}
.bl-cb h4{font:700 17.5px/1.35 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.bl-cb p{font-size:13.5px;color:var(--mut);line-height:1.65;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.bl-foot{margin-top:auto;padding-top:12px;border-top:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:10px}
.bl-au{display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;min-width:0}
.bl-au span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bl-au i{flex:none;width:28px;height:28px;border-radius:50%;background:var(--g);color:#fff;display:grid;place-items:center;font:700 12px 'Noto Sans',system-ui,-apple-system,sans-serif;font-style:normal}
.bl-more{flex:none;font-size:12.5px;font-weight:700;color:var(--g);min-height:0}
:root[data-theme="dark"] .bl-more{color:var(--gold)}
@media(prefers-color-scheme:dark){:root:not([data-theme="light"]) .bl-more{color:var(--gold)}}
.bl-more::after{content:"";position:absolute;inset:0;z-index:4}          /* whole card clickable */
.bl-feat .bl-more::after{inset:0}
.bl-feat{cursor:pointer}.bl-feat:hover .bl-fm img{transform:scale(1.04)}
.bl-fm img{transition:transform .5s}
.bl-empty{padding:40px 16px;text-align:center;color:var(--mut);background:var(--card);border:1px dashed var(--line);border-radius:12px}

/* article modal polish */
.art .bl-hero{border-radius:12px}
.art .bl-by{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;color:var(--mut);font-size:13px;margin:6px 0 4px;padding-bottom:14px;border-bottom:1px solid var(--line)}
.art .bl-by i{width:32px;height:32px;border-radius:50%;background:var(--g);color:#fff;display:grid;place-items:center;font:700 13px 'Noto Sans',system-ui,-apple-system,sans-serif;font-style:normal}
.art .body p:first-child::first-letter{font:700 2.6em/1 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;float:left;margin:4px 8px 0 0;color:var(--g)}

@media(max-width:860px){
  .bl-feat{grid-template-columns:1fr}
  .bl-fm{min-height:0;aspect-ratio:16/9}
  .bl-fb{padding:20px}
}
@media(max-width:640px){
  .bl-top{flex-direction:column;align-items:stretch}
  .bl-top .search-in{max-width:none;width:100%}
  .bl-ctl{justify-content:space-between}
  .bl-ctl .seg{display:none}                 /* cards only on phones */
  .bl-grid{grid-template-columns:1fr;gap:16px}
  .bl-cb{padding:16px}
  .art .body p:first-child::first-letter{font-size:2.2em}
}

/* Patrons & Members, Blogs, MOU, Official Footer Links */
.mem-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:20px;align-items:start}
.mem-group{margin-bottom:0}
.mem-group h3{font:700 19px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:var(--g);margin-bottom:12px;border-bottom:1px solid var(--line);padding-bottom:6px}
:root[data-theme="dark"] .mem-group h3{color:var(--gold)}
.mem-card{background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.mem-card.chief{border:2px solid var(--gold);box-shadow:0 6px 22px rgba(229,167,59,.14)}
.mem-ph{position:relative;height:180px;background:var(--bg2);display:grid;place-items:center;overflow:hidden}
.mem-ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.mem-bd{padding:15px}
.mem-desig{display:inline-block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;padding:2px 9px;border-radius:12px;background:rgba(229,167,59,.18);color:var(--gold2);margin-bottom:6px}
:root[data-theme="dark"] .mem-desig{color:var(--gold)}
.mem-stack{display:grid;gap:22px}
.cp-box{background:var(--card);border:1px solid var(--line);border-top:4px solid var(--gold);border-radius:14px;overflow:hidden;box-shadow:var(--sh)}
.cp-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 16px;background:var(--bg2);border-bottom:1px solid var(--line)}
.cp-head h3{font:700 16px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g);margin:0;border:0;padding:0;display:flex;align-items:center;gap:8px}
:root[data-theme="dark"] .cp-head h3{color:var(--gold)}
.cp-nav{display:flex;align-items:center;gap:6px}
.cp-nav button{width:30px;height:30px;border-radius:50%;border:1px solid var(--line);background:var(--card);color:var(--ink);font-size:16px;display:grid;place-items:center;min-height:0;transition:.15s}
.cp-nav button:hover{border-color:var(--gold);color:var(--g)}
.cp-cnt{font-size:12px;font-weight:700;color:var(--mut);min-width:44px;text-align:center}
.cp-view{position:relative;overflow:hidden}
.cp-slide{display:none;padding:16px;gap:16px;align-items:center;grid-template-columns:108px 1fr}
.cp-slide.on{display:grid;animation:fadeUp .35s ease}
.cp-ph{position:relative;width:108px;height:108px;border-radius:12px;background:var(--bg2);border:2px solid var(--gold);overflow:hidden;display:grid;place-items:center;flex:none}
.cp-ph img{width:100%;height:100%;object-fit:cover}
.cp-bd{min-width:0}
.cp-bd h4{font:700 17.5px/1.3 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;margin:4px 0 3px}
.cp-tenure{display:inline-block;font-size:11px;font-weight:700;padding:2px 9px;border-radius:12px;background:var(--g);color:#fff;margin-right:6px}
.cp-dots{display:flex;gap:5px;justify-content:center;padding:0 16px 12px}
.cp-dots button{width:18px;height:4px;border-radius:2px;background:var(--line);min-height:0;transition:.2s}
.cp-dots button.on{background:var(--gold);width:28px}
@media(max-width:560px){.cp-slide{grid-template-columns:1fr;text-align:center;justify-items:center}}
.com-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(220px,100%),1fr));gap:10px}
.com-card{display:flex;align-items:center;gap:11px;padding:10px 12px;background:var(--card);border:1px solid var(--line);border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,.03)}
.com-av{position:relative;width:46px;height:46px;border-radius:50%;background:var(--bg2);border:1px solid var(--line);overflow:hidden;flex:none;display:grid;place-items:center}
.com-av img{width:100%;height:100%;object-fit:cover}
.com-info{min-width:0}
.com-info .mem-desig{font-size:10px;padding:1px 7px;margin-bottom:3px}
.com-info h4{font:700 14px/1.25 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;overflow-wrap:anywhere}
.com-info p{font-size:11.5px;color:var(--mut);margin-top:2px;line-height:1.35}
.assoc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(240px,100%),1fr));gap:10px}
.assoc-card{display:flex;align-items:center;gap:11px;padding:11px 13px;background:var(--card);border:1px solid var(--line);border-left:3px solid var(--g);border-radius:10px}
.assoc-empty{padding:12px 14px;border:1px dashed var(--line);border-radius:10px;background:var(--bg2);font-size:13px;color:var(--mut)}
.mou-card{background:var(--card);border:1px solid var(--line);border-top:4px solid var(--gold);border-radius:12px;padding:18px;display:flex;flex-direction:column;gap:8px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.media-box{position:relative;height:165px;overflow:hidden;background:#0c1b15}
.media-box img,.media-box video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.ft-gov{max-width:1280px;margin:18px auto 0;padding:14px 18px;background:rgba(0,0,0,.22);border:1px solid rgba(229,167,59,.35);border-radius:10px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between}
.ft-gov b{color:var(--gold);font:700 12.5px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;letter-spacing:.05em}
.ft-gov-links{display:flex;flex-wrap:wrap;gap:12px}
.ft-gov-links a{color:#fff;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);padding:5px 12px;border-radius:18px;font-size:12px;font-weight:600;transition:.15s}
.ft-gov-links a:hover{background:var(--gold);color:#11271f;border-color:var(--gold)}

.cols{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));gap:16px}
form{display:grid;gap:10px;max-width:520px}
input,textarea,select{padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);font:inherit;max-width:100%}

/* Professional Footer */
footer{margin-top:68px;background:var(--g2);color:#c9dbd3;padding:42px 28px 24px;font-size:13px}
.ft-grid{max-width:1280px;margin:0 auto;display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:28px;padding-bottom:26px;border-bottom:1px solid rgba(255,255,255,.12)}
.ft-brand{display:flex;align-items:center;gap:12px;margin-bottom:10px}
.ft-brand img{width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);background:#fff}
.ft-grid h4{font:700 14px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--gold);margin-bottom:10px;letter-spacing:.05em}
.ft-brand h4{margin-bottom:0}
.ft-grid p,.ft-grid li{color:#b7cdc4;line-height:1.7;list-style:none}
.ft-grid a:hover{color:#fff;text-decoration:underline}
.ft-bot{max-width:1280px;margin:18px auto 0;display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;font-size:12px;color:#9bb6ab}
@media(max-width:860px){.ft-grid{grid-template-columns:1fr 1fr}.stats-in{grid-template-columns:repeat(2,1fr)}}
@media(max-width:540px){.ft-grid{grid-template-columns:1fr}}

.vis{display:inline-flex;flex-wrap:wrap;gap:6px 10px;align-items:center;padding:5px 12px;border-radius:8px;background:rgba(0,0,0,.22);border:1px solid rgba(229,167,59,.35);font-size:11.5px;color:#d6e5de}
.vis b{color:var(--gold);font-weight:700}
.vis i{font-style:normal;opacity:.45}

/* Modal (Place & Article) */
.mod{position:fixed;inset:0;z-index:100;background:rgba(5,15,11,.78);backdrop-filter:blur(4px);display:none;align-items:flex-start;justify-content:center;overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:30px 14px}
.mod.on{display:flex}
.art{background:var(--card);width:100%;max-width:740px;border-radius:14px;padding:30px clamp(18px,5vw,48px) 40px;box-shadow:0 20px 60px rgba(0,0,0,.4)}
.art h2{font:700 30px/1.25 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin:6px 0 4px}
.art .body p{font:400 var(--fs,18px)/1.85 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin-top:16px;max-width:62ch}
.art .bar{display:flex;gap:6px;justify-content:space-between;align-items:center;color:var(--mut);font-size:13px}
.art .bar button{border:1px solid var(--line);border-radius:6px;padding:4px 10px}
.acts{display:flex;flex-wrap:wrap;gap:10px}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}.chips button{padding:6px 16px;border:1px solid var(--g);border-radius:20px;font-size:13px}.chips button[aria-pressed=true]{background:var(--g);color:#fff}
.gi{display:block;width:100%;text-align:left;background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;transition:.25s}.gi:hover{transform:translateY(-4px);box-shadow:var(--sh)}
.ph{position:relative;height:160px;overflow:hidden}.ph img,.big img,.dthumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}.gi span{display:block;padding:11px 13px;font:700 14.5px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif}
.big{position:relative;height:320px;border-radius:10px;overflow:hidden;margin:14px 0}
.pl{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:16px 0 4px;padding:12px;background:var(--bg);border-radius:10px;font-size:13px}.pl .btn{margin:0}.pl select{padding:4px 8px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--ink)}#vn{color:#b0562b;flex-basis:100%}.rd{background:rgba(229,167,59,.28);border-radius:6px;box-shadow:0 0 0 6px rgba(229,167,59,.28)}

/* Skeleton Loader */
.sk{background:var(--sand)}
.sk::before{content:"";position:absolute;inset:0;z-index:2;background:linear-gradient(90deg,transparent,rgba(255,255,255,.5),transparent);transform:translateX(-100%);animation:shim 1.3s infinite;pointer-events:none}
.sk.ok::before{display:none}
@keyframes shim{to{transform:translateX(100%)}}
.ph img,.big img,.im img,.dthumb img{opacity:0;transition:opacity .5s}
.ph img.l,.big img.l,.im img.l,.dthumb img.l{opacity:1}
.bg img{opacity:.8;z-index:1}
.im{position:relative;overflow:hidden}
.im img,.bg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}

/* Admin Panel Overlay */
.adm-ov{position:fixed;inset:0;z-index:200;background:rgba(7,16,13,.82);backdrop-filter:blur(6px);display:none;align-items:center;justify-content:center;padding:16px}
.adm-ov.on{display:flex}
.adm-shell{width:100%;max-width:1240px;height:min(92vh,880px);background:var(--bg);color:var(--ink);border:1px solid var(--line);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 24px 70px rgba(0,0,0,.5)}
.adm-top{background:var(--g2);color:#fff;padding:14px 22px;display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid rgba(255,255,255,.1)}
.adm-top h2{font:700 17px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--gold);letter-spacing:.04em;display:flex;align-items:center;gap:10px}
.adm-timer{font:600 12px/1 'Noto Sans',system-ui,sans-serif;padding:6px 11px;border-radius:8px;background:rgba(255,255,255,.08);border:1px solid rgba(229,167,59,.35);color:#d6e5de;white-space:nowrap;font-variant-numeric:tabular-nums}
.adm-timer b{color:var(--gold)}
.adm-timer.warn{border-color:#e56b5d;background:rgba(185,56,44,.25);color:#ffd6d1}
.adm-timer.warn b{color:#ff9e92}
.adm-body{flex:1;min-height:0;display:grid;grid-template-columns:230px 1fr}
.adm-nav{background:var(--card);border-right:1px solid var(--line);padding:14px 10px;display:flex;flex-direction:column;gap:4px;overflow-y:auto}
.adm-nav button{text-align:left;padding:10px 14px;border-radius:9px;font-size:13.5px;font-weight:600;color:var(--mut);display:flex;align-items:center;justify-content:space-between;gap:8px;transition:.15s}
.adm-nav button:hover{background:var(--bg2);color:var(--ink)}
.adm-nav button.on{background:var(--g);color:#fff}
.adm-nav .pill{font-size:11px;padding:1px 7px;border-radius:10px;background:rgba(229,167,59,.2);color:var(--gold2)}
.adm-nav button.on .pill{background:var(--gold);color:#11271f}
.adm-main{padding:22px 26px;overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain}
.adm-card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px 20px;margin-bottom:18px}
.adm-card h3{font:700 17px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;gap:10px}
.adm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.adm-stat{background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:14px}
.adm-stat b{display:block;font:700 24px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g)}
:root[data-theme="dark"] .adm-stat b{color:var(--gold)}
.adm-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:10px}
.adm-row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:10px}
.fld{display:flex;flex-direction:column;gap:4px;margin-bottom:10px}
.fld label{font-size:12px;font-weight:600;color:var(--mut)}
.adm-list{display:grid;gap:10px}
.adm-item{background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:12px 14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.nav-vis-row{background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:11px 14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}
.nav-vis-toggles{display:flex;flex-wrap:wrap;gap:14px;align-items:center;font-size:12.5px}
.nav-vis-toggles label{display:inline-flex;align-items:center;gap:6px;cursor:pointer;user-select:none;font-weight:600}
.nav-vis-toggles label.dis{opacity:.45;cursor:not-allowed}
.adm-item-info{flex:1;min-width:200px}
.adm-item-acts{display:flex;flex-wrap:wrap;gap:6px}
.abtn{padding:6px 12px;border-radius:7px;font-size:12px;font-weight:600;border:1px solid var(--line);background:var(--card);color:var(--ink);transition:.15s}
.abtn:hover{border-color:var(--g)}
.abtn.pri{background:var(--g);color:#fff;border-color:var(--g)}
.abtn.gold{background:var(--gold);color:#11271f;border-color:var(--gold)}
.abtn.ok{background:var(--ok);color:#fff;border-color:var(--ok)}
.abtn.dan{background:var(--err);color:#fff;border-color:var(--err)}
.style-pick{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-bottom:16px}
.style-opt{border:2px solid var(--line);border-radius:12px;padding:14px;text-align:left;background:var(--bg);transition:.2s}
.style-opt:hover{border-color:var(--g)}
.style-opt.on{border-color:var(--gold);background:rgba(229,167,59,.1)}
.style-opt b{display:block;font-size:14px;margin-bottom:4px}
.style-opt span{font-size:12px;color:var(--mut)}
.adm-login{max-width:400px;width:100%;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:28px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.45)}
.adm-login img{width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);margin:0 auto 10px;display:block;background:#fff}
.adm-login h3{font:700 22px 'Noto Sans Display','Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,sans-serif;color:var(--g);margin-bottom:6px}
:root[data-theme="dark"] .adm-login h3{color:var(--gold)}
.toast{position:fixed;bottom:22px;right:22px;z-index:300;background:var(--g2);color:#fff;border:1px solid var(--gold);padding:10px 18px;border-radius:10px;font-size:13.5px;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.35);opacity:0;transform:translateY(12px);pointer-events:none;transition:.25s}
.toast.on{opacity:1;transform:none}

/* 1-Tap Automated Slideshow */
.ss-ov{position:fixed;inset:0;z-index:250;background:#07120e;color:#fff;display:none;flex-direction:column;justify-content:space-between;user-select:none}
.ss-ov.on{display:flex}
.ss-prog{height:4px;background:rgba(255,255,255,.15);width:100%;overflow:hidden}
.ss-prog i{display:block;height:100%;background:var(--gold);width:0}
.ss-prog.run i{animation:ssprog var(--ssd,4s) linear forwards}
@keyframes ssprog{from{width:0}to{width:100%}}
.ss-top{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 18px;background:linear-gradient(180deg,rgba(0,0,0,.75),transparent);z-index:2}
.ss-cnt{font:600 13px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;letter-spacing:.1em;color:#d6e3dd}
.ss-cnt b{color:var(--gold);font-size:16px}
.ss-ctrls{display:flex;gap:8px;align-items:center}
.ss-btn{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.28);border-radius:20px;padding:6px 14px;font-size:12.5px;font-weight:600;backdrop-filter:blur(4px);transition:.15s}
.ss-btn:hover{background:var(--gold);color:#11271f;border-color:var(--gold)}
.ss-stage{position:relative;flex:1;min-height:0;display:flex;align-items:center;justify-content:center;padding:12px 56px;overflow:hidden}
.ss-stage img{max-width:100%;max-height:100%;object-fit:contain;border-radius:10px;box-shadow:0 16px 50px rgba(0,0,0,.6);opacity:0;transition:opacity .45s ease}
.ss-stage img.l{opacity:1}
.ss-nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;background:rgba(13,45,36,.75);border:1px solid rgba(255,255,255,.35);color:#fff;font-size:22px;display:grid;place-items:center;z-index:3}
.ss-nav:hover{border-color:var(--gold);color:var(--gold)}
.ss-nav.prev{left:12px}.ss-nav.next{right:12px}
.ss-cap{padding:16px 24px 22px;background:linear-gradient(0deg,rgba(0,0,0,.88),rgba(0,0,0,.45) 75%,transparent);text-align:center}
.ss-cap h3{font:700 clamp(18px,3vw,26px)/1.25 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;color:#fff;margin:4px 0}
.ss-cap p{font-size:13.5px;color:#d8e3de;max-width:62ch;margin:0 auto}
@media(max-width:640px){.ss-stage{padding:8px 10px}.ss-nav{width:36px;height:36px;font-size:18px}.ss-cap{padding:12px 14px 18px}}

@media(max-width:860px){
  .mapbox{grid-template-columns:1fr}.sign{display:none}.top{padding:12px 16px}.sub{padding:0 16px}
  .adm-body{grid-template-columns:1fr;grid-template-rows:auto 1fr}
  .adm-nav{flex-direction:row;overflow-x:auto;border-right:0;border-bottom:1px solid var(--line);padding:8px}
  .adm-nav button{white-space:nowrap}
  .adm-row,.adm-row3{grid-template-columns:1fr}
}
img,svg{max-width:100%}body{overflow-x:clip;font-size:clamp(14px,.35vw + 13px,16px)}
.menu{display:none;width:44px;height:44px;border:1px solid var(--g);border-radius:8px;font-size:22px;color:var(--g)}
:root[data-theme="dark"] .menu{border-color:var(--gold);color:var(--gold)}
@media(prefers-color-scheme:dark){:root:not([data-theme="light"]) .menu{border-color:var(--gold);color:var(--gold)}}
.btn,.chips button,.zoom button,.arr{min-height:40px}input,textarea,select{font-size:16px}form{max-width:100%}
@media(hover:none){.c:hover,.gi:hover{transform:none;box-shadow:none}}
@media(min-width:1600px){.wrap{max-width:1500px}.grid{grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}}
@media(max-width:1100px){.mnav{gap:4px 10px;font-size:13px}.top{padding:10px 20px}}
@media(max-width:960px){.top-tools{order:2;margin-left:auto}.menu{display:grid;place-items:center;order:3}.mnav{display:none;order:4;flex-basis:100%;flex-direction:column;gap:0;border-top:1px solid var(--line);padding-top:6px}.mnav.open{display:flex}.mnav a{padding:12px 6px;min-height:44px}.mnav a.on{padding:12px 14px}.brand{flex:1 1 200px}}
@media(max-width:640px){
  .top{padding:10px 14px;gap:8px}
  .brand{flex:1 1 auto;min-width:0;gap:10px}.brand h1{font-size:14.5px}.brand p{display:none}.brand-logo{width:44px;height:44px}
  .menu{order:2}
  .top-tools{order:3;flex-basis:100%;margin-left:0;justify-content:space-between;padding-top:8px;border-top:1px solid var(--line);flex-wrap:wrap;gap:6px}
  .sub{height:46px;padding:0 12px;gap:16px}.sub b{display:none}
  .stats-in{padding:12px 14px;gap:8px}.stat-it{padding:4px 6px;gap:8px}.stat-num{font-size:20px}.stat-lbl{font-size:11.5px}
  .wrap{padding:32px 14px 6px}.st{font-size:23px}.st::after{margin:6px 0 14px}
  .grid{grid-template-columns:repeat(2,1fr);gap:12px}.cols{grid-template-columns:1fr}.ph{height:115px}.c .im{height:105px}.c .bd{padding:10px}.c h4{font-size:14px}
  .hero{height:clamp(380px,64vh,500px)}.sl::after{background:linear-gradient(0deg,rgba(8,20,15,.92),rgba(8,20,15,.5) 60%,rgba(8,20,15,.15))}.sl .tx{top:auto;bottom:56px;left:16px;right:16px}.tx p{font-size:14px;margin-bottom:16px}.tx h2{font-size:clamp(26px,8.5vw,38px);margin-bottom:10px}.arr{display:none}.cta{padding:12px 20px}.cta.g{display:none}
  .dots{gap:4px;bottom:22px;left:16px;transform:none}.dots button{width:12px}.cnt{bottom:14px;right:16px}
  .bg svg{height:70%}.info{padding:16px}#lmap{height:360px}.mtools{gap:8px}.seg button{padding:6px 10px;font-size:12px}
  .c .btn{display:block;width:100%;text-align:center;margin-top:8px;padding:9px 6px;font-size:12.5px}
  .gal-bar{flex-direction:column;align-items:stretch}.search-in{width:100%;min-width:0}
  .chrono-vertical{margin-left:6px;padding-left:18px}.chrono-vertical .ch-item{padding:14px}.chrono-vertical .ch-item::before{left:-27px}
  .rev-summary{padding:14px 16px}.rev-summary .btn{width:100%}.rev-card{padding:16px}.rev-form-box{padding:16px}
  .mod{padding:0}.art{border-radius:0;min-height:100dvh;padding:16px 16px 36px}.art h2{font-size:23px}.art .bar button{padding:8px 12px}.big{height:210px}
  .pl .btn{padding:10px 14px}.pl{gap:8px}.lead{font-size:14px}.lang button{padding:6px 9px;font-size:12px}
  .adm-ov{padding:0}.adm-shell{height:100dvh;max-height:100dvh;border-radius:0;border:0}
  .adm-top{padding:10px 14px;flex-wrap:wrap}.adm-top h2{font-size:15px}
  .adm-main{padding:14px}.adm-card{padding:14px}
  .adm-grid,.style-pick{grid-template-columns:1fr}
  .adm-item-info{min-width:0;width:100%}.adm-item-acts{width:100%}
  .toast{left:14px;right:14px;bottom:14px;text-align:center}
  footer{padding:32px 16px 20px}
}
@media(max-width:340px){.grid{grid-template-columns:1fr}.stats-in{grid-template-columns:1fr}.top-tools{justify-content:center}}
@media(max-height:480px) and (orientation:landscape){.hero{height:auto;min-height:100vh}.sl .tx{top:20px;bottom:auto}.tx h2{font-size:28px;margin:2px 0 8px}.tx p{display:none}.sub{position:static}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}html{scroll-behavior:auto}}

/* Social Links & Floating WhatsApp Button */
.social-links{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
.social-links a{width:36px;height:36px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.22);color:#fff;transition:.2s}
.social-links a:hover{background:var(--gold);color:#11271f;border-color:var(--gold);transform:translateY(-2px)}
.social-links svg{width:17px;height:17px;fill:currentColor}
.wa-float{position:fixed;right:20px;bottom:20px;z-index:180;width:54px;height:54px;border-radius:50%;background:#25D366;color:#fff;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(0,0,0,.3);border:2px solid #fff;transition:transform .2s,box-shadow .2s}
.wa-float:hover{transform:scale(1.08);box-shadow:0 10px 26px rgba(37,211,102,.45)}
.wa-float svg{width:28px;height:28px;fill:#fff}
@media(max-width:640px){.wa-float{right:14px;bottom:14px;width:48px;height:48px}.wa-float svg{width:24px;height:24px}}
</style>
</head>
<body>
<header class="top" id="home">
  <div class="brand">
    <img src="assets/logo.jpg" alt="Alipurduar Heritage Society Logo" class="brand-logo">
    <div><h1 id="brandTitle"><?= $publicState['settings']['brandTitle'] ?></h1><p id="tag"></p></div>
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
<div class="adm-ov" id="adminOv" role="dialog" aria-modal="true" aria-label="Admin Panel"></div>
<div class="ss-ov" id="ssOv" role="dialog" aria-modal="true" aria-label="Automated Slideshow"></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<a id="waFloat" class="wa-float" href="#" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp" title="Chat on WhatsApp" style="display:none"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C9.4 3 4 8.4 4 15c0 2.1.6 4.2 1.6 6L4 29l8.2-1.5c1.7.9 3.6 1.4 5.8 1.4 6.6 0 12-5.4 12-12S22.6 3 16 3zm0 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-4.9.9.9-4.7-.2-.4c-1-1.5-1.5-3.2-1.5-5 0-5.4 4.4-9.8 9.8-9.8s9.8 4.4 9.8 9.8-4.4 9.8-9.8 9.8zm5.4-7.3c-.3-.1-1.8-.9-2.1-1s-.5-.1-.7.1-.8 1-1 1.2-.4.2-.7.1c-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1s0-.5.1-.6c.1-.1.3-.4.4-.5.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5s-.7-1.7-1-2.3c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4s-1 1-1 2.4 1 2.8 1.2 3c.1.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3z"/></svg></a>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>window.LF=window.L&&window.L.noConflict?window.L.noConflict():null;</script>
<script>
window.__AHS_STATE__ = <?= json_encode($publicState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
window.__AHS_AUTHED__ = <?= $isAdmin ? 'true' : 'false' ?>;
window.__AHS_SESSION__ = <?= json_encode($sessionMeta) ?>;

const T={
  tag:["Preserving the History, Heritage and Collective Memory of Alipurduar","আলিপুরদুয়ারের ইতিহাস, ঐতিহ্য ও সম্মিলিত স্মৃতির সংরক্ষণ","अलीपुरद्वार के इतिहास, विरासत और सामूहिक स्मृति का संरक्षण"],
  explore:["Explore the collections","সংগ্রহ দেখুন","संग्रह देखें"],
  more:["View details","বিস্তারিত দেখুন","विवरण देखें"],
  read:["Read the article","প্রবন্ধ পড়ুন","लेख पढ़ें"],
  close:["Close","বন্ধ করুন","बंद करें"],
  showmap:["Show on map","মানচিত্রে দেখুন","मानचित्र पर देखें"],
  locs:["Locations","স্থানসমূহ","स्थान"],
  mst:["Map","মানচিত্র","मानचित्र"],mte:["Terrain","ভূপ্রকৃতি","भू-आकृति"],msa:["Satellite","উপগ্রহ","उपग्रह"],
  reset:["Reset view","দৃশ্য রিসেট","दृश्य रीसेट"],fs:["Full screen","পূর্ণ পর্দা","पूर्ण स्क्रीन"],
  mapfail:["The interactive map could not load. Please check your internet connection.","ইন্টারঅ্যাক্টিভ মানচিত্র লোড হয়নি। ইন্টারনেট সংযোগ দেখুন।","इंटरैक्टिव मानचित्र लोड नहीं हुआ। कृपया इंटरनेट कनेक्शन जाँचें।"],
  mapnotile:["Map tiles could not load. Pins and details still work.","মানচিত্রের টাইল লোড হয়নি। পিন ও তথ্য কাজ করছে।","मानचित्र टाइल लोड नहीं हुए। पिन और विवरण काम कर रहे हैं।"],
  approx:["Map positions are approximate.","মানচিত্রের অবস্থান আনুমানিক।","मानचित्र पर स्थान अनुमानित हैं।"],
  cred:["Photographs: Wikimedia Commons & Society Archive. Each image keeps its own licence and credit.","আলোকচিত্র: উইকিমিডিয়া কমন্স ও সোসাইটি সংগ্রহ। প্রতিটি ছবির নিজস্ব লাইসেন্স ও স্বীকৃতি আছে।","छायाचित्र: विकिमीडिया कॉमन्स व सोसाइटी अभिलेखागार। प्रत्येक चित्र का अपना लाइसेंस और श्रेय है।"],
  crl:["Photo credit and licence","ছবির স্বীকৃতি ও লাইসেন্স","चित्र श्रेय और लाइसेंस"],
  listen:["Listen","শুনুন","सुनें"],pause:["Pause","থামান","रोकें"],resume:["Resume","চালু করুন","जारी रखें"],stop:["Stop","বন্ধ","बंद"],spd:["Speed","গতি","गति"],
  nv2:["No native Bengali or Hindi voice was found, so audio is paused to avoid wrong pronunciation.","এই ডিভাইসে বাংলা বা হিন্দির নিজস্ব কণ্ঠস্বর নেই, তাই ভুল উচ্চারণ এড়াতে অডিও থামানো হয়েছে।","इस डिवाइस पर बांग्ला या हिन्दी की अपनी आवाज़ नहीं मिली, इसलिए ऑडियो रोका गया है।"],vc:["Voice","কণ্ঠস্বর","आवाज़"],
  bull:["Listen to all articles (news bulletin)","সব প্রবন্ধ শুনুন (সংবাদ-বুলেটিন)","सभी लेख सुनें (समाचार बुलेटिन)"],
  nov:["No voice for this language was found on this device.","এই ভাষার কণ্ঠস্বর এই ডিভাইসে পাওয়া যায়নি।","इस भाषा की आवाज़ इस डिवाइस पर नहीं मिली।"],
  pick:["Select a pin on the map to see details.","বিস্তারিত দেখতে মানচিত্রে একটি চিহ্নে ক্লিক করুন।","विवरण देखने के लिए मानचित्र पर किसी चिह्न पर क्लिक करें।"],
  send:["Send message","বার্তা পাঠান","संदेश भेजें"],
  sent:["Thank you. Your message has been recorded.","ধন্যবাদ। আপনার বার্তা সংরক্ষিত হয়েছে।","धन्यवाद। आपका संदेश सहेजा गया है।"],
  nm:["Name","নাম","नाम"],em:["Email","ইমেল","ईमेल"],ms:["Message","বার্তা","संदेश"],
  note:["Curated digital archive entries managed by the Society.","সোসাইটি দ্বারা পরিচালিত ডিজিটাল সংগ্রহশালার নথি।","सोसाइटी द्वारा संचालित डिजिटल अभिलेखागार प्रविष्टियाँ।"],
  home:["Home","হোম","होम"],about:["About Us","আমাদের কথা","हमारे बारे में"],work:["Our Work","আমাদের কাজ","हमारा कार्य"],museum:["Digital Museum","ডিজিটাল জাদুঘর","डिजिटल संग्रहालय"],notices:["Notices","বিজ্ঞপ্তি","सूचनाएँ"],news:["News & Events","খবর ও অনুষ্ঠান","समाचार व कार्यक्रम"],pubs:["Publications","প্রকাশনা","प्रकाशन"],gallery:["Gallery","গ্যালারি","गैलरी"],reviews:["Reviews","মতামত","समीक्षाएँ"],contact:["Contact","যোগাযোগ","संपर्क"],
  photos:["Photographs","আলোকচিত্র","छायाचित्र"],docs:["Documents","নথিপত্র","दस्तावेज़"],sites:["Heritage Sites","ঐতিহ্যস্থল","धरोहर स्थल"],oral:["Oral History","মৌখিক ইতিহাস","मौखिक इतिहास"],comm:["Communities","জনগোষ্ঠী","समुदाय"],pers:["Personalities","ব্যক্তিত্ব","व्यक्तित्व"],maps:["Maps & Timelines","মানচিত্র ও সময়রেখা","मानचित्र व समयरेखा"],research:["Research Archive","গবেষণা সংগ্রহ","शोध अभिलेखागार"],
  aboutT:["Founded in 2018, the Society documents, protects and shares the heritage of the Dooars: its forts, railways, forests, tea gardens and the people who shaped them.","২০১৮ সালে প্রতিষ্ঠিত এই সংস্থা ডুয়ার্সের দুর্গ, রেলপথ, বন, চা-বাগান ও মানুষের ঐতিহ্য নথিভুক্ত, সংরক্ষণ ও প্রচার করে।","2018 में स्थापित यह संस्था डुआर्स की विरासत — किले, रेलमार्ग, जंगल, चाय बागान और उनसे जुड़े लोगों — का दस्तावेज़ीकरण, संरक्षण और प्रसार करती है।"],
  chronoTitle:["Historical Chronology","ঐতিহাসিক সময়রেখা","ऐतिहासिक कालक्रम"],
  revLead:["Reflections from historians, researchers, students, and heritage visitors.","ইতিহাসবিদ, গবেষক, শিক্ষার্থী ও দর্শনার্থীদের মতামত।","इतिहासकारों, शोधकर्ताओं, विद्यार्थियों और आगंतुकों के विचार।"],
  revWrite:["Share Your Review","আপনার মতামত লিখুন","अपनी समीक्षा लिखें"],
  revThanks:["Thank you! Your review has been submitted for admin approval.","ধন্যবাদ! আপনার মতামত অনুমোদনের জন্য জমা হয়েছে।","धन्यवाद! आपकी समीक्षा व्यवस्थापक की स्वीकृति के लिए भेजी गई है।"],
  noticesLead:["Official announcements, calls for contributions, and public notices from the Society.","সোসাইটির আনুষ্ঠানিক ঘোষণা, সংগ্রহ আহ্বান ও জনবিজ্ঞপ্তি।","सोसाइटी की आधिकारिक घोषणाएँ, योगदान हेतु आह्वान और जन सूचनाएँ।"],
  blogsLead:["Field notes, heritage stories, and research essays from our contributors.","ক্ষেত্রসমীক্ষা, ঐতিহ্যের গল্প ও গবেষণামূলক নিবন্ধ।","क्षेत्रीय टिप्पणियाँ, विरासत कथाएँ और शोध निबंध।"],
  membersLead:["Our Chief Patron, Distinguished Members, and Society Contributors.","আমাদের প্রধান পৃষ্ঠপোষক, বিশিষ্ট সদস্যবৃন্দ ও অবদানকারী।","हमारे मुख्य संरक्षक, विशिष्ट सदस्य एवं योगदानकर्ता।"],
  mouLead:["Official Memoranda of Understanding and institutional partnerships.","প্রাতিষ্ঠানিক সমঝোতা স্মারক ও অংশীদারিত্ব।","आधिकारिक समझौता ज्ञापन एवं संस्थागत साझेदारी।"],
  pubsLead:["Curated online publications, government portals, and research links.","নির্বাচিত অনলাইন প্রকাশনা, সরকারি পোর্টাল ও গবেষণার লিংক।","चयनित ऑनलाइन प्रकाशन, सरकारी पोर्टल और शोध लिंक।"],
  searchGal:["Search gallery...","গ্যালারি খুঁজুন...","गैलरी खोजें..."],
  slideshow:["▶ Automated Slideshow","▶ স্বয়ংক্রিয় স্লাইডশো","▶ स्वचालित स्लाइडशो"],
  blogs:["Blogs","ব্লগ","ब्लॉग"],members:["Members","সদস্যবৃন্দ","सदस्य"],mou:["MOU","সমঝোতা স্মারক","समझौता ज्ञापन"],
  consultation:["Research & Academic Consultation","গবেষণা ও শিক্ষায়তনিক পরামর্শ","शोध एवं शैक्षणिक परामर्श"],
  consultationNav:["Consultation","পরামর্শ","परामर्श"],
  consultationLead:["Scholarly guidance, archival references, and institutional research collaboration for universities, scholars, and heritage projects.","বিশ্ববিদ্যালয়, গবেষক ও ঐতিহ্য প্রকল্পের জন্য শিক্ষায়তনিক পরামর্শ, সংগ্রহ-সহায়তা ও যৌথ গবেষণা উদ্যোগ।","विश्वविद्यालयों, शोधकर्ताओं और विरासत परियोजनाओं के लिए शैक्षणिक परामर्श, अभिलेखीय मार्गदर्शन और सहयोगात्मक शोध।"],
  readMore:["Read more","আরও পড়ুন","और पढ़ें"],
  showLess:["Show less","কম দেখুন","कम दिखाएँ"]
};
const AR={al:["Alipurduar district","আলিপুরদুয়ার জেলা","अलीपुरद्वार ज़िला"]};
const GC={all:["All","সব","सभी"],h:["Heritage","ঐতিহ্য","विरासत"],n:["Nature","প্রকৃতি","प्रकृति"],c:["Culture","সংস্কৃতি","संस्कृति"]};

let S = window.__AHS_STATE__;
let admAuthed = !!window.__AHS_AUTHED__, admTab = "dashboard";
let L = S.settings.defaultLang || 0, cur = 0, sel = null, timer, gf = "all", gSearch = "", ntAuto = S.settings.noticeAutoScroll !== false;
const t = k => (k === "tag" ? S.settings.tag[L] : k === "aboutT" ? S.settings.about[L] : (T[k] ? T[k][L] : k));


// ---------- visitor counter ----------
const VT={v:["Visitors","দর্শনার্থী","आगंतुक"],td:["Today","আজ","आज"],pv:["Page views","পৃষ্ঠা দর্শন","पृष्ठ दर्शन"]};
let VIS=null;
const vnum=n=>Number(n).toLocaleString(["en-IN","bn-IN","hi-IN"][L]);
function paintVisitors(){
  const el=document.getElementById("visStat");
  if(!el)return;
  if(!VIS){el.innerHTML=`👁 ${VT.pv[L]}: <b>—</b>`;return;}
  el.innerHTML=`👁 ${VT.pv[L]}: <b>${vnum(VIS.views)}</b><i>|</i>👥 ${VT.v[L]}: <b>${vnum(VIS.total)}</b><i>|</i>${VT.td[L]}: <b>${vnum(VIS.today)}</b>`;
}
fetch("visitors.php?action=hit",{method:"POST",credentials:"same-origin"})
  .then(r=>r.json())
  .then(d=>{if(d&&d.ok){VIS=d;paintVisitors()}else console.warn("Visitor counter:",d&&d.error)})
  .catch(err=>console.warn("Visitor counter unavailable:",err));

async function api(action, body = null, isForm = false) {
  const opts = { method: body ? "POST" : "GET", credentials: "same-origin" };
  if (body) {
    if (isForm) opts.body = body;
    else { opts.headers = { "Content-Type": "application/json" }; opts.body = JSON.stringify(body); }
  }
  const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, opts);
  const data = await res.json();
  if (res.status === 401 && admAuthed && action !== "logout" && action !== "login") {
    handleSessionExpired(data.error || "Session expired. Please log in again.");
  }
  if (!res.ok || !data.ok) throw new Error(data.error || "Request failed");
  return data;
}

async function saveState() {
  if (!admAuthed) return;
  try {
    await api("save_state", S);
  } catch (err) {
    toast(err.message || "Failed to save to server", true);
  }
}

function applyTheme(mode) {
  const root = document.documentElement;
  if (mode === "dark" || mode === "light") root.setAttribute("data-theme", mode);
  else root.removeAttribute("data-theme");
  const btn = document.getElementById("themeBtn");
  if (btn) {
    const isD = mode === "dark" || (mode === "auto" && window.matchMedia && matchMedia("(prefers-color-scheme:dark)").matches);
    btn.textContent = isD ? "🌙" : "☀";
    btn.title = "Theme: " + mode;
  }
}
applyTheme(S.settings.theme || "auto");

function toast(msg, err) {
  const el = document.getElementById("toast"); if (!el) return;
  el.textContent = msg; el.style.borderColor = err ? "#e06c5c" : "var(--gold)";
  el.classList.add("on"); clearTimeout(toast._t);
  toast._t = setTimeout(() => el.classList.remove("on"), 2800);
}

const MS=[
["photos",["Rare and unpublished photographs of the district.","জেলার দুর্লভ ও অপ্রকাশিত আলোকচিত্র।","ज़िले के दुर्लभ और अप्रकाशित छायाचित्र।"],[],["buxafort","nalrajagarh","ahs150launch","buxatr","jaldapara","mahakal"]],
["docs",["Maps, reports and letters from the colonial and post-colonial record.","ঔপনিবেশিক ও উত্তর-ঔপনিবেশিক নথির মানচিত্র, প্রতিবেদন ও চিঠি।","औपनिवेशिक और उत्तर-औपनिवेशिक अभिलेखों के मानचित्र, रिपोर्ट और पत्र।"],[["Survey maps","জরিপ মানচিত্র","सर्वेक्षण मानचित्र"],["Treaty papers","চুক্তিপত্র","संधि पत्र"],["Tea estate records","চা-বাগানের নথি","चाय बागान अभिलेख"]],[]],
["sites",["Forts, stations, ruins and heritage sites across the region.","অঞ্চলজুড়ে দুর্গ, স্টেশন, ধ্বংসাবশেষ ও ঐতিহ্যবাহী স্থান।","पूरे क्षेत्र के किले, स्टेशन, खंडहर और विरासत स्थल।"],[],["buxafort","nalrajagarh","chilapata","rajabhat","junction","jayanti"]],
["oral",["Memories from people who lived through the changes.","পরিবর্তনের সাক্ষী মানুষের স্মৃতিকথা।","बदलावों के साक्षी लोगों की यादें।"],[["Railway families","রেল পরিবারের কথা","रेल परिवारों की बातें"],["Tea garden workers","চা-শ্রমিকের কথা","चाय श्रमिकों की बातें"],["Border traders","সীমান্ত ব্যবসায়ী","सीमा व्यापारी"]],[]],
["comm",["Toto, Mech, Rabha, Rajbanshi, Santhal, Oraon, Nepali and Drukpa communities.","টোটো, মেচ, রাভা, রাজবংশী, সাঁওতাল, ওরাওঁ, নেপালি ও ড্রুকপা জনগোষ্ঠী।","तोतो, मेच, राभा, राजबंशी, संथाल, उराँव, नेपाली और ड्रुकपा समुदाय।"],[["Toto","টোটো","तोतो"],["Mech","মেচ","मेच"],["Rajbanshi","রাজবংশী","राजबंशी"],["Santhal","সাঁওতাল","संथाल"]],["totopara","","",""]],
["pers",["Profiles of people who shaped the region. Profiles are being compiled.","এই অঞ্চল গড়ার মানুষদের পরিচিতি। তথ্য সংকলন চলছে।","क्षेत्र को गढ़ने वाले लोगों के परिचय। संकलन जारी है।"],[["Freedom fighters","স্বাধীনতা সংগ্রামী","स्वतंत्रता सेनानी"],["Educators","শিক্ষাবিদ","शिक्षाविद"],["Naturalists","প্রকৃতিবিদ","प्रकृतिवादी"]],[]],
["maps",["",""," "],[],[]],
["research",["Guides for students, researchers and educators.","শিক্ষার্থী, গবেষক ও শিক্ষকদের জন্য নির্দেশিকা।","विद्यार्थियों, शोधकर्ताओं और शिक्षकों के लिए मार्गदर्शिका।"],[["How to cite the archive","সংগ্রহ উদ্ধৃতি পদ্ধতি","अभिलेखागार का संदर्भ कैसे दें"],["Bibliography","গ্রন্থপঞ্জি","ग्रंथसूची"],["Request a scan","স্ক্যানের অনুরোধ","स्कैन का अनुरोध"]],[]]
];
const WORK=[
  ["Documentation","নথিভুক্তকরণ","दस्तावेज़ीकरण"],
  ["Conservation","সংরক্ষণ","संरक्षण"],
  ["Education","শিক্ষা","शिक्षा"],
  ["Community archives","সম্প্রদায়ের সংগ্রহ","सामुदायिक अभिलेख"],
  ["Heritage Tourism","ঐতিহ্য পর্যটন","विरासत पर्यटन"]
];
const WORK_DESC=[
  ["Recording local histories, photographs, and oral traditions of the Dooars.","ডুয়ার্সের স্থানীয় ইতিহাস, আলোকচিত্র ও মৌখিক ঐতিহ্য নথিভুক্তকরণ।","डुआर्स के स्थानीय इतिहास, छायाचित्रों और मौखिक परंपराओं का दस्तावेज़ीकरण।"],
  ["Advocating preservation of historical forts, ruins, and ecological heritage.","ঐতিহাসিক দুর্গ, ধ্বংসাবশেষ ও পরিবেশগত ঐতিহ্য সংরক্ষণে উদ্যোগ।","ऐतिहासिक किलों, अवशेषों और पारिस्थितिक विरासत के संरक्षण की पहल।"],
  ["Public awareness programmes, workshops, and student heritage initiatives.","জনসচেতনতা কর্মসূচি, কর্মশালা ও শিক্ষার্থীদের ঐতিহ্য-শিক্ষা উদ্যোগ।","जन-जागरूकता कार्यक्रम, कार्यशालाएँ और विद्यार्थियों की विरासत पहल।"],
  ["Building shared community records across tea gardens and forest villages.","চা-বাগান ও বনগ্রামের সম্মিলিত সামাজিক নথি ও স্মৃতি সংরক্ষণ।","चाय बागानों और वन ग्रामों के सामुदायिक अभिलेखों का निर्माण।"],
  ["Promoting responsible heritage trails across Buxa Fort, Nal Raja Garh, and Dooars.","বক্সা দুর্গ, নলরাজার গড় ও ডুয়ার্স জুড়ে দায়িত্বশীল ঐতিহ্য পর্যটন প্রসার।","बक्सा किला, नलराजा गढ़ और डुआर्स में उत्तरदायी विरासत पर्यटन का संवर्धन।"]
];
const PUB=[["Buxa: A Fort Remembered","বক্সা: স্মৃতির দুর্গ","बक्सा: स्मृति का किला"],["Dooars Railway Notes","ডুয়ার্স রেল নোটস","डुआर्स रेल नोट्स"],["Voices of the Tea Belt","চা-বলয়ের কণ্ঠস্বর","चाय पट्टी की आवाज़ें"]];
const PUB_ART=[0,1,3],PUB_PH=["buxafort","junction","jaldapara"];
const GT=["#2d6353,#e5a73b","#4a3b2a,#d9a45b","#8fb8a6,#144336","#34506b,#e5a73b","#6b4a34,#f0e2b0","#1d5a4a,#b9d6ca"];

const CM="https://commons.wikimedia.org/wiki/Special:FilePath/";
function getPM(){return Object.fromEntries(S.places.map(p=>[p.id,p]))}
function getHP(){return S.places.filter(p=>(p.f||p.url)&&p.gal!==false)}
const DEFAULT_RESEARCH=[
  {id:"res1",t:["How to cite the archive","সংগ্রহ উদ্ধৃতি পদ্ধতি","अभिलेखागार का संदर्भ कैसे दें"],desc:["","",""],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:""},
  {id:"res2",t:["Bibliography","গ্রন্থপঞ্জি","ग्रंथसूची"],desc:["","",""],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:""},
  {id:"res3",t:["Request a scan","স্ক্যানের অনুরোধ","स्कैन का अनुरोध"],desc:["","",""],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:""}
];
function getResearchItems(){
  if(!Array.isArray(S.research))S.research=JSON.parse(JSON.stringify(DEFAULT_RESEARCH));
  return S.research;
}
const DEFAULT_COMMUNITIES=[
  {id:"comm1",t:["Toto","টোটো","तोतो"],desc:["Indigenous community of Totopara near the Bhutan border, recognized as a Particularly Vulnerable Tribal Group.","ভুটান সীমান্তের কাছে টোটোপাড়ায় বসবাসকারী ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।","भूटान सीमा के पास तोतोपाड़ा में रहने वाला प्रमुख जनजातीय समुदाय।"],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",placeId:"totopara",pdf:""},
  {id:"comm2",t:["Mech","মেচ","मेच"],desc:["Bodo-Kachari indigenous community historically settled across the forest edges and river valleys of the Dooars.","ডুয়ার্সের বনাঞ্চল ও নদী উপত্যকায় ঐতিহাসিকভাবে বসবাসকারী বোড়ো-কাছাড়ি জনগোষ্ঠী।","डुआर्स के वन क्षेत्रों और नदी घाटियों में ऐतिहासिक रूप से बसा बोडो-कछारी समुदाय।"],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",placeId:"",pdf:""},
  {id:"comm3",t:["Rajbanshi","রাজবংশী","राजबंशी"],desc:["Indigenous community of North Bengal and the Dooars celebrated for Bhawaiya folk songs, agrarian traditions, and regional heritage.","উত্তরবঙ্গ ও ডুয়ার্সের ভূমিপুত্র জনগোষ্ঠী; ভাওয়াইয়া সংগীত ও লোকঐতিহ্যের ধারক।","उत्तर बंगाल और डुआर्स का मूल समुदाय, जो भवाईया लोकगीतों और समृद्ध सांस्कृतिक परंपराओं के लिए प्रसिद्ध है।"],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",placeId:"",pdf:""},
  {id:"comm4",t:["Santhal","সাঁওতাল","संथाल"],desc:["Vibrant community across the Dooars tea belt preserving Sohrai wall art, Karam festivities, and rich oral heritage.","ডুয়ার্সের চা-বাগান অঞ্চলে সহরাই শিল্প, করম উৎসব ও সমৃদ্ধ মৌখিক ঐতিহ্যের ধারক জনগোষ্ঠী।","डुआर्स के चाय बागान क्षेत्र में सोहराई कला, करम उत्सव और समृद्ध मौखिक परंपराओं को संजोए हुए समुदाय।"],media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",placeId:"",pdf:""}
];
function getCommunityItems(){
  if(!Array.isArray(S.communities))S.communities=JSON.parse(JSON.stringify(DEFAULT_COMMUNITIES));
  return S.communities;
}
function getCommLead(){
  const d=MS.find(m=>m[0]==="comm");
  const cl=S.settings&&Array.isArray(S.settings.commLead)?S.settings.commLead:null;
  return cl?(cl[L]||cl[0]||""):(d?d[1][L]:"");
}
const DEFAULT_ORAL=[
  {id:"oral1",t:["Railway families","রেল পরিবারের কথা","रेल परिवारों की बातें"],narrator:"Alipurduar Junction Elders",place:"Alipurduar Junction",year:"1950s–1980s",desc:["Personal recollections of locomotive drivers, station masters, and railway colony families who shaped Alipurduar Junction.","আলিপুরদুয়ার জংশন গড়ে তোলা রেল চালক, স্টেশন মাস্টার ও রেল কলোনির পরিবারের স্মৃতিকথা।","अलीपुरद्वार जंक्शन को आकार देने वाले रेल चालकों, स्टेशन मास्टरों और रेल कॉलोनी के परिवारों की यादें।"],media:"",mediaType:"image",audio:"",pdf:"",photographer:"Alipurduar Heritage Society"},
  {id:"oral2",t:["Tea garden workers","চা-শ্রমিকের কথা","चाय श्रमिकों की बातें"],narrator:"Dooars Tea Estate Voices",place:"Kalchini & Madarihat Tea Belt",year:"1940s–1970s",desc:["Spoken memories of Santhal, Oraon, Munda, and Nepali families working across historic Dooars tea estates.","ডুয়ার্সের ঐতিহাসিক চা-বাগানের সাঁওতাল, ওরাওঁ, মুন্ডা ও নেপালি পরিবারের জীবন-অভিজ্ঞতা ও স্মৃতিকথা।","ऐतिहासिक डुआर्स चाय बागानों में काम करने वाले संथाल, उराँव, मुंडा और नेपाली परिवारों की मौखिक स्मृतियाँ।"],media:"",mediaType:"image",audio:"",pdf:"",photographer:"Alipurduar Heritage Society"},
  {id:"oral3",t:["Border traders","সীমান্ত ব্যবসায়ী","सीमा व्यापारी"],narrator:"Buxa & Jaigaon Trade Archive",place:"Buxa Duar & Jaigaon",year:"Pre-1960s",desc:["Accounts of cross-foothill trade routes connecting Alipurduar, Buxa, and Bhutan across generations.","আলিপুরদুয়ার, বক্সা ও ভুটানের মধ্যকার ঐতিহাসিক সীমান্ত বাণিজ্য পথের স্মৃতি ও বিবরণ।","अलीपुरद्वार, बक्सा और भूटान को जोड़ने वाले पारंपरिक सीमा व्यापार मार्गों के संस्मरण।"],media:"",mediaType:"image",audio:"",pdf:"",photographer:"Alipurduar Heritage Society"}
];
function getOralItems(){
  if(!Array.isArray(S.oralHistory))S.oralHistory=JSON.parse(JSON.stringify(DEFAULT_ORAL));
  return S.oralHistory;
}
function getOralLead(){
  const d=MS.find(m=>m[0]==="oral");
  const ol=S.settings&&Array.isArray(S.settings.oralLead)?S.settings.oralLead:null;
  return ol?(ol[L]||ol[0]||""):(d?d[1][L]:"");
}
function getHeroSlides(){
  if(!Array.isArray(S.heroSlides)){
    S.heroSlides=S.places.filter(p=>(p.f||p.url)&&p.hero!==false).map(p=>({
      id:p.id,f:p.f||null,url:p.url||null,z:p.z||"al",
      badge:"",photographer:p.photographer||S.settings.defaultPhotographer||"Alipurduar Heritage Society",
      n:[...(p.n||[])],i:[...(p.i||[])],ctaLabel:"",ctaUrl:""
    }));
  }
  return S.heroSlides;
}
function getHeroPlaces(){const hs=getHeroSlides().filter(p=>p.f||p.url);return hs.length?hs:getHP()}

const psrc=(p,w)=>p.url?p.url:(CM+p.f+"?width="+w);
const pset=(p)=>p.url?"":([640,1024,1600].map(w=>psrc(p,w)+" "+w+"w").join(", "));
const palt=p=>(p.n[L]||p.n[0])+", "+(AR[p.z]?AR[p.z][L]:"");
const isVid=u=>/\.(mp4|webm|ogg|mov|m4v|avi|mkv)(\?.*)?$/i.test(u||"");
const isAud=u=>/\.(mp3|wav|m4a|aac|flac|oga|opus)(\?.*)?$/i.test(u||"");
const getPhotog=x=>(x&&x.photographer)||S.settings.defaultPhotographer||"Alipurduar Heritage Society";
function wmOverlay(photographer){
  if(S.settings.watermarkEnabled===false)return "";
  const pg=esc(photographer||S.settings.defaultPhotographer||"Alipurduar Heritage Society");
  const cell=`<span class="wm-cell"><img src="assets/logo.jpg" alt=""><span>© AHS · ${pg}</span></span>`;
  const row=`<div class="wm-grid">${cell}${cell}${cell}</div>`;
  return `<div class="wm-layer">${row}${row}${row}${row}</div><div class="wm-badge">📷 ${pg} · © AHS</div>`;
}
function mediaHtml(src,mediaType,alt,photographer,sizes,w){
  if(!src)return "";
  if(mediaType==="video"||isVid(src)){
    return `<video src="${esc(src)}" controls playsinline preload="metadata" controlsList="nodownload" oncontextmenu="return false"></video>${wmOverlay(photographer)}`;
  }
  if(mediaType==="audio"||isAud(src)){
    return `<div style="position:absolute;inset:0;display:grid;place-items:center;padding:14px;background:linear-gradient(135deg,#144336,#0a241d);color:#fff;text-align:center"><div><div style="font-size:26px;margin-bottom:6px">🎙️</div><audio src="${esc(src)}" controls controlsList="nodownload" oncontextmenu="return false" style="width:100%;max-width:240px"></audio></div></div>`;
  }
  return `<img src="${esc(src)}" alt="${esc(alt)}" loading="lazy" decoding="async" draggable="false" oncontextmenu="return false" onload="this.classList.add('l');this.parentElement&&this.parentElement.classList.add('ok')">${wmOverlay(photographer)}`;
}
const pimg=(p,sizes,w)=>{
  if(!p||(!p.f&&!p.url))return "";
  const src=psrc(p,w||640);
  if(p.mediaType==="video"||isVid(src)){
    return `<video src="${esc(src)}" controls playsinline preload="metadata" controlsList="nodownload" oncontextmenu="return false"></video>${wmOverlay(getPhotog(p))}`;
  }
  const ss=pset(p);
  return `<img src="${src}"${ss?` srcset="${ss}" sizes="${sizes}"`:""} alt="${esc(palt(p))}" loading="lazy" decoding="async" draggable="false" oncontextmenu="return false" onload="this.classList.add('l');this.parentElement&&this.parentElement.classList.add('ok')">${wmOverlay(getPhotog(p))}`;
};
async function watermarkUploadFile(file,photographer){
  if(!file||!file.type.startsWith("image/")||file.type==="image/svg+xml"||file.type==="image/gif"||S.settings.watermarkEnabled===false)return file;
  return new Promise(resolve=>{
    const rd=new FileReader();
    rd.onload=ev=>{
      const img=new Image();
      img.onload=()=>{
        const cv=document.createElement("canvas");
        const max=1600,sc=Math.min(1,max/Math.max(img.width,img.height));
        cv.width=Math.round(img.width*sc);cv.height=Math.round(img.height*sc);
        const ctx=cv.getContext("2d");
        ctx.drawImage(img,0,0,cv.width,cv.height);
        const pg=photographer||S.settings.defaultPhotographer||"Alipurduar Heritage Society";
        const logo=new Image();
        logo.onload=()=>{
          ctx.save();
          ctx.globalAlpha=0.10;
          const stepY=Math.max(70,Math.round(cv.height/6)),stepX=Math.max(200,Math.round(cv.width/3));
          for(let y=30;y<cv.height-20;y+=stepY){
            for(let x=20;x<cv.width-40;x+=stepX){
              ctx.drawImage(logo,x,y-10,16,16);
              ctx.fillStyle="#ffffff";
              ctx.font="600 10px sans-serif";
              ctx.fillText(`© AHS · ${pg}`,x+20,y+2);
            }
          }
          ctx.restore();
          ctx.save();
          const pad=8,fsz=Math.max(10,Math.round(cv.width*0.012));
          ctx.font=`600 ${fsz}px sans-serif`;
          const txt=`📷 ${pg} | © AHS`;
          const tw=ctx.measureText(txt).width;
          ctx.fillStyle="rgba(10,24,19,0.62)";
          ctx.fillRect(cv.width-tw-pad*2-8,cv.height-fsz-pad*2-2,tw+pad*2,fsz+pad*1.2);
          ctx.fillStyle="#e5a73b";
          ctx.fillText(txt,cv.width-tw-pad-8,cv.height-pad-4);
          ctx.restore();
          cv.toBlob(blob=>{
            if(!blob)return resolve(file);
            resolve(new File([blob],file.name.replace(/\.[^.]+$/,".jpg"),{type:"image/jpeg"}));
          },"image/jpeg",0.88);
        };
        logo.onerror=()=>resolve(file);
        logo.src="assets/logo.jpg";
      };
      img.onerror=()=>resolve(file);
      img.src=ev.target.result;
    };
    rd.onerror=()=>resolve(file);
    rd.readAsDataURL(file);
  });
}
const SB=["linear-gradient(#27465a,#c98d4a 75%)","linear-gradient(#30403d,#b99a6a 78%)","linear-gradient(#8fb8a6,#f0e2b0 78%)","linear-gradient(#34506b,#d9a45b 80%)"];
function esc(s){return String(s||"").replace(/[&<>"']/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[m]))}

const SC=["#27465a,#c98d4a","#30403d,#b99a6a","#8fb8a6,#f0e2b0","#4a3b2a,#d9a45b","#34506b,#9fc4b0","#6aa68a,#f0e2b0","#6b4a34,#e5c58a","#8fb8a6,#f0e2b0"];
function scene(k){const idx=(k||0)%8;const e=[
'<rect x="150" y="80" width="100" height="60" fill="#e5ded2"/><rect x="150" y="68" width="16" height="14" fill="#e5ded2"/><rect x="234" y="68" width="16" height="14" fill="#e5ded2"/><path d="M190 140v-24a10 10 0 0 1 20 0v24z" fill="#144336"/>',
'<rect x="60" y="110" width="280" height="40" fill="#8a7a62"/><rect x="130" y="70" width="140" height="40" fill="#faf4e3" stroke="#231d15" stroke-width="3"/><text x="200" y="96" font-size="12" font-weight="800" text-anchor="middle" fill="#171511">ALIPURDUAR JN.</text>',
'<ellipse cx="200" cy="120" rx="60" ry="30" fill="#6b6a64"/><circle cx="262" cy="108" r="17" fill="#6b6a64"/><path d="M272 82l8 16-14 4z" fill="#d9d3c4"/>',
'<path d="M110 150v-50a30 30 0 0 1 60 0v50zM200 150v-40a22 22 0 0 1 44 0v40z" fill="#7a5a44"/>',
'<path d="M0 120C100 90 160 160 260 120S360 100 400 110V200H0z" fill="#7fb0c8"/>',
'<ellipse cx="170" cy="100" rx="26" ry="14" fill="#e5a73b"/><ellipse cx="230" cy="100" rx="26" ry="14" fill="#c0523a"/><rect x="198" y="88" width="4" height="30" fill="#2b1d12"/>',
'<path d="M120 130l40-36 40 36z" fill="#8a5a34"/><rect x="132" y="130" width="56" height="26" fill="#e5c58a"/><path d="M240 130l34-30 34 30z" fill="#8a5a34"/><rect x="250" y="130" width="48" height="26" fill="#e5c58a"/>',
[0,1,2,3].map(j=>`<path d="M0 ${120+j*20}C100 ${105+j*20} 300 ${140+j*20} 400 ${120+j*20}" stroke="#2f7a52" stroke-width="9" fill="none"/>`).join("")][idx],c=SC[idx].split(",");
return `<svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" style="position:absolute;inset:0;width:100%;height:100%" aria-hidden="true"><defs><linearGradient id="sg${idx}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${c[0]}"/><stop offset="1" stop-color="${c[1]}"/></linearGradient></defs><rect width="400" height="200" fill="url(#sg${idx})"/><path d="M0 200V150L90 100 170 140 260 80 340 130 400 100V200Z" fill="#1f4a3c" opacity=".8"/>${e}<path d="M0 200V170C130 150 260 185 400 165V200Z" fill="#0d2d24"/></svg>`}

document.addEventListener("load",e=>{if(e.target.tagName=="IMG"&&!e.target.classList.contains("leaflet-tile")){e.target.classList.add("l");e.target.parentElement&&e.target.parentElement.classList.add("ok")}},true);
document.addEventListener("error",e=>{if(e.target.tagName=="IMG"&&!e.target.classList.contains("leaflet-tile")){e.target.parentElement&&e.target.parentElement.classList.add("ok");e.target.remove()}},true);

const tile=(i,p)=>`<div class="im wm-wrap${p&&(p.f||p.url)?" sk":""}" style="background:linear-gradient(135deg,${GT[i%6]})">${pimg(p,"(max-width:640px) 50vw, 25vw")}</div>`;
const card=(ti,i,sub,p)=>{const b=`${tile(i,p)}<div class="bd"><h4>${esc(ti)}</h4>${sub?`<p>${esc(sub)}</p>`:""}</div>`;return p?`<button class="c k" data-p="${esc(p.id)}">${b}</button>`:`<div class="c">${b}</div>`};
const ph=p=>`<div class="ph wm-wrap sk">${scene(p.s)}${pimg(p,"(max-width:640px) 50vw, 25vw")}</div>`;

function galleryFiltered(){
  const q=gSearch.trim().toLowerCase();
  return getHP().filter(p=>(gf=="all"||p.c==gf)&&(!q||(p.n[L]||p.n[0]).toLowerCase().includes(q)||(p.i[L]||"").toLowerCase().includes(q)));
}
function galleryInner(){
  const list=galleryFiltered();
  if(!list.length)return `<p class="lead">No matching gallery items found.</p>`;
  return list.map(p=>`<button class="gi" data-p="${esc(p.id)}">${ph(p)}<span>${esc(p.n[L]||p.n[0])}</span></button>`).join("");
}
function galleryHtml(){
  return `<div class="gal-bar"><div class="chips" role="group">${Object.keys(GC).map(k=>`<button data-gf="${k}" aria-pressed="${gf==k}">${GC[k][L]}</button>`).join("")}</div><div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center"><input type="search" class="search-in" id="galSearch" placeholder="${t("searchGal")}" value="${esc(gSearch)}" aria-label="${t("searchGal")}"><button class="btn" style="margin:0" id="startSlideshow">${t("slideshow")}</button></div></div><div class="grid" id="gal">${galleryInner()}</div><p class="lead" style="margin-top:14px">${t("cred")}</p>`;
}

function chronologyHtml(){
  const st=S.settings.chronologyStyle||"vertical";
  const styleNames={vertical:"Classic Vertical",zigzag:"Alternating Editorial",horizontal:"Horizontal Exhibition",grid:"Archival Grid"};
  const items=S.timeline.map(x=>`<article class="ch-item"><div><span class="ch-yr">${esc(x.year)}</span>${x.era?`<span class="ch-era">${esc(x.era)}</span>`:""}</div>${x.t?`<h4 class="ch-title">${esc(x.t[L]||x.t[0])}</h4>`:""}<p class="ch-desc">${esc(x.d[L]||x.d[0])}</p></article>`).join("");
  return `<div class="chrono-wrap" id="chronology"><div class="chrono-head"><h3>${t("chronoTitle")}</h3><span class="chrono-tag">${styleNames[st]||st}</span></div><div class="chrono-${st}">${items}</div></div>`;
}

function noticesHtml(){
  const list=[...(S.notices||[])].sort((a,b)=>(b.pinned?1:0)-(a.pinned?1:0));
  if(!list.length)return `<p class="lead">No active notices at this time.</p>`;
  const card=n=>{
    const isUrg=/urgent/i.test(n.category||"");
    const pdfUrl=n.pdf||(n.media&&/\.pdf(\?|$)/i.test(n.media)?n.media:"");
    return `<article class="notice-card${n.pinned?" pinned":""}"><div class="notice-meta">${n.pinned?'<span class="notice-pin">📌 Pinned</span>':""}<span class="notice-cat${isUrg?" urgent":""}">${esc(n.category||"Notice")}</span><span>${esc(n.date||"")}</span></div><h4>${esc(n.t[L]||n.t[0])}</h4><p>${esc(n.b[L]||n.b[0])}</p>${pdfUrl?`<div class="notice-pdf"><a class="btn" href="${esc(pdfUrl)}" target="_blank" rel="noopener">📄 View PDF</a><a class="btn" href="${esc(pdfUrl)}" download>⬇ Download PDF</a></div>`:""}</article>`;
  };
  const items=list.map(card).join("");
  return `<div class="nt-panel" id="ntPanel"><div class="nt-head"><span class="${ntAuto?"live":""}">📢 ${t("notices")}</span><div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><span style="font-size:11.5px;opacity:.85;text-transform:none;letter-spacing:0">${list.length} ${list.length===1?"Notice":"Notices"}</span><button type="button" id="ntToggleBtn" aria-pressed="${ntAuto}">${ntAuto?"⏸ Auto Scroll: ON":"▶ Auto Scroll: OFF"}</button></div></div><div class="nt-view${ntAuto?" auto":""}" id="ntView"><div class="nt-list" id="ntList">${items}</div></div></div>`;
}

let ntRaf=null;
function initNoticeTicker(){
  if(ntRaf){cancelAnimationFrame(ntRaf);ntRaf=null;}
  const panel=document.getElementById("ntPanel"),view=document.getElementById("ntView"),list=document.getElementById("ntList"),btn=document.getElementById("ntToggleBtn");
  if(!panel||!view||!list)return;
  const oldClone=view.querySelector(".nt-clone");if(oldClone)oldClone.remove();
  if(btn){
    btn.onclick=()=>{
      ntAuto=!ntAuto;
      const hd=panel.querySelector(".nt-head span");if(hd)hd.className=ntAuto?"live":"";
      btn.setAttribute("aria-pressed",ntAuto?"true":"false");
      btn.textContent=ntAuto?"⏸ Auto Scroll: ON":"▶ Auto Scroll: OFF";
      view.classList.toggle("auto",ntAuto);
      if(!ntAuto)view.scrollTop=0;
      initNoticeTicker();
    };
  }
  if(!ntAuto)return;
  const itemsCount=list.querySelectorAll(".notice-card").length;
  if(itemsCount<2&&list.offsetHeight<=view.clientHeight)return;
  const clone=list.cloneNode(true);
  clone.classList.add("nt-clone");
  clone.setAttribute("aria-hidden","true");
  view.appendChild(clone);
  let hovered=false,focused=false,acc=view.scrollTop,lastTs=0;
  panel.onmouseenter=()=>{hovered=true};
  panel.onmouseleave=()=>{hovered=false;lastTs=0};
  panel.ontouchstart=()=>{hovered=true};
  panel.ontouchend=()=>{setTimeout(()=>{hovered=false;lastTs=0},1800)};
  panel.onfocusin=()=>{focused=true};
  panel.onfocusout=()=>{focused=false;lastTs=0};
  const step=ts=>{
    if(!document.body.contains(view)||!ntAuto){ntRaf=null;return}
    if(lastTs&&!hovered&&!focused){
      const dt=Math.min(80,ts-lastTs);
      acc+=dt*0.028;
      if(acc>=1){
        const px=Math.floor(acc);acc-=px;
        let next=view.scrollTop+px;
        const limit=list.offsetHeight+12;
        if(limit>0&&next>=limit)next-=limit;
        view.scrollTop=next;
      }
    }
    lastTs=ts;
    ntRaf=requestAnimationFrame(step);
  };
  ntRaf=requestAnimationFrame(step);
}
function cutWords(txt,limit){
  const words=txt.trim().split(/\s+/);
  let out="";
  for(const w of words){
    const cand=out?out+" "+w:w;
    if(cand.length>limit&&out.length>=28)break;
    out=cand;
  }
  if(!out||txt.length-out.length<12)return null;
  return out;
}
function initReadMore(rootEl){
  const root=rootEl||document.getElementById("app");if(!root)return;
  root.querySelectorAll("p").forEach(p=>{
    if(p.classList.contains("rm-ready"))return;
    if(p.closest(".hero,form,.stats-bar,.bl-card,.bl-feat,.bl-empty,.adm-card,.legend,.mnote,.assoc-empty,.notice-pdf"))return;
    if(p.id==="ok"||p.id==="revOk")return;
    if(p.querySelector("a,button,input,select"))return;
    const txt=p.textContent.trim();
    if(!txt||/^Vision\s*:|^দৃষ্টিভঙ্গি\s*:|^दृष्टि\s*:/i.test(txt))return;
    const minLen=p.classList.contains("lead")?95:68;
    const cutLen=p.classList.contains("lead")?84:60;
    if(txt.length<minLen)return;
    const short=cutWords(txt,cutLen);
    if(!short)return;
    p.dataset.rmFull=txt;
    p.dataset.rmShort=short+"…";
    p.classList.add("rm-ready");
    const span=document.createElement("span");
    span.className="rm-txt";
    span.textContent=p.dataset.rmShort+" ";
    const btn=document.createElement("button");
    btn.type="button";
    btn.className="rm-btn";
    btn.setAttribute("aria-expanded","false");
    btn.textContent=t("readMore");
    p.textContent="";
    p.append(span,btn);
  });
}

// function blogsHtml(){
//   const list=S.blogs||[];
//   if(!list.length)return `<p class="lead">No blog posts published yet.</p>`;
//   return `<div class="cols">${list.map((b,i)=>`<article class="c">${b.media?`<div class="media-box wm-wrap">${mediaHtml(b.media,b.mediaType,b.title,b.photographer)}</div>`:tile(i+3)}<div class="bd"><span class="badge">${esc(b.category||"Blog")} · ${esc(b.date||"")}</span><h4>${esc(b.title)}</h4><p style="font-size:12px">By ${esc(b.author||"AHS")}</p><p>${esc((b.content&&b.content[0])||"").slice(0,130)}...</p><button class="btn" onclick="openBlog('${esc(b.id)}')">${t("read")}</button></div></article>`).join("")}</div>`;
// }


// ---------- Blogs: data table + pagination ----------
// ---------- Blogs: featured + card grid / table + filters + pagination ----------
const BT={
  search:["Search blogs...","ব্লগ খুঁজুন...","ब्लॉग खोजें..."],
  tbl:["Table","টেবিল","तालिका"],crd:["Cards","কার্ড","कार्ड"],
  title:["Title","শিরোনাম","शीर्षक"],author:["Author","লেখক","लेखक"],cat:["Category","বিভাগ","श्रेणी"],date:["Date","তারিখ","तिथि"],
  act:["Action","কার্যক্রম","कार्रवाई"],per:["Per page","প্রতি পৃষ্ঠায়","प्रति पृष्ठ"],
  prev:["Prev","আগে","पिछला"],nxt:["Next","পরে","अगला"],
  show:["Showing","দেখাচ্ছে","दिखा रहे हैं"],of:["of","মোট","कुल"],
  none:["No matching blog posts.","কোনো ব্লগ পাওয়া যায়নি।","कोई ब्लॉग नहीं मिला।"],
  all:["All","সব","सभी"],sort:["Sort","সাজান","क्रम"],
  newest:["Newest first","নতুন আগে","नए पहले"],oldest:["Oldest first","পুরনো আগে","पुराने पहले"],az:["Title A–Z","শিরোনাম A–Z","शीर्षक A–Z"],
  mins:["min read","মিনিটের পাঠ","मिनट पढ़ें"],feat:["Featured","বিশেষ","विशेष"]
};
const bt=k=>BT[k][L];
let blogPage=1,blogPer=6,blogView="cards",blogQ="",blogCat="all",blogSortK="date",blogSortD=-1;
const isMobile=()=>window.matchMedia&&matchMedia("(max-width:640px)").matches;
const blogMins=b=>Math.max(1,Math.round((b.content||[]).join(" ").split(/\s+/).filter(Boolean).length/200));
const blogExcerpt=(b,n)=>{const s=(b.content&&b.content[0])||"";return s.length>n?s.slice(0,n).replace(/\s+\S*$/,"")+"…":s};
const blogInit=b=>esc((b.author||"A").trim().charAt(0).toUpperCase());

function blogFiltered(){
  const q=blogQ.trim().toLowerCase();
  const list=(S.blogs||[]).filter(b=>(blogCat==="all"||(b.category||"Blog")===blogCat)&&(!q||[b.title,b.author,b.category,(b.content||[]).join(" ")].join(" ").toLowerCase().includes(q)));
  return list.sort((a,b)=>blogSortD*String(a[blogSortK]||"").localeCompare(String(b[blogSortK]||""),undefined,{numeric:true,sensitivity:"base"}));
}
function blogMedia(b,i,cls){
  return b.media
    ?`<div class="${cls} media-box wm-wrap">${mediaHtml(b.media,b.mediaType,b.title,b.photographer)}</div>`
    :`<div class="${cls}" style="background:linear-gradient(135deg,${GT[i%6]})">${scene(i+3)}</div>`;
}
function blogCard(b,i){
  return `<article class="bl-card">${blogMedia(b,i,"bl-cm")}<div class="bl-cb">
    <div class="bl-meta"><span class="badge">${esc(b.category||"Blog")}</span><span>${esc(b.date||"")}</span><span>· ${blogMins(b)} ${bt("mins")}</span></div>
    <h4>${esc(b.title)}</h4><p>${esc(blogExcerpt(b,160))}</p>
    <div class="bl-foot"><span class="bl-au"><i>${blogInit(b)}</i><span>${esc(b.author||"AHS")}</span></span>
    <button class="bl-more" onclick="openBlog('${esc(b.id)}')" aria-label="${t("read")}: ${esc(b.title)}">${t("read")} →</button></div></div></article>`;
}
function blogFeatured(b){
  return `<article class="bl-feat">${blogMedia(b,0,"bl-fm")}<div class="bl-fb">
    <span class="bl-ftag">★ ${bt("feat")}</span>
    <div class="bl-meta"><span class="badge">${esc(b.category||"Blog")}</span><span>${esc(b.date||"")}</span><span>· ${blogMins(b)} ${bt("mins")}</span></div>
    <h3>${esc(b.title)}</h3><p>${esc(blogExcerpt(b,260))}</p>
    <div class="bl-foot" style="border:0;padding-top:4px"><span class="bl-au"><i>${blogInit(b)}</i><span>${esc(b.author||"AHS")}</span></span>
    <button class="bl-more" onclick="openBlog('${esc(b.id)}')">${t("read")} →</button></div></div></article>`;
}
function pagerHtml(total,pages){
  const from=total?(blogPage-1)*blogPer+1:0,to=Math.min(total,blogPage*blogPer);
  const nums=[];
  for(let i=1;i<=pages;i++){
    if(i===1||i===pages||Math.abs(i-blogPage)<=1)nums.push(i);
    else if(nums[nums.length-1]!=="…")nums.push("…");
  }
  return `<div class="pager"><span class="pager-info">${bt("show")} ${from}–${to} ${bt("of")} ${total}</span>
    <div class="pager-btns" role="navigation" aria-label="Blog pages">
      <button data-bp="${blogPage-1}" ${blogPage<=1?"disabled":""}>‹ ${bt("prev")}</button>
      ${nums.map(n=>n==="…"?`<span>…</span>`:`<button data-bp="${n}" ${n===blogPage?'aria-current="page"':""}>${n}</button>`).join("")}
      <button data-bp="${blogPage+1}" ${blogPage>=pages?"disabled":""}>${bt("nxt")} ›</button>
    </div></div>`;
}
function blogBodyHtml(){
  const view=isMobile()?"cards":blogView;
  let all=blogFiltered(),feat=null;
  const plain=view==="cards"&&!blogQ.trim()&&blogCat==="all"&&blogSortK==="date"&&blogSortD===-1;
  if(plain&&all.length>2){feat=all[0];all=all.slice(1)}
  const total=all.length,pages=Math.max(1,Math.ceil(total/blogPer));
  if(blogPage>pages)blogPage=pages;
  if(!(S.blogs||[]).length)return `<div class="bl-empty">No blog posts published yet.</div>`;
  if(!total&&!feat)return `<div class="bl-empty">${bt("none")}</div>`;
  const start=(blogPage-1)*blogPer,rows=all.slice(start,start+blogPer);
  let body;
  if(view==="cards"){
    body=(feat&&blogPage===1?blogFeatured(feat):"")+`<div class="bl-grid">${rows.map((b,i)=>blogCard(b,start+i)).join("")}</div>`;
  }else{
    const th=(k,l)=>`<th scope="col" aria-sort="${blogSortK===k?(blogSortD>0?"ascending":"descending"):"none"}"><button data-bsort="${k}">${l}${blogSortK===k?(blogSortD>0?" ▲":" ▼"):""}</button></th>`;
    body=`<div class="bl-tw"><table class="bl-t"><thead><tr><th>#</th><th>📷</th>${th("title",bt("title"))}${th("author",bt("author"))}${th("category",bt("cat"))}${th("date",bt("date"))}<th>${bt("act")}</th></tr></thead><tbody>${rows.map((b,i)=>{
      const thumb=b.media&&!(b.mediaType==="video"||isVid(b.media))?`<img src="${esc(b.media)}" alt="" loading="lazy" draggable="false" oncontextmenu="return false">`:(b.media?"🎬":"📝");
      return `<tr><td class="bl-c0">${start+i+1}</td><td class="bl-c0"><div class="bl-th">${thumb}</div></td>
      <td data-l="${bt("title")}"><div class="bl-ti">${esc(b.title)}</div><div class="bl-ex">${esc(blogExcerpt(b,90))}</div></td>
      <td data-l="${bt("author")}">${esc(b.author||"AHS")}</td>
      <td data-l="${bt("cat")}"><span class="badge" style="margin:0">${esc(b.category||"Blog")}</span></td>
      <td data-l="${bt("date")}">${esc(b.date||"")}</td>
      <td><button class="btn" onclick="openBlog('${esc(b.id)}')">${t("read")}</button></td></tr>`}).join("")}</tbody></table></div>`;
  }
  return body+(pages>1||total>blogPer?pagerHtml(total,pages):"");
}
function blogsHtml(){
  const blogs=S.blogs||[];
  if(!blogs.length)return `<div class="bl-empty">No blog posts published yet.</div>`;
  const cats=[...new Set(blogs.map(b=>b.category||"Blog"))];
  const cnt=c=>blogs.filter(b=>(b.category||"Blog")===c).length;
  const sv=blogSortK==="title"?"az":(blogSortD>0?"oldest":"newest");
  return `<div class="bl-top"><input type="search" class="search-in" id="blogSearch" placeholder="${bt("search")}" value="${esc(blogQ)}" aria-label="${bt("search")}">
    <div class="bl-ctl">
      <label>${bt("sort")} <select data-bsel>${[["newest","newest"],["oldest","oldest"],["az","az"]].map(([v,k])=>`<option value="${v}"${sv===v?" selected":""}>${bt(k)}</option>`).join("")}</select></label>
      <label>${bt("per")} <select data-bper>${[3,6,9,12].map(n=>`<option value="${n}"${n===blogPer?" selected":""}>${n}</option>`).join("")}</select></label>
      <div class="seg" role="group"><button data-bview="cards" aria-pressed="${blogView==="cards"}">${bt("crd")}</button><button data-bview="table" aria-pressed="${blogView==="table"}">${bt("tbl")}</button></div>
    </div></div>
    <div class="bl-cats" role="group" aria-label="${bt("cat")}"><button data-bcat="all" aria-pressed="${blogCat==="all"}">${bt("all")}<em>${blogs.length}</em></button>${cats.map(c=>`<button data-bcat="${esc(c)}" aria-pressed="${blogCat===c}">${esc(c)}<em>${cnt(c)}</em></button>`).join("")}</div>
    <div id="blogBody">${blogBodyHtml()}</div>`;
}
const repaintBlogs=()=>{const b=document.getElementById("blogBody");if(b)b.innerHTML=blogBodyHtml()};
if(window.matchMedia)matchMedia("(max-width:640px)").addEventListener("change",repaintBlogs);

document.addEventListener("click",e=>{
  let x;
  if(x=e.target.closest("[data-bp]")){
    if(x.disabled)return;
    blogPage=+x.dataset.bp;repaintBlogs();
    document.getElementById("blogs")?.scrollIntoView({behavior:"smooth"});
  }else if(x=e.target.closest("[data-bsort]")){
    const k=x.dataset.bsort;
    if(blogSortK===k)blogSortD*=-1;else{blogSortK=k;blogSortD=1}
    blogPage=1;repaintBlogs();
  }else if(x=e.target.closest("[data-bview]")){
    blogView=x.dataset.bview;
    document.querySelectorAll("[data-bview]").forEach(b=>b.setAttribute("aria-pressed",b===x));
    blogPage=1;repaintBlogs();
  }else if(x=e.target.closest("[data-bcat]")){
    blogCat=x.dataset.bcat;
    document.querySelectorAll("[data-bcat]").forEach(b=>b.setAttribute("aria-pressed",b===x));
    blogPage=1;repaintBlogs();
  }
});
document.addEventListener("input",e=>{
  if(e.target.id==="blogSearch"){blogQ=e.target.value;blogPage=1;repaintBlogs()}
});
document.addEventListener("change",e=>{
  if(e.target.matches("[data-bper]")){blogPer=+e.target.value;blogPage=1;repaintBlogs()}
  else if(e.target.matches("[data-bsel]")){
    const v=e.target.value;
    if(v==="az"){blogSortK="title";blogSortD=1}else{blogSortK="date";blogSortD=v==="oldest"?1:-1}
    blogPage=1;repaintBlogs();
  }
});

function openBlog(id){
  const b=(S.blogs||[]).find(x=>x.id===id);if(!b)return;
  document.getElementById("art").innerHTML=`<div class="bar"><span>${esc(b.category||"Blog")}</span><button data-x>${t("close")}</button></div>
    ${b.media?`<div class="big bl-hero wm-wrap">${mediaHtml(b.media,b.mediaType,b.title,b.photographer)}</div>`:""}
    <h2>${esc(b.title)}</h2>
    <div class="bl-by"><i>${blogInit(b)}</i><b style="color:var(--ink)">${esc(b.author||"AHS")}</b><span>· ${esc(b.date||"")}</span><span>· ${blogMins(b)} ${bt("mins")}</span></div>
    <div class="body">${(b.content||[]).map(p=>`<p>${esc(p)}</p>`).join("")}</div>`;
  document.getElementById("mod").classList.add("on");
}

function openBlog(id){
  const b=(S.blogs||[]).find(x=>x.id===id);if(!b)return;
  document.getElementById("art").innerHTML=`<div class="bar"><span>${esc(b.category||"Blog")} · ${esc(b.date||"")}</span><button data-x>${t("close")}</button></div>${b.media?`<div class="big wm-wrap">${mediaHtml(b.media,b.mediaType,b.title,b.photographer)}</div>`:""}<h2>${esc(b.title)}</h2><p style="color:var(--mut);font-size:13px;margin-bottom:8px">By ${esc(b.author||"AHS")}</p><div class="body">${(b.content||[]).map(p=>`<p>${esc(p)}</p>`).join("")}</div>`;
  document.getElementById("mod").classList.add("on");
}

let cpIdx=0,cpTimer=null;
function membersHtml(){
  const list=S.members||[];
  const chiefs=list.filter(m=>m.group==="chief_patron");
  const committee=list.filter(m=>m.group==="committee");
  const others=[["distinguished","Distinguished Members"],["member","Society Members"]].map(([gk,lbl])=>{
    const items=list.filter(m=>(m.group||"member")===gk);
    if(!items.length)return "";
    return `<div class="mem-group"><h3>${lbl}</h3><div class="com-grid">${items.map(m=>`<article class="com-card"><div class="com-av wm-wrap">${m.photo?mediaHtml(m.photo,"image",m.name,m.photographer):`<img src="assets/logo.jpg" alt="${esc(m.name)}" style="opacity:.85">`}</div><div class="com-info"><span class="mem-desig">${esc(m.designation)}</span><h4>${esc(m.name)}</h4>${m.bio?`<p>${esc(m.bio)}</p>`:""}</div></article>`).join("")}</div></div>`;
  }).join("");

  if(cpIdx>=chiefs.length)cpIdx=0;
  const chiefSlider=chiefs.length?`<div class="cp-box" id="cpBox">
    <div class="cp-head"><div><h3>🏛️ Chief Patrons</h3><span style="font-size:12px;color:var(--mut);font-weight:600">Sub-Divisional Officer, Alipurduar &amp; Academic Patronage</span></div><div class="cp-nav">${chiefs.length>1?`<button type="button" id="cpPrev" aria-label="Previous Chief Patron">‹</button><span class="cp-cnt" id="cpCnt">${String(cpIdx+1).padStart(2,"0")} / ${String(chiefs.length).padStart(2,"0")}</span><button type="button" id="cpNext" aria-label="Next Chief Patron">›</button>`:""}</div></div>
    <div class="cp-view">${chiefs.map((m,i)=>`<article class="cp-slide${i===cpIdx?" on":""}"><div class="cp-ph wm-wrap">${m.photo?mediaHtml(m.photo,"image",m.name,m.photographer):`<img src="assets/logo.jpg" alt="${esc(m.name)}" style="width:74px;height:74px;border-radius:50%;opacity:.88">`}</div><div class="cp-bd"><div>${m.tenure?`<span class="cp-tenure">${esc(m.tenure)}</span>`:""}<span class="mem-desig">${esc(m.designation)}</span></div><h4>${esc(m.name)}</h4>${m.bio?`<p style="font-size:13px;color:var(--mut);margin-top:4px">${esc(m.bio)}</p>`:""}</div></article>`).join("")}</div>
    ${chiefs.length>1?`<div class="cp-dots">${chiefs.map((_,i)=>`<button type="button" class="${i===cpIdx?"on":""}" data-cp="${i}" aria-label="Chief Patron ${i+1}"></button>`).join("")}</div>`:""}
  </div>`:"";

  const comBlock=committee.length?`<div class="mem-group"><h3>Committee 2026 – 2027</h3><div class="com-grid">${committee.map(m=>`<article class="com-card"><div class="com-av wm-wrap">${m.photo?mediaHtml(m.photo,"image",m.name,m.photographer):`<img src="assets/logo.jpg" alt="${esc(m.name)}" style="opacity:.85">`}</div><div class="com-info"><span class="mem-desig">${esc(m.designation)}</span><h4>${esc(m.name)}</h4>${m.bio?`<p>${esc(m.bio)}</p>`:""}</div></article>`).join("")}</div></div>`:"";

  const assocList=S.associates||[];
  const assocBlock=`<div class="mem-group"><h3>Associate Organizations</h3>${assocList.length?`<div class="assoc-grid">${assocList.map(a=>`<article class="assoc-card"><div class="com-av wm-wrap">${a.logo?mediaHtml(a.logo,"image",a.name):`<img src="assets/logo.jpg" alt="${esc(a.name)}" style="opacity:.82">`}</div><div class="com-info">${a.type?`<span class="mem-desig">${esc(a.type)}</span>`:""}<h4>${a.url?`<a href="${esc(a.url)}" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline">${esc(a.name)}</a>`:esc(a.name)}</h4>${a.note?`<p>${esc(a.note)}</p>`:""}</div></article>`).join("")}</div>`:`<div class="assoc-empty">🤝 Associate organizations block ready — add partner organizations anytime from the Admin Panel.</div>`}</div>`;

  return `<div class="mem-stack">${chiefSlider}${comBlock}${others}${assocBlock}</div>`;
}
function initChiefSlider(){
  clearInterval(cpTimer);
  const box=document.getElementById("cpBox");if(!box)return;
  const slides=box.querySelectorAll(".cp-slide"),dots=box.querySelectorAll(".cp-dots button"),cnt=document.getElementById("cpCnt");
  if(slides.length<2)return;
  const goCp=idx=>{
    cpIdx=(idx+slides.length)%slides.length;
    slides.forEach((s,k)=>s.classList.toggle("on",k===cpIdx));
    dots.forEach((d,k)=>d.classList.toggle("on",k===cpIdx));
    if(cnt)cnt.textContent=String(cpIdx+1).padStart(2,"0")+" / "+String(slides.length).padStart(2,"0");
  };
  document.getElementById("cpPrev")?.addEventListener("click",()=>{goCp(cpIdx-1);resetCp()});
  document.getElementById("cpNext")?.addEventListener("click",()=>{goCp(cpIdx+1);resetCp()});
  dots.forEach(d=>d.addEventListener("click",()=>{goCp(+d.dataset.cp);resetCp()}));
  const resetCp=()=>{clearInterval(cpTimer);cpTimer=setInterval(()=>goCp(cpIdx+1),5000)};
  box.addEventListener("mouseenter",()=>clearInterval(cpTimer));
  box.addEventListener("mouseleave",resetCp);
  resetCp();
}

function mouHtml(){
  const list=S.mous||[];
  if(!list.length)return `<p class="lead">No MOUs or agreements listed yet.</p>`;
  return `<div class="cols">${list.map(m=>`<article class="mou-card"><div class="notice-meta"><span class="notice-cat">${esc(m.status||"Active MOU")}</span><span>${esc(m.date||"")}</span></div><h4>${esc(m.title)}</h4><p style="font-size:13px;font-weight:600;color:var(--g)">Partner: ${esc(m.partner)}</p><p style="font-size:13.5px;color:var(--mut)">${esc(m.summary)}</p>${m.media?(/\.(pdf)$/i.test(m.media)?`<a class="btn" href="${esc(m.media)}" target="_blank" rel="noopener">📄 View MOU Document</a>`:`<div class="notice-media wm-wrap">${mediaHtml(m.media,m.mediaType,m.title,m.photographer)}</div>`):""}</article>`).join("")}</div>`;
}

const DEFAULT_CONSULTATIONS=[
  {id:"con1",title:"University & Institutional Research Collaboration",category:"Academic Partnership",description:"Joint field surveys, ethnographic documentation, and academic research projects with universities, colleges, and scholars.",media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:"",ctaLabel:"Request Collaboration"},
  {id:"con2",title:"Scholarly & Archival Consultation",category:"Research Support",description:"Consultation for MPhil/PhD scholars, historians, and students working on Dooars history, tea belt communities, and colonial records.",media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:"",ctaLabel:"Book Consultation"},
  {id:"con3",title:"Conservation & Heritage Advisory",category:"Advisory Desk",description:"Academic advisory on archaeological sites such as Buxa Fort and Nal Raja Garh, community heritage, and responsible heritage tourism.",media:"",mediaType:"image",photographer:"Alipurduar Heritage Society",pdf:"",ctaLabel:"Contact Advisory Desk"}
];
function getConsultations(){
  if(!Array.isArray(S.consultations))S.consultations=JSON.parse(JSON.stringify(DEFAULT_CONSULTATIONS));
  return S.consultations;
}
function consultationHtml(){
  const list=getConsultations();
  if(!list.length)return `<p class="lead">Consultation services are being updated.</p>`;
  return `<div class="cols">${list.map(c=>`<article class="mou-card"><div class="notice-meta"><span class="notice-cat">${esc(c.category||"Consultation")}</span></div>${c.media?`<div class="media-box wm-wrap" style="border-radius:8px">${mediaHtml(c.media,c.mediaType,c.title,c.photographer)}</div>`:""}<h4>${esc(c.title)}</h4><p style="font-size:13.5px;color:var(--mut)">${esc(c.description)}</p><div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:auto;padding-top:6px"><button type="button" class="btn" style="margin:0" onclick="requestConsult('${esc(c.title)}')">${esc(c.ctaLabel||"Request Consultation")}</button>${c.pdf?`<a class="btn" style="margin:0" href="${esc(c.pdf)}" target="_blank" rel="noopener">📄 PDF</a><a class="btn" style="margin:0" href="${esc(c.pdf)}" download>⬇ Download</a>`:""}</div></article>`).join("")}</div>`;
}
function requestConsult(topic){
  const el=document.getElementById("contact");
  if(el)el.scrollIntoView({behavior:"smooth"});
  const ta=document.querySelector('#cf textarea[name="cmsg"]');
  if(ta){ta.value="Research & Academic Consultation Inquiry — "+topic+":\n";ta.focus();}
}

function customSectionsHtml(){
  return (S.customSections||[]).filter(cs=>cs.visible!==false).map(cs=>`<section id="${esc(cs.id)}"><div class="wrap"><h2 class="st">${esc(cs.title)}</h2>${cs.lead?`<p class="lead">${esc(cs.lead)}</p>`:""}${cs.media?`<div class="big wm-wrap" style="max-width:780px">${mediaHtml(cs.media,cs.mediaType,cs.title,cs.photographer)}</div>`:""}<div style="max-width:72ch;line-height:1.75;display:grid;gap:10px">${esc(cs.body).split(/\n\s*\n/).map(b=>b.trim()).filter(Boolean).map(b=>`<p>${b.replace(/\n/g,"<br>")}</p>`).join("")}</div></div></section>`).join("");
}

let revRating=5;
function reviewsHtml(){
  const approved=S.reviews.filter(r=>r.status==="approved");
  const avg=approved.length?(approved.reduce((a,b)=>a+Number(b.rating||5),0)/approved.length).toFixed(1):"5.0";
  const stars=n=>"★".repeat(n)+"☆".repeat(Math.max(0,5-n));
  const cards=approved.map(r=>`<article class="rev-card${r.featured?" feat":""}">${r.featured?'<span class="rev-feat">Featured</span>':""}<div class="stars" aria-label="${r.rating} out of 5 stars">${stars(r.rating)}</div><p class="rev-text">“${esc(r.text)}”</p><div class="rev-meta"><div><div class="rev-author">${esc(r.name)}</div><div class="rev-role">${esc(r.role||"Visitor")}</div></div><span class="rev-role">${esc(r.date||"")}</span></div></article>`).join("");
  return `<div class="rev-summary"><div class="rev-score"><span class="rev-big">${avg}</span><div><div class="stars">${stars(Math.round(Number(avg)))}</div><span style="font-size:13px;color:var(--mut)">${approved.length} verified review${approved.length===1?"":"s"}</span></div></div><button class="btn" style="margin:0" id="toggleRevForm">✍ ${t("revWrite")}</button></div>
  <div class="rev-grid">${cards||'<p class="lead">No reviews yet. Be the first to share your thoughts.</p>'}</div>
  <div class="rev-form-box" id="revFormBox" style="display:none"><h4 style="font:700 17px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin-bottom:10px">${t("revWrite")}</h4><form id="revForm"><input name="rname" required placeholder="${t("nm")}"><input name="rrole" placeholder="Role / City (e.g. Researcher, Siliguri)"><div class="star-pick" role="group" aria-label="Rating">${[1,2,3,4,5].map(n=>`<button type="button" data-star="${n}" class="${n<=revRating?"on":""}">★</button>`).join("")}</div><textarea name="rtext" rows="3" required placeholder="Share your experience with the archive..."></textarea><button class="btn" style="width:fit-content;margin:0">${t("send")}</button><p id="revOk" style="color:var(--ok);font-weight:600;font-size:13px"></p></form></div>`;
}

function openPlace(id){
  const p=getPM()[id];if(!p)return;
  const imgSrc=p.url?p.url:(p.f?`https://commons.wikimedia.org/wiki/File:${p.f}`:"");
  document.getElementById("art").innerHTML=`<div class="bar"><span>${AR[p.z]?AR[p.z][L]:""}</span><button data-x>${t("close")}</button></div><div class="big wm-wrap${(p.f||p.url)?" sk":""}">${scene(p.s)}${pimg(p,"(max-width:760px) 100vw, 720px",1024)}</div><h2>${esc(p.n[L]||p.n[0])}</h2><p style="color:var(--mut);margin-bottom:6px">${GC[p.c]?GC[p.c][L]:""} · 📷 ${esc(getPhotog(p))}</p><p>${esc(p.i[L]||p.i[0])}</p><div class="acts">${p.a!==undefined&&S.articles[p.a]?`<button class="btn" data-art="${p.a}">${t("read")}</button>`:""}${p.ll?`<button class="btn" data-map="${esc(p.id)}">${t("showmap")}</button>`:""}${p.f?`<a class="btn" target="_blank" rel="noopener" href="${esc(imgSrc)}">${t("crl")}</a>`:""}</div>`;
  document.getElementById("mod").classList.add("on");
}
function openNews(i){
  const x=(S.news||[])[i];if(!x)return;
  document.getElementById("art").innerHTML=`<div class="bar"><span>${esc(x.d||t("news"))}</span><button data-x>${t("close")}</button></div>${x.media?`<div class="wm-wrap" style="margin:12px 0;border-radius:10px;overflow:hidden;background:#0c1b15;text-align:center">${isVid(x.media)||x.mediaType==="video"?`<video src="${esc(x.media)}" controls playsinline style="width:100%;max-height:76vh"></video>`:`<img src="${esc(x.media)}" alt="${esc(x.t[L]||x.t[0])}" style="width:100%;max-height:76vh;object-fit:contain;display:block;margin:0 auto" draggable="false" oncontextmenu="return false">`}${wmOverlay(getPhotog(x))}</div>`:""}<h2>${esc(x.t[L]||x.t[0])}</h2><p style="color:var(--mut);margin-bottom:8px">${esc(x.d||"")} · 📷 ${esc(getPhotog(x))}</p>${(x.s&&(x.s[L]||x.s[0]))?`<p>${esc(x.s[L]||x.s[0])}</p>`:""}<div class="acts"><a class="btn" href="#contact" onclick="closeArt()">${t("contact")}</a></div>`;
  document.getElementById("mod").classList.add("on");
}
function openCommunity(i){
  const c=getCommunityItems()[i];if(!c)return;
  const PM=getPM(),linked=c.placeId&&PM[c.placeId]?PM[c.placeId]:null;
  const title=c.t[L]||c.t[0];
  const desc=c.desc?(c.desc[L]||c.desc[0]):(linked?(linked.i[L]||linked.i[0]):"");
  const med=c.media?`<div class="wm-wrap" style="margin:12px 0;border-radius:10px;overflow:hidden;background:#0c1b15;text-align:center">${mediaHtml(c.media,c.mediaType,title,c.photographer)}</div>`:(linked&&(linked.f||linked.url)?`<div class="big wm-wrap sk">${scene(linked.s)}${pimg(linked,"(max-width:760px) 100vw, 720px",1024)}</div>`:"");
  document.getElementById("art").innerHTML=`<div class="bar"><span>${t("comm")}</span><button data-x>${t("close")}</button></div>${med}<h2>${esc(title)}</h2><p style="color:var(--mut);margin-bottom:6px">${t("museum")} · 📷 ${esc(getPhotog(c))}</p><p>${esc(desc||"Community heritage documentation in progress.")}</p><div class="acts">${linked&&linked.ll?`<button class="btn" data-map="${esc(linked.id)}">${t("showmap")}</button>`:""}${c.pdf?`<a class="btn" target="_blank" rel="noopener" href="${esc(c.pdf)}">📄 View PDF</a><a class="btn sec" download href="${esc(c.pdf)}">⬇ Download</a>`:""}</div>`;
  document.getElementById("mod").classList.add("on");
}
function openOral(i){
  const o=getOralItems()[i];if(!o)return;
  const title=o.t[L]||o.t[0];
  const desc=o.desc?(o.desc[L]||o.desc[0]):"";
  const med=o.media?`<div class="wm-wrap" style="margin:12px 0;border-radius:10px;overflow:hidden;background:#0c1b15;min-height:140px;position:relative">${mediaHtml(o.media,o.mediaType,title,o.photographer)}</div>`:"";
  const audPlayer=o.audio?`<div style="margin:12px 0;padding:12px;border-radius:10px;background:var(--bg);border:1px solid var(--line)"><b style="display:block;font-size:12px;color:var(--g);margin-bottom:6px">🎙️ Oral History Audio Recording</b><audio src="${esc(o.audio)}" controls controlsList="nodownload" oncontextmenu="return false" style="width:100%"></audio></div>`:"";
  const meta=[o.narrator,o.place,o.year].filter(Boolean).map(esc).join(" · ");
  document.getElementById("art").innerHTML=`<div class="bar"><span>${t("oral")}</span><button data-x>${t("close")}</button></div>${med}<h2>${esc(title)}</h2><p style="color:var(--mut);margin-bottom:8px">${meta?meta+" · ":""}🎙️ ${esc(getPhotog(o))}</p>${audPlayer}<p style="line-height:1.75">${esc(desc||"Oral history transcript is being compiled.")}</p><div class="acts">${desc?`<button type="button" class="btn" data-oral-speak="${i}">▶ ${t("listen")}</button>`:""}${o.pdf?`<a class="btn sec" target="_blank" rel="noopener" href="${esc(o.pdf)}">📄 Transcript PDF</a><a class="btn sec" download href="${esc(o.pdf)}">⬇ Download</a>`:""}</div>`;
  document.getElementById("mod").classList.add("on");
}
function speakOral(i){
  const o=getOralItems()[i];if(!o)return;
  if(!SS){alert(t("nov"));return;}
  stopSpeak();
  const title=o.t[L]||o.t[0],desc=o.desc?(o.desc[L]||o.desc[0]):"";
  const txt=[title,o.narrator,desc].filter(Boolean).join(". ");
  const u=new SpeechSynthesisUtterance(nat(txt)),v=voice();
  u.lang=v?v.lang:LC[L];if(v)u.voice=v;u.rate=L?rate*.9:rate;
  SS.speak(u);
}

// ---------- interactive map ----------
const LF=window.LF;
let map=null,mk={},mfilter="all",base="street",fsOn=false,tl=null,tErr=0,tOk=0;
const DISTRICT=null;
const isDark=()=>document.documentElement.getAttribute("data-theme")==="dark"||(document.documentElement.getAttribute("data-theme")!=="light"&&window.matchMedia&&matchMedia("(prefers-color-scheme:dark)").matches);
const vis=()=>S.places.filter(p=>p.ll&&(mfilter=="all"||p.c==mfilter));
const GLY={
 h:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9h2V6h2v3h2V6h4v3h2V6h2v3h2v12h-6v-6a2 2 0 0 0-4 0v6z"/></svg>',
 n:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.05 8.05c-2.73 2.73-2.73 7.15-.02 9.88 1.47-3.4 4.09-6.24 7.36-7.93-2.77 2.34-4.71 5.61-5.39 9.32 2.6 1.23 5.8.78 7.95-1.37C19.9 14.9 21 5.5 21 5.5S11.6 6.6 6.05 8.05z"/></svg>',
 c:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l2.9 6.9L22 10l-5.5 4.7L18.2 22 12 18.3 5.8 22l1.7-7.3L2 10l7.1-1.1z"/></svg>'};
const pinIcon=(p,on)=>LF.divIcon({className:"mkw",html:`<div class="mkd"><div class="mk ${p.z}${on?" on":""}"><i>${GLY[p.c]||GLY.h}</i></div></div>`,iconSize:[34,34],iconAnchor:[17,17],popupAnchor:[0,-22],tooltipAnchor:[0,-22]});
const legendHtml=()=>`<div class="mleg"><b>${t("locs")}</b><div class="r"><span class="d al"></span>${AR.al[L]}</div>${["h","n","c"].map(k=>`<div class="r">${GLY[k]}${GC[k][L]}</div>`).join("")}<div class="ap">${t("approx")}</div></div>`;
const noTiles=on=>{const e=document.getElementById("lmap");if(e)e.classList.toggle("notiles",on)};
const popHtml=p=>`<div class="pop">${(p.f||p.url)?`<div class="pthumb sk">${pimg(p,"260px")}</div>`:""}<div class="pb"><b>${esc(p.n[L]||p.n[0])}</b><span>${GC[p.c][L]}${AR[p.z]?` · ${AR[p.z][L]}`:""}</span><div class="pa"><button class="pbtn" data-p="${esc(p.id)}">${t("more")}</button>${p.a!==undefined&&S.articles[p.a]?`<button class="pbtn g" data-art="${p.a}">${t("read")}</button>`:""}</div></div></div>`;
const TP={
 street:()=>["https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png","https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}","https://tile.openstreetmap.de/{z}/{x}/{y}.png","https://tile.openstreetmap.org/{z}/{x}/{y}.png",isDark()?"https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png":"https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png"],
 terrain:()=>["https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png","https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}","https://{s}.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png"],
 sat:()=>["https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}"]};
const ATTR='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a> | Esri | <a href="https://opentopomap.org">OpenTopoMap</a>';
function useLayer(k,i){
  if(tl&&map.hasLayer(tl))map.removeLayer(tl);
  const urls=TP[k]();if(i>=urls.length){noTiles(true);return}
  tErr=0;tOk=0;noTiles(false);
  const u=urls[i],l=LF.tileLayer(u,{maxZoom:u.includes("opentopomap")?17:18,subdomains:u.includes("cartocdn")?"abcd":"abc",crossOrigin:true,attribution:ATTR});
  l.on("tileerror",()=>{if(tl!==l)return;tErr++;if(tErr>=3&&!tOk)useLayer(k,i+1)});
  l.on("tileload",()=>{if(tl===l){tOk++;noTiles(false)}});
  tl=l;l.addTo(map);
}
function info(){
  const PM=getPM();
  let d=`<p style="color:var(--mut)">${t("pick")}</p>`;
  if(sel&&PM[sel]){const p=PM[sel];d=`${(p.f||p.url)?`<div class="dthumb sk">${scene(p.s)}${pimg(p,"(max-width:860px) 100vw, 360px")}</div>`:""}<h3>${esc(p.n[L]||p.n[0])}</h3><p style="color:var(--mut);font-size:12.5px;margin-bottom:6px">${AR[p.z][L]}</p><p>${esc(p.i[L]||p.i[0])}</p><p style="color:var(--mut);font-size:12px;margin-top:8px">${p.ll[0].toFixed(3)}°N, ${p.ll[1].toFixed(3)}°E</p><div class="acts"><button class="btn" data-p="${esc(p.id)}">${t("more")}</button>${p.a!==undefined&&S.articles[p.a]?`<button class="btn" data-art="${p.a}">${t("read")}</button>`:""}</div>`}
  return d+`<div class="plist"><h5>${t("locs")} (${vis().length})</h5>${vis().map(p=>`<button class="pi${sel===p.id?" on":""}" data-pi="${esc(p.id)}">${esc(p.n[L]||p.n[0])}</button>`).join("")}</div>`;
}
const refreshInfo=()=>{const i=document.getElementById("info");if(i)i.innerHTML=info()};
function fitAll(){const v=vis();if(map&&v.length)map.fitBounds(LF.latLngBounds(v.map(p=>p.ll)),{padding:[50,50],maxZoom:11,animate:true})}
function applyFilter(fit){
  const v=vis();
  S.places.filter(p=>p.ll).forEach(p=>{const m=mk[p.id],show=v.includes(p);if(m&&show&&!map.hasLayer(m))m.addTo(map);if(m&&!show&&map.hasLayer(m))map.removeLayer(m)});
  if(sel&&!v.some(p=>p.id==sel))sel=null;
  if(fit)fitAll();refreshInfo();
}
function pick(id,fly){
  const PM=getPM();if(!map||!PM[id]||!PM[id].ll)return;
  if(!vis().some(p=>p.id==id)){mfilter="all";document.querySelectorAll("[data-mf]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.mf=="all"));applyFilter(false)}
  const old=sel;sel=id;
  [old,id].forEach(k=>{if(k&&mk[k]&&PM[k]){mk[k].setIcon(pinIcon(PM[k],k===sel));mk[k].setZIndexOffset(k===sel?1000:0)}});
  refreshInfo();
  if(fly){map.flyTo(PM[id].ll,Math.max(map.getZoom(),11),{duration:.8});setTimeout(()=>{if(sel===id&&map.hasLayer(mk[id]))mk[id].openPopup()},850)}
}
function setBase(k){if(!map)return;base=k;useLayer(k,0);el_base();document.querySelectorAll("[data-mb]").forEach(b=>b.setAttribute("aria-pressed",b.dataset.mb==k))}
const el_base=()=>{const m=document.querySelector(".map");if(m)m.dataset.base=base};
function resetView(){if(!map)return;map.closePopup();fitAll()}
function toggleFs(on){fsOn=on===undefined?!fsOn:on;const w=document.getElementById("mapwrap");if(!w)return;w.classList.toggle("fs",fsOn);document.body.style.overflow=fsOn?"hidden":"";setTimeout(()=>map&&map.invalidateSize(),60)}
const exitFs=()=>{if(fsOn)toggleFs(false)};
function initMap(){
  const el=document.getElementById("lmap");if(!el)return;
  fsOn=false;document.body.style.overflow="";
  if(map){map.remove();map=null}
  if(!LF){el.innerHTML=`<p class="mfail">${t("mapfail")}</p>`;return}
  map=LF.map(el,{zoomControl:false,attributionControl:false,scrollWheelZoom:false,minZoom:7,maxZoom:18,zoomSnap:.5});
  LF.control.attribution({prefix:false,position:"bottomright"}).addTo(map);
  LF.control.zoom({position:"topright"}).addTo(map);
  LF.control.scale({imperial:false,position:"bottomleft"}).addTo(map);
  tl=null;useLayer(base,0);el_base();
  if(DISTRICT)LF.geoJSON(DISTRICT,{style:{color:"#144336",weight:2.5,dashArray:"6 6",fillColor:"#9fc4b0",fillOpacity:.15}}).addTo(map);
  mk={};
  S.places.filter(p=>p.ll).forEach(p=>{
    const m=LF.marker(p.ll,{icon:pinIcon(p,sel===p.id),title:p.n[L]||p.n[0],riseOnHover:true})
      .bindTooltip(p.n[L]||p.n[0],{direction:"top",className:"mtip",permanent:true})
      .bindPopup(popHtml(p),{maxWidth:260,minWidth:220,autoPanPadding:[30,30]});
    m.on("mouseover",()=>{const tp=m.getTooltip();tp&&tp.getElement()&&tp.getElement().classList.add("hv")});
    m.on("mouseout",()=>{const tp=m.getTooltip();tp&&tp.getElement()&&tp.getElement().classList.remove("hv")});
    m.on("click",()=>pick(p.id,false));mk[p.id]=m;if(sel===p.id)m.setZIndexOffset(1000);
  });
  map.on("popupopen",e=>{e.popup.getElement().onclick=ev=>{const b=ev.target.closest("[data-p],[data-art]");if(!b)return;if(b.dataset.art!==undefined)openArt(+b.dataset.art);else openPlace(b.dataset.p)}});
  if(window.matchMedia&&matchMedia("(pointer:coarse)").matches)map.dragging.disable();
  map.on("click",()=>{map.scrollWheelZoom.enable();map.dragging.enable()});el.addEventListener("mouseleave",()=>map.scrollWheelZoom.disable());
  const zl=()=>el.classList.toggle("zl",map.getZoom()>=11);map.on("zoomend",zl);zl();
  applyFilter(false);
  const PM=getPM();
  if(sel&&PM[sel]&&PM[sel].ll)map.setView(PM[sel].ll,11,{animate:false});
  else{const v=vis();if(v.length)map.fitBounds(LF.latLngBounds(v.map(p=>p.ll)),{padding:[50,50],maxZoom:11,animate:false})}
  zl();
}

// ---------- render ----------

function getSocialLinks(){
  const s=S.settings||{};
  return {
    facebook: s.socialFacebook || "https://facebook.com/",
    instagram: s.socialInstagram || "https://instagram.com/",
    youtube: s.socialYoutube || "https://youtube.com/",
    twitter: s.socialTwitter || "https://x.com/",
    whatsapp: s.whatsappNumber || (s.contactPhone||"").replace(/\D/g,"")
  };
}
function socialLinksHtml(){
  const sl=getSocialLinks();
  const icons={
    facebook:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-8.2h2.8l.4-3.2h-3.2V8.6c0-.9.3-1.6 1.6-1.6h1.7V4.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.3H7.3v3.2h2.8V22h3.4z"/></svg>',
    instagram:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c.1-3.2 1.7-4.8 4.9-4.9 1.2-.1 1.6-.1 4.8-.1zm0 1.8c-3.1 0-3.5 0-4.7.1-2.3.1-3.4 1.2-3.5 3.5-.1 1.2-.1 1.6-.1 4.7s0 3.5.1 4.7c.1 2.3 1.2 3.4 3.5 3.5 1.2.1 1.6.1 4.7.1s3.5 0 4.7-.1c2.3-.1 3.4-1.2 3.5-3.5.1-1.2.1-1.6.1-4.7s0-3.5-.1-4.7c-.1-2.3-1.2-3.4-3.5-3.5-1.2-.1-1.6-.1-4.7-.1zm0 3.1a4.9 4.9 0 1 1 0 9.8 4.9 4.9 0 0 1 0-9.8zm0 1.8a3.1 3.1 0 1 0 0 6.2 3.1 3.1 0 0 0 0-6.2zm5.1-2a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3z"/></svg>',
    youtube:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>',
    twitter:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>'
  };
  const items=[["facebook","Facebook"],["instagram","Instagram"],["youtube","YouTube"],["twitter","X (Twitter)"]].filter(([k])=>sl[k]).map(([k,lbl])=>`<a href="${esc(sl[k])}" target="_blank" rel="noopener noreferrer" aria-label="${lbl}" title="${lbl}">${icons[k]}</a>`).join("");
  return items?`<div class="social-links">${items}</div>`:"";
}
function updateWaFloat(){
  const wa=document.getElementById("waFloat");if(!wa)return;
  const num=getSocialLinks().whatsapp;
  if(!num){wa.style.display="none";return}
  const msg=encodeURIComponent("Hello Alipurduar Heritage Society, I would like to connect regarding the Digital Museum.");
  wa.href=`https://wa.me/${encodeURIComponent(num)}?text=${msg}`;
  wa.style.display="inline-flex";
}
function isSecOn(k){return !S.sections||S.sections[k]!==false}
function isNavOn(k){return isSecOn(k)&&(!S.navButtons||S.navButtons[k]!==false)}
function render(){
  const PM=getPM(),HP=getHP(),HERO=getHeroPlaces();
  if(cur>=HERO.length)cur=0;
  document.documentElement.lang=["en","bn","hi"][L];
  document.getElementById("brandTitle").innerHTML=S.settings.brandTitle;
  document.getElementById("tag").textContent=t("tag");
  document.querySelectorAll("#lang button").forEach(b=>b.setAttribute("aria-pressed",+b.dataset.l===L));
  const langEl=document.getElementById("lang");if(langEl)langEl.style.display=isSecOn("langSwitcher")?"flex":"none";
  const themeEl=document.getElementById("themeBtn");if(themeEl)themeEl.style.display=isSecOn("themeBtn")?"inline-flex":"none";
  const customNav=(S.customSections||[]).filter(cs=>cs.visible!==false&&cs.showInNav!==false).map(cs=>`<a href="#${esc(cs.id)}" data-m="${esc(cs.id)}">${esc(cs.title)}</a>`).join("");
  const navKeys=["home","about","work","museum","notices","blogs","members","mou","consultation","news","pubs","gallery","reviews","contact"].filter(isNavOn);
  const mnavEl=document.getElementById("mnav");
  mnavEl.innerHTML=navKeys.map(k=>`<a href="#${k}" data-m="${k}">${k==="consultation"?t("consultationNav"):t(k)}</a>`).join("")+customNav;
  const menuEl=document.getElementById("menu");if(menuEl)menuEl.style.display=(navKeys.length||customNav)?"":"none";
  const visMS=MS.filter(m=>isSecOn(m[0]));
  const visSubNav=visMS.filter(m=>!S.navButtons||S.navButtons[m[0]]!==false);
  const subEl=document.getElementById("sub");
  if(isSecOn("museum")&&visSubNav.length){
    subEl.style.display="flex";
    subEl.innerHTML=`<b>${t("museum")}</b>`+visSubNav.map(m=>`<a href="#${m[0]}" data-s="${m[0]}">${t(m[0])}</a>`).join("");
  }else{
    subEl.style.display="none";
    subEl.innerHTML="";
  }
  const n=HERO.length;
  const hero=S.sections.hero!==false?`<section class="hero" aria-roledescription="carousel">${HERO.map((p,i)=>`<div class="sl${i===cur?" on":""}" role="group" aria-roledescription="slide" aria-label="${i+1} / ${n}"><div class="bg wm-wrap" style="background:${SB[i%4]}"><svg viewBox="0 0 800 300" preserveAspectRatio="none" aria-hidden="true"><path d="M0 300V150L120 90 230 160 360 60 520 150 650 80 800 140V300Z" fill="#1f4a3c" opacity=".85"/><path d="M0 300V210C200 170 400 240 800 190V300Z" fill="#0d2d24"/></svg><img ${i===cur?`src="${psrc(p,1600)}" ${pset(p)?`srcset="${pset(p)}"`:""}`:`data-src="${psrc(p,1600)}" ${pset(p)?`data-srcset="${pset(p)}"`:""}`} sizes="100vw" alt="${esc(palt(p))}" decoding="async" draggable="false" oncontextmenu="return false" onload="this.classList.add('l');this.parentElement&&this.parentElement.classList.add('ok')">${wmOverlay(getPhotog(p))}</div><div class="tx"><span class="chipa">${esc(p.badge||(AR[p.z]?AR[p.z][L]:AR.al[L]))}</span><h2>${esc(p.n[L]||p.n[0])}</h2><p>${esc(p.i[L]||p.i[0])}</p>${p.ctaUrl?`<a class="cta" href="${esc(p.ctaUrl)}">${esc(p.ctaLabel||t("more"))}</a>`:(PM[p.id]?`<button class="cta" data-p="${esc(p.id)}">${esc(p.ctaLabel||t("more"))}</button>`:"")}<a class="cta g" href="#gallery">${t("explore")}</a></div></div>`).join("")}
  <button class="arr" style="left:16px" data-d="-1" aria-label="Previous">‹</button><button class="arr" style="right:16px" data-d="1" aria-label="Next">›</button>
  <div class="dots">${HERO.map((p,i)=>`<button class="${i===cur?"on":""}" data-g="${i}" aria-label="${esc(p.n[L]||p.n[0])}"></button>`).join("")}</div><div class="cnt"><b id="cn">${String(cur+1).padStart(2,"0")}</b> / ${String(n).padStart(2,"0")}</div></section>`:"";

  const stats=S.sections.stats!==false?`<div class="stats-bar"><div class="stats-in">
    <div class="stat-it"><span class="stat-num">${S.places.length}</span><span class="stat-lbl">Heritage Sites &amp; Landmarks</span></div>
    <div class="stat-it"><span class="stat-num">${S.timeline.length}</span><span class="stat-lbl">Historical Milestones</span></div>
    <div class="stat-it"><span class="stat-num">${S.articles.length}</span><span class="stat-lbl">Archival Publications</span></div>
    <div class="stat-it"><span class="stat-num">${S.reviews.filter(r=>r.status==="approved").length}</span><span class="stat-lbl">Verified Visitor Reviews</span></div>
  </div></div>`:"";

  const sec=(id,ti,body,lead)=>`<section id="${id}"><div class="wrap"><h2 class="st">${ti}</h2>${lead?`<p class="lead">${lead}</p>`:""}${body}</div></section>`;

  const ms=isSecOn("museum")?visMS.map((m,mi)=>{
    if(m[0]=="maps")return sec("maps",t("maps"),`<div class="mapbox"><div id="mapwrap" class="mwrap"><div class="mtools"><div class="chips" role="group">${Object.keys(GC).map(k=>`<button data-mf="${k}" aria-pressed="${mfilter==k}">${GC[k][L]}</button>`).join("")}</div><div class="seg" role="group">${[["street","mst"],["terrain","mte"],["sat","msa"]].map(([k,l])=>`<button data-mb="${k}" aria-pressed="${base==k}">${t(l)}</button>`).join("")}</div></div><div class="map"><div id="lmap" role="region" aria-label="${t("maps")}"></div><div class="mctl"><button data-reset aria-label="${t("reset")}" title="${t("reset")}">⌖</button><button data-fs aria-label="${t("fs")}" title="${t("fs")}">⛶</button></div>${legendHtml()}<div class="mnote">${t("mapnotile")}</div></div><p class="legend"><span style="color:var(--g)">●</span> ${AR.al[L]} · ${t("approx")}</p></div><aside class="info" id="info" aria-live="polite">${info()}</aside></div>${chronologyHtml()}`);
    if(m[0]=="oral"){
      const oItems=getOralItems();
      const oCards=oItems.map((o,i)=>{
        const title=o.t[L]||o.t[0];
        const desc=o.desc?(o.desc[L]||o.desc[0]):"";
        const med=o.media?`<div class="im wm-wrap">${mediaHtml(o.media,o.mediaType,title,o.photographer)}</div>`:tile(i+mi);
        const badgeTxt=[o.narrator,o.year].filter(Boolean).join(" · ");
        const audEl=o.audio?`<audio src="${esc(o.audio)}" controls controlsList="nodownload" oncontextmenu="return false" style="width:100%;height:34px;margin-top:8px"></audio>`:"";
        const pdfBtns=o.pdf?`<a class="btn sec" style="margin:0" href="${esc(o.pdf)}" target="_blank" rel="noopener">📄 PDF</a><a class="btn sec" style="margin:0" href="${esc(o.pdf)}" download>⬇ Download</a>`:"";
        return `<div class="c">${med}<div class="bd">${badgeTxt?`<span class="badge">🎙️ ${esc(badgeTxt)}</span>`:""}<h4>${esc(title)}</h4>${desc?`<p>${esc(desc)}</p>`:""}${audEl}<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px"><button type="button" class="btn" style="margin:0" data-oral="${i}">${o.audio?"🎙️ Listen &amp; Transcript":t("read")}</button>${pdfBtns}</div></div></div>`;
      }).join("");
      return sec(m[0],t(m[0]),oCards?`<div class="grid">${oCards}</div>`:`<p class="lead">No oral history records yet.</p>`,getOralLead());
    }
    if(m[0]=="comm"){
      const cItems=getCommunityItems();
      const cCards=cItems.map((c,i)=>{
        const title=c.t[L]||c.t[0];
        const desc=c.desc?(c.desc[L]||c.desc[0]):"";
        const linked=c.placeId&&PM[c.placeId]?PM[c.placeId]:null;
        const med=c.media
          ?`<div class="im wm-wrap">${mediaHtml(c.media,c.mediaType,title,c.photographer)}</div>`
          :(linked&&(linked.f||linked.url)?`<div class="im wm-wrap sk" style="background:linear-gradient(135deg,${GT[(i+mi)%6]})">${pimg(linked,"(max-width:640px) 50vw, 25vw")}</div>`:tile(i+mi));
        const pdfBtns=c.pdf?`<a class="btn" style="margin:0" href="${esc(c.pdf)}" target="_blank" rel="noopener">📄 PDF</a><a class="btn sec" style="margin:0" href="${esc(c.pdf)}" download>⬇ Download</a>`:"";
        return `<div class="c">${med}<div class="bd"><h4>${esc(title)}</h4>${desc?`<p>${esc(desc)}</p>`:""}<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px"><button type="button" class="btn" style="margin:0" data-comm="${i}">${t("more")}</button>${pdfBtns}</div></div></div>`;
      }).join("");
      return sec(m[0],t(m[0]),cCards?`<div class="grid">${cCards}</div>`:`<p class="lead">No community entries yet.</p>`,getCommLead());
    }
    if(m[0]=="research"){
      const rItems=getResearchItems();
      const rCards=rItems.map((r,i)=>{
        const title=r.t[L]||r.t[0];
        const desc=r.desc?(r.desc[L]||r.desc[0]):"";
        const med=r.media?`<div class="im wm-wrap">${mediaHtml(r.media,r.mediaType,title,r.photographer)}</div>`:tile(i+mi);
        const pdfBtns=r.pdf?`<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px"><a class="btn" style="margin:0" href="${esc(r.pdf)}" target="_blank" rel="noopener">📄 View PDF</a><a class="btn" style="margin:0" href="${esc(r.pdf)}" download>⬇ Download</a></div>`:"";
        return `<div class="c">${med}<div class="bd"><h4>${esc(title)}</h4>${desc?`<p>${esc(desc)}</p>`:""}${pdfBtns}</div></div>`;
      }).join("");
      return sec(m[0],t(m[0]),rCards?`<div class="grid">${rCards}</div>`:`<p class="lead">No research archive items yet.</p>`,m[1][L]);
    }
    const items=m[2].length?m[2].map((x,i)=>({name:x[L],p:PM[m[3][i]]})):m[3].map(id=>PM[id]).filter(Boolean).map(p=>({name:p.n[L]||p.n[0],p}));
    return sec(m[0],t(m[0]),`<div class="grid">${items.map((x,i)=>card(x.name,i+mi,"",x.p)).join("")}</div>`,m[1][L]);
  }).join(""):"";

  const aboutHtml=()=>{
    const paras=String(t("aboutT")||"").split(/\n\s*\n/).map(p=>p.trim()).filter(Boolean);
    return `<div style="margin-bottom:14px"><span class="notice-cat" style="font-size:11.5px;padding:4px 12px">A Society for Heritage, Research and Environment</span></div><div style="max-width:78ch;display:grid;gap:13px;color:var(--mut);font-size:15.5px;line-height:1.78">${paras.map(p=>/^Vision\s*:|^দৃষ্টিভঙ্গি\s*:|^दृष्टि\s*:/i.test(p)?`<p style="color:var(--g);font-weight:700;padding:10px 14px;border-left:4px solid var(--gold);background:var(--bg2);border-radius:6px;margin-top:4px">${esc(p)}</p>`:`<p>${esc(p)}</p>`).join("")}</div>`;
  };

  document.getElementById("app").innerHTML=hero+stats+
   (S.sections.about!==false?sec("about",t("about"),aboutHtml()):"")+
   (S.sections.work!==false?sec("work",t("work"),`<div class="grid">${WORK.map((w,i)=>card(w[L],i,WORK_DESC[i]?WORK_DESC[i][L]:"")).join("")}</div>`):"")+
   (S.sections.museum!==false?`<section id="museum"><div class="wrap" style="padding-bottom:0"><h2 class="st">${t("museum")}</h2><p class="lead">${t("note")}</p></div></section>`+ms:"")+
   (S.sections.notices!==false?sec("notices",t("notices"),noticesHtml(),t("noticesLead")):"")+
   (S.sections.blogs!==false?sec("blogs",t("blogs"),blogsHtml(),t("blogsLead")):"")+
   (S.sections.members!==false?sec("members",t("members"),membersHtml(),t("membersLead")):"")+
   (S.sections.mou!==false?sec("mou",t("mou"),mouHtml(),t("mouLead")):"")+
   (S.sections.consultation!==false?sec("consultation",t("consultation"),consultationHtml(),t("consultationLead")):"")+
   customSectionsHtml()+
   (S.sections.news!==false?sec("news",t("news"),`<div class="cols">${S.news.map((x,i)=>`<div class="c">${x.media?`<div class="media-box wm-wrap" style="height:210px;cursor:pointer" data-news="${i}">${mediaHtml(x.media,x.mediaType,x.t[L]||x.t[0],x.photographer)}</div>`:tile(i+2)}<div class="bd"><span class="badge">${esc(x.d)}</span><h4>${esc(x.t[L]||x.t[0])}</h4>${x.s?`<p>${esc(x.s[L]||x.s[0])}</p>`:""}<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">${x.media?`<button type="button" class="btn" style="margin:0" data-news="${i}">🔍 View Photo / Clipping</button>`:""}<a class="btn${x.media?" sec":""}" style="margin:0" href="#contact">${t("contact")}</a></div></div></div>`).join("")}</div>`):"")+
   (S.sections.pubs!==false?sec("pubs",t("pubs"),`<div class="cols">${(S.pubLinks||[]).map(pl=>`<div class="c"><div class="bd"><span class="badge">${esc(pl.source||"Online Publication")}</span><h4>${esc(pl.title)}</h4>${pl.summary?`<p>${esc(pl.summary)}</p>`:""}<a class="btn" href="${esc(pl.url)}" target="_blank" rel="noopener">↗ Open Online Link</a></div></div>`).join("")}</div><h3 style="font:700 20px 'Noto Sans','Noto Sans Bengali','Noto Sans Devanagari',system-ui,-apple-system,sans-serif;margin:24px 0 12px">Archival Reading &amp; Audio</h3><div class="grid">${S.articles.map((a,i)=>`<div class="c">${a.media?`<div class="im wm-wrap">${mediaHtml(a.media,a.mediaType,a.t[L]||a.t[0],a.photographer)}</div>`:""}<div class="bd"><h4>${esc(a.t[L]||a.t[0])}</h4><div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px"><button class="btn" style="margin:0" data-art="${i}">${t("read")}</button><button class="btn" style="margin:0" data-art="${i}" data-play="1">▶ ${t("listen")}</button>${a.pdf?`<a class="btn" style="margin:0" href="${esc(a.pdf)}" target="_blank" rel="noopener">📄 PDF</a><a class="btn" style="margin:0" href="${esc(a.pdf)}" download>⬇ Download</a>`:""}</div></div></div>`).join("")}</div><button class="btn" data-bull>▶ ${t("bull")}</button>`,t("pubsLead")):"")+
   (S.sections.gallery!==false?sec("gallery",t("gallery"),galleryHtml()):"")+
   (S.sections.reviews!==false?sec("reviews",t("reviews"),reviewsHtml(),t("revLead")):"")+
   (S.sections.contact!==false?sec("contact",t("contact"),`<div class="cols"><div><form id="cf"><input name="cname" required placeholder="${t("nm")}" aria-label="${t("nm")}"><input name="cemail" type="email" required placeholder="${t("em")}" aria-label="${t("em")}"><textarea name="cmsg" rows="4" required placeholder="${t("ms")}" aria-label="${t("ms")}"></textarea><button class="btn" style="width:fit-content;margin:0">${t("send")}</button><p id="ok" style="color:var(--ok);font-weight:600"></p></form></div><div class="adm-card" style="height:fit-content"><h3>Society Office</h3><p style="font-size:13.5px;color:var(--mut);margin-bottom:8px">${esc(S.settings.contactAddress)}</p><p style="font-size:13.5px"><b>Email:</b> <a href="mailto:${esc(S.settings.contactEmail)}" style="color:inherit;text-decoration:underline">${esc(S.settings.contactEmail)}</a></p><p style="font-size:13.5px"><b>Phone:</b> ${esc(S.settings.contactPhone)}</p></div></div>`):"");

  document.getElementById("siteFooter").innerHTML=`<div class="ft-grid">
    <div><div class="ft-brand"><img src="assets/logo.jpg" alt="AHS Logo"><h4>ALIPURDUAR HERITAGE SOCIETY</h4></div><p style="color:var(--gold);font-weight:600;font-size:12.5px;margin-bottom:6px">A Society for Heritage, Research and Environment</p><p>${esc((t("aboutT")||"").split(/\n+/)[0]||"")}</p><p style="margin-top:8px;color:var(--gold);font-style:italic">${esc(S.settings.footerMotto)}</p>${socialLinksHtml()}</div>
    <div><h4>NAVIGATION</h4><ul>${navKeys.map(k=>`<li><a href="#${k}">${k==="consultation"?t("consultationNav"):t(k)}</a></li>`).join("")}${(S.customSections||[]).filter(cs=>cs.visible!==false&&cs.showInNav!==false).map(cs=>`<li><a href="#${esc(cs.id)}">${esc(cs.title)}</a></li>`).join("")}</ul></div>
    <div><h4>DIGITAL MUSEUM</h4><ul>${(isSecOn("museum")?visMS.slice(0,5):[]).map(m=>`<li><a href="#${m[0]}">${t(m[0])}</a></li>`).join("")}</ul></div>
    <div><h4>ADMIN &amp; ARCHIVE</h4><p><a href="mailto:${esc(S.settings.contactEmail)}">${esc(S.settings.contactEmail)}</a></p><p style="margin-top:8px"><button class="abtn gold" onclick="openAdmin()">⚙ Open Admin Panel</button></p></div>
  </div>
  <div class="ft-gov"><b>OFFICIAL HERITAGE &amp; GOVERNMENT PORTALS</b><div class="ft-gov-links"><a href="https://icad.wb.gov.in/directorates/archaeology.php" target="_blank" rel="noopener">↗ Directorate of Archaeology &amp; Museums, WB</a><a href="https://wbhc.in/" target="_blank" rel="noopener">↗ West Bengal Heritage Commission</a></div></div>
    <div class="ft-bot"><span>${t("cred")}</span><span class="vis" id="visStat" aria-live="polite"></span><span>${esc(S.settings.copyright)}</span></div>`;
  

  loadSlide(cur);loadSlide(cur+1);spy();if(isSecOn("museum")&&isSecOn("maps"))initMap();paintVisitors();initReadMore();initNoticeTicker();initChiefSlider();updateWaFloat();
}

function loadSlide(i){const s=document.querySelectorAll(".sl");if(!s.length)return;const sl=s[(i+s.length)%s.length];const im=sl.querySelector("img[data-src]");if(im){if(im.dataset.srcset)im.srcset=im.dataset.srcset;im.src=im.dataset.src;im.removeAttribute("data-src")}const img=sl.querySelector(".bg img");if(img&&img.complete&&img.naturalWidth>0){img.classList.add("l");img.parentElement&&img.parentElement.classList.add("ok")}}
function go(i){const HERO=getHeroPlaces(),n=HERO.length;if(!n)return;cur=(i+n)%n;document.querySelectorAll(".sl").forEach((s,k)=>s.classList.toggle("on",k===cur));document.querySelectorAll(".dots button").forEach((d,k)=>{d.classList.remove("on");if(k===cur){void d.offsetWidth;d.classList.add("on")}});const c=document.getElementById("cn");if(c)c.textContent=String(cur+1).padStart(2,"0");loadSlide(cur);loadSlide(cur+1);clearInterval(timer);timer=setInterval(()=>go(cur+1),6000)}

// ---------- article reader & Web Speech API ----------
let fs=18,shown=null;
function openArt(i,play){showArt(i);if(play)speak([i]);else stopSpeak()}
function showArt(i){shown=i;const a=S.articles[i];if(!a)return;document.getElementById("art").style.setProperty("--fs",fs+"px");
  const paras=a.p[L]||a.p[0]||[];
  document.getElementById("art").innerHTML=`<div class="bar"><span>${t("museum")}</span><span><button data-f="-1" aria-label="Smaller text">A−</button> <button data-f="1" aria-label="Larger text">A+</button> <button data-x>${t("close")}</button></span></div><h2>${esc(a.t[L]||a.t[0])}</h2><div class="pl"><button class="btn" id="ppb" data-pp></button><button class="btn" data-st>■ ${t("stop")}</button><label>${t("spd")} <select data-sp>${[0.8,1,1.25,1.5].map(r=>`<option value="${r}"${r==rate?" selected":""}>${r}×</option>`).join("")}</select></label>${vsHtml()}<span id="vn"></span>${a.pdf?`<a class="btn" style="margin:0" href="${esc(a.pdf)}" target="_blank" rel="noopener">📄 View PDF</a><a class="btn" style="margin:0" href="${esc(a.pdf)}" download>⬇ Download PDF</a>`:""}</div>${a.media?`<div class="wm-wrap" style="margin:12px 0;border-radius:10px;overflow:hidden;max-height:360px">${mediaHtml(a.media,a.mediaType,a.t[L]||a.t[0],a.photographer)}</div>`:""}<div class="body">${paras.map((x,k)=>`<p id="p${k}">${esc(x)}</p>`).join("")}</div>`;
  document.getElementById("mod").classList.add("on");setBtn()}
const closeArt=()=>{stopSpeak();document.getElementById("mod").classList.remove("on")};
const SS=window.speechSynthesis,LC=["en-IN","bn-IN","hi-IN"];let Q=[],qi=0,pi=0,paused=false,rate=1,tok=0;
const vsel={},nl=x=>x.lang.toLowerCase().replace("_","-"),nat=s=>L==1?s.replace(/(\d)–(\d)/g,"$1 থেকে $2").replace(/[0-9]/g,d=>"০১২৩৪৫৬৭৮৯"[d]):L==2?s.replace(/(\d)–(\d)/g,"$1 से $2").replace(/[0-9]/g,d=>"०१२३४५६७८९"[d]):s;
function vlist(){return SS?SS.getVoices().filter(x=>nl(x).startsWith(LC[L].slice(0,2))):[]}
function voice(){const ms=vlist(),lc=LC[L].toLowerCase();return ms.find(x=>x.voiceURI==vsel[L])||ms.find(x=>/natural|neural|online/i.test(x.name)&&nl(x)==lc)||ms.find(x=>nl(x)==lc)||ms.find(x=>/google/i.test(x.name))||ms[0]}
function vsHtml(){const ms=vlist(),c=voice();return ms.length>1?`<label id="vsb">${t("vc")} <select data-vc>${ms.map(x=>`<option value="${x.voiceURI}"${c&&c.voiceURI==x.voiceURI?" selected":""}>${x.name}</option>`).join("")}</select></label>`:`<span id="vsb"></span>`}
if(SS)SS.addEventListener("voiceschanged",()=>{const p=document.getElementById("vsb");if(p)p.outerHTML=vsHtml()});
document.addEventListener("change",e=>{if(e.target.matches("[data-vc]"))vsel[L]=e.target.value;if(e.target.matches("[data-sp]"))rate=+e.target.value});
function setBtn(){const b=document.getElementById("ppb");if(b)b.textContent=paused?"▶ "+t("resume"):(SS&&SS.speaking&&Q.length)?"⏸ "+t("pause"):"▶ "+t("listen")}
function speak(l){if(!SS){alert(t("nov"));return}stopSpeak();Q=l;qi=0;pi=0;if(SS.getVoices().length)next();else{const f=()=>{SS.removeEventListener("voiceschanged",f);if(Q===l)next()};SS.addEventListener("voiceschanged",f);setTimeout(()=>{if(Q===l&&pi==0&&!SS.speaking)f()},1500)}}
function next(){if(qi>=Q.length)return stopSpeak();if(shown!==Q[qi])showArt(Q[qi]);
 const a=S.articles[Q[qi]],u=[a.t[L]||a.t[0],...(a.p[L]||a.p[0]||[])];if(pi>=u.length){qi++;pi=0;return next()}
 document.querySelectorAll(".art .body p").forEach((p,k)=>p.classList.toggle("rd",k==pi-1));
 const el=document.getElementById("p"+(pi-1));if(el)el.scrollIntoView({block:"center",behavior:"smooth"});
 const s=new SpeechSynthesisUtterance(nat(u[pi])),v=voice(),my=tok;s.lang=v?v.lang:LC[L];if(v)s.voice=v;s.rate=L?rate*.9:rate;
 const vn=document.getElementById("vn");if(vn)vn.textContent=(v||!L)?"":t("nv2");
 s.onend=()=>{if(my===tok){pi++;next()}};if(L&&!v){stopSpeak();return}SS.speak(s);setTimeout(setBtn,120)}
function toggleSpeak(){if(!SS){alert(t("nov"));return}if(paused){SS.resume();paused=false}else if(SS.speaking&&Q.length){SS.pause();paused=true}else speak([shown]);setBtn()}
function stopSpeak(){tok++;if(SS)SS.cancel();paused=false;Q=[];document.querySelectorAll(".rd").forEach(p=>p.classList.remove("rd"));setBtn();setTimeout(setBtn,80)}

// ---------- ADMIN PANEL (PHP-BACKED) ----------
function openAdmin(){document.getElementById("adminOv").classList.add("on");document.body.style.overflow="hidden";renderAdmin()}
function closeAdmin(){document.getElementById("adminOv").classList.remove("on");document.body.style.overflow=""}

function renderAdmin(){
  const ov=document.getElementById("adminOv");
  if(!admAuthed){
    ov.innerHTML=`<div class="adm-login">
      <img src="assets/logo.jpg" alt="AHS Logo">
      <h3>Admin Panel</h3>
      <p style="font-size:13px;color:var(--mut);margin-bottom:16px">Alipurduar Heritage Society CMS</p>
      <form id="admLoginForm" style="gap:12px">
        <input type="password" id="admPassIn" required placeholder="Enter admin password" autofocus>
        <button class="btn" style="width:100%;margin:0">Unlock Admin Panel</button>
        <p id="admErr" style="color:var(--err);font-size:12.5px"></p>
      </form>
      <p style="font-size:11.5px;color:var(--mut);margin-top:12px">Restricted to authorized society administrators.</p>
      <button class="abtn" style="margin-top:12px" onclick="closeAdmin()">Cancel</button>
    </div>`;
    return;
  }
  const pendCount=S.reviews.filter(r=>r.status==="pending").length;
  const tabs=[
    ["dashboard","📊 Overview & Settings"],
    ["navigation","🧭 Navbar & Sections"],
    ["hero","🎞️ Hero Section",getHeroSlides().length],
    ["sections","🧩 Custom Sections",(S.customSections||[]).length],
    ["members","👥 Patrons & Members",(S.members||[]).length],
    ["blogs","✍ Blogs",(S.blogs||[]).length],
    ["notices","📢 Notices",(S.notices||[]).length],
    ["mou","🤝 MOU / Agreements",(S.mous||[]).length],
    ["consultation","🎓 Research Consultation",getConsultations().length],
    ["publinks","📚 Publications (Links)",(S.pubLinks||[]).length],
    ["archives","📖 Research & Archives",(S.articles||[]).length],
    ["oral","🎙️ Oral History",getOralItems().length],
    ["communities","🏘️ Communities",getCommunityItems().length],
    ["gallery","🖼️ Gallery & Media",S.places.length],
    ["chronology","🕰️ Chronology & Style",S.timeline.length],
    ["reviews","⭐ Reviews & Inquiries",pendCount?pendCount:null],
    ["content","📰 News & Events",(S.news||[]).length],
    ["backup","💾 Database & Backup"]
  ];
  ov.innerHTML=`<div class="adm-shell">
    <div class="adm-top">
      <h2>⚙ AHS Control Center</h2>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <span class="adm-timer" id="admTimer" title="1-hour session limit and 5-minute inactivity auto-logout"></span>
        <button class="abtn gold" onclick="downloadJsonBackup()">⬇ Quick Backup</button>
        <button class="abtn" onclick="admLogout()">Lock</button>
        <button class="abtn" onclick="closeAdmin()">✕ Close</button>
      </div>
    </div>
    <div class="adm-body">
      <nav class="adm-nav">${tabs.map(([id,lbl,badge])=>`<button class="${admTab===id?"on":""}" onclick="setAdmTab('${id}')"><span>${lbl}</span>${badge!==null&&badge!==undefined?`<span class="pill">${badge}</span>`:""}</button>`).join("")}</nav>
      <div class="adm-main" id="admMain">${renderAdmTab()}</div>
    </div>
  </div>`;
  if(!admTimerId)startAdmTimers(window.__AHS_SESSION__);
  updateAdmTimerUI();
}
const ADM_SESSION_MS=3600000,ADM_IDLE_MS=300000;
let admSessionEnd=0,admIdleEnd=0,admTimerId=null,admLoggingOut=false,lastAdmPing=0;
const fmtClock=ms=>{const s=Math.max(0,Math.ceil(ms/1000)),m=Math.floor(s/60),sec=s%60;return String(m).padStart(2,"0")+":"+String(sec).padStart(2,"0")};
function updateAdmTimerUI(){
  const el=document.getElementById("admTimer");
  if(!el||!admAuthed)return;
  const now=Date.now();
  const sessLeft=Math.max(0,admSessionEnd-now);
  const idleLeft=Math.min(sessLeft,Math.max(0,admIdleEnd-now));
  el.classList.toggle("warn",idleLeft<=60000||sessLeft<=300000);
  el.innerHTML=`⏱ Session: <b>${fmtClock(sessLeft)}</b> · Idle: <b>${fmtClock(idleLeft)}</b>`;
}
function tickAdmTimer(){
  if(!admAuthed){stopAdmTimers();return}
  const now=Date.now();
  if(now>=admSessionEnd){admAutoLogout("1-hour admin session expired. Please log in again.");return}
  if(now>=admIdleEnd){admAutoLogout("Auto-logged out after 5 minutes of inactivity.");return}
  updateAdmTimerUI();
}
function startAdmTimers(meta){
  stopAdmTimers();
  const now=Date.now();
  admSessionEnd=(meta&&meta.sessionExpiresAt)?Number(meta.sessionExpiresAt):(now+ADM_SESSION_MS);
  admIdleEnd=Math.min(admSessionEnd,now+ADM_IDLE_MS);
  lastAdmPing=now;
  window.__AHS_SESSION__={sessionExpiresAt:admSessionEnd,sessionMaxMs:ADM_SESSION_MS,idleTimeoutMs:ADM_IDLE_MS};
  admTimerId=setInterval(tickAdmTimer,1000);
  updateAdmTimerUI();
}
function stopAdmTimers(){if(admTimerId){clearInterval(admTimerId);admTimerId=null}}
function resetAdmIdle(){
  if(!admAuthed)return;
  const now=Date.now();
  admIdleEnd=Math.min(admSessionEnd||now+ADM_SESSION_MS,now+ADM_IDLE_MS);
  updateAdmTimerUI();
  if(now-lastAdmPing>60000){
    lastAdmPing=now;
    fetch("api.php?action=ping",{method:"POST",credentials:"same-origin"}).then(r=>{if(r.status===401&&admAuthed)handleSessionExpired("Session expired. Please log in again.")}).catch(()=>{});
  }
}
function handleSessionExpired(msg){
  stopAdmTimers();
  admAuthed=false;
  window.__AHS_SESSION__=null;
  renderAdmin();
  toast(msg,true);
}
async function admAutoLogout(msg){
  if(admLoggingOut||!admAuthed)return;
  admLoggingOut=true;
  try{await api("logout")}catch{}
  admLoggingOut=false;
  handleSessionExpired(msg);
}
["click","keydown","input","change","touchstart","touchmove","wheel","scroll"].forEach(ev=>document.addEventListener(ev,()=>{if(admAuthed)resetAdmIdle()},{capture:true,passive:true}));
window.addEventListener("scroll",()=>{if(admAuthed)resetAdmIdle()},{passive:true});
function setAdmTab(id){admTab=id;editTarget=null;renderAdmin()}
let editTarget=null;
function startEdit(type,idx){editTarget={type,idx};renderAdmin();document.getElementById("admMain")?.scrollTo({top:0,behavior:"smooth"})}
function cancelEdit(){editTarget=null;renderAdmin()}
async function uploadAdminMedia(fileInputId,photographer,bakeWatermark=true){
  const el=document.getElementById(fileInputId);
  if(!el||!el.files||!el.files[0])return null;
  let f=el.files[0];
  if(bakeWatermark&&f.type.startsWith("image/"))f=await watermarkUploadFile(f,photographer);
  const fd=new FormData();fd.append("media",f);
  return await api("upload_media",fd,true);
}
async function admLogout(){stopAdmTimers();try{await api("logout")}catch{}admAuthed=false;window.__AHS_SESSION__=null;renderAdmin()}

function renderAdmTab(){
  const ed=editTarget;
  if(admTab==="dashboard")return `
    <div class="adm-card"><h3>Live Database Summary</h3>
      <div class="adm-grid">
        <div class="adm-stat"><b>${S.places.length}</b><span>Gallery &amp; Media Items</span></div>
        <div class="adm-stat"><b>${(S.blogs||[]).length} / ${(S.notices||[]).length}</b><span>Blogs / Notices</span></div>
        <div class="adm-stat"><b>${(S.members||[]).length} / ${(S.mous||[]).length}</b><span>Members / MOUs</span></div>
        <div class="adm-stat"><b>${S.reviews.filter(r=>r.status==="approved").length} / ${S.reviews.length}</b><span>Approved / Total Reviews</span></div>
      </div>
    </div>
    <div class="adm-card"><h3>Edit Site Branding, Watermark &amp; General Settings</h3>
      <form id="admSettingsForm" style="max-width:100%">
        <div class="adm-row">
          <div class="fld"><label>Brand Title (HTML allowed)</label><input name="brandTitle" value="${esc(S.settings.brandTitle)}"></div>
          <div class="fld"><label>Footer Motto</label><input name="footerMotto" value="${esc(S.settings.footerMotto)}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Tagline (EN)</label><input name="tag0" value="${esc(S.settings.tag[0])}"></div>
          <div class="fld"><label>Tagline (BN)</label><input name="tag1" value="${esc(S.settings.tag[1])}"></div>
          <div class="fld"><label>Tagline (HI)</label><input name="tag2" value="${esc(S.settings.tag[2])}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>About Us / Bio (EN)</label><textarea name="about0" rows="6">${esc(S.settings.about[0])}</textarea></div>
          <div class="fld"><label>About Us / Bio (BN)</label><textarea name="about1" rows="6">${esc(S.settings.about[1])}</textarea></div>
          <div class="fld"><label>About Us / Bio (HI)</label><textarea name="about2" rows="6">${esc(S.settings.about[2])}</textarea></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Contact Email</label><input name="contactEmail" value="${esc(S.settings.contactEmail)}"></div>
          <div class="fld"><label>Contact Phone</label><input name="contactPhone" value="${esc(S.settings.contactPhone)}"></div>
          <div class="fld"><label>Theme Mode</label><select name="theme"><option value="auto"${S.settings.theme==="auto"?" selected":""}>System Auto</option><option value="light"${S.settings.theme==="light"?" selected":""}>Light</option><option value="dark"${S.settings.theme==="dark"?" selected":""}>Dark</option></select></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Contact Address</label><input name="contactAddress" value="${esc(S.settings.contactAddress)}"></div>
          <div class="fld"><label>Default Photographer Name (Watermark)</label><input name="defaultPhotographer" value="${esc(S.settings.defaultPhotographer||"Alipurduar Heritage Society")}"></div>
          <div class="fld"><label>Anti-Piracy Watermark</label><label style="display:flex;gap:8px;align-items:center;padding-top:8px"><input type="checkbox" name="watermarkEnabled" ${S.settings.watermarkEnabled!==false?"checked":""}> Enable AHS Logo + Photographer Watermark</label></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>WhatsApp Number (with country code)</label><input name="whatsappNumber" value="${esc(S.settings.whatsappNumber||"")}" placeholder="e.g. 913564250100"></div>
          <div class="fld"><label>Facebook URL</label><input name="socialFacebook" value="${esc(S.settings.socialFacebook||"")}" placeholder="https://facebook.com/..."></div>
          <div class="fld"><label>Instagram URL</label><input name="socialInstagram" value="${esc(S.settings.socialInstagram||"")}" placeholder="https://instagram.com/..."></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>YouTube URL</label><input name="socialYoutube" value="${esc(S.settings.socialYoutube||"")}" placeholder="https://youtube.com/..."></div>
          <div class="fld"><label>X (Twitter) URL</label><input name="socialTwitter" value="${esc(S.settings.socialTwitter||"")}" placeholder="https://x.com/..."></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button class="abtn pri" type="submit">Save All Settings</button>
          <button class="abtn dan" type="button" onclick="resetFactory()">Reset All to Defaults</button>
        </div>
      </form>
    </div>
    <div class="adm-card"><h3>Update Admin Password</h3>
      <form id="admPassForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Current Password</label><input type="password" name="curPass" required placeholder="Current password"></div>
          <div class="fld"><label>New Password</label><input type="password" name="newPass" required minlength="4" placeholder="New password"></div>
          <div class="fld"><label>Confirm New Password</label><input type="password" name="confPass" required minlength="4" placeholder="Confirm password"></div>
        </div>
        <button class="abtn pri" type="submit" style="width:fit-content">Update Password</button>
      </form>
    </div>`;

  if(admTab==="hero"){
    const hList=getHeroSlides();
    const item=ed&&ed.type==="hero"?hList[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Hero Slide":"Add Hero Banner Slide (with Picture Upload)"}</h3>
      <form id="admHeroForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Slide Title (EN)</label><input name="n0" required value="${esc(item?(item.n[0]||""):"")}" placeholder="e.g. Buxa Fort, Alipurduar"></div>
          <div class="fld"><label>Slide Title (BN)</label><input name="n1" value="${esc(item?(item.n[1]||""):"")}" placeholder="Optional Bengali title"></div>
          <div class="fld"><label>Slide Title (HI)</label><input name="n2" value="${esc(item?(item.n[2]||""):"")}" placeholder="Optional Hindi title"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Badge / Eyebrow (optional)</label><input name="badge" value="${esc(item?(item.badge||""):"")}" placeholder="e.g. Alipurduar district"></div>
          <div class="fld"><label>Picture URL or Wikimedia File</label><input name="url" value="${esc(item?(item.url||item.f||""):"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload Hero Picture (JPG, PNG, WEBP...)</label><input type="file" id="heroFileIn" accept="image/*"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Photographer Credit (Watermark)</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
          <div class="fld"><label>Button Label (optional)</label><input name="ctaLabel" value="${esc(item?(item.ctaLabel||""):"")}" placeholder="Default: Read more"></div>
          <div class="fld"><label>Button Link URL (optional)</label><input name="ctaUrl" value="${esc(item?(item.ctaUrl||""):"")}" placeholder="e.g. #museum or #notices"></div>
        </div>
        <div class="fld"><label>Slide Caption / Description (EN)</label><textarea name="i0" rows="2" required placeholder="Short caption displayed over the hero banner...">${esc(item?(item.i[0]||""):"")}</textarea></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="abtn pri">${item?"Update Hero Slide":"Add Hero Slide"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:`<button type="button" class="abtn" onclick="resetHeroFromGallery()">↻ Sync from Gallery</button>`}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Active Hero Slides (${hList.length})</h3>
      <div class="adm-list">${hList.map((p,i)=>`<div class="adm-item">
        <img src="${esc(psrc(p,320))}" alt="" style="width:72px;height:46px;object-fit:cover;border-radius:6px;border:1px solid var(--line);flex:none">
        <div class="adm-item-info"><b>${esc(p.n[0])}</b> <span style="font-size:12px;color:var(--mut)">${esc(p.badge||"Alipurduar district")} · 📷 ${esc(p.photographer||S.settings.defaultPhotographer)}</span><p style="font-size:12px;color:var(--mut);margin-top:2px">${esc(p.i[0]||"")}</p></div>
        <div class="adm-item-acts">
          ${i>0?`<button class="abtn" onclick="moveHero(${i},-1)">▲</button>`:""}
          ${i<hList.length-1?`<button class="abtn" onclick="moveHero(${i},1)">▼</button>`:""}
          <button class="abtn" onclick="startEdit('hero',${i})">Edit</button>
          <button class="abtn dan" onclick="delHero(${i})">Delete</button>
        </div>
      </div>`).join("")||'<p style="color:var(--mut)">No hero slides configured.</p>'}</div>
    </div>`;
  }

  if(admTab==="sections"){
    const item=ed&&ed.type==="section"?S.customSections[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Custom Section":"Create New Custom Section"}</h3>
      <form id="admSectionForm" style="max-width:100%">
        <div class="adm-row">
          <div class="fld"><label>Section Title</label><input name="title" required value="${esc(item?item.title:"")}" placeholder="e.g. Heritage Awards"></div>
          <div class="fld"><label>Subtitle / Lead</label><input name="lead" value="${esc(item?item.lead:"")}" placeholder="Optional intro line"></div>
        </div>
        <div class="fld"><label>Section Content</label><textarea name="body" rows="3" required placeholder="Write section content...">${esc(item?item.body:"")}</textarea></div>
        <div class="adm-row3">
          <div class="fld"><label>Photo / Video URL (optional)</label><input name="media" value="${esc(item?item.media:"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload Photo/Video (any format)</label><input type="file" id="secFileIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer / Credit</label><input name="photographer" value="${esc(item?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <label style="display:flex;gap:8px;align-items:center;font-size:13px"><input type="checkbox" name="showInNav" ${!item||item.showInNav!==false?"checked":""}> Show link in main navigation</label>
        <div style="display:flex;gap:8px;margin-top:8px"><button class="abtn pri">${item?"Update Section":"Create Section"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Manage Custom Sections (${(S.customSections||[]).length})</h3>
      <div class="adm-list">${(S.customSections||[]).map((cs,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(cs.title)}</b> <span style="font-size:12px;color:var(--mut)">${cs.visible===false?"[Hidden]":"[Visible]"}</span><p style="font-size:12.5px;color:var(--mut)">${esc(cs.lead||cs.body).slice(0,100)}</p></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('section',${i})">Edit</button><button class="abtn" onclick="toggleCustomSec(${i})">${cs.visible===false?"Show":"Hide"}</button><button class="abtn dan" onclick="delCustomSec(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No custom sections created yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="members"){
    const item=ed&&ed.type==="member"?S.members[ed.idx]:null;
    const assocItem=ed&&ed.type==="assoc"?(S.associates||[])[ed.idx]:null;
    const gLbl={chief_patron:"Chief Patrons (Slider)",committee:"Committee 2026–2027",distinguished:"Distinguished Members",member:"Society Members"};
    return `<div class="adm-card"><h3>${item?"Edit Patron / Committee Member":"Add Chief Patron, Committee (2026–2027) or Member"}</h3>
      <form id="admMemberForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Full Name</label><input name="name" required value="${esc(item?item.name:"")}" placeholder="Name"></div>
          <div class="fld"><label>Designation</label><input name="designation" required value="${esc(item?item.designation:"")}" placeholder="e.g. Chief Patron, President"></div>
          <div class="fld"><label>Category</label><select name="group"><option value="chief_patron"${item&&item.group==="chief_patron"?" selected":""}>Chief Patrons (Slider)</option><option value="committee"${item&&item.group==="committee"?" selected":""}>Committee 2026–2027</option><option value="distinguished"${item&&item.group==="distinguished"?" selected":""}>Distinguished Members</option><option value="member"${item&&item.group==="member"?" selected":""}>Society Members</option></select></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Tenure / Term (for Chief Patrons / SDOs)</label><input name="tenure" value="${esc(item?(item.tenure||""):"")}" placeholder="e.g. March 2026 to November 2026"></div>
          <div class="fld"><label>Photo URL (optional)</label><input name="photo" value="${esc(item?item.photo:"")}" placeholder="https://..."></div>
          <div class="fld"><label>Upload Member Photo</label><input type="file" id="memFileIn" accept="image/*"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Photographer Credit</label><input name="photographer" value="${esc(item?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
          <div class="fld"><label>Short Bio / Role (optional)</label><input name="bio" value="${esc(item?item.bio:"")}" placeholder="Brief role or background..."></div>
        </div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Entry":"Add Entry"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Patrons &amp; Committee Directory (${(S.members||[]).length})</h3>
      <div class="adm-list">${(S.members||[]).map((m,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(m.name)}</b> — <span class="mem-desig">${esc(m.designation)}</span> ${m.tenure?`<span class="cp-tenure">${esc(m.tenure)}</span>`:""} <span style="font-size:12px;color:var(--mut)">(${esc(gLbl[m.group]||m.group)})</span></div><div class="adm-item-acts">${i>0?`<button class="abtn" onclick="moveMember(${i},-1)">▲</button>`:""}${i<(S.members||[]).length-1?`<button class="abtn" onclick="moveMember(${i},1)">▼</button>`:""}<button class="abtn" onclick="startEdit('member',${i})">Edit</button><button class="abtn dan" onclick="delMember(${i})">Delete</button></div></div>`).join("")}</div>
    </div>
    <div class="adm-card"><h3>${assocItem?"Edit Associate Organization":"Add Associate Organization"}</h3>
      <form id="admAssocForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Organization Name</label><input name="name" required value="${esc(assocItem?assocItem.name:"")}" placeholder="e.g. Alipurduar University"></div>
          <div class="fld"><label>Type / Role (optional)</label><input name="type" value="${esc(assocItem?(assocItem.type||""):"")}" placeholder="e.g. Academic Partner"></div>
          <div class="fld"><label>Website URL (optional)</label><input name="url" value="${esc(assocItem?(assocItem.url||""):"")}" placeholder="https://..."></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Logo URL (optional)</label><input name="logo" value="${esc(assocItem?(assocItem.logo||""):"")}" placeholder="https://..."></div>
          <div class="fld"><label>Upload Logo</label><input type="file" id="assocFileIn" accept="image/*"></div>
          <div class="fld"><label>Short Note (optional)</label><input name="note" value="${esc(assocItem?(assocItem.note||""):"")}" placeholder="Brief collaboration note..."></div>
        </div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${assocItem?"Update Organization":"Add Organization"}</button>${assocItem?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Associate Organizations (${(S.associates||[]).length})</h3>
      <div class="adm-list">${(S.associates||[]).map((a,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(a.name)}</b> ${a.type?`<span class="mem-desig">${esc(a.type)}</span>`:""}</div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('assoc',${i})">Edit</button><button class="abtn dan" onclick="delAssoc(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No associate organizations added yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="blogs"){
    const item=ed&&ed.type==="blog"?S.blogs[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Blog Post":"Create New Blog Post"}</h3>
      <form id="admBlogForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Blog Title</label><input name="title" required value="${esc(item?item.title:"")}" placeholder="Title"></div>
          <div class="fld"><label>Author</label><input name="author" required value="${esc(item?item.author:"AHS Editorial Desk")}"></div>
          <div class="fld"><label>Category</label><input name="category" value="${esc(item?item.category:"Heritage")}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Date</label><input name="date" required value="${esc(item?item.date:new Date().toISOString().slice(0,10))}"></div>
          <div class="fld"><label>Cover Photo/Video URL</label><input name="media" value="${esc(item?item.media:"")}" placeholder="Optional URL"></div>
          <div class="fld"><label>Upload Cover Photo/Video (any format)</label><input type="file" id="blogFileIn" accept="image/*,video/*"></div>
        </div>
        <div class="fld"><label>Photographer / Credit (for Watermark)</label><input name="photographer" value="${esc(item?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        <div class="fld"><label>Blog Content (separate paragraphs with a blank line)</label><textarea name="content" rows="4" required placeholder="Write blog post...">${esc(item?(item.content||[]).join("\n\n"):"")}</textarea></div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Blog":"Publish Blog"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Published Blogs (${(S.blogs||[]).length})</h3>
      <div class="adm-list">${(S.blogs||[]).map((b,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(b.title)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(b.author)} · ${esc(b.date)})</span></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('blog',${i})">Edit</button><button class="abtn dan" onclick="delBlog(${i})">Delete</button></div></div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="mou"){
    const item=ed&&ed.type==="mou"?S.mous[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit MOU / Agreement":"Add MOU / Agreement"}</h3>
      <form id="admMouForm" style="max-width:100%">
        <div class="adm-row">
          <div class="fld"><label>Agreement Title</label><input name="title" required value="${esc(item?item.title:"")}"></div>
          <div class="fld"><label>Partner Organization</label><input name="partner" required value="${esc(item?item.partner:"")}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Date</label><input name="date" value="${esc(item?item.date:new Date().toISOString().slice(0,10))}"></div>
          <div class="fld"><label>Status</label><input name="status" value="${esc(item?item.status:"Active MOU")}"></div>
          <div class="fld"><label>Document / Photo Upload</label><input type="file" id="mouFileIn" accept="image/*,application/pdf"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Document / Photo URL (optional)</label><input name="media" value="${esc(item?item.media:"")}"></div>
          <div class="fld"><label>Photographer Credit</label><input name="photographer" value="${esc(item?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="fld"><label>Summary</label><textarea name="summary" rows="2" required>${esc(item?item.summary:"")}</textarea></div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update MOU":"Add MOU"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>MOU &amp; Agreements (${(S.mous||[]).length})</h3>
      <div class="adm-list">${(S.mous||[]).map((m,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(m.title)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(m.partner)} · ${esc(m.status)})</span></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('mou',${i})">Edit</button><button class="abtn dan" onclick="delMou(${i})">Delete</button></div></div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="consultation"){
    const cList=getConsultations();
    const item=ed&&ed.type==="consultation"?cList[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Consultation Service":"Add Research &amp; Academic Consultation Service"}</h3>
      <form id="admConsultForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Title</label><input name="title" required value="${esc(item?item.title:"")}" placeholder="e.g. Scholarly & Archival Consultation"></div>
          <div class="fld"><label>Category Badge</label><input name="category" value="${esc(item?(item.category||""):"Consultation")}" placeholder="e.g. Academic Partnership"></div>
          <div class="fld"><label>Button Label</label><input name="ctaLabel" value="${esc(item?(item.ctaLabel||""):"Request Consultation")}" placeholder="Request Consultation"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Image / Video URL (optional)</label><input name="media" value="${esc(item?(item.media||""):"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload Image or Video</label><input type="file" id="conMediaIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer Credit</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Brochure / Guidelines PDF URL (optional)</label><input name="pdf" value="${esc(item?(item.pdf||""):"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload PDF (.pdf)</label><input type="file" id="conPdfIn" accept=".pdf,application/pdf"></div>
        </div>
        <div class="fld"><label>Description</label><textarea name="description" rows="2" required placeholder="Describe the consultation scope...">${esc(item?(item.description||""):"")}</textarea></div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Service":"Add Service"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Research &amp; Academic Consultation Services (${cList.length})</h3>
      <div class="adm-list">${cList.map((c,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(c.title)}</b> <span class="mem-desig">${esc(c.category||"Consultation")}</span> ${c.media?"🖼️":""} ${c.pdf?"📄 PDF":""}</div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('consultation',${i})">Edit</button><button class="abtn dan" onclick="delConsult(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No consultation services added yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="publinks"){
    const item=ed&&ed.type==="publink"?S.pubLinks[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Online Publication Link":"Add Online Publication Link (No Upload)"}</h3>
      <form id="admPubLinkForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Publication / Article Title</label><input name="title" required value="${esc(item?item.title:"")}"></div>
          <div class="fld"><label>Source / Journal / Portal</label><input name="source" required value="${esc(item?item.source:"")}"></div>
          <div class="fld"><label>Online URL (https://...)</label><input type="url" name="url" required value="${esc(item?item.url:"")}" placeholder="https://..."></div>
        </div>
        <div class="fld"><label>Short Summary</label><textarea name="summary" rows="2">${esc(item?item.summary:"")}</textarea></div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Link":"Add Link"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Online Publication Links (${(S.pubLinks||[]).length})</h3>
      <div class="adm-list">${(S.pubLinks||[]).map((pl,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(pl.title)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(pl.source)})</span><div style="font-size:12px;color:var(--g)">${esc(pl.url)}</div></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('publink',${i})">Edit</button><button class="abtn dan" onclick="delPubLink(${i})">Delete</button></div></div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="archives"){
    const rList=getResearchItems();
    const rItem=ed&&ed.type==="research"?rList[ed.idx]:null;
    const item=ed&&ed.type==="archive"?S.articles[ed.idx]:null;
    return `<div class="adm-card"><h3>${rItem?"Edit Research Archive Card":"Research Archive (#research) — Add / Edit Card (Image, Video & PDF)"}</h3>
      <form id="admResearchForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Title (EN)</label><input name="t0" required value="${esc(rItem?(rItem.t[0]||""):"")}" placeholder="e.g. How to cite the archive"></div>
          <div class="fld"><label>Title (BN)</label><input name="t1" value="${esc(rItem?(rItem.t[1]||""):"")}" placeholder="Optional Bengali title"></div>
          <div class="fld"><label>Title (HI)</label><input name="t2" value="${esc(rItem?(rItem.t[2]||""):"")}" placeholder="Optional Hindi title"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Image / Video URL (optional)</label><input name="media" value="${esc(rItem?(rItem.media||""):"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload Image or Video</label><input type="file" id="resMediaIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer / Credit (Watermark)</label><input name="photographer" value="${esc(rItem&&rItem.photographer?rItem.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>PDF Document URL (optional)</label><input name="pdf" value="${esc(rItem?(rItem.pdf||""):"")}" placeholder="https://... or uploads/guide.pdf"></div>
          <div class="fld"><label>Upload PDF Document (.pdf)</label><input type="file" id="resPdfIn" accept=".pdf,application/pdf"></div>
        </div>
        <div class="fld"><label>Short Description (EN — optional)</label><textarea name="d0" rows="2" placeholder="Short description shown on the card...">${esc(rItem&&rItem.desc?(rItem.desc[0]||""):"")}</textarea></div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${rItem?"Update Research Card":"Add Research Card"}</button>${rItem?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Research Archive Cards (${rList.length})</h3>
      <div class="adm-list">${rList.map((r,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(r.t[0])}</b> <span style="font-size:12px;color:var(--mut)">${r.media?(r.mediaType==="video"?"🎬 Video":"🖼️ Image"):"🎨 Gradient"} ${r.pdf?"📄 PDF":""}</span></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('research',${i})">Edit</button><button class="abtn dan" onclick="delResearch(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No research archive cards yet.</p>'}</div>
    </div>
    <div class="adm-card"><h3>${item?"Edit Archival Reading Article":"Add Archival Reading &amp; Audio Article (Image, Video & PDF)"}</h3>
      <form id="admArchiveForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Title (EN)</label><input name="t0" required value="${esc(item?(item.t[0]||""):"")}" placeholder="e.g. Buxa Fort: Gateway, Garrison, Prison"></div>
          <div class="fld"><label>Title (BN)</label><input name="t1" value="${esc(item?(item.t[1]||""):"")}" placeholder="Optional Bengali title"></div>
          <div class="fld"><label>Title (HI)</label><input name="t2" value="${esc(item?(item.t[2]||""):"")}" placeholder="Optional Hindi title"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Image / Video URL (optional)</label><input name="media" value="${esc(item?(item.media||""):"")}" placeholder="https://... or uploads/..."></div>
          <div class="fld"><label>Upload Image or Video</label><input type="file" id="archMediaIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer / Credit (Watermark)</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>PDF Document URL (optional)</label><input name="pdf" value="${esc(item?(item.pdf||""):"")}" placeholder="https://... or uploads/archive.pdf"></div>
          <div class="fld"><label>Upload PDF Document (.pdf)</label><input type="file" id="archPdfIn" accept=".pdf,application/pdf"></div>
        </div>
        <div class="fld"><label>Archive / Research Content (EN — separate paragraphs with a blank line)</label><textarea name="p0" rows="4" required placeholder="Write archival article or research notes...">${esc(item&&item.p&&item.p[0]?item.p[0].join("\n\n"):"")}</textarea></div>
        <div class="adm-row">
          <div class="fld"><label>Content (BN — optional)</label><textarea name="p1" rows="3" placeholder="Optional Bengali paragraphs...">${esc(item&&item.p&&item.p[1]?item.p[1].join("\n\n"):"")}</textarea></div>
          <div class="fld"><label>Content (HI — optional)</label><textarea name="p2" rows="3" placeholder="Optional Hindi paragraphs...">${esc(item&&item.p&&item.p[2]?item.p[2].join("\n\n"):"")}</textarea></div>
        </div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Entry":"Save Archive Entry"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Research &amp; Archive Entries (${(S.articles||[]).length})</h3>
      <div class="adm-list">${(S.articles||[]).map((a,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(a.t[0])}</b> <span style="font-size:12px;color:var(--mut)">(${(a.p&&a.p[0]?a.p[0].length:0)} paragraphs) ${a.media?(a.mediaType==="video"?"🎬 Video":"🖼️ Image"):""} ${a.pdf?"📄 PDF":""}</span></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('archive',${i})">Edit</button><button class="abtn dan" onclick="delArchive(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No archive entries yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="communities"){
    const cList=getCommunityItems();
    const item=ed&&ed.type==="community"?cList[ed.idx]:null;
    const dMS=MS.find(m=>m[0]==="comm");
    const cl=(S.settings&&Array.isArray(S.settings.commLead))?S.settings.commLead:(dMS?dMS[1]:["","",""]);
    return `<div class="adm-card"><h3>Communities Section Intro / Lead Text</h3>
      <form id="admCommLeadForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Intro Text (EN)</label><input name="cl0" required value="${esc(cl[0]||"")}" placeholder="e.g. Toto, Mech, Rabha..."></div>
          <div class="fld"><label>Intro Text (BN)</label><input name="cl1" value="${esc(cl[1]||"")}" placeholder="Optional Bengali intro"></div>
          <div class="fld"><label>Intro Text (HI)</label><input name="cl2" value="${esc(cl[2]||"")}" placeholder="Optional Hindi intro"></div>
        </div>
        <button class="abtn pri" style="width:fit-content">Save Intro Text</button>
      </form>
    </div>
    <div class="adm-card"><h3>${item?"Edit Community Card":"Add Community to Digital Museum (#comm)"}</h3>
      <form id="admCommunityForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Community Name (EN)</label><input name="t0" required value="${esc(item?(item.t[0]||""):"")}" placeholder="e.g. Rabha"></div>
          <div class="fld"><label>Community Name (BN)</label><input name="t1" value="${esc(item?(item.t[1]||""):"")}" placeholder="Optional Bengali name"></div>
          <div class="fld"><label>Community Name (HI)</label><input name="t2" value="${esc(item?(item.t[2]||""):"")}" placeholder="Optional Hindi name"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Description (EN)</label><textarea name="d0" rows="2" placeholder="Community history, culture, and heritage notes...">${esc(item&&item.desc?(item.desc[0]||""):"")}</textarea></div>
          <div class="fld"><label>Description (BN — optional)</label><textarea name="d1" rows="2" placeholder="Optional Bengali notes...">${esc(item&&item.desc?(item.desc[1]||""):"")}</textarea></div>
          <div class="fld"><label>Description (HI — optional)</label><textarea name="d2" rows="2" placeholder="Optional Hindi notes...">${esc(item&&item.desc?(item.desc[2]||""):"")}</textarea></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Image / Video URL (optional)</label><input name="media" value="${esc(item?(item.media||""):"")}" placeholder="assets/ahs/... or uploads/..."></div>
          <div class="fld"><label>Upload Image or Video</label><input type="file" id="commMediaIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer Credit</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>PDF / Monograph URL (optional)</label><input name="pdf" value="${esc(item?(item.pdf||""):"")}" placeholder="https://... or uploads/community.pdf"></div>
          <div class="fld"><label>Upload PDF Document (.pdf)</label><input type="file" id="commPdfIn" accept=".pdf,application/pdf"></div>
          <div class="fld"><label>Link Map Location (optional)</label><select name="placeId"><option value="">— None —</option>${S.places.map(p=>`<option value="${esc(p.id)}"${item&&item.placeId===p.id?" selected":""}>${esc(p.n[0])}</option>`).join("")}</select></div>
        </div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Community":"Add Community"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Manage Communities (${cList.length})</h3>
      <div class="adm-list">${cList.map((c,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(c.t[0])}</b> ${c.t[1]&&c.t[1]!==c.t[0]?`<span style="font-size:12px;color:var(--mut)">(${esc(c.t[1])})</span>`:""} ${c.media?(c.mediaType==="video"?"🎬 Video":"🖼️ Image"):(c.placeId?"📍 "+esc(c.placeId):"🎨 Gradient")} ${c.pdf?"📄 PDF":""}<p style="font-size:12.5px;color:var(--mut);margin-top:3px">${esc((c.desc&&c.desc[0])||"")}</p></div><div class="adm-item-acts">${i>0?`<button class="abtn" onclick="moveCommunity(${i},-1)">▲</button>`:""}${i<cList.length-1?`<button class="abtn" onclick="moveCommunity(${i},1)">▼</button>`:""}<button class="abtn" onclick="startEdit('community',${i})">Edit</button><button class="abtn dan" onclick="delCommunity(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No communities added yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="oral"){
    const oList=getOralItems();
    const item=ed&&ed.type==="oral"?oList[ed.idx]:null;
    const dMS=MS.find(m=>m[0]==="oral");
    const ol=(S.settings&&Array.isArray(S.settings.oralLead))?S.settings.oralLead:(dMS?dMS[1]:["","",""]);
    return `<div class="adm-card"><h3>Oral History Section Intro / Lead Text</h3>
      <form id="admOralLeadForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Intro Text (EN)</label><input name="ol0" required value="${esc(ol[0]||"")}" placeholder="e.g. Memories from people who lived through the changes."></div>
          <div class="fld"><label>Intro Text (BN)</label><input name="ol1" value="${esc(ol[1]||"")}" placeholder="Optional Bengali intro"></div>
          <div class="fld"><label>Intro Text (HI)</label><input name="ol2" value="${esc(ol[2]||"")}" placeholder="Optional Hindi intro"></div>
        </div>
        <button class="abtn pri" style="width:fit-content">Save Intro Text</button>
      </form>
    </div>
    <div class="adm-card"><h3>${item?"Edit Oral History Record":"Add Oral History Interview (Audio, Video, Photo & Transcript PDF)"}</h3>
      <form id="admOralForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Story / Topic Title (EN)</label><input name="t0" required value="${esc(item?(item.t[0]||""):"")}" placeholder="e.g. Railway families"></div>
          <div class="fld"><label>Title (BN)</label><input name="t1" value="${esc(item?(item.t[1]||""):"")}" placeholder="Optional Bengali title"></div>
          <div class="fld"><label>Title (HI)</label><input name="t2" value="${esc(item?(item.t[2]||""):"")}" placeholder="Optional Hindi title"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Narrator / Elder Name</label><input name="narrator" value="${esc(item?(item.narrator||""):"")}" placeholder="e.g. Sri Ramesh Roy (Age 82)"></div>
          <div class="fld"><label>Location / Tea Garden / Village</label><input name="place" value="${esc(item?(item.place||""):"")}" placeholder="e.g. Alipurduar Junction"></div>
          <div class="fld"><label>Era / Recording Year</label><input name="year" value="${esc(item?(item.year||""):"")}" placeholder="e.g. 1950s–1980s"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Portrait Photo / Video URL (optional)</label><input name="media" value="${esc(item?(item.media||""):"")}" placeholder="assets/ahs/... or uploads/..."></div>
          <div class="fld"><label>Upload Photo / Video</label><input type="file" id="oralMediaIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Interviewer / Credit</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Audio Interview URL (MP3/WAV/M4A — optional)</label><input name="audio" value="${esc(item?(item.audio||""):"")}" placeholder="uploads/interview.mp3"></div>
          <div class="fld"><label>Upload Audio Recording (.mp3, .wav, .m4a, .ogg)</label><input type="file" id="oralAudioIn" accept="audio/*"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Transcript PDF URL (optional)</label><input name="pdf" value="${esc(item?(item.pdf||""):"")}" placeholder="uploads/transcript.pdf"></div>
          <div class="fld"><label>Upload Transcript PDF (.pdf)</label><input type="file" id="oralPdfIn" accept=".pdf,application/pdf"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Memory Excerpt / Transcript (EN)</label><textarea name="d0" rows="3" placeholder="Recorded memory notes or transcript excerpt...">${esc(item&&item.desc?(item.desc[0]||""):"")}</textarea></div>
          <div class="fld"><label>Transcript (BN — optional)</label><textarea name="d1" rows="3" placeholder="Optional Bengali notes...">${esc(item&&item.desc?(item.desc[1]||""):"")}</textarea></div>
          <div class="fld"><label>Transcript (HI — optional)</label><textarea name="d2" rows="3" placeholder="Optional Hindi notes...">${esc(item&&item.desc?(item.desc[2]||""):"")}</textarea></div>
        </div>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Record":"Add Oral History"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Manage Oral History Records (${oList.length})</h3>
      <div class="adm-list">${oList.map((o,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(o.t[0])}</b> ${o.narrator?`<span class="mem-desig">${esc(o.narrator)}</span>`:""} ${o.media?(o.mediaType==="video"?"🎬 Video":"🖼️ Photo"):""} ${o.audio?"🎙️ Audio":""} ${o.pdf?"📄 PDF":""}<p style="font-size:12.5px;color:var(--mut);margin-top:3px">${esc((o.desc&&o.desc[0])||"")}</p></div><div class="adm-item-acts">${i>0?`<button class="abtn" onclick="moveOral(${i},-1)">▲</button>`:""}${i<oList.length-1?`<button class="abtn" onclick="moveOral(${i},1)">▼</button>`:""}<button class="abtn" onclick="startEdit('oral',${i})">Edit</button><button class="abtn dan" onclick="delOral(${i})">Delete</button></div></div>`).join("")||'<p style="color:var(--mut)">No oral history records added yet.</p>'}</div>
    </div>`;
  }

  if(admTab==="reviews")return `
    <div class="adm-card"><h3>Visitor Reviews Moderation</h3>
      <div class="adm-list">${S.reviews.map(r=>`<div class="adm-item">
        <div class="adm-item-info">
          <b>${esc(r.name)}</b> <span style="font-size:12px;color:var(--mut)">(${esc(r.role||"Visitor")}) · ${"★".repeat(r.rating)} · <b>${r.status.toUpperCase()}</b>${r.featured?" · ★ FEATURED":""}</span>
          <p style="font-size:13px;margin-top:4px">${esc(r.text)}</p>
        </div>
        <div class="adm-item-acts">
          ${r.status!=="approved"?`<button class="abtn ok" onclick="revAction('${r.id}','approve')">Approve</button>`:""}
          ${r.status!=="hidden"?`<button class="abtn" onclick="revAction('${r.id}','hide')">Hide</button>`:""}
          <button class="abtn gold" onclick="revAction('${r.id}','feat')">${r.featured?"Unfeature":"Feature"}</button>
          <button class="abtn dan" onclick="revAction('${r.id}','del')">Delete</button>
        </div>
      </div>`).join("")||'<p style="color:var(--mut)">No reviews yet.</p>'}</div>
    </div>
    <div class="adm-card"><h3>Add Official Review / Testimonial</h3>
      <form id="admAddRevForm" style="max-width:100%">
        <div class="adm-row3">
          <input name="name" required placeholder="Reviewer Name">
          <input name="role" placeholder="Role / Institution">
          <select name="rating"><option value="5">5 Stars</option><option value="4">4 Stars</option><option value="3">3 Stars</option></select>
        </div>
        <textarea name="text" rows="2" required placeholder="Review text..."></textarea>
        <button class="abtn pri" style="width:fit-content">Add &amp; Approve Review</button>
      </form>
    </div>
    <div class="adm-card"><h3>Contact Form Inquiries (${S.contacts.length})</h3>
      <div class="adm-list">${S.contacts.map((c,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(c.name)}</b> &lt;${esc(c.email)}&gt; <span style="font-size:12px;color:var(--mut)">${esc(c.date)}</span><p style="font-size:13px;margin-top:4px">${esc(c.msg)}</p></div><button class="abtn dan" onclick="delContact(${i})">Delete</button></div>`).join("")||'<p style="color:var(--mut)">No contact messages received yet.</p>'}</div>
    </div>`;

  if(admTab==="gallery"){
    const item=ed&&ed.type==="place"?S.places[ed.idx]:null;
    return `<div class="adm-card"><h3>${item?"Edit Gallery / Media Item":"Insert Photo / Video (Every Format + Watermark)"}</h3>
      <form id="admAddGalForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Title (EN)</label><input name="n0" required value="${esc(item?item.n[0]:"")}" placeholder="e.g. Buxa Watchtower"></div>
          <div class="fld"><label>Title (BN)</label><input name="n1" value="${esc(item?item.n[1]:"")}" placeholder="Optional"></div>
          <div class="fld"><label>Title (HI)</label><input name="n2" value="${esc(item?item.n[2]:"")}" placeholder="Optional"></div>
        </div>
        <div class="adm-row3">
          <div class="fld"><label>Category</label><select name="c"><option value="h"${item&&item.c==="h"?" selected":""}>Heritage</option><option value="n"${item&&item.c==="n"?" selected":""}>Nature</option><option value="c"${item&&item.c==="c"?" selected":""}>Culture</option></select></div>
          <div class="fld"><label>District</label><select name="z"><option value="al"${!item||item.z==="al"?" selected":""}>Alipurduar</option></select></div>
          <div class="fld"><label>Photographer Name (Watermark)</label><input name="photographer" value="${esc(item&&item.photographer?item.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Media URL or Wikimedia File</label><input name="url" value="${esc(item?(item.url||item.f||""):"")}" placeholder="https://... or Wikimedia_File.jpg"></div>
          <div class="fld"><label>Upload Photo or Video (JPG, PNG, WEBP, SVG, MP4, WEBM, MOV...)</label><input type="file" id="galFileIn" accept="image/*,video/*"></div>
        </div>
        <div class="fld"><label>Description (EN)</label><textarea name="i0" rows="2" required placeholder="Short historical or geographical description...">${esc(item?item.i[0]:"")}</textarea></div>
        <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:8px"><input type="checkbox" name="hero" ${!item||item.hero!==false?"checked":""}> Show in Hero Carousel</label>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Item":"Add to Gallery"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Manage Gallery &amp; Media (${S.places.length})</h3>
      <div class="adm-list">${S.places.map((p,i)=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(p.n[0])}</b> <span style="font-size:12px;color:var(--mut)">(${GC[p.c][0]} · 📷 ${esc(getPhotog(p))}) ${p.gal===false?"[Hidden]":""} ${p.hero!==false?"[Hero]":""}</span></div>
        <div class="adm-item-acts">
          <button class="abtn" onclick="startEdit('place',${i})">Edit</button>
          <button class="abtn" onclick="togglePlaceProp(${i},'gal')">${p.gal===false?"Show":"Hide"}</button>
          <button class="abtn" onclick="togglePlaceProp(${i},'hero')">${p.hero!==false?"Unhero":"Hero"}</button>
          <button class="abtn dan" onclick="delPlace(${i})">Delete</button>
        </div>
      </div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="chronology"){
    const item=ed&&ed.type==="chrono"?S.timeline[ed.idx]:null;
    return `<div class="adm-card"><h3>Select Chronology Display Style</h3>
      <div class="style-pick">
        ${[["vertical","Classic Vertical","Left heritage rail with gold nodes and clean cards."],
           ["zigzag","Alternating Editorial","Center spine with alternating left & right cards."],
           ["horizontal","Horizontal Exhibition","Scrollable museum timeline track."],
           ["grid","Archival Grid","Structured multi-column historical ledger."]].map(([k,t,d])=>`<button type="button" class="style-opt${S.settings.chronologyStyle===k?" on":""}" onclick="setChronoStyle('${k}')"><b>${t}</b><span>${d}</span></button>`).join("")}
      </div>
    </div>
    <div class="adm-card"><h3>${item?"Edit Chronology Milestone":"Add Chronology Milestone"}</h3>
      <form id="admAddChronoForm" style="max-width:100%">
        <div class="adm-row3">
          <input name="year" required value="${esc(item?item.year:"")}" placeholder="Year / Period (e.g. 1901)">
          <input name="era" value="${esc(item?item.era:"")}" placeholder="Era Tag (e.g. Railway, Freedom)">
          <input name="t0" required value="${esc(item&&item.t?item.t[0]:"")}" placeholder="Milestone Title (EN)">
        </div>
        <textarea name="d0" rows="2" required placeholder="Description (EN)...">${esc(item?item.d[0]:"")}</textarea>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Milestone":"Add Milestone"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Chronology Events (${S.timeline.length})</h3>
      <div class="adm-list">${S.timeline.map((x,i)=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(x.year)}</b> ${x.era?`<span class="ch-era">${esc(x.era)}</span>`:""} — <b>${esc(x.t?x.t[0]:"")}</b><p style="font-size:12.5px;color:var(--mut)">${esc(x.d[0])}</p></div>
        <div class="adm-item-acts">
          <button class="abtn" onclick="startEdit('chrono',${i})">Edit</button>
          ${i>0?`<button class="abtn" onclick="moveChrono(${i},-1)">↑</button>`:""}
          ${i<S.timeline.length-1?`<button class="abtn" onclick="moveChrono(${i},1)">↓</button>`:""}
          <button class="abtn dan" onclick="delChrono(${i})">Delete</button>
        </div>
      </div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="notices"){
    const item=ed&&ed.type==="notice"?S.notices[ed.idx]:null;
    const itemPdf=item?(item.pdf||(item.media&&/\.pdf(\?|$)/i.test(item.media)?item.media:"")):"";
    const naOn=S.settings.noticeAutoScroll!==false;
    return `<div class="adm-card" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
      <div><h3 style="margin-bottom:4px">Auto Notice Scrolling</h3><p style="font-size:13px;color:var(--mut)">Turn automatic vertical scrolling on the Notice Board ON or OFF by default.</p></div>
      <label style="display:inline-flex;align-items:center;gap:8px;font-weight:700;cursor:pointer;padding:8px 14px;border:1px solid var(--line);border-radius:10px;background:var(--bg)">
        <input type="checkbox" ${naOn?"checked":""} onchange="toggleNoticeAutoScroll(this.checked)">
        <span>${naOn?"ON — Auto Scrolling":"OFF — Static Board"}</span>
      </label>
    </div>
    <div class="adm-card"><h3>${item?"Edit Notice":"Publish New Notice (with PDF Attachment)"}</h3>
      <form id="admAddNoticeForm" style="max-width:100%">
        <div class="adm-row3">
          <div class="fld"><label>Notice Title (EN)</label><input name="t0" required value="${esc(item?item.t[0]:"")}" placeholder="e.g. Archive Closed on Holiday"></div>
          <div class="fld"><label>Date</label><input name="date" required value="${esc(item?item.date:new Date().toISOString().slice(0,10))}"></div>
          <div class="fld"><label>Category</label><select name="category"><option value="Announcement"${item&&item.category==="Announcement"?" selected":""}>Announcement</option><option value="Event"${item&&item.category==="Event"?" selected":""}>Event</option><option value="Archive"${item&&item.category==="Archive"?" selected":""}>Archive</option><option value="Urgent"${item&&item.category==="Urgent"?" selected":""}>Urgent</option></select></div>
        </div>
        <div class="adm-row">
          <div class="fld"><label>Notice PDF URL (optional)</label><input name="pdf" value="${esc(itemPdf)}" placeholder="https://... or uploads/notice.pdf"></div>
          <div class="fld"><label>Upload Notice PDF (.pdf)</label><input type="file" id="noticeFileIn" accept=".pdf,application/pdf"></div>
        </div>
        <div class="fld"><label>Notice Details (EN)</label><textarea name="b0" rows="2" required placeholder="Full notice message...">${esc(item?item.b[0]:"")}</textarea></div>
        <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:8px"><input type="checkbox" name="pinned" ${item&&item.pinned?"checked":""}> Pin notice to top</label>
        <div style="display:flex;gap:8px"><button class="abtn pri">${item?"Update Notice":"Publish Notice"}</button>${item?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
    </div>
    <div class="adm-card"><h3>Manage Notices (${(S.notices||[]).length})</h3>
      <div class="adm-list">${(S.notices||[]).map((n,i)=>`<div class="adm-item">
        <div class="adm-item-info"><b>${esc(n.t[0])}</b> <span style="font-size:12px;color:var(--mut)">(${esc(n.category||"Notice")} · ${esc(n.date||"")}) ${n.pinned?"📌 PINNED":""} ${(n.pdf||(n.media&&/\.pdf(\?|$)/i.test(n.media)))?"📄 PDF":""}</span><p style="font-size:12.5px;color:var(--mut);margin-top:3px">${esc(n.b[0])}</p></div>
        <div class="adm-item-acts">
          <button class="abtn" onclick="startEdit('notice',${i})">Edit</button>
          <button class="abtn gold" onclick="toggleNoticePin(${i})">${n.pinned?"Unpin":"Pin"}</button>
          <button class="abtn dan" onclick="delNotice(${i})">Delete</button>
        </div>
      </div>`).join("")||'<p style="color:var(--mut)">No notices published.</p>'}</div>
    </div>`;
  }

  if(admTab==="navigation"){
    const mainRows=[
      ["home","Home Button & Hero Banner","hero"],
      ["about","About Us","about"],
      ["work","Our Work","work"],
      ["museum","Digital Museum (+ Sub-Navbar)","museum"],
      ["notices","Notices","notices"],
      ["blogs","Blogs","blogs"],
      ["members","Members (Chief Patrons & Committee)","members"],
      ["mou","MOU / Agreements","mou"],
      ["consultation","Consultation (Research & Academic)","consultation"],
      ["news","News & Events","news"],
      ["pubs","Publications","pubs"],
      ["gallery","Gallery","gallery"],
      ["reviews","Reviews","reviews"],
      ["contact","Contact Us","contact"]
    ];
    const rowHtml=([navK,lbl,secK])=>{
      const secOn=isSecOn(secK),navOn=isSecOn(secK)&&isNavOn(navK);
      return `<div class="nav-vis-row">
        <div><b>${esc(lbl)}</b> <span style="font-size:11.5px;color:var(--mut)">#${esc(secK)}</span></div>
        <div class="nav-vis-toggles">
          <label><input type="checkbox" ${secOn?"checked":""} onchange="togglePairVisibility('${navK}','${secK}',this.checked)"> Show Section &amp; Button</label>
          <label class="${secOn?"":"dis"}"><input type="checkbox" ${navOn?"checked":""} ${secOn?"":"disabled"} onchange="toggleNavBtnOnly('${navK}',this.checked)"> Show in Navbar</label>
        </div>
      </div>`;
    };
    const subRows=MS.map(m=>{
      const k=m[0],secOn=isSecOn(k),navOn=secOn&&(!S.navButtons||S.navButtons[k]!==false);
      return `<div class="nav-vis-row">
        <div><b>${esc(T[k]?T[k][0]:k)}</b> <span style="font-size:11.5px;color:var(--mut)">#${esc(k)}</span></div>
        <div class="nav-vis-toggles">
          <label><input type="checkbox" ${secOn?"checked":""} onchange="togglePairVisibility('${k}','${k}',this.checked)"> Show Sub-Section &amp; Button</label>
          <label class="${secOn?"":"dis"}"><input type="checkbox" ${navOn?"checked":""} ${secOn?"":"disabled"} onchange="toggleNavBtnOnly('${k}',this.checked)"> Show in Sub-Navbar</label>
        </div>
      </div>`;
    }).join("");
    const csList=(S.customSections||[]).map((cs,i)=>{
      const vis=cs.visible!==false,inNav=vis&&cs.showInNav!==false;
      return `<div class="nav-vis-row">
        <div><b>${esc(cs.title)}</b> <span style="font-size:11.5px;color:var(--mut)">Custom Section #${esc(cs.id)}</span></div>
        <div class="nav-vis-toggles">
          <label><input type="checkbox" ${vis?"checked":""} onchange="toggleCustomSec(${i})"> Show Section</label>
          <label class="${vis?"":"dis"}"><input type="checkbox" ${inNav?"checked":""} ${vis?"":"disabled"} onchange="toggleCustomNav(${i})"> Show in Navbar</label>
        </div>
      </div>`;
    }).join("");
    return `<div class="adm-card">
      <h3>Main Navigation Bar &amp; Page Sections
        <span style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="abtn pri" onclick="setAllNavVisibility(true)">✓ Show All</button><button type="button" class="abtn" onclick="setAllNavVisibility(false)">Minimal Mode (Home + Contact)</button></span>
      </h3>
      <p style="font-size:13px;color:var(--mut);margin-bottom:12px">Uncheck <b>Show Section &amp; Button</b> to hide both the section and its navigation bar button together, or uncheck <b>Show in Navbar</b> to hide only the button from the navigation bar.</p>
      <div class="adm-list">${mainRows.map(rowHtml).join("")}
        <div class="nav-vis-row">
          <div><b>Heritage Stats Counter Bar</b> <span style="font-size:11.5px;color:var(--mut)">Summary Strip under Hero</span></div>
          <div class="nav-vis-toggles"><label><input type="checkbox" ${isSecOn("stats")?"checked":""} onchange="toggleSection('stats',this.checked)"> Show Stats Bar</label></div>
        </div>
      </div>
    </div>
    <div class="adm-card"><h3>Digital Museum Sub-Navbar &amp; Sub-Sections (${MS.length})</h3>
      <div class="adm-list">${subRows}</div>
    </div>
    <div class="adm-card"><h3>Custom Sections &amp; Header Toolbar Buttons</h3>
      <div class="adm-list">
        ${csList}
        <div class="nav-vis-row">
          <div><b>Language Switcher Buttons</b> <span style="font-size:11.5px;color:var(--mut)">বাংলা / हिन्दी / English</span></div>
          <div class="nav-vis-toggles"><label><input type="checkbox" ${isSecOn("langSwitcher")?"checked":""} onchange="toggleSection('langSwitcher',this.checked)"> Show Language Buttons</label></div>
        </div>
        <div class="nav-vis-row">
          <div><b>Theme Toggle Button</b> <span style="font-size:11.5px;color:var(--mut)">☀ Light / 🌙 Dark</span></div>
          <div class="nav-vis-toggles"><label><input type="checkbox" ${isSecOn("themeBtn")?"checked":""} onchange="toggleSection('themeBtn',this.checked)"> Show Theme Button</label></div>
        </div>
      </div>
    </div>`;
  }

  if(admTab==="content"){
    const nItem=ed&&ed.type==="news"?S.news[ed.idx]:null;
    return `<div class="adm-card" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px">
      <div><h3 style="margin-bottom:4px">Navigation Bar &amp; Section Visibility</h3><p style="font-size:13px;color:var(--mut)">Show or hide every navbar button, Digital Museum sub-nav button, and section from the dedicated Visibility tab.</p></div>
      <button type="button" class="abtn pri" onclick="setAdmTab('navigation')">🧭 Open Navbar &amp; Sections Control</button>
    </div>
    <div class="adm-card"><h3>${nItem?"Edit News Item":"News &amp; Events"} (${S.news.length})</h3>
      <form id="admAddNewsForm" style="max-width:100%;margin-bottom:14px">
        <div class="adm-row"><input name="t0" required value="${esc(nItem?nItem.t[0]:"")}" placeholder="News / Event Title (EN)"><input name="d" required value="${esc(nItem?nItem.d:"")}" placeholder="Date (e.g. 15 Feb 2027)"></div>
        <div class="adm-row3">
          <div class="fld"><label>Photo / Clipping URL (optional)</label><input name="media" value="${esc(nItem&&nItem.media?nItem.media:"")}" placeholder="assets/ahs/... or uploads/..."></div>
          <div class="fld"><label>Upload Photo / Press Clipping</label><input type="file" id="newsFileIn" accept="image/*,video/*"></div>
          <div class="fld"><label>Photographer / Source Credit</label><input name="photographer" value="${esc(nItem&&nItem.photographer?nItem.photographer:(S.settings.defaultPhotographer||"Alipurduar Heritage Society"))}"></div>
        </div>
        <input name="s0" value="${esc(nItem&&nItem.s?nItem.s[0]:"")}" placeholder="Short summary (EN)">
        <div style="display:flex;gap:8px"><button class="abtn pri">${nItem?"Update News":"Add News Item"}</button>${nItem?`<button type="button" class="abtn" onclick="cancelEdit()">Cancel</button>`:""}</div>
      </form>
      <div class="adm-list">${S.news.map((n,i)=>`<div class="adm-item"><div class="adm-item-info"><b>${esc(n.t[0])}</b> <span style="font-size:12px;color:var(--mut)">(${esc(n.d)}) ${n.media?"🖼️":""}</span></div><div class="adm-item-acts"><button class="abtn" onclick="startEdit('news',${i})">Edit</button><button class="abtn dan" onclick="delNews(${i})">Delete</button></div></div>`).join("")}</div>
    </div>`;
  }

  if(admTab==="backup")return `
    <div class="adm-card"><h3>Database Backups &amp; Exports</h3>
      <p style="font-size:13.5px;color:var(--mut);margin-bottom:14px">Download your complete database backup in JSON or SQL format, or export tables as CSV.</p>
      <div style="display:flex;flex-wrap:wrap;gap:10px">
        <button class="abtn pri" onclick="downloadJsonBackup()">⬇ Download Database JSON (.json)</button>
        <button class="abtn gold" onclick="downloadSqlBackup()">⬇ Download SQL Database Dump (.sql)</button>
        <button class="abtn" onclick="exportCsv('reviews')">⬇ Export Reviews (.csv)</button>
        <button class="abtn" onclick="exportCsv('contacts')">⬇ Export Contacts (.csv)</button>
      </div>
    </div>
    <div class="adm-card"><h3>Restore Database from JSON Backup</h3>
      <p style="font-size:13px;color:var(--mut);margin-bottom:10px">Upload a previously downloaded <code>.json</code> database backup to restore all content, members, blogs, MOUs, notices, and settings.</p>
      <input type="file" id="restoreFileIn" accept=".json,application/json">
    </div>`;
}

async function revAction(id,act){
  const i=S.reviews.findIndex(r=>r.id===id);if(i<0)return;
  if(act==="approve")S.reviews[i].status="approved";
  else if(act==="hide")S.reviews[i].status="hidden";
  else if(act==="feat")S.reviews[i].featured=!S.reviews[i].featured;
  else if(act==="del")S.reviews.splice(i,1);
  await saveState();render();renderAdmin();toast("Reviews updated");
}
async function delContact(i){S.contacts.splice(i,1);await saveState();renderAdmin();toast("Inquiry deleted")}
async function togglePlaceProp(i,prop){S.places[i][prop]=S.places[i][prop]===false?true:false;await saveState();render();renderAdmin();toast("Gallery updated")}
async function delPlace(i){if(confirm("Delete this item?")){S.places.splice(i,1);await saveState();render();renderAdmin();toast("Item deleted")}}
async function setChronoStyle(k){S.settings.chronologyStyle=k;await saveState();render();renderAdmin();toast("Chronology style: "+k)}
async function moveChrono(i,d){const j=i+d;[S.timeline[i],S.timeline[j]]=[S.timeline[j],S.timeline[i]];await saveState();render();renderAdmin()}
async function delChrono(i){S.timeline.splice(i,1);await saveState();render();renderAdmin();toast("Milestone deleted")}
async function toggleSection(k,v){if(!S.sections)S.sections={};S.sections[k]=v;await saveState();render();renderAdmin();toast(k+" "+(v?"shown":"hidden"))}
async function togglePairVisibility(navK,secK,v){
  if(!S.sections)S.sections={};
  if(!S.navButtons)S.navButtons={};
  S.sections[secK]=v;
  S.navButtons[navK]=v;
  await saveState();render();renderAdmin();toast((T[navK]?T[navK][0]:navK)+" & section "+(v?"shown":"hidden"));
}
async function toggleNavBtnOnly(navK,v){
  if(!S.navButtons)S.navButtons={};
  S.navButtons[navK]=v;
  await saveState();render();renderAdmin();toast((T[navK]?T[navK][0]:navK)+" navbar button "+(v?"shown":"hidden"));
}
async function toggleCustomNav(i){
  const cs=(S.customSections||[])[i];if(!cs)return;
  cs.showInNav=cs.showInNav===false?true:false;
  await saveState();render();renderAdmin();toast("Custom navbar link "+(cs.showInNav?"shown":"hidden"));
}
async function setAllNavVisibility(showAll){
  if(!S.sections)S.sections={};
  S.navButtons={};
  const allKeys=["home","hero","stats","about","work","museum","notices","blogs","members","mou","consultation","news","pubs","gallery","reviews","contact","langSwitcher","themeBtn",...MS.map(m=>m[0])];
  if(showAll){
    allKeys.forEach(k=>{S.sections[k]=true;S.navButtons[k]=true});
    (S.customSections||[]).forEach(cs=>{cs.visible=true;cs.showInNav=true});
  }else{
    allKeys.forEach(k=>{S.sections[k]=(k==="home"||k==="hero"||k==="contact"||k==="langSwitcher"||k==="themeBtn");S.navButtons[k]=(k==="home"||k==="contact")});
  }
  await saveState();render();renderAdmin();toast(showAll?"All sections & nav buttons shown":"Minimal mode enabled");
}
async function toggleNoticeAutoScroll(v){S.settings.noticeAutoScroll=v;ntAuto=v;await saveState();render();renderAdmin();toast("Notice auto-scrolling "+(v?"ON":"OFF"))}
async function toggleNoticePin(i){S.notices[i].pinned=!S.notices[i].pinned;await saveState();render();renderAdmin();toast("Notice updated")}
async function delNotice(i){S.notices.splice(i,1);await saveState();render();renderAdmin();toast("Notice deleted")}
async function delNews(i){S.news.splice(i,1);await saveState();render();renderAdmin();toast("News item deleted")}
async function toggleCustomSec(i){S.customSections[i].visible=S.customSections[i].visible===false?true:false;await saveState();render();renderAdmin();toast("Section updated")}
async function delCustomSec(i){S.customSections.splice(i,1);await saveState();render();renderAdmin();toast("Section deleted")}
async function delMember(i){S.members.splice(i,1);await saveState();render();renderAdmin();toast("Member removed")}
async function moveMember(i,d){const j=i+d;[S.members[i],S.members[j]]=[S.members[j],S.members[i]];await saveState();render();renderAdmin()}
async function delAssoc(i){(S.associates||[]).splice(i,1);await saveState();render();renderAdmin();toast("Associate organization removed")}
async function delBlog(i){S.blogs.splice(i,1);await saveState();render();renderAdmin();toast("Blog deleted")}
async function delMou(i){S.mous.splice(i,1);await saveState();render();renderAdmin();toast("MOU deleted")}
async function delPubLink(i){S.pubLinks.splice(i,1);await saveState();render();renderAdmin();toast("Publication link deleted")}
async function delArchive(i){S.articles.splice(i,1);await saveState();render();renderAdmin();toast("Archive entry deleted")}
async function delResearch(i){getResearchItems().splice(i,1);await saveState();render();renderAdmin();toast("Research archive card deleted")}
async function moveCommunity(i,d){const c=getCommunityItems(),j=i+d;[c[i],c[j]]=[c[j],c[i]];await saveState();render();renderAdmin()}
async function delCommunity(i){getCommunityItems().splice(i,1);await saveState();render();renderAdmin();toast("Community deleted")}
async function moveOral(i,d){const o=getOralItems(),j=i+d;[o[i],o[j]]=[o[j],o[i]];await saveState();render();renderAdmin()}
async function delOral(i){getOralItems().splice(i,1);await saveState();render();renderAdmin();toast("Oral history record deleted")}
async function delConsult(i){getConsultations().splice(i,1);await saveState();render();renderAdmin();toast("Consultation service deleted")}
async function moveHero(i,d){const h=getHeroSlides(),j=i+d;[h[i],h[j]]=[h[j],h[i]];await saveState();render();renderAdmin()}
async function delHero(i){getHeroSlides().splice(i,1);await saveState();render();renderAdmin();toast("Hero slide removed")}
async function resetHeroFromGallery(){delete S.heroSlides;getHeroSlides();await saveState();render();renderAdmin();toast("Hero slides synced from Gallery")}
async function resetFactory(){
  if(!confirm("Reset all content, reviews, and settings to factory defaults?"))return;
  try{const res=await api("reset_factory",{});S=res.state;ntAuto=S.settings.noticeAutoScroll!==false;applyTheme(S.settings.theme);render();renderAdmin();toast("Reset to defaults")}
  catch(err){toast(err.message,true)}
}
function downloadJsonBackup(){window.location.href="api.php?action=download_json";toast("Downloading JSON database backup...")}
function downloadSqlBackup(){window.location.href="api.php?action=download_sql";toast("Downloading SQL database dump...")}
function exportCsv(kind){window.location.href=`api.php?action=export_csv&kind=${encodeURIComponent(kind)}`;toast("Exporting CSV...")}

document.addEventListener("click",e=>{const q=s=>e.target.closest(s);let x;
  if(q("#themeBtn")){const curT=S.settings.theme||"auto";S.settings.theme=curT==="dark"?"light":curT==="light"?"auto":"dark";applyTheme(S.settings.theme);if(map)useLayer(base,0);saveState();toast("Theme: "+S.settings.theme)}
  else if(x=q("#lang button")){L=+x.dataset.l;render();const m=document.getElementById("mod");if(m.classList.contains("on"))closeArt()}
  else if(x=q("[data-d]"))go(cur+ +x.dataset.d);
  else if(x=q("[data-g]"))go(+x.dataset.g);
  else if(x=q("[data-pi]"))pick(x.dataset.pi,true);
  else if(x=q("[data-mf]")){mfilter=x.dataset.mf;document.querySelectorAll("[data-mf]").forEach(b=>b.setAttribute("aria-pressed",b===x));applyFilter(true)}
  else if(x=q("[data-mb]"))setBase(x.dataset.mb);
  else if(q("[data-reset]"))resetView();
  else if(q("[data-fs]"))toggleFs();
  else if(x=q("[data-map]")){closeArt();exitFs();document.getElementById("maps").scrollIntoView();pick(x.dataset.map,true)}
  else if(x=q("[data-art]"))openArt(+x.dataset.art,x.dataset.play);
  else if(x=q("[data-gf]")){gf=x.dataset.gf;document.querySelectorAll("[data-gf]").forEach(b=>b.setAttribute("aria-pressed",b===x));document.getElementById("gal").innerHTML=galleryInner()}
  else if(x=q("[data-p]"))openPlace(x.dataset.p);
  else if(x=q("[data-comm]"))openCommunity(+x.dataset.comm);
  else if(x=q("[data-oral]"))openOral(+x.dataset.oral);
  else if(x=q("[data-oral-speak]"))speakOral(+x.dataset.oralSpeak);
  else if(x=q("[data-news]"))openNews(+x.dataset.news);
  else if(q("[data-pp]"))toggleSpeak();
  else if(q("[data-st]"))stopSpeak();
  else if(q("[data-bull]"))speak(S.articles.map((_,i)=>i));
  else if(x=q("[data-f]")){fs=Math.max(14,Math.min(28,fs+2*x.dataset.f));document.getElementById("art").style.setProperty("--fs",fs+"px")}
  else if(q("[data-x]")||e.target.id=="mod")closeArt();
  else if(q("#toggleRevForm")){const b=document.getElementById("revFormBox");b.style.display=b.style.display==="none"?"block":"none"}
  else if(x=q("[data-star]")){revRating=+x.dataset.star;document.querySelectorAll("[data-star]").forEach(b=>b.classList.toggle("on",+b.dataset.star<=revRating))}
  else if(q("#startSlideshow"))openSlideshow(0);
  else if(q("#ssPlayBtn"))toggleSlideshowPlay();
  else if(q("#ssPrevBtn"))stepSlideshow(-1);
  else if(q("#ssNextBtn"))stepSlideshow(1);
  else if(q("#ssCloseBtn"))closeSlideshow();
  else if(x=q(".rm-btn")){
    const p=x.closest("p.rm-ready");if(!p)return;
    const open=x.getAttribute("aria-expanded")!=="true";
    x.setAttribute("aria-expanded",open?"true":"false");
    const span=p.querySelector(".rm-txt");
    if(span)span.textContent=(open?p.dataset.rmFull:p.dataset.rmShort)+" ";
    x.textContent=open?t("showLess"):t("readMore");
  }
});

// ---------- 1-Tap Automated Slideshow ----------
let ssList=[],ssIdx=0,ssPlaying=true,ssDelay=4000,ssTimer=null;
function openSlideshow(startIdx=0){
  ssList=galleryFiltered();
  if(!ssList.length){toast("No images in current filter",true);return}
  ssIdx=Math.max(0,Math.min(startIdx,ssList.length-1));
  ssPlaying=true;
  document.getElementById("ssOv").classList.add("on");
  document.body.style.overflow="hidden";
  renderSlideshow();
}
function closeSlideshow(){
  clearTimeout(ssTimer);ssTimer=null;
  document.getElementById("ssOv").classList.remove("on");
  document.body.style.overflow="";
}
function toggleSlideshowPlay(){ssPlaying=!ssPlaying;renderSlideshow()}
function stepSlideshow(dir){ssIdx=(ssIdx+dir+ssList.length)%ssList.length;renderSlideshow()}
function renderSlideshow(){
  clearTimeout(ssTimer);
  const ov=document.getElementById("ssOv"),p=ssList[ssIdx];if(!p)return;
  ov.style.setProperty("--ssd",(ssDelay/1000)+"s");
  ov.innerHTML=`<div class="ss-prog${ssPlaying?" run":""}"><i></i></div>
    <div class="ss-top">
      <div class="ss-cnt"><b>${String(ssIdx+1).padStart(2,"0")}</b> / ${String(ssList.length).padStart(2,"0")}</div>
      <div class="ss-ctrls">
        <button class="ss-btn" id="ssPlayBtn">${ssPlaying?"⏸ Pause":"▶ Play"}</button>
        <button class="ss-btn" id="ssCloseBtn">✕ ${t("close")}</button>
      </div>
    </div>
    <div class="ss-stage wm-wrap">
      <button class="ss-nav prev" id="ssPrevBtn" aria-label="Previous">‹</button>
      ${isVid(psrc(p,1600))||p.mediaType==="video"?`<video src="${esc(psrc(p,1600))}" controls autoplay playsinline controlsList="nodownload" oncontextmenu="return false"></video>`:`<img src="${psrc(p,1600)}" alt="${esc(palt(p))}" onload="this.classList.add('l')" draggable="false" oncontextmenu="return false">`}
      ${wmOverlay(getPhotog(p))}
      <button class="ss-nav next" id="ssNextBtn" aria-label="Next">›</button>
    </div>
    <div class="ss-cap">
      <span class="chipa">${AR[p.z]?AR[p.z][L]:""} · ${GC[p.c]?GC[p.c][L]:""}</span>
      <h3>${esc(p.n[L]||p.n[0])}</h3>
      <p>${esc(p.i[L]||p.i[0])}</p>
    </div>`;
  if(ssPlaying)ssTimer=setTimeout(()=>stepSlideshow(1),ssDelay);
}

document.addEventListener("input",e=>{
  if(e.target.id==="galSearch"){gSearch=e.target.value;const g=document.getElementById("gal");if(g)g.innerHTML=galleryInner()}
});

document.addEventListener("change",e=>{
  if(e.target.id==="restoreFileIn"&&e.target.files[0]){
    const rd=new FileReader();
    rd.onload=async ev=>{
      try{const d=JSON.parse(ev.target.result);const res=await api("restore_backup",d);S=res.state;ntAuto=S.settings.noticeAutoScroll!==false;applyTheme(S.settings.theme);render();renderAdmin();toast("Backup restored successfully")}
      catch(err){toast(err.message||"Invalid backup JSON file",true)}
    };
    rd.readAsText(e.target.files[0]);
  }
});

document.addEventListener("submit",async e=>{
  e.preventDefault();
  const f=e.target;
  try{
    if(f.id==="cf"){
      await api("submit_contact",{name:f.cname.value.trim(),email:f.cemail.value.trim(),msg:f.cmsg.value.trim()});
      document.getElementById("ok").textContent=t("sent");f.reset();toast("Message sent");
    }else if(f.id==="revForm"){
      await api("submit_review",{name:f.rname.value.trim(),role:f.rrole.value.trim()||"Visitor",rating:revRating,text:f.rtext.value.trim()});
      document.getElementById("revOk").textContent=t("revThanks");f.reset();toast("Review submitted for approval");
    }else if(f.id==="admLoginForm"){
      const res=await api("login",{password:document.getElementById("admPassIn").value});
      S=res.state;ntAuto=S.settings.noticeAutoScroll!==false;admAuthed=true;startAdmTimers(res.session);render();renderAdmin();
    }else if(f.id==="admSettingsForm"){
      S.settings.brandTitle=f.brandTitle.value;
      S.settings.footerMotto=f.footerMotto.value;
      S.settings.tag=[f.tag0.value,f.tag1.value,f.tag2.value];
      S.settings.about=[f.about0.value,f.about1.value,f.about2.value];
      S.settings.contactEmail=f.contactEmail.value;
      S.settings.contactPhone=f.contactPhone.value;
      S.settings.contactAddress=f.contactAddress.value;
      S.settings.theme=f.theme.value;
      S.settings.defaultPhotographer=f.defaultPhotographer.value.trim()||"Alipurduar Heritage Society";
      S.settings.watermarkEnabled=f.watermarkEnabled.checked;
      S.settings.whatsappNumber=f.whatsappNumber.value.replace(/\D/g,"");
      S.settings.socialFacebook=f.socialFacebook.value.trim();
      S.settings.socialInstagram=f.socialInstagram.value.trim();
      S.settings.socialYoutube=f.socialYoutube.value.trim();
      S.settings.socialTwitter=f.socialTwitter.value.trim();
      await saveState();applyTheme(S.settings.theme);render();renderAdmin();toast("Settings saved");
    }else if(f.id==="admPassForm"){
      if(f.newPass.value!==f.confPass.value){toast("New passwords do not match",true);return}
      await api("update_password",{curPass:f.curPass.value,newPass:f.newPass.value.trim()});
      f.reset();toast("Admin password updated");
    }else if(f.id==="admSectionForm"){
      if(!S.customSections)S.customSections=[];
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("secFileIn",pg,true);
      const item=editTarget&&editTarget.type==="section"?S.customSections[editTarget.idx]:null;
      const obj={id:item?item.id:"cs"+Date.now(),title:f.title.value.trim(),lead:f.lead.value.trim(),body:f.body.value.trim(),media:up?up.url:f.media.value.trim(),mediaType:up?up.mediaType:(isVid(f.media.value)?"video":"image"),photographer:pg,showInNav:f.showInNav.checked,visible:item?item.visible!==false:true};
      if(item)S.customSections[editTarget.idx]=obj;else S.customSections.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Custom section saved");
    }else if(f.id==="admMemberForm"){
      if(!S.members)S.members=[];
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("memFileIn",pg,true);
      const item=editTarget&&editTarget.type==="member"?S.members[editTarget.idx]:null;
      const obj={id:item?item.id:"m"+Date.now(),name:f.name.value.trim(),designation:f.designation.value.trim(),group:f.group.value,tenure:f.tenure.value.trim(),bio:f.bio.value.trim(),photo:up?up.url:f.photo.value.trim(),photographer:pg};
      if(item)S.members[editTarget.idx]=obj;else S.members.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Member saved");
    }else if(f.id==="admAssocForm"){
      if(!S.associates)S.associates=[];
      const up=await uploadAdminMedia("assocFileIn",S.settings.defaultPhotographer,false);
      const item=editTarget&&editTarget.type==="assoc"?S.associates[editTarget.idx]:null;
      const obj={id:item?item.id:"a"+Date.now(),name:f.name.value.trim(),type:f.type.value.trim(),url:f.url.value.trim(),logo:up?up.url:f.logo.value.trim(),note:f.note.value.trim()};
      if(item)S.associates[editTarget.idx]=obj;else S.associates.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Associate organization saved");
    }else if(f.id==="admBlogForm"){
      if(!S.blogs)S.blogs=[];
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("blogFileIn",pg,true);
      const item=editTarget&&editTarget.type==="blog"?S.blogs[editTarget.idx]:null;
      const ps=f.content.value.trim().split(/\n\s*\n/).filter(Boolean);
      const obj={id:item?item.id:"b"+Date.now(),title:f.title.value.trim(),author:f.author.value.trim(),category:f.category.value.trim(),date:f.date.value.trim(),media:up?up.url:f.media.value.trim(),mediaType:up?up.mediaType:(isVid(f.media.value)?"video":"image"),photographer:pg,content:ps};
      if(item)S.blogs[editTarget.idx]=obj;else S.blogs.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Blog saved");
    }else if(f.id==="admMouForm"){
      if(!S.mous)S.mous=[];
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("mouFileIn",pg,true);
      const item=editTarget&&editTarget.type==="mou"?S.mous[editTarget.idx]:null;
      const obj={id:item?item.id:"mou"+Date.now(),title:f.title.value.trim(),partner:f.partner.value.trim(),date:f.date.value.trim(),status:f.status.value.trim(),summary:f.summary.value.trim(),media:up?up.url:f.media.value.trim(),mediaType:up?up.mediaType:"image",photographer:pg};
      if(item)S.mous[editTarget.idx]=obj;else S.mous.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("MOU saved");
    }else if(f.id==="admConsultForm"){
      const list=getConsultations();
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const upMedia=await uploadAdminMedia("conMediaIn",pg,true);
      const upPdf=await uploadAdminMedia("conPdfIn","",false);
      const item=editTarget&&editTarget.type==="consultation"?list[editTarget.idx]:null;
      const mediaVal=upMedia?upMedia.url:f.media.value.trim();
      const pdfVal=upPdf?upPdf.url:f.pdf.value.trim();
      const obj={id:item?item.id:"con"+Date.now(),title:f.title.value.trim(),category:f.category.value.trim()||"Consultation",ctaLabel:f.ctaLabel.value.trim()||"Request Consultation",description:f.description.value.trim(),media:mediaVal,mediaType:upMedia?upMedia.mediaType:(isVid(mediaVal)?"video":"image"),photographer:pg,pdf:pdfVal};
      if(item)list[editTarget.idx]=obj;else list.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Consultation service saved");
    }else if(f.id==="admPubLinkForm"){
      if(!S.pubLinks)S.pubLinks=[];
      const item=editTarget&&editTarget.type==="publink"?S.pubLinks[editTarget.idx]:null;
      const obj={id:item?item.id:"pl"+Date.now(),title:f.title.value.trim(),source:f.source.value.trim(),url:f.url.value.trim(),summary:f.summary.value.trim()};
      if(item)S.pubLinks[editTarget.idx]=obj;else S.pubLinks.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Publication link saved");
    }else if(f.id==="admArchiveForm"){
      if(!S.articles)S.articles=[];
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const upMedia=await uploadAdminMedia("archMediaIn",pg,true);
      const upPdf=await uploadAdminMedia("archPdfIn","",false);
      const item=editTarget&&editTarget.type==="archive"?S.articles[editTarget.idx]:null;
      const mediaVal=upMedia?upMedia.url:f.media.value.trim();
      const pdfVal=upPdf?upPdf.url:f.pdf.value.trim();
      const splitP=v=>v.split(/\n\s*\n/).map(x=>x.trim()).filter(Boolean);
      const p0=splitP(f.p0.value);
      const p1=splitP(f.p1.value);
      const p2=splitP(f.p2.value);
      const t0=f.t0.value.trim();
      const obj={t:[t0,f.t1.value.trim()||t0,f.t2.value.trim()||t0],p:[p0,p1.length?p1:p0,p2.length?p2:p0],media:mediaVal,mediaType:upMedia?upMedia.mediaType:(isVid(mediaVal)?"video":"image"),photographer:pg,pdf:pdfVal};
      if(item)S.articles[editTarget.idx]=obj;else S.articles.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Archive entry saved");
    }else if(f.id==="admResearchForm"){
      const list=getResearchItems();
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const upMedia=await uploadAdminMedia("resMediaIn",pg,true);
      const upPdf=await uploadAdminMedia("resPdfIn","",false);
      const item=editTarget&&editTarget.type==="research"?list[editTarget.idx]:null;
      const mediaVal=upMedia?upMedia.url:f.media.value.trim();
      const pdfVal=upPdf?upPdf.url:f.pdf.value.trim();
      const t0=f.t0.value.trim();
      const d0=f.d0.value.trim();
      const obj={id:item?item.id:"res"+Date.now(),t:[t0,f.t1.value.trim()||t0,f.t2.value.trim()||t0],desc:[d0,item&&item.desc&&item.desc[1]?item.desc[1]:d0,item&&item.desc&&item.desc[2]?item.desc[2]:d0],media:mediaVal,mediaType:upMedia?upMedia.mediaType:(isVid(mediaVal)?"video":"image"),photographer:pg,pdf:pdfVal};
      if(item)list[editTarget.idx]=obj;else list.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Research archive card saved");
    }else if(f.id==="admCommLeadForm"){
      const c0=f.cl0.value.trim();
      S.settings.commLead=[c0,f.cl1.value.trim()||c0,f.cl2.value.trim()||c0];
      await saveState();render();renderAdmin();toast("Communities intro text updated");
    }else if(f.id==="admCommunityForm"){
      const list=getCommunityItems();
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const upMedia=await uploadAdminMedia("commMediaIn",pg,true);
      const upPdf=await uploadAdminMedia("commPdfIn","",false);
      const item=editTarget&&editTarget.type==="community"?list[editTarget.idx]:null;
      const mediaVal=upMedia?upMedia.url:f.media.value.trim();
      const pdfVal=upPdf?upPdf.url:f.pdf.value.trim();
      const t0=f.t0.value.trim(),d0=f.d0.value.trim();
      const obj={id:item?item.id:"comm"+Date.now(),t:[t0,f.t1.value.trim()||t0,f.t2.value.trim()||t0],desc:[d0,f.d1.value.trim()||(item&&item.desc&&item.desc[1])||d0,f.d2.value.trim()||(item&&item.desc&&item.desc[2])||d0],media:mediaVal,mediaType:upMedia?upMedia.mediaType:(isVid(mediaVal)?"video":(isAud(mediaVal)?"audio":"image")),photographer:pg,placeId:f.placeId.value,pdf:pdfVal};
      if(item)list[editTarget.idx]=obj;else list.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Community saved");
    }else if(f.id==="admOralLeadForm"){
      const o0=f.ol0.value.trim();
      S.settings.oralLead=[o0,f.ol1.value.trim()||o0,f.ol2.value.trim()||o0];
      await saveState();render();renderAdmin();toast("Oral History intro text updated");
    }else if(f.id==="admOralForm"){
      const list=getOralItems();
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const upMedia=await uploadAdminMedia("oralMediaIn",pg,true);
      const upAudio=await uploadAdminMedia("oralAudioIn","",false);
      const upPdf=await uploadAdminMedia("oralPdfIn","",false);
      const item=editTarget&&editTarget.type==="oral"?list[editTarget.idx]:null;
      const mediaVal=upMedia?upMedia.url:f.media.value.trim();
      const audioVal=upAudio?upAudio.url:f.audio.value.trim();
      const pdfVal=upPdf?upPdf.url:f.pdf.value.trim();
      const t0=f.t0.value.trim(),d0=f.d0.value.trim();
      const obj={id:item?item.id:"oral"+Date.now(),t:[t0,f.t1.value.trim()||t0,f.t2.value.trim()||t0],narrator:f.narrator.value.trim(),place:f.place.value.trim(),year:f.year.value.trim(),desc:[d0,f.d1.value.trim()||(item&&item.desc&&item.desc[1])||d0,f.d2.value.trim()||(item&&item.desc&&item.desc[2])||d0],media:mediaVal,mediaType:upMedia?upMedia.mediaType:(isVid(mediaVal)?"video":(isAud(mediaVal)?"audio":"image")),audio:audioVal,pdf:pdfVal,photographer:pg};
      if(item)list[editTarget.idx]=obj;else list.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Oral history record saved");
    }else if(f.id==="admHeroForm"){
      const list=getHeroSlides();
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("heroFileIn",pg,true);
      const item=editTarget&&editTarget.type==="hero"?list[editTarget.idx]:null;
      const imgVal=up?up.url:f.url.value.trim();
      if(!imgVal){toast("Please provide a picture URL or upload an image",true);return;}
      const isUrl=/^https?:|^uploads\/|^assets\//i.test(imgVal);
      const n0=f.n0.value.trim();
      const i0=f.i0.value.trim();
      const obj={id:item?item.id:"hero"+Date.now(),f:isUrl?null:imgVal,url:isUrl?imgVal:null,z:item?item.z:"al",badge:f.badge.value.trim(),photographer:pg,ctaLabel:f.ctaLabel.value.trim(),ctaUrl:f.ctaUrl.value.trim(),n:[n0,f.n1.value.trim()||(item&&item.n[1])||n0,f.n2.value.trim()||(item&&item.n[2])||n0],i:[i0,(item&&item.i[1])||i0,(item&&item.i[2])||i0]};
      if(item)list[editTarget.idx]=obj;else list.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Hero slide saved");
    }else if(f.id==="admAddRevForm"){
      S.reviews.unshift({id:"r"+Date.now(),name:f.name.value.trim(),role:f.role.value.trim()||"Guest",rating:+f.rating.value,status:"approved",featured:false,date:new Date().toISOString().slice(0,10),text:f.text.value.trim()});
      await saveState();render();renderAdmin();toast("Review added");
    }else if(f.id==="admAddGalForm"){
      const pg=f.photographer.value.trim()||S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("galFileIn",pg,true);
      let imgVal=up?up.url:f.url.value.trim();
      const isUrl=/^https?:|^uploads\/|^assets\//i.test(imgVal);
      const item=editTarget&&editTarget.type==="place"?S.places[editTarget.idx]:null;
      const obj={id:item?item.id:"p"+Date.now(),f:isUrl?null:(imgVal||null),url:isUrl?imgVal:null,mediaType:up?up.mediaType:(isVid(imgVal)?"video":"image"),photographer:pg,z:f.z.value,c:f.c.value,s:item?item.s:0,ll:item?item.ll:null,hero:f.hero.checked,gal:item?item.gal!==false:true,n:[f.n0.value.trim(),f.n1.value.trim()||f.n0.value.trim(),f.n2.value.trim()||f.n0.value.trim()],i:[f.i0.value.trim(),f.i0.value.trim(),f.i0.value.trim()]};
      if(item)S.places[editTarget.idx]=obj;else S.places.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Gallery item saved");
    }else if(f.id==="admAddChronoForm"){
      const item=editTarget&&editTarget.type==="chrono"?S.timeline[editTarget.idx]:null;
      const obj={year:f.year.value.trim(),era:f.era.value.trim(),t:[f.t0.value.trim(),f.t0.value.trim(),f.t0.value.trim()],d:[f.d0.value.trim(),f.d0.value.trim(),f.d0.value.trim()]};
      if(item)S.timeline[editTarget.idx]=obj;else S.timeline.push(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Milestone saved");
    }else if(f.id==="admAddNoticeForm"){
      if(!S.notices)S.notices=[];
      const up=await uploadAdminMedia("noticeFileIn","",false);
      const item=editTarget&&editTarget.type==="notice"?S.notices[editTarget.idx]:null;
      const pdfUrl=up?up.url:f.pdf.value.trim();
      const obj={id:item?item.id:"n"+Date.now(),date:f.date.value.trim(),category:f.category.value,pinned:f.pinned.checked,pdf:pdfUrl,media:"",mediaType:pdfUrl?"doc":"",t:[f.t0.value.trim(),f.t0.value.trim(),f.t0.value.trim()],b:[f.b0.value.trim(),f.b0.value.trim(),f.b0.value.trim()]};
      if(item)S.notices[editTarget.idx]=obj;else S.notices.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("Notice saved");
    }else if(f.id==="admAddNewsForm"){
      const pg=f.photographer?f.photographer.value.trim()||S.settings.defaultPhotographer:S.settings.defaultPhotographer;
      const up=await uploadAdminMedia("newsFileIn",pg,true);
      const item=editTarget&&editTarget.type==="news"?S.news[editTarget.idx]:null;
      const mediaVal=up?up.url:(f.media?f.media.value.trim():"");
      const t0=f.t0.value.trim(),s0=f.s0.value.trim();
      const obj={t:[t0,(item&&item.t&&item.t[1])||t0,(item&&item.t&&item.t[2])||t0],d:f.d.value.trim(),media:mediaVal,mediaType:up?up.mediaType:(isVid(mediaVal)?"video":"image"),photographer:pg,s:[s0,(item&&item.s&&item.s[1])||s0,(item&&item.s&&item.s[2])||s0]};
      if(item)S.news[editTarget.idx]=obj;else S.news.unshift(obj);
      editTarget=null;await saveState();render();renderAdmin();toast("News saved");
    }
  }catch(err){
    if(f.id==="admLoginForm")document.getElementById("admErr").textContent=err.message;
    else toast(err.message||"Action failed",true);
  }
});

document.addEventListener("keydown",e=>{
  if(document.getElementById("ssOv").classList.contains("on")){
    if(e.key=="Escape")closeSlideshow();
    else if(e.key=="ArrowRight")stepSlideshow(1);
    else if(e.key=="ArrowLeft")stepSlideshow(-1);
    else if(e.key==" "){e.preventDefault();toggleSlideshowPlay()}
    return;
  }
  if(e.key=="Escape"){closeArt();exitFs();closeAdmin()}
  if(e.ctrlKey&&e.shiftKey&&(e.key==="A"||e.key==="a")){e.preventDefault();openAdmin()}
});

let io,mio;
function spy(){
  if(io)io.disconnect();if(mio)mio.disconnect();
  const sub=document.getElementById("sub");
  const visMS=MS.filter(m=>isSecOn(m[0]));
  io=new IntersectionObserver(es=>es.forEach(en=>{if(en.isIntersecting)document.querySelectorAll("#sub a").forEach(a=>{const on=a.dataset.s===en.target.id;a.classList.toggle("on",on);if(on&&sub)sub.scrollTo({left:Math.max(0,a.offsetLeft-sub.clientWidth/2+a.offsetWidth/2),behavior:"smooth"})})}),{rootMargin:"-45% 0px -50% 0px"});
  visMS.forEach(m=>{const el=document.getElementById(m[0]);if(el)io.observe(el)});
  mio=new IntersectionObserver(es=>es.forEach(en=>{if(en.isIntersecting){const id=MS.some(m=>m[0]==en.target.id)?"museum":en.target.id;document.querySelectorAll("#mnav a").forEach(a=>a.classList.toggle("on",a.dataset.m===id))}}),{rootMargin:"-45% 0px -50% 0px"});
  ["home","about","work","museum","photos","docs","sites","oral","comm","pers","maps","research","notices","blogs","members","mou","consultation","news","pubs","gallery","reviews","contact",...(S.customSections||[]).map(cs=>cs.id)].forEach(i=>{const n=document.getElementById(i);if(n)mio.observe(n)});
}
document.addEventListener("click",e=>{const m=document.getElementById("mnav");if(e.target.closest("#menu")){const o=m.classList.toggle("open");document.getElementById("menu").setAttribute("aria-expanded",o)}else if(e.target.closest("#mnav a"))m.classList.remove("open")});
let tx0=null,ssx0=null;
document.addEventListener("touchstart",e=>{tx0=e.target.closest(".hero")?e.touches[0].clientX:null;ssx0=e.target.closest("#ssOv")?e.touches[0].clientX:null},{passive:true});
document.addEventListener("touchend",e=>{
  if(tx0!==null){const d=e.changedTouches[0].clientX-tx0;if(Math.abs(d)>50)go(cur+(d<0?1:-1));tx0=null}
  if(ssx0!==null){const d=e.changedTouches[0].clientX-ssx0;if(Math.abs(d)>50)stepSlideshow(d<0?1:-1);ssx0=null}
},{passive:true});

render();go(0);

if(location.hash==="#admin")openAdmin();
</script>
</body>
</html>