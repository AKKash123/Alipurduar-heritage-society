<?php
$code = (int)($_GET['code'] ?? http_response_code() ?: 404);
if (!in_array($code, [403, 404, 500, 503], true)) {
    $code = 404;
}
http_response_code($code);
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/error.php')), '/');
$assetBase = $scriptDir === '/' ? '' : $scriptDir;
$homeUrl = preg_replace('#/public$#', '', $assetBase) . '/';
$messages = [
    403 => [
        'title' => 'Access Denied',
        'desc'  => 'You do not have permission to access this protected directory or file.',
    ],
    404 => [
        'title' => 'Page Not Found',
        'desc'  => 'The heritage record or page you requested could not be found. It may have been moved or archived.',
    ],
    500 => [
        'title' => 'Internal Server Error',
        'desc'  => 'Something went wrong on our server while loading the archive. Please try again in a moment.',
    ],
    503 => [
        'title' => 'Service Temporarily Unavailable',
        'desc'  => 'The Digital Museum is undergoing brief maintenance. Please check back shortly.',
    ],
];
$info = $messages[$code];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $code ?> – <?= htmlspecialchars($info['title']) ?> | Alipurduar Heritage Society</title>
<link rel="icon" type="image/jpeg" href="<?= htmlspecialchars($assetBase) ?>/assets/logo.jpg">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Noto+Sans+Display:wght@700&display=swap" rel="stylesheet">
<style>
  :root{--g:#144336;--g2:#0d2d24;--gold:#e5a73b;--bg:#f7f4ed;--card:#fff;--ink:#1b2622;--mut:#5e6d66;--line:#e5ded4}
  @media(prefers-color-scheme:dark){:root{--bg:#101a16;--card:#18251f;--ink:#e8efeb;--mut:#9db2a8;--line:#2a3b33}}
  *{box-sizing:border-box;margin:0;padding:0}
  body{min-height:100dvh;display:grid;place-items:center;padding:20px;background:var(--bg);color:var(--ink);font:400 15px/1.6 'Noto Sans',system-ui,-apple-system,sans-serif}
  .box{max-width:480px;width:100%;background:var(--card);border:1px solid var(--line);border-top:5px solid var(--gold);border-radius:16px;padding:34px 28px;text-align:center;box-shadow:0 16px 40px rgba(0,0,0,.12)}
  .logo{width:76px;height:76px;border-radius:50%;object-fit:cover;border:2px solid var(--gold);margin:0 auto 14px;display:block;background:#fff}
  .code{font:700 54px/1 'Noto Sans Display','Noto Sans',system-ui,sans-serif;color:var(--g);margin-bottom:8px}
  @media(prefers-color-scheme:dark){.code{color:var(--gold)}}
  h1{font:700 22px/1.3 'Noto Sans Display','Noto Sans',system-ui,sans-serif;margin-bottom:10px}
  p{color:var(--mut);font-size:14.5px;margin-bottom:22px}
  .btn{display:inline-block;background:var(--g);color:#fff;text-decoration:none;padding:11px 24px;border-radius:24px;font-weight:600;font-size:14px;transition:.2s}
  .btn:hover{background:var(--g2)}
</style>
</head>
<body>
  <main class="box">
    <img src="<?= htmlspecialchars($assetBase) ?>/assets/logo.jpg" alt="Alipurduar Heritage Society Logo" class="logo">
    <div class="code"><?= $code ?></div>
    <h1><?= htmlspecialchars($info['title']) ?></h1>
    <p><?= htmlspecialchars($info['desc']) ?></p>
    <a class="btn" href="<?= htmlspecialchars($homeUrl) ?>">← Return to Digital Museum</a>
  </main>
</body>
</html>
