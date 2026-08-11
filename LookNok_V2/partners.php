<?php require_once __DIR__.'/common.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['do']??'')==='delete'){
  $id=(int)($_POST['id']??0);
  try{
   $inUse=one("SELECT id FROM vehicles WHERE partner_id=? LIMIT 1",[$id]);
   if($inUse) throw new Exception('Cannot delete this partner - one or more vehicles are linked to them.');
   q('DELETE FROM partners WHERE id=?',[$id]);
   header('Location:partners.php?deleted=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }else{
  try{
   $name=trim($_POST['name']??'');
   if(!$name)throw new Exception('Partner name is required.');
   q('INSERT INTO partners(partner_code,name,phone,email,address,notes) VALUES(?,?,?,?,?,?)',
   ['PAR-'.date('ymdHis').rand(10,99),$name,trim($_POST['phone']??'')?:null,trim($_POST['email']??'')?:null,trim($_POST['address']??'')?:null,trim($_POST['notes']??'')?:null]);
   header('Location:partners.php?saved=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }
}
$list=rows('SELECT * FROM partners ORDER BY name');
page('Partners');
if(isset($_GET['saved']))flash('Partner saved.');
if(isset($_GET['deleted']))flash('Partner deleted.');
if($error)flash($error,'bad');
?><div class="form"><h2>Add Partner</h2><form method="post"><div class="row"><div class="field"><label>Name</label><input name="name" required></div><div class="field"><label>Phone</label><input name="phone"></div><div class="field"><label>Email</label><input name="email"></div></div><div class="field"><label>Address / Notes</label><textarea name="address"></textarea></div><button class="btn primary">Save Partner</button></form></div><div class="section"><table class="table"><tr><th>Code</th><th>Name</th><th>Phone</th><th>Email</th><th>Actions</th></tr><?php foreach($list as $x):?><tr><td><?=e($x['partner_code'])?></td><td><?=e($x['name'])?></td><td><?=e($x['phone'])?></td><td><?=e($x['email'])?></td><td><a class="btn smallbtn" href="partner_edit.php?id=<?=$x['id']?>">Edit</a> <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this partner? This cannot be undone.');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="btn smallbtn bad">Delete</button></form></td></tr><?php endforeach;?></table></div><?php endpage();?>
