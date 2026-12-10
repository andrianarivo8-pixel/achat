<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;
use Config\Migrations as MigrationsConfig;

/**
 * Réinitialise proprement la base de test PostgreSQL.
 *
 * La commande native `migrate:refresh -g tests` effectue son rollback sur le
 * groupe par défaut (développement) : dangereux. Cette commande cible
 * explicitement le groupe `tests`.
 */
class ResetTestDatabase extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'db:reset-tests';
    protected $description = 'Réinitialise la base de test (schéma + migrations + seeders).';
    protected $usage       = 'db:reset-tests';

    public function run(array $params)
    {
        $db = Database::connect('tests');

        CLI::write('Réinitialisation de la base de test : ' . $db->getDatabase(), 'yellow');

        $db->query('DROP SCHEMA IF EXISTS public CASCADE');
        $db->query('CREATE SCHEMA public');

        $runner = service('migrations', new MigrationsConfig(), $db, false);
        $runner->setNamespace(APP_NAMESPACE);
        $runner->latest('tests');

        foreach ($runner->getCliMessages() as $message) {
            CLI::write($message);
        }

        $seeder = Database::seeder('tests');
        $seeder->setSilent(false);
        $seeder->call('DatabaseSeeder');

        CLI::write('Base de test réinitialisée.', 'green');

        return EXIT_SUCCESS;
    }
}
