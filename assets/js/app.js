// ================================================
// LABEL FACTORY PWA - Main Application
// 4 CARS s.r.o. - Product Label Generator
// ================================================

class LabelFactory {
    constructor() {
        this.currentStep = 1;
        this.productData = {};
        this.photos = [];
        this.ocrText = '';
        this.translatedText = '';
        this.labelData = {};
        this.isChemical = false;

        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadHistory();
        this.showStep(1);
    }

    // ================== EVENT LISTENERS ==================
    setupEventListeners() {
        // Step 1: Product Selection
        document.getElementById('search-product-btn').addEventListener('click', () => this.searchProduct());
        document.getElementById('manual-continue-btn').addEventListener('click', () => this.manualProductEntry());
        document.getElementById('confirm-product-btn').addEventListener('click', () => this.confirmProduct());
        document.getElementById('scan-barcode-btn').addEventListener('click', () => this.scanBarcode());

        // Step 2: Photo Capture & OCR
        document.getElementById('take-photo-btn').addEventListener('click', () => {
            document.getElementById('photo-input').click();
        });
        document.getElementById('photo-input').addEventListener('change', (e) => this.handlePhotoUpload(e));
        document.getElementById('process-ocr-btn').addEventListener('click', () => this.processOCR());
        document.getElementById('continue-to-translate-btn').addEventListener('click', () => this.showStep(3));

        // Step 3: Translation
        document.getElementById('translate-btn').addEventListener('click', () => this.translateText());
        document.getElementById('continue-to-editor-btn').addEventListener('click', () => this.showStep(4));

        // Step 4: Editor
        document.getElementById('label-product-name').addEventListener('input', (e) => this.updateCharCount(e, 'name-count'));
        document.getElementById('label-purpose').addEventListener('input', (e) => this.updateCharCount(e, 'purpose-count'));
        document.getElementById('label-instructions').addEventListener('input', (e) => this.updateCharCount(e, 'instructions-count'));
        document.getElementById('label-warning').addEventListener('input', (e) => this.updateCharCount(e, 'warning-count'));
        document.getElementById('confirm-accuracy').addEventListener('change', (e) => this.togglePreviewButton(e));
        document.getElementById('preview-pdf-btn').addEventListener('click', () => this.previewPDF());

        // Step 5: Export
        document.getElementById('export-single-btn').addEventListener('click', () => this.exportPDF('single'));
        document.getElementById('export-batch-btn').addEventListener('click', () => this.exportPDF('batch'));
        document.getElementById('save-to-history-btn').addEventListener('click', () => this.saveToHistory());
        document.getElementById('new-label-btn').addEventListener('click', () => this.resetApp());

        // History
        document.getElementById('clear-history-btn').addEventListener('click', () => this.clearHistory());
    }

    // ================== NAVIGATION ==================
    showStep(stepNumber) {
        document.querySelectorAll('.step').forEach(step => step.classList.remove('active'));
        document.getElementById(`step${stepNumber}`).classList.add('active');
        this.currentStep = stepNumber;
        window.scrollTo(0, 0);
    }

    // ================== STEP 1: PRODUCT SELECTION ==================
    async searchProduct() {
        const ean = document.getElementById('ean-input').value.trim();

        if (!ean) {
            this.showToast('Zadajte EAN kód', 'error');
            return;
        }

        this.showLoading('Vyhľadávam produkt...');

        try {
            const response = await fetch(`/api/product-search.php?ean=${encodeURIComponent(ean)}`);
            const data = await response.json();

            if (data.success && data.product) {
                this.displayProduct(data.product);
            } else {
                this.showToast('Produkt nenájdený. Použite manuálny vstup.', 'error');
            }
        } catch (error) {
            console.error('Product search error:', error);
            this.showToast('Chyba pripojenia. Skúste manuálny vstup.', 'error');
        } finally {
            this.hideLoading();
        }
    }

    manualProductEntry() {
        const brand = document.getElementById('manual-brand').value.trim();
        const name = document.getElementById('manual-name').value.trim();
        const sku = document.getElementById('manual-sku').value.trim() || 'N/A';

        if (!brand || !name) {
            this.showToast('Vyplňte značku a názov produktu', 'error');
            return;
        }

        this.displayProduct({ brand, name, sku });
    }

    displayProduct(product) {
        this.productData = product;

        document.getElementById('display-brand').textContent = product.brand;
        document.getElementById('display-name').textContent = product.name;
        document.getElementById('display-sku').textContent = product.sku || 'N/A';

        document.getElementById('product-info').classList.remove('hidden');
    }

