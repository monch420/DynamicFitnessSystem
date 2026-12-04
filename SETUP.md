# Dynamic Workout — setup (overlay on a fresh Laravel 12 app)

1. `composer create-project laravel/laravel dynamic-workout "12.*"` then copy this folder's contents over it (merge).
2. Edit `.env`: set `ADMIN_PASSWORD` to a unique password, configure `DB_*` (MySQL), and set Gmail SMTP:
   MAIL_MAILER=smtp  MAIL_HOST=smtp.gmail.com  MAIL_PORT=587  MAIL_ENCRYPTION=tls
   MAIL_USERNAME=you@gmail.com  MAIL_PASSWORD=<Google App Password>
   MAIL_FROM_ADDRESS=you@gmail.com  MAIL_FROM_NAME="Dynamic Workout"
3. Images are already in `public/assets/images/`.
4. `php artisan migrate --seed` then `php artisan serve`
5. Admin: `/login` — `admin@dynamicworkout.com` and the password set in `ADMIN_PASSWORD`. Never commit the `.env` file or use a demo password in production.
6. For a public, temporary admin preview, leave `ADMIN_AUTH_ENABLED=false` (the default). This exposes all admin data and actions to anyone with the URL; set `ADMIN_AUTH_ENABLED=true` and redeploy to require login again. Do not enable the preview against real member data.

## Render demo deployment

The root `render.yaml` provisions a free web service and PostgreSQL database for a demo deployment. Connect the GitHub repository to Render and create a Blueprint from this file; enter a unique `ADMIN_PASSWORD` when prompted. With the service linked to `main`, pushes to `main` automatically deploy. If Auto-Deploy is disabled in the Render service settings, use **Manual Deploy → Deploy latest commit**. New containers run pending database migrations at startup. The first deploy seeds demo content. Render's free web service can sleep when idle, and its free PostgreSQL database expires after 30 days, so do not use this configuration for real member data or live operations.

On Render, changing `ADMIN_PASSWORD` and restarting or redeploying the service updates the seeded admin login without reseeding the demo records.

The seeder adds editable rate cards plus clearly labeled demo members, check-ins, coach profiles, and member reviews for a populated pitch/demo. Replace demo member/contact details and confirm rates, hours, address, phone, and Messenger URL in the admin before using this for live operations. The seeded admin password is for setup only; change it immediately.

Admin operations include lead conversion, member records and 30-day renewals, payment history, QR passes, front-desk check-ins, renewal reminders, CSV lead export, reviews, rates, and gym settings. Run `php artisan test` to validate the application.

## Dedicated iPad front-desk kiosk

- Sign in to the Admin Dashboard on the kiosk device and tap **Enter Kiosk**. This clears the admin login and creates a kiosk-only session for member check-ins; returning to `/admin/dashboard` requires signing in again. Direct visits to `/kiosk` without that session show instructions for the owner.
- Camera scanning requires a secure context: serve the site over HTTPS and allow Camera access for the site in iPad Safari. Tap **Start scanner** to request permission. QR decoding runs locally in the browser; the decoded member code is sent only to this site's kiosk check-in endpoint. Day passes and manual member-code check-ins remain available from the Admin Front Desk.
- A web page cannot prevent someone from leaving Safari. Use iPad **Guided Access** (Settings → Accessibility → Guided Access) or supervised-device **Single App Mode** to pin Safari to `/kiosk`; configure an exit passcode and test the setup before leaving the iPad unattended.
- Kiosk check-ins are rate-limited, require the kiosk session and Laravel CSRF token, and return only a check-in outcome and (when needed) an expiry warning.
