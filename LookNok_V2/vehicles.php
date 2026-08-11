<?php require_once __DIR__.'/common.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['do']??'')==='delete'){
  $id=(int)($_POST['id']??0);
  try{
   $inUse=one("SELECT id FROM bookings WHERE vehicle_id=? LIMIT 1",[$id]);
   if($inUse) throw new Exception('Cannot delete this vehicle - it has bookings on record. Consider setting it to Maintenance instead.');
   q('DELETE FROM vehicles WHERE id=?',[$id]);
   header('Location:vehicles.php?deleted=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }else{
  try{
   $reg=strtoupper(trim($_POST['registration_no']??''));$make=trim($_POST['make']??'');$model=trim($_POST['model']??'');
   if(!$reg||!$make||!$model)throw new Exception('Registration, make, and model are required.');
   $ownership=($_POST['ownership']??'LOOKNOK')==='PARTNER'?'PARTNER':'LOOKNOK';
   $partnerId=($ownership==='PARTNER'&&!empty($_POST['partner_id']))?(int)$_POST['partner_id']:null;
   q('INSERT INTO vehicles(vehicle_code,registration_no,make,model,year,category,ownership,partner_id,daily_rate,weekly_rate,monthly_rate,security_deposit,odometer,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
   ['CAR-'.date('ymdHis').rand(10,99),$reg,$make,$model,$_POST['year']?:null,trim($_POST['category']??'')?:null,$ownership,$partnerId,(float)$_POST['daily_rate'],(float)$_POST['weekly_rate'],(float)$_POST['monthly_rate'],(float)$_POST['security_deposit'],(int)$_POST['odometer'],trim($_POST['notes']??'')?:null]);
   header('Location:vehicles.php?saved=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }
}
$filter=$_GET['filter']??'';
$where='1=1';
if($filter==='available')$where="status='AVAILABLE'";
elseif($filter==='maintenance')$where="status='MAINTENANCE'";
elseif($filter==='partner')$where="ownership='PARTNER'";
$titles=['available'=>'Available Vehicles','maintenance'=>'Vehicles in Maintenance','partner'=>'Partner Vehicles'];
$title=$titles[$filter]??'Vehicles';
$list=rows("SELECT v.*,p.name partner_name FROM vehicles v LEFT JOIN partners p ON p.id=v.partner_id WHERE $where ORDER BY v.registration_no");
$partners=rows('SELECT * FROM partners ORDER BY name');
page($title);
if(isset($_GET['saved']))flash('Vehicle saved.');
if(isset($_GET['deleted']))flash('Vehicle deleted.');
if($error)flash($error,'bad');
?><div class="form"><h2>Add Vehicle</h2><form method="post"><div class="row"><div class="field"><label>Registration No.</label><input name="registration_no" required></div><div class="field"><label>Make</label><input name="make" required></div><div class="field"><label>Model</label><input name="model" required></div><div class="field"><label>Year</label><input type="number" name="year"></div><div class="field"><label>Category</label><input name="category"></div><div class="field"><label>Ownership</label><select name="ownership" id="ownership"><option value="LOOKNOK">LookNok</option><option value="PARTNER">Partner</option></select></div><div class="field"><label>Partner</label><select name="partner_id" id="partner_id"><option value="">-- None --</option><?php foreach($partners as $p):?><option value="<?=$p['id']?>"><?=e($p['name'])?></option><?php endforeach;?></select></div><div class="field"><label>Daily Rate</label><input type="number" step=".01" name="daily_rate" value="0"></div><div class="field"><label>Weekly Rate</label><input type="number" step=".01" name="weekly_rate" value="0"></div><div class="field"><label>Monthly Rate</label><input type="number" step=".01" name="monthly_rate" value="0"></div><div class="field"><label>Security Deposit</label><input type="number" step=".01" name="security_deposit" value="0"></div><div class="field"><label>Odometer</label><input type="number" name="odometer" value="0"></div></div><button class="btn primary">Save Vehicle</button></form></div>
<div class="section"><h2><?=e($title)?></h2>
<?php if($filter):?><a class="btn" href="vehicles.php">All Vehicles</a><?php endif;?>
<table class="table"><tr><th>Registration</th><th>Vehicle</th><th>Ownership</th><th>Rates</th><th>Deposit</th><th>Status</th><th>Actions</th></tr><?php foreach($list as $x):$badgeClass=$x['status']==='MAINTENANCE'?'bad':($x['status']==='AVAILABLE'?'good':'warn');?><tr><td><?=e($x['registration_no'])?></td><td><?=e($x['make'].' '.$x['model'])?></td><td><?=e($x['ownership']==='PARTNER'?('Partner'.($x['partner_name']?' - '.$x['partner_name']:'')):'LookNok')?></td><td><?=money($x['daily_rate'])?> / day</td><td><?=money($x['security_deposit'])?></td><td><span class="badge <?=$badgeClass?>"><?=e($x['status'])?></span></td><td><a class="btn smallbtn" href="vehicle_edit.php?id=<?=$x['id']?>">Edit</a> <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this vehicle? This cannot be undone.');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="btn smallbtn bad">Delete</button></form></td></tr><?php endforeach;?></table></div>
<script>const own=document.getElementById('ownership'),pid=document.getElementById('partner_id');function syncPartner(){pid.closest('.field').style.display=own.value==='PARTNER'?'':'none';}own.onchange=syncPartner;syncPartner();</script>
<?php endpage();?>
