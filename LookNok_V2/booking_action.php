<?php
require_once __DIR__.'/v2_common.php';

if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:bookings.php');exit;}

$id=(int)($_POST['id']??0);
$action=$_POST['action']??'';

if(!$id||!in_array($action,['complete','cancel'],true)){
 header('Location:bookings.php?err='.urlencode('Invalid request.'));exit;
}

try{
 $pdo->beginTransaction();
 // Lock the row so a double-click / concurrent action can't apply twice.
 $b=one2("SELECT * FROM bookings WHERE id=? FOR UPDATE",[$id]);
 if(!$b) throw new Exception('Booking not found.');
 if(!in_array($b['status'],['RESERVED','ACTIVE'],true)){
  throw new Exception('Only reserved or active bookings can be updated.');
 }

 $newStatus = $action==='complete' ? 'COMPLETED' : 'CANCELLED';
 q2("UPDATE bookings SET status=? WHERE id=?",[$newStatus,$id]);

 // Re-derive vehicle status from whatever bookings remain live right now,
 // rather than assuming this was the only booking on the vehicle.
 sync_booking_statuses($pdo);

 $pdo->commit();
 $param = $action==='complete' ? 'completed=1' : 'cancelled=1';
 header('Location:bookings.php?'.$param);exit;
}catch(Throwable $e){
 if($pdo->inTransaction())$pdo->rollBack();
 header('Location:bookings.php?err='.urlencode($e->getMessage()));exit;
}
