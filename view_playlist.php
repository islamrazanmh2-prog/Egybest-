<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$admin = $_SESSION['username'];
$admin = preg_replace('/[^a-zA-Z0-9_-]/', '', $admin);

// مسار ملف القنوات للمدير الحالي
$channelsFile = "channels/$admin/channels.json";

// التحقق من وجود معرف قائمة التشغيل في الرابط
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$requestedPlaylistId = $_GET['id'];

// قراءة جميع قوائم التشغيل للمدير الحالي
$playlists = [];
if (file_exists($channelsFile)) {
    $playlists = json_decode(file_get_contents($channelsFile), true);
}

$currentPlaylist = null;
if (isset($playlists[$requestedPlaylistId])) {
    $currentPlaylist = $playlists[$requestedPlaylistId];
} else {
    // إذا لم يتم العثور على قائمة التشغيل، أعد التوجيه
    header("Location: dashboard.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <title>قنوات قائمة التشغيل: <?= htmlspecialchars($currentPlaylist['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" />
    <style>
        body {
            background: #f9f9f9;
            color: #333;
            min-height: 100vh;
            padding: 25px 15px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            background: white;
            padding: 35px 40px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            max-width: 900px;
            margin: auto;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 700;
            border-bottom: 3px solid #28a745;
            padding-bottom: 12px;
        }
        table {
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            font-size: 0.9rem;
            border: 1px solid #ccc;
        }
        table thead tr {
            background: #1e1e1e;
            color: #ffffff;
            font-weight: 600;
        }
        table tbody tr:nth-child(even) {
            background: #f2f2f2;
        }
        table tbody tr:hover {
            background: #e9e9e9;
            color: #333;
        }
        .btn-back {
            background-color: #6c757d;
            border-color: #6c757d;
            color: white;
        }
        .btn-back:hover {
            background-color: #5a6268;
            border-color: #545b62;
            color: white;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>قنوات قائمة التشغيل: **<?= htmlspecialchars($currentPlaylist['name']) ?>**</h1>
    
    <table class="table table-bordered table-striped text-center align-middle">
        <thead>
            <tr>
                <th>اسم القناة</th>
                </tr>
        </thead>
        <tbody>
            <?php if (!empty($currentPlaylist['channels'])): ?>
                <?php foreach ($currentPlaylist['channels'] as $channel): ?>
                    <tr>
                        <td><?= htmlspecialchars($channel['name']) ?></td>
                        </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="1" class="text-center">لا توجد قنوات في قائمة التشغيل هذه.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="text-center mt-4">
        <a href="dashboard.php" class="btn btn-back">العودة إلى لوحة التحكم</a>
    </div>

</div>

</body>
</html>