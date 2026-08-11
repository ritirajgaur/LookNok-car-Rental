<?php
require_once __DIR__.'/v2_common.php';
$msg='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $pdo->beginTransaction();
  $cid=(int)($_POST['customer_id']??0); $vid=(int)($_POST['vehicle_id']??0);
  if(!$cid && trim($_POST['new_customer_name']??'')){
   $code='CUS-'.date('ymdHis').rand(10,99);
   $s=q2("INSERT INTO customers(customer_code,name,nationality,passport_no,passport_expiry,licence_no,licence_expiry,phone,whatsapp,email,address,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)",
   [$code,trim($_POST['new_customer_name']),trim($_POST['nationality'])?:null,trim($_POST['passport_no'])?:null,$_POST['passport_expiry']?:null,trim($_POST['licence_no'])?:null,$_POST['licence_expiry']?:null,trim($_POST['phone'])?:null,trim($_POST['whatsapp'])?:null,trim($_POST['email'])?:null,trim($_POST['address'])?:null,trim($_POST['customer_notes'])?:null]);
   $cid=(int)$pdo->lastInsertId();
  }
  if(!$vid && trim($_POST['new_registration_no']??'')){
   $code='CAR-'.date('ymdHis').rand(10,99);
   $s=q2("INSERT INTO vehicles(vehicle_code,registration_no,make,model,year,category,ownership,partner_id,daily_rate,weekly_rate,monthly_rate,security_deposit,status,odometer,insurance_expiry,registration_expiry,road_tax_expiry,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
   [$code,trim($_POST['new_registration_no']),trim($_POST['new_make']),trim($_POST['new_model']),($_POST['new_year']?:(int)date('Y')),trim($_POST['new_category'])?:null,$_POST['new_ownership']?:'LOOKNOK',($_POST['new_partner_id']?(int)$_POST['new_partner_id']:null),(float)($_POST['new_daily_rate']??0),(float)($_POST['new_weekly_rate']??0),(float)($_POST['new_monthly_rate']??0),(float)($_POST['new_security_deposit']??0),'AVAILABLE',(int)($_POST['new_odometer']??0),$_POST['new_insurance_expiry']?:null,$_POST['new_registration_expiry']?:null,$_POST['new_road_tax_expiry']?:null,trim($_POST['new_vehicle_notes'])?:null]);
   $vid=(int)$pdo->lastInsertId();
  }
  if(!$cid || !$vid) throw new Exception('Select an existing customer and vehicle, or fill the New Customer / New Vehicle section.');
  $v=one2("SELECT * FROM vehicles WHERE id=?",[$vid]); if(!$v) throw new Exception('Vehicle not found.');
  $pickup=$_POST['pickup_datetime'];$return=$_POST['return_datetime'];
  if(strtotime($return)<=strtotime($pickup)) throw new Exception('Return date/time must be after pickup.');
  // Do not rely on the browser check: it can be bypassed. Expired bookings are
  // deliberately ignored, even if their status was not changed to COMPLETED.
  $conflict=one2("SELECT booking_no,pickup_datetime,return_datetime
                  FROM bookings
                  WHERE vehicle_id=?
                    AND status IN ('RESERVED','ACTIVE')
                    AND return_datetime > NOW()
                    AND pickup_datetime < ?
                    AND return_datetime > ?
                  ORDER BY pickup_datetime ASC
                  LIMIT 1",[$vid,$return,$pickup]);
  if($conflict){
   throw new Exception('Vehicle not available. It is already booked from '.date('d-M-Y h:i A',strtotime($conflict['pickup_datetime'])).' to '.date('d-M-Y h:i A',strtotime($conflict['return_datetime'])).'. Please select another vehicle or rental period.');
  }
  $type=$_POST['rental_type'];$rate=(float)$_POST['rate'];$amount=(float)$_POST['rental_amount'];$extra=(float)$_POST['extra_charges'];$discount=(float)$_POST['discount'];$deposit=(float)$_POST['security_deposit'];$paid=(float)$_POST['amount_paid'];
  $total=max(0,$amount+$extra-$discount);$balance=max(0,$total-$paid);
  $booking='BK-'.date('ymdHis').rand(10,99);
  q2("INSERT INTO bookings(booking_no,customer_id,vehicle_id,pickup_datetime,return_datetime,rental_type,rate,rental_amount,extra_charges,discount,security_deposit,amount_paid,balance_due,status,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
  [$booking,$cid,$vid,$pickup,$return,$type,$rate,$amount,$extra,$discount,$deposit,$paid,$balance,'RESERVED',trim($_POST['notes'])?:null]);
  $bid=(int)$pdo->lastInsertId();
  if($paid>0) q2("INSERT INTO payments(booking_id,payment_date,amount,payment_type,method,reference_no,notes) VALUES(?,?,?,?,?,?,?)",[$bid,date('Y-m-d H:i:s'),$paid,'RENTAL',$_POST['payment_method']?:'CASH',trim($_POST['reference_no'])?:null,'Initial booking payment']);
  if($deposit>0) q2("INSERT INTO payments(booking_id,payment_date,amount,payment_type,method,reference_no,notes) VALUES(?,?,?,?,?,?,?)",[$bid,date('Y-m-d H:i:s'),$deposit,'DEPOSIT',$_POST['deposit_method']?:'CASH',trim($_POST['deposit_reference'])?:null,'Security deposit received']);
  q2("UPDATE vehicles SET status='RESERVED' WHERE id=?",[$vid]);
  $pdo->commit(); header('Location:booking_new_v2.php?saved='.urlencode($booking));exit;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$customers=rows2("SELECT id,customer_code,name,nationality,passport_no,phone FROM customers ORDER BY name");
// Stored vehicle statuses can be stale after a return. Availability is checked
// by booking dates on save, so keep every non-maintenance vehicle selectable.
$vehicles=rows2("SELECT * FROM vehicles WHERE status<>'MAINTENANCE' ORDER BY registration_no");
$partners=rows2("SELECT * FROM partners ORDER BY name");
$activeBookings=rows2("SELECT id,vehicle_id,booking_no,pickup_datetime,return_datetime
                       FROM bookings
                       WHERE status IN ('RESERVED','ACTIVE')
                         AND return_datetime > NOW()
                       ORDER BY pickup_datetime");
page2('New Booking');
if(isset($_GET['saved'])) flash2('Booking '.h2($_GET['saved']).' saved successfully.');
if($error) flash2($error,'bad');
?>
<form method="post" class="form" id="bookingForm">
<h2>Customer</h2><div class="row">
<div class="field wide"><label>Existing Customer</label><select name="customer_id" id="customer_id"><option value="">-- Select Customer --</option><?php foreach($customers as $c):?><option value="<?=$c['id']?>"><?=h2($c['name'].' | '.$c['customer_code'].($c['nationality']?' | '.$c['nationality']:''))?></option><?php endforeach;?></select></div>
<div class="field"><label>New Customer Name</label><input name="new_customer_name" placeholder="Use only if new customer"></div>
<div class="field"><label>Nationality</label><input name="nationality"></div><div class="field"><label>Passport No.</label><input name="passport_no"></div><div class="field"><label>Passport Expiry</label><input type="date" name="passport_expiry"></div><div class="field"><label>Licence No.</label><input name="licence_no"></div><div class="field"><label>Licence Expiry</label><input type="date" name="licence_expiry"></div><div class="field"><label>Phone</label><input name="phone"></div><div class="field"><label>WhatsApp</label><input name="whatsapp"></div><div class="field"><label>Email</label><input type="email" name="email"></div></div>
<h2>Vehicle</h2><div class="row">
<div class="field wide"><label>Existing Vehicle</label><select name="vehicle_id" id="vehicle_id"><option value="">-- Select Vehicle --</option><?php foreach($vehicles as $v):?><option value="<?=$v['id']?>" data-daily="<?=$v['daily_rate']?>" data-weekly="<?=$v['weekly_rate']?>" data-monthly="<?=$v['monthly_rate']?>" data-deposit="<?=$v['security_deposit']?>"><?=h2($v['registration_no'].' | '.$v['make'].' '.$v['model'].' | '.$v['ownership'])?></option><?php endforeach;?></select></div>
<div class="field"><label>New Registration No.</label><input name="new_registration_no"></div><div class="field"><label>Make</label><input name="new_make"></div><div class="field"><label>Model</label><input name="new_model"></div><div class="field"><label>Year</label><input type="number" name="new_year" value="<?=date('Y')?>"></div><div class="field"><label>Category</label><input name="new_category" placeholder="Small / SUV / MPV"></div><div class="field"><label>Ownership</label><select name="new_ownership"><option value="LOOKNOK">LookNok</option><option value="PARTNER">Partner</option></select></div><div class="field"><label>Partner (for new vehicle)</label><select name="new_partner_id"><option value="">-- None --</option><?php foreach($partners as $p):?><option value="<?=$p['id']?>"><?=h2($p['name'].' | '.$p['partner_code'])?></option><?php endforeach;?></select></div><div class="field"><label>Daily Rate</label><input type="number" step=".01" name="new_daily_rate"></div><div class="field"><label>Weekly Rate</label><input type="number" step=".01" name="new_weekly_rate"></div><div class="field"><label>Monthly Rate</label><input type="number" step=".01" name="new_monthly_rate"></div></div>
<h2>Rental</h2><div class="row">
<div class="field"><label>Pickup</label><input type="datetime-local" name="pickup_datetime" id="pickup" required value="<?=date('Y-m-d\TH:i')?>"></div>
<div class="field"><label>Return</label><input type="datetime-local" name="return_datetime" id="return" required></div>
<div class="field"><label>Rental Type</label><select name="rental_type" id="rtype"><option value="DAILY">Daily</option><option value="WEEKLY">Weekly</option><option value="MONTHLY">Monthly</option></select></div>
<div class="field"><label>Rate</label><input type="number" step=".01" name="rate" id="rate" value="0"></div>
<div class="field"><label>Rental Amount</label><input type="number" step=".01" name="rental_amount" id="rental_amount" value="0"></div>
<div class="field"><label>Extra Charges</label><input type="number" step=".01" name="extra_charges" id="extra" value="0"></div>
<div class="field"><label>Discount</label><input type="number" step=".01" name="discount" id="discount" value="0"></div>
<div class="field"><label>Security Deposit</label><input type="number" step=".01" name="security_deposit" id="deposit" value="0"></div>
<div class="field"><label>Amount Paid</label><input type="number" step=".01" name="amount_paid" id="paid" value="0"></div>
<div class="field"><label>Balance Due</label><input type="number" step=".01" id="balance" value="0" readonly></div>
<div class="field"><label>Payment Method</label><select name="payment_method"><option value="CASH">Cash</option><option value="BANK">Bank Transfer</option><option value="CARD">Card</option><option value="PROMPTPAY">PromptPay</option></select></div>
<div class="field"><label>Deposit Method</label><select name="deposit_method"><option value="CASH">Cash</option><option value="BANK">Bank Transfer</option><option value="CARD">Card</option><option value="PROMPTPAY">PromptPay</option></select></div>
</div><div class="field"><label>Notes</label><textarea name="notes"></textarea></div><div id="availabilityMessage" class="muted" aria-live="polite"></div><button class="btn primary" type="submit">Save Booking</button></form>
<script>
const veh=document.getElementById('vehicle_id'),rt=document.getElementById('rtype'),rate=document.getElementById('rate'),dep=document.getElementById('deposit'),amt=document.getElementById('rental_amount'),extra=document.getElementById('extra'),disc=document.getElementById('discount'),paid=document.getElementById('paid'),bal=document.getElementById('balance'),pick=document.getElementById('pickup'),ret=document.getElementById('return');
const activeBookings=<?=json_encode($activeBookings,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const currentBookingId=0;
const availabilityMessage=document.getElementById('availabilityMessage');
function sel(){let o=veh.options[veh.selectedIndex];if(!o||!o.dataset.daily)return;let k=rt.value.toLowerCase();rate.value=o.dataset[k]||0;dep.value=o.dataset.deposit||0;calc();}
function calc(){let a=+rate.value, p=new Date(pick.value), r=new Date(ret.value);let days=(r-p)/86400000;if(!isFinite(days)||days<=0){amt.value=0;bal.value=0;return;}let n=rt.value==='DAILY'?Math.ceil(days):rt.value==='WEEKLY'?Math.ceil(days/7):Math.ceil(days/30);amt.value=(a*n).toFixed(2);bal.value=Math.max(0,+amt.value + +extra.value - +disc.value - +paid.value).toFixed(2);}
function fmt(value){return new Date(value.replace(' ','T')).toLocaleString(undefined,{day:'2-digit',month:'short',year:'numeric',hour:'numeric',minute:'2-digit'});}
function bookingConflict(){
 const vehicleId=Number(veh.value),start=new Date(pick.value),end=new Date(ret.value);
 if(!vehicleId||isNaN(start)||isNaN(end)||end<=start){availabilityMessage.textContent='';return null;}
 const conflict=activeBookings.find(b=>Number(b.vehicle_id)===vehicleId&&Number(b.id)!==currentBookingId&&new Date(b.pickup_datetime.replace(' ','T'))<end&&new Date(b.return_datetime.replace(' ','T'))>start);
 if(conflict) availabilityMessage.textContent='Vehicle not available: already booked from '+fmt(conflict.pickup_datetime)+' to '+fmt(conflict.return_datetime)+'.';
 else availabilityMessage.textContent='Vehicle available for the selected rental period.';
 return conflict;
}
veh.onchange=()=>{sel();bookingConflict();};rt.onchange=sel;[rate,extra,disc,paid].forEach(x=>x.addEventListener('input',calc));[pick,ret].forEach(x=>x.addEventListener('input',()=>{calc();bookingConflict();}));
document.getElementById('bookingForm').addEventListener('submit',function(e){const conflict=bookingConflict();if(conflict){e.preventDefault();alert('Vehicle Not Available\n\nThis vehicle is already booked from '+fmt(conflict.pickup_datetime)+' to '+fmt(conflict.return_datetime)+'.\n\nPlease select another vehicle or choose a different rental period.');}});
</script>
<?php end2();?>
