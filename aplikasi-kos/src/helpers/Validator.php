<?php
/**
 * Validator
 *
 * Aturan validasi input yang dipakai bersama oleh semua controller
 * (prinsip DRY). Setiap aturan mengembalikan $this sehingga dapat
 * dirangkai:
 *
 *   $galat = (new Validator($data))
 *       ->wajib('nama', 'Nama')
 *       ->panjangMaks('nama', 'Nama', 100)
 *       ->getGalat();
 *
 * Satu field hanya menampilkan satu pesan galat (yang pertama).
 */
class Validator
{
    private array $data;
    private array $galat = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    private function nilai(string $field): string
    {
        return trim((string) ($this->data[$field] ?? ''));
    }

    private function tolak(string $field, string $pesan): void
    {
        if (!isset($this->galat[$field])) {
            $this->galat[$field] = $pesan;
        }
    }

    /** Aturan lain dilewati jika field kosong atau sudah bergalat. */
    private function perluDiperiksa(string $field): bool
    {
        return $this->nilai($field) !== '' && !isset($this->galat[$field]);
    }

    public function wajib(string $field, string $label): self
    {
        if ($this->nilai($field) === '') {
            $this->tolak($field, "$label wajib diisi.");
        }
        return $this;
    }

    public function panjangMin(string $field, string $label, int $min): self
    {
        if ($this->perluDiperiksa($field) && mb_strlen($this->nilai($field)) < $min) {
            $this->tolak($field, "$label minimal $min karakter.");
        }
        return $this;
    }

    public function panjangMaks(string $field, string $label, int $maks): self
    {
        if ($this->perluDiperiksa($field) && mb_strlen($this->nilai($field)) > $maks) {
            $this->tolak($field, "$label maksimal $maks karakter.");
        }
        return $this;
    }

    /** Hanya angka 0-9 dengan jumlah digit antara $min dan $maks. */
    public function digit(string $field, string $label, int $min, int $maks): self
    {
        if ($this->perluDiperiksa($field)) {
            $pola = '/^[0-9]{' . $min . ',' . $maks . '}$/';
            if (!preg_match($pola, $this->nilai($field))) {
                $syarat = $min === $maks ? "$min digit" : "$min sampai $maks digit";
                $this->tolak($field, "$label harus berupa angka $syarat.");
            }
        }
        return $this;
    }

    /** Bilangan bulat lebih dari 0 (untuk harga dan nominal). */
    public function angkaPositif(string $field, string $label): self
    {
        if ($this->perluDiperiksa($field)) {
            $nilai = $this->nilai($field);
            if (!preg_match('/^[0-9]{1,9}$/', $nilai) || (int) $nilai <= 0) {
                $this->tolak($field, "$label harus berupa angka lebih dari 0.");
            }
        }
        return $this;
    }

    public function pilihan(string $field, string $label, array $daftar): self
    {
        if ($this->perluDiperiksa($field) && !in_array($this->nilai($field), $daftar, true)) {
            $this->tolak($field, "$label tidak valid.");
        }
        return $this;
    }

    /** Tanggal dengan format Y-m-d (nilai dari input type="date"). */
    public function tanggal(string $field, string $label): self
    {
        if ($this->perluDiperiksa($field)) {
            $tanggal = DateTime::createFromFormat('Y-m-d', $this->nilai($field));
            if (!$tanggal || $tanggal->format('Y-m-d') !== $this->nilai($field)) {
                $this->tolak($field, "$label bukan tanggal yang valid.");
            }
        }
        return $this;
    }

    /** Huruf, angka, titik, garis bawah, atau strip. */
    public function username(string $field, string $label): self
    {
        if ($this->perluDiperiksa($field) && !preg_match('/^[A-Za-z0-9._-]{4,30}$/', $this->nilai($field))) {
            $this->tolak($field, "$label 4-30 karakter: huruf, angka, titik, garis bawah, atau strip.");
        }
        return $this;
    }

    /** Aturan khusus: tolak field jika $kondisi bernilai true. */
    public function tolakJika(bool $kondisi, string $field, string $pesan): self
    {
        if ($kondisi) {
            $this->tolak($field, $pesan);
        }
        return $this;
    }

    public function getGalat(): array
    {
        return $this->galat;
    }
}
