<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\TenantScope;

class ShiftController
{
    /** Halaman status shift user saat ini. */
    public function index(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) Auth::user()['id'];

        $shift = $db->selectOne(
            "SELECT * FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );

        $summary = null;
        if ($shift) {
            $summary = $this->shiftSummary((int) $shift['id'], $tid);
        }

        // Riwayat shift user (5 terakhir)
        $history = $db->select(
            "SELECT * FROM shifts WHERE tenant_id = :t AND user_id = :u ORDER BY id DESC LIMIT 5",
            [':t' => $tid, ':u' => $userId]
        );

        view('cashier.shift', [
            'title'   => 'Shift Kasir',
            'shift'   => $shift,
            'summary' => $summary,
            'history' => $history,
        ]);
    }

    /** Buka shift baru dengan modal awal. */
    public function open(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) Auth::user()['id'];

        $existing = $db->selectOne(
            "SELECT id FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if ($existing) {
            flash('error', 'Anda masih memiliki shift terbuka. Tutup dulu sebelum membuka baru.');
            redirect('/shift');
            return;
        }

        $openingCash = post('opening_cash', '0');
        if (!is_numeric($openingCash) || (float) $openingCash < 0) {
            flash('error', 'Modal awal harus angka >= 0.');
            redirect('/shift');
            return;
        }

        $db->insert(
            "INSERT INTO shifts (tenant_id, user_id, opening_cash, status) VALUES (:t, :u, :c, 'open')",
            [':t' => $tid, ':u' => $userId, ':c' => (float) $openingCash]
        );

        flash('success', 'Shift dibuka. Selamat bekerja!');
        redirect('/cashier');
    }

    /** Tutup kasir buta: kasir input uang fisik, sistem hitung selisih. */
    public function close(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) Auth::user()['id'];

        $shift = $db->selectOne(
            "SELECT * FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if (!$shift) {
            flash('error', 'Tidak ada shift terbuka.');
            redirect('/shift');
            return;
        }

        $closing = post('closing_cash');
        if (!is_numeric($closing) || (float) $closing < 0) {
            flash('error', 'Uang fisik harus angka >= 0.');
            redirect('/shift');
            return;
        }
        $closing = (float) $closing;

        $summary = $this->shiftSummary((int) $shift['id'], $tid);
        $expected = $summary['expected_cash']; // modal awal + total cash
        $diff = round($closing - $expected, 2);

        $db->execute(
            "UPDATE shifts
             SET closed_at = NOW(), closing_cash = :c, expected_cash = :e, difference = :d, status = 'closed'
             WHERE id = :id AND tenant_id = :t",
            [':c' => $closing, ':e' => $expected, ':d' => $diff, ':id' => (int) $shift['id'], ':t' => $tid]
        );

        $label = $diff === 0.0 ? 'PAS' : ($diff > 0 ? 'LEBIH ' . rupiah($diff) : 'KURANG ' . rupiah(abs($diff)));
        flash('success', "Shift ditutup. Uang fisik: " . rupiah($closing) . ", seharusnya: " . rupiah($expected) . " ({$label}).");
        redirect('/shift');
    }

    /** Ringkasan penjualan selama shift. */
    private function shiftSummary(int $shiftId, int $tid): array
    {
        $db = Database::getInstance();
        $row = $db->selectOne(
            "SELECT
                COALESCE(SUM(total),0) AS total_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END),0) AS cash_sales,
                COUNT(*) AS trx_count
             FROM orders
             WHERE tenant_id = :t AND shift_id = :s AND status = 'paid'",
            [':t' => $tid, ':s' => $shiftId]
        );

        $shift = $db->selectOne("SELECT opening_cash FROM shifts WHERE id = :id AND tenant_id = :t", [':id' => $shiftId, ':t' => $tid]);
        $opening = (float) ($shift['opening_cash'] ?? 0);

        // Pecahan metode bayar lain
        $byMethod = $db->select(
            "SELECT payment_method, COALESCE(SUM(total),0) AS sum FROM orders
             WHERE tenant_id = :t AND shift_id = :s AND status = 'paid'
             GROUP BY payment_method",
            [':t' => $tid, ':s' => $shiftId]
        );

        return [
            'opening_cash' => $opening,
            'total_sales'  => (float) $row['total_sales'],
            'cash_sales'   => (float) $row['cash_sales'],
            'expected_cash'=> round($opening + (float) $row['cash_sales'], 2),
            'trx_count'    => (int) $row['trx_count'],
            'by_method'    => $byMethod,
        ];
    }
}
