<?php
session_start();
require 'connect.php';
// prefill values for form if present in query (from homepage links)
$prefillRoom = isset($_GET['room']) ? htmlspecialchars($_GET['room']) : '';
$prefillPrice = isset($_GET['price']) ? htmlspecialchars($_GET['price']) : '';


// If POST -> handle booking + create resident account
if($_SERVER['REQUEST_METHOD']==='POST'){
// fetch and validate
$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$room_type = $_POST['room_type'] ?? '';
$checkin = $_POST['checkin'] ?? '';
$checkout = $_POST['checkout'] ?? '';
$message = trim($_POST['message'] ?? '');


if(!$name || !$username || !$password || !$phone || !$room_type){
$error = 'Please fill required fields.';
} else {
// create user (resident)
$pdo->beginTransaction();
try{
// check if username exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE username=?");
$stmt->execute([$username]);
$user = $stmt->fetch();
if($user){
$user_id = $user['id'];
} else {
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name,username,password,phone,role) VALUES (?,?,?,?, 'resident')");
$stmt->execute([$name,$username,$hash,$phone]);
$user_id = $pdo->lastInsertId();
}


// insert booking
// if there is a rooms table, decrement availability for the chosen room type inside the same transaction
try{
	$hasRooms = false;
	$res = $pdo->query("SHOW TABLES LIKE 'rooms'");
	if($res && $res->rowCount()>0) $hasRooms = true;
} catch(Exception $e){ $hasRooms = false; }

if($hasRooms){
	// lock the row and check availability
	$stmt = $pdo->prepare("SELECT available FROM rooms WHERE type = ? FOR UPDATE");
	$stmt->execute([$room_type]);
	$roomRow = $stmt->fetch();
	if(!$roomRow){
		throw new Exception('Selected room type not found.');
	}
	if((int)$roomRow['available'] <= 0){
		throw new Exception('No rooms available for selected type.');
	}
	// decrement available
	$stmt = $pdo->prepare("UPDATE rooms SET available = available - 1 WHERE type = ?");
	$stmt->execute([$room_type]);
}

$stmt = $pdo->prepare("INSERT INTO bookings (user_id,room_type,checkin,checkout,message,created_at) VALUES (?,?,?,?,?,NOW())");
$stmt->execute([$user_id,$room_type,$checkin,$checkout,$message]);

// If payments table exists and a price was provided, create a payment record (auto-generated)
try{
	$hasPayments = false;
	$r = $pdo->query("SHOW TABLES LIKE 'payments'");
	if($r && $r->rowCount()>0) $hasPayments = true;
} catch(Exception $e){ $hasPayments = false; }

$booking_id = $pdo->lastInsertId();
// amount from posted price (ensure numeric)
$amount = isset($_POST['price']) ? (float)$_POST['price'] : 0;
if($hasPayments && $amount > 0){
	// insert payment (omit created_at so DB default timestamp applies)
	$stmt = $pdo->prepare("INSERT INTO payments (user_id,booking_id,amount,method,reference,notes) VALUES (?,?,?,?,?,?)");
	// method/reference/notes left null for auto-generated; use 'auto' as method
	$stmt->execute([$user_id, $booking_id, $amount, 'auto', 'auto-generated', null]);
}


$pdo->commit();


// log user in and redirect to resident dashboard
$_SESSION['user_id'] = $user_id;
header('Location: dashboard.php');
exit;
} catch(Exception $e){
$pdo->rollBack();
$error = 'Error saving booking: '.$e->getMessage();
}
}
}
?>

<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Book a Room — LaFemme</title>
	<link rel="stylesheet" href="styles.css">
</head>
<body>
<nav class="nav" role="navigation" aria-label="Main navigation">
	<div class="container" style="display:flex;justify-content:space-between;align-items:center">
		<div class="brand">LaFemme Hostels</div>
		<ul class="nav-links">
			<li><a href="index.html#home">Home</a></li>
			<li><a href="index.html#about">About Us</a></li>
			<li><a href="index.html#contact">Contact Us</a></li>
			<li><a href="book.php">Book Now</a></li>
			<li><a href="login.php">Login</a></li>
		</ul>
	</div>
