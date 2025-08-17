<?php
// player_api.php - ????? ?????? stream_id ???? (??? /live/user/pass/1.m3u8)

// ????? ????? ??????? ?? ??????? ?? ??????? ?????? ??????
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

$username = $_GET['username'] ?? '';
$password = $_GET['password'] ?? '';
$action   = $_GET['action'] ?? '';
$output   = $_GET['output'] ?? 'ts'; // ????? ??????? ?????????

if (!$username || !$password) {
    echo json_encode(["user_info" => ["auth" => 0, "message" => "Missing username or password"]]);
    exit;
}

// ?????? ????? ??????? ????????
$clientsDir = __DIR__ . '/clients';
$channelsDir = __DIR__ . '/channels';

$foundClient = null;
$adminOwner  = null;

// ????? ?? ???????? ??? ???? ????? ??????? ?????? ????????
foreach (glob("$clientsDir/*/clients.json") as $clientFile) {
    $admin   = basename(dirname($clientFile));
    $clients = json_decode(file_get_contents($clientFile), true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($clients)) {
        continue; // ???? ??????? ???????
    }

    foreach ($clients as $client) {
        if ($client['id'] === $username && $client['password'] === $password) {
            // ?????? ?? ????? ?????? ?????? ??????
            if (!empty($client['expiry']) && strtotime($client['expiry']) < time()) {
                echo json_encode(["user_info" => ["auth" => 0, "message" => "Expired"]]); exit;
            }
            // ?????? ??? ??? ??? ?????? ?????
            if (isset($client['active']) && !$client['active']) {
                echo json_encode(["user_info" => ["auth" => 0, "message" => "Account disabled"]]); exit;
            }
            $foundClient = $client;
            $adminOwner  = $admin;
            break 2; // ?????? ?? ???????? ????? ?????? ??? ????????
        }
    }
}

if (!$foundClient) {
    echo json_encode(["user_info" => ["auth" => 0, "message" => "Invalid username or password"]]);
    exit;
}

// ???? ????? URL ??????? ??????? ???? ???? ???????
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host   = $_SERVER['HTTP_HOST'];
$port   = $_SERVER['SERVER_PORT'];
$baseUrl = "$scheme://$host";
if (($scheme === 'http' && $port !== '80') || ($scheme === 'https' && $port !== '443')) {
    $baseUrl .= ":$port";
}

// ???? ??? get.php? ????? ?????? ????? ????? ???? ??????
// ??????? ??????: /live/username/password/stream_id.ext
$getPhpBaseUrl = $baseUrl . '/live'; 

$playlistsFile = "$channelsDir/$adminOwner/channels.json";

if (!file_exists($playlistsFile)) {
    echo json_encode(["user_info" => ["auth" => 0, "message" => "No playlists file found for this admin."]]);
    exit;
}

$allPlaylists = json_decode(file_get_contents($playlistsFile), true);

if (json_last_error() !== JSON_ERROR_NONE || !is_array($allPlaylists)) {
    echo json_encode(["user_info" => ["auth" => 0, "message" => "Error reading playlists data or data is invalid."]]);
    exit;
}

$userAllowedPlaylistIds = $foundClient['playlists'] ?? []; 
$combinedChannelsForUser = [];
$stream_id_counter = 1; // ?????? stream_id ???? ??? ???? (????? ???? ?????? ?????????)

// ????? ???? ??????? ?? ????? ??????? ??????? ??? ???? ????????
// ?????? stream_id ???? ??? ????
foreach ($userAllowedPlaylistIds as $playlistId) {
    if (isset($allPlaylists[$playlistId]) && isset($allPlaylists[$playlistId]['channels']) && is_array($allPlaylists[$playlistId]['channels'])) {
        foreach ($allPlaylists[$playlistId]['channels'] as $channelIndex => $channel) {
            // ???? ??????? ???? ??? stream_id ????? ?????? ?????? ?????? ?? get.php
            $channel['playlist_id'] = $playlistId;
            $channel['channel_index_in_playlist'] = $channelIndex;
            $channel['unique_stream_id'] = $stream_id_counter++; // ????? ID ????
            $combinedChannelsForUser[] = $channel;
        }
    }
}

