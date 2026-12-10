<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Numerotation;
use InvalidArgumentException;
use RuntimeException;

/**
 * Numérotation annuelle des documents (M3.6).
 *
 * L'incrément est réalisé par un UPSERT atomique PostgreSQL
 * (INSERT ... ON CONFLICT ... DO UPDATE ... RETURNING). Deux transactions
 * concurrentes sur le même type et la même année sont donc sérialisées par
 * PostgreSQL et ne peuvent pas obtenir le même numéro.
 */
class NumberingService extends BaseService
{
    protected Numerotation $config;

    public function __construct(?BaseConnection $db = null)
    {
        parent::__construct($db);
        $this->config = config(Numerotation::class);
    }

    /**
     * Réserve et retourne le prochain numéro, par exemple DA-2026-0001.
     */
    public function prochain(string $typeDocument, ?int $annee = null): string
    {
        $prefixe = $this->config->prefixe($typeDocument);

        if ($prefixe === null) {
            throw new InvalidArgumentException(sprintf(
                'Aucun préfixe de numérotation défini pour le type %s.',
                $typeDocument,
            ));
        }

        $annee = $annee ?? (int) date('Y');

        if ($annee < 2000 || $annee > 9999) {
            throw new InvalidArgumentException('Année de numérotation invalide.');
        }

        $resultat = $this->db->query(
            <<<'SQL'
            INSERT INTO sequences_numerotation (type_document, annee, dernier_numero)
            VALUES (?, ?, 1)
            ON CONFLICT (type_document, annee)
            DO UPDATE SET dernier_numero = sequences_numerotation.dernier_numero + 1
            RETURNING dernier_numero
            SQL,
            [$typeDocument, $annee],
        );

        $ligne = $resultat->getRowArray();

        if ($ligne === null || ! isset($ligne['dernier_numero'])) {
            throw new RuntimeException('Impossible de réserver un numéro de document.');
        }

        return $this->formater($prefixe, $annee, (int) $ligne['dernier_numero']);
    }

    /**
     * Alias explicite pour les services métier.
     */
    public function numero(string $typeDocument, ?int $annee = null): string
    {
        return $this->prochain($typeDocument, $annee);
    }

    public function formater(string $prefixe, int $annee, int $numero): string
    {
        return sprintf(
            '%s-%d-%s',
            strtoupper($prefixe),
            $annee,
            str_pad((string) $numero, max(1, $this->config->nombreChiffres), '0', STR_PAD_LEFT),
        );
    }

    /**
     * Dernier numéro déjà attribué, sans le consommer.
     */
    public function dernierNumero(string $typeDocument, ?int $annee = null): int
    {
        $annee = $annee ?? (int) date('Y');
        $ligne = $this->db->table('sequences_numerotation')
            ->select('dernier_numero')
            ->where('type_document', $typeDocument)
            ->where('annee', $annee)
            ->get()
            ->getRowArray();

        return $ligne === null ? 0 : (int) $ligne['dernier_numero'];
    }
}
