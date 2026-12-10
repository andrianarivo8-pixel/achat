<?php

namespace App\Services;

use App\Models\UtilisateurModel;
use CodeIgniter\Session\Session;
use Config\Auth as AuthConfig;

/**
 * Authentification maison (M2.2).
 *
 * Le schéma projet utilise déjà des tables françaises (utilisateurs, roles,
 * permissions). AuthService s'appuie dessus sans ajouter les tables Shield.
 */
class AuthService
{
    public const SESSION_ID        = 'auth_utilisateur_id';
    public const SESSION_ACTIVITE  = 'auth_derniere_activite';
    public const SESSION_DEBUT     = 'auth_debut_session';
    public const SESSION_DELEGANT  = 'auth_delegant_id';

    protected AuthConfig $config;
    protected UtilisateurModel $utilisateurs;
    protected Session $session;

    protected ?array $utilisateurCourant = null;
    protected bool $utilisateurCharge = false;
    protected ?int $idCache = null;

    public function __construct(?AuthConfig $config = null)
    {
        $this->config       = $config ?? config('Auth');
        $this->utilisateurs = new UtilisateurModel();
        $this->session      = service('session');
    }

    public function config(): AuthConfig
    {
        return $this->config;
    }

    /**
     * Utilisateur connecté (avec rôles et permissions) ou null.
     */
    public function utilisateur(bool $rafraichir = false): ?array
    {
        $id = (int) ($this->session->get(self::SESSION_ID) ?? 0);

        if ($this->utilisateurCharge && ! $rafraichir && $this->idCache === $id) {
            return $this->utilisateurCourant;
        }

        $this->idCache            = $id;
        $this->utilisateurCharge  = true;
        $this->utilisateurCourant = null;

        if ($id <= 0) {
            return null;
        }

        $maintenant = time();
        $activite   = (int) ($this->session->get(self::SESSION_ACTIVITE) ?? 0);
        $debut      = (int) ($this->session->get(self::SESSION_DEBUT) ?? 0);

        // Initialise les bornes pour les sessions créées hors formulaire
        // (tests, connexion programmatique).
        if ($activite === 0) {
            $activite = $maintenant;
            $this->session->set(self::SESSION_ACTIVITE, $activite);
        }

        if ($debut === 0) {
            $debut = $maintenant;
            $this->session->set(self::SESSION_DEBUT, $debut);
        }

        if ($maintenant - $activite > $this->config->dureeInactivite
            || $maintenant - $debut > $this->config->dureeMaximaleSession) {
            $this->deconnecter();

            return null;
        }

        $utilisateur = $this->utilisateurs->avecRelations($id);

        if ($utilisateur === null || ! $utilisateur['actif']) {
            $this->deconnecter();

            return null;
        }

        $this->session->set(self::SESSION_ACTIVITE, $maintenant);
        $this->utilisateurCourant = $utilisateur;

        return $utilisateur;
    }

    public function estConnecte(): bool
    {
        return $this->utilisateur() !== null;
    }

    /**
     * Tente une connexion.
     *
     * @return array{succes: bool, message: string}
     */
    public function tenterConnexion(string $courriel, string $motDePasse): array
    {
        $courriel = trim($courriel);
        $generique = 'Courriel ou mot de passe incorrect.';

        if ($courriel === '' || $motDePasse === '') {
            return ['succes' => false, 'message' => $generique];
        }

        $utilisateur = $this->utilisateurs->parCourriel($courriel);

        if ($utilisateur === null) {
            return ['succes' => false, 'message' => $generique];
        }

        $maintenant = time();

        if (! empty($utilisateur['verrouille_jusqua'])) {
            $verrou = strtotime((string) $utilisateur['verrouille_jusqua']);

            if ($verrou !== false && $verrou > $maintenant) {
                $minutes = max(1, (int) ceil(($verrou - $maintenant) / 60));

                return [
                    'succes'  => false,
                    'message' => sprintf('Trop de tentatives. Réessayez dans %d minute(s).', $minutes),
                ];
            }

            $this->utilisateurs->reinitialiserEchecs((int) $utilisateur['id']);
            $utilisateur['tentatives_echec'] = 0;
        }

        if (! $utilisateur['actif']) {
            return ['succes' => false, 'message' => $generique];
        }

        if (! password_verify($motDePasse, (string) $utilisateur['mot_de_passe_hash'])) {
            $this->enregistrerEchec($utilisateur);

            return ['succes' => false, 'message' => $generique];
        }

        // Ré-hachage si l'algorithme par défaut a évolué.
        if (password_needs_rehash((string) $utilisateur['mot_de_passe_hash'], $this->config->algorithmeHash)) {
            $this->utilisateurs->update((int) $utilisateur['id'], [
                'mot_de_passe_hash' => password_hash($motDePasse, $this->config->algorithmeHash),
            ]);
        }

        $this->utilisateurs->marquerConnexion((int) $utilisateur['id']);
        $this->connecter((int) $utilisateur['id']);

        return ['succes' => true, 'message' => 'Connexion réussie.'];
    }

