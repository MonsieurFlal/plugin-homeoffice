# Télétravail / Home Office

Plugin Jeedom qui centralise les statuts professionnels des membres du foyer
pour aujourd'hui et demain. Il fournit des commandes utilisables dans vos
scénarios : par exemple, adapter le chauffage ou les volets lorsqu'une personne
travaille à domicile, ou préparer le chauffage la veille.

Le plugin ne pilote pas directement les équipements et ne crée pas de scénario.
La synthèse indique uniquement le **télétravail** : elle ne détecte pas la
présence réelle et ne permet pas, à elle seule, de savoir si le logement est
vide ou si une alarme peut être activée sans risque.

## Prérequis

- Jeedom 4.4 ou supérieur.
- Aucun démon ni dépendance externe à installer.
- L'extension PHP cURL, pour la synchronisation iCal.
- Les tâches planifiées Jeedom doivent être actives.
- Une connexion réseau depuis Jeedom est nécessaire uniquement pour utiliser un
  agenda iCal distant.

## Mise en route

1. Activez le plugin dans Jeedom et ouvrez sa page depuis le menu des plugins.
2. Créez un équipement pour chaque membre du foyer. Sélectionnez le type
   **Personne**, activez-le et renseignez son planning pour chaque jour de la
   semaine. Le statut par défaut est **Bureau**.
3. La **Synthèse Foyer** est créée et activée automatiquement à la première
   sauvegarde d'une personne. Une seule synthèse est autorisée.
4. Utilisez les commandes de ces équipements dans vos scénarios Jeedom. Pour
   une personne seule, sa commande **En Télétravail** suffit directement.

Les statuts disponibles sont **Bureau**, **Télétravail**, **Congés**,
**Déplacement** et **Repos**. Seules les personnes activées sont comptabilisées
dans la synthèse.

## Commandes

### Équipement Personne

| Commande | Type | Rôle |
| --- | --- | --- |
| Statut Aujourd'hui | Info / texte | Statut du jour. |
| Statut Demain | Info / texte | Statut prévu pour demain. |
| En Télétravail | Info / binaire | `1` si le statut du jour est Télétravail, sinon `0`. |
| Définir Aujourd'hui | Action / liste | Force le statut pour aujourd'hui. |
| Définir Demain | Action / liste | Force le statut pour demain. |

Un forçage manuel reste prioritaire sur le planning et l'agenda pour la date
concernée. Un forçage de demain reste donc valable lorsque cette date devient
aujourd'hui. Pour le modifier, utilisez à nouveau la commande correspondant au
jour concerné.

### Équipement Synthèse Foyer

| Commande | Type | Rôle |
| --- | --- | --- |
| Télétravail en cours | Info / binaire | `1` si au moins une personne activée est en télétravail aujourd'hui. |
| Nombre en télétravail | Info / numérique | Nombre de personnes activées en télétravail aujourd'hui. |
| Télétravail demain | Info / binaire | `1` si au moins une personne activée est prévue en télétravail demain. |

La synthèse est recalculée après les changements de statut, de configuration ou
d'activation, ainsi qu'après suppression d'un équipement. Une synthèse existante
désactivée n'est pas réactivée automatiquement.

## Planning et agenda iCal

Le planning hebdomadaire est la base de calcul. Lors de la tâche quotidienne
Jeedom, le statut de demain est reporté sur aujourd'hui et le lendemain est
préparé à partir du planning. Si un agenda est activé et configuré, il est également
consulté. La tâche horaire synchronise les agendas configurés ; en l'absence
d'événement correspondant, elle utilise le planning hebdomadaire.

Pour associer un agenda à une personne :

1. Cochez **Activer l'agenda iCal**, puis renseignez une URL HTTP ou HTTPS.
2. Pour chaque statut, renseignez les mots-clés à rechercher, séparés par des
   virgules. Par exemple, `#TT,Télétravail` pour le télétravail.
3. Sauvegardez l'équipement actif : son planning et son agenda sont alors
   synchronisés immédiatement, puis lors des tâches planifiées.

Décochez la case et sauvegardez pour arrêter la synchronisation : l'URL et les
mots-clés sont conservés pour une réactivation ultérieure. Les agendas déjà
configurés avant l'ajout de cette option restent activés.

Chaque ligne associe un **statut** (à gauche) à des **mots-clés** (champ à
droite) : ce ne sont ni des commandes ni des créneaux horaires. Par exemple :

- Ligne **Télétravail** : avec `#TT,Télétravail`, un événement ponctuel intitulé
  « Journée #TT » fait passer le statut à Télétravail pour chaque jour qu'il
  recouvre.
- Ligne **Congés** : avec `Congés,VACANCES`, un événement contenant « Vacances »
  fait passer le statut à Congés.

Vous pouvez modifier les mots-clés de chaque ligne ; laisser une ligne vide
désactive la détection iCal de ce statut. Sans URL iCal, les mots-clés ne sont
pas utilisés et le planning hebdomadaire s'applique, sauf forçage manuel. Il en
va de même lorsque l'agenda est désactivé.

La recherche est insensible à la casse et porte sur le titre, la description et
le lieu des événements ; les accents ne sont pas ignorés. Un événement ponctuel
est pris en compte pour chaque journée qu'il recouvre, y compris les événements
sur plusieurs jours. Si plusieurs statuts correspondent à une même journée,
l'ordre de priorité est :
**Congés**, **Déplacement**, **Télétravail**, **Bureau**, **Repos**.

**Limites de l'agenda :** les événements récurrents et leurs exceptions sont
ignorés ; seuls les événements ponctuels sont pris en charge. Le fichier doit
être en UTF-8 et ne pas dépasser 2 Mo. Jusqu'à trois redirections HTTP ou HTTPS
sont suivies. En cas d'échec de téléchargement ou de flux invalide, une erreur
est consignée dans le journal `homeoffice` : lors d'une tâche planifiée, les
statuts existants sont conservés ; lors d'une sauvegarde, le planning et les
forçages restent appliqués. Un fuseau horaire inconnu est remplacé par le
fuseau local de Jeedom, avec un avertissement dans le journal.

Une URL iCal privée peut contenir un jeton donnant accès à votre agenda : ne la
partagez pas. Le champ est masqué dans l'interface, mais cela ne garantit pas
son chiffrement dans la configuration Jeedom.

## Exemples de scénarios

- Si **Télétravail en cours** passe à `1`, appliquer la consigne de chauffage
  souhaitée pour une journée de travail à domicile.
- Si **Télétravail demain** vaut `1`, anticiper une préparation du chauffage
  le lendemain matin.
- Afficher **Nombre en télétravail** dans un tableau de bord ou l'utiliser dans
  une condition de scénario.

Pour l'alarme ou toute automatisation de sécurité, combinez ces informations
avec des capteurs et règles adaptés à votre installation ; l'absence de
télétravail ne signifie pas l'absence des occupants.

## Périmètre

Le plugin ne synchronise pas les événements vers l'agenda, ne gère pas les
récurrences iCal, ne déduit pas la présence physique et ne commande pas
directement le chauffage, les volets ou l'alarme. Les scénarios et les
équipements concernés restent à configurer dans Jeedom.

L'intégration sur une installation Jeedom réelle reste à valider avant usage
en production.
