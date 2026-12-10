<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Paramètres d'authentification (M2.2).
 */
class Auth extends BaseConfig
{
    /**
     * Longueur minimale d'un mot de passe.
     */
    public int $longueurMinimale = 12;

    /**
     * Classes de caractères obligatoires.
     */
    public bool $exigerMajuscule = true;
    public bool $exigerMinuscule = true;
    public bool $exigerChiffre   = true;
    public bool $exigerSpecial   = true;

    /**
     * Durée d'inactivité avant déconnexion automatique (secondes).
     * 7200 = 2 heures.
     */
    public int $dureeInactivite = 7200;

    /**
     * Durée maximale d'une session, même active (secondes).
     * 28800 = 8 heures.
     */
    public int $dureeMaximaleSession = 28800;

    /**
     * Nombre de tentatives de connexion avant verrouillage temporaire.
     */
    public int $tentativesMax = 5;

    /**
     * Durée du verrouillage après trop de tentatives (secondes).
     */
    public int $dureeVerrouillage = 900;

    /**
     * Algorithme de hachage des mots de passe.
     */
    public string|int|null $algorithmeHash = PASSWORD_DEFAULT;
}
