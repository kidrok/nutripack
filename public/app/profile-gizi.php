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

$stmtExisting = $pdo->prepare(
    'SELECT gender, age, weight_kg, height_cm, activity_factor, goal, bmr_kcal, tdee_kcal, target_kcal, health_conditions, allergies
     FROM nutrition_profiles
     WHERE user_id = :user_id
     LIMIT 1'
);
$stmtExisting->execute(['user_id' => $userId]);
$profile = $stmtExisting->fetch() ?: [];

$existingConditions = !empty($profile['health_conditions']) ? (json_decode((string) $profile['health_conditions'], true) ?: []) : [];
$existingAllergies = !empty($profile['allergies']) ? (json_decode((string) $profile['allergies'], true) ?: []) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gender = ($_POST['gender'] ?? 'male') === 'female' ? 'female' : 'male';
    $age = (int) ($_POST['age'] ?? 0);
    $weightKg = (float) ($_POST['weight_kg'] ?? 0);
    $heightCm = (float) ($_POST['height_cm'] ?? 0);
    $activityFactor = (float) ($_POST['activity_factor'] ?? 1.375);
    $goal = (string) ($_POST['goal'] ?? 'maintain');

    $allowedActivities = [1.2, 1.375, 1.55, 1.725, 1.9];
    if (!in_array($activityFactor, $allowedActivities, true)) {
        $activityFactor = 1.375;
    }

    if (!in_array($goal, ['deficit', 'maintain', 'surplus'], true)) {
        $goal = 'maintain';
    }

    $healthConditions = isset($_POST['health_conditions']) && is_array($_POST['health_conditions'])
        ? array_values(array_map('strval', $_POST['health_conditions']))
        : [];

    $allergies = isset($_POST['allergies']) && is_array($_POST['allergies'])
        ? array_values(array_map('strval', $_POST['allergies']))
        : [];

    if ($age < 12 || $age > 100 || $weightKg < 25 || $weightKg > 250 || $heightCm < 100 || $heightCm > 250) {
        $errorMessage = 'Periksa kembali usia (12–100 thn), berat badan (25–250 kg), dan tinggi badan (100–250 cm).';
    } else {
        // Rumus Mifflin-St Jeor untuk BMR
        $rawBmr = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age) + ($gender === 'male' ? 5 : -161);
        $bmrKcal = (int) round(max(900, $rawBmr));
        $tdeeKcal = (int) round($bmrKcal * $activityFactor);

        // Penyesuaian target kalori berdasarkan tujuan
        $targetKcal = match ($goal) {
            'deficit' => (int) round($tdeeKcal * 0.85),
            'surplus' => (int) round($tdeeKcal * 1.15),
            default => $tdeeKcal,
        };

        $conditionsJson = json_encode($healthConditions, JSON_UNESCAPED_UNICODE);
        $allergiesJson = json_encode($allergies, JSON_UNESCAPED_UNICODE);

        $upsertSql = '
            INSERT INTO nutrition_profiles
                (user_id, gender, age, weight_kg, height_cm, activity_factor, goal, bmr_kcal, tdee_kcal, target_kcal, health_conditions, allergies)
            VALUES
                (:user_id, :gender, :age, :weight_kg, :height_cm, :activity_factor, :goal, :bmr_kcal, :tdee_kcal, :target_kcal, :health_conditions, :allergies)
            ON DUPLICATE KEY UPDATE
                gender = VALUES(gender),
                age = VALUES(age),
                weight_kg = VALUES(weight_kg),
                height_cm = VALUES(height_cm),
                activity_factor = VALUES(activity_factor),
                goal = VALUES(goal),
                bmr_kcal = VALUES(bmr_kcal),
                tdee_kcal = VALUES(tdee_kcal),
                target_kcal = VALUES(target_kcal),
                health_conditions = VALUES(health_conditions),
                allergies = VALUES(allergies)
        ';

        $saveStmt = $pdo->prepare($upsertSql);
        $saveStmt->execute([
            'user_id' => $userId,
            'gender' => $gender,
            'age' => $age,
            'weight_kg' => $weightKg,
            'height_cm' => $heightCm,
            'activity_factor' => $activityFactor,
            'goal' => $goal,
            'bmr_kcal' => $bmrKcal,
            'tdee_kcal' => $tdeeKcal,
            'target_kcal' => $targetKcal,
            'health_conditions' => $conditionsJson,
            'allergies' => $allergiesJson,
        ]);

        ensureMonthlySubscription($pdo, $userId);

        header('Location: komposisi.php');
        exit;
    }
}

