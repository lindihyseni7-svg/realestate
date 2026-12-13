# Prona: real estate listings and agency dashboard

Prona is a property website for a small agency in Kosovo. Visitors search apartments, houses and commercial space for sale or rent, look through photo galleries and send a viewing request straight to the listing agent. Agents work from a dashboard where they publish listings, upload photos, and follow every inquiry from "new" to "closed".

It is written in plain PHP 8 with PDO and MySQL/MariaDB, with no framework and no Composer packages, so it runs on any shared host (it is deployed on InfinityFree).

## Demo

| | |
|---|---|
| Website | the public pages need no account |
| Dashboard | `/login` |
| Read-only demo account | `demo@realestate.test` / `DemoViewer2026!` |

The demo account can open every dashboard screen, but all saving, uploading and deleting is blocked on the server, not only hidden in the interface.

## Features

**Public site**

- Home page with a quick search (buy or rent, location, type, max price), featured listings, areas with live counts and starting prices, and the agent team.
- Search page with filters for keyword, purpose, location, type, price range, bedrooms and agent; four sort orders; pagination that keeps every filter in the URL, so a search can be bookmarked or shared.
- Listing page with a photo gallery (thumbnails, arrows, keyboard), key facts, price per m², features, the agent's contact details, similar properties, and an inquiry form with an optional viewing date.
- Reserved listings stay visible with a badge; sold or let listings disappear from the site but stay in the dashboard.
- Agents page and a contact form.

**Dashboard**

- Overview with active listings, new inquiries, booked viewings, the average asking price, a 14-day inquiry chart and the most viewed listings.
- Listings: create, edit, delete, change status inline, mark as featured, pick features, upload up to 12 photos, choose the cover photo, remove photos.
- Inquiries inbox: filter by status, search by name or email, open an inquiry to see the property and the requested viewing date, reply by email or phone, move it through New → Contacted → Viewing booked → Closed.
- Agents, property types, locations, amenities and users managed through one generic CRUD module.
- Two roles: `admin` (full access) and `viewer` (read-only).

## How a request flows

```
Browser ──► .htaccess ──► index.php ──► src/bootstrap.php ──► Router ──► Controller ──► Repository ──► MySQL
                                                                              │
                                                                              └──► View (PHP template inside a layout)
```

1. `.htaccess` serves real files under `public/` directly and sends every other URL to `index.php`. It also refuses requests for source code, config, logs, SQL dumps and dotfiles.
2. `src/bootstrap.php` registers the autoloader, security headers, a hardened session cookie and a global error handler (a friendly 500 page for visitors, the details in `storage/logs/app.log`).
3. `src/routes.php` maps URLs to controller methods. Route patterns can hold typed placeholders, for example `/admin/listings/{id:\d+}`. Every POST route is checked for a CSRF token before its handler runs.
4. Controllers validate input, call repositories and render a view. All SQL lives in the repositories and uses prepared statements.
5. After a form is submitted the app always redirects (Post/Redirect/Get). Validation errors and the old input travel through the session, so the form comes back filled in with messages next to the right fields.

## Security

- **CSRF:** one token per session, checked with `hash_equals` on every POST.
- **SQL injection:** PDO prepared statements everywhere, with emulated prepares turned off. Column and table names in the generic CRUD come from a fixed whitelist in the controller, never from the request.
- **XSS:** every value printed in a template goes through `e()` (`htmlspecialchars`).
- **Passwords:** `password_hash` / `password_verify`, with automatic rehashing when PHP's default algorithm changes. An unknown email still runs a full hash check, so response times don't reveal which accounts exist.
- **Sessions:** HttpOnly, SameSite=Lax, Secure on HTTPS, strict mode; the session ID is regenerated on sign-in and sign-out.
- **Brute force and spam:** a rate limiter stored in MySQL (no Redis needed on shared hosting). Sign-in allows 5 attempts per email and IP and 20 per IP every 15 minutes; inquiries and contact messages allow 5 per hour per IP. Public forms also carry a hidden honeypot field.
- **Uploads:** the file type is read from the file's bytes (`getimagesize`), not from its name or the browser's claim. Only JPG, PNG and WebP up to 5 MB are accepted, files get random names, and `public/uploads/.htaccess` stops anything in that folder from being executed.
- **Roles:** every write action calls `require_admin()` on the server.
- **Safe deletes:** a property type, location or agent that is still used by listings can't be deleted, because the foreign keys would cascade and silently remove those listings.

