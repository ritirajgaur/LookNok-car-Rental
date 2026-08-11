<?php
require_once __DIR__.'/auth.php';
login_required();$pdo=db();
function e($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function money($value){return CURRENCY.number_format((float)$value,2);}
function q($sql,$params=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($params);return $s;}
function rows($sql,$params=[]){return q($sql,$params)->fetchAll();}
function one($sql,$params=[]){$r=q($sql,$params)->fetch();return $r?:null;}
function flash($message,$type='good'){echo '<div class="alert '.e($type).'">'.e($message).'</div>';}
function page($title){$nav=[['dashboard_v2.php','Dashboard'],['bookings.php','Bookings'],['booking_new_v2.php','+ New Booking'],['payments_v2.php','Payments'],['vehicles.php','Vehicles'],['customers.php','Customers'],['partners.php','Partners'],['loans_v2.php','Vehicle Loans / EMI'],['maintenance_v2.php','Maintenance'],['documents_v2.php','Documents'],['expenses.php','Expenses']];echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' - '.e(APP_NAME).'</title><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="assets/interactive.css"></head><body><aside class="side"><div class="brand"><b>LN</b><span>LookNok<small>Car Rental</small></span></div><div class="address">103/68, Moo 1<br>Sakhu, Thalang<br>Phuket, Thailand</div><nav>';foreach($nav as $n)echo '<a href="'.$n[0].'">'.$n[1].'</a>';echo '</nav><a class="logout" href="logout.php">Logout</a></aside><main class="main"><header><h1>'.e($title).'</h1><span>'.e($_SESSION['admin_name']??'Admin').'</span></header>';}
function endpage(){echo '</main></body></html>';}
