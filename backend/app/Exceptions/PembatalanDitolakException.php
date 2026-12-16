<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat transaksi tidak boleh dibatalkan (sudah batal / sudah diproses dapur).
 * Pesannya aman ditampilkan ke pengguna.
 */
class PembatalanDitolakException extends RuntimeException
{
}
