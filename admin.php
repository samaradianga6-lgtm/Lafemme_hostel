<?php
session_start();
require 'connect.php';
if(empty($_SESSION['user_id'])){ header('Location: login.php'); exit; }
$uid = $_SESSION['user_id'];
// fetch current user and ensure admin
$stmt = $pdo->prepare("SELECT id,name,username,phone,role FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();
if(!$user || $user['role'] !== 'admin'){
  // not authorized
  header('HTTP/1.1 403 Forbidden');
  echo "<h1>403 - Forbidden</h1><p>You must be an admin to view this page.</p>";
  exit;
}

// fetch all bookings with user info
$stmt = $pdo->prepare("SELECT b.*, u.name AS user_name, u.username AS user_username, u.phone AS user_phone FROM bookings b JOIN users u ON b.user_id = u.id ORDER BY b.created_at DESC");
$stmt->execute();
$bookings = $stmt->fetchAll();

// fetch users with booking counts
$stmt = $pdo->query("SELECT u.id,u.name,u.username,u.phone, u.role, COUNT(b.id) AS bookings_count FROM users u LEFT JOIN bookings b ON b.user_id = u.id GROUP BY u.id ORDER BY bookings_count DESC, u.name ASC");
$users = $stmt->fetchAll();

// check for payments table existence (optional)
$hasPayments = false;
try{
  $res = $pdo->query("SHOW TABLES LIKE 'payments'");
  if($res && $res->rowCount()>0) $hasPayments = true;
} catch(Exception $e){ /* ignore */ }

// check for rooms table and fetch rooms if available
$hasRooms = false;
$rooms = [];
try{
  $r = $pdo->query("SHOW TABLES LIKE 'rooms'");
  if($r && $r->rowCount()>0){
    $hasRooms = true;
    // assume rooms table has columns: type, total, available
    $stmt = $pdo->query("SELECT type,total,available FROM rooms ORDER BY type ASC");
    $rooms = $stmt->fetchAll();
  }
} catch(Exception $e){ /* ignore */ }

// fetch payments if table exists
$payments = [];
if($hasPayments){
  try{
    $stmt = $pdo->prepare("SELECT p.*, u.name AS user_name, u.username FROM payments p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
    $stmt->execute();
    $payments = $stmt->fetchAll();
  } catch(Exception $e){ /* ignore */ }
}
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard — LaFemme</title>
  <link rel="stylesheet" href="styles.css">
  <style>
    .admin-grid{display:grid;grid-template-columns:2fr 1fr;gap:16px}
    table{width:100%;border-collapse:collapse}
    th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
    .muted{color:#777;font-size:0.9rem}
  </style>
</head>
<body>
<nav class="nav"><div class="brand">LaFemme Hostels — Admin</div><ul class="nav-links"><li><a href="index.html">Home</a></li><li><a href="book.php">Book Now</a></li><li><a href="logout.php">Logout</a></li></ul></nav>
<main class="section">
  <h2>Admin Dashboard</h2>
  <p class="small">Signed in as <strong><?php echo htmlspecialchars($user['name']) ?></strong> (<?php echo htmlspecialchars($user['username']) ?>)</p>

  <?php
  // quick stats
  $totalUsers = count($users);
  $totalBookings = count($bookings);
  $totalRooms = 0; foreach($rooms as $rr){ $totalRooms += (int)$rr['total']; }
  $totalPayments = count($payments);
  ?>

  <div class="stats-row" style="display:flex;gap:12px;margin:16px 0">
    <div class="card stat-card"><div class="stat-title">Users</div><div class="stat-value"><?php echo $totalUsers ?></div></div>
    <div class="card stat-card"><div class="stat-title">Bookings</div><div class="stat-value"><?php echo $totalBookings ?></div></div>
    <div class="card stat-card"><div class="stat-title">Rooms</div><div class="stat-value"><?php echo $totalRooms ?></div></div>
    <div class="card stat-card"><div class="stat-title">Payments</div><div class="stat-value"><?php echo $totalPayments ?></div></div>
  </div>

  <div class="admin-wrap admin-layout">
    <nav>
      <div class="card admin-sidebar-card">
        <h3>Admin</h3>
        <ul style="list-style:none;padding:0;margin:0">
          <li><a href="#tab-users" class="admin-tab">Users</a></li>
          <li><a href="#tab-rooms" class="admin-tab">Rooms</a></li>
          <li><a href="#tab-bookings" class="admin-tab">Bookings</a></li>
          <li><a href="#tab-payments" class="admin-tab">Payments</a></li>
        </ul>
      </div>
    </nav>

    <div class="admin-main">
      <div id="tab-users" class="admin-panel">
        <h3>Users</h3>
        <div style="margin-bottom:8px"><input class="input" placeholder="Search users by name or username" data-search="users"></div>
        <?php if(empty($users)): ?>
          <p>No users.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Phone</th><th>Role</th><th>Bookings</th></tr></thead>
            <tbody>
            <?php foreach($users as $i=>$u): ?>
              <tr class="expandable" data-idx="users-<?php echo $i ?>">
                <td><?php echo $i+1 ?></td>
                <td><?php echo htmlspecialchars($u['name']) ?></td>
                <td><?php echo htmlspecialchars($u['username']) ?></td>
                <td><?php echo htmlspecialchars($u['phone']) ?></td>
                <td><?php echo htmlspecialchars($u['role']) ?></td>
                <td><?php echo $u['bookings_count'] ?></td>
              </tr>
              <tr class="detail-row" data-for="users-<?php echo $i ?>" style="display:none">
                <td colspan="6" class="muted">More details: ID <?php echo $u['id'] ?> — contact: <?php echo htmlspecialchars($u['phone']) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <div id="tab-rooms" class="admin-panel" style="display:none">
        <h3>Rooms</h3>
        <div style="margin-bottom:8px"><input class="input" placeholder="Filter rooms by type" data-search="rooms"></div>
        <?php if(!$hasRooms): ?>
          <p class="small">No `rooms` table found. Suggested schema:</p>
          <pre class="small">CREATE TABLE rooms (id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(100), total INT DEFAULT 0, available INT DEFAULT 0);</pre>
        <?php else: ?>
          <table>
            <thead><tr><th>Type</th><th>Total</th><th>Available</th></tr></thead>
            <tbody>
            <?php foreach($rooms as $r): ?>
              <tr class="expandable" data-idx="rooms-<?php echo $i ?>">
                <td><?php echo htmlspecialchars($r['type']) ?></td>
                <td><?php echo (int)$r['total'] ?></td>
                <td><?php echo (int)$r['available'] ?></td>
              </tr>
              <tr class="detail-row" data-for="rooms-<?php echo $i ?>" style="display:none">
                <td colspan="3" class="muted">Room type: <?php echo htmlspecialchars($r['type']) ?> — Total: <?php echo (int)$r['total'] ?> — Available: <?php echo (int)$r['available'] ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <div id="tab-bookings" class="admin-panel" style="display:none">
        <h3>Bookings</h3>
        <div style="margin-bottom:8px"><input class="input" placeholder="Search bookings by resident or room" data-search="bookings"></div>
        <?php if(empty($bookings)): ?>
          <p>No bookings yet.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>#</th><th>Resident</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Booked At</th></tr></thead>
            <tbody>
            <?php foreach($bookings as $i => $b): ?>
              <tr class="expandable" data-idx="bookings-<?php echo $i ?>">
                <td><?php echo $i+1 ?></td>
                <td><?php echo htmlspecialchars($b['user_name'])."<div class=\"muted\">".htmlspecialchars($b['user_username'])." • ".htmlspecialchars($b['user_phone'])."</div>" ?></td>
                <td><?php echo htmlspecialchars($b['room_type']) ?></td>
                <td><?php echo htmlspecialchars($b['checkin']) ?></td>
                <td><?php echo htmlspecialchars($b['checkout']) ?></td>
                <td class="muted"><?php echo htmlspecialchars($b['created_at']) ?></td>
              </tr>
              <tr class="detail-row" data-for="bookings-<?php echo $i ?>" style="display:none">
                <td colspan="6" class="muted">Booking ID: <?php echo $b['id'] ?> — User ID: <?php echo $b['user_id'] ?> — Notes: <?php echo htmlspecialchars($b['notes'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

  <div id="tab-payments" class="admin-panel" style="display:none">
    <h3>Payments</h3>
    <div style="margin-bottom:8px"><input class="input" placeholder="Search payments by user or reference" data-search="payments"></div>
        <?php if(!$hasPayments): ?>
          <p class="small">No `payments` table found. Suggested schema:</p>
          <pre class="small">CREATE TABLE payments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, amount DECIMAL(10,2), method VARCHAR(50), reference VARCHAR(100), created_at DATETIME DEFAULT CURRENT_TIMESTAMP);</pre>
        <?php else: ?>
          <?php if(empty($payments)): ?>
            <p>No payments recorded.</p>
          <?php else: ?>
            <table>
              <thead><tr><th>#</th><th>User</th><th>Amount</th><th>Method</th><th>Reference</th><th>When</th></tr></thead>
              <tbody>
              <?php foreach($payments as $i=>$p): ?>
                <tr class="expandable" data-idx="payments-<?php echo $i ?>">
                  <td><?php echo $i+1 ?></td>
                  <td><?php echo htmlspecialchars($p['user_name'])." <div class=\"muted\">".htmlspecialchars($p['username'])."</div>" ?></td>
                  <td><?php echo htmlspecialchars($p['amount']) ?></td>
                  <td><?php echo htmlspecialchars($p['method']) ?></td>
                  <td><?php echo htmlspecialchars($p['reference']) ?></td>
                  <td class="muted"><?php echo htmlspecialchars($p['created_at']) ?></td>
                </tr>
                <tr class="detail-row" data-for="payments-<?php echo $i ?>" style="display:none">
                  <td colspan="6" class="muted">Payment ID: <?php echo $p['id'] ?> — Ref: <?php echo htmlspecialchars($p['reference']) ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

</main>
<script>
document.addEventListener('DOMContentLoaded', function(){
  const tabs = document.querySelectorAll('.admin-tab');
  const panels = document.querySelectorAll('.admin-panel');
  function show(id){
    panels.forEach(p=>p.style.display='none');
    const el = document.getElementById(id.replace('#',''));
    if(el) el.style.display='block';
  }
  tabs.forEach(t=>{
    t.addEventListener('click', function(e){
      e.preventDefault();
      // set active
      tabs.forEach(x=>x.classList.remove('active'));
      this.classList.add('active');
      show(this.getAttribute('href'));
    });
  });
  // activate first tab by default
  if(tabs.length) { tabs[0].classList.add('active'); show(tabs[0].getAttribute('href')); }
  // row expansion
  document.querySelectorAll('.expandable').forEach(row=>{
    row.addEventListener('click', function(){
      const id = this.getAttribute('data-idx');
      const detail = document.querySelector('.detail-row[data-for="'+id+'"]');
      if(!detail) return;
      detail.style.display = detail.style.display === 'none' ? 'table-row' : 'none';
    });
  });
  // simple client-side search/filter per panel
  document.querySelectorAll('input[data-search]').forEach(input=>{
    const kind = input.getAttribute('data-search');
    input.addEventListener('input', function(){
      const q = this.value.trim().toLowerCase();
      // find table rows inside the corresponding panel
      const panel = document.getElementById('tab-'+kind);
      if(!panel) return;
      const rows = panel.querySelectorAll('table tbody tr.expandable');
      rows.forEach(r=>{
        const text = r.textContent.toLowerCase();
        r.style.display = q === '' || text.indexOf(q) !== -1 ? '' : 'none';
        // hide associated detail row as well
        const id = r.getAttribute('data-idx');
        const d = panel.querySelector('.detail-row[data-for="'+id+'"]');
        if(d) d.style.display = 'none';
      });
    });
  });
});
</script>
</body>
</html>