<?php
/**
 * DashboardController  (UI-02 Dashboard)
 *
 * Mengumpulkan angka ringkasan: jumlah kamar, kamar tersedia,
 * kamar terisi, jumlah penghuni, serta tunggakan sewa (v1.1).
 */
class DashboardController
{
    public function getRingkasan(): array
    {
        $kamar   = (new Kamar())->getRingkasanKamar();
        $tagihan = (new Sewa())->getRingkasanTagihan();

        return [
            'total_kamar'     => $kamar['total'],
            'kamar_tersedia'  => $kamar['tersedia'],
            'kamar_terisi'    => $kamar['terisi'],
            'kamar_perbaikan' => $kamar['perbaikan'],
            'jumlah_penghuni' => (new Penghuni())->hitungJumlahPenghuni(),
            'sewa_belum_lunas' => $tagihan['jumlah_belum_lunas'],
            'total_tunggakan'  => $tagihan['total_tunggakan'],
        ];
    }
}
