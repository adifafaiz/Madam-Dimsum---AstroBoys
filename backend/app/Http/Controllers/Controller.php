<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Respons gagal untuk error tak terduga: detail error hanya ke log server (report),
     * pengguna menerima pesan umum. Format JSON seragam untuk API: { success, message, data }.
     */
    protected function gagal(Request $request, \Throwable $e, string $pesan)
    {
        report($e);

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $pesan, 'data' => null], 500);
        }

        return back()->withInput()->withErrors(['error' => $pesan]);
    }
}
