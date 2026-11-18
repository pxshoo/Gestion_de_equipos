@php($cvProgress = $candidato->processingSnapshot())
<div class="hr-cv-progress mt-3 text-xs font-normal {{ $cvProgress['status'] === 'completed' ? 'hr-cv-complete' : '' }}" x-data="{ cvId: {{ $candidato->id }} }" :class="{ 'hr-cv-complete': processing[cvId].status === 'completed' }" x-show="processing[cvId].status !== 'completed' || processing[cvId].attempt > 0" @if($cvProgress['status'] === 'completed' && !$cvProgress['attempt']) style="display:none" @endif>
    <div class="hr-progress-heading">
        <span class="flex min-w-0 items-center gap-1.5 font-medium"><x-rrhh.icon name="check" class="h-3.5 w-3.5 shrink-0 hr-accent" x-show="processing[cvId].status === 'completed'"/><span x-text="processing[cvId].status === 'completed' ? 'CV procesado' : processing[cvId].label">{{ $cvProgress['status'] === 'completed' ? 'CV procesado' : $cvProgress['label'] }}</span></span>
        <strong class="shrink-0 tabular-nums" x-text="processing[cvId].progress + '%'">{{ $cvProgress['progress'] }}%</strong>
    </div>
    <div class="hr-progress-track mt-2" role="progressbar" aria-label="Avance por etapas del procesamiento del CV" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $cvProgress['progress'] }}" :aria-valuenow="processing[cvId].progress" :aria-valuetext="processing[cvId].label + ', ' + processing[cvId].progress + '%'">
        <div class="hr-progress-fill" :class="{ 'hr-progress-failed': processing[cvId].status === 'failed', 'hr-progress-completed': processing[cvId].status === 'completed' }" style="transform: scaleX({{ $cvProgress['progress'] / 100 }})" :style="{ transform: 'scaleX(' + processing[cvId].progress / 100 + ')' }"></div>
    </div>
    <p class="hr-progress-meta mt-1.5 leading-5 hr-muted"><span>Avance por etapas</span><span x-show="processing[cvId].attempt > 0" x-text="'Intento ' + processing[cvId].attempt + '/3'"></span></p>
    <div x-show="processing[cvId].error" class="hr-progress-error mt-3" role="alert" @if(!$cvProgress['error']) x-cloak @endif>
        <p class="font-semibold" x-text="processing[cvId].error_title">{{ $cvProgress['error_title'] }}</p>
        <p class="mt-1 leading-5" x-text="processing[cvId].error">{{ $cvProgress['error'] }}</p>
        <p class="mt-2 leading-5" x-text="processing[cvId].hint">{{ $cvProgress['hint'] }}</p>
        <p class="mt-2 font-medium" x-show="processing[cvId].status === 'pending'">Se volverá a intentar automáticamente. El CV sigue guardado.</p>
        <p class="mt-2 break-all text-[11px] opacity-80" x-show="processing[cvId].error_code" x-text="'Código: ' + processing[cvId].error_code"></p>
    </div>
</div>
