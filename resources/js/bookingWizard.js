export default function bookingWizard(treatments = [], products = [], preselected = null, userProfile = null, initialSlots = null, userPoints = 0, pointRedemption = null, loyaltyPolicy = null) {
    const initiallySelected = treatments.find((item) => item.slug === preselected) ?? null;
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const defaultSlots = [
        '10:00', '10:30', '11:00', '11:30', '12:00', '12:30',
        '13:00', '13:30', '14:00', '14:30', '15:00', '15:30',
        '16:00', '16:30', '17:00', '17:30', '18:00',
    ];

    return {
        step: 0,
        steps: ['Treatment', 'Tanggal', 'Jam', 'Informasi', 'Review', 'Selesai'],
        activeCatalogTab: 'treatments',
        treatments,
        products,
        search: '',
        productSearch: '',
        currentMonth: today.getMonth(),
        currentYear: today.getFullYear(),
        userPoints: Number(userPoints) || 0,
        pointRedemption: pointRedemption ? {
            enabled: Boolean(pointRedemption.enabled),
            exchange_rate: Number(pointRedemption.exchange_rate ?? pointRedemption.rate ?? 1000),
            rate: Number(pointRedemption.rate ?? pointRedemption.exchange_rate ?? 1000),
            min_redeem: Number(pointRedemption.min_redeem ?? pointRedemption.min ?? 1),
            min: Number(pointRedemption.min ?? pointRedemption.min_redeem ?? 1),
            max_discount_percent: Number(pointRedemption.max_discount_percent ?? pointRedemption.max_percent ?? 100),
            max_percent: Number(pointRedemption.max_percent ?? pointRedemption.max_discount_percent ?? 100),
        } : { enabled: false, exchange_rate: 1000, rate: 1000, min_redeem: 1, min: 1, max_discount_percent: 100, max_percent: 100 },
        loyaltyPolicy: loyaltyPolicy || { enabled: true, method: 'treatment_fixed', threshold: 10000, points_per_threshold: 1 },
        usePoints: false,
        pointsToUse: 0,
        data: {
            treatments: initiallySelected ? [initiallySelected] : [],
            products: [],
            get treatment() {
                return this.treatments[0] || null;
            },
            date: '',
            time: '',
            name: userProfile?.name || '',
            whatsapp: userProfile?.whatsapp || '',
            email: userProfile?.email || '',
            notes: '',
            beforePhoto: null,
            beforePhotoPreview: '',
            beforePhotoCaptured: false,
            confirmed: false,
        },
        errors: {},
        submitting: false,
        uploadProgress: 0,
        submissionStatus: '',
        cameraOpen: false,
        cameraStream: null,
        cameraError: '',
        bookingCode: `TRX-${today.getFullYear()}${String(today.getMonth() + 1).padStart(2, '0')}${String(today.getDate()).padStart(2, '0')}-0001`,
        whatsappUrl: '',
        slots: Array.isArray(initialSlots) && initialSlots.length > 0 ? initialSlots : defaultSlots,
        isSelected(item) {
            return this.data.treatments.some((t) => t.id === item.id || t.slug === item.slug);
        },
        toggleTreatment(item) {
            if (this.isSelected(item)) {
                this.removeTreatment(item);
            } else {
                this.data.treatments.push(item);
                this.errors.treatment = '';
            }
        },
        removeTreatment(item) {
            this.data.treatments = this.data.treatments.filter((t) => t.id !== item.id && t.slug !== item.slug);
        },
        selectTreatment(item) {
            this.toggleTreatment(item);
        },
        isProductSelected(item) {
            return this.data.products.some((p) => p.id === item.id);
        },
        getProductItem(item) {
            return this.data.products.find((p) => p.id === item.id) || null;
        },
        getProductQty(item) {
            const p = this.getProductItem(item);
            return p ? (Number(p.quantity) || 1) : 0;
        },
        toggleProduct(item) {
            if (this.isProductSelected(item)) {
                this.removeProduct(item);
            } else {
                const effPrice = Number(item.promo_price || item.price) || 0;
                this.data.products.push({
                    id: item.id,
                    slug: item.slug,
                    name: item.name,
                    category: item.category,
                    price: Number(item.price) || 0,
                    promo_price: item.promo_price ? Number(item.promo_price) : null,
                    effective_price: effPrice,
                    stock: Number(item.stock) || 1,
                    size: item.size,
                    image: item.image,
                    quantity: 1,
                });
            }
        },
        removeProduct(item) {
            this.data.products = this.data.products.filter((p) => p.id !== item.id);
        },
        increaseProductQty(item) {
            const prod = this.getProductItem(item);
            if (prod) {
                if (prod.quantity < (item.stock || 99)) {
                    prod.quantity++;
                }
            } else {
                this.toggleProduct(item);
            }
        },
        decreaseProductQty(item) {
            const prod = this.getProductItem(item);
            if (prod) {
                if (prod.quantity > 1) {
                    prod.quantity--;
                } else {
                    this.removeProduct(item);
                }
            }
        },
        get totalDuration() {
            return this.data.treatments.reduce((sum, item) => sum + (Number(item.duration) || 60), 0);
        },
        get treatmentGrossPrice() {
            if (!this.data.treatments || this.data.treatments.length === 0) return 0;
            return this.data.treatments.reduce((sum, item) => sum + (Number(item.promo_price || item.price) || 0), 0);
        },
        get productGrossPrice() {
            if (!this.data.products || this.data.products.length === 0) return 0;
            return this.data.products.reduce((sum, p) => sum + ((Number(p.promo_price || p.price) || 0) * (Number(p.quantity) || 1)), 0);
        },
        get grossPrice() {
            return this.treatmentGrossPrice + this.productGrossPrice;
        },
        get maxUsablePoints() {
            if (!this.pointRedemption?.enabled || this.userPoints <= 0) return 0;
            const rate = Number(this.pointRedemption.exchange_rate) || 1000;
            const maxPercent = Number(this.pointRedemption.max_discount_percent) || 100;
            const maxRupiah = (this.grossPrice * maxPercent) / 100;
            const maxByPrice = Math.floor(maxRupiah / rate);
            return Math.max(0, Math.min(this.userPoints, maxByPrice));
        },
        get canRedeemPoints() {
            const min = Number(this.pointRedemption?.min_redeem) || 1;
            return Boolean(this.pointRedemption?.enabled) && this.userPoints >= min && this.maxUsablePoints >= min;
        },
        get pointDiscountAmount() {
            if (!this.usePoints || !this.canRedeemPoints) return 0;
            const rate = Number(this.pointRedemption?.exchange_rate) || 1000;
            const pts = Math.min(Math.max(0, Number(this.pointsToUse) || 0), this.maxUsablePoints);
            return pts * rate;
        },
        get netPrice() {
            return Math.max(0, this.grossPrice - this.pointDiscountAmount);
        },
        get estimatedPointsEarned() {
            if (!this.data.treatments || this.data.treatments.length === 0 || !this.loyaltyPolicy?.enabled) return 0;
            if (this.loyaltyPolicy.method === 'net_spend') {
                const threshold = Math.max(1, Number(this.loyaltyPolicy.threshold) || 10000);
                const pts = Number(this.loyaltyPolicy.points_per_threshold) || 1;
                return Math.floor(this.netPrice / threshold) * pts;
            }
            return this.data.treatments.reduce((sum, item) => sum + (Number(item.points) || 0), 0);
        },
        toggleUsePoints() {
            this.usePoints = !this.usePoints;
            if (this.usePoints) {
                this.pointsToUse = this.maxUsablePoints;
            } else {
                this.pointsToUse = 0;
            }
        },
        onPointsInput() {
            let val = parseInt(this.pointsToUse, 10);
            if (isNaN(val) || val < 0) val = 0;
            if (val > this.maxUsablePoints) val = this.maxUsablePoints;
            this.pointsToUse = val;
        },
        init() {
            if (userProfile) {
                if (userProfile.name) this.data.name = userProfile.name;
                if (userProfile.email) this.data.email = userProfile.email;
                if (userProfile.whatsapp) this.data.whatsapp = userProfile.whatsapp;
            }
            if (this.data.date === this.localTodayIso && !this.hasAvailableSlotsToday) {
                this.data.date = '';
            }
            if (typeof this.$watch === 'function') {
                this.$watch('data.date', (v) => { if (v && this.errors.date) this.errors = { ...this.errors, date: '' }; });
                this.$watch('data.time', (v) => { if (v && this.errors.time) this.errors = { ...this.errors, time: '' }; });
                this.$watch('data.name', (v) => { if (v && this.errors.name) this.errors = { ...this.errors, name: '' }; });
                this.$watch('data.whatsapp', (v) => { if (v && this.errors.whatsapp) this.errors = { ...this.errors, whatsapp: '' }; });
                this.$watch('data.email', (v) => { if (v && this.errors.email) this.errors = { ...this.errors, email: '' }; });
                this.$watch('data.confirmed', (v) => { if (v && this.errors.confirmed) this.errors = { ...this.errors, confirmed: '' }; });
                this.$watch('pointsToUse', () => { if (this.errors.points_used) this.errors = { ...this.errors, points_used: '' }; });
                this.$watch('usePoints', () => { if (this.errors.points_used) this.errors = { ...this.errors, points_used: '' }; });
            }
        },
        get hasAvailableSlotsToday() {
            const now = new Date();
            const currentMinutes = (now.getHours() * 60) + now.getMinutes();

            return this.slots.some((slot) => {
                const [hours, minutes] = slot.split(':').map(Number);
                return (hours * 60) + minutes > currentMinutes;
            });
        },
        get filteredTreatments() {
            const term = this.search.toLowerCase().trim();
            return term ? this.treatments.filter((item) => `${item.name} ${item.category}`.toLowerCase().includes(term)) : this.treatments;
        },
        get filteredProducts() {
            const term = this.productSearch.toLowerCase().trim();
            return term ? this.products.filter((item) => `${item.name} ${item.category || ''} ${item.size || ''}`.toLowerCase().includes(term)) : this.products;
        },
        get monthLabel() { return new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(this.currentYear, this.currentMonth, 1)); },
        get calendarDays() {
            const first = new Date(this.currentYear, this.currentMonth, 1);
            const total = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
            return [...Array(first.getDay()).fill(null), ...Array.from({ length: total }, (_, i) => {
                const date = new Date(this.currentYear, this.currentMonth, i + 1);
                const iso = `${this.currentYear}-${String(this.currentMonth + 1).padStart(2, '0')}-${String(i + 1).padStart(2, '0')}`;
                const isToday = date.getTime() === today.getTime();
                const isPast = date < today;
                const disabled = isPast || (isToday && !this.hasAvailableSlotsToday);
                return { day: i + 1, iso, disabled, today: isToday };
            })];
        },
        get unavailableSlots() {
            if (this.data.date !== this.localTodayIso) return [];

            const now = new Date();
            const currentMinutes = now.getHours() * 60 + now.getMinutes();

            return this.slots.filter((slot) => {
                const [hours, minutes] = slot.split(':').map(Number);
                return (hours * 60) + minutes <= currentMinutes;
            });
        },
        get localTodayIso() {
            const now = new Date();
            return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        },
        formatDate(value = this.data.date) { return value ? new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${value}T00:00:00`)) : 'Belum dipilih'; },
        handleBeforePhotoFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            if (!file.type.startsWith('image/')) {
                this.errors.before_photo = 'Pilih file gambar yang valid.';
                event.target.value = '';
                return;
            }

            if (file.size > 20 * 1024 * 1024) {
                this.errors.before_photo = 'Ukuran foto maksimal 20 MB.';
                event.target.value = '';
                return;
            }

            if (this.data.beforePhotoPreview) {
                URL.revokeObjectURL(this.data.beforePhotoPreview);
            }

            this.data.beforePhoto = file;
            this.data.beforePhotoPreview = URL.createObjectURL(file);
            this.data.beforePhotoCaptured = false;
            this.errors.before_photo = '';
        },
        async openCamera() {
            this.cameraError = '';

            if (!navigator.mediaDevices?.getUserMedia) {
                this.cameraError = 'Kamera tidak tersedia. Gunakan HTTPS atau localhost untuk mengaktifkan kamera.';
                this.cameraOpen = true;
                return;
            }

            try {
                this.cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: { ideal: 'user' },
                        width: { ideal: 1280 },
                        height: { ideal: 1280 },
                    },
                });
                this.cameraOpen = true;
                await this.$nextTick();
                this.$refs.cameraVideo.srcObject = this.cameraStream;
                await this.$refs.cameraVideo.play();
            } catch (error) {
                this.cameraError = 'Akses kamera ditolak atau sedang digunakan aplikasi lain. Izinkan kamera lalu coba lagi.';
                this.cameraOpen = true;
            }
        },
        captureBeforePhoto() {
            const video = this.$refs.cameraVideo;
            if (!video?.videoWidth || !this.cameraStream) return;

            const size = Math.min(video.videoWidth, video.videoHeight);
            const sourceX = (video.videoWidth - size) / 2;
            const sourceY = (video.videoHeight - size) / 2;
            const canvas = document.createElement('canvas');
            canvas.width = 720;
            canvas.height = 720;
            canvas.getContext('2d').drawImage(video, sourceX, sourceY, size, size, 0, 0, 720, 720);

            canvas.toBlob((blob) => {
                if (!blob) {
                    this.cameraError = 'Foto tidak dapat diproses. Silakan ambil ulang.';
                    return;
                }

                this.data.beforePhoto = new File([blob], 'before-treatment-camera.webp', { type: 'image/webp' });
                this.data.beforePhotoPreview = URL.createObjectURL(blob);
                this.data.beforePhotoCaptured = true;
                this.closeCamera();
                this.errors.before_photo = '';
            }, 'image/webp', 0.9);
        },
        closeCamera() {
            if (this.cameraStream) {
                this.cameraStream.getTracks().forEach((track) => track.stop());
                this.cameraStream = null;
            }

            if (this.$refs.cameraVideo) this.$refs.cameraVideo.srcObject = null;
            this.cameraOpen = false;
        },
        clearBeforePhoto() {
            this.data.beforePhoto = null;
            this.data.beforePhotoPreview = '';
            this.data.beforePhotoCaptured = false;
        },
        previousMonth() { if (this.currentYear > today.getFullYear() || this.currentMonth > today.getMonth()) { this.currentMonth--; if (this.currentMonth < 0) { this.currentMonth = 11; this.currentYear--; } } },
        nextMonth() { this.currentMonth++; if (this.currentMonth > 11) { this.currentMonth = 0; this.currentYear++; } },
        validate() {
            this.errors = {};
            if (this.step === 0 && (!this.data.treatments || this.data.treatments.length === 0)) {
                this.errors.treatment = 'Pilih minimal satu treatment untuk melanjutkan.';
            }
            if (this.step === 1) {
                if (!this.data.date) {
                    this.errors.date = 'Pilih tanggal booking terlebih dahulu.';
                } else {
                    const selectedDay = this.calendarDays.find((item) => item?.iso === this.data.date);
                    if (selectedDay && selectedDay.disabled) {
                        this.errors.date = 'Tanggal yang dipilih sudah tidak dapat dibooking.';
                    }
                }
            }
            if (this.step === 2 && !this.data.time) this.errors.time = 'Pilih jam yang tersedia terlebih dahulu.';
            if (this.step === 3) {
                if (!this.data.name.trim()) {
                    this.errors.name = 'Nama lengkap wajib diisi.';
                } else if (/\d/.test(this.data.name)) {
                    this.errors.name = 'Nama lengkap tidak boleh mengandung angka.';
                }
                if (!/^08[0-9]{8,11}$/.test(this.data.whatsapp.replace(/[\s-]/g, ''))) this.errors.whatsapp = 'Masukkan nomor WhatsApp yang valid (contoh: 081234567890).';
                if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(this.data.email)) this.errors.email = 'Masukkan alamat email yang valid.';
            }
            if (this.step === 4) {
                if (this.usePoints) {
                    const min = Number(this.pointRedemption?.min_redeem) || 1;
                    if (this.pointsToUse < min) {
                        this.errors.points_used = `Minimal penukaran adalah ${min} poin.`;
                    } else if (this.pointsToUse > this.maxUsablePoints) {
                        this.errors.points_used = `Maksimal poin yang dapat digunakan adalah ${this.maxUsablePoints} poin.`;
                    }
                }
                if (!this.data.confirmed) {
                    this.errors.confirmed = 'Konfirmasi ringkasan booking terlebih dahulu.';
                }
            }
            return Object.keys(this.errors).length === 0;
        },
        get stepValidationSummary() {
            if (this.step === 0) return this.errors.treatment || '';
            if (this.step === 1) return this.errors.date || '';
            if (this.step === 2) return this.errors.time || '';
            if (this.step === 3) return this.errors.name || this.errors.whatsapp || this.errors.email || this.errors.before_photo || '';
            if (this.step === 4) return this.errors.points_used || this.errors.confirmed || '';
            return '';
        },
        focusStepError() {
            if (this.step === 0 && this.errors.treatment) {
                this.activeCatalogTab = 'treatments';
            }
            this.$nextTick(() => {
                const container = document.querySelector(`[x-show="step === ${this.step}"]`);
                if (!container) return;
                let target = container;
                if (this.step === 3) {
                    if (this.errors.name) target = container.querySelector('input[autocomplete="name"]') || container;
                    else if (this.errors.whatsapp) target = container.querySelector('input[autocomplete="tel"]') || container;
                    else if (this.errors.email) target = container.querySelector('input[autocomplete="email"]') || container;
                }
                if (target?.scrollIntoView) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (typeof target?.focus === 'function' && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA')) {
                    target.focus();
                }
            });
        },
        next() {
            if (this.validate() && this.step < 4) {
                this.step++;
            } else if (this.step === 0 && this.errors.treatment) {
                this.activeCatalogTab = 'treatments';
            }
        },
        back() { if (this.step > 0) this.step--; },
        goTo(index) { if (index < this.step) this.step = index; },
        async submit() {
            if (!this.validate()) return;
            this.submitting = true;
            this.errors = {};
            this.uploadProgress = 0;
            const hasPhoto = Boolean(this.data.beforePhoto);
            this.submissionStatus = hasPhoto ? 'Mengunggah foto...' : 'Mengirim booking...';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const formData = new FormData();
                
                // Append all selected treatments
                this.data.treatments.forEach((t) => {
                    formData.append('treatment_ids[]', t.id);
                });
                if (this.data.treatments.length > 0) {
                    formData.append('treatment_slug', this.data.treatments[0].slug || '');
                    formData.append('treatment_id', this.data.treatments[0].id || '');
                }

                // Append optional selected products
                this.data.products.forEach((p, idx) => {
                    formData.append(`products[${idx}][id]`, p.id);
                    formData.append(`products[${idx}][quantity]`, p.quantity || 1);
                    formData.append('product_ids[]', p.id);
                });

                formData.append('date', this.data.date);
                formData.append('time', this.data.time);
                formData.append('name', this.data.name);
                formData.append('whatsapp', this.data.whatsapp);
                formData.append('email', this.data.email);
                formData.append('notes', this.data.notes || '');
                formData.append('points_used', this.usePoints ? (this.pointsToUse || 0) : 0);
                if (this.data.beforePhoto) formData.append('before_photo', this.data.beforePhoto);

                const { status, result } = await new Promise((resolve, reject) => {
                    const request = new XMLHttpRequest();
                    request.open('POST', '/booking');
                    request.setRequestHeader('Accept', 'application/json');
                    request.setRequestHeader('X-CSRF-TOKEN', token || '');

                    request.upload.addEventListener('progress', (event) => {
                        if (event.lengthComputable) {
                            this.uploadProgress = Math.round((event.loaded / event.total) * 100);
                        }
                    });
                    request.upload.addEventListener('load', () => {
                        this.uploadProgress = 100;
                        this.submissionStatus = hasPhoto ? 'Foto terunggah. Menyimpan booking...' : 'Menyimpan booking...';
                    });
                    request.addEventListener('load', () => {
                        try {
                            resolve({ status: request.status, result: JSON.parse(request.responseText) });
                        } catch {
                            reject(new Error('Server mengirim respons yang tidak valid.'));
                        }
                    });
                    request.addEventListener('error', () => reject(new Error('Gagal menghubungi server.')));
                    request.addEventListener('abort', () => reject(new Error('Pengiriman booking dibatalkan.')));
                    request.send(formData);
                });

                if (status >= 200 && status < 300 && result.success) {
                    if (result.redirect_url) {
                        window.location.assign(result.redirect_url);
                        return;
                    }

                    this.bookingCode = result.booking_code;
                    this.whatsappUrl = result.whatsapp_url;
                    this.step = 5;
                } else {
                    if (result.errors) {
                        this.errors = Object.fromEntries(
                            Object.entries(result.errors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v])
                        );
                        if (this.errors.before_photo) this.step = 3;
                    } else {
                        this.errors = {
                            general: result.message || 'Terjadi kesalahan saat memproses booking.'
                        };
                    }
                }
            } catch (err) {
                console.error('Booking submission error:', err);
                this.errors = {
                    general: err.message || 'Gagal menghubungi server. Silakan coba kembali.'
                };
            } finally {
                this.submitting = false;
                this.uploadProgress = 0;
                this.submissionStatus = '';
            }
        },
    };
}
