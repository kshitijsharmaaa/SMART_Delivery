-- Remove all product images
UPDATE products SET image_url = NULL;

-- Verify
SELECT COUNT(*) AS total_products,
       SUM(image_url IS NULL) AS images_cleared,
       SUM(image_url IS NOT NULL) AS still_has_image
FROM products;
