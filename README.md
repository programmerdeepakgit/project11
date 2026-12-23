# Prakash Digital X-Ray & Ultrasound — Diagnostic Centre Website & ERP

A complete, production-ready PHP 8+ & MySQL diagnostic centre website, online/offline appointment booking engine, manual UPI verification ledger, private report portal, and management ERP built for **Prakash Digital X-Ray & Ultrasound**, Phulwari Sharif, Patna, Bihar 801505.

## Key Features
- **Public Website:** Responsive medical UI with Digital X-Ray, Ultrasound, CT Scan & Pathology services, 4 unpublished sample doctor profiles, category gallery with lightbox & swipe, contact form, Google Maps directions (`25.5782826, 85.0788108`), and newsletter.
- **Appointment Booking & Queue:** Multi-service selection, server-side price & coupon calculation, slot locking, optional instant walk-in booking, unique `PRX-YYYYMMDD-XXXX` numbering, and daily queue numbers.
- **Manual UPI Payment & Verification:** Configurable UPI ID, QR code, advance rules, UTR/screenshot submission, and Admin/Operator approval with automatic PDF receipt regeneration.
- **Private Report Portal:** Protected by Appointment Number + 6-digit Report Access PIN with attempt throttling; files stored outside webroot (`storage/.htaccess` deny-all) and served via `api/report-download.php`.
- **WhatsApp & Gmail SMTP Updates:** One-click pre-filled WhatsApp update button (`Send WhatsApp Update`) and Admin-configured Gmail App Password SMTP (`smtp.gmail.com`) sending branded blue/white HTML emails with PDF receipts and PDF report attachments.
- **Admin & Operator RBAC:** Separate Admin and Staff/Operator dashboards with server-side permission checks, expenses, analytics, audit logs, and CMS.

**Developer:** Programmer_Deepak (https://prodeepak.free.nf)
