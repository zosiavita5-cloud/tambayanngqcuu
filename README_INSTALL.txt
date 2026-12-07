TAM-BAYAN SHOP ORDER MANAGEMENT UPDATE

SCOPE
- Shop orders only. Cafe/Tambayan cafe orders are not modified.
- Homepage highlights Our Shop / Order Now; Tambayan near QCU remains a secondary destination.
- Shop checkout supports Pickup and Delivery. Delivery requires an address.
- Admin dashboard lists Shop orders and supports status updates.

FILES TO COPY
Copy the PHP files into the same folder as your existing db.php, style.css, login.php, register.php, logout.php, and the rest of your project. Replace app.php, auth.php, and store_success.php. Add index.php, store.php, store_cart.php, and admin_orders.php.

DATABASE
1. Back up tambayan_qcu first.
2. If this is a fresh install of the Shop tables, run auth_setup.sql (or your existing auth table setup) then store_setup.sql.
3. If tb_users and store_orders already exist from the earlier setup, run auth_upgrade_existing.sql and store_upgrade_existing.sql ONCE instead of re-running the corresponding create-table setup. The upgrade SQL assumes the old tables exist and that tb_users is created before the Shop order foreign key is added.
4. If the old store_orders table has already been created, DO NOT run the fresh store_setup.sql over it; run the upgrade scripts.

MAKE AN ADMIN
After running the role migration, promote a specific trusted account in phpMyAdmin using:
UPDATE tb_users SET role='admin' WHERE email='YOUR-ADMIN-EMAIL@example.com';
Replace the example with the exact email of the account you control. Do not make all users admins.
Then sign out and sign in again. Open admin_orders.php directly. The page checks the current database role on every request.

STATUS FLOW
Pending -> Accepted -> Preparing -> Ready for Pickup (pickup) OR Shipped -> Out for Delivery -> Delivered (delivery). Completed and Cancelled are also available.

IMPORTANT
- Existing login.php must set $_SESSION['tb_user_id'] after successful login and should call session_regenerate_id(true). The dashboard verifies role against tb_users, not a user-submitted value.
- If your project has not yet created login/register/logout pages, those are not included in the uploaded source set and must be supplied separately.
- Check sample product names, prices, and image filenames before opening the shop to customers.
- Test with a customer account and an admin account before going live. Use HTTPS in production and protect database backups.
