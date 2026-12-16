<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat stok produk tidak cukup ketika akan dipotong. Pesannya aman ditampilkan ke pengguna.
 */
class StokTidakCukupException extends RuntimeException
{
}
