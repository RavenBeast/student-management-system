<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';

function getCurrentStudent()
{
    global $conn;

    $tokenData = getAuthUser();

    if(
        !$tokenData ||
        $tokenData['user_type'] !== 'student'
    )
    {
        return false;
    }

    $stmt =
    mysqli_prepare(
        $conn,
        "SELECT *
         FROM students
         WHERE id=?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $tokenData['user_id']
    );

    mysqli_stmt_execute($stmt);

    return mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

function getCurrentAdmin()
{
    global $conn;

    $tokenData = getAuthUser();

    if(
        !$tokenData ||
        $tokenData['user_type'] !== 'admin'
    )
    {
        return false;
    }

    $stmt =
    mysqli_prepare(
        $conn,
        "SELECT *
         FROM admins
         WHERE id=?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $tokenData['user_id']
    );

    mysqli_stmt_execute($stmt);

    return mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

function setAuthToken($token)
{
    setcookie(
        "auth_token",
        $token,
        [
            "expires" => time() + (60 * 60 * 24),
            "path" => "/",
            "httponly" => true,
            "samesite" => "Strict",
            "secure" => false
        ]
    );
}

/**
 * Create an auth token row and set cookie. Returns true on success.
 */
function createAuthToken($user_id, $user_type)
{
        global $conn;

        // Ensure table exists (in case the DB wasn't imported)
        $create = "CREATE TABLE IF NOT EXISTS auth_tokens (
            id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id    INT UNSIGNED NOT NULL,
            user_type  ENUM('admin','student') NOT NULL,
            token      VARCHAR(64)  NOT NULL UNIQUE,
            expires_at DATETIME     NOT NULL,
            created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token),
            INDEX idx_user  (user_id, user_type)
        ) ENGINE=InnoDB;";

        mysqli_query($conn, $create);

        $token  = generateToken();
        $expiry = generateExpiry();

        $sql = "INSERT INTO auth_tokens (user_id, user_type, token, expires_at) VALUES (?,?,?,?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return false;

        mysqli_stmt_bind_param($stmt, "isss", $user_id, $user_type, $token, $expiry);
        $ok = mysqli_stmt_execute($stmt);

        if ($ok && mysqli_stmt_affected_rows($stmt) > 0) {
                setAuthToken($token);
                return true;
        }

        return false;
}

function getAuthUser()
{
    global $conn;

    if (!isset($_COOKIE['auth_token'])) {
        return false;
    }

    $token = $_COOKIE['auth_token'];

    $sql = "SELECT * FROM auth_tokens
            WHERE token=?
            AND expires_at > NOW()
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "s",
        $token
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($result) === 0)
    {
        return false;
    }

    return mysqli_fetch_assoc($result);
}

function destroyAuthToken()
{
    global $conn;

    if(isset($_COOKIE['auth_token']))
    {
        $token = $_COOKIE['auth_token'];

        $sql =
        "DELETE FROM auth_tokens
         WHERE token=?";

        $stmt =
        mysqli_prepare($conn,$sql);

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $token
        );

        mysqli_stmt_execute($stmt);

        setcookie(
            "auth_token",
            "",
            time()-3600,
            "/"
        );
    }
}
?>