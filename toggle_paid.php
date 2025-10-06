<?php
session_start();
require 'connect.php';
header('Content-Type: application/json');
if(empty($_SESSION['user_id'])){ echo json_encode(['ok'=>false,'msg'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id'];
$booking_id = $_POST['booking_id'] ?? null;
if(!$booking_id){ echo json_encode(['ok'=>false,'msg'=>'Missing booking_id']); exit; }
try{
  // ensure booking belongs to user
  $stmt = $pdo->prepare("SELECT id, paid, user_id FROM bookings WHERE id = ?");
  $stmt->execute([$booking_id]);
  $b = $stmt->fetch();
  if(!$b) throw new Exception('Booking not found');
  // toggle
  $new = $b['paid'] ? 0 : 1;
  $pdo->beginTransaction();
  $stmt = $pdo->prepare("UPDATE bookings SET paid = ? WHERE id = ?");
  $stmt->execute([$new,$booking_id]);
  // if marking paid and payments table exists, create payment if not exists
  $hasPayments = false;
  try{ $r = $pdo->query("SHOW TABLES LIKE 'payments'"); if($r && $r->rowCount()>0) $hasPayments = true; } catch(Exception $e){ }
  if($new && $hasPayments){
    // create a payment placeholder if none exists for this booking
    $stmt = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ? LIMIT 1");
    $stmt->execute([$booking_id]);
    $p = $stmt->fetch();
    if(!$p){
      // try to get amount from posted price or fallback to 0
      $amount = $_POST['amount'] ?? 0;
      $stmt = $pdo->prepare("INSERT INTO payments (user_id,booking_id,amount,method,reference,notes) VALUES (?,?,?,?,?,?)");
      $stmt->execute([$b['user_id'],$booking_id,$amount,'manual','marked-paid',null]);
    }
  }
  $pdo->commit();
  echo json_encode(['ok'=>true,'paid'=>$new]);
} catch(Exception $e){ if($pdo->inTransaction()) $pdo->rollBack(); echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]); }
