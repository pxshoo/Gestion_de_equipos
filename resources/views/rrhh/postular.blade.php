<x-rrhh.guest-layout>
    <div class="hr-portal-grid grid items-start gap-6 lg:grid-cols-2 lg:gap-8">
        <div class="hr-portal-intro min-w-0">
            <div class="flex items-center gap-4"><h1 class="min-w-0 flex-1 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl xl:text-5xl">Postula a nuestro equipo</h1><img src="{{ asset('images/rrhh/escanor-leon.png') }}" alt="" aria-hidden="true" width="1844" height="3076" class="w-14 shrink-0 sm:w-16 lg:hidden"></div>
            <p class="mt-4 max-w-xl text-sm leading-6 hr-muted sm:text-base sm:leading-7">Tu experiencia tiene un lugar aquí. Comparte tu currículum para que nuestro equipo de Recursos Humanos conozca tus habilidades y trayectoria.</p>
            <div class="hr-portal-process mt-8 hidden lg:block">
                <h2 class="text-base font-semibold">¿Qué pasa después?</h2>
                <div class="hr-portal-process-content mt-5 flex items-end gap-4">
                <ol class="hr-process min-w-0 flex-1 space-y-6">
                    @foreach([['Envía tu currículum', 'Selecciona un PDF o una foto nítida de tu CV actualizado.'], ['Organizamos tu información', 'Extraemos tu formación, habilidades y experiencia.'], ['El equipo revisa tu perfil', 'Recursos Humanos evalúa tu postulación.']] as [$title, $description])
                        <li class="relative flex gap-3"><span class="hr-step">{{ $loop->iteration }}</span><div><p class="text-sm font-semibold">{{ $title }}</p><p class="mt-1 text-xs leading-5 hr-muted">{{ $description }}</p></div></li>
                    @endforeach
                </ol>
                <img src="{{ asset('images/rrhh/escanor-leon.png') }}" alt="" aria-hidden="true" width="1844" height="3076" class="hr-portal-mascot w-24 shrink-0 xl:w-28">
                </div>
            </div>
        </div>

        @php($uploadSuccess = session('success'))
        <section aria-labelledby="upload-title" class="hr-upload-card hr-surface overflow-hidden"
            x-data="cvUpload({{ \Illuminate\Support\Js::from(['success' => (bool) $uploadSuccess, 'message' => $uploadSuccess ?: '', 'errors' => $errors->all(), 'positionLabel' => $availablePositions[is_string(old('applied_position')) ? old('applied_position') : ''] ?? '']) }})"
            data-upload-state="{{ $uploadSuccess ? 'success' : 'idle' }}" :data-upload-state="state" @pageshow.window="restore($event)">
            <div class="hr-upload-heading flex items-start gap-3">
                <span class="hr-icon-tile"><x-rrhh.icon name="document"/></span>
                <div><h2 id="upload-title" class="text-xl font-semibold">Comparte tu currículum</h2><p class="mt-2 text-sm hr-muted">Un archivo es suficiente para comenzar.</p></div>
            </div>
            <div class="hr-upload-body p-4">
                <form x-ref="form" action="{{ route('rrhh.upload') }}" method="POST" enctype="multipart/form-data"
                    @submit.prevent="submit($event)" :aria-busy="isSubmitting" :aria-hidden="showReceipt ? 'true' : 'false'"
                    :inert="showReceipt" :style="{ visibility: showReceipt ? 'hidden' : 'visible' }"
                    @if($uploadSuccess) style="visibility:hidden" inert @endif class="hr-upload-form space-y-3">
                    @csrf
                    <div x-ref="errors" tabindex="-1" role="alert" x-show="errors.length" @if(!$errors->any()) x-cloak @endif class="hr-notice hr-notice-error hr-upload-notice">
                        <x-rrhh.icon name="document" class="mt-0.5 h-5 w-5 shrink-0"/>
                        <div class="min-w-0"><p class="font-semibold" x-text="errorTitle">No pudimos cargar tu CV.</p>
                            <ul class="mt-1 list-inside list-disc space-y-1"><template x-for="(error, index) in errors" :key="index"><li x-text="error"></li></template><noscript>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</noscript></ul>
                            <a href="{{ route('rrhh.postular') }}" x-show="needsReload" x-cloak class="mt-3 inline-block rounded font-semibold underline underline-offset-4">Recargar formulario</a>
                        </div>
                    </div>
                    <div>
                        <label for="applied-position" class="mb-2 flex items-center gap-2 text-sm font-semibold"><x-rrhh.icon name="briefcase" class="h-4 w-4 hr-accent"/>¿A qué cargo quieres postular?</label>
                        <select id="applied-position" name="applied_position" required :disabled="isSubmitting || {{ empty($availablePositions) ? 'true' : 'false' }}" @disabled(empty($availablePositions)) @change="positionLabel = $event.target.value ? $event.target.selectedOptions[0].label : ''" class="hr-field w-full" aria-describedby="position-help" @error('applied_position') aria-invalid="true" @enderror>
                            <option value="">Selecciona un cargo</option>
                            @foreach($availablePositions as $value => $label)
                                <option value="{{ $value }}" @selected(old('applied_position') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if(empty($availablePositions))<p role="status" class="mt-2 text-sm leading-5 hr-muted">Por ahora no hay cargos abiertos para postular. Vuelve a consultar más adelante.</p>@endif
                        <p id="position-help" class="mt-2 text-xs leading-5 hr-muted" x-text="positionLabel ? 'Postularás como ' + positionLabel + '.' : 'Elige el área de práctica a la que enviarás tu currículum.'">Elige el área de práctica a la que enviarás tu currículum.</p>
                    </div>
                    <div class="hr-upload-field">
                        <div class="mb-2 flex items-center justify-between gap-3"><label for="cv" class="text-sm font-semibold">Currículum en PDF o imagen</label><span class="text-xs hr-muted">PDF: 2 MB · Fotos: 30 MB</span></div>
                        <div class="hr-upload-zone" :class="{ 'hr-upload-selected': fileName, 'hr-upload-sending': isSubmitting }">
                            <div class="flex items-center gap-3 text-left">
                                <span class="hr-upload-symbol"><x-rrhh.icon name="upload" class="hr-upload-arrow h-5 w-5"/></span>
                                <div class="min-w-0"><p class="text-sm font-semibold" x-text="fileName ? 'Archivo seleccionado' : 'Tu próxima oportunidad empieza aquí'">Tu próxima oportunidad empieza aquí</p><p class="mt-1 text-xs leading-5 hr-muted">Selecciona tu CV actualizado desde tu dispositivo.</p></div>
                            </div>
                            <div class="hr-file-picker">
                                <label for="cv" class="hr-file-trigger">Seleccionar archivo</label>
                                <div class="min-w-0 flex-1 text-left" aria-live="polite" aria-atomic="true"><p class="hr-file-name hr-muted" :title="fileName" x-text="fileName || 'Ningún archivo seleccionado'">Ningún archivo seleccionado</p><p class="mt-0.5 text-xs hr-muted" x-show="fileSize" x-text="fileSize" x-cloak></p></div>
                            </div>
                            <input x-ref="file" id="cv" name="cv" type="file" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" required :disabled="isSubmitting" @change="selectFile($event)" aria-describedby="cv-help cv-client-error" :aria-invalid="fileError ? 'true' : 'false'" class="sr-only">
                        </div>
                        <p id="cv-help" class="mt-2 flex items-start gap-2 text-xs leading-5 hr-muted"><x-rrhh.icon name="document" class="mt-0.5 h-4 w-4 shrink-0"/>Aceptamos PDF, JPG y PNG. Las fotos de más de 2 MB se optimizan antes del envío; se guardará la versión optimizada. Muestra la página completa, enfocada y sin sombras. Para varias páginas, usa un solo PDF.</p>
                        <p id="cv-client-error" role="alert" class="hr-error-text mt-2 text-sm" x-text="fileError" x-show="fileError" x-cloak></p>
                    </div>
                    <div class="hr-privacy flex gap-3 rounded-xl p-3"><x-rrhh.icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 hr-accent"/><div><h3 class="text-xs font-semibold">Una postulación, revisada por personas</h3><p class="mt-1 text-xs leading-5 hr-muted">El contenido de tu CV se enviará a Google Gemini para organizar tu contacto, formación, habilidades y experiencia. En imágenes y PDF escaneados también se reconocerá el texto. El equipo de Recursos Humanos revisará tu postulación.</p></div></div>
                    <button type="submit" :disabled="isSubmitting || {{ empty($availablePositions) ? 'true' : 'false' }}" @disabled(empty($availablePositions)) class="hr-button-primary hr-upload-submit w-full"><x-rrhh.icon name="upload" class="h-5 w-5"/><span>Subir CV</span></button>
                    <p class="hr-upload-feedback text-center text-xs leading-5 hr-muted">Recibirás una confirmación aquí al enviar tu archivo.</p>
                </form>
                <div x-ref="receipt" x-show="showReceipt" @if(!$uploadSuccess) x-cloak @endif
                    tabindex="-1" role="status" aria-live="polite" aria-atomic="true" class="hr-upload-state">
                    <div x-show="isSubmitting" style="display:none" class="hr-upload-state-step">
                        <div class="hr-upload-brand-stage" aria-hidden="true"><img src="{{ asset('images/rrhh/grupo-avanze-isotipo.png') }}" alt="" width="242" height="210" class="hr-upload-brand-logo"></div>
                        <h3 class="mt-6 text-xl font-semibold tracking-tight">Enviando tu CV</h3>
                        <p class="mt-3 text-sm leading-6 hr-muted">Estamos guardando tu currículum.<br>Mantén esta página abierta.</p>
                    </div>
                    <div x-show="succeeded" @if(!$uploadSuccess) style="display:none" @endif class="hr-upload-state-step hr-upload-receipt">
                        <div class="hr-upload-check-badge" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><circle cx="24" cy="24" r="20" stroke="currentColor" stroke-width="2"/><path class="hr-upload-success-check" d="m14 24 7 7 14-15" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/></svg></div>
                        <h3 class="mt-6 text-2xl font-semibold tracking-tight">CV cargado</h3>
                        <p class="mx-auto mt-3 max-w-sm text-sm leading-6 hr-muted" x-text="successMessage">{{ $uploadSuccess }}</p>
                        <p class="hr-upload-saved-file mt-4 text-xs hr-muted" x-show="fileName" x-text="fileName" x-cloak></p>
                        <a href="{{ route('rrhh.postular') }}" @click.prevent="reset()" class="hr-button-secondary mt-8">Subir otro CV</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-rrhh.guest-layout>
