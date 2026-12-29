# DormFinder · Davao

Compare dorms, boarding houses and bedspaces near Davao campuses. Start with a school, set a budget and check the walk from campus. If a listing has no reported price, the map leaves it blank instead of showing ₱0.

[Try the campus map](https://jhonncrislerlazar.onrender.com/work/dormfinder/) · [Search tests](tests/Feature/CoreFlowTest.php) · [Account and trust tests](tests/Feature/TrustAndAccountTest.php)

Built with Laravel 12, Leaflet and OpenStreetMap.

## Interface preview

Select a pin to see the room details without leaving the map.

![Desktop search showing places within 3 km of Ateneo de Davao University](docs/finder-map.jpg)

![Example walking route to Green Windows with distance, time and a room preview](docs/finder-walk.jpg)

<details>
<summary>See the mobile place preview</summary>

<img src="docs/finder-mobile.jpg" width="390" alt="DMEMS Dormitory selected on the map with directions and an estimated walk to campus">

</details>

These screenshots show the running app with OpenStreetMap listings in Davao. The example route uses a simulated starting point. Walking times are estimates. Directions open in Google Maps.

Select **With photos** and choose a pin. The preview can show a linked thumbnail, room photos, a public Facebook post or a reviewed Street View. Some images are several years old. Confirm current conditions with the property before booking.

When the property cannot be identified in an available panorama, **Explore the street near this pin** opens the neighborhood view separately. These [street views](config/nearby_streets.php) do not qualify a listing for **With photos**.

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed     # amenities + real places imported from OpenStreetMap (+ test accounts locally)
php artisan serve
```

Test accounts (local only, password `password`): `admin@`, `owner@`, `student@dormfinder.test`.

## Where the data comes from

- **Places and coordinates** – real dorms/boarding houses mapped on OpenStreetMap, imported by `php artisan listings:import-osm`
  (uses the bundled snapshot in `database/data/`; add `--refresh` to pull the latest). © OpenStreetMap contributors, ODbL.
- **Campus coordinates** – `config/davao.php`, also from OpenStreetMap.
- **Prices, rooms, phone numbers** are never invented. Imported places show "Price not listed" and "Not yet claimed" until an owner claims them.
- **Photos** – owners upload files or paste image links (e.g. from their own Facebook page). Facebook cannot be scraped (login wall, copyright), so
  photos are added with owner permission. Admins can attach one with `php artisan listings:add-photo <id> <https-url> --credit="Photo: Owner"`.
- **External photo previews** use publisher-hosted share thumbnails with links to the source. [The curated list](config/place_previews.php) matches each unclaimed listing by OpenStreetMap feature ID. These images may change or become unavailable. They are excluded from owner uploads and disappear when a listing is claimed.
- **Map previews** load [reviewed Facebook posts and Street View panoramas](config/place_galleries.php) from their publishers when you select a place. The original links stay available if an embed is blocked or requires sign-in. Use **Suggest a photo** on unclaimed places to submit a photo you have permission to share for admin review.
- **Optional Google place photos** use the [Places UI Kit](https://developers.google.com/maps/documentation/javascript/places-ui-kit/place-details) for entries with a reviewed `place_id`. Enable Maps JavaScript API and Places UI Kit for a billing-enabled Google Cloud project. Set `GOOGLE_MAPS_BROWSER_KEY` to a public browser key restricted to the site's referrers and required APIs. Requests may incur charges. Without a key, the finder can still display reviewed Street View embeds and credited thumbnails from individual photo links. If a thumbnail stops loading, the full photo link stays visible.

## How owners claim a listing

Open an unclaimed place and select **I own this place**. This creates a claim report. After verifying the claim by phone, an administrator can assign the listing under **Owner dashboard → Reports → Give listing to reporter**.

## Filling in prices and photos

A suggested rent or photo goes through review first. The [suggestion controller](app/Http/Controllers/Api/SuggestionController.php) saves the listing change, approval and activity log together.

- **Students** can suggest a price, rooms, phone or photo on any unclaimed place. Admins approve each one under **Owner dashboard → Suggestions**.
- **Admins** can bulk-add survey data: `php artisan listings:import-csv survey.csv` (columns: `id` or `osm_id` or `name`, `price_min`, `price_max`, `rooms`, `phone`, `photo_url`, `credit`; add `--dry-run` to preview).
- Community prices are labelled "reported by the community" until an owner claims the place.

## Email

Set the `MAIL_*` values in `.env` (see `.env.example`), then run `php artisan mail:test you@example.com`. Email powers inquiry alerts,
weekly stale-price reminders (`php artisan schedule:work`), password reset and email verification. Owners must verify their email before posting.

## Trust

Admins mark owners **Verified** (after a phone check) under *Owners & verification*; claiming a place via admin approval verifies it automatically.
Three different people flagging the same place as a scam sends it back to the review queue (`scam_auto_hide` in `config/davao.php`).

## More features

- **Walking route from me** draws a path from your current location to the selected pin and shows walking distance and estimated time. This optional action needs HTTPS or localhost. The [FOSSGIS routing service](https://routing.openstreetmap.de/about.html) receives and logs both points. Search distances and the offline fallback are straight-line distances.

- **Reviews** need a "I stayed or visited" confirmation; reviewers who messaged the place through the app get a *Verified contact* badge.
- **Photos added by link** are copied onto our own storage (`php artisan photos:rehost` retries any that failed). Run `php artisan storage:link` once so photos show.
- **Compare** up to 3 places side by side and share a shortlist link (`/?ids=1,2,3`). Each place shows walking / jeepney time to a campus and a move-in cost estimate.
- **Installable app**: the site is a PWA (manifest + service worker). Push notifications are not included yet.
- **Admin overview** shows what needs attention plus a log of admin decisions.
- **Security**: login tokens expire (`SANCTUM_EXPIRATION`), 5 wrong passwords lock a login for 15 minutes, and pages send CSP and other security headers.

See `DEPLOYMENT.md` before going live. CI runs the tests on every push (`.github/workflows/tests.yml`).
