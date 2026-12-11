# Sauvegarde PostgreSQL — M22

À exécuter avec un compte PostgreSQL autorisé, dans un emplacement protégé :

```bash
pg_dump --format=custom --file=/chemin/protege/achat_$(date +%F).dump achat_test
```

Tester régulièrement la restauration sur une base distincte :

```bash
createdb achat_restore_test
pg_restore --dbname=achat_restore_test /chemin/protege/achat_2026-12-11.dump
```

Après restauration, vérifier la connexion, le nombre de tables, les rôles et un flux de consultation. La sauvegarde doit être quotidienne, conservée selon la politique de l’organisation et inaccessible depuis le serveur web.