$valGender = (string) ($_POST['gender'] ?? ($profile['gender'] ?? 'male'));
$valAge = (string) ($_POST['age'] ?? ($profile['age'] ?? '25'));
$valWeight = (string) ($_POST['weight_kg'] ?? ($profile['weight_kg'] ?? '65'));
$valHeight = (string) ($_POST['height_cm'] ?? ($profile['height_cm'] ?? '170'));
$valActivity = (string) ($_POST['activity_factor'] ?? ($profile['activity_factor'] ?? '1.375'));
$valGoal = (string) ($_POST['goal'] ?? ($profile['goal'] ?? 'maintain'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Hitung BMR &amp; TDEE</title>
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
                        <p class="font-bold text-sm leading-tight">Halo, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-[11px] text-brand-100">Langkah 2 dari 3 &bull; Profil BMR &amp; TDEE</p>
                    </div>
                </div>
                <!-- <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Web Utama
                </a> -->
            </header>

            <div class="bg-white border-b border-slate-200 px-5 py-3 grid grid-cols-3 gap-2 text-center text-[11px] font-semibold">
                <span class="py-1.5 rounded-md bg-brand-50 text-brand-700">1. Akun &amp; PDP</span>
                <span class="py-1.5 rounded-md bg-brand-600 text-white">2. BMR &amp; TDEE</span>
                <span class="py-1.5 rounded-md bg-slate-100 text-slate-500">3. Menu (1 Bln)</span>
            </div>

            <main class="p-5 space-y-4">
                <?php if (!empty($profile)): ?>
                    <div class="rounded-2xl bg-brand-900 text-white p-4 space-y-2 shadow-sm">
                        <p class="text-[11px] uppercase tracking-wider text-brand-100 font-semibold">Hasil Perhitungan Tersimpan</p>
                        <div class="grid grid-cols-3 gap-2 text-center pt-1">
                            <div class="bg-brand-700/60 rounded-xl p-2">
                                <p class="text-[10px] text-brand-100">BMR</p>
                                <p class="text-sm font-extrabold"><?= (int) $profile['bmr_kcal'] ?> <span class="text-[10px] font-normal">kkal</span></p>
                            </div>
                            <div class="bg-brand-700/60 rounded-xl p-2">
                                <p class="text-[10px] text-brand-100">TDEE</p>
                                <p class="text-sm font-extrabold"><?= (int) $profile['tdee_kcal'] ?> <span class="text-[10px] font-normal">kkal</span></p>
                            </div>
                            <div class="bg-brand-600 rounded-xl p-2">
                                <p class="text-[10px] text-white">Target</p>
                                <p class="text-sm font-extrabold"><?= (int) $profile['target_kcal'] ?> <span class="text-[10px] font-normal">kkal</span></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs font-medium">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="profile-gizi.php" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-4 shadow-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Kelamin</label>
                        <div class="grid grid-cols-2 gap-2.5 text-xs font-semibold">
                            <label class="flex items-center gap-2 border border-slate-300 rounded-xl p-2.5 cursor-pointer">
                                <input type="radio" name="gender" value="male" <?= $valGender === 'male' ? 'checked' : '' ?> class="text-brand-600">
                                <span>Laki-laki</span>
                            </label>
                            <label class="flex items-center gap-2 border border-slate-300 rounded-xl p-2.5 cursor-pointer">
                                <input type="radio" name="gender" value="female" <?= $valGender === 'female' ? 'checked' : '' ?> class="text-brand-600">
                                <span>Perempuan</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Usia (thn)</label>
                            <input type="number" name="age" min="12" max="100" required value="<?= htmlspecialchars($valAge, ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Berat (kg)</label>
                            <input type="number" step="0.1" name="weight_kg" min="25" max="250" required value="<?= htmlspecialchars($valWeight, ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tinggi (cm)</label>
                            <input type="number" step="0.1" name="height_cm" min="100" max="250" required value="<?= htmlspecialchars($valHeight, ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tingkat Aktivitas Fisik (Faktor TDEE)</label>
                        <select name="activity_factor" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                            <option value="1.2" <?= $valActivity === '1.2' ? 'selected' : '' ?>>Sedentary — Kerja duduk / jarang olahraga (1.2x)</option>
                            <option value="1.375" <?= $valActivity === '1.375' ? 'selected' : '' ?>>Lightly Active — Olahraga ringan 1–3x/minggu (1.375x)</option>
                            <option value="1.55" <?= $valActivity === '1.55' ? 'selected' : '' ?>>Moderately Active — Olahraga sedang 3–5x/minggu (1.55x)</option>
                            <option value="1.725" <?= $valActivity === '1.725' ? 'selected' : '' ?>>Very Active — Olahraga berat 6–7x/minggu (1.725x)</option>
                            <option value="1.9" <?= $valActivity === '1.9' ? 'selected' : '' ?>>Extra Active — Pekerjaan fisik berat / atlet (1.9x)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tujuan Kalori Harian</label>
                        <select name="goal" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white">
                            <option value="deficit" <?= $valGoal === 'deficit' ? 'selected' : '' ?>>Defisit Kalori (~85% TDEE untuk penurunan berat badan)</option>
                            <option value="maintain" <?= $valGoal === 'maintain' ? 'selected' : '' ?>>Pemeliharaan (100% TDEE untuk menjaga berat badan)</option>
                            <option value="surplus" <?= $valGoal === 'surplus' ? 'selected' : '' ?>>Surplus Kalori (~115% TDEE untuk penambahan massa)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kondisi Kesehatan</label>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <?php foreach (['diabetes' => 'Diabetes', 'hipertensi' => 'Hipertensi', 'kolesterol' => 'Kolesterol'] as $code => $label): ?>
                                <label class="inline-flex items-center gap-1.5 bg-slate-100 px-3 py-1.5 rounded-lg cursor-pointer">
                                    <input type="checkbox" name="health_conditions[]" value="<?= $code ?>"
                                        <?= in_array($code, $existingConditions, true) ? 'checked' : '' ?> class="text-brand-600 rounded">
                                    <span><?= $label ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alergi / Pantangan Bahan</label>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <?php foreach (['peanut' => 'Kacang', 'seafood' => 'Seafood', 'dairy' => 'Susu/Laktosa', 'soy' => 'Kedelai', 'egg' => 'Telur', 'gluten' => 'Gluten'] as $code => $label): ?>
                                <label class="inline-flex items-center gap-1.5 bg-slate-100 px-3 py-1.5 rounded-lg cursor-pointer">
                                    <input type="checkbox" name="allergies[]" value="<?= $code ?>"
                                        <?= in_array($code, $existingAllergies, true) ? 'checked' : '' ?> class="text-brand-600 rounded">
                                    <span><?= $label ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                        Hitung BMR &amp; TDEE Lalu Atur Menu
                    </button>
                </form>
            </main>
        </div>

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                Perhitungan menggunakan rumus Mifflin-St Jeor &bull; Tersimpan ke MySQL
            </footer>
            <?php renderMobileBottomNav('profile', true); ?>
        </div>
    </div>
</body>
</html>