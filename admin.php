<?php
session_start();

// Password tidak disimpan di repo. Buat file admin.local.php (sudah di .gitignore) berisi:
//   <?php return 'password-kamu';
// Atau set environment variable ADMIN_PASSWORD. Tanpa keduanya, login admin dimatikan.
$localConfig = __DIR__ . '/admin.local.php';
$adminPassword = is_file($localConfig) ? (string) require $localConfig : (string) getenv('ADMIN_PASSWORD');
define('ADMIN_PASSWORD', $adminPassword);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }
    if (isset($_POST['password'])) {
        if (ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, (string) $_POST['password'])) {
            $_SESSION['admin'] = true;
        } else {
            $loginError = 'Wrong password.';
        }
    }
}

$authed = !empty($_SESSION['admin']);

$contacts    = [];
$subscribers = [];
if ($authed) {
    require_once __DIR__ . '/api/db.php';
    $db          = getDB();
    $contacts    = $db->query('SELECT * FROM contacts ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    $subscribers = $db->query('SELECT * FROM subscribers ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Admin — Aldin Izyan Noor</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#0b0b0e] text-gray-100 p-8" style="font-family: ui-monospace, 'SF Mono', monospace;">

<?php if (!$authed): ?>

<div class="max-w-sm mx-auto mt-32">
  <div class="text-[11px] uppercase tracking-[0.3em] text-gray-600 mb-8">Aldin Izyan Noor / admin</div>
  <?php if (isset($loginError)): ?>
    <p class="text-red-400 text-sm mb-4"><?= htmlspecialchars($loginError) ?></p>
  <?php endif; ?>
  <form method="POST" class="space-y-3">
    <input name="password" type="password" placeholder="Password" autofocus
           class="w-full bg-gray-900 border border-gray-800 rounded-xl px-4 py-3 text-sm text-white placeholder-gray-600 outline-none focus:border-gray-600 transition-colors" />
    <button type="submit"
            class="w-full bg-white text-[#0b0b0e] text-sm font-semibold py-3 rounded-xl hover:bg-gray-100 transition-colors">
      Login
    </button>
  </form>
</div>

<?php else: ?>

<div class="max-w-4xl mx-auto">
  <div class="flex items-center justify-between mb-12">
    <div>
      <div class="text-[11px] uppercase tracking-[0.3em] text-gray-600 mb-1">Aldin Izyan Noor / admin</div>
      <h1 class="text-xl font-semibold text-white">Portfolio dashboard</h1>
    </div>
    <form method="POST">
      <button name="logout" value="1"
              class="text-xs text-gray-600 hover:text-white transition-colors px-4 py-2 border border-gray-800 rounded-lg">
        Logout
      </button>
    </form>
  </div>

  <!-- Stats row -->
  <div class="grid grid-cols-2 gap-4 mb-10">
    <div class="bg-gray-900 rounded-2xl p-6 border border-gray-800">
      <div class="text-3xl font-bold text-white mb-1"><?= count($subscribers) ?></div>
      <div class="text-xs uppercase tracking-widest text-gray-500">Subscribers</div>
    </div>
    <div class="bg-gray-900 rounded-2xl p-6 border border-gray-800">
      <div class="text-3xl font-bold text-white mb-1"><?= count($contacts) ?></div>
      <div class="text-xs uppercase tracking-widest text-gray-500">Messages</div>
    </div>
  </div>

  <!-- Subscribers -->
  <section class="mb-10">
    <h2 class="text-xs uppercase tracking-widest text-gray-500 mb-4">Subscribers</h2>
    <div class="bg-gray-900 rounded-2xl border border-gray-800 overflow-hidden">
      <?php if (empty($subscribers)): ?>
        <p class="px-6 py-5 text-gray-600 text-sm">No subscribers yet.</p>
      <?php else: ?>
        <?php foreach ($subscribers as $s): ?>
          <div class="flex items-center justify-between px-6 py-3.5 border-b border-gray-800 last:border-0">
            <span class="text-sm text-gray-200"><?= htmlspecialchars($s['email']) ?></span>
            <span class="text-xs text-gray-600"><?= htmlspecialchars($s['created_at']) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>

  <!-- Contact messages -->
  <section>
    <h2 class="text-xs uppercase tracking-widest text-gray-500 mb-4">Messages</h2>
    <?php if (empty($contacts)): ?>
      <p class="text-gray-600 text-sm">No messages yet.</p>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($contacts as $c): ?>
          <div class="bg-gray-900 rounded-2xl p-6 border border-gray-800">
            <div class="flex items-start justify-between gap-4 mb-3">
              <div>
                <span class="font-semibold text-white text-sm"><?= htmlspecialchars($c['name']) ?></span>
                <span class="text-gray-500 text-xs ml-2">&lt;<?= htmlspecialchars($c['email']) ?>&gt;</span>
              </div>
              <span class="text-xs text-gray-600 shrink-0"><?= htmlspecialchars($c['created_at']) ?></span>
            </div>
            <p class="text-gray-400 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($c['message'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<?php endif; ?>
</body>
</html>
