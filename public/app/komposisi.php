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
$successMessage = '';

$stmtProfile = $pdo->prepare(
    'SELECT target_kcal, allergies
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

$targetKcal = (int) $profile['target_kcal'];
$userAllergies = !empty($profile['allergies']) ? (json_decode((string) $profile['allergies'], true) ?: []) : [];
$userAllergiesLower = array_map(static fn($a) => strtolower(trim((string) $a)), $userAllergies);

// Ambil langganan aktif terbaru pengguna
$subscriptionId = (int) ($_SESSION['active_subscription_id'] ?? 0);
if ($subscriptionId <= 0) {
    $stmtSub = $pdo->prepare(
        "SELECT id FROM subscriptions WHERE user_id = :user_id AND status = 'active' ORDER BY id DESC LIMIT 1"
    );
    $stmtSub->execute(['user_id' => $userId]);
    $subRow = $stmtSub->fetch();
    $subscriptionId = $subRow ? (int) $subRow['id'] : 0;
}

if ($subscriptionId <= 0) {
    header('Location: paket.php');
    exit;
}

// Ambil menu tersedia dan saring alergen pengguna
$stmtMenus = $pdo->query(
    'SELECT id, name, meal_type, base_calories, protein_g, carbs_g, fat_g, allergens
     FROM menu_items
     WHERE is_available = 1
     ORDER BY meal_type ASC, id ASC'
);
$allMenus = $stmtMenus->fetchAll();

$safeMenus = [];
foreach ($allMenus as $menu) {
    $menuAllergens = !empty($menu['allergens']) ? (json_decode((string) $menu['allergens'], true) ?: []) : [];
    $menuAllergensLower = array_map(static fn($a) => strtolower(trim((string) $a)), $menuAllergens);

    $hasAllergen = count(array_intersect($userAllergiesLower, $menuAllergensLower)) > 0;
    if (!$hasAllergen) {
        $safeMenus[] = $menu;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $menuItemId = (int) ($_POST['menu_item_id'] ?? 0);
    $mealDate = trim((string) ($_POST['meal_date'] ?? date('Y-m-d')));
    $mealType = (string) ($_POST['meal_type'] ?? 'lunch');
    $portionMultiplier = (float) ($_POST['portion_multiplier'] ?? 1.0);
    $carbsRatio = (int) ($_POST['carbs_ratio'] ?? 45);
    $proteinRatio = (int) ($_POST['protein_ratio'] ?? 30);
    $fatRatio = (int) ($_POST['fat_ratio'] ?? 25);

    if (!in_array($mealType, ['breakfast', 'lunch', 'dinner', 'snack'], true)) {
        $mealType = 'lunch';
    }

    if ($portionMultiplier < 0.5 || $portionMultiplier > 2.0) {
        $portionMultiplier = 1.0;
    }

    $chosenMenu = null;
    foreach ($safeMenus as $m) {
        if ((int) $m['id'] === $menuItemId) {
            $chosenMenu = $m;
            break;
        }
    }

    if (!$chosenMenu) {
        $errorMessage = 'Menu tidak tersedia atau mengandung bahan alergen pada profil Anda.';
    } elseif (($carbsRatio + $proteinRatio + $fatRatio) !== 100) {
        $errorMessage = 'Total komposisi Karbohidrat + Protein + Lemak harus tepat 100%.';
    } else {
        $adjustedCalories = (int) round((int) $chosenMenu['base_calories'] * $portionMultiplier);

        $insertComp = $pdo->prepare(
            'INSERT INTO meal_compositions
                (subscription_id, menu_item_id, meal_date, meal_type, portion_multiplier, carbs_ratio, protein_ratio, fat_ratio, adjusted_calories)
             VALUES
                (:subscription_id, :menu_item_id, :meal_date, :meal_type, :portion_multiplier, :carbs_ratio, :protein_ratio, :fat_ratio, :adjusted_calories)'
        );
        $insertComp->execute([
            'subscription_id' => $subscriptionId,
            'menu_item_id' => (int) $chosenMenu['id'],
            'meal_date' => $mealDate !== '' ? $mealDate : date('Y-m-d'),
            'meal_type' => $mealType,
            'portion_multiplier' => $portionMultiplier,
            'carbs_ratio' => $carbsRatio,
            'protein_ratio' => $proteinRatio,
            'fat_ratio' => $fatRatio,
            'adjusted_calories' => $adjustedCalories,
        ]);

        $successMessage = 'Komposisi makanan (' . $adjustedCalories . ' kkal) berhasil disimpan ke database.';
    }
}

// Ambil riwayat komposisi makanan tersimpan untuk langganan ini
$stmtHistory = $pdo->prepare(
    'SELECT mc.meal_date, mc.meal_type, mc.portion_multiplier, mc.carbs_ratio, mc.protein_ratio, mc.fat_ratio, mc.adjusted_calories, mi.name AS menu_name
     FROM meal_compositions mc
     JOIN menu_items mi ON mi.id = mc.menu_item_id
     WHERE mc.subscription_id = :subscription_id
     ORDER BY mc.id DESC
     LIMIT 10'
);
$stmtHistory->execute(['subscription_id' => $subscriptionId]);
$savedCompositions = $stmtHistory->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Komposisi Makanan</title>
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
                    <p class="font-bold text-sm leading-tight">Komposisi Makanan</p>
                    <p class="text-[11px] text-brand-100"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?> &bull; Target <?= $targetKcal ?> kkal/hari</p>
                </div>
                <!-- <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Profil PT
                </a> -->
                <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
    Company Profile
</a>
            </header>

            <main class="p-5 space-y-4">
                <div class="rounded-xl bg-white border border-slate-200 p-3 text-[11px] text-slate-600 flex items-center justify-between">
                    <span>Alergen disaring otomatis:</span>
                    <span class="font-semibold text-brand-700">
                        <?= empty($userAllergies) ? 'Tidak ada alergi' : htmlspecialchars(implode(', ', $userAllergies), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <?php if ($errorMessage !== ''): ?>
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs font-medium">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($successMessage !== ''): ?>
                    <div class="rounded-xl bg-brand-50 border border-brand-200 text-brand-900 px-4 py-3 text-xs font-medium">
                        <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($safeMenus)): ?>
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900">
                        Tidak ada menu yang cocok dengan filter alergi Anda saat ini.
                    </div>
                <?php else: ?>
                    <form method="POST" action="komposisi.php" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3.5 shadow-sm">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Menu Aman (Bebas Alergen)</label>
                            <select name="menu_item_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                                <?php foreach ($safeMenus as $menu): ?>
                                    <option value="<?= (int) $menu['id'] ?>">
                                        <?= htmlspecialchars((string) $menu['name'], ENT_QUOTES, 'UTF-8') ?> (<?= (int) $menu['base_calories'] ?> kkal dasar)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                                <input type="date" name="meal_date" value="<?= date('Y-m-d') ?>" required
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Makan</label>
                                <select name="meal_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                    <option value="breakfast">Sarapan</option>
                                    <option value="lunch" selected>Makan Siang</option>
                                    <option value="dinner">Makan Malam</option>
                                    <option value="snack">Camilan</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Skala Porsi</label>
                            <select name="portion_multiplier" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="0.75">0.75x Porsi Kecil</option>
                                <option value="1.00" selected>1.00x Porsi Standar</option>
                                <option value="1.25">1.25x Porsi Besar</option>
                                <option value="1.50">1.50x Porsi Ekstra</option>
                            </select>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-700 mb-1.5">Komposisi Makro (Total harus 100%)</p>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[11px] text-slate-500 mb-0.5">Karbo (%)</label>
                                    <input type="number" name="carbs_ratio" min="0" max="100" value="45" required
                                           class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-500 mb-0.5">Protein (%)</label>
                                    <input type="number" name="protein_ratio" min="0" max="100" value="30" required
                                           class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] text-slate-500 mb-0.5">Lemak (%)</label>
                                    <input type="number" name="fat_ratio" min="0" max="100" value="25" required
                                           class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
                                </div>
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Simpan Komposisi Makanan
                        </button>
                    </form>
                <?php endif; ?>

                <!-- Riwayat Komposisi Tersimpan -->
                <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5 shadow-sm">
                    <h2 class="text-xs font-bold text-slate-800">Komposisi Tersimpan</h2>
                    <?php if (empty($savedCompositions)): ?>
                        <p class="text-xs text-slate-500">Belum ada komposisi makanan yang disimpan.</p>
                    <?php else: ?>
                        <ul class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($savedCompositions as $comp): ?>
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            <?= htmlspecialchars((string) $comp['menu_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            <?= htmlspecialchars((string) $comp['meal_date'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string) $comp['meal_type'], ENT_QUOTES, 'UTF-8') ?> &bull;
                                            K <?= (int) $comp['carbs_ratio'] ?>% / P <?= (int) $comp['protein_ratio'] ?>% / L <?= (int) $comp['fat_ratio'] ?>%
                                        </p>
                                    </div>
                                    <span class="font-extrabold text-brand-700 shrink-0">
                                        <?= (int) $comp['adjusted_calories'] ?> kkal
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </main>
        </div>

        <footer class="bg-white border-t border-slate-200 px-5 py-3 text-center text-[11px] text-slate-500">
            Data tersimpan ke tabel <code>meal_compositions</code>
        </footer>
    </div>
</body>
</html>