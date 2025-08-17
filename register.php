<?php
session_start();
$usersFile = 'users.json';
$users = file_exists($usersFile) ? json_decode(file_get_contents($usersFile), true) : [];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $password_confirm = trim($_POST['password_confirm']);

    if ($username === '' || $password === '' || $password_confirm === '') {
        $error = "يرجى ملء جميع الحقول.";
    } elseif ($password !== $password_confirm) {
        $error = "كلمة المرور غير متطابقة.";
    } else {
        // تحقق من وجود المستخدم مسبقًا
        $exists = false;
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                $exists = true;
                break;
            }
        }
        if ($exists) {
            $error = "اسم المستخدم موجود مسبقًا.";
        } else {
            $users[] = [
                'username' => $username,
                'password' => $password
            ];
            file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $success = "تم إنشاء الحساب بنجاح. يمكنك الآن تسجيل الدخول.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>إنشاء حساب جديد - لوحة IPTV</title>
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

    .register-container {
      background: #2e2e2e;
      padding: 40px 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.2);
      width: 360px;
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
    }

    .success {
      color: #10b981;
      margin-bottom: 15px;
      font-weight: bold;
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
  <div class="register-container">
    <h2>إنشاء حساب جديد</h2>
    <?php if ($error): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($success): ?>
      <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <input type="text" name="username" placeholder="اسم المستخدم" required />
      <input type="password" name="password" placeholder="كلمة المرور" required />
      <input type="password" name="password_confirm" placeholder="تأكيد كلمة المرور" required />
      <input type="submit" value="إنشاء الحساب" />
    </form>

    <p>هل لديك حساب؟ <a href="login.php">تسجيل الدخول</a></p>
  </div>
</body>
</html>