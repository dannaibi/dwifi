# D.WIFI on MikroTik `hAP ax3` (RouterOS 7.25.3 Container) — Zero Computer, ₦0/mo VPS

Run the **entire D.WIFI Laravel platform** (Captive Portal, Admin Console, Cashier POS, Analytics, 3D Topology, QR Vouchers, Queue Worker, Auto-Expiry & Nightly Backups) **directly inside your `hAP ax3`** using a **USB 3.0 drive**!

- **RAM usage:** ~110–140 MB out of 1,024 MB (`hAP ax3` stays cool and fast)
- **Offline continuity:** Works 100% even if Starlink/ISP goes completely down
- **Optional live Paystack + remote admin:** Free **Cloudflare Tunnel (`cloudflared`)** container (~25 MB RAM, ₦0/month)

---

## Prerequisites
1. **Good USB 3.0 Flash Drive or Mini SSD** (32–64 GB, e.g. SanDisk Ultra / Samsung FIT) plugged into the `hAP ax3` USB 3.0 port.
2. **RouterOS `container-7.25.3-arm64.npk`** downloaded from `https://mikrotik.com/download` (**Extra Packages → ARM64 → matching exact version `7.25.3`**).
3. **Physical access** to the `hAP ax3` (needed once to confirm enabling Container Mode).
4. **Docker Desktop** on your Windows PC **just once** to build the `.tar` image (after uploading to the `hAP ax3`, you never need the PC again!).

---

## Step 1 — Build the ARM64 Container Image (One-Time on PC)

Open PowerShell inside `c:\xampp\htdocs\dwifi`:

```powershell
docker buildx build --platform linux/arm64 `
  -f deploy/mikrotik-container/Dockerfile `
  -t dwifi-hapax3:latest `
  --output type=docker,dest=dwifi-hapax3-arm64.tar .
```

*(Alternatively, push to Docker Hub / GHCR with `--push` if you prefer pulling directly on the router.)*

---

## Step 2 — Enable RouterOS 7 Containers & Format USB 3.0 Drive

> **First:** Back up your router! In WinBox Terminal: `/export file=pre-container-backup` and download it.

1. Upload **`container-7.25.3-arm64.npk`** to the router's root in **WinBox → Files** and reboot:
   ```routeros
   /system reboot
   ```
2. After reboot, enable Container Mode:
   ```routeros
   /system device-mode update container=yes
   ```
   **RouterOS will ask you to press the physical Mode/Reset button (or power-cycle) within 5 minutes.** Do that once to confirm.
3. Format your plugged-in USB drive (`usb1`) as **`ext4`** (all data on that USB stick will be erased!):
   ```routeros
   /disk print
   /disk format-drive usb1 file-system=ext4 label=dwifi-usb
   ```

---

## Step 3 — Create Container Network, Firewall & Walled Garden on `hAP ax3`

Run these exact commands in WinBox Terminal (tailored to your live `hAP ax3` setup):

```routeros
# 1. Create container bridge & virtual Ethernet for D.WIFI
/interface bridge add name=bridge-containers comment="D.WIFI Containers"
/ip address add address=172.17.0.1/24 interface=bridge-containers comment="Container Gateway"

/interface veth add name=veth-dwifi address=172.17.0.2/24 gateway=172.17.0.1
/interface bridge port add bridge=bridge-containers interface=veth-dwifi

# 2. NAT outbound container traffic (for Paystack API / Cloudflare Tunnel)
/ip firewall nat add chain=srcnat src-address=172.17.0.0/24 action=masquerade comment="NAT D.WIFI Containers"

# 3. Allow D.WIFI container to talk to MikroTik API internally (172.17.0.1:8728)
/ip firewall filter add chain=input action=accept in-interface=bridge-containers src-address=172.17.0.2 protocol=tcp dst-port=8728 place-before=0 comment="Allow D.WIFI Container API"
/ip service set api address=172.17.0.2/32,192.168.88.0/24 disabled=no

# 4. Rotate your API password (recommended!)
/user set phpnuxbill password="NEW_STRONG_API_PASSWORD"

