    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('hrCandidateDetails', () => ({
                    loading: false,
                    closing: false,
                    error: '',
                    content: '',
                    url: '',
                    triggerId: '',
                    controller: null,
                    previousOverflow: null,
                    open(detail) {
                        this.url = detail.url;
                        this.triggerId = detail.triggerId;
                        this.previousOverflow = document.documentElement.style.overflow;
                        this.$refs.dialog.showModal();
                        document.documentElement.style.overflow = 'hidden';
                        this.load();
                    },
                    async load() {
                        this.controller?.abort();
                        const controller = new AbortController();
                        this.controller = controller;
                        this.loading = true;
                        this.error = '';
                        this.content = '';
                        const timeout = setTimeout(() => controller.abort(), 10000);
                        try {
                            const response = await fetch(this.url, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
                            if ([401, 403].includes(response.status) || response.redirected) throw new Error('Tu sesión venció o ya no tienes permiso para ver esta postulación. Vuelve a iniciar sesión.');
                            if (response.status === 404) throw new Error('Esta postulación ya no está disponible. Actualiza el listado de candidatos.');
                            if (!response.ok) throw new Error('No se pudo cargar la ficha. Inténtalo nuevamente.');
                            const html = await response.text();
                            if (this.controller === controller && this.$refs.dialog.open) this.content = html;
                        } catch (error) {
                            if (this.controller === controller && this.$refs.dialog.open) this.error = error.name === 'AbortError' ? 'La ficha tardó demasiado en responder. Inténtalo nuevamente.' : error.message;
                        } finally {
                            clearTimeout(timeout);
                            if (this.controller === controller) this.loading = false;
                        }
                    },
                    trapFocus(event) {
                        const items = [...this.$refs.dialog.querySelectorAll('button:not(:disabled), a[href], summary, [tabindex]:not([tabindex="-1"])')].filter(node => node.getClientRects().length);
                        const target = event.shiftKey && document.activeElement === items[0] ? items.at(-1) : (!event.shiftKey && document.activeElement === items.at(-1) ? items[0] : null);
                        if (target) { event.preventDefault(); target.focus(); }
                    },
                    async close() {
                        if (!this.$refs.dialog.open || this.closing) return;
                        this.closing = true;
                        await window.AppMotion?.exitDialog(this.$refs.dialog);
                        if (this.$refs.dialog.open) this.$refs.dialog.close();
                        this.closing = false;
                    },
                    closed() {
                        this.controller?.abort();
                        this.controller = null;
                        this.content = '';
                        this.loading = false;
                        if (this.previousOverflow !== null) document.documentElement.style.overflow = this.previousOverflow;
                        this.previousOverflow = null;
                        document.getElementById(this.triggerId)?.focus();
                    },
                    destroy() {
                        this.controller?.abort();
                        if (this.previousOverflow !== null) document.documentElement.style.overflow = this.previousOverflow;
                    },
                }));
                Alpine.data('hrCvMonitor', (url, initial) => ({
                    processing: initial,
                    pendingRows: {},
                    pollError: '',
                    stopped: false,
                    polling: false,
                    delay: 2000,
                    timer: null,
                    controller: null,
                    init() { this.schedule(500); },
                    destroy() { this.stopped = true; clearTimeout(this.timer); this.controller?.abort(); },
                    activeIds() {
                        return Object.keys(this.processing).filter(id => ['pending', 'processing'].includes(this.processing[id].status) || this.pendingRows[id]);
                    },
                    schedule(delay = this.delay) {
                        if (!this.stopped && this.activeIds().length) this.timer = setTimeout(() => this.poll(), delay);
                    },
                    async poll() {
                        if (this.stopped || this.polling) return;
                        if (document.hidden) { this.schedule(4000); return; }
                        const ids = this.activeIds();
                        if (!ids.length) return;
                        this.polling = true;
                        this.controller = new AbortController();
                        const timeout = setTimeout(() => this.controller.abort(), 10000);
                        try {
                            const endpoint = new URL(url, window.location.origin);
                            ids.forEach(id => endpoint.searchParams.append('ids[]', id));
                            const response = await fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store', signal: this.controller.signal });
                            if ([401, 403].includes(response.status)) {
                                this.stopped = true;
                                this.pollError = 'La sesión venció o ya no tienes acceso. Inicia sesión de nuevo para consultar el avance.';
                                return;
                            }
                            if (!response.ok) throw new Error('No se pudo consultar el avance.');
                            const result = await response.json();
                            if (!result.candidates || typeof result.candidates !== 'object') throw new Error('Respuesta inesperada.');
                            if (this.stopped) return;
                            for (const id of ids) {
                                const previous = this.processing[id];
                                const current = result.candidates[id];
                                if (!current) {
                                    this.processing[id] = { ...previous, status: 'failed', label: 'Registro no disponible', error_title: 'Postulación no disponible', error: 'No se encontró esta postulación.', error_code: 'not_found', hint: 'Actualiza los resultados para consultar el listado actual.' };
                                    delete this.pendingRows[id];
                                    continue;
                                }
                                if (!['pending', 'processing', 'completed', 'failed'].includes(current.status) || !Number.isInteger(current.progress) || current.progress < 0 || current.progress > 100) throw new Error('Avance inválido.');
                                this.processing[id] = current;
                                if (previous.status !== current.status) window.dispatchEvent(new CustomEvent('hr-cv-updated', { detail: { previous: previous.status, status: current.status } }));
                                if (['completed', 'failed'].includes(current.status) && current.row_html) {
                                    const row = this.$root.querySelector('[data-candidate-id="' + id + '"]');
                                    if (row?.dataset.statusSaving === 'true') { this.pendingRows[id] = true; continue; }
                                    const body = document.createElement('div');
                                    body.innerHTML = current.row_html.trim();
                                    const fresh = body.firstElementChild;
                                    if (row && fresh?.dataset.candidateId === id) row.replaceWith(fresh);
                                    delete this.pendingRows[id];
                                }
                            }
                            this.pollError = '';
                            this.delay = 2000;
                        } catch (_) {
                            if (!this.stopped) {
                                this.pollError = 'No se pudo consultar el avance. Se reintentará automáticamente; el CV puede seguir procesándose.';
                                this.delay = Math.min(this.delay * 2, 15000);
                            }
                        } finally {
                            clearTimeout(timeout);
                            this.polling = false;
                            this.schedule();
                        }
                    },
                }));
                Alpine.data('hrCandidateCard', (initialStatus, url) => ({
                    status: initialStatus,
                    statusLabels: @json(\App\Models\Candidato::ESTADOS),
                    savedStatus: initialStatus,
                    saving: false,
                    failed: false,
                    message: '',
                    async save() {
                        if (this.saving) return;
                        this.saving = true;
                        this.failed = false;
                        this.message = 'Guardando…';
                        try {
                            const response = await fetch(url, {
                                method: 'PATCH',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: JSON.stringify({ status: this.status }),
                            });
                            if (!response.ok) throw new Error('No se pudo guardar el estado. Recarga la página e inténtalo otra vez.');
                            const result = await response.json();
                            if (result.success !== true) throw new Error('No se confirmó el cambio. Inténtalo otra vez.');
                            const previous = this.savedStatus;
                            this.savedStatus = this.status;
                            window.dispatchEvent(new CustomEvent('hr-status-updated', { detail: { previous, status: this.status } }));
                            this.message = 'Estado actualizado';
                            window.AppMotion?.confirm(this.$root.querySelector('.hr-status-badge'));
                        } catch (error) {
                            this.status = this.savedStatus;
                            this.failed = true;
                            this.message = error.message || 'No se pudo guardar el estado.';
                        } finally {
                            this.saving = false;
                        }
                    },
                }));
            });
        </script>
        <script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>
        <script>
            (() => {
                const chartData = @json($chartData);
                if (typeof window.Chart === 'undefined') {
                    document.getElementById('chartError').classList.remove('hidden');
                    return;
                }
                const colors = () => { const style = getComputedStyle(document.body); return { muted: style.getPropertyValue('--muted').trim(), border: style.getPropertyValue('--panel-border').trim(), blue: style.getPropertyValue('--escanor-blue').trim(), current: style.getPropertyValue('--escanor-yellow').trim(), currentStroke: style.getPropertyValue('--hr-gold-ink').trim(), hover: style.getPropertyValue('--hr-chart-hover').trim() }; };
                const chart = new Chart(document.getElementById('postulacionesChart'), {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{ label: 'Postulaciones', data: chartData.values, backgroundColor: chartData.values.map((_, index) => index === chartData.values.length - 1 ? colors().current : colors().blue), borderColor: chartData.values.map((_, index) => index === chartData.values.length - 1 ? colors().currentStroke : colors().blue), borderWidth: 0, borderSkipped: false, hoverBackgroundColor: colors().hover, borderRadius: { topLeft: 5, topRight: 5 }, maxBarThickness: 24, categoryPercentage: 0.72, barPercentage: 0.85 }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 },
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { display: false }, tooltip: { displayColors: false, padding: 12, cornerRadius: 8, titleFont: { family: 'Inter', weight: '600' }, bodyFont: { family: 'Inter' }, callbacks: { label: context => `${context.parsed.y} ${context.parsed.y === 1 ? 'postulaci?n' : 'postulaciones'}` } } },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 6, maxRotation: 0, padding: 10, color: colors().muted, font: { family: 'Inter', size: 11 }, callback: function(value) { const label = this.getLabelForValue(value); return @json($chartPeriod) === 'day' ? label.slice(0, 5) : label; } } },
                            y: { beginAtZero: true, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 5, padding: 10, color: colors().muted, font: { family: 'Inter', size: 11 } }, grid: { color: colors().border, drawTicks: false } },
                        },
                    },
                });
                document.addEventListener('click', (event) => {
                    if (!event.target.closest('[data-theme-switch]')) return;
                    chart.options.scales.x.ticks.color = colors().muted;
                    chart.options.scales.y.ticks.color = colors().muted;
                    chart.options.scales.y.grid.color = colors().border;
                    chart.data.datasets[0].backgroundColor = chartData.values.map((_, index) => index === chartData.values.length - 1 ? colors().current : colors().blue);
                    chart.data.datasets[0].borderColor = chartData.values.map((_, index) => index === chartData.values.length - 1 ? colors().currentStroke : colors().blue);
                    chart.data.datasets[0].hoverBackgroundColor = colors().hover;
                    chart.update('none');
                });
            })();
        </script>
    @endpush
