# Authentification, rôles et permissions (M2)

## Choix technique

Le projet utilise une **authentification maison** basée sur le schéma français existant
(`utilisateurs`, `roles`, `permissions`, `utilisateur_roles`, `role_permissions`,
`directions`, `delegations`) plutôt que CodeIgniter Shield.

Shield aurait imposé ses propres tables anglaises (`users`, `auth_identities`,
`auth_groups_users`, etc.) en doublon du schéma déjà créé et de la convention M0.4.
L'équivalent « departments » de la todo correspond à la table `directions`.

## Composants

| Élément                                     | Rôle                                                           |
| --------------------------------------------- | --------------------------------------------------------------- |
| `Config/Auth.php`                           | Politique de mot de passe, durées de session, verrouillage     |
| `Config/Permissions.php`                    | Catalogue des permissions et affectation aux 8 rôles           |
| `Services/AuthService.php`                  | Connexion, déconnexion, session, mot de passe                  |
| `Services/AuthorizationService.php`         | `can()`, `exiger()`, séparation des tâches, délégations |
| `Services/DelegationService.php`            | Création / suppression / consultation des délégations        |
| `Filters/PermissionFilter.php`              | Filtres `auth` et `permission:<code>`                       |
| `Database/Seeds/AuthentificationSeeder.php` | 8 rôles, permissions, compte admin                             |

## Politique appliquée

- Mot de passe : 12 caractères minimum, majuscule, minuscule, chiffre, caractère spécial.
- Session : déconnexion après 2 h d'inactivité, 8 h maximum, régénération de l'ID à la connexion.
- Connexion : 5 tentatives maximum, puis verrouillage 15 minutes.
- Compte désactivé : connexion refusée et session existante invalidée.

## Utilisation des filtres

```php
// Connexion obligatoire
$routes->group('achats', ['filter' => 'auth'], static function ($routes) {
    // ...
});

// Connexion + permission
$routes->group('admin', ['filter' => 'permission:utilisateurs.gerer'], static function ($routes) {
    // ...
});
```

La permission est revérifiée dans les Services avec :

```php
service('authorization')->exiger($utilisateur, 'demande_achat.valider', $document);
```

## Séparation des tâches

`AuthorizationService::peutApprouver()` et `exigerApprobation()` refusent toute
approbation lorsque `cree_par` correspond à l'utilisateur courant.
`peutPayerFacture()` applique la même règle au couple saisie / paiement.

## Délégations

Une délégation active permet à un utilisateur d'agir pour un délégant :

```php
service('authorization')->peutAgirPour($delegataire, $delegantId, $permission, $document);
```

La séparation des tâches est appréciée au nom du délégant.

## Compte de démarrage (développement)

- Courriel : `admin@achat.local`
- Mot de passe : `Admin@Achat2026!`

**À changer dès le premier déploiement.**

## Tests

```bash
php vendor/bin/phpunit -c phpunit.dist.xml --no-coverage
composer db:reset-tests
```

Les tests couvrent : connexion d'un compte actif, refus d'un compte désactivé,
refus d'une route sensible pour un rôle sans droit, accès administrateur,
séparation des tâches et délégations actives/expirées.
