<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Demote any previous admin accounts to regular users instead of deleting them
        User::where('role', 'admin')
            ->where('email', '!=', 'adminahmed27@gmail.com')
            ->update(['role' => 'user']);

        $admin = User::updateOrCreate(
            ['email' => 'adminahmed27@gmail.com'],
            [
                'name'     => 'Admin',
                'password' => Hash::make('bhalo_hoye_jaw'),
            ]
        );

        $admin->role = 'admin';
        $admin->save();
    }
}
