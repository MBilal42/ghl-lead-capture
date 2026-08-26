# GHL Lead Capture & Dashboard

A lightweight PHP + MySQL lead-capture backend that syncs submissions straight into **GoHighLevel** — built to sit behind any landing page, Facebook Lead Ads relay, or custom form, and to survive on plain shared hosting with zero framework or Composer dependency.

This is a genericized, from-scratch rebuild of an architecture pattern I've deployed in production for several lead-gen clients (insurance, real estate, financial services) — stripped of any client-specific business logic, credentials, or data.

## Screenshots

| Lead form | Admin dashboard |
|---|---|
| ![Demo lead capture form](docs/screenshots/demo-form.png) | ![Admin dashboard with leads and source filters](docs/screenshots/admin-dashboard.png) |

| Submitted state | Admin login |
|---|---|
| ![Form after successful submission](docs/screenshots/demo-form-submitted.png) | ![Admin login screen](docs/screenshots/admin-login.png) |

*Dashboard shown with sample data for illustration — no real client data is included in this repo.*

## Why it's built this way

- **The local database write always happens before the GHL push.** If GoHighLevel's API is slow, rate-limited, or down, the lead is never lost — it's saved first, and `ghl_synced` just stays `0` until a retry job picks it up.
- **One endpoint, many forms.** Any POST field that isn't a core field (`full_name`, `email`, `phone`, `source`, `form_name`) is automatically treated as a custom field and forwarded to GoHighLevel — so a new landing page with different fields doesn't need a code change.
- **No framework required.** A tiny PSR-4-style autoloader replaces Composer. This mirrors real deployment constraints — a lot of lead-gen landing pages still live on shared hosting (GoDaddy, cPanel) where Composer/SSH access isn't guaranteed.
- **Source + tag attribution baked in.** Every lead is tagged with its source and form name in GoHighLevel automatically, so downstream workflows and reporting can filter by campaign without manual tagging.

## Architecture

```
Landing page form (public/index.html)
        │  POST
        ▼
public/api/submit.php
        │
        ▼
   LeadCapture::handle()
        │
        ├─► Validator            (required fields, phone format, honeypot spam check)
        ├─► LeadRepository        → MySQL (always succeeds first)
        ├─► GoHighLevelClient     → GHL contact upsert + custom fields + tags (best-effort)
        └─► Notifier              → internal email alert
```

Admin dashboard (`/admin`) reads straight from MySQL — it doesn't depend on GHL being reachable.

## Stack

PHP 8.1+ · MySQL 8 · vanilla JS (no build step) · GoHighLevel API v2

## Setup

1. Clone the repo and create a MySQL database.
2. Import the schema:
   ```bash
   mysql -u your_user -p your_database < database/schema.sql
   ```
3. Copy the config template and fill in real values:
   ```bash
   cp config/config.example.php config/config.php
   ```
4. Point your web server's document root at `/public`, or run PHP's built-in server for local testing:
   ```bash
   php -S localhost:8000 -t public
   ```
5. Open `http://localhost:8000` for the demo lead form, or `http://localhost:8000/../admin/login.php` for the dashboard (demo login: `demo` / `demo1234` — change this immediately if you deploy it anywhere real).

## GoHighLevel setup

You'll need a **Private Integration Token** (or API key) and your **Location ID** from your GHL sub-account — add them to `config/config.php`. The client uses the `/contacts/upsert` endpoint, so re-submitting the same email updates the existing contact instead of duplicating it.

## What I'd add next

- A cron-driven retry queue for leads where `ghl_synced = 0`
- Rate limiting on the public endpoint
- CSV export from the admin dashboard

## License

MIT — see [LICENSE](LICENSE).
