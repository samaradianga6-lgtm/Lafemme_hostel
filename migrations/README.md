How to apply migrations (XAMPP / local)

1) Backup your database first (phpMyAdmin Export or mysqldump).

2) From the browser (quick):
   - Visit http://localhost/Lafemme_hostel/migrations/run_migrations.php
   - It will execute `create_rooms_payments.sql` using the app's DB credentials.

3) From CLI (recommended):
   - Open a terminal and run:
     mysql -u root -p lafemme_db < migrations/create_rooms_payments.sql

Notes:
- The migration file creates `rooms` and `payments` tables and attempts to add `status` and `paid` columns to `bookings` (MySQL 8+ supports ADD COLUMN IF NOT EXISTS).
- Adjust seed quantities in the SQL if you don't want 60 rooms per type.
- After running, verify the tables and data using phpMyAdmin or `SHOW TABLES; SELECT * FROM rooms;`.
