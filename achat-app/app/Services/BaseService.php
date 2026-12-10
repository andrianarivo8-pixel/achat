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
