<?php

function validateImage(
$file
)
{
    $allowedExt =
    [
        'jpg',
        'jpeg',
        'png'
    ];

    $allowedMime =
    [
        'image/jpeg',
        'image/png'
    ];

    if(
    $file['error']
    !== 0
    )
    {
        return
        "Upload Error";
    }

    if(
    $file['size']
    >
    5 * 1024 * 1024
    )
    {
        return
        "File exceeds 5 MB";
    }

    $extension =
    strtolower(
    pathinfo(
    $file['name'],
    PATHINFO_EXTENSION
    )
    );

    if(
    !in_array(
    $extension,
    $allowedExt
    )
    )
    {
        return
        "Invalid Extension";
    }

    $mime =
    mime_content_type(
    $file['tmp_name']
    );

    if(
    !in_array(
    $mime,
    $allowedMime
    )
    )
    {
        return
        "Invalid MIME Type";
    }

    return true;
}

function cleanInput($data)
{
    return htmlspecialchars(
        trim($data),
        ENT_QUOTES,
        'UTF-8'
    );
}

function redirect($url)
{
    header("Location: $url");
    exit();
}

function generateToken()
{
    return bin2hex(
        random_bytes(32)
    );
}

function generateExpiry()
{
    return date(
        "Y-m-d H:i:s",
        strtotime("+24 hours")
    );
}

function showError($msg)
{
    return
    "<div class='error'>
        $msg
     </div>";
}

function showSuccess($msg)
{
    return
    "<div class='success'>
        $msg
     </div>";
}

/**
 * Send an email over SMTP (Gmail) using plain sockets and STARTTLS.
 * Note: minimal implementation for small transactional emails.
 */
function send_smtp_mail($to, $subject, $body, $from = 'passgener476@gmail.com', $fromName = 'Student Portal', $debug = true)
{
    $smtpHost = 'smtp.gmail.com';
    $smtpPort = 587;
    $username = 'passgener476@gmail.com';
    $password = 'jipi vksj wzzt kijh';

    $boundary = uniqid('np');

    $headers = [];
    $headers[] = "From: $fromName <$from>";
    $headers[] = "MIME-Version: 1.0";
    $headers[] = "Content-Type: multipart/alternative; boundary=\"$boundary\"";

    $message = "--$boundary\r\n" .
               "Content-Type: text/html; charset=ISO-8859-1\r\n" .
               "Content-Transfer-Encoding: 7bit\r\n\r\n" .
               $body . "\r\n" .
               "--$boundary--";

    $remote = $smtpHost . ':' . $smtpPort;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    $log = [];
    $log[] = "CONNECT: $remote";

    if (!$fp) {
        $log[] = "ERROR: Connection failed: $errstr ($errno)";
        if ($debug) file_put_contents(__DIR__ . '/smtp_debug.log', implode("\n", $log) . "\n", FILE_APPEND);
        return ['ok' => false, 'error' => "Connection failed: $errstr ($errno)", 'debug' => $log];
    }

    $get_line = function() use ($fp, &$log) {
        $data = '';
        while (!feof($fp)) {
            $line = fgets($fp, 515);
            if ($line === false) break;
            $data .= $line;
            $log[] = trim($line);
            if (isset($line[3]) && substr($line, 3, 1) == ' ') break;
        }
        return $data;
    };

    $get_line(); // read banner

    fwrite($fp, "EHLO localhost\r\n");
    $log[] = 'C: EHLO localhost';
    $get_line();

    fwrite($fp, "STARTTLS\r\n");
    $log[] = 'C: STARTTLS';
    $res = $get_line();
    if (strpos($res, '220') === false) {
        fclose($fp);
        $log[] = 'ERROR: STARTTLS not supported or failed';
        if ($debug) file_put_contents(__DIR__ . '/smtp_debug.log', implode("\n", $log) . "\n", FILE_APPEND);
        return ['ok' => false, 'error' => 'STARTTLS not supported or failed', 'debug' => $log];
    }

    if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($fp);
        $log[] = 'ERROR: Failed to enable TLS';
        if ($debug) file_put_contents(__DIR__ . '/smtp_debug.log', implode("\n", $log) . "\n", FILE_APPEND);
        return ['ok' => false, 'error' => 'Failed to enable TLS', 'debug' => $log];
    }

    fwrite($fp, "EHLO localhost\r\n");
    $log[] = 'C: EHLO localhost (after TLS)';
    $get_line();

    // AUTH LOGIN
    fwrite($fp, "AUTH LOGIN\r\n");
    $log[] = 'C: AUTH LOGIN';
    $get_line();
    fwrite($fp, base64_encode($username) . "\r\n");
    $log[] = 'C: <username base64>'; 
    $get_line();
    fwrite($fp, base64_encode($password) . "\r\n");
    $log[] = 'C: <password base64>'; 
    $auth = $get_line();
    if (strpos($auth, '235') === false) {
        fclose($fp);
        $log[] = 'ERROR: SMTP authentication failed';
        if ($debug) file_put_contents(__DIR__ . '/smtp_debug.log', implode("\n", $log) . "\n", FILE_APPEND);
        return ['ok' => false, 'error' => 'SMTP authentication failed', 'debug' => $log];
    }

    fwrite($fp, "MAIL FROM: <$from>\r\n");
    $log[] = "C: MAIL FROM: <$from>";
    $get_line();
    fwrite($fp, "RCPT TO: <$to>\r\n");
    $log[] = "C: RCPT TO: <$to>";
    $get_line();
    fwrite($fp, "DATA\r\n");
    $log[] = 'C: DATA';
    $get_line();

    $headers_raw = implode("\r\n", $headers);
    $data = "Subject: $subject\r\n" . $headers_raw . "\r\n\r\n" . $message . "\r\n.\r\n";
    fwrite($fp, $data);
    $log[] = 'C: <message data sent>';
    $get_line();

    fwrite($fp, "QUIT\r\n");
    $log[] = 'C: QUIT';
    $get_line();
    fclose($fp);

    if ($debug) file_put_contents(__DIR__ . '/smtp_debug.log', implode("\n", $log) . "\n", FILE_APPEND);
    return ['ok' => true, 'debug' => $log];
}

