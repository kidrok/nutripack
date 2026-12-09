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

$subscriptionId = ensureMonthlySubscription($pdo, $userId);

$stmtUser = $pdo->prepare('SELECT delivery_address FROM users WHERE id = :id LIMIT 1');
$stmtUser->execute(['id' => $userId]);
$userRow = $stmtUser->fetch();
$deliveryAddress = trim((string) ($userRow['delivery_address'] ?? ''));

$stmtSub = $pdo->prepare(
    'SELECT s.id, s.start_date, s.end_date, s.delivery_slot, p.name AS package_name, p.price_idr
     FROM subscriptions s
     JOIN packages p ON p.id = s.package_id
     WHERE s.id = :sub_id
     LIMIT 1'
);
$stmtSub->execute(['sub_id' => $subscriptionId]);
$subInfo = $stmtSub->fetch();

$amountIdr = $subInfo ? (int) $subInfo['price_idr'] : 2550000;
$packageName = $subInfo ? (string) $subInfo['package_name'] : 'Langganan 1 Bulan NutriPack (2x/Hari)';

$stmtCount = $pdo->prepare('SELECT COUNT(*) FROM meal_compositions WHERE subscription_id = :sub_id');
$stmtCount->execute(['sub_id' => $subscriptionId]);
$savedMenuCount = (int) $stmtCount->fetchColumn();

$errorMessage = '';
$selectedMethod = (string) ($_POST['payment_method'] ?? 'QRIS');
if (!in_array($selectedMethod, ['QRIS', 'VA'], true)) {
    $selectedMethod = 'QRIS';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tosAgreed = isset($_POST['tos_agreed']) && $_POST['tos_agreed'] === '1';

    if ($deliveryAddress === '') {
        $errorMessage = 'Alamat pengiriman belum diisi. Lengkapi di menu Profil terlebih dahulu.';
    } elseif (!$tosAgreed) {
        $errorMessage = 'Centang persetujuan Terms of Service terlebih dahulu.';
    } else {
        $orderCode = 'NP-2026-' . random_int(1000, 9999);
        $_SESSION['latest_payment'] = [
            'order_code' => $orderCode,
            'method' => $selectedMethod,
            'amount_idr' => $amountIdr,
            'package_name' => $packageName,
            'paid_at' => date('d M Y, H:i') . ' WIB',
            'status' => 'Lunas (Simulasi Midtrans)',
        ];

        header('Location: lacak.php?paid=1');
        exit;
    }
}

