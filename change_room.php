<?php
session_start();
require 'connect.php';
header('Content-Type: application/json');
if(empty($_SESSION['user_id'])){ echo json_encode(['ok'=>false,'msg'=>'Not authenticated']); exit; }
$uid = $_SESSION['user_id'];
$booking_id = $_POST['booking_id'] ?? null;
$new_type = $_POST['new_type'] ?? null;
if(!$booking_id || !$new_type){ echo json_encode(['ok'=>false,'msg'=>'Missing parameters']); exit; }
try{
  // verify booking belongs to user
  $stmt = $pdo->prepare("SELECT id,room_type FROM bookings WHERE id = ? AND user_id = ?");
  $stmt->execute([$booking_id,$uid]);
  $b = $stmt->fetch();
  if(!$b) throw new Exception('Booking not found');

  $pdo->beginTransaction();
  // if rooms table exists, adjust availability
  $hasRooms = false;
  try{ $r = $pdo->query("SHOW TABLES LIKE 'rooms'"); if($r && $r->rowCount()>0) $hasRooms = true; } catch(Exception $e){ }
  if($hasRooms){
    // increase old room available
    $stmt = $pdo->prepare("UPDATE rooms SET available = available + 1 WHERE type = ?");
    $stmt->execute([$b['room_type']]);
    // lock and decrement new room
    $stmt = $pdo->prepare("SELECT available FROM rooms WHERE type = ? FOR UPDATE");
    $stmt->execute([$new_type]);
    $row = $stmt->fetch();
    if(!$row) throw new Exception('New room type not found');
    if((int)$row['available'] <= 0) throw new Exception('No available rooms for selected type');
    $stmt = $pdo->prepare("UPDATE rooms SET available = available - 1 WHERE type = ?");
    $stmt->execute([$new_type]);
  }
  // update booking
  $stmt = $pdo->prepare("UPDATE bookings SET room_type = ? WHERE id = ?");
  $stmt->execute([$new_type,$booking_id]);
  $pdo->commit();
  echo json_encode(['ok'=>true,'msg'=>'Room changed successfully','new_type'=>$new_type]);
} catch(Exception $e){ if($pdo->inTransaction()) $pdo->rollBack(); echo json_encode(['ok'=>false,'msg'=>$e->getMessage()]); }
