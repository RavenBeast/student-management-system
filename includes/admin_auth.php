<?php

require_once 'token_auth.php';

$user = getAuthUser();

if(!$user)
{
    header(
    "Location: ../auth/login.php"
    );
    exit;
}

if($user['user_type'] !== 'admin')
{
    die("Unauthorized Access");
}
?>