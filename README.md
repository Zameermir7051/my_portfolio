# Zameer Ahmad Mir — Developer Portfolio (`zameer.site.je`)

Kinetic dark-and-light PHP/MySQL developer portfolio with a real-time 3D HTML5 Canvas monogram, scroll-driven story, floating project previews, privacy-safe interactive academic marksheets, cookie-safe PDF resume streaming, a separate password-protected CMS (`admin.php`), and real-time lead notifications (`ntfy`, Gmail SMTP, Telegram).

## Live Site
- **Portfolio:** [https://zameer.site.je](https://zameer.site.je)

## Automatic Deployment to InfinityFree (GitHub Actions)
Every push to `main` automatically syncs your updated website files to `/htdocs/` on InfinityFree using `.github/workflows/deploy-infinityfree.yml`—while **skipping** `config/db.php` and `uploads/**` so your live database password and uploaded resumes/images on InfinityFree are never overwritten.

### One-Time Setup (GitHub Secrets)
1. Open this repository on GitHub → **Settings** → **Secrets and variables** → **Actions** → **New repository secret**.
2. Add these 3 secrets from your InfinityFree Client Area → **FTP Details**:
   - `FTP_SERVER` → `ftpupload.net`
   - `FTP_USERNAME` → your InfinityFree username (e.g. `if0_43718398`)
   - `FTP_PASSWORD` → your InfinityFree hosting account password
3. Push any change to `main` (or go to **Actions → Deploy Portfolio to InfinityFree → Run workflow**) to deploy automatically.

## Database Setup
- Copy `config/db.example.php` to `config/db.php` on the server and enter your InfinityFree MySQL host, database name, username, and password.
- Import `schema.sql` once via phpMyAdmin.
