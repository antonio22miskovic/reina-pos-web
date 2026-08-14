<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de planes comercializables: trial gratuito y lifetime de pago único.
 */
class PlansSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(
            ['code' => 'trial'],
            [
                'name' => 'Prueba 30 días',
                'price_cents' => 0,
                'currency' => 'USD',
                'duration_days' => 30,
                'active' => true,
            ]
        );

        Plan::updateOrCreate(
            ['code' => 'lifetime'],
            [
                'name' => 'Licencia de por vida',
                'price_cents' => 14900,
                'currency' => 'USD',
                'duration_days' => null,
                'active' => true,
            ]
        );
    }
}