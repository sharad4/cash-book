<?php

session_start();

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        redirect('index.php');
    }
}

function checkRole($allowed_roles) {
    checkLogin();

    if (!in_array($_SESSION['user_type'], $allowed_roles)) {
        redirect('404.php');
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (isLoggedIn()) {
        return array(
            'usercode' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'usertype' => $_SESSION['user_type'],
            //'email' => $_SESSION['email']
        );
    }
    return null;
}
?>