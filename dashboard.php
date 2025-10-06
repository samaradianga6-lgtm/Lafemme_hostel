
<?php
session_start();
require 'connect.php';
if(empty($_SESSION['user_id'])){ header('Location: login.php'); exit; }
$uid = $_SESSION['user_id'];
// fetch user
$stmt = $pdo->prepare("SELECT id,name,username,phone,role FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();
// fetch bookings
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$uid]);
$bookings = $stmt->fetchAll();
// fetch room types once for actions
$roomOptions = [];
try{ $r = $pdo->query("SELECT type FROM rooms ORDER BY type"); if($r) $roomOptions = $r->fetchAll(PDO::FETCH_COLUMN); } catch(Exception $e){ }
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard — LaFemme</title>
  <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
  <style>.profile-info{display:flex;gap:12px;align-items:center}.profile-info .avatar{width:64px;height:64px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-weight:700}</style>
</head>
<body>
<nav class="nav"><div class="brand">LaFemme Hostels</div><ul class="nav-links"><li><a href="index.html">Home</a></li><li><a href="book.php">Book Now</a></li><li><a href="logout.php">Logout</a></li></ul></nav>
<main class="section">
  <div id="action-msg" style="margin-bottom:8px;color:var(--dark)"></div>
  <div class="profile-info" style="margin-bottom:12px">
    <div class="avatar"><?php echo strtoupper(substr($user['name'],0,1)) ?></div>
    <div>
      <h2 style="margin:0"><?php echo htmlspecialchars($user['name']) ?></h2>
      <div class="small"><?php echo htmlspecialchars($user['username']) ?> • <?php echo htmlspecialchars($user['phone']) ?></div>
    </div>
  </div>
  <?php /* removed summary stats as requested */ ?>
  <div style="margin-bottom:12px">
    <button id="edit-profile-toggle" class="btn">Edit profile</button>
    <div id="edit-profile-form" style="display:none;margin-top:8px">
      <label class="small">Full name</label>
      <input class="input" id="p_name" value="<?php echo htmlspecialchars($user['name']) ?>">
      <label class="small">Username</label>
      <input class="input" id="p_username" value="<?php echo htmlspecialchars($user['username']) ?>">
      <label class="small">Phone</label>
      <input class="input" id="p_phone" value="<?php echo htmlspecialchars($user['phone']) ?>">
      <label class="small">New password (leave blank to keep)</label>
      <input class="input" id="p_password" type="password">
      <div style="margin-top:8px"><button id="save-profile" class="btn">Save</button></div>
    </div>
  </div>

  <!-- toolbar: search, filter, view toggle -->
  <div class="dashboard-toolbar" style="margin-bottom:12px;display:flex;gap:8px;align-items:center">
    <input id="dash-search" class="input" placeholder="Search bookings, rooms, messages..." style="flex:1">
    <select id="dash-filter" class="input" style="width:160px">
      <option value="all">All status</option>
      <option value="pending">Pending</option>
      <option value="confirmed">Confirmed</option>
      <option value="cancelled">Cancelled</option>
    </select>
    <div style="display:flex;gap:8px">
      <button id="view-list" class="btn">List</button>
      <button id="view-cards" class="btn">Cards</button>
    </div>
  </div>

  <div class="dashboard-grid full-width">
    <section>
      <div class="card">
        <h3 style="margin-top:0">Your Bookings</h3>
        <?php if(empty($bookings)): ?>
          <p>No bookings yet. <a href="book.php">Book a room</a></p>
        <?php else: ?>
          <div class="bookings-container">
            <table class="booking-table list-view">
            <thead><tr><th>Room</th><th>Check-in</th><th>Check-out</th><th>Booked At</th></tr></thead>
            <tbody>
            <?php foreach($bookings as $b): ?>
              <tr class="booking-row">
                <td>
                  <div class="booking-main">
                    <div>
                      <div class="strong"><?php echo htmlspecialchars($b['room_type']) ?></div>
                      <div class="small muted"><?php echo htmlspecialchars($b['created_at']) ?></div>
                    </div>
                    <div class="booking-actions">
                      <?php if(!empty($roomOptions)): ?>
                        <select class="change-room-select" data-booking-id="<?php echo $b['id'] ?>">
                          <?php foreach($roomOptions as $rt): ?>
                            <option value="<?php echo htmlspecialchars($rt) ?>" <?php if($rt===$b['room_type']) echo 'selected' ?>><?php echo htmlspecialchars($rt) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button class="btn btn-change-room" data-booking-id="<?php echo $b['id'] ?>">Change</button>
                      <?php endif; ?>
                      <button class="btn btn-toggle-paid" data-booking-id="<?php echo $b['id'] ?>" style="margin-left:8px">Toggle Paid</button>
                    </div>
                  </div>
                </td>
                <td><?php echo htmlspecialchars($b['checkin']) ?></td>
                <td><?php echo htmlspecialchars($b['checkout']) ?></td>
                <td class="small"><?php echo htmlspecialchars($b['created_at']) ?></td>
              </tr>
              <tr class="booking-details-row"><td colspan="4">
                <div class="booking-details">
                  <strong>Message:</strong>
                  <div><?php echo nl2br(htmlspecialchars($b['message'])) ?></div>
                  <div class="small">Status: <?php echo htmlspecialchars($b['status'] ?? 'pending') ?> • Paid: <span class="paid-value"><?php echo htmlspecialchars($b['paid'] ?? 0) ?></span></div>
                </div>
              </td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>

          <!-- card view (hidden by default) -->
          <div class="cards-view" style="display:none;margin-top:12px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px">
            <?php foreach($bookings as $b): ?>
              <div class="card booking-card" data-booking-id="<?php echo $b['id'] ?>">
                <div style="display:flex;justify-content:space-between;align-items:center">
                  <div>
                    <div class="strong"><?php echo htmlspecialchars($b['room_type']) ?></div>
                    <div class="small muted"><?php echo htmlspecialchars($b['created_at']) ?></div>
                  </div>
                  <div>
                    <?php if(!empty($roomOptions)): ?>
                      <select class="change-room-select" data-booking-id="<?php echo $b['id'] ?>">
                        <?php foreach($roomOptions as $rt): ?>
                          <option value="<?php echo htmlspecialchars($rt) ?>" <?php if($rt===$b['room_type']) echo 'selected' ?>><?php echo htmlspecialchars($rt) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                  </div>
                </div>
                <div style="margin-top:8px">Check-in: <?php echo htmlspecialchars($b['checkin']) ?> • Check-out: <?php echo htmlspecialchars($b['checkout']) ?></div>
                <div style="margin-top:8px;display:flex;gap:8px;align-items:center">
                  <button class="btn btn-change-room" data-booking-id="<?php echo $b['id'] ?>">Change</button>
                  <button class="btn btn-toggle-paid" data-booking-id="<?php echo $b['id'] ?>">Toggle Paid</button>
                  <div class="inline-msg" style="margin-left:auto;color:var(--dark)"></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- aside removed for streamlined dashboard -->
  </div>

