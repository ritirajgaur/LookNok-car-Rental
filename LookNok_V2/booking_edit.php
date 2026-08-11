<?php
require_once __DIR__.'/v2_common.php';
sync_booking_statuses($pdo);

$id=(int)($_GET['id']??$_POST['id']??0);
if(!$id){header('Location:bookings.php');exit;}

$booking=one2("SELECT * FROM bookings WHERE id=?",[$id]);
if(!$booking){page2('Edit Booking');flash2('Booking not found.','bad');echo '<a class="btn" href="bookings.php">Back to Bookings</a>';end2();exit;}
if(!in_array($booking['status'],['RESERVED','ACTIVE'],true)){
 page2('Edit Booking');
 flash2('This booking is '.h2($booking['status']).' and can no longer be edited.','bad');
 echo '<a class="btn" href="bookings.php">Back to Bookings</a>';
 end2();exit;
}

$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $pdo->beginTransaction();
  $cid=(int)($_POST['customer_id']??0);
  $vid=(int)($_POST['vehicle_id']??0);
  if(!$cid||!$vid) throw new Exception('Select a customer and a vehicle.');
  $v=one2("SELECT * FROM vehicles WHERE id=?",[$vid]); if(!$v) throw new Exception('Vehicle not found.');
  $pickup=$_POST['pickup_datetime'];$return=$_POST['return_datetime'];
  if(strtotime($return)<=strtotime($pickup)) throw new Exception('Return date/time must be after pickup.');

  $conflict=one2("SELECT booking_no,pickup_datetime,return_datetime
                  FROM bookings
                  WHERE vehicle_id=?
                    AND status IN ('RESERVED','ACTIVE')
                    AND return_datetime > NOW()
                    AND pickup_datetime < ?
                    AND return_datetime > ?
                    AND id <> ?
                  ORDER BY pickup_datetime ASC
                  LIMIT 1",[$vid,$return,$pickup,$id]);
  if($conflict){
   throw new Exception('Vehicle not available. It is already booked from '.date('d-M-Y h:i A',strtotime($conflict['pickup_datetime'])).' to '.date('d-M-Y h:i A',strtotime($conflict['return_datetime'])).'. Please select another vehicle or rental period.');
  }

  $type=$_POST['rental_type'];$rate=(float)$_POST['rate'];$amount=(float)$_POST['rental_amount'];$extra=(float)$_POST['extra_charges'];$discount=(float)$_POST['discount'];
  // amount_paid is intentionally not editable here - it's controlled by
  // actual payment records in payments_v2.php, not typed over.
  $paid=(float)$booking['amount_paid'];
  $total=max(0,$amount+$extra-$discount);$balance=max(0,$total-$paid);

  q2("UPDATE bookings SET customer_id=?,vehicle_id=?,pickup_datetime=?,return_datetime=?,rental_type=?,rate=?,rental_amount=?,extra_charges=?,discount=?,balance_due=?,notes=? WHERE id=?",
  [$cid,$vid,$pickup,$return,$type,$rate,$amount,$extra,$discount,$balance,trim($_POST['notes'])?:null,$id]);

  // Vehicle may have changed, or dates moved - re-derive status for every
  // vehicle rather than guessing which ones were touched.
  sync_booking_statuses($pdo);

  $pdo->commit();
  header('Location:bookings.php?saved='.urlencode($booking['booking_no']));exit;
 }catch(Throwable $e){
  if($pdo->inTransaction())$pdo->rollBack();
  $error=$e->getMessage();
  // Keep the just-submitted values on screen instead of reloading stale ones.
  $booking=array_merge($booking,$_POST);
 }
}

