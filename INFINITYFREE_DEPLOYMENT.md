# InfinityFree Deployment Guide

1. **Create Hosting & MySQL Database:** In InfinityFree Client Area -> VistaPanel -> MySQL Databases, create a database (note the MySQL Hostname like `sqlXXX.infinityfree.com`, DB Name, Username, and Password).
2. **Upload Project:** Upload the extracted contents of `Prakash-Diagnostic-Website.zip` into `/htdocs/` (or `/htdocs/prakash/` for a subdirectory) using FileZilla FTP or Online File Manager.
3. **Run Installer:** Visit `https://your-site.infinityfreeapp.com/install/index.php` and complete all 10 steps.
   - Note: If InfinityFree's script timeout occurs during SQL import, import `DATABASE_SCHEMA.sql` directly via **phpMyAdmin** in VistaPanel, then proceed to Step 6 of the installer.
4. **Configure Gmail SMTP (Admin Only):**
   - Go to **Admin Dashboard -> Gmail SMTP Settings**.
   - Enter your Gmail address and a 16-character **Gmail App Password** (generated from Google Account -> Security -> App Passwords).
   - Use host `smtp.gmail.com`, port `587`, encryption `TLS` (or port `465` `SSL` if port 587 is restricted by the host).
   - Click **Send Test** to verify.
5. **Configure UPI & Publish Services/Doctors:**
   - Go to **Admin -> Payment Settings** to enter your UPI ID and upload your QR code.
   - Go to **Admin -> Services** to approve prices and publish services.
   - Go to **Admin -> Doctors** to replace the 4 sample doctor profiles and publish them.
6. **Database Backups:** Use phpMyAdmin -> Export (Quick/SQL) weekly to download a full `.sql` backup.
7. **InfinityFree Note:** Shared hosting does not support persistent WebSocket daemons, so dashboard notifications use reliable AJAX polling (configurable interval in `website_settings`).
