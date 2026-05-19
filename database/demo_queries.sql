-- Use this file only for optional local demo setup after registering users from the UI.
-- The first registered user becomes admin automatically.
-- To create a driver account:
-- 1. Register another user from the UI.
-- 2. Run one of the following queries after replacing the email.

UPDATE users
SET role = 'driver'
WHERE email = 'driver@example.com';

-- If you want to manually make another admin:
-- UPDATE users SET role = 'admin' WHERE email = 'admin2@example.com';