    protected function enregistrerEchec(array $utilisateur): void
    {
        $tentatives = (int) $utilisateur['tentatives_echec'] + 1;
        $verrou     = null;

        if ($tentatives >= $this->config->tentativesMax) {
            $verrou = date('Y-m-d H:i:s', time() + $this->config->dureeVerrouillage);
        }

        $this->utilisateurs->enregistrerEchec((int) $utilisateur['id'], $tentatives, $verrou);
    }

    public function connecter(int $utilisateurId): void
    {
        $this->session->regenerate(true);
        $this->session->set(self::SESSION_ID, $utilisateurId);
        $this->session->set(self::SESSION_ACTIVITE, time());
        $this->session->set(self::SESSION_DEBUT, time());
        $this->session->remove(self::SESSION_DELEGANT);

        $this->utilisateurCharge  = false;
        $this->utilisateurCourant = null;
        $this->idCache            = null;
    }

    public function deconnecter(): void
    {
        $this->session->remove([
            self::SESSION_ID,
            self::SESSION_ACTIVITE,
            self::SESSION_DEBUT,
            self::SESSION_DELEGANT,
        ]);
        $this->session->regenerate(true);

        $this->utilisateurCharge  = false;
        $this->utilisateurCourant = null;
        $this->idCache            = null;
    }

    /**
     * Vérifie la politique de mot de passe.
     *
     * @return list<string>
     */
    public function verifierPolitique(string $motDePasse): array
    {
        $erreurs = [];

        if (mb_strlen($motDePasse) < $this->config->longueurMinimale) {
            $erreurs[] = sprintf('Le mot de passe doit contenir au moins %d caractères.', $this->config->longueurMinimale);
        }

        if ($this->config->exigerMajuscule && ! preg_match('/[A-Z]/', $motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir une majuscule.';
        }

        if ($this->config->exigerMinuscule && ! preg_match('/[a-z]/', $motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir une minuscule.';
        }

        if ($this->config->exigerChiffre && ! preg_match('/\d/', $motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir un chiffre.';
        }

        if ($this->config->exigerSpecial && ! preg_match('/[^A-Za-z0-9]/', $motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir un caractère spécial.';
        }

        return $erreurs;
    }

    public function hacher(string $motDePasse): string
    {
        return password_hash($motDePasse, $this->config->algorithmeHash);
    }

    /**
     * Change le mot de passe de l'utilisateur connecté.
     *
     * @return list<string> Liste d'erreurs (vide si succès).
     */
    public function changerMotDePasse(int $utilisateurId, string $actuel, string $nouveau, string $confirmation): array
    {
        $utilisateur = $this->utilisateurs->find($utilisateurId);

        if ($utilisateur === null) {
            return ['Utilisateur introuvable.'];
        }

        if (! password_verify($actuel, (string) $utilisateur['mot_de_passe_hash'])) {
            return ['Le mot de passe actuel est incorrect.'];
        }

        if ($nouveau !== $confirmation) {
            return ['Les deux nouveaux mots de passe ne correspondent pas.'];
        }

        if ($nouveau === $actuel) {
            return ['Le nouveau mot de passe doit être différent de l\'ancien.'];
        }

        $erreurs = $this->verifierPolitique($nouveau);

        if ($erreurs !== []) {
            return $erreurs;
        }

        $this->utilisateurs->update($utilisateurId, [
            'mot_de_passe_hash'       => $this->hacher($nouveau),
            'mot_de_passe_modifie_le' => date('Y-m-d H:i:s'),
            'tentatives_echec'        => 0,
            'verrouille_jusqua'       => null,
            'modifie_le'              => date('Y-m-d H:i:s'),
        ]);

        return [];
    }
}
