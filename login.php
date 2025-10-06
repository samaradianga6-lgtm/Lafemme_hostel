<?php
session_start();
require 'connect.php';


if($_SERVER['REQUEST_METHOD']==='POST'){
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if(!$username || !$password){ $error = 'Enter username and password'; }
else{
$stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
$stmt->execute([$username]);
$u = $stmt->fetch();
if($u && password_verify($password, $u['password'])){
$_SESSION['user_id'] = $u['id'];
if($u['role']==='admin') header('Location: admin.php'); else header('Location: dashboard.php');
exit;
} else { $error = 'Invalid credentials'; }
}
}
?>

<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Login — LaFemme</title>
	<link rel="stylesheet" href="styles.css">
	<style>
		.auth-wrap{display:flex;align-items:center;justify-content:center;min-height:72vh;padding:24px}
		.auth-card{width:420px;max-width:92%}
	</style>
</head>
<body class="auth-page">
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
<main class="section">
	<div class="container auth-wrap">
				<div class="card auth-card" role="region" aria-labelledby="auth-heading">
					<div class="auth-header">
						<div class="auth-avatar" aria-hidden="true">
							<img src="images/avatar.svg" alt="Profile" />
						</div>
					</div>
					<h2 id="auth-heading" class="sr-only">Sign in</h2>
					<?php if(!empty($error)): ?><p id="auth-error" class="error"><?php echo htmlspecialchars($error) ?></p><?php endif; ?>
					<form method="post" novalidate>
						<label for="username" class="small">Username</label>
						<input id="username" name="username" class="input" required aria-required="true" <?php if(!empty($error)) echo 'aria-describedby="auth-error"'; ?>>
												<label for="password" class="small">Password</label>
												<div class="password-field">
													<input id="password" type="password" name="password" class="input" required aria-required="true">
													<button type="button" class="password-toggle" aria-label="Toggle password visibility">Show</button>
												</div>
						<div class="form-row--inline remember"><label><input type="checkbox" name="remember"> Remember me</label></div>
						<div class="form-row--inline" style="margin-top:12px;justify-content:space-between">
							<button class="btn" type="submit">Login</button>
							<div style="display:flex;gap:12px;align-items:center">
								<a class="muted-link small" href="book.php">Book a room</a>
							</div>
						</div>
					</form>
				</div>
		</div>
</main>

<script>
// Password toggle
document.addEventListener('click', function(e){
	if(e.target && e.target.classList && e.target.classList.contains('password-toggle')){
		var btn = e.target;
		var input = document.getElementById('password');
		if(!input) return;
		if(input.type === 'password'){
			input.type = 'text'; btn.textContent = 'Hide';
		} else { input.type = 'password'; btn.textContent = 'Show'; }
		input.focus();
	}
});
document.getElementById('username')?.focus();
</script>

</body>
</html>