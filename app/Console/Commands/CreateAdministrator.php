<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminValidation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdministrator extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Buat administrator melalui input interaktif dengan password tersembunyi.';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan command ini secara interaktif.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->ask('Nama administrator'),
            'email' => $this->ask('Email administrator'),
            'password' => $this->secret('Password (12–72 karakter)', false),
            'password_confirmation' => $this->secret('Konfirmasi password', false),
        ];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => AdminValidation::passwordRules(),
        ], AdminValidation::messages());
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->fill(collect($data)->only(['name', 'email', 'password'])->all());
        $user->is_active = true;
        $user->save();
        $this->info('Administrator berhasil dibuat.');

        return self::SUCCESS;
    }
}
