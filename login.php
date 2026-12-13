
<?php
session_start();

/*
|--------------------------------------------------------------------------
| Project paths
|--------------------------------------------------------------------------
| Expected structure:
| land/
|   auth/login.php
|   dashboards/landintel_helpers.php
|   dashboards/surveyor_dashboard.php
|   dashboards/official_dashboard.php
|   dashboards/user_dashboard.php
|   dashboards/admin_dashboard.php
*/

$projectRoot = dirname(__DIR__);
$helperFile = $projectRoot . '/dashboards/landintel_helpers.php';

if (file_exists($helperFile)) {
    require_once $helperFile;
}

/*
|--------------------------------------------------------------------------
| Database connection
|--------------------------------------------------------------------------
| Render: Configure DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT.
| Local: Uses XAMPP defaults if environment variables are not set.
*/

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPassword = getenv('DB_PASSWORD') ?: '';
$dbName = getenv('DB_NAME') ?: 'survey_db';
$dbPort = (int)(getenv('DB_PORT') ?: 3306);

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli(
    $dbHost,
    $dbUser,
    $dbPassword,
    $dbName,
    $dbPort
);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed. Please check the database configuration.');
}

$conn->set_charset('utf8mb4');

$error = '';

/*
|--------------------------------------------------------------------------
| Login processing
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = strtolower(trim($_POST['role'] ?? ''));

    $allowedRoles = ['surveyor', 'official', 'user', 'admin'];

    if ($login_id === '' || $password === '') {

        $error = 'Please enter both Login ID and Password.';

    } elseif (!in_array($role, $allowedRoles, true)) {

        $error = 'Invalid user role.';

    } else {

        $stmt = $conn->prepare(
            "SELECT password, name
             FROM users
             WHERE login_id = ? AND role = ?
             LIMIT 1"
        );

        if (!$stmt) {

            error_log('Login query preparation failed: ' . $conn->error);
            $error = 'Unable to process login. Please try again.';

        } else {

            $stmt->bind_param('ss', $login_id, $role);
            $stmt->execute();
            $stmt->store_result();
            $stmt->bind_result($db_password, $db_name);

            if ($stmt->num_rows === 1) {

                $stmt->fetch();

                // Supports hashed passwords and existing legacy plain-text passwords.
                $passwordValid = password_verify($password, $db_password);

                if (!$passwordValid && $password === $db_password) {
                    $passwordValid = true;
                }

                if ($passwordValid) {

                    session_regenerate_id(true);

                    $_SESSION['username'] = $login_id;
                    $_SESSION['name'] = $db_name;
                    $_SESSION['role'] = $role;

                    if (function_exists('li_audit')) {
                        li_audit(
                            $conn,
                            'LOGIN_SUCCESS',
                            "role=$role",
                            $login_id
                        );
                    }

                    $dashboardFiles = [
                        'surveyor' => 'surveyor_dashboard.php',
                        'official' => 'official_dashboard.php',
                        'user' => 'user_dashboard.php',
                        'admin' => 'admin_dashboard.php'
                    ];

                    $dashboard = $projectRoot
                        . '/dashboards/'
                        . $dashboardFiles[$role];

                    if (file_exists($dashboard)) {

                        header(
                            'Location: ../dashboards/'
                            . $dashboardFiles[$role]
                        );
                        exit();

                    } else {

                        error_log('Dashboard file not found: ' . $dashboard);
                        $error = 'Dashboard not found. Please contact the administrator.';
                    }

                } else {

                    $error = 'Invalid password.';

                    if (function_exists('li_audit')) {
                        li_audit(
                            $conn,
                            'LOGIN_FAILED',
                            "wrong password, role=$role",
                            $login_id
                        );
                    }
                }

            } else {

                $error = 'Invalid Login ID or Role.';
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login - Land Survey System</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body {
    min-height: 100vh;
    background: #e6f2ed;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.container {
    width: 1100px;
    max-width: 100%;
    min-height: 600px;
    display: flex;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(0,0,0,0.35);
}

.left {
    width: 50%;
    background: #1b5e20;
    padding: 25px;
    display: flex;
    flex-direction: column;
}

.left h1 {
    color: white;
    font-size: 24px;
}

.left p {
    color: #c8e6c9;
    font-size: 14px;
    margin-bottom: 12px;
}

#map {
    flex: 1;
    min-height: 350px;
    border-radius: 15px;
    border: 3px solid rgba(255,255,255,0.4);
}

.right {
    width: 50%;
    background: #dff3e3;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
}

.login-box {
    width: 100%;
    max-width: 360px;
    text-align: center;
    color: #2e7d32;
}

.user-type-container {
    display: flex;
    gap: 8px;
    margin-bottom: 25px;
}

.user-type-box {
    flex: 1;
    padding: 15px 5px;
    background: #c8e6c9;
    border-radius: 10px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: .3s;
}

.user-type-box:hover {
    background: #a5d6a7;
    transform: translateY(-3px);
}

.user-type-box.active {
    background: #2e7d32;
    color: white;
    border-color: #1b5e20;
}

.user-type-box i {
    font-size: 22px;
    margin-bottom: 8px;
    display: block;
}

.user-type-box span {
    font-size: 12px;
    font-weight: 600;
}

.input-group {
    position: relative;
    background: #c8e6c9;
    border-radius: 40px;
    height: 54px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
}

.input-group input {
    width: 100%;
    height: 100%;
    border: none;
    background: none;
    outline: none;
    padding: 0 65px;
}

.icon-circle {
    width: 52px;
    height: 52px;
    background: white;
    border-radius: 50%;
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,.15);
}

.icon-left {
    left: -6px;
}

.icon-right {
    right: -6px;
}

.login-btn {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 40px;
    background: #2e7d32;
    color: white;
    font-weight: 600;
    cursor: pointer;
}

.login-btn:hover {
    background: #1b5e20;
}

.error {
    color: #c62828;
    margin-bottom: 15px;
    font-size: 14px;
}

.links {
    margin-top: 12px;
    font-size: 13px;
}

.links a {
    color: #2e7d32;
    text-decoration: none;
    font-weight: 500;
}

.links a:hover {
    text-decoration: underline;
}

@media(max-width: 750px) {
    .container {
        flex-direction: column;
    }

    .left, .right {
        width: 100%;
    }

    .left {
        min-height: 300px;
    }

    #map {
        min-height: 220px;
    }

    .right {
        min-height: 450px;
    }
}

</style>
</head>

<body>

<div class="container">

    <div class="left">

        <h1>Land Survey System</h1>

        <p>Official Land & Boundary Monitoring</p>

        <div id="map"></div>

    </div>

    <div class="right">

        <div class="login-box">

            <?php if ($error !== ''): ?>
                <div class="error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="user-type-container">

                <div class="user-type-box active" data-role="surveyor">
                    <i class="fa-solid fa-ruler-combined"></i>
                    <span>SURVEYOR</span>
                </div>

                <div class="user-type-box" data-role="official">
                    <i class="fa-solid fa-landmark"></i>
                    <span>OFFICIAL</span>
                </div>

                <div class="user-type-box" data-role="user">
                    <i class="fa-solid fa-user"></i>
                    <span>USER</span>
                </div>

                <div class="user-type-box" data-role="admin">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>ADMIN</span>
                </div>

            </div>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="role"
                    id="roleInput"
                    value="surveyor"
                >

                <div class="input-group">

                    <div class="icon-circle icon-left">
                        <i class="fa-solid fa-id-card"></i>
                    </div>

                    <input
                        type="text"
                        name="login_id"
                        id="loginId"
                        placeholder="Surveyor ID"
                        required
                    >

                </div>

                <div class="input-group">

                    <input
                        type="password"
                        name="password"
                        placeholder="Password"
                        required
                    >

                    <div class="icon-circle icon-right">
                        <i class="fa-solid fa-lock"></i>
                    </div>

                </div>

                <button type="submit" class="login-btn" name="login">
                    LOGIN
                </button>

                <div class="links" id="extraLinks">

                    <a href="forgot_password.php">
                        Forgot Password?
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const map = L.map('map').setView([12.9716, 77.5946], 12);

L.tileLayer(
    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    {
        attribution: '&copy; OpenStreetMap contributors'
    }
).addTo(map);

L.marker([12.9716, 77.5946])
    .addTo(map)
    .bindPopup('Survey Area - Bengaluru');

const boxes = document.querySelectorAll('.user-type-box');

const roleInput = document.getElementById('roleInput');

const loginId = document.getElementById('loginId');

const extraLinks = document.getElementById('extraLinks');

boxes.forEach(box => {

    box.addEventListener('click', () => {

        boxes.forEach(item => {
            item.classList.remove('active');
        });

        box.classList.add('active');

        const role = box.dataset.role;

        roleInput.value = role;

        loginId.placeholder =
            role === 'surveyor' ? 'Surveyor ID' :
            role === 'official' ? 'Official ID' :
            role === 'admin' ? 'Admin ID' :
            'User ID / Email';

        if (role === 'user') {

            extraLinks.innerHTML = `
                <a href="forgot_password.php">Forgot Password?</a><br>
                New here? <a href="register.php">Register</a>
            `;

        } else {

            extraLinks.innerHTML = `
                <a href="forgot_password.php">Forgot Password?</a>
            `;
        }

    });

});

</script>

</body>
</html>
