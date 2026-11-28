export default function bookingCreateForm(options = {}) {
    return {
        showAddModal: Boolean(options.showAddModal),
        activeTab: 'treatment', // 'treatment' | 'product'
        treatmentCatalog: options.treatments || [],
        productCatalog: options.products || [],
        members: options.members || [],
        customerMode: options.initialCustomerMode || 'auto', // 'auto' | 'member' | 'guest'
        selectedUserId: options.initialUserId || '',
        memberSearchQuery: '',
        isMemberDropdownOpen: false,
        customerName: options.initialCustomerName || '',
        customerPhone: options.initialCustomerPhone || '',
        searchQuery: '',
        cart: [],
        formError: '',
        formErrorTarget: null,

        get selectedMember() {
            if (!this.selectedUserId) {
                return null;
            }

            return this.members.find((m) => String(m.id) === String(this.selectedUserId)) || null;
        },

        get selectedMemberHasPhone() {
            const m = this.selectedMember;
            return Boolean(m && m.phone && m.phone !== '-' && String(m.phone).trim() !== '');
        },

        get filteredMembers() {
            const q = (this.memberSearchQuery || '').trim().toLowerCase();
            if (!q) {
                return this.members;
            }

            return this.members.filter((m) => {
                const name = (m.name || '').toLowerCase();
                const phone = (m.phone || '').toLowerCase();
                const memberId = (m.member_id || '').toLowerCase();
                const matchesIdentity = name.includes(q) || phone.includes(q) || memberId.includes(q);
                const matchesEmail = q.includes('@') && m.email && m.email.toLowerCase().includes(q);

                return matchesIdentity || matchesEmail;
            });
        },

        get phoneMatchedMember() {
            if (this.selectedUserId || this.customerMode === 'guest') {
                return null;
            }

            const typed = (this.customerPhone || '').replace(/\s+/g, '').trim();
            if (typed.length < 8) {
                return null;
            }

            return this.members.find((m) => {
                const memberPhone = String(m.phone || '').replace(/\s+/g, '').trim();
                return memberPhone !== '' && memberPhone !== '-' && memberPhone === typed;
            }) || null;
        },

        get treatmentSearch() {
            return this.searchQuery;
        },

        set treatmentSearch(val) {
            this.searchQuery = val;
        },

        get filteredTreatments() {
            const query = this.searchQuery.trim().toLowerCase();

            if (!query) {
                return this.treatmentCatalog;
            }

            return this.treatmentCatalog.filter((treatment) => {
                return `${treatment.name} ${treatment.category || ''}`.toLowerCase().includes(query);
            });
        },

        get filteredProducts() {
            const query = this.searchQuery.trim().toLowerCase();

            if (!query) {
                return this.productCatalog;
            }

            return this.productCatalog.filter((product) => {
                return `${product.name} ${product.category || ''}`.toLowerCase().includes(query);
            });
        },

        get treatmentCountInCart() {
            return this.cart.filter((line) => (line.type || 'treatment') === 'treatment').length;
        },

        get productCountInCart() {
            return this.cart.filter((line) => line.type === 'product').length;
        },

        get totalPrice() {
            return this.cart.reduce((total, line) => total + (line.price * line.quantity), 0);
        },

        get totalDuration() {
            return this.cart
                .filter((line) => (line.type || 'treatment') === 'treatment')
                .reduce((total, line) => total + (line.duration * line.quantity), 0);
        },

        formatRupiah(value) {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(value || 0);
        },

        addTreatment(treatment) {
            this.formError = '';
            this.formErrorTarget = null;
            const existing = this.cart.find((line) => (line.type || 'treatment') === 'treatment' && line.id === treatment.id);

            if (existing) {
                existing.quantity += 1;
                return;
            }

            this.cart.push({
                type: 'treatment',
                id: treatment.id,
                name: treatment.name,
                price: Number(treatment.price) || 0,
                duration: Number(treatment.duration) || 60,
                image: treatment.image || '',
                placeholder_image: treatment.placeholder_image || '',
                quantity: 1,
            });
        },

        addProduct(product) {
            const existing = this.cart.find((line) => line.type === 'product' && line.id === product.id);

            if (existing) {
                existing.quantity += 1;
                return;
            }

            this.cart.push({
                type: 'product',
                id: product.id,
                name: product.name,
                price: Number(product.price) || 0,
                duration: 0,
                stock: Number(product.stock) || 0,
                image: product.image || '',
                placeholder_image: product.placeholder_image || '',
                quantity: 1,
            });
        },

        increaseQuantity(index) {
            if (this.cart[index]) {
                this.cart[index].quantity += 1;
            }
        },

        decreaseQuantity(index) {
            if (!this.cart[index]) {
                return;
            }

            if (this.cart[index].quantity > 1) {
                this.cart[index].quantity -= 1;
            } else {
                this.cart.splice(index, 1);
            }
        },

        removeTreatment(index) {
            this.cart.splice(index, 1);
            if (this.treatmentCountInCart > 0 && this.formErrorTarget === 'treatment') {
                this.formError = '';
                this.formErrorTarget = null;
            }
        },

        clearFieldError(field) {
            if (this.formErrorTarget === field) {
                this.formError = '';
                this.formErrorTarget = null;
            }
        },

        focusErrorTarget() {
            if (this.formErrorTarget === 'member') {
                this.isMemberDropdownOpen = true;
                this.$nextTick(() => {
                    const input = document.getElementById('booking-member-search-input');
                    if (input) {
                        if (input.scrollIntoView) {
                            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        input.focus();
                    }
                });
                return;
            }

            if (this.formErrorTarget === 'treatment') {
                this.activeTab = 'treatment';
                this.$nextTick(() => {
                    const catalogEl = document.getElementById('walkin-catalog-tabs');
                    if (catalogEl?.scrollIntoView) {
                        catalogEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
                return;
            }

            const selector = this.formErrorTarget ? `form[action$="/admin/bookings"] [name="${this.formErrorTarget}"]` : null;
            const el = selector ? document.querySelector(selector) : null;
            if (el) {
                if (el.scrollIntoView) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                el.focus();
            }
        },

        setCustomerMode(mode) {
            const hadMember = Boolean(this.selectedUserId);
            this.customerMode = mode;
            this.formError = '';
            this.formErrorTarget = null;

            if (mode === 'guest') {
                this.selectedUserId = '';
                this.memberSearchQuery = '';
                this.isMemberDropdownOpen = false;
                if (hadMember) {
                    this.customerName = '';
                    this.customerPhone = '';
                }
                this.$nextTick(() => {
                    const nameEl = document.querySelector('form[action$="/admin/bookings"] [name="customer"]');
                    if (nameEl) nameEl.focus();
                });
                return;
            }

            if (mode === 'member' && !this.selectedUserId) {
                this.isMemberDropdownOpen = true;
                this.$nextTick(() => {
                    const input = document.getElementById('booking-member-search-input');
                    if (input) input.focus();
                });
            }
        },

        selectMember(member) {
            if (!member) return;
            this.selectedUserId = member.id;
            this.customerMode = 'member';
            this.customerName = member.name || '';
            this.customerPhone = (member.phone && member.phone !== '-') ? member.phone : '';
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = false;
            this.formError = '';
            this.formErrorTarget = null;
        },

        clearSelectedMember() {
            this.selectedUserId = '';
            this.customerName = '';
            this.customerPhone = '';
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = true;
            this.formError = '';
            this.formErrorTarget = null;
            this.$nextTick(() => {
                const input = document.getElementById('booking-member-search-input');
                if (input) input.focus();
            });
        },

        useGuestFromSearch() {
            const typed = (this.memberSearchQuery || '').trim();
            this.selectedUserId = '';
            this.customerMode = 'guest';
            if (typed) {
                this.customerName = typed;
            }
            this.customerPhone = '';
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = false;
            this.formError = '';
            this.formErrorTarget = null;
            this.$nextTick(() => {
                const targetName = typed ? 'phone' : 'customer';
                const el = document.querySelector(`form[action$="/admin/bookings"] [name="${targetName}"]`);
                if (el) el.focus();
            });
        },

        handleMemberSearchKeydown(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (this.filteredMembers.length > 0) {
                    this.selectMember(this.filteredMembers[0]);
                }
            } else if (event.key === 'Escape') {
                this.isMemberDropdownOpen = false;
            }
        },

        resetCart() {
            this.cart = [];
            this.searchQuery = '';
            this.activeTab = 'treatment';
            this.formError = '';
            this.formErrorTarget = null;
        },

        resetModal() {
            this.resetCart();
            this.customerMode = 'auto';
            this.selectedUserId = '';
            this.memberSearchQuery = '';
            this.isMemberDropdownOpen = false;
            this.customerName = '';
            this.customerPhone = '';
        },

        submit(event) {
            this.formError = '';
            this.formErrorTarget = null;

            const form = event.target;
            const customerVal = (this.customerName || form.querySelector('[name="customer"]')?.value || '').trim();
            const phoneVal = (this.customerPhone || form.querySelector('[name="phone"]')?.value || '').trim();
            const dateVal = (form.querySelector('[name="date"]')?.value || '').trim();
            const timeVal = (form.querySelector('[name="time"]')?.value || '').trim();

            if (this.customerMode === 'member' && !this.selectedUserId) {
                event.preventDefault();
                this.formError = 'Pilih member terdaftar terlebih dahulu atau klik mode Belum Member.';
                this.formErrorTarget = 'member';
                return;
            }

            if (!customerVal) {
                event.preventDefault();
                this.formError = 'Nama lengkap pasien wajib diisi.';
                this.formErrorTarget = 'customer';
                return;
            }

            if (!this.selectedUserId && !phoneVal) {
                event.preventDefault();
                this.formError = 'Nomor WhatsApp pasien wajib diisi.';
                this.formErrorTarget = 'phone';
                return;
            }

            if (!dateVal) {
                event.preventDefault();
                this.formError = 'Tanggal booking wajib dipilih.';
                this.formErrorTarget = 'date';
                return;
            }

            if (!timeVal) {
                event.preventDefault();
                this.formError = 'Jam kedatangan wajib dipilih.';
                this.formErrorTarget = 'time';
                return;
            }

            if (this.treatmentCountInCart === 0) {
                event.preventDefault();
                this.activeTab = 'treatment';
                this.formError = 'Tambahkan minimal satu treatment ke jadwal booking.';
                this.formErrorTarget = 'treatment';
            }
        },
    };
}
