<?php

namespace App\Models;

use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Model;
use CodeIgniter\Validation\ValidationInterface;

/**
 * Modèle de base avec audit automatique des créations et modifications (M3.4).
 *
 * Les événements natifs CI4 (afterInsert, beforeUpdate, afterUpdate) sont
 * branchés dans le constructeur. Toute entité sensible peut hériter de cette
 * classe ; les champs sensibles sont retirés avant écriture dans le journal.
 */
abstract class BaseAuditModel extends Model
{
    /**
     * Permet de désactiver l'audit sur un modèle particulier.
     */
    protected bool $auditActif = true;

    /**
     * Nom métier de l'entité. Par défaut : le nom de la table.
     */
    protected string $entiteAudit = '';

    /**
     * Fragments de noms de champs jamais journalisés.
     *
     * @var list<string>
     */
    protected array $champsAuditExclus = [
        'mot_de_passe',
        'password',
        'secret',
        'token',
        'csrf',
    ];

    /**
     * Valeurs avant modification, indexées par identifiant.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $avantAudit = [];

    public function __construct(?ConnectionInterface $db = null, ?ValidationInterface $validation = null)
    {
        parent::__construct($db, $validation);

        if ($this->auditActif) {
            $this->afterInsert[]  = 'auditerCreation';
            $this->beforeUpdate[] = 'memoriserAvantModification';
            $this->afterUpdate[]  = 'auditerModification';
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditerCreation(array $data): array
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;

        if ($id > 0) {
            service('audit')->log(
                'creation',
                $this->nomEntite(),
                $id,
                null,
                $this->nettoyer((array) ($data['data'] ?? [])),
                null,
                null,
            );
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function memoriserAvantModification(array $data): array
    {
        foreach ($this->identifiants($data) as $id) {
            $ancienne = $this->db->table($this->table)
                ->where($this->primaryKey, $id)
                ->get()
                ->getRowArray();

            if ($ancienne !== null) {
                $this->avantAudit[$id] = $ancienne;
            }
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function auditerModification(array $data): array
    {
        $apres = $this->nettoyer((array) ($data['data'] ?? []));

        foreach ($this->identifiants($data) as $id) {
            $avant = $this->avantAudit[$id] ?? null;

            service('audit')->log(
                'modification',
                $this->nomEntite(),
                $id,
                $avant === null ? null : $this->nettoyer($avant),
                $apres,
                null,
                null,
            );

            unset($this->avantAudit[$id]);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<int>
     */
    private function identifiants(array $data): array
    {
        $ids = $data['id'] ?? [];

        if (! is_array($ids)) {
            $ids = [$ids];
        }

        return array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
    }

    private function nomEntite(): string
    {
        return $this->entiteAudit !== '' ? $this->entiteAudit : (string) $this->table;
    }

    /**
     * @param array<string, mixed> $valeurs
     *
     * @return array<string, mixed>
     */
    private function nettoyer(array $valeurs): array
    {
        foreach ($valeurs as $cle => $valeur) {
            $cleMinuscule = mb_strtolower((string) $cle);

            foreach ($this->champsAuditExclus as $fragment) {
                if (str_contains($cleMinuscule, $fragment)) {
                    unset($valeurs[$cle]);

                    continue 2;
                }
            }

            if (is_array($valeur)) {
                $valeurs[$cle] = $this->nettoyer($valeur);
            } elseif (is_object($valeur)) {
                $valeurs[$cle] = $this->nettoyer((array) $valeur);
            }
        }

        return $valeurs;
    }
}
