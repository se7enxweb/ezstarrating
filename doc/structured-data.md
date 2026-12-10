# Star ratings in search results (structured data)

The rating view (`content/datatype/view/ezsrrating.tpl`) shows the stars, the average and the number of votes. Up to
6.0.23 it also marked them up as an hReview aggregate microformat (`hreview-aggregate`, `item`, `fn`, `rating`,
`average`, `votes`). Google reads that markup as a review snippet and reported it in Search Console as critical
"Review snippets" issues:

- **Item does not support reviews**: the microformat names no item type, and Google shows review stars only for
  certain types;
- **Missing field "rating"**;
- **Value in property "votes" must be positive**: every page whose rating had no votes yet.

Since 6.0.24 the view writes no microformat. It describes a rating to search engines only as a schema.org
`AggregateRating` in JSON-LD, nested in the rated item, and only when that is valid:

1. `ezstarrating.ini [StructuredData] Enabled=true` (it is `false` as shipped);
2. the object's class is mapped to a schema.org type in `ItemTypes[<class identifier>]`;
3. that type is in `SupportedTypes[]`, the types Google shows review snippets for (Book, Course, Event, Game,
   LocalBusiness, MediaObject with AudioObject, ImageObject and VideoObject, Movie, MusicAlbum, MusicPlaylist,
   MusicRecording, Organization, Product, Recipe, SoftwareApplication, the creative work series and seasons, and
   their subtypes in the list). Generic page types such as WebPage, Article or BlogPosting are not supported;
4. the rating has at least one vote.

Otherwise nothing is written: the stars stay a plain widget, and a page without votes carries no rating markup at all.

```ini
# settings/override/ezstarrating.ini.append.php (or a siteaccess)
[StructuredData]
Enabled=true
ItemTypes[product]=Product
ItemTypes[recipe]=Recipe
```

The output, for a product with 12 votes:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Desk lamp","url":"https://example.com/shop/desk-lamp","aggregateRating":{"@type":"AggregateRating","ratingValue":4.3,"ratingCount":12,"bestRating":5,"worstRating":1}}</script>
```

- `ratingValue` is the average with one decimal, `ratingCount` the number of votes; `bestRating` 5 and
  `worstRating` 1 are the scale of the datatype.
- Do not map a class whose ratings are about your own business or organization: Google treats them as self-serving
  and shows no stars.
- A theme with its own `ezsrrating.tpl` gets the same output with
  `{def $ezsr_ld = ezsr_structured_data( $attribute )}{if $ezsr_ld}<script type="application/ld+json">{$ezsr_ld}</script>{/if}`.
  The JSON is safe inside the script element (`<`, `>` and `&` are escaped).
- The ids the rating scripts update (`ezsr_average_<id>`, `ezsr_total_<id>`, `ezsr_rating_percent_<id>`) are
  unchanged. A theme that styled the microformat classes uses `ezsr-rating`, `ezsr-rating-summary`,
  `ezsr-average-rating` and `ezsr-rating-count` instead.

After changing the settings, clear the INI and template caches (`--clear-tag=ini`, `--clear-id=template`), then the
content view cache. In Search Console, open the "Review snippets" report and click "Validate fix".

Tests: `phpunit` in the extension's directory (`tests/unit/StructuredDataTest.php`, without a kernel).
