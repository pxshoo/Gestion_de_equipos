<div x-data="hrCandidateDetails" @hr-open-candidate.window="open($event.detail)">
    <dialog id="candidate-details-dialog" x-ref="dialog" class="hr-details-dialog" aria-labelledby="candidate-details-title" @close="closed()" @cancel.prevent="close()" @keydown.tab="trapFocus($event)">
        <div class="hr-details-shell">
            <header class="hr-details-toolbar">
                <div class="flex min-w-0 items-center gap-3">
                    <img src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="" class="h-9 w-9 shrink-0 rounded bg-white p-1">
                    <div><p class="text-xs hr-muted">{{ config('rrhh.brand_name', 'Escanor') }} · Recursos Humanos</p><h2 id="candidate-details-title" class="text-base font-semibold">Detalle de postulación</h2></div>
                </div>
                <button type="button" autofocus @click="close()" class="hr-details-close" aria-label="Cerrar detalles"><x-rrhh.icon name="close"/></button>
            </header>
            <div class="hr-details-scroll" :aria-busy="loading ? 'true' : 'false'">
                <div x-show="loading" x-cloak class="hr-details-placeholder"><x-rrhh.loading-mark label="Cargando información del candidato…"/></div>
                <div x-show="!loading && error" x-cloak class="p-5 sm:p-8"><div class="hr-notice hr-notice-error" role="alert"><p x-text="error"></p></div><button type="button" @click="load()" class="hr-button-secondary mt-4">Volver a intentar</button></div>
                <div x-show="!loading && !error" x-html="content"></div>
            </div>
            <footer class="hr-details-footer">
                <button type="button" @click="load()" :disabled="loading" class="hr-button-secondary !text-xs"><x-rrhh.icon name="refresh" class="h-4 w-4"/>Actualizar ficha</button>
                <button type="button" @click="close()" class="hr-button-primary !text-xs">Cerrar detalles</button>
            </footer>
        </div>
    </dialog>
</div>