// ????? ??????? ??? ????????? (Categories) - ????? ?? Xtream API
$categories = [];
$categoryIdMap = []; 
$uniqueGroupNames = []; 

foreach ($combinedChannelsForUser as $ch) {
    $groupName = $ch['group'] ?? 'Other';
    if (!in_array($groupName, $uniqueGroupNames)) {
        $categoryId = hash('crc32b', $groupName); 
        $categories[] = [
            "id" => (string)$categoryId, 
            "category_name" => $groupName,
            "parent_id" => 0 
        ];
        $categoryIdMap[$groupName] = (string)$categoryId;
        $uniqueGroupNames[] = $groupName;
    }
}

// ??????? ?? ??????? ??? API
switch ($action) {
    case 'get_live_streams':
        $result = [];
        foreach ($combinedChannelsForUser as $ch) {
            $groupName = $ch['group'] ?? 'Other';
            $categoryId = $categoryIdMap[$groupName] ?? hash('crc32b', 'Other'); 

            // ???? ???? ???? ????? ??? get.php? ?? ????? stream_id (??????)
            // ???????? .ts ?? .m3u8 ?????? ????? ??? ??? $output ???????
            $stream_link_via_get_php = $getPhpBaseUrl . '/' . urlencode($username) . '/' . urlencode($password) . '/';
            $stream_link_via_get_php .= (int)$ch['unique_stream_id'] . '.' . urlencode($output); // ??? ?????? stream_id ??????

            $result[] = [
                "num" => (int)$ch['unique_stream_id'], 
                "name" => $ch['name'] ?? 'No Name',
                "stream_type" => "live",
                "stream_id" => (string)$ch['unique_stream_id'], 
                "stream_icon" => $ch['logo'] ?? '',
                "epg_channel_id" => $ch['epg'] ?? '', 
                "added" => (string)time(), 
                "category_id" => (string)$categoryId, 
                "category_name" => $groupName,
                "series_id" => "",
                "live" => "1",
                "container_extension" => $output,
                "custom_sid" => "",
                "direct_source" => $stream_link_via_get_php, // ???? ??? get.php
                "tv_archive" => 0,
                "tv_archive_duration" => 0,
                "auto_start" => "",
                "rtmp_url" => "",
                "channel_id" => (string)$ch['unique_stream_id'], 
                "epg_id" => (string)($ch['epg'] ?? ''), 
                "parent_id" => 0,
                "is_vod" => 0,
                "is_series" => 0
            ];
        }
        echo json_encode($result);
        break;

    case 'get_live_categories':
        echo json_encode($categories);
        break;

    // ??? ???? ?? ?????? VOD ?? Series ?? ??? ???????? ???? ??????? ?????
    case 'get_vod_streams':
    case 'get_series':
    case 'get_vod_categories':
    case 'get_series_categories':
    case 'get_stream_sources':
        echo json_encode([]);
        break;

    default:
        // ??????? ???????? ??????? ??????????
        echo json_encode([
            "user_info" => [
                "username" => $username,
                "password" => $password,
                "auth" => 1,
                "status" => "Active",
                "exp_date" => (string)strtotime($foundClient['expiry'] ?? '2099-01-01'), 
                "is_trial" => "0",
                "active_cons" => 1,
                "created_at" => (string)time(), 
                "max_connections" => 1,
                "allowed_output_formats" => ["ts", "m3u8"] 
            ],
            "server_info" => [
                "url" => $host,
                "port" => (int)$port,
                "https_port" => 443, 
                "server_protocol" => $scheme,
                "rtmp_port" => 1935, 
                "timezone" => "Africa/Casablanca", 
                "timestamp_now" => time(),
                "time_now" => date('Y-m-d H:i:s'),
                "ie_auth" => true,
                "server_name" => "Xtream-Panel-Lite" 
            ]
        ]);
        break;
}