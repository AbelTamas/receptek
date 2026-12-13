<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $felhasznalonev = trim($_POST['felhasznalonev']);
    $jelszo = trim($_POST['jelszo']);

    // Ideiglenes egyszerű ellenőrzés a teszteléshez
    if ($felhasznalonev === 'admin' && $jelszo === 'admin123') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        header("Location: index.php");
        exit();
    } else {
        $error = "Helytelen felhasználónév vagy jelszó!";
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bejelentkezés - Receptgyűjtemény</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .login-card {
            width: 100%;
            max-width: 400px;
            box-sizing: border-box;
        }
        .login-card .form-group input,
        .login-card button[type="submit"] {
            width: 100%;
            box-sizing: border-box;
        }

        @media (max-width: 768px) {
            body {
                overflow-x: hidden;
                padding: 16px;
            }
            .login-card {
                padding: 24px 20px;
                margin: auto;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Bejelentkezés</h2>
        <?php if (!empty($error)): ?>
            <p class="error-msg"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <div class="form-group">
                <label>Felhasználónév:</label>
                <input type="text" name="felhasznalonev" required>
            </div>
            <div class="form-group">
                <label>Jelszó:</label>
                <input type="password" name="jelszo" required>
            </div>
            <button type="submit">Belépés</button>
        </form>
    </div>
</body>
</html>