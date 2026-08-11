<?php
require_once __DIR__.'/v2_common.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $bookingId=(int)($_POST['booking_id']??0);
  $amount=round((float)($_POST['amount']??0),2);
  $method=trim($_POST['method']??'CASH');
  $reference=trim($_POST['reference_no']??'');
  $notes=trim($_POST['notes']??'');
  $allowedMethods=['CASH','BANK','CARD','PROMPTPAY'];
  if(!$bookingId || $amount<=0) throw new Exception('Choose a booking and enter a payment greater than zero.');
  if(!in_array($method,$allowedMethods,true)) throw new Exception('Choose a valid payment method.');
  $pdo->beginTransaction();
  $booking=one2("SELECT id,booking_no,amount_paid,balance_due,status FROM bookings WHERE id=? FOR UPDATE",[$bookingId]);
  if(!$booking) throw new Exception('Booking not found.');
  if($booking['status']==='CANCELLED') throw new Exception('A payment cannot be recorded against a cancelled booking.');
  $due=round((float)$booking['balance_due'],2);
  if($due<=0) throw new Exception('This booking has no rental balance due.');
  if($amount>$due+0.004) throw new Exception('Payment cannot be greater than the outstanding rental balance of '.m2($due).'.');
  q2("INSERT INTO payments(booking_id,payment_date,amount,payment_type,method,reference_no,notes) VALUES(?,?,?,?,?,?,?)",[$bookingId,date('Y-m-d H:i:s'),$amount,'RENTAL',$method,$reference?:null,$notes?:'Rental balance payment']);
  q2("UPDATE bookings SET amount_paid=ROUND(amount_paid+?,2), balance_due=ROUND(GREATEST(0,balance_due-?),2) WHERE id=?",[$amount,$amount,$bookingId]);
  $pdo->commit();
  header('Location: payments_v2.php?saved='.urlencode($booking['booking_no'])); exit;
 }catch(Throwable $e){if($pdo->inTransaction()) $pdo->rollBack();$error=$e->getMessage();}
}
$today=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_type='RENTAL' AND payment_date>=CURDATE() AND payment_date<CURDATE()+INTERVAL 1 DAY")->fetchColumn();
$month=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_type='RENTAL' AND payment_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01') AND payment_date<CURDATE()+INTERVAL 1 DAY")->fetchColumn();
$outstanding=(float)$pdo->query("SELECT COALESCE(SUM(balance_due),0) FROM bookings WHERE status IN ('RESERVED','ACTIVE')")->fetchColumn();
$deposits=(float)$pdo->query("SELECT COALESCE(SUM(CASE WHEN payment_type='DEPOSIT' THEN amount WHEN payment_type='REFUND' THEN -amount ELSE 0 END),0) FROM payments")->fetchColumn();
$bookings=rows2("SELECT b.id,b.booking_no,b.pickup_datetime,b.return_datetime,b.amount_paid,b.balance_due,b.status,c.name AS customer_name,v.registration_no,v.make,v.model FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id WHERE b.status<>'CANCELLED' AND b.balance_due>0 ORDER BY b.pickup_datetime DESC, b.id DESC");
$history=rows2("SELECT p.*,b.booking_no,c.name AS customer_name,v.registration_no,v.make,v.model FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN customers c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id ORDER BY p.payment_date DESC,p.id DESC LIMIT 250");
$selectedBooking=(int)($_GET['booking_id']??0);
page2('Payment Dashboard');
if(isset($_GET['saved'])) flash2('Payment for booking '.h2($_GET['saved']).' recorded successfully.');
if($error) flash2($error,'bad');
?>
<div class="grid">
<div class="card"><div class="muted">Today's Collection</div><div class="metric"><?=m2($today)?></div><div class="muted">Rental payments only</div></div>
<div class="card"><div class="muted">This Month</div><div class="metric"><?=m2($month)?></div><div class="muted">Rental payments only</div></div>
<div class="card"><div class="muted">Outstanding Rentals</div><div class="metric"><?=m2($outstanding)?></div></div>
<div class="card"><div class="muted">Security Deposits Held</div><div class="metric"><?=m2($deposits)?></div><div class="muted">Deposits less refunds</div></div>
</div>
<div class="section" id="record-payment"><h2>Record Payment</h2>
<form method="post" class="form"><div class="row">
<div class="field wide"><label>Booking with Balance Due</label><select name="booking_id" required><option value="">-- Select Booking --</option><?php foreach($bookings as $b):?><option value="<?=$b['id']?>" <?=$selectedBooking===(int)$b['id']?'selected':''?>><?=h2($b['booking_no'].' | '.$b['customer_name'].' | '.$b['registration_no'].' | Due: '.m2($b['balance_due']))?></option><?php endforeach;?></select></div>
<div class="field"><label>Amount</label><input type="number" name="amount" min="0.01" step="0.01" required></div>
<div class="field"><label>Method</label><select name="method"><option value="CASH">Cash</option><option value="BANK">Bank Transfer</option><option value="CARD">Card</option><option value="PROMPTPAY">PromptPay</option></select></div>
<div class="field"><label>Reference No.</label><input name="reference_no" maxlength="100"></div>
</div><div class="field"><label>Notes</label><textarea name="notes"></textarea></div><button type="submit" class="btn primary">Record Rental Payment</button></form></div>
<div class="section"><h2>Transaction History</h2><table class="table"><tr><th>Date</th><th>Booking</th><th>Customer</th><th>Vehicle</th><th>Payment Type</th><th>Amount</th><th>Method</th><th>Action</th></tr>
<?php foreach($history as $p):?><tr><td><?=h2(date('d-M-Y h:i A',strtotime($p['payment_date'])))?></td><td><?=h2($p['booking_no'])?></td><td><?=h2($p['customer_name'])?></td><td><?=h2($p['registration_no'].' - '.$p['make'].' '.$p['model'])?></td><td><span class="badge <?=in_array($p['payment_type'],['REFUND'],true)?'warn':'good'?>"><?=h2($p['payment_type'])?></span></td><td><?=m2($p['amount'])?></td><td><?=h2($p['method'])?><?=!empty($p['reference_no'])?' · '.h2($p['reference_no']):''?></td><td><a class="btn" href="payments_v2.php?booking_id=<?=$p['booking_id']?>#record-payment">Record Payment</a></td></tr><?php endforeach; if(!$history):?><tr><td colspan="8" class="muted">No payment transactions yet.</td></tr><?php endif;?></table></div>
<?php end2();?>
