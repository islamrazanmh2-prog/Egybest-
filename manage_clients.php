<?php
session_start();

$correct_password = '123456admin'; // كلمة المرور للوحة الإدارة الرئيسية
$error = '';
$show_page = false;

// تسجيل خروج عند طلب logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['logged_in_admin']); // تغيير اسم الجلسة للتمييز
    header('Location: manage_clients.php');
    exit;
}

// معالجة إدخال كلمة المرور
if (isset($_POST['password'])) {
    $password = $_POST['password'];
    if ($password === $correct_password) {
        $_SESSION['logged_in_admin'] = true; // تعيين جلسة للوحة الإدارة الرئيسية
        $show_page = true;
    } else {
        $error = 'كلمة المرور غير صحيحة';
    }
} elseif (isset($_SESSION['logged_in_admin']) && $_SESSION['logged_in_admin'] === true) {
    $show_page = true;
}

// إذا لم يتم تسجيل الدخول، عرض نموذج إدخال كلمة المرور فقط
if (!$show_page) {
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>حماية الصفحة - الإدارة الرئيسية</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            /* أنماط مخصصة لإضافة أو تجاوز Tailwind */
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            /* ضبط حلقة التركيز للاتساق */
            input:focus, button:focus {
                outline: none;
                box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.5); /* Purple-500 مع شفافية */
            }
        </style>
    </head>
    <body class="bg-gray-900 text-gray-200 flex h-screen items-center justify-center">
        <div class="bg-gray-800 p-8 md:p-10 rounded-lg shadow-xl w-full max-w-sm text-center">
            <h2 class="text-3xl font-extrabold text-purple-400 mb-6">أدخل كلمة مرور الإدارة</h2>
            <?php if ($error): ?>
                <div class="bg-red-500 text-white p-3 rounded-md mb-4 text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="">
                <input
                    type="password"
                    name="password"
                    placeholder="كلمة المرور"
                    required
                    autofocus
                    class="w-full p-3 mb-5 border border-gray-700 rounded-lg bg-gray-700 text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                />
                <button
                    type="submit"
                    class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 rounded-lg transition duration-300 ease-in-out transform hover:scale-105"
                >
                    دخول
                </button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ----------------------------------------------------
// هنا يبدأ كود لوحة الإدارة الرئيسية بعد تسجيل الدخول
// ----------------------------------------------------

$clientsBaseDir = __DIR__ . "/clients";
$adminsFile = __DIR__ . "/admins.json"; // ملف جديد لتخزين معلومات المدراء

