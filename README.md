# RealEstate KS

A property marketplace for Kosovo. Private owners publish their homes, land and shops for free, verified agencies have their own profiles, and buyers search, compare and message owners without leaving the site. An administrator reviews every new listing before it goes public, handles reports from visitors and follows the platform in an analytics dashboard.

It is written in plain PHP 8 and MySQL with no framework and no Composer packages, so it runs on ordinary shared hosting (the live demo runs on InfinityFree). The interface is in Albanian.

**Live demo:** https://realestate-ks.infinityfreeapp.com/

| Demo account | Email | Password | What you can do |
| --- | --- | --- | --- |
| User | `perdorues@realestate.test` | `Demo2026!` | Dashboard with own listings, favorites, saved searches and real conversations |
| Admin (view only) | `demo@realestate.test` | `DemoViewer2026!` | Opens every admin screen; every change is blocked on the server |

You can also register your own account, publish a property with photos and watch it go through the approval queue.

![Home page](docs/screenshots/home.jpg)

| Search with filters | Property page | Agencies and agents |
| --- | --- | --- |
| ![Search](docs/screenshots/properties.jpg) | ![Property page](docs/screenshots/listing.jpg) | ![Agencies](docs/screenshots/agencies.jpg) |

| User dashboard | Messages | Publishing a property |
| --- | --- | --- |
| ![User dashboard](docs/screenshots/account.jpg) | ![Messages](docs/screenshots/messages.jpg) | ![Listing form](docs/screenshots/listing-form.jpg) |

| Admin overview | Approval queue | Analytics |
| --- | --- | --- |
| ![Admin overview](docs/screenshots/admin.jpg) | ![Moderation](docs/screenshots/moderation.jpg) | ![Analytics](docs/screenshots/analytics.jpg) |

## Highlights

- **A full marketplace flow:** register, publish with photos and a pin on the map, wait for approval, get messages from buyers, reply, mark the property reserved or sold.
- **Moderation built in:** new listings from users enter a queue; the admin approves or rejects with a reason the owner sees. Visitors can report a listing, and resolving a report can take it off the site in one step.
- **Tools that help people decide:** interactive map with price pins, side-by-side comparison of up to four properties, price history with every drop, price per m², a mortgage calculator with a yearly amortization table, and saved searches that count new matches since the last visit.
- **Built for shared hosting:** no framework, no build step, no external CDN. The map library is served from the project, and every email is also kept in an outbox in the admin panel because free hosts often block `mail()`.

## Features

### Public site
- **Home page** with a search for sale or rent by city, category and budget, property categories with live counts, featured listings, the most searched cities, a map with every listing, the newest listings, a "how it works" guide and the partner agencies.
- **Search** by keyword, city, category, price, area, bedrooms, elevator, verified only and reduced price, with five sort orders. Results can be shown as a grid or on the map, and every filter stays in the URL.
- **Property page** with a photo gallery (thumbnails, arrows, keyboard and swipe), all details, amenities, the exact location on the map, price history, a mortgage calculator and similar properties.
- **Contact that fits the seller:** agent listings have a viewing request form with a preferred date; private listings let signed-in users message the owner directly.
- **Favorites** work for guests too (kept in the browser) and move into the account at sign-in or registration.
- **Compare** up to four properties: price, €/m², rooms, floor, year, amenities, with the best value in each row highlighted.
- **Map page** with filters and price pins (white for sale, green for rent).
- **Agencies and agents** with profile pages, their active listings and a contact form.
- Mortgage calculator, about and contact pages, and Albanian error pages.

### User dashboard
- Overview with views of the user's own listings over 14 days, unread messages, favorites and new matches for saved searches.
- My listings with views, saves and conversations per property, and inline status changes (available, reserved, sold).
- Publish and edit form with categories that show or hide rooms, a pin map that centers on the chosen city, drag-and-drop photos with previews, cover photo selection and photo removal.
- Messages: an inbox grouped by property, unread counts, read receipts, and a thread view.
- Favorites, saved searches, profile and account settings (password change, account deletion with password confirmation).

