/**
 * Alpine.js Controller for Single-Page Property Registration Form
 */
function propertyFormApp() {
    return {
        token: window.FORM_TOKEN || '',
        apiBase: window.API_BASE || 'api',

        loading: true,
        loadError: '',
        submitting: false,
        submitErrors: [],
        errorFieldKeys: {},

        registration: {},
        settings: {
            brand_name: 'Property Registration',
            brand_tagline: 'Booking.com Property Data Requirement',
            brand_logo_url: '',
            primary_color: '#003580',
            support_whatsapp: '',
            support_label: 'Butuh Bantuan?',
            welcome_headline: 'Formulir Pengumpulan Data & Dokumen Properti',
            welcome_subtext: 'Isi setiap kolom yang relevan dalam satu halaman ini. Seluruh isian tersimpan otomatis sehingga Anda bisa menutup dan melanjutkannya kapan saja.',
            thankyou_message: 'Terima kasih! Data Anda telah kami terima dan sedang diverifikasi oleh tim kami.',
        },
        sections: [],
        openSections: {},
        activeSectionCode: 'A',

        answers: {},
        rooms: [],
        rates: {},
        files: {},

        declarantName: '',
        declarantDate: '',
        declarantSignature: '',
        agreedStatement: false,

        // Auto-save state
        saveState: 'idle', // idle | saving | saved | error
        lastSavedLabel: '',
        saveTimer: null,

        // Tools state
        gmapsInput: '',
        gpsMessage: '',
        uploadingField: null,

        // Signature pad instance
        sigPad: null,

        async init() {
            if (!this.token) {
                this.loading = false;
                this.loadError = 'Token link pendaftaran tidak ditemukan.';
                return;
            }

            try {
                const res = await fetch(`${this.apiBase}/form_load.php?token=${encodeURIComponent(this.token)}&_t=${Date.now()}`, {
                    cache: 'no-store',
                });
                const json = await res.json();

                if (!res.ok || !json.success) {
                    this.loadError = json.message || 'Gagal memuat formulir.';
                    this.loading = false;
                    return;
                }

                const d = json.data;
                this.registration = d.registration || {};
                if (d.settings) {
                    this.settings = { ...this.settings, ...d.settings };
                }
                if (this.settings.primary_color) {
                    document.documentElement.style.setProperty('--brand-primary', this.settings.primary_color);
                }
                this.sections = d.sections || [];
                this.answers = this.normalizeAnswers(d.answers || {});
                this.rooms = Array.isArray(d.rooms) && d.rooms.length > 0 ? d.rooms : [this.createEmptyRoom()];
                this.rates = d.rates || {};
                this.files = d.files || {};

                this.declarantName = this.registration.declarant_name || '';
                this.declarantDate = this.registration.declarant_date || new Date().toISOString().slice(0, 10);
                this.declarantSignature = this.registration.declarant_signature || '';

                this.sections.forEach((sec, idx) => {
                    this.openSections[sec.section_key] = true;
                    if (idx === 0) {
                        this.activeSectionCode = sec.code;
                    }
                });

                this.syncRatesWithRooms();

                if (this.registration.last_autosave_at) {
                    this.lastSavedLabel = this.formatTime(this.registration.last_autosave_at);
                    this.saveState = 'saved';
                }

                this.loading = false;

                this.$nextTick(() => {
                    this.initSignaturePad();
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                });
            } catch (err) {
                this.loadError = 'Koneksi gagal saat memuat formulir. Silakan muat ulang halaman.';
                this.loading = false;
            }
        },

        normalizeAnswers(raw) {
            const out = { ...raw };
            this.sections.forEach(sec => {
                if (sec.section_type === 'room_repeater') return;
                (sec.questions || []).forEach(q => {
                    if (q.field_type === 'checkbox_group' && !Array.isArray(out[q.field_key])) {
                        out[q.field_key] = [];
                    } else if (q.field_type === 'document_item' && (typeof out[q.field_key] !== 'object' || out[q.field_key] === null)) {
                        out[q.field_key] = { available: '', note: '' };
                    } else if (q.field_type === 'photo_checklist' && (typeof out[q.field_key] !== 'object' || out[q.field_key] === null)) {
                        out[q.field_key] = { status: '', note: '' };
                    } else if (out[q.field_key] === undefined) {
                        out[q.field_key] = '';
                    }
                });
            });
            return out;
        },

        createEmptyRoom() {
            return {
                uid: 'room_' + Math.random().toString(36).slice(2, 10),
                room_name: '',
            };
        },

        addRoom() {
            if (this.registration.is_locked) return;
            const room = this.createEmptyRoom();
            this.rooms.push(room);
            this.syncRatesWithRooms();
            this.scheduleAutoSave();
        },

        duplicateRoom(idx) {
            if (this.registration.is_locked) return;
            const source = this.rooms[idx];
            const copy = JSON.parse(JSON.stringify(source));
            copy.uid = 'room_' + Math.random().toString(36).slice(2, 10);
            copy.room_name = source.room_name ? `${source.room_name} (Salinan)` : '';
            this.rooms.splice(idx + 1, 0, copy);
            this.syncRatesWithRooms();
            this.scheduleAutoSave();
        },

        removeRoom(idx) {
            if (this.registration.is_locked || this.rooms.length <= 1) return;
            const removed = this.rooms.splice(idx, 1)[0];
            if (removed && removed.uid && this.rates[removed.uid]) {
                delete this.rates[removed.uid];
            }
            this.scheduleAutoSave();
        },

        syncRatesWithRooms() {
            this.rooms.forEach(room => {
                if (!room.uid) {
                    room.uid = 'room_' + Math.random().toString(36).slice(2, 10);
                }
                if (!this.rates[room.uid]) {
                    this.rates[room.uid] = {
                        base_price: '',
                        breakfast: 'Ya',
                        allotment: room.room_count || '',
                    };
                } else if (!this.rates[room.uid].allotment && room.room_count) {
                    this.rates[room.uid].allotment = room.room_count;
                }
            });
        },

        isConditionMet(conditional) {
            if (!conditional || !conditional.field_key) return true;
            const actual = this.answers[conditional.field_key];
            const expected = conditional.value;
            const op = conditional.operator || 'equals';
            if (op === 'not_equals') return String(actual ?? '') !== String(expected ?? '');
            if (op === 'in' && Array.isArray(expected)) return expected.includes(actual);
            return String(actual ?? '') === String(expected ?? '');
        },

        toggleCheckbox(fieldKey, optionVal) {
            if (this.registration.is_locked) return;
            if (!Array.isArray(this.answers[fieldKey])) {
                this.answers[fieldKey] = [];
            }
            const arr = this.answers[fieldKey];
            const idx = arr.indexOf(optionVal);
            if (idx >= 0) {
                arr.splice(idx, 1);
            } else {
                arr.push(optionVal);
            }
            this.clearError(fieldKey);
            this.scheduleAutoSave();
        },

        groupQuestions(questions) {
            const groups = [];
            let currentLabel = null;
            let currentBucket = null;

            (questions || []).forEach(q => {
                if (!this.isConditionMet(q.conditional)) return;
                const grp = q.group_label || '';
                if (grp !== currentLabel || currentBucket === null) {
                    currentLabel = grp;
                    currentBucket = { label: grp, items: [] };
                    groups.push(currentBucket);
                }
                currentBucket.items.push(q);
            });
            return groups;
        },

        getSectionCompletion(sec) {
            if (sec.section_type === 'room_repeater') {
                const req = (sec.questions || []).filter(q => q.is_required);
                if (this.rooms.length === 0) return { filled: 0, total: Math.max(1, req.length), complete: false };
                const first = this.rooms[0];
                let filled = 0;
                req.forEach(q => {
                    if (String(first[q.field_key] ?? '').trim() !== '') filled++;
                });
                const total = Math.max(1, req.length);
                return { filled, total, complete: filled >= total };
            }

            const visible = (sec.questions || []).filter(q => this.isConditionMet(q.conditional));
            const req = visible.filter(q => q.is_required);
            const target = req.length > 0 ? req : visible;
            let filled = 0;

            target.forEach(q => {
                if (this.isFieldFilled(q)) filled++;
            });

            return {
                filled,
                total: target.length,
                complete: target.length > 0 && filled >= target.length,
            };
        },

        isFieldFilled(q) {
            const val = this.answers[q.field_key];
            if (q.field_type === 'checkbox_group') return Array.isArray(val) && val.length > 0;
            if (q.field_type === 'document_item') {
                const hasFile = Array.isArray(this.files[q.field_key]) && this.files[q.field_key].length > 0;
                return hasFile || (val && String(val.available || '').trim() !== '');
            }
            if (q.field_type === 'photo_checklist') {
                return val && String(val.status || '').trim() !== '';
            }
            return String(val ?? '').trim() !== '';
        },

        scrollToSection(sec) {
            this.openSections[sec.section_key] = true;
            this.activeSectionCode = sec.code;
            this.$nextTick(() => {
                const el = document.getElementById(`section-${sec.code}`);
                if (el) {
                    const y = el.getBoundingClientRect().top + window.scrollY - 88;
                    window.scrollTo({ top: y, behavior: 'smooth' });
                }
            });
        },

        goToNextSection(currentIdx) {
            if (currentIdx + 1 < this.sections.length) {
                this.scrollToSection(this.sections[currentIdx + 1]);
            } else {
                const el = document.getElementById('section-declaration');
                if (el) {
                    const y = el.getBoundingClientRect().top + window.scrollY - 88;
                    window.scrollTo({ top: y, behavior: 'smooth' });
                }
            }
        },

        toggleAllSections(openState) {
            this.sections.forEach(sec => {
                this.openSections[sec.section_key] = openState;
            });
        },

        getSupportWaUrl() {
            let phone = String(this.settings.support_whatsapp || '').replace(/\D/g, '');
            if (!phone) return '';
            if (phone.startsWith('0')) phone = '62' + phone.slice(1);
            const prop = this.registration.property_name || 'Properti Saya';
            const text = encodeURIComponent(`Halo, saya membutuhkan bantuan terkait pengisian formulir registrasi properti *${prop}*.`);
            return `https://wa.me/${phone}?text=${text}`;
        },

        // Debounced Auto-Save
        scheduleAutoSave() {
            if (this.registration.is_locked || this.registration.is_preview) return;
            this.syncRatesWithRooms();
            this.saveState = 'saving';
            if (this.saveTimer) clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => {
                this.performAutoSave();
            }, 1400);
        },

        async performAutoSave() {
            if (this.registration.is_locked || this.registration.is_preview) return;
            try {
                const res = await fetch(`${this.apiBase}/form_autosave.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        token: this.token,
                        answers: this.answers,
                        rooms: this.rooms,
                        rates: this.rates,
                        declarant_name: this.declarantName,
                        declarant_date: this.declarantDate,
                    }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.registration.progress_percent = json.data.progress_percent;
                    this.registration.property_name = json.data.property_name;
                    this.lastSavedLabel = this.formatTime(json.data.last_autosave_at);
                    this.saveState = 'saved';
                } else {
                    this.saveState = 'error';
                }
            } catch (e) {
                this.saveState = 'error';
            }
        },

        // GPS & Google Maps Parser
        parseGmapsUrl() {
            const url = this.gmapsInput.trim();
            if (!url) return;
            // Match @lat,lng or q=lat,lng or !3dlat!4dlng
            let match = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/)
                || url.match(/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/)
                || url.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);

            if (match) {
                this.answers.property_latitude = match[1];
                this.answers.property_longitude = match[2];
                this.gpsMessage = `Koordinat ditemukan: ${match[1]}, ${match[2]}`;
                this.scheduleAutoSave();
            } else {
                this.gpsMessage = 'Format link Google Maps tidak terbaca. Pastikan URL mengandung koordinat (@lat,lng).';
            }
        },

        detectMyLocation() {
            if (!navigator.geolocation) {
                this.gpsMessage = 'Browser Anda tidak mendukung deteksi GPS.';
                return;
            }
            this.gpsMessage = 'Mengambil koordinat GPS...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.answers.property_latitude = pos.coords.latitude.toFixed(6);
                    this.answers.property_longitude = pos.coords.longitude.toFixed(6);
                    this.gpsMessage = `Lokasi berhasil diambil (${this.answers.property_latitude}, ${this.answers.property_longitude}).`;
                    this.scheduleAutoSave();
                },
                () => {
                    this.gpsMessage = 'Izin lokasi ditolak atau GPS tidak aktif.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        },

        // Document Upload & Delete
        async uploadDocument(fieldKey, event) {
            if (this.registration.is_locked) return;
            const file = event.target.files?.[0];
            if (!file) return;

            this.uploadingField = fieldKey;
            const fd = new FormData();
            fd.append('token', this.token);
            fd.append('field_key', fieldKey);
            fd.append('file', file);

            try {
                const res = await fetch(`${this.apiBase}/form_upload.php`, {
                    method: 'POST',
                    body: fd,
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    if (!Array.isArray(this.files[fieldKey])) {
                        this.files[fieldKey] = [];
                    }
                    this.files[fieldKey].unshift(json.data);
                    if (this.answers[fieldKey] && typeof this.answers[fieldKey] === 'object') {
                        this.answers[fieldKey].available = 'Ya';
                    }
                    this.scheduleAutoSave();
                } else {
                    alert(json.message || 'Gagal mengupload dokumen.');
                }
            } catch (e) {
                alert('Terjadi kesalahan jaringan saat upload.');
            } finally {
                this.uploadingField = null;
                event.target.value = '';
            }
        },

        async deleteDocument(fieldKey, fileId) {
            if (this.registration.is_locked) return;
            if (!confirm('Hapus dokumen yang sudah diupload ini?')) return;

            try {
                const res = await fetch(`${this.apiBase}/form_upload.php`, {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: this.token, file_id: fileId }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.files[fieldKey] = (this.files[fieldKey] || []).filter(f => f.id !== fileId);
                    this.scheduleAutoSave();
                } else {
                    alert(json.message || 'Gagal menghapus dokumen.');
                }
            } catch (e) {
                alert('Gagal menghapus dokumen.');
            }
        },

        // Signature Pad
        initSignaturePad() {
            const canvas = document.getElementById('declarant-sig-canvas');
            if (!canvas || typeof window.SignaturePad === 'undefined') return;

            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext('2d').scale(ratio, ratio);

            this.sigPad = new window.SignaturePad(canvas, {
                backgroundColor: 'rgba(255,255,255,0)',
                penColor: '#0f172a',
            });

            if (this.declarantSignature && this.declarantSignature.startsWith('data:image/')) {
                this.sigPad.fromDataURL(this.declarantSignature);
            }

            if (this.registration.is_locked) {
                this.sigPad.off();
            } else {
                this.sigPad.addEventListener('endStroke', () => {
                    this.declarantSignature = this.sigPad.toDataURL('image/png');
                    this.clearError('declarant_signature');
                });
            }
        },

        clearSignature() {
            if (this.registration.is_locked || !this.sigPad) return;
            this.sigPad.clear();
            this.declarantSignature = '';
        },

        clearError(key) {
            if (this.errorFieldKeys[key]) {
                delete this.errorFieldKeys[key];
            }
        },

        // Final Submit
        async submitForm() {
            if (this.registration.is_locked || this.submitting) return;
            this.submitErrors = [];
            this.errorFieldKeys = {};

            if (!this.agreedStatement) {
                alert('Mohon centang kotak persetujuan Pernyataan Kebenaran Data terlebih dahulu.');
                return;
            }

            if (this.sigPad && !this.sigPad.isEmpty()) {
                this.declarantSignature = this.sigPad.toDataURL('image/png');
            }

            this.submitting = true;
            try {
                const res = await fetch(`${this.apiBase}/form_submit.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        token: this.token,
                        answers: this.answers,
                        rooms: this.rooms,
                        rates: this.rates,
                        declarant_name: this.declarantName,
                        declarant_date: this.declarantDate,
                        declarant_signature: this.declarantSignature,
                    }),
                });
                const json = await res.json();

                if (!res.ok || !json.success) {
                    if (Array.isArray(json.errors) && json.errors.length > 0) {
                        this.submitErrors = json.errors;
                        json.errors.forEach(err => {
                            this.errorFieldKeys[err.field_key] = true;
                        });
                        const first = json.errors[0];
                        this.openSectionsForCode(first.section_code);
                        this.$nextTick(() => {
                            const target = document.getElementById(`field-${first.field_key}`)
                                || document.getElementById(`section-${first.section_code}`)
                                || document.getElementById('section-declaration');
                            if (target) {
                                const y = target.getBoundingClientRect().top + window.scrollY - 100;
                                window.scrollTo({ top: y, behavior: 'smooth' });
                            }
                        });
                    } else {
                        alert(json.message || 'Gagal mengirim formulir.');
                    }
                    this.submitting = false;
                    return;
                }

                this.registration.status = 'submitted';
                this.registration.is_locked = true;
                this.registration.progress_percent = 100;
                this.registration.submitted_at = json.data.submitted_at;
                if (this.sigPad) this.sigPad.off();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (e) {
                alert('Terjadi kesalahan jaringan saat mengirim formulir.');
            } finally {
                this.submitting = false;
            }
        },

        openSectionsForCode(code) {
            const sec = this.sections.find(s => s.code === code);
            if (sec) {
                this.openSections[sec.section_key] = true;
            }
        },

        formatNumber(val) {
            const digits = String(val ?? '').replace(/\D/g, '');
            if (!digits) return '';
            return Number(digits).toLocaleString('id-ID');
        },

        formatBytes(bytes) {
            if (!bytes) return '0 B';
            const kb = bytes / 1024;
            if (kb < 1024) return `${kb.toFixed(1)} KB`;
            return `${(kb / 1024).toFixed(2)} MB`;
        },

        formatTime(dateTimeStr) {
            if (!dateTimeStr) return '';
            const parts = String(dateTimeStr).split(' ');
            if (parts.length > 1) return parts[1].slice(0, 5);
            return dateTimeStr;
        },
    };
}