</nav>
<main class="section container">
<div id="main-content">
<h2>Choose a room</h2>
<?php if(!empty($error)): ?><p style="color:red"><?php echo htmlspecialchars($error) ?></p><?php endif; ?>
<div class="room-grid">
	<article class="card room-card">
		<img src="images/single_room.jpeg" alt="Single room">
		<h3>Single Room</h3>
		<p class="small">One bed, cozy and private.</p>
		<p>Rent: KES 8,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Single" data-price="8000">Book Now</button></div>
	</article>
	<article class="card room-card">
		<img src="images/double_room.jpeg" alt="Double room">
		<h3>Double Room</h3>
		<p class="small">Two beds, shared or private use.</p>
		<p>Rent: KES 12,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Double" data-price="12000">Book Now</button></div>
	</article>
	<article class="card room-card">
		<img src="images/executive_room.jpeg" alt="Executive room">
		<h3>Executive Room</h3>
		<p class="small">Large room with extra space.</p>
		<p>Rent: KES 18,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Executive" data-price="18000">Book Now</button></div>
	</article>
	<article class="card room-card">
		<img src="images/deluxe_room.jpeg" alt="Deluxe room">
		<h3>Deluxe Room</h3>
		<p class="small">Spacious, premium amenities.</p>
		<p>Rent: KES 22,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Deluxe" data-price="22000">Book Now</button></div>
	</article>
	<article class="card room-card">
		<img src="images/family_room.jpeg" alt="Family room">
		<h3>Family Room</h3>
		<p class="small">Room for families, multiple beds.</p>
		<p>Rent: KES 25,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Family" data-price="25000">Book Now</button></div>
	</article>
	<article class="card room-card">
		<img src="images/studio_room.jpeg" alt="Studio">
		<h3>Studio Room</h3>
		<p class="small">Self-contained unit with kitchenette.</p>
		<p>Rent: KES 30,000/month</p>
		<div style="margin-top:8px"><button class="btn-book btn" data-room-type="Studio" data-price="30000">Book Now</button></div>
	</article>
</div>

</div><!-- /#main-content -->

