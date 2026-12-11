<?php
require_once __DIR__ . '/api/config_loader.php';
require_once __DIR__ . '/api/helpers.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

$result = null;
$error = null;
$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($submitted) {
    $configuredToken = (string) cfg('SUPER_ADMIN_BOOTSTRAP_TOKEN', '');
    $providedToken = is_string($_POST['bootstrap_token'] ?? null) ? $_POST['bootstrap_token'] : '';
    if ($configuredToken === '' || $providedToken === '' || !hash_equals($configuredToken, $providedToken)) {
        http_response_code(403);
        $error = 'The installation token is missing or invalid.';
    } else {
        require_once __DIR__ . '/api/auth/super_admin_bootstrap_service.php';
        try {
            $username = cfg('SUPER_ADMIN_USERNAME');
            $password = cfg('SUPER_ADMIN_PASSWORD');
            if (!is_string($username) || !is_string($password)) {
                throw new RuntimeException('Configure SUPER_ADMIN_USERNAME and SUPER_ADMIN_PASSWORD in the protected server environment.');
            }
            $result = provisionInitialSuperAdmin(Database::getInstance(), $username, $password);
        } catch (Throwable $e) {
            http_response_code(500);
            error_log('[install:super_admin] Setup page failed: ' . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super Admin Installation</title>
  <style>
    body{font-family:system-ui,sans-serif;background:#f8fafc;margin:0;padding:2rem;color:#0f172a}
    main{max-width:620px;margin:4rem auto;padding:2rem;background:#fff;border:1px solid #e2e8f0;border-radius:.75rem}
    .success{color:#166534}.error{color:#b91c1c}a{color:#1d4ed8}
    label{display:block;font-weight:600;margin-top:1rem}input{box-sizing:border-box;width:100%;height:44px;margin-top:.4rem;padding:.5rem .75rem}
    button{height:44px;margin-top:1rem;padding:0 1rem;border:0;border-radius:.35rem;background:#1d4ed8;color:#fff;font-weight:700}
  </style>
</head>
<body>
<main>
  <?php if ($result !== null): ?>
    <h1 class="success">Super Admin installation verified</h1>
    <p><?= $result['created'] ? 'A new Super Admin account was created.' : 'The existing Super Admin account was verified; its password was not changed.' ?></p>
    <p>Username: <strong><?= htmlspecialchars($result['username'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    <p>Account ID: <?= (int) $result['account_id'] ?> · Role: super_admin · Status: approved · Active: yes</p>
    <p><a href="/login?portal=admin">Continue to administrator login</a></p>
  <?php else: ?>
    <h1>Initial Super Admin installation</h1>
    <p>This protected step reads the initial username and password from server configuration. It does not display or submit those credentials in the browser.</p>
    <?php if ($error !== null): ?>
      <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <p>Installation is not complete. Check the central SQL installation and protected server configuration, correct the reported issue, then try again.</p>
    <?php endif; ?>
    <form method="post" autocomplete="off">
      <label for="bootstrap-token">Temporary installation token</label>
      <input id="bootstrap-token" name="bootstrap_token" type="password" autocomplete="off" required>
      <button type="submit">Run and verify Super Admin installation</button>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
