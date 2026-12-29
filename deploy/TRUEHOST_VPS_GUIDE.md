# D.WIFI — 100% Computer-Free Truehost Linux VPS Deployment Guide

This guide deploys **D.WIFI** onto a **Truehost Ubuntu 24.04 LTS VPS** and connects it securely to your **MikroTik `hAP ax3` (RouterOS 7.25.3)** over **WireGuard VPN**, so you need **zero computer on-site** and can manage everything from your phone/tablet.

---

## Architecture Overview

```text
Customer Phone ──► D.WIFI APs ──► MikroTik hAP ax3 (10.10.0.1/22, WireGuard 10.99.0.2)
                                          │
                           Encrypted WireGuard VPN (UDP 51820)
                                          │
                                          ▼
                           Truehost Ubuntu VPS (WireGuard 10.99.0.1)
                           https://wifi.yourdomain.com
                           Nginx + PHP-FPM (OPcache) + MariaDB
                           Supervisor (queue:work + schedule:work)
                           Paystack Webhook: /webhooks/paystack
```

- **RouterOS API (`8728`) is NEVER exposed to the public internet.** It is reachable **only** from `10.99.0.1` inside the encrypted WireGuard tunnel.
- Recommended Truehost VPS spec: **2 vCPU, 2–4 GB RAM, Ubuntu 24.04 LTS, SSD**.

---

## Step 1 — DNS & Initial VPS Prep

1. In your domain DNS panel, add an **`A` record**:
   - Host: `wifi` (or `@`)
   - Value: `<YOUR_VPS_PUBLIC_IP>`
2. SSH into your Truehost VPS as `root` and install the stack:

```bash
apt update && apt upgrade -y
apt install -y nginx mariadb-server wireguard supervisor certbot python3-certbot-nginx unzip git curl ufw \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-curl php8.3-zip php8.3-gd php8.3-opcache

# Install Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
```

3. Enable firewall (UFW) — **SSH, HTTP, HTTPS, and WireGuard only**:

```bash
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 51820/udp
ufw --force enable
```

---

## Step 2 — Create Production Database

```bash
mysql -u root <<'SQL'
CREATE DATABASE dwifi_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dwifi_user'@'localhost' IDENTIFIED BY 'REPLACE_WITH_STRONG_DB_PASSWORD';
GRANT ALL PRIVILEGES ON dwifi_platform.* TO 'dwifi_user'@'localhost';
FLUSH PRIVILEGES;
SQL
```

---

## Step 3 — Deploy D.WIFI Application

1. Upload this project (`c:\xampp\htdocs\dwifi`) via Git or SFTP/SCP to **`/var/www/dwifi`** (do **not** upload `.env`, `vendor/`, or `storage/logs/*`).
2. Install dependencies, configure `.env`, and optimize:

```bash
cd /var/www/dwifi
cp deploy/env.production.example .env
nano .env   # Fill APP_URL, DWIFI_PORTAL_URL, DB_PASSWORD, PAYSTACK keys

composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan storage:link
php artisan migrate --force
php artisan db:seed --force   # First deploy only!
php artisan optimize

chown -R www-data:www-data /var/www/dwifi/storage /var/www/dwifi/bootstrap/cache
chmod -R 775 /var/www/dwifi/storage /var/www/dwifi/bootstrap/cache
```

3. Copy the custom logo if not already included:
   - Ensure `/var/www/dwifi/storage/app/public/branding/dwifi-logo.png` and `/var/www/dwifi/public/favicon.png` exist.

---

## Step 4 — Nginx, HTTPS (Free Let's Encrypt SSL) & Supervisor

```bash
# 1. Nginx site
cp /var/www/dwifi/deploy/nginx-dwifi.conf /etc/nginx/sites-available/dwifi
sed -i 's/wifi.yourdomain.com/YOUR_ACTUAL_DOMAIN/g' /etc/nginx/sites-available/dwifi
ln -sf /etc/nginx/sites-available/dwifi /etc/nginx/sites-enabled/dwifi
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

# 2. Free HTTPS certificate
certbot --nginx -d YOUR_ACTUAL_DOMAIN --non-interactive --agree-tos -m you@yourdomain.com

# 3. 24/7 Queue Worker & Scheduler (expiry, session sync, nightly backups)
cp /var/www/dwifi/deploy/supervisor-dwifi.conf /etc/supervisor/conf.d/dwifi.conf
supervisorctl reread
supervisorctl update
supervisorctl status
```

---

## Step 5 — WireGuard VPN Tunnel (VPS ↔ MikroTik `hAP ax3`)

### 5A. On the Truehost VPS
Generate VPS WireGuard keys:
```bash
wg genkey | tee /etc/wireguard/vps_private.key | wg pubkey > /etc/wireguard/vps_public.key
chmod 600 /etc/wireguard/vps_private.key
cat /etc/wireguard/vps_public.key   # Copy this for MikroTik
```