    confirmProduct() {
        if (!this.productData.name) {
            this.showToast('Vyberte produkt', 'error');
            return;
        }
        this.showStep(2);
    }

    scanBarcode() {
        // Trigger native camera for barcode scanning
        // Note: Barcode detection requires additional library or native API
        this.showToast('Otvorte kameru a naskenujte čiarový kód', 'info');
        document.getElementById('photo-input').click();
    }

    // ================== STEP 2: PHOTO CAPTURE & OCR ==================
    async handlePhotoUpload(event) {
        const files = Array.from(event.target.files);

        if (this.photos.length + files.length > 3) {
            this.showToast('Maximum 3 fotky', 'error');
            return;
        }

        this.showLoading('Optimalizujem obrázky...');

        for (const file of files) {
            try {
                const optimized = await this.optimizeImage(file);
                this.photos.push(optimized);
            } catch (error) {
                console.error('Image optimization error:', error);
                this.showToast('Chyba pri spracovaní obrázka', 'error');
            }
        }

        this.displayPhotos();
        this.hideLoading();

        if (this.photos.length > 0) {
            document.getElementById('process-ocr-btn').disabled = false;
        }
    }

    async optimizeImage(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();

            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');

                    // Calculate new dimensions (max 2000px width)
                    let width = img.width;
                    let height = img.height;
                    const maxWidth = 2000;

                    if (width > maxWidth) {
                        height = (height * maxWidth) / width;
                        width = maxWidth;
                    }

                    canvas.width = width;
                    canvas.height = height;

                    ctx.drawImage(img, 0, 0, width, height);

                    // Convert to JPEG 85% quality
                    canvas.toBlob((blob) => {
                        // Check if under 2MB
                        if (blob.size > 2 * 1024 * 1024) {
                            reject(new Error('Obrázok je príliš veľký (max 2MB)'));
                        } else {
                            resolve({
                                blob: blob,
                                dataUrl: canvas.toDataURL('image/jpeg', 0.85),
                                originalName: file.name
                            });
                        }
                    }, 'image/jpeg', 0.85);
                };
                img.src = e.target.result;
            };

            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    displayPhotos() {
        const container = document.getElementById('photo-preview');
        container.innerHTML = '';

        this.photos.forEach((photo, index) => {
            const div = document.createElement('div');
            div.className = 'photo-item';
            div.innerHTML = `
                <img src="${photo.dataUrl}" alt="Photo ${index + 1}">
                <button class="remove-btn" data-index="${index}">✕</button>
            `;

            div.querySelector('.remove-btn').addEventListener('click', () => this.removePhoto(index));
            container.appendChild(div);
        });
    }

    removePhoto(index) {
        this.photos.splice(index, 1);
        this.displayPhotos();

        if (this.photos.length === 0) {
            document.getElementById('process-ocr-btn').disabled = true;
        }
    }

    async processOCR() {
        if (this.photos.length === 0) {
            this.showToast('Pridajte aspoň jednu fotku', 'error');
            return;
        }

        this.showLoading('Rozpoznávam text (OCR)...');

        try {
            const formData = new FormData();

            // Add all photos to FormData
            this.photos.forEach((photo, index) => {
                formData.append(`images[]`, photo.blob, photo.originalName);
            });

            const response = await fetch('/api/ocr.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.ocrText = data.text;
                this.displayOCRResult(data.text, data.confidence);

                // Auto-detect chemical/CLP
                this.detectChemical(data.text);

                document.getElementById('continue-to-translate-btn').classList.remove('hidden');
            } else {
                throw new Error(data.error || 'OCR zlyhalo');
            }
        } catch (error) {
            console.error('OCR error:', error);
            this.showToast('Chyba pri rozpoznávaní textu: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    displayOCRResult(text, confidence) {
        document.getElementById('ocr-text').textContent = text;
        document.getElementById('ocr-confidence').textContent = Math.round(confidence);
        document.getElementById('ocr-result').classList.remove('hidden');
    }

    detectChemical(text) {
        const clpKeywords = /\b(danger|warning|H\d{3}|P\d{3}|Hxxx|Pxxx|nebezpečenstvo|varovanie)\b/i;

        if (clpKeywords.test(text)) {
            this.isChemical = true;
            this.showToast('⚠️ Detegovaný chemický produkt!', 'warning');
        }
    }

    // ================== STEP 3: TRANSLATION ==================
    async translateText() {
        const targetLang = document.getElementById('target-language').value;

        if (!this.ocrText) {
            this.showToast('Žiadny text na preklad', 'error');
            return;
        }

        this.showLoading('Prekladám text...');

        try {
            const response = await fetch('/api/translate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    text: this.ocrText,
                    targetLang: targetLang
                })
            });

            const data = await response.json();

            if (data.success) {
                this.translatedText = data.translatedText;
                this.displayTranslation(data.translatedText);

                // Auto-populate editor
                this.populateEditor();

                document.getElementById('continue-to-editor-btn').classList.remove('hidden');
            } else {
                throw new Error(data.error || 'Preklad zlyhal');
            }
        } catch (error) {
            console.error('Translation error:', error);
            this.showToast('Chyba pri preklade: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    displayTranslation(text) {
        document.getElementById('translated-text').textContent = text;
        document.getElementById('translation-result').classList.remove('hidden');
    }

    // ================== STEP 4: EDITOR ==================
    populateEditor() {
        // Smart text extraction for label fields
        const lines = this.translatedText.split('\n').filter(l => l.trim());

        // Product name (first line or from product data)
        document.getElementById('label-product-name').value =
            this.productData.name || lines[0] || '';

        // Purpose/usage (extract from middle section)
        const purposeText = lines.slice(1, 3).join(' ').substring(0, 200);
        document.getElementById('label-purpose').value = purposeText;

        // Instructions (extract relevant lines)
        const instructionsText = lines.slice(3, 5).join(' ').substring(0, 250);
        document.getElementById('label-instructions').value = instructionsText;

        // Update char counts
        this.updateCharCount({ target: document.getElementById('label-product-name') }, 'name-count');
        this.updateCharCount({ target: document.getElementById('label-purpose') }, 'purpose-count');
        this.updateCharCount({ target: document.getElementById('label-instructions') }, 'instructions-count');

        // Show chemical warning if detected
        if (this.isChemical) {
            document.getElementById('chemical-warning').classList.remove('hidden');
        }

        // Check for text overflow
        this.checkTextOverflow();
    }

    updateCharCount(event, counterId) {
        const input = event.target;
        const count = input.value.length;
        const max = input.maxLength;

        document.getElementById(counterId).textContent = count;

        // Check overflow
        this.checkTextOverflow();
    }

    checkTextOverflow() {
        const totalChars =
            document.getElementById('label-product-name').value.length +
            document.getElementById('label-purpose').value.length +
            document.getElementById('label-instructions').value.length +
            document.getElementById('label-warning').value.length;

        const maxChars = 700; // Approx limit for 68x38mm label

        if (totalChars > maxChars) {
            document.getElementById('overflow-warning').classList.remove('hidden');
        } else {
            document.getElementById('overflow-warning').classList.add('hidden');
        }
    }

    togglePreviewButton(event) {
        const isChecked = event.target.checked;
        document.getElementById('preview-pdf-btn').disabled = !isChecked;
    }

    previewPDF() {
        this.collectLabelData();
        this.renderPreview();
        this.showStep(5);
    }

    collectLabelData() {
        this.labelData = {
            brand: this.productData.brand || '',
            productName: document.getElementById('label-product-name').value,
            purpose: document.getElementById('label-purpose').value,
            instructions: document.getElementById('label-instructions').value,
            warning: document.getElementById('label-warning').value,
            sku: this.productData.sku || '',
            language: document.getElementById('target-language').value,
            importer: '4 CARS s.r.o., Dobronivská cesta 1642/6, 96001 Zvolen, info@4cars.sk'
        };
    }

    renderPreview() {
        const preview = document.getElementById('label-preview-content');

        preview.innerHTML = `
            <div style="padding: 8px; font-family: Arial, sans-serif;">
                <div style="font-weight: bold; font-size: 0.9em; margin-bottom: 4px;">
                    ${this.labelData.brand ? this.labelData.brand + ' - ' : ''}${this.labelData.productName}
                </div>
                <div style="font-size: 0.65em; margin-bottom: 4px;">
                    ${this.labelData.purpose}
                </div>
                <div style="font-size: 0.6em; margin-bottom: 4px;">
                    ${this.labelData.instructions}
                </div>
                ${this.labelData.warning ? `
                <div style="font-size: 0.6em; color: #D32F2F; margin-bottom: 4px;">
                    ⚠️ ${this.labelData.warning}
                </div>
                ` : ''}
                <div style="font-size: 0.5em; border-top: 1px solid #ccc; padding-top: 4px; margin-top: 4px;">
                    ${this.labelData.importer.replace(/,/g, '<br>')}
                </div>
            </div>
        `;
    }

    // ================== STEP 5: EXPORT ==================
    async exportPDF(mode) {
        this.showLoading('Generujem PDF...');

        try {
            const response = await fetch('/api/generate-pdf.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    labelData: this.labelData,
                    mode: mode // 'single' or 'batch'
                })
            });

            if (!response.ok) {
                throw new Error('PDF generovanie zlyhalo');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);

            const filename = this.generateFilename();

            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);

            this.showToast('PDF stiahnuté úspešne!', 'success');
        } catch (error) {
            console.error('PDF export error:', error);
            this.showToast('Chyba pri generovaní PDF: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    generateFilename() {
        const date = new Date().toISOString().split('T')[0];
        const brand = this.labelData.brand.replace(/\s+/g, '_');
        const sku = this.labelData.sku.replace(/\s+/g, '_');
        const lang = this.labelData.language.toUpperCase();

        return `${brand}_${sku}_${lang}_${date}.pdf`;
    }

    // ================== HISTORY (localStorage) ==================
    saveToHistory() {
        const historyItem = {
            id: Date.now(),
            date: new Date().toISOString(),
            ...this.labelData
        };

        let history = JSON.parse(localStorage.getItem('labelHistory') || '[]');
        history.unshift(historyItem);

        // Keep only last 50 items
        history = history.slice(0, 50);

        localStorage.setItem('labelHistory', JSON.stringify(history));

        this.showToast('Uložené do histórie', 'success');
        this.loadHistory();
    }

    loadHistory() {
        const history = JSON.parse(localStorage.getItem('labelHistory') || '[]');
        const container = document.getElementById('history-list');

        if (history.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #757575;">Žiadna história</p>';
            return;
        }

        container.innerHTML = history.map(item => `
            <div class="history-item" data-id="${item.id}">
                <h4>${item.brand} - ${item.productName}</h4>
                <p>${new Date(item.date).toLocaleDateString('sk-SK')} | ${item.language.toUpperCase()}</p>
            </div>
        `).join('');

        // Add click listeners
        container.querySelectorAll('.history-item').forEach(elem => {
            elem.addEventListener('click', () => {
                const id = parseInt(elem.dataset.id);
                this.loadFromHistory(id);
            });
        });
    }

    loadFromHistory(id) {
        const history = JSON.parse(localStorage.getItem('labelHistory') || '[]');
        const item = history.find(h => h.id === id);

        if (item) {
            this.labelData = item;
            this.renderPreview();
            this.showStep(5);
            this.showToast('Načítané z histórie', 'success');
        }
    }

    clearHistory() {
        if (confirm('Naozaj chcete vymazať celú históriu?')) {
            localStorage.removeItem('labelHistory');
            this.loadHistory();
            this.showToast('História vymazaná', 'success');
        }
    }

    // ================== UTILITY FUNCTIONS ==================
    showLoading(text) {
        document.getElementById('loading-text').textContent = text;
        document.getElementById('loading-overlay').classList.remove('hidden');
    }

    hideLoading() {
        document.getElementById('loading-overlay').classList.add('hidden');
    }

    showToast(message, type = 'info') {
        const toast = document.getElementById('toast');
        toast.textContent = message;
        toast.className = `toast ${type}`;
        toast.classList.remove('hidden');

        setTimeout(() => {
            toast.classList.add('hidden');
        }, 3000);
    }

    resetApp() {
        if (confirm('Začať novú etiketu? Neuložené zmeny budú stratené.')) {
            this.currentStep = 1;
            this.productData = {};
            this.photos = [];
            this.ocrText = '';
            this.translatedText = '';
            this.labelData = {};
            this.isChemical = false;

            // Reset form inputs
            document.getElementById('ean-input').value = '';
            document.getElementById('manual-brand').value = '';
            document.getElementById('manual-name').value = '';
            document.getElementById('manual-sku').value = '';
            document.getElementById('photo-preview').innerHTML = '';
            document.getElementById('label-product-name').value = '';
            document.getElementById('label-purpose').value = '';
            document.getElementById('label-instructions').value = '';
            document.getElementById('label-warning').value = '';
            document.getElementById('confirm-accuracy').checked = false;

            this.showStep(1);
            this.showToast('Nová etiketa', 'info');
        }
    }
}

// Initialize app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.labelFactory = new LabelFactory();
});
