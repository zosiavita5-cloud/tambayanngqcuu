TAM-BAYAN SHOP PRODUCT IMAGE INSTALLATION

1. Make a backup of your website files and tambayan_qcu database first.
2. Extract the store-images folder from this ZIP into your PHP project's root folder.
   It must be beside store.php, so the path is: your-project/store-images/*.webp
3. Replace your existing store.php with the store.php included in this ZIP.
4. In phpMyAdmin, select the tambayan_qcu database, open the Import tab,
   and import update_store_product_images.sql.
5. Open store.php in your website and hard-refresh the browser (Ctrl+F5).

IMPORTANT:
- The SQL expects a table named store_products with columns named name and image.
- Product names must match the names in the SQL exactly.
- The SQL changes only the image column. It does not change prices, descriptions,
  availability, cart contents, or order records.
- If your hosting uses a subfolder or your products table/columns differ,
  adjust the image URL prefix or SQL before importing.
