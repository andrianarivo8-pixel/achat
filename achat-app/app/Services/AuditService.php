<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use InvalidArgumentException;
use Throwable;

/**
 * Journal d'audit applicatif (M3.2).
 *
 * Le journal est append-only : la migration M3.5 installe un trigger
 * PostgreSQL qui refuse tout UPDATE ou DELETE sur journal_audit.
 */
class AuditService extends BaseService
{
    /**
     * Enregistre une action dans le journal d'audit.
     *
     * @param array<string, mixed>|null $avant
     * @param array<string, mixed>|null $apres
     *
     * @return int|null Identifiant de la ligne d'audit.
     */
    public function log(
        string $action,
        string $entite,
        ?int $entiteId = null,
        ?array $avant = null,
        ?array $apres = null,
        ?string $motif = null,
        ?int $utilisateurId = null,
    ): ?int {
        $action = trim($action);
        $entite = trim($entite);

        if ($action === '' || $entite === '') {
            throw new InvalidArgumentException('L\'action et l\'entité sont obligatoires pour un audit.');
        }

        $donnees = [
            'utilisateur_id' => $utilisateurId ?? $this->utilisateurId(),
            'action'         => $action,
            'entite'         => $entite,
            'entite_id'      => $entiteId,
            'valeur_avant'   => $this->json($avant),
            'valeur_apres'   => $this->json($apres),
            'adresse_ip'     => $this->adresseIp(),
            'motif'          => $motif,
        ];

        $ok = $this->db->table('journal_audit')->insert($donnees);

        if (! $ok) {
            throw new \RuntimeException('Impossible d\'écrire dans le journal d\'audit.');
        }

        return $this->db->insertID() ? (int) $this->db->insertID() : null;
    }

    /**
     * Alias lisible pour les appelants métier.
     *
     * @param array<string, mixed>|null $avant
     * @param array<string, mixed>|null $apres
     */
    public function journaliser(
        string $action,
        string $entite,
        ?int $entiteId = null,
        ?array $avant = null,
        ?array $apres = null,
        ?string $motif = null,
        ?int $utilisateurId = null,
    ): ?int {
        return $this->log($action, $entite, $entiteId, $avant, $apres, $motif, $utilisateurId);
    }

    /**
     * Identifiant de l'utilisateur connecté, ou null en CLI / tâche système.
     */
    public function utilisateurId(): ?int
    {
        try {
            $utilisateur = service('auth')->utilisateur();

            return $utilisateur === null ? null : (int) $utilisateur['id'];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Adresse IP du client, si un contexte HTTP existe.
     */
    public function adresseIp(): ?string
    {
        try {
            $ip = service('request')->getIPAddress();

            return is_string($ip) && $ip !== '' ? mb_substr($ip, 0, 45) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Recherche paginée pour l'écran d'administration (M3.10).
     *
     * Filtres reconnus : utilisateur_id, entite, action, date_debut,
     * date_fin, q, page, par_page.
     *
     * @param array<string, mixed> $filtres
     *
     * @return array{lignes: list<array<string, mixed>>, total: int, page: int, par_page: int, pages: int}
     */
    public function rechercher(array $filtres = [], int $parPage = 30): array
    {
        $parPage = max(1, min(200, $parPage));
        $page    = max(1, (int) ($filtres['page'] ?? 1));

        $builder = $this->db->table('journal_audit j')
            ->select('j.*, u.nom AS utilisateur_nom, u.courriel AS utilisateur_courriel')
            ->join('utilisateurs u', 'u.id = j.utilisateur_id', 'left');

        $this->appliquerFiltres($builder, $filtres);

        $total = (int) $builder->countAllResults(false);

        $lignes = $builder
            ->orderBy('j.cree_le', 'DESC')
            ->orderBy('j.id', 'DESC')
            ->limit($parPage, ($page - 1) * $parPage)
            ->get()
            ->getResultArray();

        return [
            'lignes'   => $lignes,
            'total'    => $total,
            'page'     => $page,
            'par_page' => $parPage,
            'pages'    => max(1, (int) ceil($total / $parPage)),
        ];
    }

    /**
     * @return list<string>
     */
    public function entites(): array
    {
        return array_column(
            $this->db->table('journal_audit')->select('entite')->distinct()->orderBy('entite')->get()->getResultArray(),
            'entite',
        );
    }

    /**
     * @return list<string>
     */
    public function actions(): array
    {
        return array_column(
            $this->db->table('journal_audit')->select('action')->distinct()->orderBy('action')->get()->getResultArray(),
            'action',
        );
    }

    /**
     * @param array<string, mixed> $filtres
     */
    private function appliquerFiltres(BaseBuilder $builder, array $filtres): void
    {
        if (! empty($filtres['utilisateur_id'])) {
            $builder->where('j.utilisateur_id', (int) $filtres['utilisateur_id']);
        }

        if (! empty($filtres['entite'])) {
            $builder->where('j.entite', (string) $filtres['entite']);
        }

        if (! empty($filtres['action'])) {
            $builder->where('j.action', (string) $filtres['action']);
        }

        if (! empty($filtres['date_debut'])) {
            $builder->where('j.cree_le >=', (string) $filtres['date_debut'] . ' 00:00:00');
        }

        if (! empty($filtres['date_fin'])) {
            $builder->where('j.cree_le <=', (string) $filtres['date_fin'] . ' 23:59:59');
        }

        if (! empty($filtres['q'])) {
            $recherche = '%' . trim((string) $filtres['q']) . '%';
            $builder->groupStart()
                ->like('j.entite', $recherche)
                ->orLike('j.action', $recherche)
                ->orLike('j.motif', $recherche)
                ->orLike('u.nom', $recherche)
                ->orLike('u.courriel', $recherche)
                ->groupEnd();
        }
    }

    /**
     * Supprime les données sensibles avant persistance.
     *
     * @param array<string, mixed>|null $valeurs
     */
    private function json(?array $valeurs): ?string
    {
        if ($valeurs === null) {
            return null;
        }

        $json = json_encode(
            $this->nettoyer($valeurs),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );

        return $json === false ? null : $json;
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

            foreach (['mot_de_passe', 'password', 'secret', 'token', 'csrf'] as $interdit) {
                if (str_contains($cleMinuscule, $interdit)) {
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
