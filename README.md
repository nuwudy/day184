# Day 184

A minimal, mobile-first Progressive Web App (PWA) for a personal 184-day life transformation cycle. Built with **Laravel 12**, **Livewire 3**, **Alpine.js**, **Tailwind CSS**, and **SQLite** (structured with `user_id` foreign keys on every table so it runs effortlessly in local single-user mode now and scales to multi-user SaaS at `day184.com`).

---

## Core Philosophy & 5 Phases

1. **Days 1–14 · The Mirror** — Don't try to be better. Just watch and tap (`+` Quick Log for Time & Money).
2. **Days 15–21 · The Audit** — 14-Day Truth Report highlights your Top 3 Time Drains & Top 3 Money Leaks. Mark tags as *Essential* or *Unnecessary*.
3. **Days 22–88 · First Habits** — Grow unlocks with a cap of **2 active habits** (1 Mental, 1 Physical), each with a **Normal** target and a **Rough Day (Floor)** target.
4. **Days 89–155 · Expansion** — Cap expands to **4 active habits**, plus a side-by-side **Days 1–14 vs. Last 14 Days** Halfway Comparison.
5. **Days 156–184 · Autonomy** — Daily autonomy prompt (*"Did I live like the person I'm becoming today?"*) and printable **Day 184 Proof Report**.

---

## Running Locally on Windows

### Option A: Using Laravel Herd (Recommended)
Since this folder is inside `C:\Users\Admin\Herd\day184`, Herd automatically serves it at:
- `http://day184.test`

### Option B: Using PHP's Built-In Server
```powershell
php artisan serve --host=0.0.0.0 --port=8000
```
Then open `http://localhost:8000` in Chrome or Edge.

> **Installing as a Windows App (PWA):** Open Day 184 in Chrome or Edge, click the **Install** icon in the address bar (or Menu → *Cast, save, and share* → *Install Day 184*).

---

## Accessing Day 184 From Your Android Phone (Same Wi-Fi)

1. Find your Windows PC's local IP address in PowerShell:
   ```powershell
   ipconfig
   ```
   Look for **IPv4 Address** under your Wi-Fi adapter (for example, `192.168.1.42`).

2. Start the server bound to all network interfaces:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   *(If Windows Defender Firewall prompts you, allow access on **Private networks**.)*

3. On your Android phone (connected to the same Wi-Fi), open Chrome and visit:
   ```
   http://192.168.1.42:8000
   ```

4. Tap the **⋮** menu in Chrome → **Add to Home screen** → **Install** to use Day 184 like a native app.

> **Tip:** If you want PWA Service Worker caching & Google OAuth to work seamlessly on Android over HTTPS, you can optionally expose `http://localhost:8000` through a private Tailscale funnel or Cloudflare Tunnel.

---

## Setting Up Google Drive Backup & Sync

Day 184 backs up two files (`day184_data.json` and `day184_backup.sqlite`) into a dedicated `Day184_Backups` folder in your Google Drive using the minimal `drive.file` scope (access only to files created by Day 184).

### Step 1: Create Google Cloud OAuth Credentials
1. Go to [Google Cloud Console](https://console.cloud.google.com/) and create a project (e.g., **Day 184**).
2. Navigate to **APIs & Services → Library**, search for **Google Drive API**, and click **Enable**.
3. Go to **APIs & Services → OAuth consent screen**:
   - Choose **External** (or Internal if using Google Workspace).
   - App name: `Day 184`.
   - Add scope: `https://www.googleapis.com/auth/drive.file`.
   - Under **Test users**, add your own Gmail address.
4. Go to **APIs & Services → Credentials → Create Credentials → OAuth client ID**:
   - Application type: **Web application**.
   - Authorized redirect URI:
     - `http://localhost:8000/settings/google-drive/callback` (or `http://day184.test/settings/google-drive/callback` if using Herd).
5. Copy the **Client ID** and **Client Secret**.

### Step 2: Add Credentials to `.env`
```env
APP_URL=http://localhost:8000
GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/settings/google-drive/callback"
```

### Step 3: Connect & Sync
1. Open **Settings → Google Drive Sync** inside Day 184.
2. Click **Connect Google Drive** and approve access.
3. Click **Sync Now** anytime, or enable **Daily Auto-Sync** (runs automatically once per day on first app open, and can also be triggered via):
   ```powershell
   php artisan day184:sync-drive
   ```
4. To move to another device, click **Restore from Google Drive** in Settings, or use **Download Local JSON Backup** offline.

---

## Testing All 5 Phases Before Your Real Day 1

Open **Settings → Developer Testing Mode**:
- Jump to **Day 1**, **Day 14 (Pulse)**, **Day 15 (Audit)**, **Day 22 (Habits)**, **Day 89 (Halfway)**, **Day 156 (Autonomy)**, or **Day 184 (Proof)**.
- When you are ready to begin your real 184-day run, click **Reset to Real Day 1** to wipe all test logs/habits while keeping your custom tags.

---

## Launching Publicly at `day184.com`

When deploying for multi-user public launch:
1. Set `DAY184_SINGLE_USER=false` in `.env` — standard `/login` and `/register` routes automatically activate.
2. Point `DB_CONNECTION` to PostgreSQL/MySQL if desired (all tables already have indexed `user_id` foreign keys).
3. Update `APP_URL=https://day184.com` and add `https://day184.com/settings/google-drive/callback` in Google Cloud Console.