</hr>
<div id="booking-panel" class="card booking-panel" style="display:none; margin-top:12px">
	<div class="booking-image">
		<img id="booking-img" src="images/single_room.jpeg" alt="Room image">
			<div class="amenities-list" id="amenities-list" style="margin-top:10px"></div>
	</div>
	<div class="booking-form">
		<div style="display:flex;justify-content:space-between;align-items:center">
			<h3 id="form-title" style="margin:0">Book This Room</h3>
			<button type="button" id="btn-cancel" class="btn-cancel">Close</button>
		</div>
		<form method="post" id="booking-form" style="margin-top:12px">
			<div style="display:flex;gap:12px;align-items:center;margin-bottom:8px">
				<div style="flex:1">
					<label class="small">Choose room type *</label>
					<select name="room_type" id="room_type" class="input" required>
						<option value="Single">Single Room</option>
						<option value="Double">Double Room</option>
						<option value="Executive">Executive Room</option>
						<option value="Deluxe">Deluxe Room</option>
						<option value="Family">Family Room</option>
						<option value="Studio">Studio</option>
					</select>
				</div>
				<div style="width:160px">
					<label class="small">Price (KES)</label>
					<input class="input" name="price_display" id="price_display" disabled>
					<input type="hidden" name="price" id="price">
				</div>
			</div>

			<div class="form-row" style="margin-top:8px">
				<div style="flex:1">
					<label class="small">Full name *</label>
					<input class="input" name="name" required>
				</div>
				<div style="flex:1">
					<label class="small">Phone number *</label>
					<input class="input" name="phone" required>
				</div>
			</div>

			<div class="form-row" style="margin-top:8px">
				<div style="flex:1">
					<label class="small">Check-in</label>
					<input class="input" type="date" name="checkin">
				</div>
				<div style="flex:1">
					<label class="small">Check-out</label>
					<input class="input" type="date" name="checkout">
				</div>
			</div>

			<label class="small" style="margin-top:8px">Message (optional)</label>
			<textarea name="message" class="input" rows="3"></textarea>

			<hr>
			<p class="small">Create a resident account (so you can log in later):</p>
			<label class="small">Username *</label>
			<input class="input" name="username" required>
			<label class="small">Password *</label>
			<input class="input" name="password" type="password" required>

			<div style="margin-top:12px;display:flex;gap:8px;align-items:center">
				<button type="button" id="btn-cancel-bottom" class="btn-cancel">Cancel</button>
				<button class="btn-submit btn" type="submit">Submit Booking</button>
				<div id="booking-inline-msg" style="margin-left:auto;color:var(--dark)"></div>
			</div>
		</form>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
	const buttons = document.querySelectorAll('.btn-book');
	const bookingPanel = document.getElementById('booking-panel');
	const mainContent = document.getElementById('main-content');
	const roomSelect = document.getElementById('room_type');
	const priceDisplay = document.getElementById('price_display');
	const priceHidden = document.getElementById('price');
	const formTitle = document.getElementById('form-title');
	const btnCancel = document.getElementById('btn-cancel');
	const btnCancelBottom = document.getElementById('btn-cancel-bottom');
	const bookingImg = document.getElementById('booking-img');
	const inlineMsg = document.getElementById('booking-inline-msg');

	// map room types to image paths (adjust if your filenames differ)
	const roomImages = {
		'single': 'images/single_room.jpeg',
		'double': 'images/double_room.jpeg',
		'executive': 'images/executive_room.jpeg',
		'deluxe': 'images/deluxe_room.jpeg',
		'family': 'images/family_room.jpeg',
		'studio': 'images/studio_room.jpeg'
	};

		// amenities mapping per room type
		const roomAmenities = {
			'single': ['1 Bed', 'Free Wi-Fi', 'Shared Kitchen'],
			'double': ['2 Beds', 'Free Wi-Fi', 'Shared Bathroom'],
			'executive': ['Queen Bed', 'Workspace', 'Ensuite Bathroom'],
			'deluxe': ['King Bed', 'Air Conditioning', 'Mini Fridge'],
			'family': ['Multiple Beds', 'Sofa', 'Extra Space'],
			'studio': ['Kitchenette', 'Private Bathroom', 'Workspace']
		};

		const amenitiesList = document.getElementById('amenities-list');

		function renderAmenities(room){
			const list = roomAmenities[room.toLowerCase()] || [];
			if(!amenitiesList) return;
			amenitiesList.innerHTML = '';
			const ul = document.createElement('div');
			ul.className = 'amenities-grid';
			list.forEach(a=>{
				const it = document.createElement('div'); it.className = 'amenity'; it.innerText = a; ul.appendChild(it);
			});
			amenitiesList.appendChild(ul);
		}

	function showBooking(room, price){
		// set select
		for(let i=0;i<roomSelect.options.length;i++){
			if(roomSelect.options[i].value.toLowerCase() === room.toLowerCase()){
				roomSelect.selectedIndex = i; break;
			}
		}
		// set price
		priceDisplay.value = price || '';
		priceHidden.value = price || '';
		// set image
		const img = roomImages[room.toLowerCase()] || roomImages['single'];
		bookingImg.src = img;
		bookingImg.alt = room + ' image';
		// render amenities
		renderAmenities(room);
		// show panel
		if(mainContent) mainContent.style.display = 'none';
		bookingPanel.style.display = 'flex';
		bookingPanel.scrollIntoView({behavior:'smooth'});
		// focus
		const nameInput = bookingPanel.querySelector('input[name="name"]'); if(nameInput) nameInput.focus();
	}

	buttons.forEach(btn => {
		btn.addEventListener('click', function(e){
			const room = this.getAttribute('data-room-type');
			const price = this.getAttribute('data-price');
			showBooking(room, price);
		});
	});

	function closeBooking(){ bookingPanel.style.display = 'none'; if(mainContent) mainContent.style.display = 'block'; if(inlineMsg) inlineMsg.innerText = ''; }
	btnCancel?.addEventListener('click', closeBooking);
	btnCancelBottom?.addEventListener('click', closeBooking);

	// Auto-open form when page called with ?room=...&price=...
	try{
		const prefillRoom = '<?php echo $prefillRoom ?>';
		const prefillPrice = '<?php echo $prefillPrice ?>';
		if(prefillRoom){ showBooking(prefillRoom, prefillPrice); }
	}catch(e){ console.error('prefill error', e); }
});
</script>
</main>
</body>
</html>