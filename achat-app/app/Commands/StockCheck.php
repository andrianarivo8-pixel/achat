<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class StockCheck extends BaseCommand
{
    protected $group = 'Stock';
    protected $name = 'stock:check';
    protected $description = 'Vérifie que les soldes physiques correspondent aux mouvements de stock.';

    public function run(array $params)
    {
        $ecarts = service('stock')->verifierCohérence();
        if ($ecarts === []) {
            CLI::write('Cohérence stock OK : tous les soldes correspondent aux mouvements.', 'green');
            return EXIT_SUCCESS;
        }
        CLI::error('Incohérences détectées : '.count($ecarts));
        foreach ($ecarts as $ecart) CLI::write(sprintf('Article %s / entrepôt %s : solde %s, mouvements %s', $ecart['article_id'], $ecart['entrepot_id'], $ecart['quantite_physique'], $ecart['total_mouvements']));
        return EXIT_ERROR;
    }
}
