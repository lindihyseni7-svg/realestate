-- Platform upgrade: richer listings, photo galleries, inquiry tracking, roles and rate limiting.
-- Safe to run on the existing database: it only adds columns/tables and updates the demo rows.
SET NAMES utf8mb4;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('admin', 'viewer') NOT NULL DEFAULT 'admin' AFTER status,
    ADD COLUMN IF NOT EXISTS last_login_at TIMESTAMP NULL DEFAULT NULL AFTER role;

ALTER TABLE agents
    ADD COLUMN IF NOT EXISTS photo VARCHAR(255) NULL AFTER bio;

ALTER TABLE listings
    ADD COLUMN IF NOT EXISTS title VARCHAR(160) NULL AFTER id,
    ADD COLUMN IF NOT EXISTS slug VARCHAR(180) NULL AFTER title,
    ADD COLUMN IF NOT EXISTS purpose ENUM('sale', 'rent') NOT NULL DEFAULT 'sale' AFTER slug,
    ADD COLUMN IF NOT EXISTS status ENUM('available', 'reserved', 'sold') NOT NULL DEFAULT 'available' AFTER purpose,
    ADD COLUMN IF NOT EXISTS location_id BIGINT UNSIGNED NULL AFTER type_id,
    ADD COLUMN IF NOT EXISTS area_m2 INT UNSIGNED NULL AFTER bathrooms,
    ADD COLUMN IF NOT EXISTS floor SMALLINT NULL AFTER area_m2,
    ADD COLUMN IF NOT EXISTS year_built SMALLINT UNSIGNED NULL AFTER floor,
    ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER year_built,
    ADD COLUMN IF NOT EXISTS views INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_featured;

CREATE INDEX IF NOT EXISTS idx_listings_search ON listings (status, purpose, type_id, price);
CREATE INDEX IF NOT EXISTS idx_listings_location ON listings (location_id);
CREATE UNIQUE INDEX IF NOT EXISTS uq_listings_slug ON listings (slug);

CREATE TABLE IF NOT EXISTS listing_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_listing_images_listing (listing_id, sort_order),
    CONSTRAINT fk_listing_images_listing FOREIGN KEY (listing_id) REFERENCES listings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE contacts
    ADD COLUMN IF NOT EXISTS listing_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN IF NOT EXISTS phone VARCHAR(30) NULL AFTER email,
    ADD COLUMN IF NOT EXISTS preferred_date DATE NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS status ENUM('new', 'contacted', 'viewing', 'closed') NOT NULL DEFAULT 'new' AFTER preferred_date;

CREATE INDEX IF NOT EXISTS idx_contacts_status ON contacts (status, created_at);

CREATE TABLE IF NOT EXISTS rate_limits (
    bucket CHAR(64) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Readable names for the demo taxonomy.
UPDATE amenities SET name = 'Central heating' WHERE name = 'Central Heating';
UPDATE amenities SET name = 'City view' WHERE name = 'City View';

-- Demo listings: titles, slugs, locations and the details the new pages show.
UPDATE listings SET title = 'Two-bedroom apartment near Mother Teresa Boulevard', slug = 'two-bedroom-apartment-mother-teresa-boulevard', purpose = 'sale', location_id = 1, area_m2 = 78, floor = 4, year_built = 2016, is_featured = 1,
    description = 'Bright apartment one street from the boulevard, with a separate kitchen, a south-facing balcony and a reserved parking space. Cafes, schools and bus lines are within a five-minute walk.' WHERE id = 1;
UPDATE listings SET title = 'Three-bedroom apartment with city view in Arberia', slug = 'three-bedroom-apartment-arberia', purpose = 'sale', location_id = 5, area_m2 = 112, floor = 7, year_built = 2020, is_featured = 1,
    description = 'Corner apartment on the seventh floor with open views over the city, two bathrooms, underfloor heating and a private garage space. The building has a lift and 24-hour concierge.' WHERE id = 2;
UPDATE listings SET title = 'Family house with garden in Germia', slug = 'family-house-with-garden-germia', purpose = 'sale', location_id = 4, area_m2 = 260, floor = NULL, year_built = 2012, is_featured = 1,
    description = 'Detached house on a 600 m2 plot at the edge of Germia park. Five bedrooms over two floors, a fitted kitchen opening onto the garden and a double garage.' WHERE id = 3;
UPDATE listings SET title = 'Renovated apartment in Prizren old town', slug = 'renovated-apartment-prizren-old-town', purpose = 'sale', location_id = 3, area_m2 = 70, floor = 2, year_built = 1998, is_featured = 0,
    description = 'Fully renovated in 2023: new windows, wiring and bathroom. A short walk to Shadervan and the river, suitable as a home or as a short-term rental investment.' WHERE id = 4;
UPDATE listings SET title = 'Furnished studio for rent in Peja', slug = 'furnished-studio-for-rent-peja', purpose = 'rent', location_id = 2, area_m2 = 42, floor = 3, year_built = 2018, is_featured = 0, price = 320.00, bedrooms = 0, bathrooms = 1,
    description = 'Furnished studio with a large window and natural light all day. Rent includes building maintenance; utilities are paid separately. Available from next month.' WHERE id = 5;
UPDATE listings SET title = 'Duplex with two terraces in Sunny Hill', slug = 'duplex-with-two-terraces-sunny-hill', purpose = 'sale', location_id = 6, area_m2 = 185, floor = 6, year_built = 2021, is_featured = 1,
    description = 'Top-floor duplex with two terraces, four bedrooms and three bathrooms. Two parking spaces in the underground garage are included in the price.' WHERE id = 6;
UPDATE listings SET title = 'Street-level commercial space on Luan Haradinaj', slug = 'commercial-space-luan-haradinaj', purpose = 'rent', location_id = 1, area_m2 = 140, floor = 0, year_built = 2015, is_featured = 0, price = 1800.00,
    description = 'Open-plan ground-floor unit with a full glass front on one of the busiest streets in the centre. Suits an office, showroom or studio. Minimum lease of two years.' WHERE id = 7;
UPDATE listings SET title = 'Semi-detached family house in Veternik', slug = 'semi-detached-family-house-veternik', purpose = 'sale', type_id = 2, location_id = 1, area_m2 = 165, floor = NULL, year_built = 2019, is_featured = 0, status = 'reserved', price = 175000.00,
    description = 'Three-bedroom house over two floors with a small front garden, a covered terrace and a private driveway. Quiet street close to the Veternik schools and the ring road.' WHERE id = 8;

-- Every listing without a slug gets one from its id, so detail URLs always work.
UPDATE listings SET title = COALESCE(title, address), slug = COALESCE(slug, CONCAT('listing-', id));

-- The second seeded account becomes the read-only demo login shown on the login page.
-- Password: DemoViewer2026!
UPDATE users SET role = 'viewer', first_name = 'Demo', last_name = 'Viewer',
    password = '$2y$10$CHOOV3rmoKmGT0g.RNZiW.YJYt2yW0FmX.gZ0aw4HiiPuD5jiS.Pe'
WHERE email = 'demo@realestate.test';
