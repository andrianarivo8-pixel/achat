<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\PiecesJointes as PiecesJointesConfig;
use InvalidArgumentException;
use RuntimeException;

/**
 * Gestion sécurisée des pièces jointes (M3.8).
 *
 * Contrôles appliqués :
 * - upload réellement reçu et sans erreur PHP ;
 * - extension autorisée ;
 * - type MIME détecté côté serveur ;
 * - taille maximale ;
 * - nom de fichier généré aléatoirement (aucun nom fourni par le client) ;
 * - stockage dans writable/, hors du dossier public.
 */
class PiecesJointesService extends BaseService
{
    protected PiecesJointesConfig $config;

    public function __construct(?BaseConnection $db = null)
    {
        parent::__construct($db);
        $this->config = config(PiecesJointesConfig::class);
    }

    /**
     * Enregistre un fichier et le rattache à un document.
     *
     * @return array<string, mixed> Ligne créée.
     */
    public function enregistrer(
        UploadedFile $fichier,
        string $typeDocument,
        int $documentId,
        ?int $utilisateurId = null,
    ): array {
        $typeDocument = $this->typeDocumentValide($typeDocument);

        if ($documentId <= 0) {
            throw new InvalidArgumentException('Le document cible est obligatoire.');
        }

        $this->valider($fichier);

        $extension = mb_strtolower($fichier->getClientExtension());
        $mime      = (string) $fichier->getMimeType();
        $taille    = (int) $fichier->getSize();
        $nomGenere = bin2hex(random_bytes(20)) . '.' . $extension;
        $relatif   = $typeDocument . '/' . $documentId . '/' . $nomGenere;
        $dossier   = $this->dossier($typeDocument, $documentId);
        $original  = $this->nomOriginal($fichier->getClientName());

        if (! is_dir($dossier) && ! mkdir($dossier, 0750, true) && ! is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier de stockage des pièces jointes.');
        }

        if (! $fichier->move($dossier, $nomGenere)) {
            throw new RuntimeException('Impossible de déplacer le fichier téléversé.');
        }

        $ligne = [
            'type_document' => $typeDocument,
            'document_id'   => $documentId,
            'nom_fichier'   => $original,
            'nom_original'  => $original,
            'chemin'        => $relatif,
            'type_mime'     => $mime,
            'taille_octets' => $taille,
            'ajoutee_par'   => $utilisateurId,
            'cree_le'       => date('Y-m-d H:i:s'),
            'cree_par'      => $utilisateurId,
        ];

        $this->db->table('pieces_jointes')->insert($ligne);
        $id = (int) $this->db->insertID();

        service('audit')->log(
            'piece_jointe.ajout',
            $typeDocument,
            $documentId,
            null,
            [
                'piece_jointe_id' => $id,
                'nom_fichier'     => $original,
                'taille_octets'   => $ligne['taille_octets'],
                'type_mime'       => $ligne['type_mime'],
            ],
            null,
            $utilisateurId,
        );

        $ligne['id'] = $id;

        return $ligne;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(string $typeDocument, int $documentId): array
    {
        return $this->db->table('pieces_jointes')
            ->where('type_document', $typeDocument)
            ->where('document_id', $documentId)
            ->orderBy('cree_le', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * Retourne le chemin absolu sûr d'une pièce jointe.
     */
    public function cheminAbsolu(int $pieceJointeId): ?string
    {
        $piece = $this->db->table('pieces_jointes')->where('id', $pieceJointeId)->get()->getRowArray();

        if ($piece === null) {
            return null;
        }

        $base    = realpath($this->config->dossierStockage);
        $candidat = $base === false
            ? null
            : realpath($base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $piece['chemin']));

        if ($base === false || $candidat === false || ! str_starts_with($candidat, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $candidat;
    }

    public function supprimer(int $pieceJointeId, ?int $utilisateurId = null): bool
    {
        $piece = $this->db->table('pieces_jointes')->where('id', $pieceJointeId)->get()->getRowArray();

        if ($piece === null) {
            return false;
        }

        $chemin = $this->cheminAbsolu($pieceJointeId);

        if ($chemin !== null && is_file($chemin)) {
            unlink($chemin);
        }

        $this->db->table('pieces_jointes')->where('id', $pieceJointeId)->delete();

        service('audit')->log(
            'piece_jointe.suppression',
            (string) $piece['type_document'],
            (int) $piece['document_id'],
            [
                'piece_jointe_id' => $pieceJointeId,
                'nom_fichier'     => $piece['nom_fichier'],
                'chemin'          => $piece['chemin'],
            ],
            null,
            null,
            $utilisateurId,
        );

        return true;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function valider(UploadedFile $fichier): void
    {
        if (! $fichier->isValid() || $fichier->hasMoved()) {
            throw new InvalidArgumentException('Le fichier téléversé est invalide.');
        }

        if ($fichier->getSize() > $this->config->tailleMaxOctets) {
            throw new InvalidArgumentException(sprintf(
                'Le fichier dépasse la taille maximale de %s Mo.',
                $this->config->tailleMaxMo(),
            ));
        }

        $extension = mb_strtolower($fichier->getClientExtension());

        if ($extension === '' || ! in_array($extension, $this->config->extensionsAutorisees, true)) {
            throw new InvalidArgumentException('Extension de fichier non autorisée.');
        }

        $mime = mb_strtolower((string) $fichier->getMimeType());

        if ($mime === '' || ! in_array($mime, $this->config->typesMimeAutorises, true)) {
            throw new InvalidArgumentException('Type de fichier non autorisé.');
        }
    }

    private function typeDocumentValide(string $typeDocument): string
    {
        $typeDocument = mb_strtolower(trim($typeDocument));

        if (! preg_match('/^[a-z0-9_]{1,40}$/', $typeDocument)) {
            throw new InvalidArgumentException('Type de document invalide pour la pièce jointe.');
        }

        return $typeDocument;
    }

    private function dossier(string $typeDocument, int $documentId): string
    {
        return $this->config->dossierStockage . DIRECTORY_SEPARATOR . $typeDocument . DIRECTORY_SEPARATOR . $documentId;
    }

    private function nomOriginal(string $nom): string
    {
        $nom = str_replace(["\0", '/', '\\'], '', trim($nom));

        return $nom === '' ? 'fichier' : mb_substr($nom, 0, 255);
    }
}
