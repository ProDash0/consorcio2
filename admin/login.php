<?php
session_start();

$admin_user = "admin";
$admin_pass = "F#1admin";

if (isset($_POST['login'])) {
    if ($_POST['user'] === $admin_user && $_POST['pass'] === $admin_pass) {
        $_SESSION['admin_auth'] = true;
        header("Location: index.php");
        exit;
    } else {
        $error = "Acesso Negado. Credenciais Inválidas.";
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_auth']);
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - Transprocred</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { background: #000; color: #fff; font-family: 'Outfit', sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .login-box { background: #111; padding: 40px; border-radius: 12px; border-top: 4px solid #f00; width: 300px; text-align: center; }
        h1 { color: #f00; font-size: 1.5rem; margin-bottom: 20px; }
        input { width: 100%; padding: 12px; margin-bottom: 15px; background: #222; border: 1px solid #333; color: #fff; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f00; border: none; color: #fff; font-weight: 600; border-radius: 6px; cursor: pointer; }
        .error { color: #f00; font-size: 0.8rem; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>ADMIN ACCESS</h1>
        <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
        <form method="POST">
            <input type="text" name="user" placeholder="Usuário" required>
            <input type="password" name="pass" placeholder="Senha" required>
            <button type="submit" name="login">ENTRAR NO SISTEMA</button>
        </form>
    </div>
</body>
</html>
