<div class="card soft-card rounded-4 mb-4 department-panel">
            <div class="card-body p-4">
                <div class="department-heading"><div><h5 class="fw-bold mb-1">Departamentos</h5><p class="subtle-label mb-0">Elige un área para consultar sus equipos.</p></div><span class="department-total">{{ $departamentos->count() }} áreas</span></div>
                <div class="department-grid" aria-label="Filtrar por departamento">
                    @foreach (collect(['' => 'Todos', '__sin_departamento__' => 'Sin departamento'])->union($departamentos->mapWithKeys(fn ($nombre) => [$nombre => $nombre])) as $valor => $etiqueta)
                        <a class="department-tile {{ $departamentoSeleccionado === $valor ? 'is-active' : '' }}"
                           href="{{ request()->fullUrlWithQuery(['departamento' => $valor]) }}"
                           @if ($departamentoSeleccionado === $valor) aria-current="page" @endif>
                            <span class="department-icon"><i class="bi {{ $valor === '' ? 'bi-grid' : ($valor === '__sin_departamento__' ? 'bi-inbox' : 'bi-building') }}" aria-hidden="true"></i></span>
                            <span class="department-name">{{ $etiqueta }}</span>
                            <span class="department-count">{{ $valor === '' ? $departamentoConteos->sum() : ($departamentoConteos->get($valor === '__sin_departamento__' ? '' : $valor, 0)) }} <small>equipos</small></span>
                            <i class="bi bi-arrow-up-right department-arrow" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
