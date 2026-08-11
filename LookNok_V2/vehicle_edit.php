<?php require_once __DIR__.'/common.php';
$id=(int)($_GET['id']??$_POST['id']??0);
if(!$id){header('Location:vehicles.php');exit;}
$v=one('SELECT * FROM vehicles WHERE id=?',[$id]);
if(!$v){page('Edit Vehicle');flash('Vehicle not found.','bad');echo '<a class="btn" href="vehicles.php">Back to Vehicles</a>';endpage();exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $reg=strtoupper(trim($_POST['registration_no']??''));$make=trim($_POST['make']??'');$model=trim($_POST['model']??'');
  if(!$reg||!$make||!$model)throw new Exception('Registration, make, and model are required.');
  $ownership=($_POST['ownership']??'LOOKNOK')==='PARTNER'?'PARTNER':'LOOKNOK';
  $partnerId=($ownership==='PARTNER'&&!empty($_POST['partner_id']))?(int)$_POST['partner_id']:null;
  $status=in_array($_POST['status']??'',['AVAILABLE','RESERVED','ACTIVE','MAINTENANCE'],true)?$_POST['status']:$v['status'];
  q('UPDATE vehicles SET registration_no=?,make=?,model=?,year=?,category=?,ownership=?,partner_id=?,daily_rate=?,weekly_rate=?,monthly_rate=?,security_deposit=?,status=?,odometer=?,insurance_expiry=?,registration_expiry=?,road_tax_expiry=?,notes=? WHERE id=?',
  [$reg,$make,$model,$_POST['year']?:null,trim($_POST['category']??'')?:null,$ownership,$partnerId,(float)$_POST['daily_rate'],(float)$_POST['weekly_rate'],(float)$_POST['monthly_rate'],(float)$_POST['security_deposit'],$status,(int)$_POST['odometer'],$_POST['insurance_expiry']?:null,$_POST['registration_expiry']?:null,$_POST['road_tax_expiry']?:null,trim($_POST['notes']??'')?:null,$id]);
  header('Location:vehicles.php?saved=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();$v=array_merge($v,$_POST);}
}
$partners=rows('SELECT * FROM partners ORDER BY name');
page('Edit Vehicle');
if($error)flash($error,'bad');
?>
<div class="form"><form method="post">
<input type="hidden" name="id" value="<?=$id?>">
<div class="row">
<div class="field"><label>Registration No.</label><input name="registration_no" value="<?=e($v['registration_no'])?>" required></div>
<div class="field"><label>Make</label><input name="make" value="<?=e($v['make'])?>" required></div>
<div class="field"><label>Model</label><input name="model" value="<?=e($v['model'])?>" required></div>
<div class="field"><label>Year</label><input type="number" name="year" value="<?=e($v['year'])?>"></div>
<div class="field"><label>Category</label><input name="category" value="<?=e($v['category'])?>"></div>
<div class="field"><label>Ownership</label><select name="ownership" id="ownership"><option value="LOOKNOK" <?=$v['ownership']==='LOOKNOK'?'selected':''?>>LookNok</option><option value="PARTNER" <?=$v['ownership']==='PARTNER'?'selected':''?>>Partner</option></select></div>
<div class="field"><label>Partner</label><select name="partner_id" id="partner_id"><option value="">-- None --</option><?php foreach($partners as $p):?><option value="<?=$p['id']?>" <?=$v['partner_id']==$p['id']?'selected':''?>><?=e($p['name'])?></option><?php endforeach;?></select></div>
<div class="field"><label>Daily Rate</label><input type="number" step=".01" name="daily_rate" value="<?=e($v['daily_rate'])?>"></div>
<div class="field"><label>Weekly Rate</label><input type="number" step=".01" name="weekly_rate" value="<?=e($v['weekly_rate'])?>"></div>
<div class="field"><label>Monthly Rate</label><input type="number" step=".01" name="monthly_rate" value="<?=e($v['monthly_rate'])?>"></div>
<div class="field"><label>Security Deposit</label><input type="number" step=".01" name="security_deposit" value="<?=e($v['security_deposit'])?>"></div>
<div class="field"><label>Odometer</label><input type="number" name="odometer" value="<?=e($v['odometer'])?>"></div>
<div class="field"><label>Status</label><select name="status"><?php foreach(['AVAILABLE','RESERVED','ACTIVE','MAINTENANCE'] as $s):?><option value="<?=$s?>" <?=$v['status']===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select></div>
<div class="field"><label>Insurance Expiry</label><input type="date" name="insurance_expiry" value="<?=e($v['insurance_expiry'])?>"></div>
<div class="field"><label>Registration Expiry</label><input type="date" name="registration_expiry" value="<?=e($v['registration_expiry'])?>"></div>
<div class="field"><label>Road Tax Expiry</label><input type="date" name="road_tax_expiry" value="<?=e($v['road_tax_expiry'])?>"></div>
</div>
<div class="field"><label>Notes</label><textarea name="notes"><?=e($v['notes'])?></textarea></div>
<p class="muted">Setting status to Available/Active/Reserved by hand is normally not needed - Bookings keeps this in sync automatically. Use Maintenance to take a car out of service.</p>
<button class="btn primary">Save Changes</button> <a class="btn" href="vehicles.php">Cancel</a>
</form></div>
<script>const own=document.getElementById('ownership'),pid=document.getElementById('partner_id');function syncPartner(){pid.closest('.field').style.display=own.value==='PARTNER'?'':'none';}own.onchange=syncPartner;syncPartner();</script>
<?php endpage();?>
