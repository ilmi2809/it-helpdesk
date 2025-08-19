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
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('12345678'),
            'role' => 'admin'
        ]);

        // Buat Teknisi
        $teknisi = User::create([
            'name' => 'pew',
            'email' => 'pew@example.com',
            'password' => bcrypt('12345678'),
            'role' => 'it_support'
        ]);

        // Buat User Pembuat Tiket
        $user = User::create([
            'name' => 'Ahmad Alifi',
            'email' => 'ahmadaalifi@gmail.com',
            'password' => bcrypt('12345678'),
            'role' => 'user'
        ]);

        // Buat Kategori COMPUTER
        $categoryComputer = Category::create([
            'name' => 'COMPUTER',
            'description' => 'Kategori Computer'
        ]);

        // Buat Sub Kategori LAPTOP
        $categoryLaptop = Category::create([
            'name' => 'LAPTOP',
            'description' => 'Kategori Laptop',
            'parent_id' => $categoryComputer->id
        ]);

        // Hubungkan teknisi ke kategori COMPUTER (parent)
        $categoryComputer->users()->attach($teknisi->id);

        $this->command->info('Database seeded: Admin, Teknisi, User, Kategori COMPUTER dan LAPTOP sudah dibuat.');
    }
}
