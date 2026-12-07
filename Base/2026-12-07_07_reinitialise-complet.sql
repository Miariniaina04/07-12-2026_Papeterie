-- =====================================================================
-- Réinitialisation complète des données et réinjection du jeu de test
-- =====================================================================
TRUNCATE TABLE
    liste_fourniture,
    niveau_scolaire,
    paiement,
    mode_paiement,
    ligne_vente,
    vente,
    client,
    caisse,
    vendeur,
    composition_pack,
    historique_prix_article,
    article,
    categorie
RESTART IDENTITY CASCADE;

-- \i 02_donnees_test_completes.sql