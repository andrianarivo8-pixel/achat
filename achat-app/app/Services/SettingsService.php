<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Parametres as ParametresConfig;
use InvalidArgumentException;

/**
 * Lecture et écriture des paramètres applicatifs (M3.7).
 *
 * - lecture avec cache (désactivé en environnement de test pour éviter les
 *   valeurs périmées entre deux jeux de données) ;
 * - validation du type et des bornes depuis Config\Parametres ;
 * - toute modification est tracée dans le journal d'audit.
 */
class SettingsService extends BaseService
{
    protected const CLE_CACHE = 'parametres.tous.v1';

    protected ParametresConfig $config;
    protected bool $cacheActif;

    public function __construct(?BaseConnection $db = null)
    {
        parent::__construct($db);
        $this->config     = config(ParametresConfig::class);
        $this->cacheActif = ! defined('ENVIRONMENT') || ENVIRONMENT !== 'testing';
    }

    public function get(string $cle, mixed $defaut = null): mixed
    {
        $valeurs = $this->tous();

        return array_key_exists($cle, $valeurs) ? $valeurs[$cle] : $defaut;
    }

    /**
     * Tous les paramètres connus, complétés par leurs valeurs par défaut.
     *
     * @return array<string, string>
     */
    public function tous(): array
    {
        if ($this->cacheActif) {
            $enCache = cache(self::CLE_CACHE);

            if (is_array($enCache)) {
                return $enCache;
            }
        }

        $valeurs = [];

        foreach ($this->config->parametres() as $cle => $definition) {
            $valeurs[$cle] = (string) ($definition['defaut'] ?? '');
        }

        foreach ($this->db->table('parametres')->get()->getResultArray() as $ligne) {
            $valeurs[(string) $ligne['cle']] = (string) ($ligne['valeur'] ?? '');
        }

        if ($this->cacheActif) {
            cache()->save(self::CLE_CACHE, $valeurs, 300);
        }

        return $valeurs;
    }

    public function entier(string $cle, int $defaut = 0): int
    {
        return (int) $this->get($cle, $defaut);
    }

    public function decimal(string $cle, float $defaut = 0.0): float
    {
        return (float) $this->get($cle, $defaut);
    }

    public function booleen(string $cle, bool $defaut = false): bool
    {
        $valeur = $this->get($cle, $defaut ? 'true' : 'false');

        return in_array(mb_strtolower((string) $valeur), ['1', 'true', 'oui', 'on', 'yes'], true);
    }

    /**
     * @return list<string>
     */
    public function liste(string $cle): array
    {
        $valeur = trim((string) $this->get($cle, ''));

        if ($valeur === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $valeur)), static fn ($v) => $v !== ''));
    }

    /**
     * Modifie un paramètre et trace l'opération.
     *
     * @throws InvalidArgumentException
     */
    public function definir(string $cle, mixed $valeur, ?int $utilisateurId = null): void
    {
        $erreurs = $this->definirPlusieurs([$cle => $valeur], $utilisateurId);

        if ($erreurs !== []) {
            throw new InvalidArgumentException(implode(' ', $erreurs));
        }
    }

    /**
     * Modifie plusieurs paramètres dans une seule transaction.
     *
     * @param array<string, mixed> $valeurs
     *
     * @return array<string, string> Erreurs par clé (vide si succès).
     */
    public function definirPlusieurs(array $valeurs, ?int $utilisateurId = null): array
    {
        $normalisees = [];
        $erreurs     = [];

        foreach ($valeurs as $cle => $valeur) {
            try {
                $normalisees[$cle] = $this->normaliser((string) $cle, $valeur);
            } catch (InvalidArgumentException $exception) {
                $erreurs[(string) $cle] = $exception->getMessage();
            }
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $this->transaction(function () use ($normalisees, $utilisateurId): void {
            foreach ($normalisees as $cle => $valeur) {
                $this->appliquer($cle, $valeur, $utilisateurId);
            }
        });

        $this->viderCache();

        return [];
    }

    private function appliquer(string $cle, string $valeur, ?int $utilisateurId): void
    {
        $ancienne = $this->db->table('parametres')->where('cle', $cle)->get()->getRowArray();
        $avant    = $ancienne === null ? null : [(string) $ancienne['cle'] => (string) $ancienne['valeur']];

        if ($ancienne !== null && (string) $ancienne['valeur'] === $valeur) {
            return;
        }

        $this->db->query(
            <<<'SQL'
            INSERT INTO parametres (cle, valeur, cree_le)
            VALUES (?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT (cle) DO UPDATE
            SET valeur = EXCLUDED.valeur, modifie_le = CURRENT_TIMESTAMP
            SQL,
            [$cle, $valeur],
        );

        service('audit')->log(
            'parametre.modification',
            'parametres',
            null,
            $avant,
            [$cle => $valeur],
            null,
            $utilisateurId,
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    private function normaliser(string $cle, mixed $valeur): string
    {
        if (trim($cle) === '') {
            throw new InvalidArgumentException('La clé du paramètre est obligatoire.');
        }

        $definition = $this->config->definition($cle);
        $brute      = is_bool($valeur) ? ($valeur ? 'true' : 'false') : trim((string) $valeur);
        $type       = $definition['type'] ?? 'texte';

        switch ($type) {
            case 'entier':
                $entier = filter_var($brute, FILTER_VALIDATE_INT);

                if ($entier === false) {
                    throw new InvalidArgumentException(sprintf('Le paramètre %s doit être un entier.', $cle));
                }

                $this->verifierBornes($cle, (float) $entier, $definition);

                return (string) $entier;

            case 'decimal':
                if ($brute === '' || ! is_numeric(str_replace(',', '.', $brute))) {
                    throw new InvalidArgumentException(sprintf('Le paramètre %s doit être un nombre.', $cle));
                }

                $decimal = (float) str_replace(',', '.', $brute);
                $this->verifierBornes($cle, $decimal, $definition);

                return (string) $decimal;

            case 'booleen':
                return in_array(mb_strtolower($brute), ['1', 'true', 'oui', 'on', 'yes'], true)
                    ? 'true'
                    : 'false';

            case 'liste':
                $elements = array_values(array_filter(
                    array_map('trim', explode(',', $brute)),
                    static fn (string $element): bool => $element !== '',
                ));

                return implode(',', $elements);

            default:
                return $brute;
        }
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function verifierBornes(string $cle, float $valeur, array $definition): void
    {
        if (isset($definition['min']) && $valeur < (float) $definition['min']) {
            throw new InvalidArgumentException(sprintf(
                'Le paramètre %s doit être supérieur ou égal à %s.',
                $cle,
                $definition['min'],
            ));
        }

        if (isset($definition['max']) && $valeur > (float) $definition['max']) {
            throw new InvalidArgumentException(sprintf(
                'Le paramètre %s doit être inférieur ou égal à %s.',
                $cle,
                $definition['max'],
            ));
        }
    }

    private function viderCache(): void
    {
        if ($this->cacheActif) {
            cache()->delete(self::CLE_CACHE);
        }
    }
}
