## Creation de DB simple de demarache
* [papeterie-niveau-1-enonce](./DB-context/papeterie-niveau-1-enonce.pdf)
* [papeterie-niveau-2-enonce](./DB-context/papeterie-niveau-2-enonce.pdf)
> creation de structure de base de donnee

```bash
# linux
psql -U postgres -d papeterie_hanta -f 01_structure.sql
psql -U postgres -d papeterie_hanta -f 02_donnees_test.sql

# windows
chcp 65001
psql -U postgres -d papeterie_hanta -f 01_structure.sql
psql -U postgres -d papeterie_hanta -f 02_donnees_test.sql
```