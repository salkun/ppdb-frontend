<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AdminPasswordController extends Controller
{
    /** Password yang tertulis di seeder/kode, sehingga tidak boleh dipakai. */
    private const TOO_COMMON = ['admin123', 'panitia123', 'password', '12345678'];

    public function edit()
    {
        return view('admin.ppdb.password');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password', 'not_in:' . implode(',', self::TOO_COMMON)],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.max' => 'Password baru maksimal 72 karakter.',
            'password.confirmed' => 'Ulangan password baru tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
            'password.not_in' => 'Password itu terlalu mudah ditebak. Pilih yang lain.',
        ]);

        $admin = User::find(session('admin_user.id'));
        if (!$admin) {
            return back()->with('error', 'Akun admin tidak ditemukan. Keluar lalu masuk kembali.');
        }
        if (!Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.']);
        }

        $admin->forceFill(['password' => Hash::make($data['password'])])->save();
        $request->session()->regenerate();
        Log::info('Admin password changed.', ['user_id' => $admin->id, 'username' => $admin->name]);

        return redirect()->route('admin.password.edit')->with('success', 'Password berhasil diganti. Gunakan password baru saat masuk berikutnya.');
    }
}