$latestPayment = $_SESSION['latest_payment'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriPack App — Pembayaran Langganan</title>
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
                        <p class="font-bold text-sm leading-tight">Pembayaran &amp; Checkout</p>
                        <p class="text-[11px] text-brand-100">Simulasi Midtrans (PCI-DSS)</p>
                    </div>
                </div>
                <a href="../index.php" class="text-xs text-brand-100 hover:text-white underline underline-offset-2">
                    Web Utama
                </a>
            </header>

            <main class="p-5 space-y-4">
                <?php if ($latestPayment): ?>
                    <div class="rounded-2xl bg-brand-50 border border-brand-200 p-3.5 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-brand-900">Pembayaran Terakhir Lunas</span>
                            <span class="rounded-full bg-brand-600 text-white text-[10px] font-bold px-2 py-0.5">
                                #<?= htmlspecialchars((string) $latestPayment['order_code'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-600">
                            <?= htmlspecialchars((string) $latestPayment['method'], ENT_QUOTES, 'UTF-8') ?> &bull;
                            Rp <?= number_format((int) $latestPayment['amount_idr'], 0, ',', '.') ?> &bull;
                            <?= htmlspecialchars((string) $latestPayment['paid_at'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <a href="lacak.php" class="inline-block text-[11px] font-bold text-brand-700 underline pt-0.5">
                            Lihat Status Pelacakan Pengiriman &rarr;
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Ringkasan Langganan 1 Bulan -->
                <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-700">Ringkasan Tagihan</span>
                        <span class="rounded-full bg-brand-100 text-brand-900 text-[10px] font-extrabold px-2.5 py-0.5">1 Bulan &bull; 2x/Hari</span>
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-slate-900"><?= htmlspecialchars($packageName, ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Pengiriman Sarapan &amp; Makan Sore &bull; <?= $savedMenuCount ?> jadwal menu tersimpan
                        </p>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-2.5 text-[11px] space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Alamat Kirim:</span>
                            <a href="profile.php" class="text-brand-700 font-semibold underline">Ubah</a>
                        </div>
                        <p class="font-semibold <?= $deliveryAddress === '' ? 'text-amber-700' : 'text-slate-800' ?>">
                            <?= $deliveryAddress !== '' ? htmlspecialchars($deliveryAddress, ENT_QUOTES, 'UTF-8') : 'Alamat belum diisi di halaman Profil' ?>
                        </p>
                    </div>
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-600">Total Pembayaran</span>
                        <span class="text-lg font-extrabold text-brand-700">Rp <?= number_format($amountIdr, 0, ',', '.') ?></span>
                    </div>
                </div>

                <?php if ($errorMessage !== ''): ?>
                    <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-xs font-medium">
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="pembayaran.php" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-4 shadow-sm">
                    <div>
                        <p class="text-xs font-bold text-slate-800 mb-2">Pilih Metode Pembayaran (Dummy)</p>
                        <div class="grid grid-cols-2 gap-2 text-xs font-bold">
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="QRIS" <?= $selectedMethod === 'QRIS' ? 'checked' : '' ?>
                                       onchange="togglePaymentPreview('QRIS')" class="sr-only peer">
                                <div class="py-2.5 px-3 rounded-xl border border-slate-200 text-center text-slate-600 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-900 transition">
                                    Midtrans QRIS
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="VA" <?= $selectedMethod === 'VA' ? 'checked' : '' ?>
                                       onchange="togglePaymentPreview('VA')" class="sr-only peer">
                                <div class="py-2.5 px-3 rounded-xl border border-slate-200 text-center text-slate-600 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-900 transition">
                                    Virtual Account
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Preview Dummy QRIS / VA -->
                    <div id="preview-qris" class="<?= $selectedMethod === 'QRIS' ? '' : 'hidden' ?> rounded-xl bg-slate-50 border border-slate-200 p-3 text-center space-y-1.5">
                        <div class="mx-auto w-24 h-24 bg-white border border-slate-300 rounded-xl flex items-center justify-center">
                            <svg class="w-16 h-16 text-slate-900" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm11-2h2v2h-2v-2zm-2 2h2v2h-2v-2zm4 0h3v2h-3v-2zm-4 3h2v2h-2v-2zm3 0h4v2h-4v-2z"/>
                            </svg>
                        </div>
                        <p class="text-[11px] font-bold text-slate-700">NMID: ID102026008841 &bull; NutriPack Indonesia</p>
                        <p class="text-[10px] text-slate-500">Simulasi QRIS instan — klik tombol di bawah untuk konfirmasi.</p>
                    </div>

                    <div id="preview-va" class="<?= $selectedMethod === 'VA' ? '' : 'hidden' ?> rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-1">
                        <p class="text-[11px] font-bold text-slate-700">BCA / Mandiri Virtual Account (Simulasi)</p>
                        <p class="text-sm font-mono font-extrabold text-brand-900 tracking-wider">8800 1020 2688 4100</p>
                        <p class="text-[10px] text-slate-500">Simulasi verifikasi otomatis — klik tombol di bawah untuk konfirmasi.</p>
                    </div>

                    <label class="flex items-start gap-2.5 text-[11px] text-slate-600 cursor-pointer">
                        <input type="checkbox" name="tos_agreed" value="1" required class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-600 shrink-0">
                        <span>
                            Saya menyetujui <a href="../legal.php" class="text-brand-700 font-semibold underline">Terms of Service</a> (<em>Limitation of Liability</em> Alergi &amp; Klausul <em>Force Majeure</em>).
                        </span>
                    </label>

                    <button type="submit"
                            class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 text-sm transition shadow-sm">
                        Bayar Sekarang &amp; Lacak Pesanan
                    </button>
                </form>
            </main>
        </div>

        <div>
            <footer class="bg-white border-t border-slate-200 px-5 py-2.5 text-center text-[11px] text-slate-500">
                Simulasi Pembayaran Midtrans &bull; Enkripsi SSL/TLS
            </footer>
            <?php renderMobileBottomNav('pembayaran', true); ?>
        </div>
    </div>

    <script>
        function togglePaymentPreview(method) {
            document.getElementById('preview-qris').classList.toggle('hidden', method !== 'QRIS');
            document.getElementById('preview-va').classList.toggle('hidden', method !== 'VA');
        }
    </script>
</body>
</html>
