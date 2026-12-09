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

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');

    if ($fullName === '' || $email === '') {
        $errorMessage = 'Nama lengkap dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Format email tidak valid.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
        $errorMessage = 'Kata sandi baru minimal 6 karakter.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
        $checkStmt->execute(['email' => $email, 'id' => $userId]);

        if ($checkStmt->fetch()) {
            $errorMessage = 'Email sudah digunakan oleh akun lain.';
        } else {
            if ($newPassword !== '') {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = :full_name, email = :email, delivery_address = :delivery_address, password_hash = :password_hash
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'delivery_address' => $deliveryAddress !== '' ? $deliveryAddress : null,
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id' => $userId,
                ]);
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE users
                     SET full_name = :full_name, email = :email, delivery_address = :delivery_address
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'delivery_address' => $deliveryAddress !== '' ? $deliveryAddress : null,
                    'id' => $userId,
                ]);
            }

            $_SESSION['user_name'] = $fullName;
            $successMessage = 'Data pribadi dan alamat pengiriman berhasil diperbarui.';
        }
    }
}

$stmtUser = $pdo->prepare(
    'SELECT full_name, email, delivery_address, uu_pdp_agreed_at
     FROM users
     WHERE id = :id
     LIMIT 1'
);
$stmtUser->execute(['id' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$stmtSub = $pdo->prepare(
    "SELECT start_date, end_date, delivery_slot, status
     FROM subscriptions
     WHERE user_id = :user_id AND status = 'active'
     ORDER BY id DESC
     LIMIT 1"
);
$stmtSub->execute(['user_id' => $userId]);
$activeSub = $stmtSub->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Profil Pribadi</title>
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
                        <p class="font-bold text-sm leading-tight">Profil Pribadi</p>
                        <p class="text-[11px] text-brand-100"><?= htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <!-- <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Web Utama
                </a> -->
            </header>

            <main class="p-5 space-y-4">
                <!-- Info Langganan Otomatis 1 Bulan -->
                <div class="rounded-2xl bg-brand-900 text-white p-4 space-y-1.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-[11px] uppercase tracking-wider text-brand-100 font-semibold">Langganan Otomatis 1 Bulan</p>
                        <span class="rounded-full bg-brand-600 px-2 py-0.5 text-[10px] font-bold">2x / Hari</span>
                    </div>
                    <p class="text-xs text-slate-100">
                        Porsi dikirim 2x sehari (<strong>Sarapan</strong> &amp; <strong>Makan Sore</strong>) ke alamat pengiriman Anda.
                    </p>
                    <?php if ($activeSub): ?>
                        <p class="text-[11px] text-brand-100 pt-1">
                            Periode aktif: <?= htmlspecialchars((string) $activeSub['start_date'], ENT_QUOTES, 'UTF-8') ?> s.d. <?= htmlspecialchars((string) $activeSub['end_date'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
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

                <form method="POST" action="profile.php" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3.5 shadow-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="full_name" required
                               value="<?= htmlspecialchars((string) $user['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" required
                               value="<?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?>"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Pengiriman (Sarapan &amp; Makan Sore)</label>
                        <textarea name="delivery_address" rows="3" placeholder="Masukkan alamat lengkap pengiriman"
                                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:border-brand-600"><?= htmlspecialchars((string) ($user['delivery_address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru (Opsional)</label>
                        <input type="password" name="new_password" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                        Simpan Perubahan Profil
                    </button>
                </form>

                <!-- Tombol Keluar di dalam menu Profil -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2 shadow-sm">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>Persetujuan UU PDP:</span>
                        <span class="font-semibold text-brand-700">
                            <?= !empty($user['uu_pdp_agreed_at']) ? htmlspecialchars((string) $user['uu_pdp_agreed_at'], ENT_QUOTES, 'UTF-8') : 'Disetujui' ?>
                        </span>
                    </div>
                    <a href="logout.php"
                       class="w-full inline-flex items-center justify-center rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 font-semibold py-2.5 text-sm transition">
                        Keluar dari Akun
                    </a>
                </div>
            </main>
        </div>

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                Data pribadi &amp; alamat tersimpan ke tabel <code>users</code>
            </footer>
            <?php renderMobileBottomNav('profil', true); ?>
        </div>
    </div>
</body>
</html>
