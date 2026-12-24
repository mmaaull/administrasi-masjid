<?php

namespace App\Support;

class AdminValidation
{
    public static function passwordRules(): array
    {
        return [
            'required', 'string', 'min:12', 'max:72', 'confirmed',
            function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('Password maksimal 72 byte. Gunakan lebih sedikit karakter multibyte.');
                }
            },
        ];
    }

    public static function messages(): array
    {
        return [
            'required' => 'Kolom ini wajib diisi.',
            'string' => 'Masukkan teks yang valid.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email sudah digunakan.',
            'email.max' => 'Email maksimal 255 karakter.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password minimal 12 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ];
    }
}
