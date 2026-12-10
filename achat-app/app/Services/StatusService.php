<?php

namespace App\Services;

use App\Exceptions\TransitionInterdite;
use CodeIgniter\Database\BaseConnection;
use Config\Workflows;
use InvalidArgumentException;

/**
 * Vérifie et applique les transitions de statut (M3.3).
 *
 * Règles :
 * - la transition doit figurer dans Config\Workflows ;
 * - certains statuts (retour, rejet, annulation, blocage) exigent un motif ;
 * - chaque transition écrit une ligne dans historique_statuts ;
 * - si la table métier est connue, le statut du document est mis à jour.
 */
class StatusService extends BaseService
{
    protected Workflows $workflows;

    public function __construct(?BaseConnection $db = null)
    {
        parent::__construct($db);
        $this->workflows = config(Workflows::class);
    }

    /**
     * Applique une transition de statut.
     *
     * @param array<string, mixed>|object $document
     *
     * @return int Identifiant de la ligne d'historique créée.
     *
     * @throws TransitionInterdite
     */
    public function transition(
        array|object $document,
        string $nouveauStatut,
        ?string $motif = null,
        ?int $utilisateurId = null,
        ?string $table = null,
    ): int {
        $typeDocument = (string) ($this->valeur($document, 'type_document') ?? '');
        $documentId   = (int) ($this->valeur($document, 'id') ?? 0);
        $ancienStatut = (string) ($this->valeur($document, 'statut') ?? '');
        $motif        = $motif === null ? null : trim($motif);
        $nouveauStatut = strtoupper(trim($nouveauStatut));

        if ($typeDocument === '') {
            throw new InvalidArgumentException('Le document doit préciser son type_document.');
        }

        if (! isset($this->workflows->statuts[$typeDocument])) {
            throw new InvalidArgumentException(sprintf('Type de document inconnu : %s.', $typeDocument));
        }

        if (! in_array($nouveauStatut, $this->workflows->statuts[$typeDocument], true)) {
            throw TransitionInterdite::statutInconnu($typeDocument, $nouveauStatut);
        }

        if (! $this->workflows->peutTransitionner($typeDocument, $ancienStatut, $nouveauStatut)) {
            throw TransitionInterdite::pour($typeDocument, $ancienStatut, $nouveauStatut);
        }

        if ($this->workflows->motifObligatoire($nouveauStatut) && ($motif === null || $motif === '')) {
            throw TransitionInterdite::motifRequis($typeDocument, $nouveauStatut);
        }

        $tableMetier = $table ?? $this->workflows->tableDocument($typeDocument);

        return $this->transaction(function () use (
            $typeDocument,
            $documentId,
            $ancienStatut,
            $nouveauStatut,
            $motif,
            $utilisateurId,
            $tableMetier,
        ): int {
            $this->db->table('historique_statuts')->insert([
                'type_document'  => $typeDocument,
                'document_id'    => $documentId,
                'ancien_statut'  => $ancienStatut !== '' ? $ancienStatut : null,
                'nouveau_statut' => $nouveauStatut,
                'utilisateur_id' => $utilisateurId,
                'motif'          => $motif,
            ]);

            $historiqueId = (int) $this->db->insertID();

            if ($tableMetier !== null && $documentId > 0) {
                $this->db->table($tableMetier)
                    ->where('id', $documentId)
                    ->update([
                        'statut'      => $nouveauStatut,
                        'modifie_le'  => date('Y-m-d H:i:s'),
                    ]);
            }

            service('audit')->log(
                'transition_statut',
                $typeDocument,
                $documentId > 0 ? $documentId : null,
                ['statut' => $ancienStatut !== '' ? $ancienStatut : null],
                ['statut' => $nouveauStatut, 'motif' => $motif],
                $motif,
                $utilisateurId,
            );

            return $historiqueId;
        });
    }

    /**
     * Vérifie une transition sans l'appliquer.
     */
    public function transitionAutorisee(string $typeDocument, string $depuis, string $vers): bool
    {
        return $this->workflows->peutTransitionner($typeDocument, $depuis, $vers);
    }

    /**
     * Statuts accessibles depuis un statut donné.
     *
     * @return list<string>
     */
    public function statutsSuivants(string $typeDocument, string $statut): array
    {
        return $this->workflows->transitions[$typeDocument][$statut] ?? [];
    }

    /**
     * Historique d'un document, du plus ancien au plus récent.
     *
     * @return list<array<string, mixed>>
     */
    public function historique(string $typeDocument, int $documentId): array
    {
        return $this->db->table('historique_statuts h')
            ->select('h.*, u.nom AS utilisateur_nom, u.courriel AS utilisateur_courriel')
            ->join('utilisateurs u', 'u.id = h.utilisateur_id', 'left')
            ->where('h.type_document', $typeDocument)
            ->where('h.document_id', $documentId)
            ->orderBy('h.cree_le', 'ASC')
            ->orderBy('h.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed>|object $document
     */
    private function valeur(array|object $document, string $cle): mixed
    {
        if (is_array($document)) {
            return $document[$cle] ?? null;
        }

        return $document->{$cle} ?? null;
    }
}
