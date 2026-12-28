<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class AdministratorSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->command === null) {
            throw new RuntimeException('Jalankan AdministratorSeeder melalui php artisan db:seed.');
        }

        if ($this->command->call('admin:create') !== 0) {
            throw new RuntimeException('Administrator tidak dibuat.');
        }
    }
}