## Performance

- One PDO connection per request, opened only when needed.
- Indexes on the columns the search filters and sorts by (`status, purpose, type_id, price`, `location_id`, `slug`).
- The cover photo and photo count come from subqueries in the same listing query, so a page of results is two queries (count + rows) no matter how many listings are on it.
- Icons are inline SVG rendered by PHP: no icon font and no extra request. The site has no CSS framework and about 3 KB of JavaScript, and every page works without JavaScript.
- Images are lazy-loaded below the fold; CSS and JS URLs carry a file-modified version so they can be cached for days.
- A listing's view counter increases once per visitor session, not on every refresh.

## Project structure

```
realestate/
├── index.php                 Front controller
├── .htaccess                 Rewrites and access rules
├── config/
│   └── database.sample.php   Copy to database.php with your credentials
├── database/
│   ├── infinityfree_01_schema.sql
│   ├── infinityfree_02_data.sql
│   └── migrations/
│       ├── 002_platform_upgrade.sql
│       └── 003_listing_photos.sql
├── public/
│   ├── css/  site.css, admin.css
│   ├── js/   site.js, admin.js
│   ├── images/  favicon, placeholder, listings/ (demo photos)
│   └── uploads/listings/     Photos uploaded from the dashboard
├── src/
│   ├── bootstrap.php         Autoloader, headers, session, error handling
│   ├── helpers.php           url(), e(), csrf, flash, auth helpers, icon()
│   ├── routes.php
│   ├── icons.php             The SVG icons the views use
│   ├── Core/                 Database, Router, Validator, RateLimiter, Paginator, ImageUploader, Str
│   ├── Repositories/         ListingRepository, InquiryRepository, CatalogRepository, UserRepository
│   ├── Controllers/          Public pages and auth
│   │   └── Admin/            Dashboard, listings, inquiries, generic resources
│   └── Views/                layouts/, partials/, pages/, admin/, errors/
└── storage/logs/             Error log (not web accessible)
```

## Database

| Table | Purpose |
|---|---|
| `listings` | Title, slug, purpose (sale/rent), status, price, size, rooms, floor, year built, featured flag, view count |
| `listing_images` | Photos per listing; `sort_order` 0 is the cover |
| `amenities`, `amenity_listing` | Features and the many-to-many link |
| `property_types`, `locations`, `agents` | Lookup data used by listings |
| `contacts` | Inquiries from the contact page and from listing pages, with optional listing, phone, viewing date and status |
| `users` | Dashboard accounts with a role (`admin` or `viewer`) |
| `rate_limits` | Hashed rate-limit buckets |

The migrations use `ADD COLUMN IF NOT EXISTS` and `CREATE INDEX IF NOT EXISTS`, so they can be run more than once. These need MariaDB (used by XAMPP and InfinityFree).

## Running it locally (XAMPP)

1. Put the folder in `htdocs/realestate` and start Apache and MySQL.
2. In phpMyAdmin create a database called `realestate` and import, in this order:
   `database/infinityfree_01_schema.sql`, `database/infinityfree_02_data.sql`, `database/migrations/002_platform_upgrade.sql`, `database/migrations/003_listing_photos.sql`.
3. With XAMPP's default `root` user and empty password nothing else is needed. Otherwise copy `config/database.sample.php` to `config/database.php` and fill it in.
4. Open `http://localhost/realestate`.

Set `APP_DEBUG=1` in the environment (for example `SetEnv APP_DEBUG 1` in your local Apache config) to see full error details instead of the friendly error page.

## Deploying to shared hosting

1. Upload the project, without `.git`.
2. Create `config/database.php` on the server with the host, database, user and password from the hosting panel. The file is git-ignored and blocked from the web.
3. Run the two migration files in the host's phpMyAdmin.
4. Make sure `public/uploads/listings` and `storage/logs` are writable.

## Photos

The demo listing photos are from [Unsplash](https://unsplash.com) and are used under the Unsplash License. Sources are listed in `public/images/listings/CREDITS.txt`.
