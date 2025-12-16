# 🚀 Quick Start Guide - Label Factory PWA

Get started with the Label Factory in 5 minutes!

---

## ⚡ Fastest Setup (Development)

### 1. Start Local PHP Server

```bash
cd /path/to/label-factory
php -S localhost:8000
```

### 2. Open in Browser

Visit: **http://localhost:8000**

That's it! The app is now running locally.

---

## 📋 Production Setup Checklist

### Required Steps

- [ ] **Install on web server** (Apache/Nginx with PHP 8+)
- [ ] **Enable HTTPS** (required for PWA installation)
- [ ] **Verify PHP extensions**: GD, cURL, mbstring
- [ ] **Create PWA icons** (replace placeholder files)
- [ ] **Get OCR.space API key** (free at https://ocr.space/ocrapi)
- [ ] **Configure API keys** in `api/ocr.php`
- [ ] **Test PWA installation** on mobile device

### Optional Steps

- [ ] Configure PrestaShop API integration
- [ ] Set up custom domain
- [ ] Enable gzip compression
- [ ] Configure SSL certificate
- [ ] Add Google Analytics (if needed)

---

## 🔑 API Keys Setup

### 1. OCR.space (Free - 25k/month)

**Get your key:**
1. Visit https://ocr.space/ocrapi
2. Sign up (free, no credit card)
3. Copy your API key

**Configure:**
Edit `api/ocr.php` line 11:
```php
define('OCR_API_KEY', 'YOUR_KEY_HERE');
```

### 2. LibreTranslate (No key needed!)

LibreTranslate is free and unlimited. No configuration needed.

### 3. PrestaShop (Optional)

**Get your key:**
1. PrestaShop Admin → Advanced Parameters → Webservice
2. Create new API key with read permissions

**Configure:**
Edit `api/product-search.php` lines 10-11:
```php
define('PS_API_URL', 'https://your-shop.com/api');
define('PS_API_KEY', 'YOUR_PRESTASHOP_KEY');
```

---

## 📱 Install as Mobile App

### Android (Chrome)

1. Open app in Chrome
2. Tap menu (⋮) → "Install app" or "Add to Home screen"
3. Confirm installation
4. App icon appears on home screen

### iOS (Safari)

1. Open app in Safari
2. Tap Share button 🔼
3. Scroll and tap "Add to Home Screen"
4. Name: "Label Factory"
5. Tap "Add"

---

## 🎨 Create PWA Icons

### Required Sizes

- **192×192 pixels** (`assets/images/icon-192.png`)
- **512×512 pixels** (`assets/images/icon-512.png`)

### Design Guidelines

- **Format**: PNG with transparency
- **Colors**: #1976D2 (blue) background, white foreground
- **Content**: Label/tag icon with "LF" or "4 CARS" text
- **Padding**: 10% safe area around edges

### Quick Icon Generator

Use online tools:
- https://www.pwabuilder.com/imageGenerator
- https://realfavicongenerator.net/
- Canva (free templates)

---

## ✅ Test Checklist

### Desktop Testing

```bash
# 1. Open browser DevTools (F12)
# 2. Application tab → Manifest
✓ manifest.json loads
✓ Icons display correctly

# 3. Application tab → Service Workers
✓ Service Worker registered
✓ Status: "activated and running"

# 4. Test functionality
✓ Upload image (test with sample packaging photo)
✓ OCR processes successfully
✓ Translation works
✓ PDF downloads correctly
✓ PDF opens with correct dimensions (68×38 mm)
```

### Mobile Testing

```bash
✓ Responsive design works on small screens
✓ Camera access works
✓ Photos upload successfully
✓ PWA installs correctly
✓ Offline mode works (airplane mode)
✓ PDF downloads to device
```

---

## 🐛 Common Issues & Solutions

### ❌ "Service Worker registration failed"

**Cause**: Not served over HTTPS
**Solution**: Use HTTPS or localhost for development

### ❌ "OCR processing failed"

**Cause**: Invalid API key or quota exceeded
**Solution**:
- Check API key in `api/ocr.php`
- Verify monthly quota at https://ocr.space/ocrapi/account

### ❌ "PDF shows garbled characters"

**Cause**: Slovak diacritics encoding issue
**Solution**: Ensure `utf8_decode()` is used in PDF generation (already implemented)

### ❌ "Cannot upload photos"

**Cause**: PHP upload limits too low
**Solution**: Edit `php.ini`:
```ini
upload_max_filesize = 10M
post_max_size = 10M
```
Restart web server.

### ❌ "PrestaShop products not found"

**Cause**: API disabled or wrong credentials
**Solution**:
- Check PrestaShop Webservice is enabled
- Verify API key has read permissions
- Test API URL directly in browser

---

## 📂 File Permissions (Linux/Apache)

```bash
# Set correct ownership
sudo chown -R www-data:www-data /var/www/html/label-factory

# Set directory permissions
sudo find /var/www/html/label-factory -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/html/label-factory -type f -exec chmod 644 {} \;

# Make API files executable
sudo chmod 755 /var/www/html/label-factory/api/*.php
```

---

## 🌐 HTTPS Setup (Let's Encrypt)

```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-apache

# Get certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal
sudo certbot renew --dry-run
```

---

## 📊 Monitor API Usage

### OCR.space

Check usage at: https://ocr.space/ocrapi/account

**Free tier limits:**
- 25,000 requests/month
- Max 1MB per image
- 500 requests/day

If exceeded, consider:
- Self-hosted Tesseract.js
- Paid OCR.space plan ($9/month)
- Cloud Vision API (Google)

---

## 🔄 Update Workflow

```bash
# Pull latest changes
git pull origin main

# Clear browser cache
# Chrome DevTools → Application → Clear storage

# Restart PHP server (if using php -S)
# Ctrl+C then re-run: php -S localhost:8000

# Test new features
```

---

## 📞 Getting Help

**Documentation**: See `README.md` for detailed docs

**Issue**: Check GitHub issues or contact developer

**Email**: info@4cars.sk

---

## ✨ You're all set!

Visit your app at:
- **Local**: http://localhost:8000
- **Production**: https://your-domain.com/label-factory

Happy labeling! 🏷️