# 5. Allow unauthenticated Hotspot Wi-Fi phones to load D.WIFI Captive Portal (172.17.0.2:80)
/ip hotspot walled-garden ip add action=accept dst-address=172.17.0.2 dst-port=80 protocol=tcp comment="D.WIFI On-Router Portal"
```

---

## Step 4 — Upload & Start the D.WIFI Container on USB

1. Upload **`dwifi-hapax3-arm64.tar`** to **`usb1/`** via SFTP/WinBox.
2. Configure environment variables, persistent USB mount, and start the container:

```routeros
# Environment variables (persisted safely in usb1/dwifi-data/.env on first boot)
/container/envs add list=dwifi-env key=DWIFI_ROUTER_DRIVER value=routeros
/container/envs add list=dwifi-env key=MIKROTIK_HOST value=172.17.0.1
/container/envs add list=dwifi-env key=MIKROTIK_PORT value=8728
/container/envs add list=dwifi-env key=MIKROTIK_USER value=phpnuxbill
/container/envs add list=dwifi-env key=MIKROTIK_PASS value="NEW_STRONG_API_PASSWORD"
/container/envs add list=dwifi-env key=DWIFI_PORTAL_URL value="http://172.17.0.2"
/container/envs add list=dwifi-env key=DWIFI_SUPPORT_PHONE value="+234 800 000 0000"

# Persistent USB volume for SQLite DB, logo, receipts & nightly backups
/container/mounts add list=dwifi-data src=usb1/dwifi-data dst=/data

# Import container onto USB drive & auto-start on every router reboot
/container/config set registry-url=https://ghcr.io memory-high=250.0MiB tmpdir=usb1/tmp
/container/add remote-image=ghcr.io/dannaibi/dwifi-hapax3:latest \
    interface=veth-dwifi \
    root-dir=usb1/dwifi-root \
    mountlists=dwifi-data \
    envlists=dwifi-env \
    start-on-boot=yes \
    logging=yes \
    comment="D.WIFI Platform"

# Watch until status changes from 'extracting' to 'stopped', then start it:
/container/print
/container/start 0
```

3. Upload **`deploy/mikrotik-container/hotspot-login-container.html`** renamed to **`login.html`** into your router's **`hotspot/`** folder.
4. Connect a phone to **`D.WIFI`** Wi-Fi:
   - Captive Portal loads instantly at **`http://172.17.0.2/portal`**
   - Admin Console & Cashier POS accessible on LAN at **`http://172.17.0.2/login`**
   - **You can now turn off your Windows PC completely!**

---

## Step 5 (Optional, ₦0/month) — Free HTTPS, Live Paystack & Remote Access via Cloudflare Tunnel

Want **Paystack online payments** and **remote admin access from anywhere** (`https://wifi.yourdomain.com`) with **₦0 monthly VPS fees**?

1. Create a free tunnel in **Cloudflare Zero Trust → Networks → Tunnels**:
   - Point Public Hostname `wifi.yourdomain.com` → Service **`http://172.17.0.2:80`**
   - Copy your tunnel token (`TUNNEL_TOKEN`).
2. Add a second tiny container (`cloudflared`, ~25 MB RAM) on your `hAP ax3`:

```routeros
/interface veth add name=veth-cf address=172.17.0.3/24 gateway=172.17.0.1
/interface bridge port add bridge=bridge-containers interface=veth-cf

/container envs add name=cf-env key=TUNNEL_TOKEN value="<PASTE_CLOUDFLARE_TUNNEL_TOKEN>"
/container config set registry-url=https://registry-1.docker.io

/container add remote-image=cloudflare/cloudflared:latest \
    interface=veth-cf \
    root-dir=usb1/cf-root \
    envlist=cf-env \
    cmd="tunnel --no-autoupdate run" \
    start-on-boot=yes \
    comment="Cloudflare Tunnel for D.WIFI"

/container start 1
```

3. Add Paystack domains to Walled Garden:
```routeros
/ip hotspot walled-garden add action=allow dst-host=*.paystack.com comment="Paystack"
/ip hotspot walled-garden add action=allow dst-host=*.paystack.co comment="Paystack API"
/ip hotspot walled-garden add action=allow dst-host=checkout.paystack.com comment="Paystack Checkout"
```
4. Set your Paystack Webhook URL to **`https://wifi.yourdomain.com/webhooks/paystack`** and add your Paystack keys to `/usb1/dwifi-data/.env`.

---

## Safety & Maintenance Tips
- Put your **`hAP ax3` on a mini UPS** so sudden power loss never interrupts USB `ext4` writes.
- Download backups periodically from **Admin → Backups** (nightly snapshots save automatically inside `/usb1/dwifi-data/storage/app/backups/`).
- Change all 4 default staff passwords right after first login!
