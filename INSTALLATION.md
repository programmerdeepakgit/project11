# Installation Guide

1. Upload all files inside `Prakash-Diagnostic-Website/` to your web server root (e.g. `htdocs/` or a subdirectory like `htdocs/prakash/`).
2. Ensure `storage/` and `uploads/` have write permissions (`755`).
3. Create a MySQL database and user in your hosting control panel.
4. Open `https://yourdomain.com/install/index.php` in your browser.
5. Follow the 10-step wizard:
   - Check PHP 8+ and extensions (`pdo_mysql`, `fileinfo`, `openssl`).
   - Enter MySQL Host, Database Name, Username, Password, and test the connection.
   - Import `DATABASE_SCHEMA.sql` via the wizard button.
   - Create your initial Administrator account (no hardcoded default password).
   - Confirm Centre Details, `BASE_URL`, and Contact Information.
6. Upon completion, `config.php` and `install/install.lock` are created automatically and the installer is locked.
