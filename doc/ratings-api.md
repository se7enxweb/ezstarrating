# Ratings on the Exponential API contract

The feature set `ratings` puts the star ratings of eZ Star Rating on the Exponential API contract (REST and GraphQL
from one description, with the OpenAPI document and generated clients such as `@exponentialcms/api/ratings`). It needs
an Exponential kernel with the operation catalogue (6.0.15 and later); on an older kernel the provider defines nothing.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `ratings.summary` | `GET /api/content/v1/ratings/objects/{objectId}` | `ratingsSummary(objectId)` | the rating attributes of an object: `count`, `average` (one decimal), `rounded` (half stars, as the stars show it), `disabled`, `rated` (by the requester); and the object's `count` and `average` |
| `ratings.rate` | `POST /api/content/v1/ratings/objects/{objectId}` | `ratingsRate(objectId, rating, attribute)` (mutation) | rates a rating attribute 1 to 5 (`attribute`: its identifier; default the object's first rating attribute). A second rating of the same user or session changes the first (`alreadyRated: true`) |

```bash
curl -s https://www.example.com/api/content/v1/ratings/objects/329
# {"objectId":329,"count":27,"average":4.3,"attributes":[{"attributeId":4621,"identifier":"rating","count":27,"average":4.3,"rounded":4.5,"disabled":false,"rated":false}]}
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' -d '{"rating":4}' \
     https://www.example.com/api/content/v1/ratings/objects/329
# {"rated":true,"alreadyRated":false,"attribute":{...,"rated":true}}
```

**Rules.** The same as `ezstarrating::rate` (one code: `ezsrServerFunctions::rateAttribute()`): the object must be
readable by the requester (else 404, as for an unknown one), the attribute a rating attribute (404) whose rating is not
switched off (409 `rating_disabled`), the rating 1 to 5 (422). An anonymous request rates only while site.ini
`[eZStarRating] AllowAnonymousRating` is not `disabled` (else 401). Reading is public.

**Switching it on.** `settings/rest.ini.append.php` registers the provider; switch the set on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=ratings
```

Then clear the INI and GraphQL caches. Tests: `phpunit` in the extension directory (`tests/unit/ApiOperationsTest.php`,
no kernel needed).