// إنشاء ملف المدراء إذا لم يكن موجودًا
if (!file_exists($adminsFile)) {
    file_put_contents($adminsFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$adminsData = json_decode(file_get_contents($adminsFile), true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($adminsData)) {
    $adminsData = []; // إعادة تعيين إذا كان JSON غير صالح
}

// دالة لحفظ بيانات المدراء
function saveAdminsData($data) {
    global $adminsFile;
    file_put_contents($adminsFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// دالة لجلب جميع المدراء (المجلدات)
function getAllAdminFolders($baseDir) {
    $adminFolders = [];
    if (is_dir($baseDir)) {
        $dirs = scandir($baseDir);
        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..') continue;
            if (is_dir("$baseDir/$dir")) {
                $adminFolders[] = $dir;
            }
        }
    }
    return $adminFolders;
}

// مزامنة المدراء من المجلدات مع ملف admins.json
$currentAdminFolders = getAllAdminFolders($clientsBaseDir);
foreach ($currentAdminFolders as $folder) {
    if (!isset($adminsData[$folder])) {
        // إذا كان المجلد موجودًا ولكن ليس في admins.json، أضفه كمدير نشط افتراضيًا
        $adminsData[$folder] = [
            'password' => 'default_password', // كلمة مرور افتراضية (يفضل تغييرها لاحقًا)
            'active' => true,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
}
// إزالة المدراء من adminsData الذين لم يعد لهم مجلدات موجودة
foreach ($adminsData as $adminId => $data) {
    if (!in_array($adminId, $currentAdminFolders)) {
        unset($adminsData[$adminId]);
    }
}
saveAdminsData($adminsData);


// ----------------------------------------------------
// معالجة طلبات الإدارة
// ----------------------------------------------------

// تفعيل/تعطيل مدير
if (isset($_GET['toggle_admin_status']) && isset($_GET['admin_id'])) {
    $adminId = $_GET['admin_id'];
    if (isset($adminsData[$adminId])) {
        $adminsData[$adminId]['active'] = !$adminsData[$adminId]['active'];
        saveAdminsData($adminsData);
    }
    header("Location: manage_clients.php");
    exit;
}

// تحديث كلمة مرور المدير
if (isset($_POST['update_admin_password'])) {
    $adminId = trim($_POST['admin_id']);
    $newPassword = trim($_POST['new_admin_password']);
    if (isset($adminsData[$adminId]) && !empty($newPassword)) {
        $adminsData[$adminId]['password'] = $newPassword;
        saveAdminsData($adminsData);
    }
    header("Location: manage_clients.php");
    exit;
}

// حذف مدير (مع مجلده وملفاته)
if (isset($_GET['delete_admin']) && isset($_GET['admin_id'])) {
    $adminId = $_GET['admin_id'];
    $adminDir = "$clientsBaseDir/$adminId";
    $adminChannelsDir = __DIR__ . "/channels/$adminId";

    // حذف مجلد المدير وملفاته (clients/admin_id)
    if (is_dir($adminDir)) {
        array_map('unlink', glob("$adminDir/*.*")); // حذف الملفات
        rmdir($adminDir); // حذف المجلد
    }

    // حذف مجلد قنوات المدير وملفاته (channels/admin_id)
    if (is_dir($adminChannelsDir)) {
        array_map('unlink', glob("$adminChannelsDir/*.*")); // حذف الملفات
        rmdir($adminChannelsDir); // حذف المجلد
    }

    // حذف المدير من admins.json
    if (isset($adminsData[$adminId])) {
        unset($adminsData[$adminId]);
        saveAdminsData($adminsData);
    }
    header("Location: manage_clients.php");
    exit;
}

// إضافة مدير جديد
if (isset($_POST['add_new_admin'])) {
    $newAdminUsername = trim($_POST['new_admin_username']);
    $newAdminPassword = trim($_POST['new_admin_password']);

    if (!empty($newAdminUsername) && !empty($newAdminPassword)) {
        $adminFolder = "$clientsBaseDir/$newAdminUsername";
        $adminChannelsFolder = __DIR__ . "/channels/$newAdminUsername";

        if (!is_dir($adminFolder)) {
            mkdir($adminFolder, 0777, true);
            // إنشاء ملف clients.json فارغ للمدير الجديد
            file_put_contents("$adminFolder/clients.json", json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        if (!is_dir($adminChannelsFolder)) {
            mkdir($adminChannelsFolder, 0777, true);
            // إنشاء ملف channels.json فارغ للمدير الجديد
            file_put_contents("$adminChannelsFolder/channels.json", json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        // إضافة المدير إلى admins.json
        $adminsData[$newAdminUsername] = [
            'password' => $newAdminPassword,
            'active' => true,
            'created_at' => date('Y-m-d H:i:s')
        ];
        saveAdminsData($adminsData);
    }
    header("Location: manage_clients.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الإدارة الرئيسية للمدراء والمشتركين</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #2d3748; /* bg-gray-700 */
        }
        ::-webkit-scrollbar-thumb {
            background: #a855f7; /* purple-500 */
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #9333ea; /* purple-600 */
        }
        .tooltip-container {
            position: relative;
            display: inline-block;
        }
        .tooltip-container .tooltip-text {
            visibility: hidden;
            width: 120px;
            background-color: #333;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px 0;
            position: absolute;
            z-index: 1;
            bottom: 125%; /* Position the tooltip above the text */
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .tooltip-container:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-200 p-6 md:p-10 min-h-screen">

<a href="?action=logout" class="fixed top-6 left-6 bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition duration-300 ease-in-out z-10">
    <i class="fas fa-sign-out-alt ml-2"></i> تسجيل خروج
</a>

<h1 class="text-4xl font-extrabold text-center text-purple-400 mb-10 mt-10 md:mt-0">
    لوحة الإدارة الرئيسية
</h1>

<div class="bg-gray-800 p-6 rounded-lg shadow-xl mb-12">
    <h2 class="text-3xl font-bold text-purple-400 border-b-2 border-purple-600 pb-4 mb-8">
        ➕ إضافة مدير جديد
    </h2>
    <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <input type="text" name="new_admin_username" placeholder="اسم المستخدم للمدير الجديد" required
               class="p-3 rounded-lg bg-gray-700 border border-gray-600 text-gray-100 focus:ring-purple-500 focus:border-purple-500" />
        <input type="text" name="new_admin_password" placeholder="كلمة مرور المدير الجديد" required
               class="p-3 rounded-lg bg-gray-700 border border-gray-600 text-gray-100 focus:ring-purple-500 focus:border-purple-500" />
        <button type="submit" name="add_new_admin"
                class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition duration-300 ease-in-out">
            <i class="fas fa-user-plus ml-2"></i> إضافة مدير
        </button>
    </form>
</div>

<div class="bg-gray-800 p-6 rounded-lg shadow-xl mb-12">
    <h2 class="text-3xl font-bold text-purple-400 border-b-2 border-purple-600 pb-4 mb-8">
        👨‍💻 إدارة المدراء
    </h2>
    <?php if (empty($adminsData)): ?>
        <p class="text-gray-400 text-lg text-center p-6">لا يوجد مدراء حتى الآن.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden shadow-lg">
                <thead class="bg-purple-600 text-white">
                    <tr>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">اسم المدير</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">كلمة المرور</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">حالة الحساب</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">تاريخ الإنشاء</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">الخيارات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-600">
                    <?php foreach ($adminsData as $adminId => $data): ?>
                        <tr class="hover:bg-gray-600 transition duration-150 ease-in-out">
                            <td class="py-3 px-4 whitespace-nowrap text-gray-100"><?= htmlspecialchars($adminId) ?></td>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-300">
                                <span class="password-display" id="admin-pass-<?= htmlspecialchars($adminId) ?>"><?= htmlspecialchars($data['password']) ?></span>
                                <button type="button" class="bg-gray-600 hover:bg-gray-500 text-white text-xs px-2 py-1 rounded ml-2" onclick="copyToClipboard(document.getElementById('admin-pass-<?= htmlspecialchars($adminId) ?>'))">
                                    نسخ
                                </button>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-semibold <?= $data['active'] ? 'text-green-400' : 'text-red-400' ?>">
                                    <?= $data['active'] ? 'مفعل' : 'معطل' ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-300">
                                <?= htmlspecialchars($data['created_at'] ?? 'غير معروف') ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-center">
                                <a href="?toggle_admin_status=1&admin_id=<?= urlencode($adminId) ?>" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded transition duration-200 text-xs inline-block mb-1"
                                   onclick="return confirm('هل أنت متأكد من تغيير حالة المدير <?= htmlspecialchars($adminId) ?>؟')">
                                   <i class="fas <?= $data['active'] ? 'fa-ban' : 'fa-check-circle' ?> ml-1"></i>
                                    <?= $data['active'] ? 'تعطيل' : 'تفعيل' ?>
                                </a>
                                <button type="button" 
                                        class="bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-1 rounded transition duration-200 text-xs inline-block mb-1"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#changeAdminPasswordModal"
                                        data-admin-id="<?= htmlspecialchars($adminId) ?>">
                                    <i class="fas fa-key ml-1"></i> تغيير كلمة المرور
                                </button>
                                <a href="?delete_admin=1&admin_id=<?= urlencode($adminId) ?>" 
                                   class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded transition duration-200 text-xs inline-block mb-1"
                                   onclick="return confirm('تحذير! هل أنت متأكد من حذف المدير <?= htmlspecialchars($adminId) ?>؟ سيتم حذف جميع بياناته (المشتركين والقوائم) بشكل دائم!')">
                                   <i class="fas fa-trash-alt ml-1"></i> حذف
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="bg-gray-800 p-6 rounded-lg shadow-xl">
    <h2 class="text-3xl font-bold text-purple-400 border-b-2 border-purple-600 pb-4 mb-8">
        📊 إحصائيات المشتركين لكل مدير
    </h2>

    <?php if (empty($currentAdminFolders)): ?>
        <p class="text-gray-400 text-lg text-center p-6">لا يوجد مجلدات مدراء لإحصائيات المشتركين.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full bg-gray-700 rounded-lg overflow-hidden shadow-lg">
                <thead class="bg-purple-600 text-white">
                    <tr>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">اسم المدير</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">عدد المشتركين</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">مشتركين مفعلين</th>
                        <th class="py-3 px-4 text-center text-sm font-semibold uppercase tracking-wider">مشتركين منتهيين</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-600">
                    <?php foreach ($currentAdminFolders as $admin): ?>
                        <?php
                        $clientsFile = "$clientsBaseDir/$admin/clients.json";
                        $clients = [];
                        if (file_exists($clientsFile)) {
                            $clientsJson = file_get_contents($clientsFile);
                            $clients = json_decode($clientsJson, true);
                            if (json_last_error() !== JSON_ERROR_NONE || !is_array($clients)) {
                                $clients = [];
                            }
                        }
                        
                        $totalClients = count(array_filter($clients));
                        $activeClients = 0;
                        $expiredClients = 0;

                        foreach ($clients as $client) {
                            if (empty($client['id'])) continue; // تخطي العملاء غير الصالحين
                            $isActive = isset($client['active']) ? (bool)$client['active'] : true;
                            if (!empty($client['expiry']) && strtotime($client['expiry']) < time()) {
                                $isActive = false; // منتهي
                            }

                            if ($isActive) {
                                $activeClients++;
                            } else {
                                $expiredClients++;
                            }
                        }
                        ?>
                        <tr class="hover:bg-gray-600 transition duration-150 ease-in-out">
                            <td class="py-3 px-4 whitespace-nowrap text-gray-100"><?= htmlspecialchars($admin) ?></td>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-300"><?= $totalClients ?></td>
                            <td class="py-3 px-4 whitespace-nowrap text-green-400 font-semibold"><?= $activeClients ?></td>
                            <td class="py-3 px-4 whitespace-nowrap text-red-400 font-semibold"><?= $expiredClients ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="changeAdminPasswordModal" tabindex="-1" aria-labelledby="changeAdminPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-gray-800 text-gray-200 rounded-lg shadow-xl">
            <form method="post" action="manage_clients.php">
                <div class="modal-header bg-purple-700 border-b border-gray-700">
                    <h5 class="modal-title text-white" id="changeAdminPasswordModalLabel">تغيير كلمة مرور المدير: <span id="modal-admin-id-display"></span></h5>
                    <button type="button" class="text-gray-300 hover:text-white" data-bs-dismiss="modal" aria-label="Close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body p-6">
                    <input type="hidden" name="admin_id" id="modal-admin-id">
                    <div class="mb-4">
                        <label for="new_admin_password" class="block text-gray-300 text-sm font-bold mb-2">كلمة المرور الجديدة:</label>
                        <input type="text" id="new_admin_password" name="new_admin_password" required
                               class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-gray-100 focus:ring-purple-500 focus:border-purple-500"
                               placeholder="أدخل كلمة المرور الجديدة هنا" />
                    </div>
                </div>
                <div class="modal-footer bg-gray-700 border-t border-gray-600 flex justify-end p-4">
                    <button type="button" class="bg-gray-600 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-lg mr-2" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" name="update_admin_password" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded-lg">تحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
<script>
    // دالة لنسخ النص إلى الحافظة
    function copyToClipboard(element) {
        const textToCopy = element.textContent.trim();
        navigator.clipboard.writeText(textToCopy).then(() => {
            alert('تم نسخ: ' + textToCopy);
        }).catch(err => {
            console.error('فشل النسخ: ', err);
            alert('فشل النسخ.');
        });
    }

    // لملء بيانات المدير في الـ Modal لتغيير كلمة المرور
    document.addEventListener('DOMContentLoaded', function () {
        const changeAdminPasswordModal = document.getElementById('changeAdminPasswordModal');
        changeAdminPasswordModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget; // الزر الذي شغل الـ modal
            const adminId = button.getAttribute('data-admin-id');
            
            const modalAdminIdDisplay = changeAdminPasswordModal.querySelector('#modal-admin-id-display');
            const modalAdminIdInput = changeAdminPasswordModal.querySelector('#modal-admin-id');
            
            modalAdminIdDisplay.textContent = adminId;
            modalAdminIdInput.value = adminId;
        });
    });
</script>

</body>
</html>