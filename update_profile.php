<?php
session_start();
require 'connect.php';
header('Content-Type: application/json');
if(empty($_SESSION['user_id'])){ echo json_encode(['ok'=>false,'msg'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id'];

// collect and validate
$name = trim($_POST['name'] ?? '');
$username = trim($_POST['username'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
if(!$name || !$username || !$phone){ echo json_encode(['ok'=>false,'msg'=>'Please fill required fields']); exit; }
try{
    // check username uniqueness (exclude current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username,$uid]);
    if($stmt->fetch()){ echo json_encode(['ok'=>false,'msg'=>'Username already taken']); exit; }

    if($password){
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET name=?, username=?, phone=?, password=? WHERE id = ?");
        $stmt->execute([$name,$username,$phone,$hash,$uid]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name=?, username=?, phone=? WHERE id = ?");
        $stmt->execute([$name,$username,$phone,$uid]);
    }
    echo json_encode(['ok'=>true,'msg'=>'Profile updated']);
} catch(Exception $e){ echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]); }
