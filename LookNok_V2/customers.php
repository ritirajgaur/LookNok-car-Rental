<?php require_once __DIR__.'/common.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['do']??'')==='delete'){
  $id=(int)($_POST['id']??0);
  try{
   $inUse=one("SELECT id FROM bookings WHERE customer_id=? LIMIT 1",[$id]);
   if($inUse) throw new Exception('Cannot delete this customer - they have bookings on record.');
   q('DELETE FROM customers WHERE id=?',[$id]);
   header('Location:customers.php?deleted=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }else{
  try{
   $name=trim($_POST['name']??'');
   if($name==='')throw new Exception('Customer name is required.');
   q('INSERT INTO customers(customer_code,name,phone,whatsapp,email,passport_no,licence_no,address,notes) VALUES(?,?,?,?,?,?,?,?,?)',
   ['CUS-'.date('ymdHis').rand(10,99),$name,trim($_POST['phone']??'')?:null,trim($_POST['whatsapp']??'')?:null,trim($_POST['email']??'')?:null,trim($_POST['passport_no']??'')?:null,trim($_POST['licence_no']??'')?:null,trim($_POST['address']??'')?:null,trim($_POST['notes']??'')?:null]);
   header('Location:customers.php?saved=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }
}
$list=rows('SELECT * FROM customers ORDER BY id DESC');
page('Customers');
if(isset($_GET['saved']))flash('Customer saved.');
if(isset($_GET['deleted']))flash('Customer deleted.');
if($error)flash($error,'bad');
?><div class="form"><h2>Add Customer</h2><form method="post"><div class="row"><div class="field"><label>Name</label><input name="name" required></div><div class="field"><label>Phone</label><input name="phone"></div><div class="field"><label>WhatsApp</label><input name="whatsapp"></div><div class="field"><label>Email</label><input type="email" name="email"></div><div class="field"><label>Passport No.</label><input name="passport_no"></div><div class="field"><label>Licence No.</label><input name="licence_no"></div></div><div class="field"><label>Address / Notes</label><textarea name="address"></textarea></div><button class="btn primary">Save Customer</button></form></div><div class="section"><h2>Customers</h2><table class="table"><tr><th>Code</th><th>Name</th><th>Phone</th><th>Passport</th><th>Licence</th><th>Actions</th></tr><?php foreach($list as $x):?><tr><td><?=e($x['customer_code'])?></td><td><?=e($x['name'])?></td><td><?=e($x['phone'])?></td><td><?=e($x['passport_no'])?></td><td><?=e($x['licence_no'])?></td><td><a class="btn smallbtn" href="customer_edit.php?id=<?=$x['id']?>">Edit</a> <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this customer? This cannot be undone.');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="btn smallbtn bad">Delete</button></form></td></tr><?php endforeach;?></table></div><?php endpage();?>
