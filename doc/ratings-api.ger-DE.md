# Bewertungen im Exponential-API-Vertrag

Der Funktionsbereich `ratings` bringt die Sternebewertungen von eZ Star Rating in den Exponential-API-Vertrag (REST und
GraphQL aus einer Beschreibung, mit OpenAPI-Dokument und generierten Clients wie `@exponentialcms/api/ratings`). Er
braucht einen Exponential-Kernel mit dem Operationskatalog (6.0.15 und später); auf einem älteren Kernel definiert der
Anbieter nichts.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `ratings.summary` | `GET /api/content/v1/ratings/objects/{objectId}` | `ratingsSummary(objectId)` | die Bewertungsattribute eines Objekts: `count`, `average` (eine Nachkommastelle), `rounded` (halbe Sterne, wie die Sterne es zeigen), `disabled`, `rated` (vom Anfragenden); dazu `count` und `average` des Objekts |
| `ratings.rate` | `POST /api/content/v1/ratings/objects/{objectId}` | `ratingsRate(objectId, rating, attribute)` (Mutation) | bewertet ein Bewertungsattribut mit 1 bis 5 (`attribute`: sein Bezeichner; Standard das erste des Objekts). Eine zweite Bewertung desselben Benutzers oder derselben Sitzung ändert die erste (`alreadyRated: true`) |

**Regeln.** Dieselben wie bei `ezstarrating::rate` (ein Code: `ezsrServerFunctions::rateAttribute()`): Das Objekt muss
für den Anfragenden lesbar sein (sonst 404), das Attribut ein Bewertungsattribut (404), dessen Bewertung nicht
abgeschaltet ist (409 `rating_disabled`), die Bewertung 1 bis 5 (422). Eine anonyme Anfrage bewertet nur, solange
site.ini `[eZStarRating] AllowAnonymousRating` nicht `disabled` ist (sonst 401). Lesen ist öffentlich.

**Einschalten.** `settings/rest.ini.append.php` registriert den Anbieter; den Bereich je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=ratings
```

Danach die INI- und GraphQL-Caches leeren. Tests: `phpunit` im Verzeichnis der Erweiterung
(`tests/unit/ApiOperationsTest.php`, ohne Kernel).
