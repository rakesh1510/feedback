<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?= htmlspecialchars($appName) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial,sans-serif;margin:0;background:#f5f7fb;color:#222}
.container{max-width:1100px;margin:0 auto;padding:24px}
.nav{background:#111827;color:#fff;padding:14px 24px}
.nav a{color:#fff;margin-right:16px;text-decoration:none}
.card{background:#fff;border-radius:12px;padding:20px;margin:16px 0;box-shadow:0 2px 10px rgba(0,0,0,.06)}
.btn{display:inline-block;background:#2563eb;color:#fff;padding:10px 14px;text-decoration:none;border-radius:8px;border:none;cursor:pointer}
.btn.secondary{background:#374151}
.btn.danger{background:#b91c1c}
input,select,textarea{width:100%;padding:10px;margin-top:6px;margin-bottom:14px;border:1px solid #d1d5db;border-radius:8px;box-sizing:border-box}
label{font-weight:700}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
.metric{font-size:28px;font-weight:700}
.flash-success{background:#dcfce7;color:#166534;padding:12px;border-radius:8px;margin-bottom:16px}
.flash-error{background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:16px}
table{width:100%;border-collapse:collapse}
td,th{padding:10px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:top}
.muted{color:#6b7280}.hero h1{margin-top:0;font-size:40px}.small{font-size:14px}
code.inline{background:#eef2ff;padding:2px 5px;border-radius:6px}
.badge{display:inline-block;padding:3px 8px;border-radius:999px;background:#eef2ff;color:#1d4ed8;font-size:12px}
.chart-wrap{height:280px}
pre.code{background:#0f172a;color:#e5e7eb;padding:16px;border-radius:10px;overflow:auto}
</style>
</head>
<body>
<div class="nav">
    <a href="/">Home</a>
    <?php if (!empty($_SESSION['user'])): ?>
        <a href="/dashboard">Dashboard</a>
        <?php if (in_array($_SESSION['user']['role'] ?? 'viewer', ['owner','admin','editor'], true)): ?><a href="/forms/create">Create Form</a><?php endif; ?>
        <?php if (in_array($_SESSION['user']['role'] ?? 'viewer', ['owner','admin'], true)): ?><a href="/staff">Staff</a><?php endif; ?>
        <a href="/logout">Logout</a>
    <?php else: ?>
        <a href="/signup">Signup</a>
        <a href="/login">Login</a>
    <?php endif; ?>
</div>
<div class="container">
    <?php if (!empty($flash)): ?><div class="flash-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div><?php endif; ?>
