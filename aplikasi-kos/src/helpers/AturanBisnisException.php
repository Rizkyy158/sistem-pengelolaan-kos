<?php
/**
 * AturanBisnisException
 *
 * Dilempar ketika sebuah aturan bisnis (BR) dilanggar, misalnya kamar
 * tidak berstatus Tersedia. Pesannya aman ditampilkan langsung kepada
 * pengguna, berbeda dengan galat teknis database.
 */
class AturanBisnisException extends RuntimeException
{
}