</main>

<script>
// simple expand/collapse for bookings
document.addEventListener('DOMContentLoaded', function(){
  document.querySelectorAll('.booking-row').forEach((row,i)=>{
    row.addEventListener('click', (e)=>{
      // avoid toggling when clicking action buttons
      if(e.target.closest('button')) return;
      const det = document.querySelectorAll('.booking-details')[i];
      if(det) det.style.display = det.style.display === 'block' ? 'none' : 'block';
    });
  });
  // helper to show inline messages
  function showMsg(txt){ const m = document.getElementById('action-msg'); if(m) m.innerText = txt; else console.log(txt); }

  // global search and filter
  const dashSearch = document.getElementById('dash-search');
  const dashFilter = document.getElementById('dash-filter');
  function applyFilters(){
    const q = dashSearch.value.trim().toLowerCase();
    const status = dashFilter.value;
    document.querySelectorAll('.booking-row').forEach(row=>{
      const text = row.textContent.toLowerCase();
      const details = row.nextElementSibling && row.nextElementSibling.querySelector('.booking-details');
      const st = details ? (details.textContent||'').toLowerCase() : '';
      const matchesQ = q === '' || text.indexOf(q) !== -1 || st.indexOf(q) !== -1;
      const matchesStatus = status === 'all' || (st.indexOf(status) !== -1);
      row.style.display = matchesQ && matchesStatus ? '' : 'none';
      if(row.nextElementSibling) row.nextElementSibling.style.display = 'none';
    });
    // cards view
    document.querySelectorAll('.cards-view .booking-card').forEach(card=>{
      const text = card.textContent.toLowerCase();
      card.style.display = (q === '' || text.indexOf(q)!==-1) ? '' : 'none';
    });
  }
  dashSearch?.addEventListener('input', applyFilters);
  dashFilter?.addEventListener('change', applyFilters);

  // view toggle
  const viewList = document.getElementById('view-list');
  const viewCards = document.getElementById('view-cards');
  function setView(v){
    document.querySelector('.list-view').style.display = v==='list' ? '' : 'none';
    document.querySelector('.cards-view').style.display = v==='cards' ? 'grid' : 'none';
  }
  viewList?.addEventListener('click', ()=>setView('list'));
  viewCards?.addEventListener('click', ()=>setView('cards'));

  // change room
  document.querySelectorAll('.btn-change-room').forEach(btn=>{
    btn.addEventListener('click', (e)=>{
      e.stopPropagation();
      const id = btn.getAttribute('data-booking-id');
      // look for select option nearby
      // prefer select inside the same row/card
      let sel = btn.closest('tr') ? btn.closest('tr').querySelector('.change-room-select') : null;
      if(!sel) sel = document.querySelector('.change-room-select[data-booking-id="'+id+'"]');
      if(!sel) return showMsg('No room options');
      const newType = sel.value;
      fetch('change_room.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'booking_id='+encodeURIComponent(id)+'&new_type='+encodeURIComponent(newType)})
        .then(r=>r.json()).then(j=>{
          if(j.ok){
            // inline feedback near the row/card
            const inline = btn.closest('.booking-card')?.querySelector('.inline-msg') || btn.closest('tr')?.nextElementSibling?.querySelector('.muted') || document.getElementById('action-msg');
            if(inline) inline.innerText = 'Room changed to '+newType;
            // update display in the row
            document.querySelectorAll('.booking-row').forEach(r=>{
              const b = r.querySelector('.btn-change-room');
              if(b && b.getAttribute('data-booking-id')===id){ r.querySelector('.strong').innerText = newType; }
            });
          } else showMsg('Error: '+j.msg);
        }).catch(e=>{ console.error(e); showMsg('Network error'); });
    });
  });
  // toggle paid
  document.querySelectorAll('.btn-toggle-paid').forEach(btn=>{
    btn.addEventListener('click', (e)=>{
      e.stopPropagation();
      const id = btn.getAttribute('data-booking-id');
      fetch('toggle_paid.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'booking_id='+encodeURIComponent(id)})
        .then(r=>r.json()).then(j=>{
          if(j.ok){
            // inline feedback and update button text
            document.querySelectorAll('.btn-toggle-paid').forEach(b=>{ if(b.getAttribute('data-booking-id')===id) b.innerText = j.paid ? 'Mark unpaid' : 'Mark paid'; });
            const inline = btn.closest('.booking-card')?.querySelector('.inline-msg') || btn.closest('tr')?.nextElementSibling?.querySelector('.muted') || document.getElementById('action-msg');
            if(inline) inline.innerText = j.paid ? 'Marked as paid' : 'Marked as unpaid';
          } else showMsg('Error: '+j.msg);
        }).catch(e=>{ console.error(e); showMsg('Network error'); });
    });
  });
    // Pay Now removed: payments are handled server-side or via admin tools
  // profile edit toggle
  const btnEdit = document.getElementById('edit-profile-toggle');
  const form = document.getElementById('edit-profile-form');
  if(btnEdit){
    btnEdit.addEventListener('click', ()=>{ form.style.display = form.style.display === 'block' ? 'none' : 'block'; });
  }
  const saveBtn = document.getElementById('save-profile');
  if(saveBtn){
    saveBtn.addEventListener('click', ()=>{
      const name = document.getElementById('p_name').value.trim();
      const username = document.getElementById('p_username').value.trim();
      const phone = document.getElementById('p_phone').value.trim();
      const password = document.getElementById('p_password').value;
      if(!name || !username || !phone){ showMsg('Fill required fields'); return; }
      const body = 'name='+encodeURIComponent(name)+'&username='+encodeURIComponent(username)+'&phone='+encodeURIComponent(phone)+'&password='+encodeURIComponent(password);
      fetch('update_profile.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body})
        .then(r=>r.json()).then(j=>{
          if(j.ok){ showMsg('Profile updated'); document.querySelector('.profile-info h2').innerText = name; document.querySelector('.profile-info .small').innerText = username+' • '+phone; form.style.display='none'; }
          else showMsg('Error: '+j.msg);
        }).catch(e=>{ console.error(e); showMsg('Network error'); });
    });
  }
  // (monthly generator removed)
});
</script>
</body>
</html>