### Admin panel
- Overview: live figures, a 14-day views chart, the approval queue, open reports, latest inquiries and the week's most viewed listings.
- Analytics for 7, 30 or 90 days: views, new users, new listings, messages and inquiries per day, listings by city and category, average €/m² per city, and the most requested properties with their conversion rate.
- Properties: tabs by moderation state, filters by city, status, owner and keyword, approve, reject with a reason, verify, feature on the home page, edit and delete.
- Users: search, change role, suspend or reactivate, delete. The shared demo accounts are protected.
- Reports, inquiries, agencies, agents, categories, cities and amenities, platform settings (contact details, approval on or off, results per page, photo limit) and the email outbox.
- Three roles: `admin`, `viewer` (read-only, used for the public demo) and `user`.

## Tech stack

| Layer | Choice |
| --- | --- |
| Backend | PHP 8.1+, PDO, MySQL / MariaDB |
| Frontend | Server-rendered PHP templates, hand-written CSS, small vanilla JavaScript files |
| Map | Leaflet with OpenStreetMap tiles (library served locally) |
| Icons | Lucide, inlined as SVG |
| Hosting | Apache with `.htaccess` (InfinityFree) |

## Architecture

```
Browser ──► .htaccess ──► index.php ──► src/bootstrap.php ──► Router ──► Controller ──► Repository ──► MySQL
                                                                              │
                                                                              └──► View (template inside a layout)
```

- **Front controller and router:** every URL goes through `index.php`. Routes use typed placeholders such as `/admin/listings/{id:\d+}`, and every POST route checks a CSRF token before its handler runs.
- **Controllers** are grouped by area: public pages, `Account\` for the user dashboard and `Admin\` for the panel. A shared `ListingForm` service validates and stores listings for both owners and admins.
- **Repositories** hold all SQL, always with prepared statements. Search filters are built once and reused by the grid, the map and saved searches.
- **Post/Redirect/Get** after every form, with errors and old input carried in the session so forms come back filled in.
- **One generic CRUD module** drives agencies, agents, categories, cities and amenities from a configuration array (fields, validation rules, list columns, usage checks before delete).

```
src/
├── Controllers/        public pages, Account/ (user dashboard), Admin/ (panel)
├── Core/               Router, Database, Validator, Paginator, RateLimiter, ImageUploader
├── Repositories/       Listing, User, Message, Favorite, SavedSearch, Report, Analytics, ...
├── Services/           ListingForm (validation and photo storage shared by owners and admins)
├── Views/              layouts, pages, account, admin, partials
├── helpers.php         escaping, auth, formatting (Albanian dates, prices, plurals)
└── routes.php
public/                 css, js, images, vendor/leaflet, uploads
database/install.sql    schema and demo data
```

## Database

21 tables. The main ones:

- `listings` with `listing_images`, `amenity_listing`, `price_history` (every price change) and `listing_daily_views` (one row per listing per day, used for charts).
- `users`, `favorites`, `saved_searches`, `conversations` and `messages` for everything a signed-in user does.
- `agencies` and `agents`, `locations` with coordinates, `property_types` and `amenities`.
- `contacts` (viewing requests and contact messages), `reports`, `password_resets`, `email_outbox`, `settings` and `rate_limits`.

The demo data has 34 properties in 8 cities, 4 agencies with 8 agents, 19 users, conversations, reports and three months of daily views. Dates are relative to the import time, so the demo always looks current.

## Security

- CSRF token on every POST, checked with `hash_equals`.
- Prepared statements everywhere with emulated prepares off; table and column names in the generic CRUD come from a fixed whitelist.
- Every value printed in a template is escaped.
- `password_hash` with automatic rehashing. Password reset tokens are stored hashed, expire after one hour, and the reset form gives the same answer for unknown emails.
- Hardened session cookie (HttpOnly, SameSite, Secure on HTTPS) and a new session ID at sign-in and sign-out.
- Rate limits stored in MySQL for sign-in, registration, password reset, messages, reports and contact forms, plus a honeypot field on public forms.
- Uploads are checked by their content (`getimagesize`), limited to JPG, PNG and WebP up to 5 MB, renamed randomly, and the upload folder cannot run scripts.
- Roles are enforced on the server for every action; hidden listings return 404 to everyone except their owner and staff.

## Photos

Property, city, agent and agency photos are from Unsplash and are used for demonstration only. All people, agencies and listings in the demo are fictional.
