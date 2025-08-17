<?php
session_start();
$usersFile = 'users.json';
$users = file_exists($usersFile) ? json_decode(file_get_contents($usersFile), true) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    foreach ($users as $user) {
        if ($user['username'] === $username && $user['password'] === $password) {
            $_SESSION['username'] = $username;
            header("Location: dashboard.php");
            exit;
        }
    }
    $error = "بيانات الدخول غير صحيحة.";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>تسجيل الدخول - لوحة IPTV</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<style>
  body {
    font-family: Arial, sans-serif;
    background-color: #f9f9f9;
    margin: 0;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100vh;
    direction: rtl;
  }

  .login-container {
    background: #2e2e2e;
    padding: 40px 30px;
    border-radius: 10px;
    box-shadow: 0 0 10px rgba(0,0,0,0.2);
    width: 320px;
    color: #fff;
  }

  h2 {
    margin-bottom: 25px;
    text-align: center;
    color: #ffffff;
    border-bottom: 2px solid #28a745;
    padding-bottom: 10px;
  }

  input[type="text"], input[type="password"] {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid #475569;
    border-radius: 8px;
    background: #1e1e1e;
    color: #f8fafc;
    font-size: 1rem;
    transition: 0.3s ease;
  }

  input[type="text"]:focus, input[type="password"]:focus {
    border-color: #28a745;
    box-shadow: 0 0 5px #28a745;
    outline: none;
  }

  input[type="submit"] {
    background-color: #28a745;
    color: #fff;
    border: none;
    padding: 12px;
    width: 100%;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
    transition: background-color 0.3s ease;
  }

  input[type="submit"]:hover {
    background-color: #218838;
  }

  .error {
    color: #ef4444;
    margin-bottom: 15px;
    font-weight: bold;
    text-align: center;
  }

  p {
    margin-top: 20px;
    text-align: center;
  }

  a {
    color: #3b82f6;
    text-decoration: none;
  }

  a:hover {
    text-decoration: underline;
  }
</style>
</head>
<body>
  <div class="login-container">
    <h2>تسجيل الدخول</h2>
    <?php if (isset($error)): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" autocomplete="off">
      <input type="text" name="username" placeholder="اسم المستخدم" required />
      <input type="password" name="password" placeholder="كلمة المرور" required />
      <input type="submit" value="دخول" />
    </form>
    <p>ليس لديك حساب؟ <a href="register.php">إنشاء حساب جديد</a></p>
  </div>
</body>
</html>