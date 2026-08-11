<?php
require_once __DIR__.'/v2_common.php';
function loanDueDate2($firstDate,$monthOffset){
 $first=new DateTimeImmutable($firstDate);
 $month=$first->modify('first day of this month')->modify('+'.(int)$monthOffset.' months');
 $day=min((int)$first->format('d'),(int)$month->format('t'));
 return $month->setDate((int)$month->format('Y'),(int)$month->format('m'),$day)->format('Y-m-d');
}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $vehicleId=(int)($_POST['vehicle_id']??0);$price=round((float)($_POST['vehicle_price']??0),2);$down=round((float)($_POST['down_payment']??0),2);$months=(int)($_POST['tenure_months']??0);$annual=(float)($_POST['interest_rate']??0);$first=trim($_POST['first_emi_date']??'');
  if(!$vehicleId||$price<=0||$months<1||!$first) throw new Exception('Vehicle price, tenure and first EMI date are required.');
  if($down<0||$down>$price) throw new Exception('Down payment must be between zero and the vehicle price.');
  if($annual<0) throw new Exception('Interest rate cannot be negative.');
  $financed=round($price-$down,2); if($financed<=0) throw new Exception('Financed amount must be greater than zero.');
  $firstDate=DateTimeImmutable::createFromFormat('!Y-m-d',$first); if(!$firstDate||$firstDate->format('Y-m-d')!==$first) throw new Exception('Enter a valid first EMI date.');
  $monthlyRate=$annual/100/12;
  $emi=round($monthlyRate>0?$financed*$monthlyRate*pow(1+$monthlyRate,$months)/(pow(1+$monthlyRate,$months)-1):$financed/$months,2);
  $pdo->beginTransaction();
  $open=one2("SELECT id FROM lk_vehicle_loans WHERE vehicle_id=? AND status='ACTIVE' FOR UPDATE",[$vehicleId]);
  if($open) throw new Exception('This vehicle already has an active loan. Complete it first or update the existing loan.');
  $end=loanDueDate2($first,$months-1);
  q2("INSERT INTO lk_vehicle_loans(vehicle_id,lender,loan_account,purchase_date,vehicle_price,down_payment,financed_amount,interest_rate,tenure_months,emi_amount,first_emi_date,loan_end_date,status,notes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)",[$vehicleId,trim($_POST['lender']??'')?:null,trim($_POST['loan_account']??'')?:null,$_POST['purchase_date']?:null,$price,$down,$financed,$annual,$months,$emi,$first,$end,'ACTIVE',trim($_POST['notes']??'')?:null]);
  $loanId=(int)$pdo->lastInsertId();$balance=$financed;
  for($number=1;$number<=$months;$number++){
   $interest=round($balance*$monthlyRate,2);$principal=round($emi-$interest,2);
   if($number===$months){$principal=$balance;}
   $payment=round($principal+$interest,2);$balance=round(max(0,$balance-$principal),2);
   q2("INSERT INTO lk_loan_installments(loan_id,installment_no,due_date,principal,interest,emi_amount,status) VALUES(?,?,?,?,?,?,'DUE')",[$loanId,$number,loanDueDate2($first,$number-1),$principal,$interest,$payment]);
  }
  $pdo->commit();header('Location:loans_v2.php?saved='.$loanId);exit;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$vehicles=rows2("SELECT id,registration_no,make,model FROM vehicles ORDER BY registration_no");
$loans=rows2("SELECT l.*,v.registration_no,v.make,v.model,COALESCE((SELECT SUM(GREATEST(i.emi_amount-i.paid_amount,0)) FROM lk_loan_installments i WHERE i.loan_id=l.id),0) outstanding,COALESCE((SELECT COUNT(*) FROM lk_loan_installments i WHERE i.loan_id=l.id AND i.status<>'PAID' AND i.due_date<CURDATE()),0) overdue FROM lk_vehicle_loans l JOIN vehicles v ON v.id=l.vehicle_id ORDER BY l.status='ACTIVE' DESC,l.id DESC");
page2('Vehicle Loans / EMI');if(isset($_GET['saved']))flash2('Loan saved and EMI schedule generated.');if($error)flash2($error,'bad');?>
<div class="form"><h2>Add Vehicle Loan</h2><p class="muted">The EMI and full monthly schedule are calculated automatically. A vehicle can have one active loan at a time.</p><form method="post"><div class="row">
<div class="field wide"><label>Vehicle</label><select name="vehicle_id" required><option value="">-- Select Vehicle --</option><?php foreach($vehicles as $v):?><option value="<?=$v['id']?>"><?=h2($v['registration_no'].' | '.$v['make'].' '.$v['model'])?></option><?php endforeach;?></select></div>
<div class="field"><label>Lender / Bank</label><input name="lender"></div><div class="field"><label>Loan Account</label><input name="loan_account"></div><div class="field"><label>Purchase Date</label><input type="date" name="purchase_date"></div><div class="field"><label>Vehicle Price</label><input type="number" min="0.01" step=".01" name="vehicle_price" required></div><div class="field"><label>Down Payment</label><input type="number" min="0" step=".01" name="down_payment" value="0"></div><div class="field"><label>Annual Interest %</label><input type="number" min="0" step=".001" name="interest_rate" value="0" required></div><div class="field"><label>Tenure (months)</label><input type="number" name="tenure_months" value="60" min="1" required></div><div class="field"><label>First EMI Date</label><input type="date" name="first_emi_date" required></div></div><div class="field"><label>Notes</label><textarea name="notes"></textarea></div><button class="btn primary" type="submit">Save Loan & Generate Schedule</button></form></div>
<div class="section"><h2>Loans</h2><table class="table"><tr><th>Vehicle</th><th>Bank</th><th>Financed</th><th>EMI</th><th>Tenure</th><th>Outstanding</th><th>Overdue</th><th>Status</th><th>Action</th></tr><?php foreach($loans as $l):?><tr><td><?=h2($l['registration_no'].' - '.$l['make'].' '.$l['model'])?></td><td><?=h2($l['lender']?:'—')?></td><td><?=m2($l['financed_amount'])?></td><td><?=m2($l['emi_amount'])?></td><td><?=h2($l['tenure_months'])?> mo</td><td><?=m2($l['outstanding'])?></td><td><?=$l['overdue']?></td><td><span class="badge <?=$l['status']==='COMPLETED'?'good':'warn'?>"><?=h2($l['status'])?></span></td><td><a class="btn smallbtn" href="loan_detail_v2.php?id=<?=$l['id']?>">Manage EMI</a></td></tr><?php endforeach;if(!$loans):?><tr><td colspan="9" class="muted">No vehicle loans have been added.</td></tr><?php endif;?></table></div>
<?php end2();?>
