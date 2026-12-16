<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar BackupService saat file cadangan tidak bisa dipakai (hilang, rusak, tidak lengkap)
 * atau cadangan pengaman gagal dibuat. Pesannya aman ditampilkan ke pengguna.
 */
class CadanganTidakValidException extends RuntimeException
{
}
