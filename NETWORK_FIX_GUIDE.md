# Network Configuration Fix Guide

## ✅ Changes Applied

### 1. Auto-Detection of Server IP
**File**: `config/security.php`

**Before**:
```php
$server_ip = '10.0.0.35'; // Hardcoded - breaks when IP changes
```

**After**:
```php
// Auto-detects server IP with fallback chain:
// 1. SERVER_ADDR (most reliable)
// 2. LOCAL_ADDR
// 3. HTTP_HOST (if IP)
// 4. gethostbyname() (LAN IP detection)
// 5. Fallback to 127.0.0.1
```

### 2. Verified Redirect File
**File**: `scan/scan-exit.php`

✅ Already correct - uses BASE_URL constant
✅ No relative paths
✅ Proper exit after header

### 3. Diagnostic Tool Created
**File**: `debug/network-test.php`

Access at: `http://YOUR_IP:8080/QRCODE_EXIT/debug/network-test.php`

Shows:
- Detected server IP
- BASE_URL configuration
- Network validation checks
- Quick test links

## 🔧 Manual Configuration (If Auto-Detection Fails)

If auto-detection doesn't work, you can manually set the IP:

```php
// In config/security.php, add before BASE_URL definition:
$detected_ip = '10.0.0.45'; // Your actual IP
```

## 📋 Diagnostic Checklist

### Server Requirements
- [ ] Apache is running
- [ ] Apache is listening on port 8080
- [ ] Firewall allows port 8080
- [ ] Project is in `C:\xampp\htdocs\QRCODE_EXIT`

### Network Requirements
- [ ] Network adapter has active connection
- [ ] IPv4 address is assigned (check with `ipconfig`)
- [ ] BASE_URL matches your actual IPv4 address
- [ ] No proxy interfering with connections

### Configuration Verification
- [ ] Run `debug/network-test.php` to verify BASE_URL
- [ ] Check that BASE_URL doesn't contain `localhost` or `127.0.0.1`
- [ ] Verify QR_TARGET_URL is correct
- [ ] Test QR code scanning from mobile device

## 🚨 Common Issues & Solutions

### Issue: "This site can't be reached"
**Causes**:
1. Wrong IP address in BASE_URL
2. Apache not running on port 8080
3. Firewall blocking port 8080
4. Network adapter disconnected

**Solutions**:
1. Run `debug/network-test.php` to see detected IP
2. Check Apache status: `netstat -an | findstr :8080`
3. Check Windows Firewall: Allow port 8080
4. Verify network connection: `ipconfig`

### Issue: QR Code doesn't work on mobile
**Cause**: BASE_URL contains `localhost` or `127.0.0.1`

**Solution**: 
- QR codes MUST use LAN IP (e.g., `10.0.0.45`)
- Mobile devices can't access `localhost` from your computer
- Use `debug/network-test.php` to verify BASE_URL

### Issue: IP changes frequently
**Solution**: 
- Auto-detection now handles this automatically
- Or configure static IP on your network adapter

## 🔍 Testing Steps

1. **Check Apache Status**:
   ```cmd
   netstat -an | findstr :8080
   ```
   Should show: `0.0.0.0:8080` or `:::8080`

2. **Check Your IP**:
   ```cmd
   ipconfig
   ```
   Look for IPv4 Address under active adapter

3. **Test BASE_URL**:
   - Open: `http://YOUR_IP:8080/QRCODE_EXIT/debug/network-test.php`
   - Verify BASE_URL matches your IP
   - Check validation results

4. **Test QR Code**:
   - Generate QR code from kiosk display
   - Scan with mobile device
   - Should redirect to exit form

5. **Test from Mobile**:
   - Open browser on phone
   - Navigate to: `http://YOUR_IP:8080/QRCODE_EXIT/auth/login.php`
   - Should load login page

## 🛡️ Security Notes

- Auto-detection prevents hardcoded IP issues
- QR codes always use LAN IP (never localhost)
- BASE_URL is consistent across all files
- Diagnostic file should be removed in production

## 📝 Next Steps

1. Run `debug/network-test.php` to verify configuration
2. Test QR code scanning from mobile device
3. Verify all redirects work correctly
4. Check Apache error logs if issues persist

## 🔗 Quick Links

- Diagnostic: `http://YOUR_IP:8080/QRCODE_EXIT/debug/network-test.php`
- Login: `http://YOUR_IP:8080/QRCODE_EXIT/auth/login.php`
- Kiosk: `http://YOUR_IP:8080/QRCODE_EXIT/scan/kiosk-display.php`
- Scan Exit: `http://YOUR_IP:8080/QRCODE_EXIT/scan/scan-exit.php`

Replace `YOUR_IP` with your actual IPv4 address (e.g., `10.0.0.45`)



