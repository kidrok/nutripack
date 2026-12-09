<?php
declare(strict_types=1);

session_start();
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once __DIR__ . '/_nav.php';

$pdo = getDbConnection();
$errorMessage = '';
$successMessage = '';
$activeTab = $_GET['tab'] ?? 'register';

if (!empty($_SESSION['user_id'])) {
    header('Location: profile-gizi.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'register';

    if ($action === 'register') {
        $activeTab = 'register';
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $address = trim((string) ($_POST['delivery_address'] ?? ''));
        $uuPdpAgreed = isset($_POST['uu_pdp_agreed']) && $_POST['uu_pdp_agreed'] === '1';

        if ($fullName === '' || $email === '' || $password === '') {
            $errorMessage = 'Nama lengkap, email, dan kata sandi wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Format alamat email tidak valid.';
        } elseif (strlen($password) < 6) {
            $errorMessage = 'Kata sandi minimal 6 karakter.';
        } elseif (!$uuPdpAgreed) {
            $errorMessage = 'Anda harus menyetujui kebijakan pemrosesan data pribadi dan kesehatan sesuai UU PDP.';
        } else {
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $checkStmt->execute(['email' => $email]);

            if ($checkStmt->fetch()) {
                $errorMessage = 'Email sudah terdaftar. Silakan masuk menggunakan tab Masuk.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $agreedAt = date('Y-m-d H:i:s');

                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role, uu_pdp_agreed, uu_pdp_agreed_at, delivery_address)
                     VALUES (:full_name, :email, :password_hash, :role, :uu_pdp_agreed, :uu_pdp_agreed_at, :delivery_address)'
                );
                $insertStmt->execute([
                    'full_name' => $fullName,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'role' => 'customer',
                    'uu_pdp_agreed' => 1,
                    'uu_pdp_agreed_at' => $agreedAt,
                    'delivery_address' => $address !== '' ? $address : null,
                ]);

                $_SESSION['user_id'] = (int) $pdo->lastInsertId();
                $_SESSION['user_name'] = $fullName;

                header('Location: profile-gizi.php');
                exit;
            }
        }
    } elseif ($action === 'login') {
        $activeTab = 'login';
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $errorMessage = 'Email dan kata sandi wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, (string) $user['password_hash'])) {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = (string) $user['full_name'];

                header('Location: profile-gizi.php');
                exit;
            }

            $errorMessage = 'Email atau kata sandi tidak sesuai.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Akun &amp; Persetujuan UU PDP</title>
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

        <!-- Header Mobile -->
        <div>
            <header class="bg-brand-900 text-white px-5 py-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="../assets/logo.jpg" alt="Logo NutriPack" class="w-8 h-8 rounded-lg object-cover bg-white">
                    <div>
                        <p class="font-bold text-sm leading-tight">NutriPack Mobile</p>
                        <p class="text-[11px] text-brand-100">Langkah 1 dari 3 &bull; Akun &amp; Privasi</p>
                    </div>
                </div>
                <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Company Profile
                </a>
            </header>

            <!-- Stepper Ringkas -->
            <div class="bg-white border-b border-slate-200 px-5 py-3 grid grid-cols-3 gap-2 text-center text-[11px] font-semibold">
                <span class="py-1.5 rounded-md bg-brand-600 text-white">1. Akun &amp; PDP</span>
                <span class="py-1.5 rounded-md bg-slate-100 text-slate-500">2. BMR &amp; TDEE</span>
                <span class="py-1.5 rounded-md bg-slate-100 text-slate-500">3. Menu (1 Bln)</span>
            </div>

            <main class="p-5 space-y-4">
                <!-- Tab Daftar / Masuk -->
                <div class="grid grid-cols-2 bg-slate-200/80 p-1 rounded-xl text-xs font-semibold">
                    <a href="?tab=register"
                       class="py-2 text-center rounded-lg transition <?= $activeTab === 'register' ? 'bg-white text-brand-900 shadow-sm' : 'text-slate-600' ?>">
                        Daftar Akun Baru
                    </a>
                    <a href="?tab=login"
                       class="py-2 text-center rounded-lg transition <?= $activeTab === 'login' ? 'bg-white text-brand-900 shadow-sm' : 'text-slate-600' ?>">
                        Masuk
                    </a>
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

                <?php if ($activeTab === 'register'): ?>
                    <form method="POST" action="index.php?tab=register" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3.5 shadow-sm">
                        <input type="hidden" name="action" value="register">

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="full_name" required placeholder="Contoh: Raka Pratama"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" required placeholder="nama@email.com"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                            <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Pengiriman (Opsional di awal)</label>
                            <textarea name="delivery_address" rows="2" placeholder="Alamat lengkap pengiriman makanan"
                                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:border-brand-600"></textarea>
                        </div>

                        <!-- Persetujuan Eksplisit UU PDP -->
                        <div class="rounded-xl bg-brand-50/70 border border-brand-200 p-3 space-y-2">
                            <p class="text-[11px] font-bold text-brand-900">Persetujuan Perlindungan Data Pribadi (UU PDP)</p>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                Data fisik, kondisi kesehatan, alergi, dan alamat digunakan khusus untuk menghitung kebutuhan gizi (BMR/TDEE), menyaring menu aman, dan mengatur pengiriman langganan NutriPack.
                            </p>
                            <label class="flex items-start gap-2.5 pt-1 cursor-pointer">
                                <input type="checkbox" name="uu_pdp_agreed" value="1" required
                                       class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                                <span class="text-[11px] font-semibold text-slate-800">
                                    Saya menyetujui pemrosesan data pribadi dan kesehatan saya sesuai <a href="../legal.php" class="text-brand-700 underline">Kebijakan Privasi &amp; Ketentuan Layanan (UU PDP)</a>.
                                </span>
                            </label>
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Daftar &amp; Lanjut Isi Data BMR / TDEE
                        </button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="index.php?tab=login" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3.5 shadow-sm">
                        <input type="hidden" name="action" value="login">

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" required placeholder="nama@email.com"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                            <input type="password" name="password" required placeholder="Masukkan kata sandi"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:border-brand-600">
                        </div>

                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                            Masuk ke Aplikasi
                        </button>
                    </form>
                <?php endif; ?>
            </main>
        </div>

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                NutriPack &bull; Kepatuhan Data Pribadi &amp; Keamanan Gizi
            </footer>
            <?php renderMobileBottomNav('auth', false); ?>
        </div>
    </div>
</body>
</html>