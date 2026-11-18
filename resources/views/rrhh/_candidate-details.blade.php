@php
    $fullName = trim(($candidato->first_name ?? '').' '.($candidato->last_name ?? '')) ?: 'Sin nombre informado';
    $formation = $candidato->formacionNormalizada();
    $processing = $candidato->processingSnapshot();
    $otherSkills = array_values(array_diff($candidato->skills ?? [], $candidato->technical_skills ?? [], $candidato->soft_skills ?? []));
    $license = match ($candidato->driver_license) { true => 'Sí, informada en el CV', false => 'No, según el CV', default => 'No informada' };
@endphp
<article class="hr-details-content" aria-label="Ficha de {{ $fullName }}">
    <div class="hr-details-identity">
        <span class="hr-details-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($candidato->first_name ?? '?', 0, 1).mb_substr($candidato->last_name ?? '', 0, 1)) }}</span>
        <div class="min-w-0 flex-1"><h3 class="text-xl font-semibold leading-tight sm:text-2xl">{{ $fullName }}</h3><p class="mt-2 text-sm hr-muted">{{ $formation ?: 'Formación no informada' }}</p></div>
        <span class="hr-pill {{ match($candidato->status) { 'contratado' => 'hr-pill-amber', 'rechazado' => 'hr-pill-red', 'entrevista' => 'hr-pill-indigo', default => 'hr-pill-teal' } }}">{{ \App\Models\Candidato::ESTADOS[$candidato->status] ?? $candidato->status }}</span>
    </div>
    <div class="hr-details-columns">
        <aside class="hr-details-sidebar" aria-label="Contacto y datos de la postulación">
            <section class="hr-details-section" aria-labelledby="candidate-contact-title">
                <h4 id="candidate-contact-title" class="hr-details-heading"><x-rrhh.icon name="users" class="h-4 w-4"/>Contacto</h4>
                <dl class="hr-details-facts">
                    <div><dt>Cargo al que postula</dt><dd>{{ $candidato->cargoPostulacion() }}</dd></div>
                    <div><dt>Correo electrónico</dt><dd>{{ $candidato->email ?: 'No informado' }}</dd></div>
                    <div><dt>Teléfono</dt><dd>{{ $candidato->phone ?: 'No informado' }}</dd></div>
                    <div><dt>Licencia de conducir</dt><dd>{{ $license }}</dd></div>
                    <div><dt>Fecha de postulación</dt><dd>{{ $candidato->created_at?->format('d/m/Y H:i') ?: 'No informada' }}</dd></div>
                    <div><dt>Última actualización</dt><dd>{{ $candidato->updated_at?->format('d/m/Y H:i') ?: 'No informada' }}</dd></div>
                </dl>
                <a href="{{ route('rrhh.candidatos.show', $candidato) }}" target="_blank" rel="noopener" class="hr-button-secondary mt-5 w-full !text-xs"><x-rrhh.icon name="document" class="h-4 w-4"/>Ver CV original<span class="sr-only"> (abre en otra pestaña)</span></a>
            </section>
            <section class="hr-details-section" aria-labelledby="candidate-extraction-title">
                <h4 id="candidate-extraction-title" class="hr-details-heading"><x-rrhh.icon name="document" class="h-4 w-4"/>Extracción del CV</h4>
                <div class="flex items-start justify-between gap-3 text-xs"><span>{{ $processing['label'] }}</span><strong class="tabular-nums">{{ $processing['progress'] }}%</strong></div>
                <div class="hr-progress-track mt-3" role="progressbar" aria-label="Avance de extracción del CV" aria-valuenow="{{ $processing['progress'] }}" aria-valuemin="0" aria-valuemax="100"><div class="hr-progress-fill {{ $processing['status'] === 'failed' ? 'hr-progress-failed' : ($processing['status'] === 'completed' ? 'hr-progress-completed' : '') }}" style="width: {{ $processing['progress'] }}%"></div></div>
                @if($processing['attempt'])<p class="mt-2 text-xs hr-muted">Intento {{ $processing['attempt'] }} de 3</p>@endif
                @if($processing['error'])
                    <div class="hr-progress-error mt-4 text-xs leading-5"><p class="font-semibold">{{ $processing['error_title'] }}</p><p class="mt-1">{{ $processing['error'] }}</p><p class="mt-2">{{ $processing['hint'] }}</p>@if($processing['error_code'])<p class="mt-2 break-words">Código: {{ $processing['error_code'] }}</p>@endif</div>
                @elseif($processing['status'] !== 'completed')
                    <p class="mt-3 text-xs leading-5 hr-muted">La información puede estar incompleta mientras se procesa el CV. Usa «Actualizar ficha» para consultar el avance.</p>
                @endif
            </section>
        </aside>
        <div class="hr-details-main">
            <section class="hr-details-section" aria-labelledby="candidate-education-title">
                <h4 id="candidate-education-title" class="hr-details-heading"><x-rrhh.icon name="education" class="h-4 w-4"/>Formación académica</h4>
                <p class="text-sm font-medium">{{ $formation ?: 'No informada en el CV' }}</p>
                @if($candidato->education_level && $candidato->education_level !== $formation)<p class="mt-2 text-xs leading-5 hr-muted">Texto extraído: {{ $candidato->education_level }}</p>@endif
            </section>
            <section class="hr-details-section" aria-labelledby="candidate-experience-title">
                <div class="flex flex-wrap items-start justify-between gap-3"><h4 id="candidate-experience-title" class="hr-details-heading"><x-rrhh.icon name="briefcase" class="h-4 w-4"/>Experiencia laboral</h4><span class="hr-pill hr-pill-teal">{{ $candidato->experienciaTexto() }}</span></div>
                <p class="mb-5 text-xs leading-5 hr-muted">{{ match($candidato->experience_source) { 'dates' => 'Calculada a partir de las fechas del CV, sin duplicar meses de empleos simultáneos.', 'dates_partial' => 'Cálculo parcial: algunos empleos no tienen fechas suficientes. Los meses simultáneos se cuentan una sola vez.', 'declared' => 'Duración declarada en el CV; no calculada a partir de las fechas de cada empleo.', default => 'Se muestran los datos disponibles del CV. Las fechas incompletas no permiten calcular una duración precisa.' } }}</p>
                @if($candidato->work_experience)
                    <ol class="hr-details-jobs">
                        @foreach($candidato->work_experience as $job)
                            @php($role = $candidato->cargoNormalizado($job['role'] ?? null))
                            <li>
                                <p class="text-sm font-semibold leading-6">{{ $role ?: 'Cargo no informado' }}</p>
                                <p class="mt-1 text-sm hr-muted">{{ $job['employer'] ?? 'Empresa no informada' }}</p>
                                <p class="mt-2 text-xs font-medium hr-accent">{{ $job['start_date'] ?? 'Inicio no informado' }} — {{ ($job['is_current'] ?? false) ? 'Actualidad' : ($job['end_date'] ?? 'Fin no informado') }}</p>
                                @if(!empty($job['role']) && $job['role'] !== $role)<p class="mt-2 text-xs hr-muted">Cargo en el CV: {{ $job['role'] }}</p>@endif
                                @if(!empty($job['source']))<details class="hr-details-source mt-3"><summary>Ver texto de respaldo del CV</summary><blockquote>{{ $job['source'] }}</blockquote></details>@endif
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-sm hr-muted">{{ $processing['status'] === 'completed' ? 'No se identificaron empleos con información suficiente en el CV.' : 'Experiencia pendiente de extracción.' }}</p>
                @endif
            </section>
            @foreach([
                ['title' => 'Habilidades técnicas', 'values' => $candidato->technical_skills, 'color' => 'hr-pill-indigo', 'id' => 'technical'],
                ['title' => 'Habilidades blandas', 'values' => $candidato->soft_skills, 'color' => 'hr-pill-teal', 'id' => 'soft'],
                ['title' => 'Certificaciones', 'values' => $candidato->certifications, 'color' => 'hr-pill-amber', 'id' => 'certifications'],
            ] as $group)
                <section class="hr-details-section" aria-labelledby="candidate-{{ $group['id'] }}-title">
                    <h4 id="candidate-{{ $group['id'] }}-title" class="hr-details-heading"><x-rrhh.icon name="{{ $group['id'] === 'certifications' ? 'shield' : 'sparkles' }}" class="h-4 w-4"/>{{ $group['title'] }} @if(is_array($group['values']))<span class="hr-muted text-xs font-normal">({{ count($group['values']) }})</span>@endif</h4>
                    @if($group['values'] === null)
                        <p class="text-sm hr-muted">Pendiente de extracción o clasificación.</p>
                    @elseif(count($group['values']))
                        <ul class="hr-details-skills">@foreach($group['values'] as $value)<li><span class="hr-pill {{ $group['color'] }}">{{ $value }}</span></li>@endforeach</ul>
                    @else
                        <p class="text-sm hr-muted">No informadas en el CV.</p>
                    @endif
                </section>
            @endforeach
            @if($otherSkills)
                <section class="hr-details-section" aria-labelledby="candidate-other-title"><h4 id="candidate-other-title" class="hr-details-heading">Habilidades sin clasificar</h4><p class="mb-3 text-xs hr-muted">Habilidades guardadas que todavía no tienen una categoría asignada.</p><ul class="hr-details-skills">@foreach($otherSkills as $value)<li><span class="hr-pill hr-pill-indigo">{{ $value }}</span></li>@endforeach</ul></section>
            @endif
        </div>
    </div>
</article>
