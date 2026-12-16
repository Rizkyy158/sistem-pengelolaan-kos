<?php
use PHPUnit\Framework\TestCase;

/** White-box: Validator. Setiap cabang if pada tiap aturan diuji sisi true dan false. */
class ValidatorTest extends TestCase
{
    private function galat(array $data, callable $aturan): array
    {
        return $aturan(new Validator($data))->getGalat();
    }

    public function testWajibKosongDanTerisi(): void
    {
        $this->assertArrayHasKey('a', $this->galat(['a' => '  '], fn($v) => $v->wajib('a', 'A')));
        $this->assertSame([], $this->galat(['a' => 'x'], fn($v) => $v->wajib('a', 'A')));
        $this->assertArrayHasKey('a', $this->galat([], fn($v) => $v->wajib('a', 'A')), 'field tidak dikirim');
    }

    public function testSatuFieldHanyaSatuPesan(): void
    {
        $g = $this->galat(['a' => ''], fn($v) => $v->wajib('a', 'A')->wajib('a', 'A2'));
        $this->assertSame('A wajib diisi.', $g['a']);
    }

    public function testPanjangMinDanMaks(): void
    {
        $this->assertArrayHasKey('a', $this->galat(['a' => 'ab'], fn($v) => $v->panjangMin('a', 'A', 3)));
        $this->assertSame([], $this->galat(['a' => 'abc'], fn($v) => $v->panjangMin('a', 'A', 3)));
        $this->assertSame([], $this->galat(['a' => ''], fn($v) => $v->panjangMin('a', 'A', 3)), 'kosong dilewati');
        $this->assertArrayHasKey('a', $this->galat(['a' => 'abcd'], fn($v) => $v->panjangMaks('a', 'A', 3)));
        $this->assertSame([], $this->galat(['a' => 'abc'], fn($v) => $v->panjangMaks('a', 'A', 3)));
        $this->assertSame([], $this->galat(['a' => ''], fn($v) => $v->panjangMaks('a', 'A', 3)));
    }

    public function testDigit(): void
    {
        $this->assertSame([], $this->galat(['n' => '123'], fn($v) => $v->digit('n', 'N', 3, 3)));
        $this->assertStringContainsString('3 digit', $this->galat(['n' => '12'], fn($v) => $v->digit('n', 'N', 3, 3))['n']);
        $this->assertStringContainsString('3 sampai 5 digit', $this->galat(['n' => '12'], fn($v) => $v->digit('n', 'N', 3, 5))['n']);
        $this->assertArrayHasKey('n', $this->galat(['n' => '12a'], fn($v) => $v->digit('n', 'N', 3, 3)));
        $this->assertSame([], $this->galat(['n' => ''], fn($v) => $v->digit('n', 'N', 3, 3)));
    }

    public function testAngkaPositif(): void
    {
        $f = fn($v) => $v->angkaPositif('h', 'H');
        $this->assertSame([], $this->galat(['h' => '1'], $f));
        $this->assertSame([], $this->galat(['h' => '999999999'], $f));
        $this->assertArrayHasKey('h', $this->galat(['h' => '0'], $f), 'regex lolos, nilai <= 0');
        $this->assertArrayHasKey('h', $this->galat(['h' => '1000000000'], $f), 'regex gagal (10 digit)');
        $this->assertArrayHasKey('h', $this->galat(['h' => '-5'], $f));
        $this->assertArrayHasKey('h', $this->galat(['h' => '1.5'], $f));
        $this->assertSame([], $this->galat(['h' => ''], $f));
    }

    public function testPilihan(): void
    {
        $f = fn($v) => $v->pilihan('s', 'S', ['A', 'B']);
        $this->assertSame([], $this->galat(['s' => 'A'], $f));
        $this->assertArrayHasKey('s', $this->galat(['s' => 'C'], $f));
        $this->assertSame([], $this->galat(['s' => ''], $f));
    }

    public function testTanggal(): void
    {
        $f = fn($v) => $v->tanggal('t', 'T');
        $this->assertSame([], $this->galat(['t' => '2027-02-28'], $f));
        $this->assertSame([], $this->galat(['t' => '2028-02-29'], $f), 'tahun kabisat');
        $this->assertArrayHasKey('t', $this->galat(['t' => '2027-02-29'], $f), 'format cocok tetapi tanggal bergeser');
        $this->assertArrayHasKey('t', $this->galat(['t' => '31-12-2027'], $f), 'createFromFormat gagal');
        $this->assertSame([], $this->galat(['t' => ''], $f));
    }

    public function testUsername(): void
    {
        $f = fn($v) => $v->username('u', 'U');
        $this->assertSame([], $this->galat(['u' => 'abcd'], $f));
        $this->assertArrayHasKey('u', $this->galat(['u' => 'abc'], $f));
        $this->assertArrayHasKey('u', $this->galat(['u' => 'ab cd'], $f));
        $this->assertSame([], $this->galat(['u' => ''], $f));
    }

    public function testTolakJika(): void
    {
        $this->assertArrayHasKey('x', $this->galat([], fn($v) => $v->tolakJika(true, 'x', 'p')));
        $this->assertSame([], $this->galat([], fn($v) => $v->tolakJika(false, 'x', 'p')));
    }
}
