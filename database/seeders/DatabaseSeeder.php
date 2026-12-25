<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@rwwd.com')],
            [
                'name'     => env('ADMIN_NAME', 'Admin RWWD'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'rwwd2026')),
            ]
        );

        $this->call([
            MasterEquipmentSeeder::class,
            MasterPersonnelSeeder::class,
        ]);
    }
}