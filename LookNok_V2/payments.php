<?php
/* Retired: superseded by payments_v2.php. Kept as a redirect in case of old bookmarks/links. */
require_once __DIR__.'/auth.php';
login_required();
header('Location: payments_v2.php');
exit;
