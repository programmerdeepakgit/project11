<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
\App\Core\Auth::logout();
redirect('admin/login.php');
