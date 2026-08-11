<?php
require_once __DIR__.'/db.php';
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
function logged_in(){return !empty($_SESSION['admin_id']);}
function login_required(){if(!logged_in()){header('Location:login.php');exit;}}
