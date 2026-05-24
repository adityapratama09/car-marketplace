<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isPenjual() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'penjual';
}

function isPembeli() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'pembeli';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header('Location: ../login.php');
        exit();
    }
}
?>