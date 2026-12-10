# Transverse : audit, historique, numérotation, paramètres (M3)

## Correspondance des tables

La todo utilise parfois des noms anglais ; le projet applique la convention
française (M0.4) :

| Todo | Table réelle |
| --- | --- |
| `audit_logs` | `journal_audit` |
| `status_history` | `historique_statuts` |
| `approvals` | `approbations` |
| `attachments` | `pieces_jointes` |
| `number_sequences` | `sequences_numerotation` |
| `settings` | `parametres` |

La migration `2026-12-10-000008_AddTransverseM3.php` complète ces tables :

- `journal_audit.motif` ;
- métadonnées de pièces jointes (`nom_original`, `type_mime`, `taille_octets`) ;
- index de consultation ;
- triggers PostgreSQL rendant `journal_audit` et `historique_statuts`
  strictement append-only (aucun `UPDATE`, aucun `DELETE`).

## Services

| Service | Rôle |
| --- | --- |
| `AuditService::log()` | Écrit une ligne d'audit avec utilisateur, IP, horodatage, avant/après et motif. Les champs sensibles (`mot_de_passe`, `token`, `secret`…) sont retirés. |
| `StatusService::transition()` | Vérifie `Config\Workflows`, exige un motif sur les retours/rejets/annulations, écrit l'historique, met à jour le statut du document et journalise l'action. |
| `NumberingService::prochain()` | Réserve un numéro annuel (`DA-2026-0001`) par un UPSERT atomique PostgreSQL. |
| `SettingsService` | Lecture avec cache, validation de type/bornes, modification tracée. |
| `PiecesJointesService` | Upload contrôlé et stockage hors dossier public. |

### Transitions

```php
service('status')->transition(
    ['id' => 12, 'type_document' => 'demande_achat', 'statut' => 'BROUILLON'],
    'SOUMIS',
);
```

Une transition absente de `Config\Workflows` lève `TransitionInterdite`
(réponse HTTP 409). Les statuts `BROUILLON`, `REJETEE`, `ANNULEE`, `ANNULE`,
`REFUSE`, `BLOQUEE` et `ECARTEE` exigent un motif.

### Numérotation

```php
service('numbering')->prochain('demande_achat');      // DA-2026-0001
service('numbering')->prochain('bon_commande');       // BC-2026-0001
service('numbering')->prochain('facture_fournisseur'); // FA-2026-0001
```

L'incrément est réalisé par :

```sql
INSERT INTO sequences_numerotation (...) VALUES (...)
ON CONFLICT (type_document, annee)
DO UPDATE SET dernier_numero = sequences_numerotation.dernier_numero + 1
RETURNING dernier_numero
```

PostgreSQL sérialise les écritures concurrentes sur la même ligne : deux
demandes simultanées ne peuvent pas obtenir le même numéro.

### Paramètres

```php
service('settings')->entier('seuil_approbation_achat_1_ht_ar');
service('settings')->decimal('tolerance_prix_facture_pct_max');
service('settings')->booleen('quarantaine_active');
service('settings')->liste('tva_taux_autorises_pct');

service('settings')->definir('tolerance_surlivraison_pct', '0');
```

Le catalogue, les types et les bornes sont dans `Config/Parametres.php`.
Les valeurs par défaut sont semées par `ParametresSeeder`.

### Pièces jointes

```php
service('piecesJointes')->enregistrer($uploadedFile, 'demande_achat', 12);
service('piecesJointes')->lister('demande_achat', 12);
service('piecesJointes')->cheminAbsolu($pieceJointeId);
```

Contrôles : fichier réellement téléversé, extension autorisée, type MIME
détecté côté serveur, taille maximale (10 Mo), nom aléatoire, stockage dans
`writable/uploads/pieces_jointes/` — jamais dans `public/`.

## Audit automatique des modèles

`App\Models\BaseAuditModel` branche les événements CI4 `afterInsert`,
`beforeUpdate` et `afterUpdate`. Les modèles sensibles en héritent :

```php
class UtilisateurModel extends BaseAuditModel
{
    protected string $entiteAudit = 'utilisateurs';
}
```

Les créations et modifications sont journalisées, y compris les changements
de rôles (`roles.modification`). Les champs de mot de passe sont exclus.

## Vues

- `components/historique_document.php` : historique d'un document.
- `components/documents_lies.php` : documents liés.
- `admin/parametres/index.php` : écran de paramétrage.
- `admin/audit/index.php` : journal d'audit avec filtres (utilisateur, entité,
  action, période, recherche) et pagination.

Utilisation d'un composant :

```php
<?= view('components/historique_document', [
    'historique' => service('status')->historique('demande_achat', $id),
]) ?>
```

## Droits

| Écran | Permission |
| --- | --- |
| `admin/parametres` | `parametres.gerer` |
| `admin/audit` | `audit.consulter` |

L'administrateur possède ces deux droits ; le DG possède `audit.consulter`.

## Tests

`tests/feature/TransverseTest.php` couvre :

- transition autorisée et écriture de l'historique ;
- transition interdite refusée sans historique ;
- motif obligatoire sur un retour à `BROUILLON` ;
- masquage des données sensibles et immuabilité du journal ;
- audit automatique d'une création via événement de modèle ;
- numérotation formatée et remise à zéro annuelle ;
- **concurrence réelle** : 4 processus séparés réservent 15 numéros chacun,
  aucun doublon ;
- lecture/modification tracée des paramètres ;
- refus d'un paramètre hors bornes.

```bash
php vendor/bin/phpunit -c phpunit.dist.xml --no-coverage
composer db:reset-tests
```
