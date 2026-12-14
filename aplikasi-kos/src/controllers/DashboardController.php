<?php
/**
 * DashboardController  (UI-02 Dashboard)
 *
 * Mengumpulkan angka ringkasan: jumlah kamar, kamar tersedia,
 * kamar terisi, dan jumlah penghuni.
 */
class DashboardController
{
    public function getRingkasan(): array
    {
        $kamar = (new Kamar())->getRingkasanKamar();

        return [
            'total_kamar'     => $kamar['total'],
            'kamar_tersedia'  => $kamar['tersedia'],
            'kamar_terisi'    => $kamar['terisi'],
            'kamar_perbaikan' => $kamar['perbaikan'],
            'jumlah_penghuni' => (new Penghuni())->hitungJumlahPenghuni(),
        ];
    }
}
