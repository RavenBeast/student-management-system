<?php

define("SITE_URL",
"http://localhost/student-management-system");

define("TOKEN_EXPIRY_HOURS",24);

define("RESET_TOKEN_EXPIRY",1);

define("UPLOAD_DIR",
__DIR__ . "/../uploads/");

define("MAX_FILE_SIZE",
5 * 1024 * 1024);

$allowed_extensions = [
"jpg",
"jpeg",
"png"
];
?>