Create `/etc/wireguard/wg0.conf` (you will paste the MikroTik public key after Step 5B):
```ini
[Interface]
Address = 10.99.0.1/24
ListenPort = 51820
PrivateKey = <PASTE_VPS_PRIVATE_KEY>

[Peer]
PublicKey = <PASTE_MIKROTIK_PUBLIC_KEY>
AllowedIPs = 10.99.0.2/32
```

Enable WireGuard on boot:
```bash
systemctl enable --now wg-quick@wg0
```

### 5B. On Your MikroTik `hAP ax3` (RouterOS 7.25.3 Terminal)
> Always run `/export file=pre-vps-backup` and download a backup first!

```routeros
# 1. Create WireGuard interface & inspect its generated public-key
/interface wireguard add name=wg-dwifi listen-port=13231 comment="D.WIFI Cloud VPN"
/interface wireguard print

# 2. Assign tunnel IP to hAP ax3
/ip address add address=10.99.0.2/24 interface=wg-dwifi comment="D.WIFI VPN"

# 3. Add Truehost VPS as peer (keepalive=25s keeps tunnel alive behind Starlink/NAT!)
/interface wireguard peers add interface=wg-dwifi \
    public-key="<PASTE_VPS_PUBLIC_KEY>" \
    endpoint-address=<YOUR_VPS_PUBLIC_IP> \
    endpoint-port=51820 \
    allowed-address=10.99.0.1/32 \
    persistent-keepalive=25s \
    comment="Truehost VPS"

# 4. Allow RouterOS API ONLY from WireGuard VPS IP (and local LAN while testing)
/ip firewall filter add chain=input action=accept in-interface=wg-dwifi src-address=10.99.0.1 protocol=tcp dst-port=8728 place-before=0 comment="Allow D.WIFI VPS API over WireGuard"
/ip service set api address=10.99.0.1/32,192.168.88.0/24 disabled=no

# 5. Rotate your API password immediately!
/user set phpnuxbill password="NEW_STRONG_API_PASSWORD"
```

### 5C. Verify the Tunnel
From the Truehost VPS:
```bash
ping -c 3 10.99.0.2
```
Once `10.99.0.2` replies:
- Update the router in D.WIFI DB on the VPS (`management_host = '10.99.0.2'`, `api_port = 8728`, and your new rotated password encrypted in `router_credentials`):
```bash
cd /var/www/dwifi
php artisan tinker --execute="
\$r = App\Models\Router::firstOrFail();
\$r->update(['management_host' => '10.99.0.2', 'api_port' => 8728, 'use_tls' => false]);
App\Models\RouterCredential::updateOrCreate(['router_id' => \$r->id], ['username' => 'phpnuxbill', 'encrypted_secret' => 'NEW_STRONG_API_PASSWORD', 'rotated_at' => now('UTC')]);
echo json_encode((new App\Services\Mikrotik\MikrotikService('routeros'))->testConnection(\$r->fresh('credential')), JSON_PRETTY_PRINT);
"
```

---

## Step 6 — Update MikroTik Walled Garden & Captive Portal `login.html`

1. **Allow your Truehost portal + Paystack in Walled Garden** (RouterOS Terminal):
```routeros
# Remove old local PC rule when ready, and allow your HTTPS cloud portal + Paystack
/ip hotspot walled-garden add action=allow dst-host=YOUR_ACTUAL_DOMAIN comment="D.WIFI Cloud Portal"
/ip hotspot walled-garden add action=allow dst-host=*.paystack.com comment="Paystack"
/ip hotspot walled-garden add action=allow dst-host=*.paystack.co comment="Paystack API"
/ip hotspot walled-garden add action=allow dst-host=checkout.paystack.com comment="Paystack Checkout"
/ip hotspot walled-garden add action=allow dst-host=js.paystack.co comment="Paystack JS"
```
2. **Upload `deploy/hotspot-login-cloud.html`**:
   - Replace `wifi.yourdomain.com` inside `deploy/hotspot-login-cloud.html` with your actual domain.
   - Rename it to `login.html` and upload it into your MikroTik **`hotspot/`** folder (replacing the local `192.168.88.252:8000` redirect).

---

## Step 7 — Final Go-Live Checklist
- [ ] **Change all 4 seeded staff passwords** (`admin@dwifi.local`, `cashier@dwifi.local`, `accountant@dwifi.local`, `netadmin@dwifi.local`).
- [ ] **Configure Paystack Webhook** in your Paystack Dashboard → Settings → API Keys & Webhooks:
  - Webhook URL: `https://YOUR_ACTUAL_DOMAIN/webhooks/paystack`
- [ ] Test **1 real phone** on `D.WIFI` Wi-Fi:
  1. Redirects to `https://YOUR_ACTUAL_DOMAIN/portal`
  2. Voucher login grants internet & disconnects at expiry
  3. Online Paystack test purchase issues exactly 1 voucher
- [ ] Unplug your Windows PC completely — verify everything runs 100% computer-free!
