<?php
// get.php - مُحسّن لتوجيه البث عن طريق stream_id العددي ودعم تلقائي لـ .ts و .m3u8

// إيقاف تشغيل الإبلاغ عن الأخطاء في بيئة الإنتاج لتحسين الأمان
error_reporting(0);
ini_set('display_errors', 0);

// تعيين رأس المحتوى الافتراضي (يمكن تغييره لاحقًا بناءً على نوع الخرج)
header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');

// --- استقبال المتغيرات من طلب GET ---
$username = $_GET['username'] ?? '';
$password = $_GET['password'] ?? '';
$requested_stream_id = $_GET['stream_id'] ?? null; // هذا هو stream_id العددي
$output = $_GET['output'] ?? 'ts'; // تنسيق البث المطلوب (ts أو m3u8)

// --- التحقق من المعاملات الأساسية ---
if (empty($username) || empty($password) || $requested_stream_id === null) {
    http_response_code(400); // Bad Request
    exit("Missing parameters or invalid request.");
}

// --- مسارات مجلدات العملاء والقنوات (مطابقة لـ player_api.php) ---
$clientsDir = __DIR__ . '/clients';
$channelsDir = __DIR__ . '/channels';

$foundUser = null;
$adminOwner = null;

// البحث عن المستخدم عبر جميع ملفات clients.json للمدراء
foreach (glob("$clientsDir/*/clients.json") as $file) {
    $admin = basename(dirname($file)); 
    $clients = json_decode(file_get_contents($file), true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($clients)) {
        continue; 
    }

    foreach ($clients as $client) {
        if ($client['id'] === $username && $client['password'] === $password) {
            // التحقق من تاريخ انتهاء صلاحية الحساب
            if (!empty($client['expiry']) && strtotime($client['expiry']) < time()) {
                http_response_code(403); exit("Account expired.");
            }
            // التحقق مما إذا كان الحساب نشطًا
            if (isset($client['active']) && !$client['active']) {
                http_response_code(403); exit("Account disabled.");
            }
            $foundUser = $client;
            $adminOwner = $admin;
            break 2; 
        }
    }
}

if (!$foundUser) {
    http_response_code(403); 
    exit("User not found or wrong password.");
}

// مسار ملف قوائم التشغيل الخاص بالمدير الذي يمتلك المستخدم
$playlistsFile = "$channelsDir/$adminOwner/channels.json";

if (!file_exists($playlistsFile)) {
    http_response_code(404); 
    exit("Playlists file not found for this admin.");
}

$allPlaylists = json_decode(file_get_contents($playlistsFile), true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($allPlaylists)) {
    http_response_code(500); 
    exit("Error reading playlists data.");
}

$userAllowedPlaylistIds = $foundUser['playlists'] ?? [];
$targetChannelUrl = null;
$stream_id_counter = 1; // عداد لمطابقة الـ stream_id المطلوب

// تجميع جميع القنوات المسموح بها للمستخدم في مصفوفة مسطحة
// والبحث عن القناة التي تطابق الـ requested_stream_id
foreach ($userAllowedPlaylistIds as $playlistId) {
    if (isset($allPlaylists[$playlistId]) && isset($allPlaylists[$playlistId]['channels']) && is_array($allPlaylists[$playlistId]['channels'])) {
        foreach ($allPlaylists[$playlistId]['channels'] as $channelIndex => $channel) {
            // إذا كان هذا هو الـ stream_id الذي نبحث عنه
            if ((int)$stream_id_counter === (int)$requested_stream_id) {
                // هنا نتحقق إذا كان للقناة روابط مختلفة للتنسيقات
                // الأفضل أن تكون الروابط موجودة في channels.json هكذا:
                // "url_ts": "http://example.com/stream.ts",
                // "url_m3u8": "http://example.com/stream.m3u8"
                
                // إذا كان channels.json يدعم روابط متعددة:
                if ($output === 'ts' && !empty($channel['url_ts'])) {
                    $targetChannelUrl = $channel['url_ts'];
                } elseif ($output === 'm3u8' && !empty($channel['url_m3u8'])) {
                    $targetChannelUrl = $channel['url_m3u8'];
                } else {
                    // إذا لم تكن هناك روابط محددة للتنسيق، نستخدم الرابط الافتراضي 'url'
                    // ونحاول تعديل امتداده (كما كان الكود يفعل سابقًا)
                    $targetChannelUrl = $channel['url'] ?? null;
                }
                
                // إذا لم يتم العثور على رابط محدد، نستخدم الرابط الافتراضي ثم نضبط الامتداد
                if (!$targetChannelUrl && isset($channel['url'])) {
                    $targetChannelUrl = $channel['url'];
                }
                
                break 2; // الخروج من الحلقتين بعد العثور على القناة
            }
            $stream_id_counter++; // زيادة العداد لكل قناة نمر عليها
        }
    }
}

// إذا لم يتم العثور على القناة أو كانت بدون رابط
if (!$targetChannelUrl) {
    http_response_code(404); 
    exit("Channel stream not found, not authorized for this user, or missing URL.");
}

// تطبيق تنسيق الإخراج المطلوب (ts أو m3u8) على الرابط الأصلي
// هذا الجزء سيظل مهمًا كخطة احتياطية إذا كانت روابطك في channels.json لا تفرق بين ts/m3u8
$urlToRedirect = $targetChannelUrl;

if ($output === 'ts') {
    // التأكد من أن الرابط ينتهي بـ .ts
    $urlToRedirect = preg_replace('/\.m3u8(\?.*)?$/', '.ts$1', $urlToRedirect);
} elseif ($output === 'm3u8') {
    // التأكد من أن الرابط ينتهي بـ .m3u8
    $urlToRedirect = preg_replace('/\.ts(\?.*)?$/', '.m3u8$1', $urlToRedirect);
}

// أخيرًا، قم بإعادة التوجيه إلى رابط البث الحقيقي
header("Location: $urlToRedirect");
exit;