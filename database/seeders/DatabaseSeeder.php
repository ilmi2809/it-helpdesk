<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buat Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'], // kunci unik
            [
                'name' => 'Admin',
                'password' => bcrypt('12345678'),
                'role' => 'admin'
            ]
        );

        // Buat Teknisi
        $teknisi = User::updateOrCreate(
            ['email' => 'pew@example.com'],
            [
                'name' => 'pew',
                'password' => bcrypt('12345678'),
                'role' => 'it_support'
            ]
        );

        // Buat User Pembuat Tiket
        $user = User::updateOrCreate(
            ['email' => 'ahmadaalifi@gmail.com'],
            [
                'name' => 'Ahmad Alifi',
                'password' => bcrypt('12345678'),
                'role' => 'user'
            ]
        );

        // Buat Kategori COMPUTER
        $categoryComputer = Category::firstOrCreate(
            ['name' => 'COMPUTER'],
            ['description' => 'Kategori Computer']
        );

        // Buat Sub Kategori LAPTOP
        $categoryLaptop = Category::firstOrCreate(
            ['name' => 'LAPTOP', 'parent_id' => $categoryComputer->id],
            ['description' => 'Kategori Laptop']
        );

        // Hubungkan teknisi ke kategori COMPUTER (parent)
        $categoryComputer->users()->syncWithoutDetaching([$teknisi->id]);

        $this->command->info('Database seeded: Admin, Teknisi, User, Kategori COMPUTER dan LAPTOP sudah dibuat.');
    }
}
