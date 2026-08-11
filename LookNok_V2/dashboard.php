<?php
/* Retired: superseded by dashboard_v2.php. Kept as a redirect in case of old bookmarks/links. */
require_once __DIR__.'/auth.php';
login_required();
header('Location: dashboard_v2.php');
exit;
