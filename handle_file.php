<?php
session_start(); // was missing in the original notes - needed to store $_SESSION values

// ---- brute force protection settings ----
define('MAX_ATTEMPTS', 3);     // failed tries allowed
define('LOCKOUT_TIME', 60);    // seconds to lock the account after MAX_ATTEMPTS

if (!isset($_SESSION['attempts'])) {
    $_SESSION['attempts'] = 0;
}

// if currently locked out, block the attempt before even checking credentials
if (isset($_SESSION['lockout_until']) && time() < $_SESSION['lockout_until']) {
    $remaining = $_SESSION['lockout_until'] - time();
    $_SESSION['loginerror'] = "Too many failed attempts. Try again in {$remaining} seconds.";
    header('Location: login.php');
    exit;
}

// lockout window passed - reset the counter
if (isset($_SESSION['lockout_until']) && time() >= $_SESSION['lockout_until']) {
    $_SESSION['attempts'] = 0;
    unset($_SESSION['lockout_until']);
}

// ---- captcha check ----
$enteredCaptcha = $_POST['captcha'] ?? '';
$validCaptcha = isset($_SESSION['captcha']) && strcasecmp($enteredCaptcha, $_SESSION['captcha']) === 0;
unset($_SESSION['captcha']); // one-time use, valid or not

if (!$validCaptcha) {
    $_SESSION['attempts']++; // wrong captcha counts as a failed attempt too

    if ($_SESSION['attempts'] >= MAX_ATTEMPTS) {
        $_SESSION['lockout_until'] = time() + LOCKOUT_TIME;
        $_SESSION['loginerror'] = "Too many failed attempts. Account locked for " . LOCKOUT_TIME . " seconds.";
    } else {
        $_SESSION['loginerror'] = "Incorrect captcha code.";
    }

    header('Location: login.php');
    exit;
}

$email    = htmlspecialchars($_POST['email'] ?? '');
$username = htmlspecialchars($_POST['username'] ?? '');
$password = htmlspecialchars($_POST['password'] ?? '');

// fake "database" for demo purposes
$user_DB = ["email" => "fathy@gmail.com", "password" => "123"];

if ($email == $user_DB['email'] && $password == $user_DB['password']) {
    $_SESSION['login'] = 'yes';
    $_SESSION['attempts'] = 0; // reset on success
    unset($_SESSION['lockout_until']);
    header('Location: profile.php');
    exit;
} else {
    $_SESSION['attempts']++;

    if ($_SESSION['attempts'] >= MAX_ATTEMPTS) {
        $_SESSION['lockout_until'] = time() + LOCKOUT_TIME;
        $_SESSION['loginerror'] = "Too many failed attempts. Account locked for " . LOCKOUT_TIME . " seconds.";
    } else {
        $left = MAX_ATTEMPTS - $_SESSION['attempts'];
        $_SESSION['loginerror'] = "Wrong email or password. {$left} attempt(s) left before lockout.";
    }

    header('Location: login.php');
    exit;
}
