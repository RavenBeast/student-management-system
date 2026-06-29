<?php

// Ensure PHP and MySQL use the same timezone so OTP expiry comparisons are correct.
// Change 'Asia/Kolkata' to whatever timezone your server/users are in.
date_default_timezone_set('Asia/Kolkata');

$host = "localhost";
$user = "root";
$password = "";
$database = "student_portal";

$conn = mysqli_connect(
    $host,
    $user,
    $password,
    $database
);

if(!$conn)
{
    die(
        "Database Connection Failed: "
        . mysqli_connect_error()
    );
}

// Sync MySQL session timezone to match PHP so NOW() comparisons work correctly.
$tz_offset = (new DateTimeZone(date_default_timezone_get()))
    ->getOffset(new DateTime()) / 3600;
$sign   = $tz_offset >= 0 ? '+' : '-';
$hours  = abs((int)$tz_offset);
$mins   = abs(round(($tz_offset - (int)$tz_offset) * 60));
mysqli_query($conn, sprintf("SET time_zone = '%s%02d:%02d'", $sign, $hours, $mins));
?>