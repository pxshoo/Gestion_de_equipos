const MAX_UPLOAD_SIZE = 2 * 1024 * 1024;
const MAX_IMAGE_SIZE = 30 * 1024 * 1024;

async function optimizeCvImage(file) {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    try {
        if (bitmap.width * bitmap.height > 40000000 || Math.max(bitmap.width, bitmap.height) > 12000) {
            throw new Error('La imagen es demasiado grande. Usa una foto de hasta 40 megapíxeles.');
        }
        const canvas = document.createElement('canvas');
        const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('No se pudo preparar la imagen en este dispositivo.');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        for (const quality of [0.88, 0.78, 0.68, 0.58]) {
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
            if (blob && blob.size <= MAX_UPLOAD_SIZE) {
                return new File([blob], file.name.replace(/\.(jpe?g|png)$/i, '') + '.jpg', { type: 'image/jpeg' });
            }
        }
        throw new Error('No pudimos reducir la foto a 2 MB sin perder demasiada calidad. Prueba una imagen más pequeña.');
    } finally {
        bitmap.close();
    }
}

export default (initial = {}) => ({
    state: initial.success ? 'success' : 'idle',
    successMessage: initial.message || '',
    errors: initial.errors || [],
    errorTitle: 'No pudimos cargar tu CV.',
    needsReload: false,
    fileName: '',
    fileSize: '',
    fileError: '',
    positionLabel: initial.positionLabel || '',
    controller: null,
    disposed: false,

    get isSubmitting() { return this.state === 'uploading' || this.state === 'optimizing'; },
    get succeeded() { return this.state === 'success'; },
    get showReceipt() { return this.isSubmitting || this.succeeded; },

    fileProblem(file) {
        if (!file) return 'Selecciona tu currículum en PDF, JPG o PNG.';
        const formats = [
            [/\.pdf$/i, 'application/pdf'],
            [/\.jpe?g$/i, 'image/jpeg'],
            [/\.png$/i, 'image/png'],
        ];
        if (!formats.some(([extension, type]) => extension.test(file.name) && (!file.type || file.type === type))) {
            return 'Selecciona un archivo PDF, JPG o PNG para enviar tu currículum.';
        }
        const isImage = /\.(jpe?g|png)$/i.test(file.name);
        if (file.size > (isImage ? MAX_IMAGE_SIZE : MAX_UPLOAD_SIZE)) return isImage ? 'La foto supera los 30 MB. Selecciona una imagen más pequeña.' : 'El PDF supera los 2 MB. Selecciona un archivo más pequeño.';
        return '';
    },

    selectFile(event) {
        const file = event.target.files[0];
        this.fileName = '';
        this.fileSize = '';
        this.fileError = '';
        this.errors = [];
        this.needsReload = false;
        if (!file) return;
        this.fileError = this.fileProblem(file);
        if (this.fileError) { event.target.value = ''; return; }
        this.fileName = file.name;
        this.fileSize = Math.max(1, Math.round(file.size / 1024)) + ' KB' + (file.size > MAX_UPLOAD_SIZE ? ' · Se optimizará antes de enviar' : '');
    },

    failure(messages, { uncertain = false, reload = false } = {}) {
        if (this.disposed) return;
        this.state = 'idle';
        this.errors = messages;
        this.errorTitle = uncertain ? 'No recibimos la confirmación.' : 'No pudimos cargar tu CV.';
        this.needsReload = reload;
        this.$nextTick(() => this.$refs.errors?.focus({ preventScroll: true }));
    },

    unconfirmed() {
        this.failure(['Es posible que el archivo se haya guardado, pero no recibimos la confirmación. Revisa tu conexión antes de volver a enviarlo.'], { uncertain: true });
    },

    async submit(event) {
        if (this.isSubmitting || this.succeeded) return;
        const form = event.currentTarget;
        if (!form.reportValidity()) return;
        this.fileError = this.fileProblem(this.$refs.file.files[0]);
        if (this.fileError) { this.$refs.file.focus(); return; }

        // Preserve the selected file before disabling the form during processing.
        const file = this.$refs.file.files[0];
        const body = new FormData(form);
        if (file.size > MAX_UPLOAD_SIZE && /\.(jpe?g|png)$/i.test(file.name)) {
            this.state = 'optimizing';
            this.errors = [];
            try {
                const optimized = await optimizeCvImage(file);
                if (this.disposed) return;
                body.set('cv', optimized, optimized.name);
            } catch (error) {
                this.failure([error.message || 'No pudimos optimizar la foto. Prueba con una imagen más pequeña.']);
                return;
            }
        }

        const controller = new AbortController();
        this.controller = controller;
        this.errors = [];
        this.needsReload = false;
        this.state = 'uploading';
        this.$nextTick(() => this.$refs.receipt?.focus({ preventScroll: true }));
        const timeout = setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(form.action, {
                method: 'POST', body, credentials: 'same-origin', redirect: 'error',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            if (response.status === 419) {
                this.failure(['El formulario caducó. Recarga esta página y vuelve a seleccionar tu CV.'], { reload: true });
                return;
            }
            if (response.status === 429) {
                this.failure(['Se alcanzó el límite de envíos. Espera un momento antes de volver a intentarlo.']);
                return;
            }
            if (response.status === 413) {
                this.failure(['El servidor rechazó el tamaño del archivo. Selecciona un PDF, JPG o PNG de hasta 2 MB.']);
                return;
            }
            const data = await response.json();
            if (this.disposed) return;
            if (!response.ok) {
                const messages = ['applied_position', 'cv'].flatMap(key => Array.isArray(data.errors?.[key]) ? data.errors[key] : [])
                    .filter(message => typeof message === 'string' && message.trim()).slice(0, 4);
                this.failure(messages.length
                    ? messages
                    : ['No pudimos guardar tu CV. Inténtalo nuevamente más tarde.']);
                return;
            }
            if (data.success !== true || typeof data.message !== 'string' || !data.message.trim()) {
                this.unconfirmed();
                return;
            }
            this.successMessage = data.message;
            this.state = 'success';
            this.$nextTick(() => this.$refs.receipt?.focus({ preventScroll: true }));
        } catch (_) {
            // A broken connection does not prove the server failed to save the CV.
            this.unconfirmed();
        } finally {
            clearTimeout(timeout);
            if (this.controller === controller) this.controller = null;
        }
    },

    reset() {
        if (this.isSubmitting) return;
        this.$refs.form.reset();
        this.state = 'idle';
        this.successMessage = '';
        this.positionLabel = '';
        this.fileName = '';
        this.fileSize = '';
        this.fileError = '';
        this.errors = [];
        this.needsReload = false;
        this.$nextTick(() => this.$refs.form.elements.applied_position.focus({ preventScroll: true }));
    },

    restore(event) {
        if (event.persisted && this.isSubmitting) {
            this.controller?.abort();
            this.unconfirmed();
        }
    },

    destroy() { this.disposed = true; this.controller?.abort(); },
});
