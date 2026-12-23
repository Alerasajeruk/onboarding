/**
 * Admin CMS Alpine.js Controllers
 */

function adminLogout() {
    fetch(`${window.ADMIN_API}/auth.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.CSRF_TOKEN,
        },
        body: JSON.stringify({ action: 'logout' }),
    }).finally(() => {
        window.location.href = 'login.php';
    });
}

function adminDashboardApp() {
    return {
        loading: true,
        items: [],
        counts: { total: 0, invited: 0, draft: 0, submitted: 0, revision_needed: 0, verified: 0 },
        searchQuery: '',
        statusFilter: 'all',
        searchTimer: null,

        // Create Link Modal
        showCreateModal: false,
        creating: false,
        createForm: {
            property_name: '',
            client_name: '',
            client_whatsapp: '',
            client_email: '',
            admin_note: '',
        },
        createdLinkResult: null,

        // Revision Modal
        showRevisionModal: false,
        revisionTarget: null,
        revisionNote: '',
        savingRevision: false,

        // Password-Protected Delete Modal
        showDeleteModal: false,
        deleteTarget: null,
        deleteForm: { deleter_name: '', password: '' },
        deleteError: '',
        deleting: false,

        // Edit Property / PIC Info Modal
        showEditModal: false,
        savingEdit: false,
        editForm: {
            id: 0,
            property_name: '',
            client_name: '',
            client_whatsapp: '',
            client_email: '',
            admin_note: '',
        },

        toastMsg: '',

        hasPerm(p) {
            if (window.ADMIN_IS_SUPER) return true;
            return Array.isArray(window.ADMIN_PERMISSIONS) && window.ADMIN_PERMISSIONS.includes(p);
        },

        async init() {
            await this.fetchRegistrations();
        },

        async fetchRegistrations() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    status: this.statusFilter,
                    q: this.searchQuery,
                });
                const res = await fetch(`${window.ADMIN_API}/registrations.php?${params.toString()}`);
                if (res.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }
                const json = await res.json();
                if (json.success) {
                    this.items = json.data.items || [];
                    this.counts = json.data.counts || this.counts;
                }
            } finally {
                this.loading = false;
            }
        },

        onSearchInput() {
            if (this.searchTimer) clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.fetchRegistrations(), 300);
        },

        openCreateModal() {
            this.createdLinkResult = null;
            this.createForm = {
                property_name: '',
                client_name: '',
                client_whatsapp: '',
                client_email: '',
                admin_note: '',
            };
            this.showCreateModal = true;
        },

        async createRegistrationLink() {
            if (!this.createForm.property_name.trim() || this.creating) return;
            this.creating = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/registrations.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN,
                    },
                    body: JSON.stringify(this.createForm),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal membuat link registrasi.');
                    return;
                }
                this.createdLinkResult = {
                    ...json.data,
                    client_name: this.createForm.client_name,
                    client_whatsapp: this.createForm.client_whatsapp,
                };
                await this.fetchRegistrations();
            } finally {
                this.creating = false;
            }
        },

        copyLink(url) {
            navigator.clipboard.writeText(url).then(() => {
                this.showToast('Link registrasi berhasil disalin!');
            });
        },

        getWhatsAppShareUrl(item) {
            let phone = String(item.client_whatsapp || '').replace(/\D/g, '');
            if (phone.startsWith('0')) {
                phone = '62' + phone.slice(1);
            }
            const greeting = item.client_name ? `Halo ${item.client_name},` : 'Halo,';
            let text = '';

            if (item.status === 'draft' && item.progress_percent > 0) {
                text = `${greeting}\n\nPengisian formulir registrasi properti *${item.property_name}* saat ini sudah mencapai *${item.progress_percent}%*.\n\nAnda dapat melanjutkan pengisian kapan saja melalui link berikut (data sebelumnya sudah tersimpan otomatis):\n${item.share_url}\n\nHubungi kami jika membutuhkan bantuan. Terima kasih!`;
            } else if (item.status === 'revision_needed') {
                const rev = item.revision_note ? `\nCatatan: _${item.revision_note}_\n` : '';
                text = `${greeting}\n\nMohon bantuan untuk melengkapi/merevisi beberapa data pada formulir properti *${item.property_name}*.${rev}\nSilakan buka kembali melalui link berikut:\n${item.share_url}\n\nTerima kasih!`;
            } else if (item.status === 'verified') {
                text = `${greeting}\n\nTerima kasih! Seluruh data & dokumen registrasi properti *${item.property_name}* telah selesai kami verifikasi untuk proses onboarding Booking.com.\n\nArsip formulir Anda:\n${item.share_url}`;
            } else {
                text = `${greeting}\n\nBerikut adalah link formulir pendaftaran properti *${item.property_name}* untuk persiapan aktivasi Booking.com:\n\n${item.share_url}\n\nData Anda akan tersimpan otomatis saat diisi. Terima kasih!`;
            }

            const encoded = encodeURIComponent(text);
            return phone ? `https://wa.me/${phone}?text=${encoded}` : `https://wa.me/?text=${encoded}`;
        },

        openEditModal(item) {
            this.editForm = {
                id: item.id,
                property_name: item.property_name || '',
                client_name: item.client_name || '',
                client_whatsapp: item.client_whatsapp || '',
                client_email: item.client_email || '',
                admin_note: item.admin_note || '',
            };
            this.showEditModal = true;
        },

        async submitEditInfo() {
            if (!this.editForm.property_name.trim() || this.savingEdit) return;
            this.savingEdit = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/registrations.php`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN,
                    },
                    body: JSON.stringify({ ...this.editForm, action: 'edit_info' }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.showEditModal = false;
                    this.showToast('Info properti & PIC diperbarui.');
                    await this.fetchRegistrations();
                } else {
                    alert(json.message || 'Gagal menyimpan perubahan.');
                }
            } finally {
                this.savingEdit = false;
            }
        },

        openRevisionModal(item) {
            this.revisionTarget = item;
            this.revisionNote = item.revision_note || '';
            this.showRevisionModal = true;
        },

        async submitRevisionRequest() {
            if (!this.revisionTarget || this.savingRevision) return;
            this.savingRevision = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/registrations.php`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        id: this.revisionTarget.id,
                        action: 'request_revision',
                        revision_note: this.revisionNote,
                    }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.showRevisionModal = false;
                    this.showToast('Formulir dibuka kembali untuk revisi.');
                    await this.fetchRegistrations();
                } else {
                    alert(json.message || 'Gagal membuka revisi.');
                }
            } finally {
                this.savingRevision = false;
            }
        },

        openDeleteModal(item) {
            this.deleteTarget = item;
            this.deleteForm = {
                deleter_name: window.ADMIN_FULL_NAME || '',
                password: '',
            };
            this.deleteError = '';
            this.showDeleteModal = true;
        },

        async submitDeleteRegistration() {
            if (!this.deleteTarget || this.deleting) return;
            if (!this.deleteForm.deleter_name.trim() || !this.deleteForm.password) {
                this.deleteError = 'Nama penghapus dan password akun Anda wajib diisi.';
                return;
            }
            this.deleteError = '';
            this.deleting = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/registrations.php`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN,
                    },
                    body: JSON.stringify({
                        id: this.deleteTarget.id,
                        deleter_name: this.deleteForm.deleter_name.trim(),
                        password: this.deleteForm.password,
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    this.deleteError = json.message || 'Gagal menghapus data.';
                    return;
                }
                this.showDeleteModal = false;
                this.showToast('Registrasi properti dihapus & dicatat di log audit.');
                await this.fetchRegistrations();
            } catch (e) {
                this.deleteError = 'Terjadi kesalahan jaringan.';
            } finally {
                this.deleting = false;
            }
        },

        statusBadge(status) {
            const map = {
                invited: { label: 'Belum Dibuka', cls: 'bg-slate-100 text-slate-600 border-slate-200' },
                draft: { label: 'Sedang Diisi', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
                submitted: { label: 'Menunggu Verifikasi', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
                revision_needed: { label: 'Perlu Revisi', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
                verified: { label: 'Terverifikasi', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
            };
            return map[status] || { label: status, cls: 'bg-slate-100 text-slate-600 border-slate-200' };
        },

        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => {
                if (this.toastMsg === msg) this.toastMsg = '';
            }, 3000);
        },
    };
}

function adminBuilderApp() {
    return {
        loading: true,
        sections: [],
        selectedSection: null,
        questions: [],
        sortableInstance: null,
        toastMsg: '',

        // Section Modal
        showSectionModal: false,
        editingSectionId: null,
        secForm: { code: '', title: '', description: '', section_type: 'standard', is_active: true },
        savingSection: false,

        // Question Modal
        showQuestionModal: false,
        editingQuestionId: null,
        qForm: {
            group_label: '',
            label: '',
            field_type: 'text',
            options_text: '',
            column_span: 6,
            placeholder: '',
            help_text: '',
            is_required: false,
            is_active: true,
            cond_field_key: '',
            cond_value: '',
        },
        savingQuestion: false,

        fieldTypes: [
            { value: 'text', label: 'Teks Singkat (1 Baris)' },
            { value: 'textarea', label: 'Teks Panjang (Paragraf)' },
            { value: 'number', label: 'Angka' },
            { value: 'email', label: 'Email' },
            { value: 'phone', label: 'Nomor Telepon / WA' },
            { value: 'url', label: 'Link URL / Google Drive' },
            { value: 'date', label: 'Tanggal' },
            { value: 'time', label: 'Jam (Check-in / Check-out)' },
            { value: 'select', label: 'Dropdown (Pilihan Tunggal)' },
            { value: 'radio_cards', label: 'Kartu Pilihan (Ya / Tidak / Opsi)' },
            { value: 'facility_toggle', label: 'Chip Fasilitas (Ada / Tidak)' },
            { value: 'checkbox_group', label: 'Multi-Centang (Checkbox Group)' },
            { value: 'document_item', label: 'Dokumen + Upload File' },
            { value: 'photo_checklist', label: 'Checklist Foto (Ada / Belum)' },
        ],

        async init() {
            await this.fetchSections();
            if (this.sections.length > 0) {
                await this.selectSection(this.sections[0]);
            }
            this.loading = false;
        },

        async fetchSections() {
            const res = await fetch(`${window.ADMIN_API}/sections.php`);
            if (res.status === 401) { window.location.href = 'login.php'; return; }
            const json = await res.json();
            if (json.success) {
                this.sections = json.data || [];
                if (this.selectedSection) {
                    const updated = this.sections.find(s => s.id === this.selectedSection.id);
                    if (updated) this.selectedSection = updated;
                }
            }
        },

        async selectSection(sec) {
            this.selectedSection = sec;
            const res = await fetch(`${window.ADMIN_API}/questions.php?section_id=${sec.id}`);
            const json = await res.json();
            if (json.success) {
                this.questions = json.data || [];
                this.$nextTick(() => this.initSortable());
            }
        },

        initSortable() {
            const el = document.getElementById('questions-sortable-list');
            if (!el || typeof window.Sortable === 'undefined') return;
            if (this.sortableInstance) {
                this.sortableInstance.destroy();
            }
            this.sortableInstance = new window.Sortable(el, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: async () => {
                    const ids = Array.from(el.querySelectorAll('[data-qid]')).map(node => Number(node.dataset.qid));
                    await fetch(`${window.ADMIN_API}/questions.php`, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                        body: JSON.stringify({ action: 'reorder', ids }),
                    });
                    this.showToast('Urutan pertanyaan disimpan.');
                },
            });
        },

        // Section Modal Actions
        openAddSection() {
            this.editingSectionId = null;
            this.secForm = { code: '', title: '', description: '', section_type: 'standard', is_active: true };
            this.showSectionModal = true;
        },

        openEditSection(sec) {
            this.editingSectionId = sec.id;
            this.secForm = {
                code: sec.code,
                title: sec.title,
                description: sec.description || '',
                section_type: sec.section_type,
                is_active: !!sec.is_active,
            };
            this.showSectionModal = true;
        },

        async saveSection() {
            if (!this.secForm.code.trim() || !this.secForm.title.trim() || this.savingSection) return;
            this.savingSection = true;
            try {
                const isEdit = !!this.editingSectionId;
                const payload = isEdit ? { ...this.secForm, id: this.editingSectionId, action: 'update' } : this.secForm;
                const res = await fetch(`${window.ADMIN_API}/sections.php`, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal menyimpan section.');
                    return;
                }
                this.showSectionModal = false;
                await this.fetchSections();
                this.showToast(isEdit ? 'Section diperbarui.' : 'Section baru ditambahkan.');
            } finally {
                this.savingSection = false;
            }
        },

        async deleteSection(sec) {
            if (!confirm(`Hapus section "${sec.code}. ${sec.title}" beserta seluruh pertanyaannya?`)) return;
            const res = await fetch(`${window.ADMIN_API}/sections.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({ id: sec.id }),
            });
            const json = await res.json();
            if (res.ok && json.success) {
                this.selectedSection = null;
                this.questions = [];
                await this.fetchSections();
                if (this.sections.length > 0) await this.selectSection(this.sections[0]);
                this.showToast('Section dihapus.');
            }
        },

        // Question Modal & Quick Actions
        openAddQuestion() {
            this.editingQuestionId = null;
            this.qForm = {
                group_label: '',
                label: '',
                field_type: 'text',
                options_text: '',
                column_span: 6,
                placeholder: '',
                help_text: '',
                is_required: false,
                is_active: true,
                cond_field_key: '',
                cond_value: '',
            };
            this.showQuestionModal = true;
        },

        openEditQuestion(q) {
            this.editingQuestionId = q.id;
            this.qForm = {
                group_label: q.group_label || '',
                label: q.label,
                field_type: q.field_type,
                options_text: Array.isArray(q.options) ? q.options.join(', ') : '',
                column_span: Number(q.column_span || 6),
                placeholder: q.placeholder || '',
                help_text: q.help_text || '',
                is_required: !!q.is_required,
                is_active: !!q.is_active,
                cond_field_key: q.conditional?.field_key || '',
                cond_value: q.conditional?.value || '',
            };
            this.showQuestionModal = true;
        },

        async saveQuestion() {
            if (!this.qForm.label.trim() || !this.selectedSection || this.savingQuestion) return;
            this.savingQuestion = true;
            try {
                const options = this.qForm.options_text
                    .split(/[\n,]/)
                    .map(s => s.trim())
                    .filter(Boolean);

                const isEdit = !!this.editingQuestionId;
                const payload = {
                    ...this.qForm,
                    section_id: this.selectedSection.id,
                    options,
                };
                if (isEdit) payload.id = this.editingQuestionId;

                const res = await fetch(`${window.ADMIN_API}/questions.php`, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal menyimpan pertanyaan.');
                    return;
                }
                this.showQuestionModal = false;
                await this.selectSection(this.selectedSection);
                await this.fetchSections();
                this.showToast(isEdit ? 'Pertanyaan diperbarui.' : 'Pertanyaan baru ditambahkan.');
            } finally {
                this.savingQuestion = false;
            }
        },

        async toggleQuestionFlag(q, flagName) {
            q[flagName] = !q[flagName];
            await fetch(`${window.ADMIN_API}/questions.php`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({
                    action: 'toggle_flags',
                    id: q.id,
                    is_required: q.is_required,
                    is_active: q.is_active,
                }),
            });
            this.showToast('Perubahan disimpan.');
        },

        async deleteQuestion(q) {
            const extra = q.is_system ? ' (Pertanyaan bawaan sistem — lebih disarankan menonaktifkan saja agar data lama tetap rapi.)' : '';
            if (!confirm(`Hapus pertanyaan "${q.label}"?${extra}`)) return;
            const res = await fetch(`${window.ADMIN_API}/questions.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({ id: q.id }),
            });
            const json = await res.json();
            if (res.ok && json.success) {
                await this.selectSection(this.selectedSection);
                await this.fetchSections();
                this.showToast('Pertanyaan dihapus.');
            }
        },

        needsOptions(type) {
            return ['select', 'radio_cards', 'facility_toggle', 'checkbox_group', 'photo_checklist'].includes(type);
        },

        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => {
                if (this.toastMsg === msg) this.toastMsg = '';
            }, 2500);
        },
    };
}


function adminUsersApp() {
    return {
        activeTab: 'users', // users | roles | logs
        loading: true,
        users: [],
        roles: [],
        allPermissions: {},
        deletionLogs: [],
        toastMsg: '',

        // User Modal
        showUserModal: false,
        editingUserId: null,
        userForm: { username: '', full_name: '', password: '', role_id: '', is_active: true },
        savingUser: false,

        // Role Modal
        showRoleModal: false,
        editingRoleId: null,
        roleForm: { name: '', description: '', permissions: [] },
        savingRole: false,

        async init() {
            await Promise.all([this.fetchRoles(), this.fetchUsers()]);
            this.loading = false;
        },

        async fetchUsers() {
            const res = await fetch(`${window.ADMIN_API}/users.php`);
            if (res.status === 401) { window.location.href = 'login.php'; return; }
            if (res.status === 403) { window.location.href = 'index.php'; return; }
            const json = await res.json();
            if (json.success) {
                this.users = json.data.users || [];
                this.deletionLogs = json.data.deletion_logs || [];
            }
        },

        async fetchRoles() {
            const res = await fetch(`${window.ADMIN_API}/roles.php`);
            const json = await res.json();
            if (json.success) {
                this.roles = json.data.roles || [];
                this.allPermissions = json.data.all_permissions || {};
            }
        },

        openAddUser() {
            this.editingUserId = null;
            this.userForm = {
                username: '',
                full_name: '',
                password: '',
                role_id: this.roles[0]?.id || '',
                is_active: true,
            };
            this.showUserModal = true;
        },

        openEditUser(u) {
            this.editingUserId = u.id;
            this.userForm = {
                username: u.username,
                full_name: u.full_name,
                password: '',
                role_id: u.role_id || (this.roles[0]?.id || ''),
                is_active: !!u.is_active,
            };
            this.showUserModal = true;
        },

        async saveUser() {
            if (this.savingUser) return;
            this.savingUser = true;
            try {
                const isEdit = !!this.editingUserId;
                const payload = isEdit ? { ...this.userForm, id: this.editingUserId } : this.userForm;
                const res = await fetch(`${window.ADMIN_API}/users.php`, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal menyimpan user.');
                    return;
                }
                this.showUserModal = false;
                await this.fetchUsers();
                await this.fetchRoles();
                this.showToast(isEdit ? 'User diperbarui.' : 'User baru ditambahkan.');
            } finally {
                this.savingUser = false;
            }
        },

        async deleteUser(u) {
            if (!confirm(`Hapus user "${u.full_name}" (${u.username})?`)) return;
            const res = await fetch(`${window.ADMIN_API}/users.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({ id: u.id }),
            });
            const json = await res.json();
            if (res.ok && json.success) {
                await this.fetchUsers();
                await this.fetchRoles();
                this.showToast('User dihapus.');
            } else {
                alert(json.message || 'Gagal menghapus user.');
            }
        },

        openAddRole() {
            this.editingRoleId = null;
            this.roleForm = { name: '', description: '', permissions: ['registrations.view'] };
            this.showRoleModal = true;
        },

        openEditRole(r) {
            this.editingRoleId = r.id;
            this.roleForm = {
                name: r.name,
                description: r.description || '',
                permissions: [...(r.permissions || [])],
            };
            this.showRoleModal = true;
        },

        toggleRolePerm(permKey) {
            const idx = this.roleForm.permissions.indexOf(permKey);
            if (idx >= 0) this.roleForm.permissions.splice(idx, 1);
            else this.roleForm.permissions.push(permKey);
        },

        async saveRole() {
            if (!this.roleForm.name.trim() || this.savingRole) return;
            this.savingRole = true;
            try {
                const isEdit = !!this.editingRoleId;
                const payload = isEdit ? { ...this.roleForm, id: this.editingRoleId } : this.roleForm;
                const res = await fetch(`${window.ADMIN_API}/roles.php`, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    alert(json.message || 'Gagal menyimpan role.');
                    return;
                }
                this.showRoleModal = false;
                await this.fetchRoles();
                await this.fetchUsers();
                this.showToast(isEdit ? 'Role diperbarui.' : 'Role baru ditambahkan.');
            } finally {
                this.savingRole = false;
            }
        },

        async deleteRole(r) {
            if (!confirm(`Hapus role "${r.name}"?`)) return;
            const res = await fetch(`${window.ADMIN_API}/roles.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                body: JSON.stringify({ id: r.id }),
            });
            const json = await res.json();
            if (res.ok && json.success) {
                await this.fetchRoles();
                this.showToast('Role dihapus.');
            } else {
                alert(json.message || 'Gagal menghapus role.');
            }
        },

        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => {
                if (this.toastMsg === msg) this.toastMsg = '';
            }, 3000);
        },
    };
}


function adminSettingsApp() {
    return {
        loading: true,
        saving: false,
        uploadingLogo: false,
        savingPw: false,
        toastMsg: '',
        settings: {
            brand_name: 'Property Registration',
            brand_tagline: 'Booking.com Property Data Requirement',
            brand_logo_url: '',
            primary_color: '#003580',
            support_whatsapp: '',
            support_label: 'Butuh Bantuan?',
            welcome_headline: '',
            welcome_subtext: '',
            thankyou_message: '',
        },
        pwForm: {
            current_password: '',
            new_password: '',
        },
        colorPresets: [
            { name: 'Booking Navy', hex: '#003580' },
            { name: 'Emerald Resort', hex: '#047857' },
            { name: 'Royal Indigo', hex: '#3730a3' },
            { name: 'Luxury Charcoal', hex: '#1e293b' },
            { name: 'Terracotta Villa', hex: '#9a3412' },
        ],

        async init() {
            const res = await fetch(`${window.ADMIN_API}/settings.php?_t=${Date.now()}`, { cache: 'no-store' });
            if (res.status === 401) { window.location.href = 'login.php'; return; }
            const json = await res.json();
            if (json.success && json.data?.settings) {
                this.settings = { ...this.settings, ...json.data.settings };
            }
            this.loading = false;
        },

        async uploadLogo(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.uploadingLogo = true;
            const fd = new FormData();
            fd.append('logo_file', file);
            try {
                const res = await fetch(`${window.ADMIN_API}/settings.php`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: fd,
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.settings.brand_logo_url = json.data.brand_logo_url;
                    this.showToast('Logo berhasil diupload!');
                } else {
                    alert(json.message || 'Gagal upload logo.');
                }
            } finally {
                this.uploadingLogo = false;
                event.target.value = '';
            }
        },

        async saveBranding() {
            if (this.saving) return;
            this.saving = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/settings.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify({ action: 'save_branding', settings: this.settings }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.showToast('Pengaturan branding berhasil disimpan!');
                } else {
                    alert(json.message || 'Gagal menyimpan pengaturan.');
                }
            } finally {
                this.saving = false;
            }
        },

        async changeMyPassword() {
            if (this.savingPw) return;
            this.savingPw = true;
            try {
                const res = await fetch(`${window.ADMIN_API}/settings.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN },
                    body: JSON.stringify({ action: 'change_password', ...this.pwForm }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.pwForm = { current_password: '', new_password: '' };
                    this.showToast('Password Anda berhasil diperbarui!');
                } else {
                    alert(json.message || 'Gagal mengubah password.');
                }
            } finally {
                this.savingPw = false;
            }
        },

        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => {
                if (this.toastMsg === msg) this.toastMsg = '';
            }, 3000);
        },
    };
}
