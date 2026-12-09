<?php
declare(strict_types=1);

session_start();
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/_nav.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php?tab=login');
    exit;
}

$pdo = getDbConnection();
$userId = (int) $_SESSION['user_id'];
$userName = (string) ($_SESSION['user_name'] ?? 'Pengguna');

$errorMessage = '';
$successMessage = '';

$stmtUser = $pdo->prepare('SELECT delivery_address FROM users WHERE id = :id LIMIT 1');
$stmtUser->execute(['id' => $userId]);
$userRow = $stmtUser->fetch();
$deliveryAddress = trim((string) ($userRow['delivery_address'] ?? ''));

$stmtProfile = $pdo->prepare(
    'SELECT target_kcal, goal, health_conditions, allergies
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
$userGoal = (string) ($profile['goal'] ?? 'maintain');
$userConditions = !empty($profile['health_conditions']) ? (json_decode((string) $profile['health_conditions'], true) ?: []) : [];
$userConditionsLower = array_map(static fn($c) => strtolower(trim((string) $c)), $userConditions);
$userAllergies = !empty($profile['allergies']) ? (json_decode((string) $profile['allergies'], true) ?: []) : [];
$userAllergiesLower = array_map(static fn($a) => strtolower(trim((string) $a)), $userAllergies);

// Otomatis aktifkan langganan 1 bulan (2x/hari: Sarapan & Makan Sore)
$subscriptionId = ensureMonthlySubscription($pdo, $userId);
if ($subscriptionId <= 0) {
    $errorMessage = 'Paket langganan belum tersedia di database. Jalankan seeder packages terlebih dahulu.';
}

// Pemetaan gambar lokal dari public/assets/
$resolveMenuImage = static function (array $menu): string {
    $name = strtolower((string) ($menu['name'] ?? ''));
    $id = (int) ($menu['id'] ?? 0);

    if (str_contains($name, 'vegan') || str_contains($name, 'tofu') || str_contains($name, 'tempeh')) {
        return '../assets/menu1.jpeg';
    }
    if (str_contains($name, 'detox') || str_contains($name, 'juice')) {
        return '../assets/menu2.jpeg';
    }
    if (str_contains($name, 'snack') || str_contains($name, 'bar')) {
        return '../assets/menu3.jpeg';
    }
    if (str_contains($name, 'nutrilite') || str_contains($name, 'quinoa bowl')) {
        return '../assets/menu4.jpeg';
    }
    if (str_contains($name, 'nutrimax') || str_contains($name, 'satay')) {
        return '../assets/menu5.jpeg';
    }
    if (str_contains($name, 'nutricare') || str_contains($name, 'salmon')) {
        return '../assets/menu8.jpeg';
    }

    return match ($id) {
        1 => '../assets/menu4.jpeg',
        2 => '../assets/menu8.jpeg',
        3 => '../assets/menu1.jpeg',
        5 => '../assets/menu5.jpeg',
        7 => '../assets/menu2.jpeg',
        8 => '../assets/menu3.jpeg',
        default => '../assets/menu6.jpeg',
    };
};

// Ambil menu tersedia dan saring alergen pengguna + hitung kecocokan kondisi kesehatan
$stmtMenus = $pdo->query(
    'SELECT id, name, meal_type, base_calories, protein_g, carbs_g, fat_g, allergens, health_tags
     FROM menu_items
     WHERE is_available = 1
     ORDER BY meal_type ASC, id ASC'
);
$allMenus = $stmtMenus->fetchAll();

$safeMenus = [];
foreach ($allMenus as $menu) {
    $menuAllergens = !empty($menu['allergens']) ? (json_decode((string) $menu['allergens'], true) ?: []) : [];
    $menuAllergensLower = array_map(static fn($a) => strtolower(trim((string) $a)), $menuAllergens);

    if (count(array_intersect($userAllergiesLower, $menuAllergensLower)) > 0) {
        continue;
    }

    $menuTags = !empty($menu['health_tags']) ? (json_decode((string) $menu['health_tags'], true) ?: []) : [];
    $menuTagsLower = array_map(static fn($t) => strtolower(trim((string) $t)), $menuTags);

    $matchScore = 0;
    foreach ($userConditionsLower as $cond) {
        if (in_array($cond, $menuTagsLower, true) || in_array($cond . '_friendly', $menuTagsLower, true)) {
            $matchScore += 2;
        }
    }
    if ($userGoal === 'deficit' && (in_array('low_calorie', $menuTagsLower, true) || in_array('low_gi', $menuTagsLower, true))) {
        $matchScore += 1;
    } elseif ($userGoal === 'surplus' && (in_array('high_protein', $menuTagsLower, true) || in_array('bulking', $menuTagsLower, true))) {
        $matchScore += 1;
    }

    $menu['resolved_image'] = $resolveMenuImage($menu);
    $menu['resolved_allergens'] = $menuAllergens;
    $menu['match_score'] = $matchScore;
    $safeMenus[] = $menu;
}

usort($safeMenus, static fn(array $a, array $b): int => $b['match_score'] <=> $a['match_score']);

$selectedMenuId = (int) ($_POST['menu_item_id'] ?? ($safeMenus[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $subscriptionId > 0) {
    $menuItemId = (int) ($_POST['menu_item_id'] ?? 0);
    $mealDate = trim((string) ($_POST['meal_date'] ?? date('Y-m-d')));
    $mealType = (string) ($_POST['meal_type'] ?? 'breakfast');
    $portionMultiplier = (float) ($_POST['portion_multiplier'] ?? 1.0);
    $carbsRatio = (int) ($_POST['carbs_ratio'] ?? 45);
    $proteinRatio = (int) ($_POST['protein_ratio'] ?? 30);
    $fatRatio = (int) ($_POST['fat_ratio'] ?? 25);

    if (!in_array($mealType, ['breakfast', 'dinner'], true)) {
        $mealType = 'breakfast';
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

    if ($deliveryAddress === '') {
        $errorMessage = 'Isi alamat pengiriman terlebih dahulu di halaman Profil sebelum menyimpan pesanan.';
    } elseif (!$chosenMenu) {
        $errorMessage = 'Pilih salah satu menu aman di atas terlebih dahulu.';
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

        $waktuLabel = $mealType === 'dinner' ? 'Makan Sore' : 'Sarapan';
        $successMessage = 'Menu ' . $waktuLabel . ' (' . $adjustedCalories . ' kkal) tersimpan & dijadwalkan ke alamat profil Anda.';
    }
}

// Ambil riwayat komposisi makanan tersimpan untuk langganan ini
$savedCompositions = [];
if ($subscriptionId > 0) {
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
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Menu &amp; Komposisi Makanan</title>
    <link rel="icon" type="image/jpeg" href="../assets/logo.jpg">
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
                <div class="flex items-center gap-2.5">
                    <img src="../assets/logo.jpg" alt="Logo NutriPack" class="w-8 h-8 rounded-lg object-cover bg-white">
                    <div>
                        <p class="font-bold text-sm leading-tight">Menu &amp; Komposisi</p>
                        <p class="text-[11px] text-brand-100"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?> &bull; Target <?= $targetKcal ?> kkal/hari</p>
                    </div>
                </div>
                <!-- <a href="profile.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Profil
                </a> -->
            </header>

            <main class="p-5 space-y-4">
                <!-- Info Pengiriman 2x Sehari & Alamat Profil -->
                <div class="rounded-xl bg-brand-900 text-white p-3.5 text-xs space-y-1.5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-brand-100">Langganan 1 Bulan &bull; 2x Sehari</span>
                        <a href="profile.php" class="text-[11px] underline text-white hover:text-brand-100">Ubah Alamat</a>
                    </div>
                    <p class="text-[11px] text-slate-200">
                        Pengiriman <strong>Sarapan</strong> &amp; <strong>Makan Sore</strong> ke:
                    </p>
                    <p class="text-[11px] font-semibold <?= $deliveryAddress === '' ? 'text-amber-300' : 'text-white' ?>">
                        <?= $deliveryAddress !== '' ? htmlspecialchars($deliveryAddress, ENT_QUOTES, 'UTF-8') : 'Belum ada alamat pengiriman — silakan isi di menu Profil.' ?>
                    </p>
                </div>

                <!-- Ringkasan Filter Alergi & Kondisi Kesehatan -->
                <div class="rounded-xl bg-white border border-slate-200 p-3.5 text-[11px] text-slate-600 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span>Alergen disaring otomatis:</span>
                        <span class="font-semibold text-brand-700 text-right">
                            <?= empty($userAllergies) ? 'Tidak ada alergi' : htmlspecialchars(implode(', ', $userAllergies), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span>Fokus kondisi kesehatan:</span>
                        <span class="font-semibold text-slate-800 text-right">
                            <?= empty($userConditions) ? 'Umum (' . htmlspecialchars($userGoal, ENT_QUOTES, 'UTF-8') . ')' : htmlspecialchars(implode(', ', $userConditions), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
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
                    <!-- Kartu Rekomendasi Visual Menu Aman (Langsung memilih menu_item_id) -->
                    <section class="space-y-2.5">
                        <p class="text-xs font-bold text-slate-800">Pilih Menu Aman (Tap untuk Memilih)</p>
                        <div class="grid grid-cols-1 gap-2.5" id="menu-card-list">
                            <?php foreach ($safeMenus as $menu): ?>
                                <?php $isSelected = ((int) $menu['id'] === $selectedMenuId); ?>
                                <button type="button"
                                    data-menu-id="<?= (int) $menu['id'] ?>"
                                    onclick="selectMenuCard(<?= (int) $menu['id'] ?>)"
                                    class="menu-card text-left rounded-xl border p-2.5 flex items-center gap-3 transition shadow-sm <?= $isSelected ? 'border-brand-600 ring-2 ring-brand-600/20 bg-brand-50/40' : 'border-slate-200 bg-white hover:border-brand-600' ?>">
                                    <img src="<?= htmlspecialchars((string) $menu['resolved_image'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars((string) $menu['name'], ENT_QUOTES, 'UTF-8') ?>"
                                         class="w-16 h-16 rounded-lg object-cover shrink-0 bg-slate-100">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center justify-between gap-1">
                                            <p class="text-xs font-bold text-slate-900 truncate">
                                                <?= htmlspecialchars((string) $menu['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                            <?php if ($menu['match_score'] > 0): ?>
                                                <span class="shrink-0 rounded-full bg-brand-100 text-brand-900 text-[10px] font-bold px-2 py-0.5">
                                                    Rekomendasi
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-[11px] text-slate-500">
                                            <?= (int) $menu['base_calories'] ?> kkal &bull; P <?= (float) $menu['protein_g'] ?>g / K <?= (float) $menu['carbs_g'] ?>g / L <?= (float) $menu['fat_g'] ?>g
                                        </p>
                                        <p class="text-[10px] font-medium <?= empty($menu['resolved_allergens']) ? 'text-brand-700' : 'text-amber-700' ?>">
                                            <?= empty($menu['resolved_allergens']) ? 'Bebas alergen utama' : 'Info alergen: ' . htmlspecialchars(implode(', ', $menu['resolved_allergens']), ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <form method="POST" action="komposisi.php" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3.5 shadow-sm">
                        <input type="hidden" id="menu_item_id" name="menu_item_id" value="<?= $selectedMenuId ?>">

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                                <input type="date" name="meal_date" value="<?= date('Y-m-d') ?>" required
                                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sesi Kirim (2x/Hari)</label>
                                <select name="meal_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                    <option value="breakfast" selected>Sarapan (07:00-08:30)</option>
                                    <option value="dinner">Makan Sore (16:30-18:00)</option>
                                </select>
                            </div>
                        </div>

                        <!-- <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Skala Porsi</label>
                            <select name="portion_multiplier" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="0.75">0.75x Porsi Kecil</option>
                                <option value="1.00" selected>1.00x Porsi Standar</option>
                                <option value="1.25">1.25x Porsi Besar</option>
                                <option value="1.50">1.50x Porsi Ekstra</option>
                            </select>
                        </div> -->

                        <!-- <div>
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
                        </div> -->

                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Simpan Menu &amp; Jadwal Kirim
                        </button>
                        <a href="pembayaran.php"
                           class="w-full inline-flex items-center justify-center rounded-xl border border-brand-600 text-brand-700 hover:bg-brand-50 font-semibold py-2.5 text-sm transition">
                            Lanjut ke Pembayaran &rarr;
                        </a>
                    </form>
                <?php endif; ?>

                <!-- Riwayat Komposisi Tersimpan -->
                <section class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5 shadow-sm">
                    <h2 class="text-xs font-bold text-slate-800">Jadwal Menu Tersimpan</h2>
                    <?php if (empty($savedCompositions)): ?>
                        <p class="text-xs text-slate-500">Belum ada komposisi makanan yang disimpan.</p>
                    <?php else: ?>
                        <ul class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($savedCompositions as $comp): ?>
                                <?php $sesiLabel = $comp['meal_type'] === 'dinner' ? 'Makan Sore' : ($comp['meal_type'] === 'breakfast' ? 'Sarapan' : (string) $comp['meal_type']); ?>
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            <?= htmlspecialchars((string) $comp['menu_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            <?= htmlspecialchars((string) $comp['meal_date'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($sesiLabel, ENT_QUOTES, 'UTF-8') ?> &bull;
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

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                Langganan 1 Bulan &bull; Sarapan &amp; Makan Sore
            </footer>
            <?php renderMobileBottomNav('komposisi', true); ?>
        </div>
    </div>

    <script>
        function selectMenuCard(menuId) {
            var input = document.getElementById('menu_item_id');
            if (input) {
                input.value = menuId;
            }
            var cards = document.querySelectorAll('.menu-card');
            cards.forEach(function (card) {
                var isMatch = parseInt(card.getAttribute('data-menu-id'), 10) === menuId;
                card.classList.toggle('border-brand-600', isMatch);
                card.classList.toggle('ring-2', isMatch);
                card.classList.toggle('ring-brand-600/20', isMatch);
                card.classList.toggle('bg-brand-50/40', isMatch);
                card.classList.toggle('border-slate-200', !isMatch);
                card.classList.toggle('bg-white', !isMatch);
            });
        }
    </script>
</body>
</html>
