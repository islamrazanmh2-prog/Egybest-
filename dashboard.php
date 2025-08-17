<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$admin = $_SESSION['username'];
$admin = preg_replace('/[^a-zA-Z0-9_-]/', '', $admin);

// مسار ملفات المدير الحالي (المسجل دخوله)
$clientsFile = "clients/$admin/clients.json";
$channelsFile = "channels/$admin/channels.json";

// **** تم تحديث هذا الجزء: تحديد مجلد المدير المالك بـ "123456" ****
$ownerAdminFolder = "123456"; // هذا هو اسم مجلدك كمدير مالك
$ownerChannelsFile = "channels/" . $ownerAdminFolder . "/channels.json";
// **** انتهى التحديث هنا ****


// التأكد من وجود مجلدات العملاء والقنوات للمدير الحالي
if (!file_exists("clients/$admin")) mkdir("clients/$admin", 0777, true);
if (!file_exists("channels/$admin")) mkdir("channels/$admin", 0777, true);

// التأكد من وجود ملفات JSON للعملاء والقنوات للمدير الحالي
if (!file_exists($clientsFile)) {
    file_put_contents($clientsFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
if (!file_exists($channelsFile)) {
    file_put_contents($channelsFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// التأكد من وجود ملف قنوات المدير المالك (إذا لم يكن موجودًا، لن يتمكن الآخرون من الجلب منه)
if (!file_exists($ownerChannelsFile)) {
    // يمكنك إضافة رسالة خطأ هنا أو إنشاء الملف فارغًا
    // للغرض الحالي، لن يجد المدراء الآخرون قنوات لجلبها إذا لم يكن هذا الملف موجودًا
    file_put_contents($ownerChannelsFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}


// قراءة بيانات العملاء وقوائم التشغيل للمدير الحالي
$clients = json_decode(file_get_contents($clientsFile), true);
$playlists = json_decode(file_get_contents($channelsFile), true);

// **** تم تحديث هذا الجزء: دالة جديدة لجلب الهوست فقط ****
function getBaseHost() {
    $host = $_SERVER['HTTP_HOST'];
    return $host;
}
// **** انتهى التحديث هنا ****

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// --- معالجة إضافة مستخدم ---
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $expiry = $_POST['expiry'];

    if ($username !== '' && $password !== '') {
        $exists = false;
        foreach ($clients as $client) {
            if ($client['id'] === $username) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $clients[] = [
                'id' => $username,
                'password' => $password,
                'expiry' => $expiry,
                'playlists' => []
            ];
            file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    header("Location: dashboard.php");
    exit;
}

// --- معالجة إضافة مستخدمين عشوائيين ---
if (isset($_POST['add_random_users'])) {
    $numUsers = intval($_POST['num_random_users']);
    $addAllPlaylists = isset($_POST['random_users_add_all_playlists']);
    $expiryDate = $_POST['random_users_expiry'];

    if ($numUsers > 0) {
        for ($i = 0; $i < $numUsers; $i++) {
            $username = generateRandomString(8);
            $password = generateRandomString(12);
            $userPlaylists = $addAllPlaylists ? array_keys($playlists) : [];

            $clients[] = [
                'id' => $username,
                'password' => $password,
                'expiry' => $expiryDate,
                'playlists' => $userPlaylists
            ];
        }
        file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    header("Location: dashboard.php");
    exit;
}

// --- معالجة حذف مستخدم ---
if (isset($_GET['delete_user'])) {
    $userToDelete = $_GET['delete_user'];
    foreach ($clients as $index => $client) {
        if ($client['id'] === $userToDelete) {
            array_splice($clients, $index, 1);
            file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            break;
        }
    }
    header("Location: dashboard.php");
    exit;
}

// --- معالجة تحديث قوائم تشغيل المستخدم (من النموذج المنبثق) ---
if (isset($_POST['update_user_playlists'])) {
    $userToUpdate = $_POST['user_id'];
    $selectedPlaylists = $_POST['selected_playlists'] ?? [];

    foreach ($clients as &$client) {
        if ($client['id'] === $userToUpdate) {
            $client['playlists'] = $selectedPlaylists;
            file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            break;
        }
    }
    unset($client);
    header("Location: dashboard.php");
    exit;
}

// --- معالجة حذف قائمة تشغيل كاملة ---
if (isset($_GET['delete_playlist'])) {
    $playlistToDelete = $_GET['delete_playlist'];
    if (isset($playlists[$playlistToDelete])) {
        unset($playlists[$playlistToDelete]);
        file_put_contents($channelsFile, json_encode($playlists, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        foreach ($clients as &$client) {
            if (($key = array_search($playlistToDelete, $client['playlists'])) !== false) {
                unset($client['playlists'][$key]);
                $client['playlists'] = array_values($client['playlists']);
            }
        }
        file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    header("Location: dashboard.php");
    exit;
}

// --- معالجة حذف جميع قوائم التشغيل ---
if (isset($_GET['delete_all_playlists'])) {
    $playlists = [];
    file_put_contents($channelsFile, json_encode($playlists, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    foreach ($clients as &$client) {
        $client['playlists'] = [];
    }
    file_put_contents($clientsFile, json_encode($clients, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    header("Location: dashboard.php");
    exit;
}

// --- معالجة رفع ملف M3U ---
if (isset($_POST['upload_m3u'])) {
    $playlistName = "New Channels"; // اسم ثابت للقائمة الجديدة

    if (isset($_FILES['m3u_file']) && $_FILES['m3u_file']['error'] == 0) {
        $lines = file($_FILES['m3u_file']['tmp_name']);
        $newChannels = [];
        $name = null;
        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos($line, '#EXTINF:') === 0) {
                $name = trim(substr($line, strpos($line, ',') + 1));
            } elseif (filter_var($line, FILTER_VALIDATE_URL)) {
                $newChannels[] = ['name' => $name ?? 'بدون اسم', 'url' => $line];
                $name = null;
            }
        }

        // البحث عن قائمة "New Channels" أو إنشائها
        $found = false;
        $targetPlaylistId = null;
        foreach ($playlists as $id => $pl) {
            if ($pl['name'] === $playlistName) {
                $targetPlaylistId = $id;
                $found = true;
                break;
            }
        }

        if ($found) {
            // إضافة القنوات الجديدة إلى القائمة الموجودة
            $playlists[$targetPlaylistId]['channels'] = array_merge($playlists[$targetPlaylistId]['channels'], $newChannels);
        } else {
            // إنشاء قائمة جديدة باسم "New Channels"
            $playlistId = uniqid('playlist_');
            $playlists[$playlistId] = [
                'name' => $playlistName,
                'channels' => $newChannels
            ];
        }

        file_put_contents($channelsFile, json_encode($playlists, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header("Location: dashboard.php");
        exit;
    } else {
            $_SESSION['error_message'] = 'حدث خطأ في رفع ملف M3U. يرجى المحاولة مرة أخرى.';
            header("Location: dashboard.php");
            exit;
    }
}

// --- معالجة إضافة قنوات من رابط ---
if (isset($_POST['add_channels_from_url'])) {
    $playlistName = "New Channels"; // اسم ثابت للقائمة الجديدة
    $m3uUrl = trim($_POST['m3u_url']);

    if (!empty($m3uUrl) && filter_var($m3uUrl, FILTER_VALIDATE_URL)) {
        $m3uContent = @file_get_contents($m3uUrl);
        if ($m3uContent !== false) {
            $lines = explode("\n", $m3uContent);
            $newChannels = [];
            $name = null;
            foreach ($lines as $line) {
                $line = trim($line);
                if (strpos($line, '#EXTINF:') === 0) {
                    $name = trim(substr($line, strpos($line, ',') + 1));
                } elseif (filter_var($line, FILTER_VALIDATE_URL)) {
                    $newChannels[] = ['name' => $name ?? 'بدون اسم', 'url' => $line];
                    $name = null;
                }
            }

            // البحث عن قائمة "New Channels" أو إنشائها
            $found = false;
            $targetPlaylistId = null;
            foreach ($playlists as $id => $pl) {
                if ($pl['name'] === $playlistName) {
                    $targetPlaylistId = $id;
                    $found = true;
                    break;
                }
            }

            if ($found) {
                // إضافة القنوات الجديدة إلى القائمة الموجودة
                $playlists[$targetPlaylistId]['channels'] = array_merge($playlists[$targetPlaylistId]['channels'], $newChannels);
            } else {
                // إنشاء قائمة جديدة باسم "New Channels"
                $playlistId = uniqid('playlist_');
                $playlists[$playlistId] = [
                    'name' => $playlistName,
                    'channels' => $newChannels
                ];
            }

            file_put_contents($channelsFile, json_encode($playlists, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            header("Location: dashboard.php");
            exit;
        } else {
            $_SESSION['error_message'] = 'تعذر جلب المحتوى من الرابط المحدد.';
        }
    } else {
        $_SESSION['error_message'] = 'الرابط المدخل غير صالح.';
    }
    header("Location: dashboard.php");
    exit;
}

// --- معالجة إضافة قنوات المدير المالك (أنت) كقائمة تشغيل جديدة ---
if (isset($_GET['add_my_channels_as_playlist'])) {
    $managerPlaylistName = "My Channels"; // اسم القائمة الجديدة التي ستظهر للمستخدمين

    // **** تم تحديث هذا الجزء: قراءة ملف channels.json الخاص بالمدير المالك (أنت) ****
    // تأكد أن المسار `$ownerChannelsFile` صحيح (تم تحديده في بداية الملف)
    if (file_exists($ownerChannelsFile)) {
        $ownerChannelsContent = file_get_contents($ownerChannelsFile);
        $allOwnerChannels = json_decode($ownerChannelsContent, true);
    } else {
        $_SESSION['error_message'] = 'ملف قنوات المدير المالك غير موجود في المسار المحدد (channels/123456/channels.json).';
        header("Location: dashboard.php");
        exit;
    }
    // **** انتهى التحديث هنا ****

    // نجمع جميع القنوات من جميع القوائم الموجودة في ملف المدير المالك
    $combinedChannels = [];
    if (!empty($allOwnerChannels)) {
        foreach ($allOwnerChannels as $pl_id => $pl_data) {
            if (isset($pl_data['channels']) && is_array($pl_data['channels'])) {
                foreach ($pl_data['channels'] as $channel) {
                    // تجنب تكرار القنوات إذا كانت متطابقة (اسم ورابط)
                    $isDuplicate = false;
                    foreach ($combinedChannels as $existingChannel) {
                        if (isset($existingChannel['name']) && isset($existingChannel['url']) &&
                            $existingChannel['name'] === $channel['name'] && $existingChannel['url'] === $channel['url']) {
                            $isDuplicate = true;
                            break;
                        }
                    }
                    if (!$isDuplicate) {
                        $combinedChannels[] = $channel;
                    }
                }
            }
        }
    }

    if (!empty($combinedChannels)) {
        // التحقق مما إذا كانت القائمة "My Master Channels" موجودة بالفعل في ملف المدير الحالي
        $foundManagerPlaylist = false;
        $targetManagerPlaylistId = null;
        foreach ($playlists as $id => $pl) {
            if ($pl['name'] === $managerPlaylistName) {
                $targetManagerPlaylistId = $id;
                $foundManagerPlaylist = true;
                break;
            }
        }

        if ($foundManagerPlaylist) {
            // تحديث القائمة الموجودة (مسحها وإعادة إضافتها لضمان التحديث الكامل وتجنب التكرار داخل هذه القائمة)
            $playlists[$targetManagerPlaylistId]['channels'] = $combinedChannels;
            $_SESSION['success_message'] = 'تم تحديث قائمة "' . htmlspecialchars($managerPlaylistName) . '" بنجاح من قنوات المدير المالك.';
        } else {
            // إضافة قائمة تشغيل جديدة بالاسم المحدد إلى ملف المدير الحالي
            $newPlaylistId = uniqid('playlist_');
            $playlists[$newPlaylistId] = [
                'name' => $managerPlaylistName,
                'channels' => $combinedChannels
            ];
            $_SESSION['success_message'] = 'تمت إضافة قائمة "' . htmlspecialchars($managerPlaylistName) . '" بنجاح من قنوات المدير المالك.';
        }

        // حفظ التغييرات في ملف قنوات المدير الحالي
        file_put_contents($channelsFile, json_encode($playlists, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    } else {
        $_SESSION['error_message'] = 'لا توجد قنوات في ملف قنوات المدير المالك لإضافتها.';
    }
    header("Location: dashboard.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8" />
<title>لوحة تحكم IPTV</title>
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
        max-width: 1100px;
        margin: auto;
    }

    h1, h2 {
        color: #333;
        margin-bottom: 30px;
        text-align: center;
        font-weight: 700;
        border-bottom: 3px solid #28a745;
        padding-bottom: 12px;
    }

    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }
    .dashboard-header span {
        font-weight: bold;
        color: #555;
    }
    .dashboard-header .admin-name {
        color: #28a745;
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

    /* أزرار */
    .btn-primary {
        background-color: #28a745;
        border-color: #28a745;
        font-weight: 600;
        transition: background-color 0.3s ease;
        color: #ffffff;
    }
    .btn-primary:hover, .btn-primary:focus {
        background-color: #218838;
        border-color: #218838;
        color: #ffffff;
    }

    .btn-success {
        background-color: #28a745;
        border-color: #28a745;
        font-weight: 600;
        transition: background-color 0.3s ease;
        color: #ffffff;
    }
    .btn-success:hover, .btn-success:focus {
        background-color: #218838;
        border-color: #218838;
        color: #ffffff;
    }

    .btn-danger {
        background-color: #dc3545;
        border-color: #dc3545;
        font-weight: 600;
        transition: background-color 0.3s ease;
        color: #ffffff;
    }
    .btn-danger:hover, .btn-danger:focus {
        background-color: #c82333;
        border-color: #c82333;
        color: #ffffff;
    }

    .btn-outline-light {
        color: #28a745;
        border-color: #28a745;
        transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
    }
    .btn-outline-light:hover {
        background-color: #28a745;
        color: #ffffff;
        border-color: #28a745;
    }

    /* حقول الإدخال */
    input.form-control, textarea.form-control {
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 1rem;
        font-family: Arial, sans-serif;
        color: #333;
        background-color: #ffffff;
        resize: vertical;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }
    input.form-control:focus, textarea.form-control:focus {
        outline: none;
        border-color: #28a745;
        box-shadow: 0 0 5px rgba(40, 167, 69, 0.5);
        background-color: #ffffff;
    }

    input[readonly] {
        cursor: pointer;
        user-select: all;
        background-color: #f0f0f0;
    }

    label.form-label {
        color: #555;
        font-weight: 600;
    }

    a {
        color: #28a745;
        text-decoration: none;
        font-weight: 600;
    }
    a:hover {
        color: #218838;
        text-decoration: underline;
    }

    .d-grid {
        display: grid;
    }

    .mb-3, .mb-2 {
        margin-bottom: 1rem !important;
    }

    table th, table td {
        vertical-align: middle;
        white-space: nowrap;
    }

    input.form-control[type="text"][readonly] {
        white-space: nowrap;
        overflow-x: auto;
    }

    .message-box {
      padding: 12px;
      margin-bottom: 20px;
      border-radius: 8px;
      text-align: center;
      font-weight: bold;
    }
    .error-message {
      background-color: #fee2e2;
      color: #991b1b;
      border: 1px solid #ef4444;
    }
    .success-message {
      background-color: #e6ffed;
      color: #166534;
      border: 1px solid #28a745;
    }

    /* أنماط الـ Modal */
    .modal-content {
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .modal-header {
        background-color: #28a745;
        color: white;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
    }
    .modal-title {
        font-weight: bold;
    }
    .modal-body .form-check-label {
        color: #333;
        font-weight: normal;
    }
    .modal-footer {
        border-top: 1px solid #eee;
    }
    .modal-footer .btn-secondary {
        background-color: #6c757d;
        border-color: #6c757d;
    }
    .modal-footer .btn-secondary:hover {
        background-color: #5a6268;
        border-color: #545b62;
    }

    /* نمط الزر الجديد "اضغط هنا لتحصل على القنوات" */
    .get-channels-button {
        display: block; /* لجعل الزر يأخذ عرضًا كاملاً */
        width: fit-content; /* لجعل العرض مناسبًا للمحتوى */
        margin: 20px auto 30px auto; /* توسيط الزر وإضافة مسافات */
        padding: 15px 30px;
        background-color: #007bff; /* لون أزرق جذاب */
        color: white;
        font-size: 1.2rem;
        font-weight: bold;
        border-radius: 10px;
        text-align: center;
        text-decoration: none;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        transition: background-color 0.3s ease, transform 0.2s ease;
        border: none;
    }
    .get-channels-button:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
        color: white; /* تأكد من بقاء النص أبيض عند التحويم */
        text-decoration: none; /* إزالة التسطير عند التحويم */
    }
    .get-channels-button:active {
        transform: translateY(0);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    /* أنماط إضافية للنافذة المنبثقة الجديدة للعد التنازلي */
    #adCountdownModal .modal-content {
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }
    #adCountdownModal .modal-header {
        background-color: #28a745; /* لون أخضر جذاب */
        color: white;
        border-bottom: none;
        padding: 15px 20px;
    }
    #adCountdownModal .modal-title {
        font-size: 1.5rem;
        font-weight: 700;
    }
    #adCountdownModal .modal-body {
        padding: 25px 20px;
    }
    #adCountdownModal .modal-body p {
        font-size: 1.1rem;
        color: #555;
        margin-bottom: 15px;
    }
    #adCountdownModal .progress {
        height: 15px;
        border-radius: 8px;
        background-color: #e9ecef;
    }
    #adCountdownModal .progress-bar {
        border-radius: 8px;
        transition: width 1s linear; /* لجعل شريط التقدم يتحرك بسلاسة */
    }
    #countdownText {
        margin-top: 10px;
        color: #28a745; /* لون النص الأخضر للعد التنازلي */
    }
    #ad-container {
        min-height: 50px; /* لتوفير مساحة للإعلان */
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
        border: 1px solid #eee; /* إطار خفيف للإعلان */
        background-color: #f8f9fa;
    }
</style>
</head>
<body>

<div class="container">
    <div class="dashboard-header">
        <span>مرحباً بك، <span class="admin-name"><?= htmlspecialchars($admin) ?></span>!</span>
        <div class="d-flex align-items-center">
            <span class="ms-3">التاريخ: <?= date('Y-m-d') ?></span>
        </div>
    </div>

    <script type="text/javascript">
        atOptions = {
            'key' : 'f89523a2fbb1ef71bca96f67bec12fd7',
            'format' : 'iframe',
            'height' : 90,
            'width' : 728,
            'params' : {}
        };
    </script>
    <script type="text/javascript" src="//www.highperformanceformat.com/f89523a2fbb1ef71bca96f67bec12fd7/invoke.js"></script>

    <h1>لوحة تحكم IPTV</h1>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message-box error-message mt-3"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="message-box success-message mt-3"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <h2>➕ إضافة مستخدم يدويًا</h2>
    <form method="post" class="row g-3">
        <div class="col-md-3">
            <input type="text" name="username" class="form-control" placeholder="اسم المستخدم" required autocomplete="off" />
        </div>
        <div class="col-md-3">
            <input type="text" name="password" class="form-control" placeholder="كلمة المرور" required autocomplete="off" />
        </div>
        <div class="col-md-3">
            <input type="date" name="expiry" class="form-control" required />
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" name="add_user" class="btn btn-success">إضافة</button>
        </div>
    </form>

    <hr>

    <h2>✨ إضافة مستخدمين عشوائيين</h2>
    <form method="post" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="num_random_users" class="form-label">عدد المستخدمين:</label>
            <input type="number" id="num_random_users" name="num_random_users" class="form-control" value="1" min="1" required />
        </div>
        <div class="col-md-3">
            <label for="random_users_expiry" class="form-label">تاريخ الانتهاء:</label>
            <input type="date" id="random_users_expiry" name="random_users_expiry" class="form-control" required />
        </div>
        <div class="col-md-3 form-check d-flex align-items-center mb-0">
            <input type="checkbox" id="random_users_add_all_playlists" name="random_users_add_all_playlists" class="form-check-input mt-0" style="margin-left: 8px;" />
            <label class="form-check-label" for="random_users_add_all_playlists">
                إضافة كل القوائم تلقائيًا
            </label>
        </div>
        <div class="col-md-3 d-grid">
            <button type="submit" name="add_random_users" class="btn btn-primary">إنشاء عشوائي</button>
        </div>
    </form>

    <hr>

    <h2>👥 المستخدمون</h2>
    <table class="table table-bordered table-striped text-center align-middle">
        <thead>
            <tr>
                <th>اسم المستخدم</th>
                <th>عدد القوائم</th>
                <th>تاريخ الانتهاء</th>
                <th>الخيارات</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($clients)): ?>
            <?php foreach ($clients as $data): ?>
                <?php $user = $data['id']; ?>
                <tr>
                    <td><?= htmlspecialchars($user) ?></td>
                    <td><?= count($data['playlists'] ?? []) ?></td>
                    <td><?= htmlspecialchars($data['expiry'] ?? '-') ?></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-info text-white mb-1 d-block"
                                data-bs-toggle="modal"
                                data-bs-target="#showUserDataModal"
                                data-user-id="<?= htmlspecialchars($user) ?>"
                                data-password="<?= htmlspecialchars($data['password']) ?>"
                                data-base-host="<?= htmlspecialchars(getBaseHost()) ?>"
                                onclick="showUserDataInModal(this)">
                            ℹ️ عرض البيانات
                        </button>
                        <button type="button" class="btn btn-sm btn-info text-white mb-1 d-block"
                                data-bs-toggle="modal"
                                data-bs-target="#assignPlaylistsModal"
                                data-user-id="<?= htmlspecialchars($user) ?>"
                                data-current-playlists='<?= json_encode($data['playlists'] ?? []) ?>'
                                onclick="loadPlaylistsIntoModal(this)">
                            📝 تعديل القوائم
                        </button>
                        <a href="?delete_user=<?= urlencode($user) ?>" class="btn btn-sm btn-danger d-block" onclick="return confirm('هل أنت متأكد من حذف المستخدم؟')" title="حذف المستخدم">🗑 حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4" class="text-center">لا يوجد مستخدمون</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    
    <div id="container-b2334c36f104f8e0273f19d39ca6287b"></div>
    <hr>

    <h2>📁 رفع ملف M3U جديد (يضاف إلى "New Channels")</h2>
    <form method="post" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-9">
            <label for="m3u_file" class="form-label">ملف M3U:</label>
            <input type="file" id="m3u_file" name="m3u_file" class="form-control" accept=".m3u,.txt" required />
        </div>
        <div class="col-md-3 d-grid align-self-end">
            <button type="submit" name="upload_m3u" class="btn btn-primary">رفع وإضافة القنوات</button>
        </div>
    </form>

    <hr>

    <h2>🔗 إضافة قنوات من رابط M3U (يضاف إلى "New Channels")</h2>
    <form method="post" class="row g-3">
        <div class="col-md-9">
            <label for="m3u_url" class="form-label">رابط M3U:</label>
            <input type="url" id="m3u_url" name="m3u_url" class="form-control" placeholder="أدخل رابط M3U هنا (مثال: http://example.com/playlist.m3u)" required />
        </div>
        <div class="col-md-3 d-grid align-self-end">
            <button type="submit" name="add_channels_from_url" class="btn btn-primary">إضافة القنوات من الرابط</button>
        </div>
    </form>

    <hr>

    <script type="text/javascript">
        atOptions = {
            'key' : 'f89523a2fbb1ef71bca96f67bec12fd7',
            'format' : 'iframe',
            'height' : 90,
            'width' : 728,
            'params' : {}
        };
    </script>
    <script type="text/javascript" src="//www.highperformanceformat.com/f89523a2fbb1ef71bca96f67bec12fd7/invoke.js"></script>

    <h2>📺 قوائم التشغيل</h2>

    <a href="#" class="get-channels-button"
        onclick="showAdCountdownModal(); return false;">
        ✨ اضغط هنا لتحصل على القنوات ✨
    </a>


    <div class="mb-3">
        <a href="?delete_all_playlists=1" class="btn btn-danger" onclick="return confirm('هل أنت متأكد من حذف جميع قوائم التشغيل؟ هذا سيحذفها من جميع المستخدمين أيضًا!')">🗑 حذف جميع قوائم التشغيل</a>
    </div>
    <table class="table table-bordered table-striped text-center align-middle">
        <thead>
            <tr>
                <th>اسم القائمة</th>
                <th>عدد القنوات</th>
                <th>الخيارات</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($playlists)): ?>
            <?php foreach ($playlists as $playlistId => $playlistData): ?>
                <tr>
                    <td><?= htmlspecialchars($playlistData['name']) ?></td>
                    <td><?= count($playlistData['channels']) ?></td>
                    <td>
                        <a href="view_playlist.php?id=<?= urlencode($playlistId) ?>" class="btn btn-sm btn-info text-white mb-1" title="عرض القنوات">👁️ عرض القنوات</a>
                        <a href="?delete_playlist=<?= urlencode($playlistId) ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف قائمة التشغيل هذه؟ هذا سيحذفها من جميع المستخدمين الذين يمتلكونها أيضًا!')" title="حذف القائمة">🗑 حذف القائمة</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="3" class="text-center">لا توجد قوائم تشغيل مضافة</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="modal fade" id="showUserDataModal" tabindex="-1" aria-labelledby="showUserDataModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="showUserDataModalLabel">بيانات المستخدم: <span id="userDataModalUsername"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="modalUserId" class="form-label">اسم المستخدم:</label>
                        <input type="text" id="modalUserId" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="modalPassword" class="form-label">كلمة المرور:</label>
                        <input type="text" id="modalPassword" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="modalHost" class="form-label">الهوست:</label>
                        <input type="text" id="modalHost" class="form-control" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="assignPlaylistsModal" tabindex="-1" aria-labelledby="assignPlaylistsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="dashboard.php">
                    <div class="modal-header">
                        <h5 class="modal-title" id="assignPlaylistsModalLabel">تعديل قوائم التشغيل للمستخدم: <span id="modal-username"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="modal-user-id">
                        <?php if (!empty($playlists)): ?>
                            <?php foreach ($playlists as $playlistId => $playlistData): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="selected_playlists[]" value="<?= htmlspecialchars($playlistId) ?>" id="playlist_<?= htmlspecialchars($playlistId) ?>">
                                    <label class="form-check-label" for="playlist_<?= htmlspecialchars($playlistId) ?>">
                                        <?= htmlspecialchars($playlistData['name']) ?> (<?= count($playlistData['channels']) ?> قناة)
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted">لا توجد قوائم تشغيل متاحة لتعيينها.</p>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" name="update_user_playlists" class="btn btn-primary">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="adCountdownModal" tabindex="-1" aria-labelledby="adCountdownModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adCountdownModalLabel">الرجاء الانتظار...</h5>
                </div>
                <div class="modal-body text-center">
                    <p>سيتم جلب القنوات بعد عرض إعلان قصير.</p>
                    <div id="ad-container" style="background-color: #f0f0f0; padding: 15px; border: 1px dashed #ccc; margin-bottom: 20px;">
                        <script type="text/javascript">
                            atOptions = {
                                'key' : 'f89523a2fbb1ef71bca96f67bec12fd7',
                                'format' : 'iframe',
                                'height' : 250, // أو أي ارتفاع مناسب
                                'width' : 300, // أو أي عرض مناسب
                                'params' : {}
                            };
                            document.write('<scr' + 'ipt type="text/javascript" src="//www.highperformanceformat.com/f89523a2fbb1ef71bca96f67bec12fd7/invoke.js"></scr' + 'ipt>');
                        </script>
                    </div>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" id="progressBar"></div>
                    </div>
                    <p class="mt-2 mb-0">الرجاء الانتظار: <span id="countdownText">5</span> ثوانٍ</p>
                </div>
            </div>
        </div>
    </div>


<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>

<script>
    function showUserDataInModal(button) {
        const userId = button.getAttribute('data-user-id');
        const password = button.getAttribute('data-password');
        const baseHost = button.getAttribute('data-base-host');

        document.getElementById('userDataModalUsername').textContent = userId;
        document.getElementById('modalUserId').value = userId;
        document.getElementById('modalPassword').value = password;
        document.getElementById('modalHost').value = baseHost;
    }

    function loadPlaylistsIntoModal(button) {
        const userId = button.getAttribute('data-user-id');
        const currentPlaylistsJson = button.getAttribute('data-current-playlists');
        const currentPlaylists = JSON.parse(currentPlaylistsJson);

        document.getElementById('modal-username').textContent = userId;
        document.getElementById('modal-user-id').value = userId;

        const checkboxes = document.querySelectorAll('#assignPlaylistsModal .form-check-input');
        checkboxes.forEach(checkbox => {
            checkbox.checked = currentPlaylists.includes(checkbox.value);
        });
    }

    function showAdCountdownModal() {
        const adModal = new bootstrap.Modal(document.getElementById('adCountdownModal'), {
            backdrop: 'static',
            keyboard: false
        });
        adModal.show();

        let countdown = 5;
        const countdownText = document.getElementById('countdownText');
        const progressBar = document.getElementById('progressBar');

        const interval = setInterval(() => {
            countdown--;
            countdownText.textContent = countdown;
            progressBar.style.width = (countdown / 5) * 100 + '%';

            if (countdown <= 0) {
                clearInterval(interval);
                adModal.hide();
                window.location.href = '?add_my_channels_as_playlist=1';
            }
        }, 1000);
    }
</script>

</body>
</html>