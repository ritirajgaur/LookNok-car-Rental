<?php
/* Compatibility layout for the finalized V2 feature pages. */
require_once __DIR__.'/common.php';
function h2($v){return e($v);} function m2($v){return money($v);} function q2($sql,$params=[]){return q($sql,$params);} function rows2($sql,$params=[]){return rows($sql,$params);} function one2($sql,$params=[]){return one($sql,$params);} function page2($title){page($title);} function end2(){endpage();} function flash2($message,$type='good'){flash($message,$type);}

/* Keeps booking + vehicle status in sync with the clock, since nothing else
   automatically moves a RESERVED booking to ACTIVE once pickup time arrives,
   or frees a vehicle once its current booking window ends. Explicit human
   actions (Mark Returned / Cancel, in booking_action.php) still control
   COMPLETED / CANCELLED - this only handles the time-based RESERVED->ACTIVE
   step and keeps vehicles.status a true reflection of "is a booking using
   this car right now". Safe to call on every page load. */
function sync_booking_statuses($pdo){
 $pdo->exec("UPDATE bookings SET status='ACTIVE' WHERE status='RESERVED' AND pickup_datetime<=NOW() AND return_datetime>NOW()");
 $pdo->exec("UPDATE vehicles v SET status='ACTIVE' WHERE status<>'MAINTENANCE' AND EXISTS (SELECT 1 FROM bookings b WHERE b.vehicle_id=v.id AND b.status IN('RESERVED','ACTIVE') AND b.pickup_datetime<=NOW() AND b.return_datetime>NOW())");
 $pdo->exec("UPDATE vehicles v SET status='AVAILABLE' WHERE status IN('ACTIVE','RESERVED') AND NOT EXISTS (SELECT 1 FROM bookings b WHERE b.vehicle_id=v.id AND b.status IN('RESERVED','ACTIVE') AND b.pickup_datetime<=NOW() AND b.return_datetime>NOW())");
}
