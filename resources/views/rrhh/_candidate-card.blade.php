@php
    $fullName = trim(($candidato->first_name ?? '').' '.($candidato->last_name ?? '')) ?: 'Sin nombre informado';
    $skillGroups = [
        ['label' => 'Habilidades técnicas', 'icon' => 'technical', 'values' => $candidato->technical_skills, 'color' => 'hr-pill-indigo', 'preview' => 4, 'certificate' => false],
        ['label' => 'Habilidades blandas', 'icon' => 'people', 'values' => $candidato->soft_skills, 'color' => 'hr-pill-teal', 'preview' => 2, 'certificate' => false],
        ['label' => 'Certificaciones', 'icon' => 'certificate', 'values' => $candidato->certifications, 'color' => 'hr-pill-amber', 'preview' => 1, 'certificate' => true],
    ];
@endphp
<article data-candidate-id="{{ $candidato->id }}" data-status="{{ $candidato->status }}" :data-status="status" :data-status-saving="saving ? 'true' : 'false'" class="hr-candidate-card" aria-labelledby="candidate-name-{{ $candidato->id }}" x-data="hrCandidateCard({{ \Illuminate\Support\Js::from($candidato->status) }}, {{ \Illuminate\Support\Js::from(route('rrhh.candidatos.update', $candidato)) }})">
    <header class="hr-card-header">
        <div class="hr-candidate-identity">
            <span class="hr-candidate-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($candidato->first_name ?? '?', 0, 1).mb_substr($candidato->last_name ?? '', 0, 1)) }}</span>
            <div class="min-w-0 flex-1">
                <h4 id="candidate-name-{{ $candidato->id }}" class="hr-candidate-name">{{ $fullName }}</h4>
                <p class="hr-card-date"><x-rrhh.icon name="calendar" class="h-3.5 w-3.5 shrink-0"/><span>{{ $candidato->created_at ? 'Postulación del '.$candidato->created_at->format('d/m/Y') : 'Fecha no informada' }}</span></p>
            </div>
        </div>
        <div class="hr-card-status" :class="{ 'opacity-60': saving }">
            <label for="status-{{ $candidato->id }}" class="sr-only">Estado de {{ $fullName }}</label>
            <span class="hr-status-badge" aria-hidden="true"><span class="hr-status-dot" x-show="!saving"></span><x-rrhh.icon name="loading" class="hr-card-saving h-3.5 w-3.5" x-show="saving" x-cloak/><span x-text="statusLabels[status] || status">{{ \App\Models\Candidato::ESTADOS[$candidato->status] ?? $candidato->status }}</span><x-rrhh.icon name="chevron" class="h-3.5 w-3.5"/></span>
            <select id="status-{{ $candidato->id }}" name="status" x-model="status" @change="save()" :disabled="saving" class="hr-status-select disabled:cursor-wait">
                @foreach (\App\Models\Candidato::ESTADOS as $value => $label)
                    <option value="{{ $value }}" @selected($candidato->status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </header>
    <div class="hr-card-contact-block">
        <p class="mb-3 flex items-start gap-2 text-sm font-medium hr-accent"><x-rrhh.icon name="briefcase" class="mt-0.5 h-4 w-4 shrink-0"/><span>{{ $candidato->cargoPostulacion() }}</span></p>
        <div class="hr-candidate-contact text-sm leading-6 text-gray-500">
            <p><x-rrhh.icon name="mail" class="h-4 w-4 shrink-0"/><span>{{ $candidato->email ?: 'Sin correo informado' }}</span></p>
            <p><x-rrhh.icon name="phone" class="h-4 w-4 shrink-0"/><span>{{ $candidato->phone ?: 'Sin teléfono informado' }}</span></p>
        </div>
        @include('rrhh._processing')
    </div>
    <section class="hr-card-profile" aria-label="Perfil de {{ $fullName }}">
        <div class="hr-experience">
        <p class="hr-experience-title"><x-rrhh.icon name="briefcase" class="mt-0.5 h-4 w-4 shrink-0 hr-accent"/><span>{{ $candidato->experienciaTexto() }}</span></p>
        <p class="mt-2 flex items-start gap-2 text-xs leading-5 hr-muted"><x-rrhh.icon name="education" class="mt-0.5 h-4 w-4 shrink-0"/><span class="min-w-0" title="{{ $candidato->education_level }}">{{ $candidato->formacionNormalizada() ?: 'Nivel educativo no informado' }}</span></p>
        @if($candidato->work_experience)
            <details class="hr-card-disclosure mt-2 text-xs">
                <summary><span class="hr-card-when-closed">Ver experiencia</span><span class="hr-card-when-open">Mostrar menos</span><x-rrhh.icon name="chevron" class="hr-chevron"/></summary>
                <div class="hr-card-disclosure-content">
                @if(in_array($candidato->experience_source, ['dates', 'dates_partial']))
                    <p class="mt-2 text-xs leading-5 hr-muted">{{ $candidato->experience_source === 'dates_partial' ? 'Cálculo parcial: hay empleos sin fechas suficientes.' : 'Estimación por fechas, sin duplicar meses simultáneos.' }}</p>
                @elseif($candidato->experience_source === 'declared')
                    <p class="mt-2 text-xs leading-5 hr-muted">Duración declarada en el CV.</p>
                @endif
                <ul class="hr-timeline">
                    @foreach($candidato->work_experience as $job)
                        <li>
                            <p class="font-semibold leading-5" title="{{ $job['role'] ?? '' }}">{{ $candidato->cargoNormalizado($job['role'] ?? null) ?? 'Cargo no informado' }}</p>
                            @if(!empty($job['employer']))
                                <p class="mt-0.5 hr-muted">{{ $job['employer'] }}</p>
                            @endif
                            <p class="mt-2 font-medium hr-accent">{{ $job['start_date'] ?? 'Inicio no informado' }} a {{ ($job['is_current'] ?? false) ? 'Actualidad' : ($job['end_date'] ?? 'Fin no informado') }}</p>
                            <blockquote>{{ $job['source'] }}</blockquote>
                        </li>
                    @endforeach
                </ul>
                </div>
            </details>
        @endif
        </div>
    </section>
    <div class="hr-card-skills">
    @foreach ($skillGroups as $group)
        <section class="hr-card-skill-group {{ $group['certificate'] ? 'hr-card-certifications' : '' }}" aria-label="{{ $group['label'] }}">
            <h4 class="hr-card-section-title"><span class="hr-card-section-label"><x-rrhh.icon :name="$group['icon']" class="h-4 w-4 shrink-0"/>{{ $group['label'] }}</span>@if(is_array($group['values']))<span class="hr-card-skill-count">{{ count($group['values']) }}</span>@endif</h4>
            @if ($group['values'] === null)
                <span class="hr-skill-empty">Pendiente de extracción</span>
            @else
                <ul class="{{ $group['certificate'] ? 'hr-certificate-list' : 'hr-skill-list' }}">
                    @forelse (array_slice($group['values'], 0, $group['preview']) as $skill)
                        <li>@if($group['certificate'])<span class="hr-certificate">{{ $skill }}</span>@else<span class="hr-pill {{ $group['color'] }}">{{ $skill }}</span>@endif</li>
                    @empty
                        <li class="hr-skill-empty">No informadas</li>
                    @endforelse
                </ul>
                @if (count($group['values']) > $group['preview'])
                    <details class="hr-card-disclosure text-xs hr-muted">
                        <summary class="hr-skills-toggle"><span class="hr-card-when-closed">Ver {{ count($group['values']) - $group['preview'] }} más</span><span class="hr-card-when-open">Mostrar menos</span><x-rrhh.icon name="chevron" class="hr-chevron"/></summary>
                        <ul class="hr-card-disclosure-content {{ $group['certificate'] ? 'hr-certificate-list' : 'hr-skill-list' }} mt-2">
                            @foreach(array_slice($group['values'], $group['preview']) as $skill)
                                <li>@if($group['certificate'])<span class="hr-certificate">{{ $skill }}</span>@else<span class="hr-pill {{ $group['color'] }}">{{ $skill }}</span>@endif</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endif
        </section>
    @endforeach
    </div>
    <footer class="hr-card-footer">
        <div class="hr-card-buttons">
        <button id="candidate-details-{{ $candidato->id }}" type="button" class="hr-card-primary" aria-haspopup="dialog" aria-controls="candidate-details-dialog" aria-label="Ver detalles de {{ $fullName }}" @click="$dispatch('hr-open-candidate', { url: {{ \Illuminate\Support\Js::from(route('rrhh.candidatos.details', $candidato)) }}, triggerId: 'candidate-details-{{ $candidato->id }}' })"><x-rrhh.icon name="user" class="h-4 w-4 shrink-0"/><span>Ver detalles</span><x-rrhh.icon name="arrow" class="hr-card-action-arrow h-4 w-4 shrink-0"/></button>
        <a href="{{ route('rrhh.candidatos.show', $candidato) }}" target="_blank" rel="noopener" class="hr-card-secondary" aria-label="Ver CV de {{ $fullName }} (abre en otra pestaña)"><x-rrhh.icon name="document" class="h-4 w-4 shrink-0"/><span>Ver CV original</span><x-rrhh.icon name="external" class="h-3.5 w-3.5 shrink-0"/></a>
        </div>
        <p class="mt-2 text-xs leading-5" :class="failed ? 'hr-error-text' : 'hr-accent'" role="status" aria-live="polite" x-show="message" x-cloak x-text="message"></p>
        <div class="hr-card-secondary-actions">
        @if ($candidato->cv_processing_status === 'failed' || ($candidato->cv_processing_status === 'completed' && ($candidato->necesitaClasificacion() || $candidato->necesitaCalculoExperiencia() || $candidato->necesitaRevisionFormacion())))
            <form method="POST" action="{{ route('rrhh.candidatos.procesar', $candidato) }}">
                @csrf
                <button type="submit" class="hr-card-retry"><x-rrhh.icon name="refresh" class="h-3.5 w-3.5 shrink-0"/>{{ $candidato->cv_processing_status === 'failed' ? 'Reintentar extracción' : ($candidato->necesitaClasificacion() ? 'Clasificar habilidades' : ($candidato->necesitaCalculoExperiencia() ? 'Recalcular experiencia' : 'Actualizar formación')) }}</button>
            </form>
        @endif
        <form method="POST" action="{{ route('rrhh.candidatos.destroy', $candidato) }}" onsubmit="return confirm('¿Eliminar esta postulación y su CV de forma permanente?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="hr-card-delete"><x-rrhh.icon name="trash" class="h-3.5 w-3.5 shrink-0"/>Eliminar postulación</button>
        </form>
        </div>
    </footer>
</article>
