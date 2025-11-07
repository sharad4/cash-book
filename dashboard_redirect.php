<?php


require_once __DIR__ . '/includes/function.php';
require_once __DIR__ . '/includes/session.php'; 

//require_once 'includes/session.php';

//checkLogin();

echo $_SESSION['user_type'];

switch ($_SESSION['user_type']) {
    case '1':
        $_SESSION['user_folder'] = 'superadmin';
        redirect('superadmin/index.php');
        break;
    case '2':
        $_SESSION['user_folder'] = 'admin';
        redirect('admin/index.php');
        break;
    case '3':
        $_SESSION['user_folder'] = 'entryuser';
        redirect('entryuser/index.php');
        break;
    case '4':
        $_SESSION['user_folder'] = 'nazircash';
        redirect('nazircash/index.php');
        break;
    default:
        redirect('logout.php');
}
?>