<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Ubah kata sandi akun sendiri (admin dan super admin) dari panel admin.
 * Tidak ada reset kata sandi mandiri; akun yang lupa kata sandi direset oleh super admin.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password.edit');
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()
            ->route('admin.password.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
