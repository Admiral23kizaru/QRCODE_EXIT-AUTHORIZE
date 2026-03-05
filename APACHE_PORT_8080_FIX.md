# Apache Port 8080 Configuration Fix Guide

## 🚨 Problem
Cannot access `10.0.0.45:8080/QRCODE_EXIT/scan/scan-exit.php` from network devices.

## ✅ Solution Steps

### Step 1: Configure Apache to Listen on Port 8080

**File**: `C:\xampp\apache\conf\httpd.conf`

1. Open the file in a text editor (as Administrator)
2. Find the line:
   ```
   Listen 80
   ```
3. Change it to:
   ```
   Listen 0.0.0.0:8080
   ```
   **IMPORTANT**: Use `0.0.0.0` (all interfaces), NOT `127.0.0.1` or `localhost`

4. If you want to keep port 80 AND add 8080, add a new line:
   ```
   Listen 0.0.0.0:80
   Listen 0.0.0.0:8080
   ```

### Step 2: Configure Virtual Host for Port 8080

**File**: `C:\xampp\apache\conf\extra\httpd-vhosts.conf`

1. Open the file
2. Add or modify the VirtualHost section:
   ```apache
   <VirtualHost *:8080>
       ServerName localhost
       DocumentRoot "C:/xampp/htdocs"
       <Directory "C:/xampp/htdocs">
           Options Indexes FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

3. Make sure the file includes this line (usually at the top):
   ```apache
   NameVirtualHost *:8080
   ```

### Step 3: Configure Windows Firewall

1. Open **Windows Defender Firewall**
2. Click **Advanced settings**
3. Click **Inbound Rules** → **New Rule**
4. Select **Port** → Click **Next**
5. Select **TCP** and enter port **8080** → Click **Next**
6. Select **Allow the connection** → Click **Next**
7. Check all profiles (Domain, Private, Public) → Click **Next**
8. Name it **"Apache Port 8080"** → Click **Finish**

### Step 4: Restart Apache

1. Open **XAMPP Control Panel**
2. Click **Stop** on Apache
3. Wait 5 seconds
4. Click **Start** on Apache
5. Check that it shows **"Running"** status
6. Check that port shows **"8080"** (or "80, 8080")

### Step 5: Verify Configuration

**Run in Command Prompt (as Administrator):**
```cmd
netstat -an | findstr :8080
```

**Expected Output:**
```
TCP    0.0.0.0:8080           0.0.0.0:0              LISTENING
```

If you see `127.0.0.1:8080` instead of `0.0.0.0:8080`, Apache is only listening on localhost and won't accept network connections.

### Step 6: Test Access

1. **From same computer:**
   - Open browser: `http://10.0.0.45:8080/QRCODE_EXIT/debug/apache-check.php`

2. **From mobile device (same network):**
   - Open browser: `http://10.0.0.45:8080/QRCODE_EXIT/auth/login.php`

3. **Test QR code:**
   - Scan QR code from kiosk display
   - Should redirect correctly

## 🔍 Diagnostic Commands

### Check Apache Status
```cmd
netstat -an | findstr :8080
tasklist | findstr httpd
```

### Check Apache Error Log
**File**: `C:\xampp\apache\logs\error.log`

Look for errors related to:
- Port binding
- Virtual host configuration
- Permission issues

### Test Connection
```cmd
curl http://10.0.0.45:8080/QRCODE_EXIT/debug/apache-check.php
```

## ❌ Common Mistakes

1. **Using `127.0.0.1:8080` instead of `0.0.0.0:8080`**
   - Apache will only accept localhost connections
   - Network devices cannot connect

2. **Forgetting to restart Apache**
   - Changes in httpd.conf require restart

3. **Firewall blocking port 8080**
   - Windows Firewall must allow inbound connections

4. **Virtual host not configured**
   - Apache needs VirtualHost for port 8080

5. **Wrong DocumentRoot path**
   - Must point to `C:/xampp/htdocs`

## ✅ Verification Checklist

- [ ] `httpd.conf` has `Listen 0.0.0.0:8080`
- [ ] `httpd-vhosts.conf` has VirtualHost for port 8080
- [ ] Windows Firewall allows port 8080
- [ ] Apache is running in XAMPP Control Panel
- [ ] `netstat` shows `0.0.0.0:8080` (not `127.0.0.1:8080`)
- [ ] Can access from localhost: `http://localhost:8080/QRCODE_EXIT/`
- [ ] Can access from network: `http://10.0.0.45:8080/QRCODE_EXIT/`
- [ ] QR code works from mobile device

## 🆘 If Still Not Working

1. **Check Apache Error Log:**
   ```
   C:\xampp\apache\logs\error.log
   ```

2. **Check if another service is using port 8080:**
   ```cmd
   netstat -ano | findstr :8080
   ```

3. **Try different port (e.g., 8081):**
   - Change `Listen 0.0.0.0:8081` in httpd.conf
   - Update `APP_ENV` or port in `config/security.php`

4. **Run diagnostic tool:**
   ```
   http://10.0.0.45:8080/QRCODE_EXIT/debug/apache-check.php
   ```

## 📝 Quick Reference

**Apache Config File**: `C:\xampp\apache\conf\httpd.conf`
**Virtual Host File**: `C:\xampp\apache\conf\extra\httpd-vhosts.conf`
**Error Log**: `C:\xampp\apache\logs\error.log`
**Access Log**: `C:\xampp\apache\logs\access.log`

**Required Listen Directive**: `Listen 0.0.0.0:8080`
**Required VirtualHost**: `<VirtualHost *:8080>`



