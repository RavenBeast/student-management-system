<?php

require_once
'../includes/token_auth.php';

destroyAuthToken();

header(
"Location: login.php"
);

exit;
?>