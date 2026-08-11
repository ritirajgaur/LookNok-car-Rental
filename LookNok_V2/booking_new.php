<?php
/* Retired: superseded by booking_new_v2.php (adds inline new-customer/new-vehicle
   creation and the completed-booking-aware conflict check). Kept as a redirect
   in case of old bookmarks/links. */
require_once __DIR__.'/auth.php';
login_required();
header('Location: booking_new_v2.php');
exit;
