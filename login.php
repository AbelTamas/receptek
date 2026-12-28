<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $felhasznalonev = trim((string) ($_POST['felhasznalonev'] ?? ''));
    $jelszo = (string) ($_POST['jelszo'] ?? '');

    if ($felhasznalonev === '' || $jelszo === '') {
        $error = "Kérjük, add meg a felhasználónevet és a jelszót!";
    } else {
        $stmt = $conn->prepare(
            "SELECT id, felhasznalonev, jelszo_hash, szerep FROM felhasznalok WHERE felhasznalonev = ? LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("s", $felhasznalonev);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($user && password_verify($jelszo, $user['jelszo_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['felhasznalonev'];
                $_SESSION['szerep'] = $user['szerep'] ?? 'user';
                $_SESSION['user_role'] = $_SESSION['szerep'];

                header("Location: index.php");
                exit();
            }

            $error = "Helytelen felhasználónév vagy jelszó!";
        } else {
            $error = "A bejelentkezés jelenleg nem érhető el.";
        }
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
            <p class="error-msg"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="felhasznalonev">Felhasználónév:</label>
                <input id="felhasznalonev" type="text" name="felhasznalonev" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="jelszo">Jelszó:</label>
                <input id="jelszo" type="password" name="jelszo" required autocomplete="current-password">
            </div>
            <button type="submit">Belépés</button>
        </form>
    </div>
</body>
</html>
```[cite: 6]