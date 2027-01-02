<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.ubah-password');
    }

    /**
     * Sesi lain milik user ikut berakhir karena middleware auth.session
     * mencocokkan hash password pada setiap request.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $user->update(['password_hash' => $request->validated('password')]);
            AuditLog::record('ubah_password', $user);
        });

        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Kata sandi berhasil diubah.');
    }
}
