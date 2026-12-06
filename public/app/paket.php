<?php
declare(strict_types=1);

session_start();
require_once dirname(__DIR__, 2) . '/config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php?tab=login');
    exit;
}

$pdo = getDbConnection();
$userId = (int) $_SESSION['user_id'];
$userName = (string) ($_SESSION['user_name'] ?? 'Pengguna');
$errorMessage = '';

$stmtProfile = $pdo->prepare(
    'SELECT bmr_kcal, tdee_kcal, target_kcal, allergies
     FROM nutrition_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);
$stmtProfile->execute(['user_id' => $userId]);
$profile = $stmtProfile->fetch();

if (!$profile) {
    header('Location: profile-gizi.php');
    exit;
}

$stmtPackages = $pdo->query(
    "SELECT id, code, name, segment, duration_days, meals_per_day, price_idr, description
     FROM packages
     WHERE is_active = 1 AND segment = 'B2C'
     ORDER BY id ASC"
);
$packages = $stmtPackages->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $packageId = (int) ($_POST['package_id'] ?? 0);
    $deliverySlot = trim((string) ($_POST['delivery_slot'] ?? '11:30 - 13:00'));
    $startDateRaw = trim((string) ($_POST['start_date'] ?? date('Y-m-d')));

    $allowedSlots = ['07:00 - 08:30', '11:30 - 13:00', '17:30 - 19:00'];
    if (!in_array($deliverySlot, $allowedSlots, true)) {
        $deliverySlot = '11:30 - 13:00';
    }

    $startTs = strtotime($startDateRaw);
    if ($startTs === false) {
        $startTs = time();
    }

    $stmtSelectedPkg = $pdo->prepare('SELECT id, duration_days FROM packages WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmtSelectedPkg->execute(['id' => $packageId]);
    $selectedPkg = $stmtSelectedPkg->fetch();

    if (!$selectedPkg) {
        $errorMessage = 'Paket yang dipilih tidak valid.';
    } else {
        $durationDays = max(1, (int) $selectedPkg['duration_days']);
        $startDate = date('Y-m-d', $startTs);
        $endDate = date('Y-m-d', strtotime('+' . ($durationDays - 1) . ' days', $startTs));

        $insertSub = $pdo->prepare(
            "INSERT INTO subscriptions (user_id, package_id, start_date, end_date, delivery_slot, status)
             VALUES (:user_id, :package_id, :start_date, :end_date, :delivery_slot, 'active')"
        );
        $insertSub->execute([
            'user_id' => $userId,
            'package_id' => (int) $selectedPkg['id'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'delivery_slot' => $deliverySlot,
        ]);

        $_SESSION['active_subscription_id'] = (int) $pdo->lastInsertId();

        header('Location: komposisi.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Pilih Paket Langganan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            600: '#059669',
                            700: '#047857',
                            900: '#064e3b',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-200 min-h-screen flex justify-center">
    <div class="w-full max-w-[430px] min-h-screen bg-slate-50 flex flex-col justify-between shadow-xl">

        <div>
            <header class="bg-brand-900 text-white px-5 py-4 flex items-center justify-between">
                <div>
                    <p class="font-bold text-sm leading-tight"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-[11px] text-brand-100">Langkah 3 dari 3 &bull; Pilih Paket Langganan</p>
                </div>
                <a href="profile-gizi.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Ubah BMR/TDEE
                </a>
            </header>

            <div class="bg-white border-b border-slate-200 px-5 py-3 grid grid-cols-3 gap-2 text-center text-[11px] font-semibold">
                <span class="py-1.5 rounded-md bg-brand-50 text-brand-700">1. Akun &amp; PDP</span>
                <span class="py-1.5 rounded-md bg-brand-50 text-brand-700">2. BMR &amp; TDEE</span>
                <span class="py-1.5 rounded-md bg-brand-600 text-white">3. Paket &amp; Menu</span>
            </div>

            <main class="p-5 space-y-4">
                <div class="rounded-2xl bg-brand-50 border border-brand-200 p-3.5 flex items-center justify-between">
                    <div>
                        <p class="text-[11px] text-brand-700 font-semibold">Target Kalori Harian Anda</p>
                        <p class="text-lg font-extrabold text-brand-900"><?= (int) $profile['target_kcal'] ?> kkal / hari</p>
                    </div>
                    <span class="text-[11px] text-slate-600">TDEE: <?= (int) $profile['tdee_kcal'] ?> kkal</span>
                </div>

                <?php if ($errorMessage !== ''): ?>
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs font-medium">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="paket.php" class="space-y-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-sm">
                        <label class="block text-xs font-bold text-slate-800">Pilih Paket Langganan</label>

                        <?php foreach ($packages as $index => $pkg): ?>
                            <label class="block rounded-xl border border-slate-200 hover:border-brand-600 p-3.5 cursor-pointer transition">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-2.5">
                                        <input type="radio" name="package_id" value="<?= (int) $pkg['id'] ?>"
                                               <?= $index === 0 ? 'checked' : '' ?> required class="mt-1 text-brand-600">
                                        <div>
                                            <p class="text-sm font-bold text-slate-900">
                                                <?= htmlspecialchars((string) $pkg['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                            <p class="text-[11px] text-slate-500">
                                                <?= (int) $pkg['duration_days'] ?> hari &bull; <?= (int) $pkg['meals_per_day'] ?>x makan/hari
                                            </p>
                                            <p class="text-xs text-slate-600 mt-1">
                                                <?= htmlspecialchars((string) $pkg['description'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-extrabold text-brand-700 shrink-0">
                                        Rp <?= number_format((int) $pkg['price_idr'], 0, ',', '.') ?>
                                    </span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 shadow-sm">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Slot Waktu Pengiriman</label>
                            <select name="delivery_slot" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="07:00 - 08:30">Pagi (07:00 - 08:30)</option>
                                <option value="11:30 - 13:00" selected>Siang (11:30 - 13:00)</option>
                                <option value="17:30 - 19:00">Malam (17:30 - 19:00)</option>
                            </select>
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Aktifkan Paket &amp; Atur Komposisi Makanan
                        </button>
                    </div>
                </form>
            </main>
        </div>

        <footer class="bg-white border-t border-slate-200 px-5 py-3 text-center text-[11px] text-slate-500">
            Langganan tersimpan ke tabel <code>subscriptions</code>
        </footer>
    </div>
</body>
</html>