$customers=rows2("SELECT id,customer_code,name,nationality FROM customers ORDER BY name");
$vehicles=rows2("SELECT * FROM vehicles WHERE status<>'MAINTENANCE' OR id=? ORDER BY registration_no",[$booking['vehicle_id']]);
$activeBookings=rows2("SELECT id,vehicle_id,booking_no,pickup_datetime,return_datetime
                       FROM bookings
                       WHERE status IN ('RESERVED','ACTIVE')
                         AND return_datetime > NOW()
                       ORDER BY pickup_datetime");
page2('Edit Booking '.$booking['booking_no']);
if($error) flash2($error,'bad');
?>
<form method="post" class="form" id="bookingForm">
<input type="hidden" name="id" value="<?=(int)$id?>">
<h2>Customer</h2><div class="row">
<div class="field wide"><label>Customer</label><select name="customer_id" id="customer_id" required><?php foreach($customers as $c):?><option value="<?=$c['id']?>" <?=$c['id']==$booking['customer_id']?'selected':''?>><?=h2($c['name'].' | '.$c['customer_code'].($c['nationality']?' | '.$c['nationality']:''))?></option><?php endforeach;?></select></div>
</div>
<h2>Vehicle</h2><div class="row">
<div class="field wide"><label>Vehicle</label><select name="vehicle_id" id="vehicle_id" required><?php foreach($vehicles as $v):?><option value="<?=$v['id']?>" data-daily="<?=$v['daily_rate']?>" data-weekly="<?=$v['weekly_rate']?>" data-monthly="<?=$v['monthly_rate']?>" <?=$v['id']==$booking['vehicle_id']?'selected':''?>><?=h2($v['registration_no'].' | '.$v['make'].' '.$v['model'].' | '.$v['ownership'])?></option><?php endforeach;?></select></div>
</div>
<h2>Rental</h2><div class="row">
<div class="field"><label>Pickup</label><input type="datetime-local" name="pickup_datetime" id="pickup" required value="<?=date('Y-m-d\TH:i',strtotime($booking['pickup_datetime']))?>"></div>
<div class="field"><label>Return</label><input type="datetime-local" name="return_datetime" id="return" required value="<?=date('Y-m-d\TH:i',strtotime($booking['return_datetime']))?>"></div>
<div class="field"><label>Rental Type</label><select name="rental_type" id="rtype"><?php foreach(['DAILY'=>'Daily','WEEKLY'=>'Weekly','MONTHLY'=>'Monthly'] as $k=>$lbl):?><option value="<?=$k?>" <?=$booking['rental_type']===$k?'selected':''?>><?=$lbl?></option><?php endforeach;?></select></div>
<div class="field"><label>Rate</label><input type="number" step=".01" name="rate" id="rate" value="<?=h2($booking['rate'])?>"></div>
<div class="field"><label>Rental Amount</label><input type="number" step=".01" name="rental_amount" id="rental_amount" value="<?=h2($booking['rental_amount'])?>"></div>
<div class="field"><label>Extra Charges</label><input type="number" step=".01" name="extra_charges" id="extra" value="<?=h2($booking['extra_charges'])?>"></div>
<div class="field"><label>Discount</label><input type="number" step=".01" name="discount" id="discount" value="<?=h2($booking['discount'])?>"></div>
<div class="field"><label>Amount Paid</label><input type="number" step=".01" value="<?=h2($booking['amount_paid'])?>" readonly></div>
<div class="field"><label>Balance Due</label><input type="number" step=".01" id="balance" value="<?=h2($booking['balance_due'])?>" readonly></div>
</div>
<div class="field"><label>Notes</label><textarea name="notes"><?=h2($booking['notes'])?></textarea></div>
<div id="availabilityMessage" class="muted" aria-live="polite"></div>
<p class="muted">To record a payment or refund, use the <a href="payments_v2.php">Payments</a> page - it isn't edited here.</p>
<button class="btn primary" type="submit">Save Changes</button>
<a class="btn" href="bookings.php">Cancel</a>
</form>
<script>
const veh=document.getElementById('vehicle_id'),rt=document.getElementById('rtype'),rate=document.getElementById('rate'),amt=document.getElementById('rental_amount'),extra=document.getElementById('extra'),disc=document.getElementById('discount'),bal=document.getElementById('balance'),pick=document.getElementById('pickup'),ret=document.getElementById('return');
const paidAmount=<?=json_encode((float)$booking['amount_paid'])?>;
const activeBookings=<?=json_encode($activeBookings,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const currentBookingId=<?=json_encode((int)$id)?>;
const availabilityMessage=document.getElementById('availabilityMessage');
function calc(){let a=+rate.value,p=new Date(pick.value),r=new Date(ret.value);let days=(r-p)/86400000;if(!isFinite(days)||days<=0)return;let n=rt.value==='DAILY'?Math.ceil(days):rt.value==='WEEKLY'?Math.ceil(days/7):Math.ceil(days/30);amt.value=(a*n).toFixed(2);bal.value=Math.max(0,+amt.value + +extra.value - +disc.value - paidAmount).toFixed(2);}
function fmt(value){return new Date(value.replace(' ','T')).toLocaleString(undefined,{day:'2-digit',month:'short',year:'numeric',hour:'numeric',minute:'2-digit'});}
function bookingConflict(){
 const vehicleId=Number(veh.value),start=new Date(pick.value),end=new Date(ret.value);
 if(!vehicleId||isNaN(start)||isNaN(end)||end<=start){availabilityMessage.textContent='';return null;}
 const conflict=activeBookings.find(b=>Number(b.vehicle_id)===vehicleId&&Number(b.id)!==currentBookingId&&new Date(b.pickup_datetime.replace(' ','T'))<end&&new Date(b.return_datetime.replace(' ','T'))>start);
 if(conflict) availabilityMessage.textContent='Vehicle not available: already booked from '+fmt(conflict.pickup_datetime)+' to '+fmt(conflict.return_datetime)+'.';
 else availabilityMessage.textContent='Vehicle available for the selected rental period.';
 return conflict;
}
veh.onchange=bookingConflict;rt.onchange=calc;[rate,extra,disc].forEach(x=>x.addEventListener('input',calc));[pick,ret].forEach(x=>x.addEventListener('input',()=>{calc();bookingConflict();}));
document.getElementById('bookingForm').addEventListener('submit',function(e){const conflict=bookingConflict();if(conflict){e.preventDefault();alert('Vehicle Not Available\n\nThis vehicle is already booked from '+fmt(conflict.pickup_datetime)+' to '+fmt(conflict.return_datetime)+'.\n\nPlease select another vehicle or choose a different rental period.');}});
</script>
<?php end2();?>
