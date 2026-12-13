-- Photo galleries for the demo listings (files in public/images/listings, Unsplash License).
-- Safe to re-run: it clears and re-inserts only these seeded paths.
DELETE FROM listing_images WHERE path LIKE 'images/listings/%';

INSERT INTO listing_images (listing_id, path, sort_order) VALUES
    (1, 'images/listings/apartment-city-1.jpg', 0),
    (1, 'images/listings/apartment-city-2.jpg', 1),
    (1, 'images/listings/apartment-city-3.jpg', 2),
    (2, 'images/listings/apartment-modern-1.jpg', 0),
    (2, 'images/listings/apartment-modern-2.jpg', 1),
    (2, 'images/listings/apartment-modern-3.jpg', 2),
    (3, 'images/listings/house-family-2.jpg', 0),
    (3, 'images/listings/house-garden-2.jpg', 1),
    (3, 'images/listings/house-garden-3.jpg', 2),
    (4, 'images/listings/building-facade-2.jpg', 0),
    (4, 'images/listings/studio-1.jpg', 1),
    (5, 'images/listings/studio-2.jpg', 0),
    (6, 'images/listings/villa-pool-2.jpg', 0),
    (6, 'images/listings/villa-pool-1.jpg', 1),
    (6, 'images/listings/villa-pool-3.jpg', 2),
    (7, 'images/listings/office-1.jpg', 0),
    (7, 'images/listings/office-2.jpg', 1),
    (7, 'images/listings/building-facade-1.jpg', 2),
    (8, 'images/listings/house-family-1.jpg', 0),
    (8, 'images/listings/house-garden-1.jpg', 1);
