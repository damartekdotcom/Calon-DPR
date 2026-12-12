<?php
declare(strict_types=1);
require __DIR__ . '/_inti.php';
if (pengguna()) {
    catat('logout');
}
$_SESSION = [];
session_regenerate_id(true);
session_destroy();
redirect('login.php');
