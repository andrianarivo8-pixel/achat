<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Base commune aux services métier. */
abstract class BaseService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Interprète les booléens renvoyés par PostgreSQL ('t'/'f') ainsi que
     * les valeurs usuelles (1/0, true/false). `(bool) 'f'` vaudrait `true`,
     * d'où ce normaliseur.
     */
    protected function versBool(mixed $valeur): bool
    {
        return in_array($valeur, [true, 1, '1', 't', 'true'], true);
    }

    /**
     * Exécute une opération métier dans une transaction.
     * Toute exception annule la transaction et est relancée telle quelle.
     *
     * @template TResult
     * @param callable(): TResult $callback
     * @return TResult
     */
    protected function transaction(callable $callback): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction.');
        }

        try {
            $result = $callback();

            if (! $this->db->transStatus()) {
                throw new RuntimeException('La transaction a échoué.');
            }

            if (! $this->db->transCommit()) {
                throw new RuntimeException('Impossible de valider la transaction.');
            }

            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }
}
