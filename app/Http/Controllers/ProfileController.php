<?php

namespace App\Http\Controllers;

use App\Support\AdminValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)],
            'current_password' => ['required', 'current_password'],
        ], AdminValidation::messages());
        $user = $request->user();
        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => AdminValidation::passwordRules(),
        ], AdminValidation::messages());
        $request->user()->password = $data['password'];
        $request->user()->save();
        Auth::logoutOtherDevices($data['password']);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return back()->with('status', 'Password berhasil diperbarui. Sesi perangkat lain akan diakhiri.');
    }
}
