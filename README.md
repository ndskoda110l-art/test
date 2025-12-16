# Label Factory PWA
### Multilingual Product Label Generator for 4 CARS s.r.o.

Progressive Web App for generating Slovak/multilingual product labels (68×38 mm) with OCR text recognition and automatic translation.

---

## 🎯 Features

- **📱 Mobile-First PWA** - Installable, offline-capable web application
- **📸 Camera Integration** - Capture text from packaging (max 3 photos)
- **🔍 OCR Processing** - Automatic text recognition using OCR.space API
- **🌐 Multi-Language Translation** - Translate to SK/CZ/EN/HU/RO/DE using LibreTranslate
- **📄 PDF Generation** - Export labels in exact 68×38 mm format with Slovak diacritics
- **📊 Batch Export** - Generate A4 sheets with multiple labels (3×7 grid)
- **⚠️ Chemical Detection** - Auto-detect CLP/chemical products
- **💾 Local History** - Save labels to browser localStorage (no database required)
- **✅ Compliance** - Mandatory importer info: 4 CARS s.r.o., Dobronivská cesta 1642/6, 96001 Zvolen

---

## 🛠️ Tech Stack

| Component | Technology |
|-----------|-----------|
| **Frontend** | Vanilla JavaScript (ES6+), HTML5, CSS3 |
| **Backend** | PHP 8.x |
| **OCR** | OCR.space API (free 25k/month) |
| **Translation** | LibreTranslate API (free unlimited) |
| **PDF** | FPDF library with UTF-8 support |
| **Storage** | Browser localStorage (no database) |
| **PWA** | Service Worker, Web App Manifest |

---

## 📦 Installation

### Prerequisites
- PHP 8.0 or higher
- Web server (Apache/Nginx)
- PHP GD extension (for image processing)
- PHP cURL extension (for API calls)
- Modern web browser with PWA support

### Setup Steps

1. **Clone or download** this repository to your web server:
   ```bash
   cd /var/www/html
   git clone <repository-url> label-factory
   cd label-factory
   ```

2. **Configure API Keys** (optional):

   Edit `/api/ocr.php` and update the OCR.space API key:
   ```php
   define('OCR_API_KEY', 'YOUR_OCR_SPACE_API_KEY');
   ```

   Get your free API key at: https://ocr.space/ocrapi

3. **Configure PrestaShop Integration** (optional):

   Edit `/api/product-search.php` and update:
   ```php
   define('PS_API_URL', 'https://your-shop.com/api');
   define('PS_API_KEY', 'YOUR_PRESTASHOP_API_KEY');
   ```

4. **Set correct file permissions**:
   ```bash
   chmod 755 api/
   chmod 644 api/*.php
   chmod 755 lib/
   chmod 644 lib/fpdf.php
   ```

5. **Create PWA icons**:
   - Replace `assets/images/icon-192.png.placeholder` with actual 192×192 PNG icon
   - Replace `assets/images/icon-512.png.placeholder` with actual 512×512 PNG icon
   - Use your company branding colors

6. **Access the application**:
   Open in browser: `http://your-domain.com/label-factory/`

---

## 🚀 Usage

### Mobile Installation
1. Open the app in Chrome/Safari on mobile
2. Tap "Add to Home Screen" when prompted
3. App icon will appear on your home screen

### Desktop Installation
1. Open the app in Chrome/Edge
2. Click the "Install" icon in the address bar
3. App will open in standalone window

### Creating a Label

**Step 1: Product Selection**
- Scan barcode/EAN OR enter manually
- System fetches from PrestaShop if configured
- Manual entry available as fallback

**Step 2: Capture Text**
- Take 1-3 photos of packaging text
- Images auto-optimized (max 2MB, JPEG 85%)
- Click "Process OCR" to extract text

**Step 3: Translation**
- Select target language (SK/CZ/EN/HU/RO/DE)
- Click "Translate"
- Original + translated text shown

**Step 4: Edit Label**
- Review auto-populated fields
- Edit product name, purpose, instructions, warnings
- Character limits prevent overflow
- Confirm accuracy (mandatory checkbox)

**Step 5: Export**
- Preview label (1:1 scale)
- Export single PDF or A4 batch
- Save to history for reuse

---

## 📐 Label Specifications

### Dimensions
- **Size**: 68 × 38 mm (exact)
- **Format**: PDF
- **Fonts**: Helvetica (supports Slovak diacritics: ľ, š, č, ť, ž)

### Mandatory Content
Every label MUST include:
```
4 CARS s.r.o.
Dobronivská cesta 1642/6
96001 Zvolen
info@4cars.sk
```

### Batch Layout (A4)
- **Grid**: 3 columns × 7 rows
- **Total labels**: 21 per sheet
- **Margins**: 5mm
- **Spacing**: 2mm between labels

---

## 🔧 Configuration

### API Settings

**OCR.space** (free tier)
- Limit: 25,000 requests/month
- No credit card required
- Register at: https://ocr.space/ocrapi

