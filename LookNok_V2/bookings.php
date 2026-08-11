<?php
require_once __DIR__.'/v2_common.php';
sync_booking_statuses($pdo);

$view=$_GET['view']??'';
$where='1=1';
if($view==='current'){$where="b.status='ACTIVE'";}
elseif($view==='pickup_today'){$where="b.pickup_datetime>=CURDATE() AND b.pickup_datetime<CURDATE()+INTERVAL 1 DAY AND b.status<>'CANCELLED'";}
elseif($view==='return_today'){$where="b.return_datetime>=CURDATE() AND b.return_datetime<CURDATE()+INTERVAL 1 DAY AND b.status<>'CANCELLED'";}
$titles=['current'=>'Current Rentals','pickup_today'=>"Today's Pickups",'return_today'=>"Today's Returns"];
$title=$titles[$view]??'Bookings';

$list=rows2("SELECT b.*,c.name customer,v.registration_no,v.make,v.model FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN vehicles v ON v.id=b.vehicle_id WHERE $where ORDER BY b.pickup_datetime DESC LIMIT 300");
page2($title);
if(isset($_GET['saved']))flash2('Booking '.h2($_GET['saved']).' saved.');
if(isset($_GET['cancelled']))flash2('Booking cancelled.');
if(isset($_GET['completed']))flash2('Booking marked as returned.');
if(isset($_GET['err']))flash2($_GET['err'],'bad');
?>
<div class="section">
<a class="btn primary" href="booking_new_v2.php">+ New Booking</a>
<?php if($view):?> <a class="btn" href="bookings.php">All Bookings</a><?php endif;?>
<table class="table">
<tr><th>Booking</th><th>Customer</th><th>Vehicle</th><th>Pickup / Return</th><th>Rental</th><th>Due</th><th>Status</th><th>Actions</th></tr>
<?php foreach($list as $b):$badgeClass=$b['status']==='CANCELLED'?'bad':($b['status']==='COMPLETED'?'good':($b['status']==='ACTIVE'?'warn':''));?>
<tr>
<td><?=h2($b['booking_no'])?></td>
<td><?=h2($b['customer'])?></td>
<td><?=h2($b['registration_no'].' '.$b['make'].' '.$b['model'])?></td>
<td><?=h2(date('d M Y H:i',strtotime($b['pickup_datetime'])))?><br><?=h2(date('d M Y H:i',strtotime($b['return_datetime'])))?></td>
<td><?=m2($b['rental_amount'])?></td>
<td><?=m2($b['balance_due'])?></td>
<td><span class="badge <?=$badgeClass?>"><?=h2($b['status'])?></span></td>
<td>
<?php if(in_array($b['status'],['RESERVED','ACTIVE'],true)):?>
<a class="btn smallbtn" href="booking_edit.php?id=<?=(int)$b['id']?>">Edit</a>
<form method="post" action="booking_action.php" style="display:inline-block" onsubmit="return confirm('Mark this booking as returned? This frees the vehicle.');"><input type="hidden" name="id" value="<?=(int)$b['id']?>"><input type="hidden" name="action" value="complete"><button class="btn smallbtn good">Mark Returned</button></form>
<form method="post" action="booking_action.php" style="display:inline-block" onsubmit="return confirm('Cancel this booking?');"><input type="hidden" name="id" value="<?=(int)$b['id']?>"><input type="hidden" name="action" value="cancel"><button class="btn smallbtn bad">Cancel</button></form>
<?php else:?>&mdash;<?php endif;?>
</td>
</tr>
<?php endforeach;?>
</table>
</div>
<?php end2();?>
