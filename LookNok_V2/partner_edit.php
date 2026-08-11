<?php require_once __DIR__.'/common.php';
$id=(int)($_GET['id']??$_POST['id']??0);
if(!$id){header('Location:partners.php');exit;}
$p=one('SELECT * FROM partners WHERE id=?',[$id]);
if(!$p){page('Edit Partner');flash('Partner not found.','bad');echo '<a class="btn" href="partners.php">Back to Partners</a>';endpage();exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $name=trim($_POST['name']??'');
  if(!$name)throw new Exception('Partner name is required.');
  q('UPDATE partners SET name=?,phone=?,email=?,address=?,notes=? WHERE id=?',
  [$name,trim($_POST['phone']??'')?:null,trim($_POST['email']??'')?:null,trim($_POST['address']??'')?:null,trim($_POST['notes']??'')?:null,$id]);
  header('Location:partners.php?saved=1');exit;
 }catch(Throwable $e){$error=$e->getMessage();$p=array_merge($p,$_POST);}
}
page('Edit Partner');
if($error)flash($error,'bad');
?>
<div class="form"><form method="post">
<input type="hidden" name="id" value="<?=$id?>">
<div class="row">
<div class="field"><label>Name</label><input name="name" value="<?=e($p['name'])?>" required></div>
<div class="field"><label>Phone</label><input name="phone" value="<?=e($p['phone'])?>"></div>
<div class="field"><label>Email</label><input name="email" value="<?=e($p['email'])?>"></div>
</div>
<div class="field"><label>Address / Notes</label><textarea name="address"><?=e($p['address'])?></textarea></div>
<button class="btn primary">Save Changes</button> <a class="btn" href="partners.php">Cancel</a>
</form></div>
<?php endpage();?>
