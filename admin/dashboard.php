<?php

declare(strict_types=1);

session_start();
require __DIR__ . '/../src/autoload.php';

use LeadCapture\LeadRepository;

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$repository = new LeadRepository();
$sourceFilter = $_GET['source'] ?? null;
$leads = $repository->recent(200, $sourceFilter);
$bySource = $repository->countBySource();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lead Dashboard</title>
<style>
  :root{--ink:#0B1220; --panel:#101A2E; --line:#25324A; --amber:#FFB454; --teal:#5EEAD4; --text:#E7ECF5; --muted:#8C97AC;}
  *{box-sizing:border-box;}
  body{background:var(--ink); color:var(--text); font-family:-apple-system,'Segoe UI',sans-serif; margin:0; padding:32px;}
  .top{display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; flex-wrap:wrap; gap:12px;}
  h1{font-size:1.3rem; margin:0;}
  a.logout{color:var(--muted); font-size:0.82rem;}
  .filters{display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;}
  .filters a{font-size:0.78rem; padding:6px 12px; border:1px solid var(--line); border-radius:20px; color:var(--muted);}
  .filters a.active{border-color:var(--amber); color:var(--amber);}
  table{width:100%; border-collapse:collapse; background:var(--panel); border:1px solid var(--line); border-radius:10px; overflow:hidden;}
  th, td{padding:12px 14px; text-align:left; font-size:0.85rem; border-bottom:1px solid var(--line);}
  th{color:var(--muted); font-weight:500; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.03em;}
  tr:last-child td{border-bottom:none;}
  .badge{font-size:0.7rem; padding:3px 8px; border-radius:20px; border:1px solid var(--line);}
  .badge.synced{color:var(--teal); border-color:rgba(94,234,212,0.35);}
  .badge.pending{color:var(--muted);}
  .empty{padding:40px; text-align:center; color:var(--muted);}
</style>
</head>
<body>
  <div class="top">
    <h1>Leads (<?= count($leads) ?>)</h1>
    <a class="logout" href="logout.php">Sign out (<?= htmlspecialchars($_SESSION['admin_username']) ?>)</a>
  </div>

  <div class="filters">
    <a href="dashboard.php" class="<?= !$sourceFilter ? 'active' : '' ?>">All</a>
    <?php foreach ($bySource as $row): ?>
      <a href="?source=<?= urlencode($row['source']) ?>" class="<?= $sourceFilter === $row['source'] ? 'active' : '' ?>">
        <?= htmlspecialchars($row['source']) ?> (<?= $row['total'] ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($leads)): ?>
    <div class="empty">No leads yet — submit the demo form to see one appear here.</div>
  <?php else: ?>
    <table>
      <thead>
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Source</th><th>Form</th><th>GHL</th><th>Received</th></tr>
      </thead>
      <tbody>
        <?php foreach ($leads as $lead): ?>
          <tr>
            <td><?= htmlspecialchars($lead['full_name']) ?></td>
            <td><?= htmlspecialchars($lead['email']) ?></td>
            <td><?= htmlspecialchars($lead['phone']) ?></td>
            <td><?= htmlspecialchars($lead['source']) ?></td>
            <td><?= htmlspecialchars($lead['form_name']) ?></td>
            <td>
              <?php if ($lead['ghl_synced']): ?>
                <span class="badge synced">synced</span>
              <?php else: ?>
                <span class="badge pending">pending</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($lead['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</body>
</html>
