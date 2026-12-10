# Sternebewertungen in Suchergebnissen (strukturierte Daten)

Die Bewertungsansicht (`content/datatype/view/ezsrrating.tpl`) zeigt die Sterne, den Durchschnitt und die Zahl der
Stimmen. Bis 6.0.23 hat sie diese zusätzlich als hReview-Aggregate-Mikroformat ausgezeichnet (`hreview-aggregate`,
`item`, `fn`, `rating`, `average`, `votes`). Google liest dieses Markup als Rezensions-Snippet und meldete in der Search
Console kritische Probleme unter „Rezensions-Snippets":

- **Element unterstützt keine Rezensionen** („Item does not support reviews"): Das Mikroformat nennt keinen Elementtyp,
  und Google zeigt Rezensionssterne nur für bestimmte Typen;
- **Fehlendes Feld „rating"** („Missing field rating");
- **Wert in Eigenschaft „votes" muss positiv sein** („Value in property votes must be positive"): jede Seite, deren
  Bewertung noch keine Stimme hatte.

Seit 6.0.24 schreibt die Ansicht kein Mikroformat mehr. Sie beschreibt eine Bewertung für Suchmaschinen nur noch als
schema.org-`AggregateRating` in JSON-LD, verschachtelt im bewerteten Element, und nur, wenn das gültig ist:

1. `ezstarrating.ini [StructuredData] Enabled=true` (ausgeliefert ist `false`);
2. die Klasse des Objekts ist in `ItemTypes[<Klassenbezeichner>]` einem schema.org-Typ zugeordnet;
3. dieser Typ steht in `SupportedTypes[]`, den Typen, für die Google Rezensions-Snippets zeigt (Book, Course, Event,
   Game, LocalBusiness, MediaObject mit AudioObject, ImageObject und VideoObject, Movie, MusicAlbum, MusicPlaylist,
   MusicRecording, Organization, Product, Recipe, SoftwareApplication, die Reihen und Staffeln kreativer Werke und
   ihre Untertypen in der Liste). Allgemeine Seitentypen wie WebPage, Article oder BlogPosting werden nicht
   unterstützt;
4. die Bewertung hat mindestens eine Stimme.

Sonst wird nichts geschrieben: Die Sterne bleiben ein einfaches Bedienelement, und eine Seite ohne Stimmen trägt gar
kein Bewertungs-Markup.

```ini
# settings/override/ezstarrating.ini.append.php (oder ein Siteaccess)
[StructuredData]
Enabled=true
ItemTypes[product]=Product
ItemTypes[recipe]=Recipe
```

Die Ausgabe für ein Produkt mit 12 Stimmen:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Schreibtischlampe","url":"https://example.com/shop/schreibtischlampe","aggregateRating":{"@type":"AggregateRating","ratingValue":4.3,"ratingCount":12,"bestRating":5,"worstRating":1}}</script>
```

- `ratingValue` ist der Durchschnitt mit einer Nachkommastelle, `ratingCount` die Zahl der Stimmen; `bestRating` 5
  und `worstRating` 1 sind die Skala des Datentyps.
- Ordnen Sie keine Klasse zu, deren Bewertungen Ihr eigenes Unternehmen oder Ihre eigene Organisation betreffen:
  Google behandelt sie als eigennützig und zeigt keine Sterne.
- Ein Theme mit eigenem `ezsrrating.tpl` erhält dieselbe Ausgabe mit
  `{def $ezsr_ld = ezsr_structured_data( $attribute )}{if $ezsr_ld}<script type="application/ld+json">{$ezsr_ld}</script>{/if}`.
  Das JSON ist im Script-Element sicher (`<`, `>` und `&` werden maskiert).
- Die IDs, die die Bewertungsskripte aktualisieren (`ezsr_average_<id>`, `ezsr_total_<id>`,
  `ezsr_rating_percent_<id>`), bleiben unverändert. Ein Theme, das die Mikroformat-Klassen gestaltet hat, verwendet
  stattdessen `ezsr-rating`, `ezsr-rating-summary`, `ezsr-average-rating` und `ezsr-rating-count`.

Nach einer Änderung der Einstellungen die INI- und Template-Caches leeren (`--clear-tag=ini`, `--clear-id=template`),
danach den Cache der Inhaltsansichten. In der Search Console den Bericht „Rezensions-Snippets" öffnen und
„Fehlerbehebung überprüfen" anklicken.

Tests: `phpunit` im Verzeichnis der Erweiterung (`tests/unit/StructuredDataTest.php`, ohne Kernel).
