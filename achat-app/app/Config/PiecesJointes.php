<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Sécurité des pièces jointes (M3.8).
 *
 * Les fichiers sont stockés dans writable/uploads, donc hors du dossier
 * public : ils ne sont jamais servis directement par le serveur web.
 */
class PiecesJointes extends BaseConfig
{
    /**
     * Taille maximale d'un fichier (10 Mo).
     */
    public int $tailleMaxOctets = 10_485_760;

    /**
     * Extensions autorisées (comparaison en minuscules).
     *
     * @var list<string>
     */
    public array $extensionsAutorisees = [
        'pdf', 'png', 'jpg', 'jpeg', 'webp',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
    ];

    /**
     * Types MIME autorisés, vérifiés côté serveur avec finfo.
     *
     * @var list<string>
     */
    public array $typesMimeAutorises = [
        'application/pdf',
        'image/png',
        'image/jpeg',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'application/csv',
        'application/octet-stream',
    ];

    /**
     * Dossier de stockage, hors dossier public.
     */
    public string $dossierStockage = WRITEPATH . 'uploads/pieces_jointes';

    /**
     * Taille maximale exprimée en Mo, pour l'affichage.
     */
    public function tailleMaxMo(): float
    {
        return round($this->tailleMaxOctets / 1_048_576, 1);
    }
}
