# Reponses aux recherches

| Fonctionnalite | Questions | Reponses | Document | 
|:---|:---|:---|
| Authentification | Comment stocker un mot de passe en sécurité ? | Consiste a socker les mdp dans les bd qui n'est pas chiffres (texte brut) , mdp haches (fonction de hachages : algorithmes de cryptographique speciaux qui brouilles les donnes et les transforment de facons previsible mais irrevesible en une chaine de bits d'une longueur deinie)| kaspersky.fr |
| Authentification | difference entre session et jetons | se deplace la confiance vers le serveur et le jeton la deplace vers le client : Session offre un controle immediat (Toute le donnees lie a un utilisateurs) tandis que le jeton offre une itesse et une independance (verification de la signature)| jream.com |
| Autorisation | Authentification et autorisation : quelle différence ? | Auth : Veritication d'identite et Autorisation : Attribution, de permision/droits| kaspersky.fr |
|Autorisation | Où vérifier les droits ?| cote serveur ou API ou le serveur web| Mr Rojo |
 Navigation | Que désigne une route ? | il designe pour nous montrer la voie ou on se situe |Google.com (Mode AI)|
| Navigation | Comment traiter une adresse inexistante ? | La page nous dit 404 ou que la page est inexisant et suggerer des pages existantes | Mr Rojo |
| Liste | Pagination côté client ou côté serveur ? | cote serveur | |
| Liste | Comment trier et filtrer sans tout charger ? | faire appelle aux ajax et numeroter le filtrage | Mr Rojo |
| Details | En quoi consiste le problème N+1 ? | il execute une requete principale suivie de plusieurs requete pour charger ses elements associes|Google.com (Mode AI)|
| Details |  Comment réagir à un identifiant inexistant ? | Code d'erreur 404 et stoper l'execution | Google(Mode AI)|
|Formulaire| Où valider les données ? | Cote Serveur | developer.mozilla.org |
|Formulaire | Comment éviter le double envoi ? | avoir une message unique et une cle unique | Mr Rojo |
