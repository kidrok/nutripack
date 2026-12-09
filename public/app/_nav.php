<?php
declare(strict_types=1);

/**
 * Pastikan pengguna memiliki langganan aktif 1 bulan (30 hari, 2x/hari: Sarapan & Makan Sore).
 */
function ensureMonthlySubscription(PDO $pdo, int $userId): int
{
    $stmtSub = $pdo->prepare(
        "SELECT id FROM subscriptions WHERE user_id = :user_id AND status = 'active' ORDER BY id DESC LIMIT 1"
    );
    $stmtSub->execute(['user_id' => $userId]);
    $subRow = $stmtSub->fetch();

    if ($subRow) {
        $_SESSION['active_subscription_id'] = (int) $subRow['id'];
        return (int) $subRow['id'];
    }

    // Ambil paket bulanan (atau paket B2C aktif pertama) dari database
    $stmtPkg = $pdo->query(
        "SELECT id, duration_days FROM packages WHERE is_active = 1 AND segment = 'B2C' ORDER BY duration_days DESC, id ASC LIMIT 1"
    );
    $pkg = $stmtPkg->fetch();

    if (!$pkg) {
        $stmtAny = $pdo->query('SELECT id, duration_days FROM packages WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
        $pkg = $stmtAny->fetch();
    }

    if (!$pkg) {
        return 0;
    }

    $durationDays = max(30, (int) $pkg['duration_days']);
    $startDate = date('Y-m-d');
    $endDate = date('Y-m-d', strtotime('+' . ($durationDays - 1) . ' days'));

    $insertSub = $pdo->prepare(
        "INSERT INTO subscriptions (user_id, package_id, start_date, end_date, delivery_slot, status)
         VALUES (:user_id, :package_id, :start_date, :end_date, :delivery_slot, 'active')"
    );
    $insertSub->execute([
        'user_id' => $userId,
        'package_id' => (int) $pkg['id'],
        'start_date' => $startDate,
        'end_date' => $endDate,
        'delivery_slot' => 'Sarapan (07:00-08:30) & Makan Sore (16:30-18:00)',
    ]);

    $newId = (int) $pdo->lastInsertId();
    $_SESSION['active_subscription_id'] = $newId;
    return $newId;
}

/**
 * Render bottom navigation bar untuk tampilan aplikasi mobile NutriPack.
 *
 * @param string $activePage Salah satu dari: 'auth', 'profile', 'komposisi', 'pembayaran', 'lacak', 'profil'
 */
function renderMobileBottomNav(string $activePage, bool $isLoggedIn = true): void
{
    $itemClass = static function (bool $active): string {
        return $active
            ? 'py-2.5 flex flex-col items-center justify-center gap-0.5 text-brand-700 font-bold bg-brand-50/70 border-t-2 border-brand-600'
            : 'py-2.5 flex flex-col items-center justify-center gap-0.5 text-slate-500 hover:text-brand-700 font-medium';
    };
    ?>
    <nav class="sticky bottom-0 z-30 bg-white border-t border-slate-200 grid <?= $isLoggedIn ? 'grid-cols-5' : 'grid-cols-4' ?> text-[10px]">
        <?php if ($isLoggedIn): ?>
            <a href="profile.php" class="<?= $itemClass($activePage === 'profil') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span>Profil</span>
            </a>
            <a href="profile-gizi.php" class="<?= $itemClass($activePage === 'profile') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20V10"></path><path d="M18 20V4"></path><path d="M6 20v-4"></path></svg>
                <span>Gizi</span>
            </a>
            <a href="komposisi.php" class="<?= $itemClass($activePage === 'komposisi') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 6h18"></path><path d="M3 12h18"></path><path d="M3 18h18"></path></svg>
                <span>Menu</span>
            </a>
            <a href="pembayaran.php" class="<?= $itemClass($activePage === 'pembayaran') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                <span>Bayar</span>
            </a>
            <a href="lacak.php" class="<?= $itemClass($activePage === 'lacak') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                <span>Lacak</span>
            </a>
        <?php else: ?>
            <a href="index.php?tab=register" class="<?= $itemClass($activePage === 'auth') ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                <span>Daftar</span>
            </a>
            <a href="index.php?tab=login" class="<?= $itemClass(false) ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                <span>Masuk</span>
            </a>
            <a href="../legal.php" class="<?= $itemClass(false) ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                <span>Privasi</span>
            </a>
            <a href="../index.php" class="<?= $itemClass(false) ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                <span>Web</span>
            </a>
        <?php endif; ?>
    </nav>
    <?php
}