**LibreTranslate** (free unlimited)
- No API key required
- Public instance: https://libretranslate.com
- Self-hosted option available

**PrestaShop** (optional)
- Requires API key from your shop
- Used for product lookup by EAN
- Falls back to manual entry if unavailable

### Image Processing
- **Max size**: 2MB per image
- **Max width**: 2000px (auto-resize)
- **Format**: JPEG at 85% quality
- **Preprocessing**: Grayscale, contrast enhancement, sharpening

---

## 🧪 Testing

### PWA Installation
1. Open Chrome DevTools → Application → Manifest
2. Verify manifest.json loads correctly
3. Check Service Worker registration
4. Test "Add to Home Screen" functionality

### Offline Mode
1. Install PWA
2. Disconnect from internet
3. UI should still load (cached)
4. API calls will show "Offline" error

### PDF Export
1. Create a test label with Slovak text: "Čistič škvrn – ľahko použiteľný"
2. Export PDF
3. Verify Slovak diacritics render correctly
4. Check dimensions: 68 × 38 mm

---

## 📱 Browser Support

| Browser | Version | PWA Install | Offline |
|---------|---------|-------------|---------|
| Chrome (Mobile) | 90+ | ✅ | ✅ |
| Chrome (Desktop) | 90+ | ✅ | ✅ |
| Safari (iOS) | 14+ | ✅ | ✅ |
| Edge | 90+ | ✅ | ✅ |
| Firefox | 100+ | ⚠️ Limited | ✅ |

---

## 🔒 Security & Privacy

- **No database**: All data stored in browser localStorage
- **No user tracking**: No analytics or cookies
- **API calls**: Only to OCR.space and LibreTranslate (HTTPS)
- **Image processing**: Images sent to OCR API, then deleted
- **Local storage**: User can clear history anytime

---

## 🐛 Troubleshooting

### Issue: OCR not working
**Solution**:
- Check OCR.space API key in `/api/ocr.php`
- Verify PHP cURL is enabled: `php -m | grep curl`
- Check API quota (25k/month limit)

### Issue: PDF shows garbled Slovak characters
**Solution**:
- Ensure `utf8_decode()` is used in PDF generation
- FPDF uses WinAnsiEncoding by default
- For full Unicode support, use TCPDF library instead

### Issue: Photos not uploading
**Solution**:
- Check PHP `upload_max_filesize` and `post_max_size`
- Increase in `php.ini`: `upload_max_filesize = 10M`
- Restart web server

### Issue: PWA not installing
**Solution**:
- Must be served over HTTPS (or localhost)
- Check manifest.json is valid
- Verify Service Worker registration in DevTools

---

## 📄 File Structure

```
label-factory/
├── index.html              # Main PWA interface
├── manifest.json           # PWA manifest
├── sw.js                   # Service Worker
├── README.md               # Documentation
├── api/
│   ├── ocr.php            # OCR endpoint (OCR.space)
│   ├── translate.php      # Translation endpoint (LibreTranslate)
│   ├── generate-pdf.php   # PDF generation (FPDF)
│   └── product-search.php # PrestaShop integration
├── assets/
│   ├── css/
│   │   └── style.css      # Mobile-first CSS
│   ├── js/
│   │   └── app.js         # Main JavaScript app
│   └── images/
│       ├── icon-192.png   # PWA icon (192×192)
│       └── icon-512.png   # PWA icon (512×512)
├── lib/
│   └── fpdf.php           # FPDF library
└── fonts/                 # Font files (if needed)
```

---

## 🔄 Roadmap

### Future Enhancements
- [ ] Barcode scanner using ZXing library
- [ ] Offline OCR using Tesseract.js
- [ ] QR code generation for labels
- [ ] Template system for different label sizes
- [ ] Multi-user support with cloud sync
- [ ] Export to PNG/JPG formats
- [ ] Print preview with label alignment
- [ ] Advanced chemical/CLP compliance checks

---

## 📞 Support

**Developer**: Claude Code Agent
**Company**: 4 CARS s.r.o.
**Email**: info@4cars.sk
**Address**: Dobronivská cesta 1642/6, 96001 Zvolen

---

## 📜 License

Proprietary software for 4 CARS s.r.o.
All rights reserved.

---

## ⚙️ Technical Notes

### Slovak Diacritics Support
The app uses `utf8_decode()` for FPDF which supports:
- ľ (ľ - lowercase L with caron)
- Ľ (Ľ - uppercase L with caron)
- š (š - lowercase S with caron)
- č (č - lowercase C with caron)
- ť (ť - lowercase T with caron)
- ž (ž - lowercase Z with caron)

### Performance Optimization
- Client-side image compression before upload
- Lazy loading for history items
- Service Worker caching for offline support
- Debounced character count updates

### Known Limitations
- OCR accuracy depends on image quality
- Free OCR API limited to 25,000 requests/month
- FPDF has limited Unicode support (use TCPDF for full support)
- Batch export limited to 21 labels per A4 sheet

---

**Version**: 1.0.0
**Last Updated**: 2025-12-16
