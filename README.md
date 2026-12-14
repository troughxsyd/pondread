# Pond & Tank Biomass Tracker (Hostinger + GitHub Edition)

Web application and lightweight PHP JSON backend preloaded with the **25/08/2026** pond and tank biomass ledger (**103,500 fish / 33,493 kg** across Ponds 1–9 and Tanks T1–T10).

## Why This Works Natively on Hostinger
Unlike a browser-only preview, this repository includes `api.php`, which runs out of the box on every Hostinger Web, Cloud, or Agency hosting plan:
- **Shared Live Data:** Anyone opening your Hostinger URL sees and edits the same live pond readings, morning D.O., `% Feed`, and stock transfers.
- **Git Redeploy Safe:** `api.php` stores live JSON data and daily backups one level above `public_html` (`../pond_readings_storage/`) whenever permitted, so pushing future UI updates from GitHub to Hostinger will **not** overwrite your live pond readings.
- **Optional Edit PIN:** Open `config.php` and set `define('EDIT_PIN', '1234');` if you want team members to enter a PIN before saving edits.
- **Optional Google Sheets Mirroring:** If you also want edits mirrored to a Google Sheet, paste `google-apps-script/Code.gs` into a Google Sheet's Apps Script project, deploy as a Web App, and paste its `/exec` URL into **Sync & PIN** in the dashboard.

## Deploy via GitHub to Hostinger (Auto-Deploy on Every Push)

1. **Create a GitHub Repository**
   - Create a new repository on GitHub (public or private) and upload/push all files in this package to the `main` branch:
     ```bash
     git init
     git add .
     git commit -m "Initial Pond & Tank Biomass Tracker"
     git branch -M main
     git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPO.git
     git push -u origin main
     ```

2. **Connect GitHub in Hostinger hPanel**
   - Log in to **Hostinger hPanel** -> **Websites** -> click **Manage** next to your domain.
   - In the left sidebar, open **Advanced -> Git**.
   - Click **Connect with GitHub** and authorize the Hostinger GitHub app for your repository.
   - Select your repository and branch (`main`).
   - Choose your **Deploy directory**:
     - Leave as `public_html` to publish at `https://yourdomain.com/`, **or**
     - Click **Change** and set `public_html/ponds` to publish at `https://yourdomain.com/ponds/` without touching your existing homepage.
   - Click **Deploy**.

Every future `git push` to `main` automatically deploys to Hostinger via webhook.
