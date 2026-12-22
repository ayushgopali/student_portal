<?php
/**
 * One-click Database Setup / Reset Utility for Local Testing
 * Open http://localhost/college_portal/install.php if needed.
 */
require_once __DIR__ . '/config/db.php';

$status = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_install'])) {
    try {
        $sqlPath = __DIR__ . '/sql/database.sql';
        if (!file_exists($sqlPath)) {
            throw new RuntimeException('SQL file not found at sql/database.sql');
        }
        $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $sql = file_get_contents($sqlPath);
        $pdo->exec($sql);
        $status = 'Database `college_portal_db` initialized and seeded successfully with sample records!';
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup — <?= htmlspecialchars(COLLEGE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="setup-page">
    <div class="card" style="max-width:560px; margin:80px auto;">
        <div class="card-header">
            <div>
                <h2>Database Setup &amp; Seeder</h2>
                <p class="muted">Creates <code><?= htmlspecialchars(DB_NAME) ?></code> and loads sample courses, students, admissions, payments, and leave records.</p>
            </div>
        </div>
        <div class="card-body">
            <?php if ($status): ?>
                <div class="alert alert-success"><?= htmlspecialchars($status) ?></div>
                <a href="index.php" class="btn btn-primary" style="margin-top:12px;">Open College Portal &rarr;</a>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"><strong>Setup Error:</strong> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="info-list" style="margin:16px 0;">
                <div><span>Host:</span> <strong><?= htmlspecialchars(DB_HOST) ?>:<?= htmlspecialchars(DB_PORT) ?></strong></div>
                <div><span>Database:</span> <strong><?= htmlspecialchars(DB_NAME) ?></strong></div>
                <div><span>User:</span> <strong><?= htmlspecialchars(DB_USER) ?></strong></div>
            </div>

            <form method="post" onsubmit="return confirm('This will reset college_portal_db to the initial seed data. Continue?');">
                <button type="submit" name="run_install" value="1" class="btn btn-primary">Initialize / Reset Database</button>
                <a href="index.php" class="btn btn-secondary">Back to Portal</a>
            </form>
        </div>
    </div>
</body>
</html>
