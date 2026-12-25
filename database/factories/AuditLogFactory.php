<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'action' => 'created', 'auditable_type' => Transaction::class, 'auditable_id' => null];
    }
}
