<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Point d'entrée unique des seeders de l'application.
 * Usage : php spark db:seed DatabaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call('ParametresSeeder');
        $this->call('AuthentificationSeeder');
        $this->call('ReferentielsSeeder');
    }
}
