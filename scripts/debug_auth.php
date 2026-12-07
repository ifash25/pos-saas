<?php
$_SERVER['REQUEST_METHOD']='GET';$_SERVER['REQUEST_URI']='/dashboard';$_SERVER['HTTP_HOST']='localhost';$_SERVER['SERVER_PORT']='80';
require __DIR__.'/../app/bootstrap.php';
echo 'session_id='.session_id()."\n";
echo 'session_status='.session_status()."\n";
echo 'user_id='.var_export($_SESSION['user_id'] ?? null, true)."\n";
echo 'role='.var_export($_SESSION['role'] ?? null, true)."\n";
echo 'check='.var_export(App\Core\Auth::check(), true)."\n";
echo 'session_file='.session_save_path()."\n";
