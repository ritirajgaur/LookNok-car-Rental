<?php
require_once __DIR__.'/v2_common.php';
$id=(int)($_GET['id']??0);$loan=one2("SELECT l.*,v.registration_no,v.make,v.model FROM lk_vehicle_loans l JOIN vehicles v ON v.id=l.vehicle_id WHERE l.id=?",[$id]);if(!$loan){http_response_code(404);exit('Loan not found.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $installmentId=(int)($_POST['installment_id']??0);$amount=round((float)($_POST['paid_amount']??0),2);$paymentDate=trim($_POST['payment_date']??date('Y-m-d'));
  if(!$installmentId||$amount<=0)throw new Exception('Paid amount must be greater than zero.');
  $dateCheck=DateTimeImmutable::createFromFormat('!Y-m-d',$paymentDate);if(!$dateCheck||$dateCheck->format('Y-m-d')!==$paymentDate)throw new Exception('Enter a valid payment date.');
  $pdo->beginTransaction();
  $installment=one2("SELECT * FROM lk_loan_installments WHERE id=? AND loan_id=? FOR UPDATE",[$installmentId,$id]);if(!$installment)throw new Exception('Installment not found.');
  $remaining=round((float)$installment['emi_amount']-(float)$installment['paid_amount'],2);if($remaining<=0)throw new Exception('This EMI has already been paid.');
  if($amount>$remaining+0.004)throw new Exception('Payment cannot exceed the remaining EMI balance of '.m2($remaining).'.');
  $newPaid=round((float)$installment['paid_amount']+$amount,2);$status=$newPaid+0.004>=(float)$installment['emi_amount']?'PAID':'PARTIAL';
  q2("UPDATE lk_loan_installments SET paid_amount=?,payment_date=?,status=?,reference_no=?,notes=? WHERE id=?",[$newPaid,$paymentDate,$status,trim($_POST['reference_no']??'')?:null,trim($_POST['notes']??'')?:null,$installmentId]);
  $remainingInstallments=(int)q2("SELECT COUNT(*) FROM lk_loan_installments WHERE loan_id=? AND status<>'PAID'",[$id])->fetchColumn();
  q2("UPDATE lk_vehicle_loans SET status=? WHERE id=?",[$remainingInstallments===0?'COMPLETED':'ACTIVE',$id]);
  $pdo->commit();header('Location:loan_detail_v2.php?id='.$id.'&saved=1');exit;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$loan=one2("SELECT l.*,v.registration_no,v.make,v.model FROM lk_vehicle_loans l JOIN vehicles v ON v.id=l.vehicle_id WHERE l.id=?",[$id]);
$summary=one2("SELECT COUNT(*) total_count,SUM(status='PAID') paid_count,COALESCE(SUM(GREATEST(emi_amount-paid_amount,0)),0) outstanding FROM lk_loan_installments WHERE loan_id=?",[$id]);
$next=one2("SELECT due_date,emi_amount,paid_amount FROM lk_loan_installments WHERE loan_id=? AND status<>'PAID' ORDER BY due_date LIMIT 1",[$id]);
$installments=rows2("SELECT * FROM lk_loan_installments WHERE loan_id=? ORDER BY installment_no",[$id]);
page2('Manage EMI - '.$loan['registration_no']);if(isset($_GET['saved']))flash2('EMI payment recorded.');if($error)flash2($error,'bad');?>
<div class="grid"><div class="card"><div class="muted">Vehicle</div><div class="metric smallmetric"><?=h2($loan['registration_no'])?></div></div><div class="card"><div class="muted">Loan Amount</div><div class="metric"><?=m2($loan['financed_amount'])?></div></div><div class="card"><div class="muted">Outstanding</div><div class="metric"><?=m2($summary['outstanding'])?></div></div><div class="card"><div class="muted">Paid EMIs</div><div class="metric"><?=$summary['paid_count']?> / <?=$summary['total_count']?></div></div><div class="card"><div class="muted">Next EMI</div><div class="metric smallmetric"><?=$next?h2($next['due_date']):'Completed'?></div></div></div>
<div class="section"><h2>EMI Schedule</h2><table class="table"><tr><th>#</th><th>Due</th><th>Principal</th><th>Interest</th><th>EMI</th><th>Paid</th><th>Status</th><th>Action</th></tr><?php foreach($installments as $i):$displayStatus=$i['status'];if($displayStatus!=='PAID'&&$i['due_date']<date('Y-m-d'))$displayStatus='OVERDUE';?><tr><td><?=$i['installment_no']?></td><td><?=h2($i['due_date'])?></td><td><?=m2($i['principal'])?></td><td><?=m2($i['interest'])?></td><td><?=m2($i['emi_amount'])?></td><td><?=m2($i['paid_amount'])?></td><td><span class="badge <?=$displayStatus==='PAID'?'good':($displayStatus==='OVERDUE'?'bad':'warn')?>"><?=h2($displayStatus)?></span></td><td><?php if($i['status']!=='PAID'):?><form method="post" class="inlineform"><input type="hidden" name="installment_id" value="<?=$i['id']?>"><input type="number" min="0.01" max="<?=max(0,$i['emi_amount']-$i['paid_amount'])?>" step=".01" name="paid_amount" value="<?=max(0,$i['emi_amount']-$i['paid_amount'])?>" required><input type="date" name="payment_date" value="<?=date('Y-m-d')?>"><input name="reference_no" placeholder="Ref"><button class="btn smallbtn" type="submit">Record EMI</button></form><?php endif;?></td></tr><?php endforeach;?></table></div>
<?php end2();?>
