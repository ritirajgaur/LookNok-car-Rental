<?php require_once __DIR__.'/common.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['do']??'')==='delete'){
  try{
   q('DELETE FROM expenses WHERE id=?',[(int)($_POST['id']??0)]);
   header('Location:expenses.php?deleted=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }else{
  try{
   $date=$_POST['expense_date']??'';$category=trim($_POST['category']??'');$amount=(float)($_POST['amount']??0);
   if(!$date||!$category||$amount<=0)throw new Exception('Date, category, and a positive amount are required.');
   $vid=$_POST['vehicle_id']?(int)$_POST['vehicle_id']:null;
   q('INSERT INTO expenses(expense_date,category,amount,description,vehicle_id) VALUES(?,?,?,?,?)',
   [$date,$category,$amount,trim($_POST['description']??'')?:null,$vid]);
   header('Location:expenses.php?saved=1');exit;
  }catch(Throwable $e){$error=$e->getMessage();}
 }
}
$vehicles=rows('SELECT id,registration_no,make,model FROM vehicles ORDER BY registration_no');
$list=rows("SELECT ex.*,v.registration_no FROM expenses ex LEFT JOIN vehicles v ON v.id=ex.vehicle_id ORDER BY ex.expense_date DESC, ex.id DESC LIMIT 300");
$monthTotal=(float)one("SELECT COALESCE(SUM(amount),0) t FROM expenses WHERE expense_date>=DATE_FORMAT(CURDATE(),'%Y-%m-01') AND expense_date<CURDATE()+INTERVAL 1 DAY")['t'];
page('Expenses');
if(isset($_GET['saved']))flash('Expense saved.');
if(isset($_GET['deleted']))flash('Expense deleted.');
if($error)flash($error,'bad');
?>
<div class="grid"><div class="card"><div class="muted">Expenses This Month</div><div class="metric"><?=money($monthTotal)?></div></div></div>
<div class="form"><h2>Add Expense</h2><form method="post"><div class="row">
<div class="field"><label>Date</label><input type="date" name="expense_date" value="<?=date('Y-m-d')?>" required></div>
<div class="field"><label>Category</label><input name="category" placeholder="Fuel, Repair, Insurance..." required></div>
<div class="field"><label>Amount</label><input type="number" step=".01" name="amount" required></div>
<div class="field wide"><label>Vehicle (optional)</label><select name="vehicle_id"><option value="">-- None / general expense --</option><?php foreach($vehicles as $v):?><option value="<?=$v['id']?>"><?=e($v['registration_no'].' '.$v['make'].' '.$v['model'])?></option><?php endforeach;?></select></div>
</div><div class="field"><label>Description</label><textarea name="description"></textarea></div>
<button class="btn primary">Save Expense</button></form></div>
<div class="section"><h2>Expenses</h2><table class="table"><tr><th>Date</th><th>Category</th><th>Amount</th><th>Vehicle</th><th>Description</th><th>Actions</th></tr>
<?php foreach($list as $x):?><tr><td><?=e($x['expense_date'])?></td><td><?=e($x['category'])?></td><td><?=money($x['amount'])?></td><td><?=e($x['registration_no']?:'—')?></td><td><?=e($x['description'])?></td><td><form method="post" style="display:inline-block" onsubmit="return confirm('Delete this expense?');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="btn smallbtn bad">Delete</button></form></td></tr><?php endforeach;?></table></div>
<?php endpage();?>
