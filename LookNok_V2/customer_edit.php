<?php require_once __DIR__.'/common.php';
$id=(int)($_GET['id']??$_POST['id']??0);
if(!$id){header('Location:customers.php');exit;}
$c=one('SELECT * FROM customers WHERE id=?',[$id]);
if(!$c){page('Edit Customer');flash('Customer not found.','bad');echo '<a class="btn" href="customers.php">Back to Customers</a>';endpage();exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $name=trim($_POST['name']??'');
  if($name==='')throw new Exception('Customer name is required.');
  q('UPDATE customers SET name=?,nationality=?,passport_no=?,passport_expiry=?,licence_no=?,licence_expiry=?,phone=?,whatsapp=?,email=?,address=?,notes=? WHERE id=?',
  [$name,trim($_POST['nationality']??'')?:null,trim($_POST['passport_no']??'')?:null,$_POST['passport_expiry']?:null,trim($_POST['licence_no']??'')?:null,$_POST['licence_expiry']?:null,trim($_POST['phone']??'')?:null,trim($_POST['whatsapp']??'')?:null,trim($_POST['email']??'')?:null,trim($_POST['address']??'')?:null,trim($_POST['notes']??'')?:null,$id]);
  header('Location:customers.php?saved=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();$c=array_merge($c,$_POST);}
}
page('Edit Customer');
if($error)flash($error,'bad');
?>
<div class="form"><form method="post">
<input type="hidden" name="id" value="<?=$id?>">
<div class="row">
<div class="field"><label>Name</label><input name="name" value="<?=e($c['name'])?>" required></div>
<div class="field"><label>Nationality</label><input name="nationality" value="<?=e($c['nationality'])?>"></div>
<div class="field"><label>Phone</label><input name="phone" value="<?=e($c['phone'])?>"></div>
<div class="field"><label>WhatsApp</label><input name="whatsapp" value="<?=e($c['whatsapp'])?>"></div>
<div class="field"><label>Email</label><input type="email" name="email" value="<?=e($c['email'])?>"></div>
<div class="field"><label>Passport No.</label><input name="passport_no" value="<?=e($c['passport_no'])?>"></div>
<div class="field"><label>Passport Expiry</label><input type="date" name="passport_expiry" value="<?=e($c['passport_expiry'])?>"></div>
<div class="field"><label>Licence No.</label><input name="licence_no" value="<?=e($c['licence_no'])?>"></div>
<div class="field"><label>Licence Expiry</label><input type="date" name="licence_expiry" value="<?=e($c['licence_expiry'])?>"></div>
</div>
<div class="field"><label>Address / Notes</label><textarea name="address"><?=e($c['address'])?></textarea></div>
<button class="btn primary">Save Changes</button> <a class="btn" href="customers.php">Cancel</a>
</form></div>
<?php endpage();?>