/**
 * Create and store a password reset token for an email.
 */
function createPasswordResetToken($email)
{
    global $conn;

    $create = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_token (token)
    ) ENGINE=InnoDB;";

    mysqli_query($conn, $create);

    $token = generateToken();
    $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

    $sql = "INSERT INTO password_resets (email, token, expires_at) VALUES (?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "sss", $email, $token, $expiry);
    $ok = mysqli_stmt_execute($stmt);
    if ($ok) return $token;
    return false;
}

/**
 * Create and store a numeric OTP for password reset. Expires in 10 minutes.
 */
function createPasswordResetOTP($email)
{
    global $conn;

    $create = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        token VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_token (token)
    ) ENGINE=InnoDB;";

    mysqli_query($conn, $create);

    // remove any existing codes for this email
    $del = mysqli_prepare($conn, "DELETE FROM password_resets WHERE email=?");
    if ($del) { mysqli_stmt_bind_param($del, "s", $email); mysqli_stmt_execute($del); }

    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    $sql = "INSERT INTO password_resets (email, token, expires_at) VALUES (?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "sss", $email, $otp, $expiry);
    $ok = mysqli_stmt_execute($stmt);
    if ($ok) return $otp;
    return false;
}

function validatePasswordResetOTP($email, $otp)
{
    global $conn;
    $sql = "SELECT * FROM password_resets WHERE email=? AND token=? AND expires_at > NOW() LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "ss", $email, $otp);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($res) === 0) return false;
    return mysqli_fetch_assoc($res);
}

function consumePasswordResetOTP($email, $otp)
{
    global $conn;
    $sql = "DELETE FROM password_resets WHERE email=? AND token=?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "ss", $email, $otp);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt) > 0;
}

function validatePasswordResetToken($token)
{
    global $conn;
    $sql = "SELECT * FROM password_resets WHERE token=? AND expires_at > NOW() LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($res) === 0) return false;
    return mysqli_fetch_assoc($res);
}

function consumePasswordResetToken($token)
{
    global $conn;
    $sql = "DELETE FROM password_resets WHERE token=?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_affected_rows($stmt) > 0;
}
?>