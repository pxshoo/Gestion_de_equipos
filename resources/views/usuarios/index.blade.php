<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios y accesos | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg?v=2') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @php
        $assetVersion = '10';
    @endphp
    <link rel="stylesheet" href="{{ asset('css/dashboard.css?v=' . $assetVersion) }}">
    <style>
        :root {
            --body-pattern: url('{{ asset('images/circuit-pattern.svg?v=' . $assetVersion) }}');
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/inventory.css?v=2') }}">
    @include('layouts.theme-assets')
</head>
<body class="app-page inventory-page">
    <div data-motion-page class="container-fluid py-4 app-shell">
        <div class="topbar rounded-4 p-3 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-logo-wrap">
                        <img src="{{ asset('images/pc-logo.png?v=' . $assetVersion) }}" alt="{{ config('app.name') }}" class="brand-mark">
                    </div>
                    <div>
                        <div class="fw-semibold">{{ config('app.name') }}</div>
                        <div class="topbar-subtitle">Crea usuarios y define sus privilegios</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <nav class="top-nav-links">
                        <a href="{{ route('plataformas.index') }}" class="top-nav-link"><i class="bi bi-grid"></i> Plataformas</a>
                        <a href="{{ route('dashboard') }}" class="top-nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
                        <a href="{{ route('reasignaciones.index') }}" class="top-nav-link"><i class="bi bi-arrow-repeat"></i> Reasignaciones</a>
                        <a href="{{ route('usuarios.index') }}" class="top-nav-link active"><i class="bi bi-shield-lock"></i> Accesos</a>
                        <a href="{{ route('rrhh.index') }}" class="top-nav-link"><i class="bi bi-people"></i> RRHH</a>
                    </nav>
                    <button type="button" class="theme-toggle" id="themeToggle" aria-label="Cambiar tema" aria-pressed="false">
                        <span class="toggle-track">
                            <span class="toggle-thumb">
                                <i class="bi bi-sun-fill sun-icon"></i>
                                <i class="bi bi-moon-fill moon-icon"></i>
                            </span>
                        </span>
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-power"></i> Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-info">{{ session('status') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-center page-heading">
            <div><h2 class="fw-bold mb-0">Usuarios y permisos</h2><p>Asigna las plataformas y las acciones disponibles para cada persona.</p></div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#usuarioFormModal" onclick="abrirNuevoUsuario()">
                + Nuevo usuario
            </button>
        </div>

        <div class="table-card p-3 p-md-4">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Gestión de equipos</th>
                            <th>RRHH</th>
                            <th>Crear</th>
                            <th>Editar</th>
                            <th>Eliminar</th>
                            <th class="table-actions">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            <tr>
                                <td class="fw-semibold"><div class="user-name"><span class="user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</span>{{ $usuario->name }}</div></td>
                                <td>{{ $usuario->email }}</td>
                                <td>
                                    @if ($usuario->isSuperAdmin())
                                        <span class="badge bg-dark">Super Admin</span>
                                    @else
                                        <span class="badge bg-secondary">Usuario</span>
                                    @endif
                                </td>
                                <td><span class="permission {{ $usuario->puedeGestionarEquipos() ? 'permission-yes' : 'permission-no' }}">{{ $usuario->puedeGestionarEquipos() ? 'Sí' : 'No' }}</span></td>
                                <td><span class="permission {{ $usuario->puedeGestionarRRHH() ? 'permission-yes' : 'permission-no' }}">{{ $usuario->puedeGestionarRRHH() ? 'Sí' : 'No' }}</span></td>
                                <td><span class="permission {{ $usuario->puedeCrear() ? 'permission-yes' : 'permission-no' }}"><i class="bi {{ $usuario->puedeCrear() ? 'bi-check2' : 'bi-dash' }}" aria-hidden="true"></i>{{ $usuario->puedeCrear() ? 'Sí' : 'No' }}</span></td>
                                <td><span class="permission {{ $usuario->puedeEditar() ? 'permission-yes' : 'permission-no' }}"><i class="bi {{ $usuario->puedeEditar() ? 'bi-check2' : 'bi-dash' }}" aria-hidden="true"></i>{{ $usuario->puedeEditar() ? 'Sí' : 'No' }}</span></td>
                                <td><span class="permission {{ $usuario->puedeEliminar() ? 'permission-yes' : 'permission-no' }}"><i class="bi {{ $usuario->puedeEliminar() ? 'bi-check2' : 'bi-dash' }}" aria-hidden="true"></i>{{ $usuario->puedeEliminar() ? 'Sí' : 'No' }}</span></td>
                                <td class="table-actions">
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#usuarioFormModal"
                                        onclick='abrirEditarUsuario(@json($usuario))'
                                        @disabled($usuario->isSuperAdmin())
                                    >
                                        Editar
                                    </button>
                                    @unless ($usuario->isSuperAdmin() || $usuario->id === auth()->id())
                                        <form action="{{ route('usuarios.destroy', $usuario) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este usuario?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Eliminar</button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="usuarioFormModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <form id="usuarioForm" class="d-flex flex-column overflow-hidden" method="POST" action="{{ route('usuarios.store') }}">
                    @csrf
                    <input type="hidden" name="_editing_user_id" id="usuario_editing_id" value="">
                    <div id="usuarioMethodField"></div>
                    <div class="modal-header">
                        <h5 class="modal-title" id="usuarioFormTitle">Nuevo usuario</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar formulario"></button>
                    </div>
                    <div class="modal-body">
                        @if($errors->any())
                            <div id="usuario-validation-errors" class="alert alert-danger" role="alert"><p class="fw-semibold mb-2">Revisa los datos del usuario.</p><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label" for="usuario_name">Nombre</label>
                            <input type="text" class="form-control" name="name" id="usuario_name" required @error('name') aria-invalid="true" aria-describedby="usuario-validation-errors" @enderror>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="usuario_email">Email</label>
                            <input type="email" class="form-control" name="email" id="usuario_email" required @error('email') aria-invalid="true" aria-describedby="usuario-validation-errors" @enderror>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" id="usuario_password_label" for="usuario_password">Contraseña</label>
                            <input type="password" class="form-control" name="password" id="usuario_password" minlength="8" autocomplete="new-password">
                            <div class="form-text" id="usuario_password_hint">Mínimo 8 caracteres.</div>
                        </div>
                        <fieldset class="mb-4">
                            <legend class="form-label fw-semibold fs-6">Acceso a plataformas</legend>
                            <div class="form-check mb-2">
                                <input type="hidden" name="can_manage_equipment" value="0">
                                <input class="form-check-input" type="checkbox" name="can_manage_equipment" value="1" id="usuario_can_manage_equipment" checked onchange="actualizarPermisosEquipos()">
                                <label class="form-check-label" for="usuario_can_manage_equipment">Gestión de equipos</label>
                            </div>
                            <div class="form-check">
                                <input type="hidden" name="can_manage_hr" value="0">
                                <input class="form-check-input" type="checkbox" name="can_manage_hr" value="1" id="usuario_can_manage_hr">
                                <label class="form-check-label" for="usuario_can_manage_hr">Reclutamiento y selección · RRHH</label>
                            </div>
                            <p class="form-text mb-0">Ambas: elige al iniciar sesión. Solo una: entra directamente. Sin acceso: debe solicitar una plataforma.</p>
                        </fieldset>
                        <fieldset class="mb-2" id="usuario_equipment_permissions">
                            <legend class="form-label fw-semibold fs-6">Acciones en Gestión de equipos</legend>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="can_crear" value="1" id="usuario_can_crear" checked>
                                <label class="form-check-label" for="usuario_can_crear">Puede crear equipos</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="can_editar" value="1" id="usuario_can_editar" checked>
                                <label class="form-check-label" for="usuario_can_editar">Puede editar equipos</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="can_eliminar" value="1" id="usuario_can_eliminar" checked>
                                <label class="form-check-label" for="usuario_can_eliminar">Puede eliminar equipos</label>
                            </div>
                            <div class="form-text">Sin estos privilegios, el acceso a equipos permite consultar el inventario.</div>
                        </fieldset>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const themeStorageKey = 'inventario-theme';

        const applyTheme = (theme) => {
            const isDark = theme === 'dark';
            document.body.classList.toggle('theme-dark', isDark);
            if (themeToggle) {
                themeToggle.setAttribute('aria-pressed', String(isDark));
            }
        };

        try {
            const savedTheme = localStorage.getItem(themeStorageKey) || 'light';
            applyTheme(savedTheme);
        } catch (error) {
            applyTheme('light');
        }

        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                const isDark = !document.body.classList.contains('theme-dark');
                applyTheme(isDark ? 'dark' : 'light');
                try {
                    localStorage.setItem(themeStorageKey, isDark ? 'dark' : 'light');
                } catch (error) {
                    // Ignorar bloqueo del navegador.
                }
            });
        }

        const usuarioForm = document.getElementById('usuarioForm');
        const usuarioFormTitle = document.getElementById('usuarioFormTitle');
        const usuarioMethodField = document.getElementById('usuarioMethodField');
        const usuarioPasswordInput = document.getElementById('usuario_password');
        const usuarioPasswordHint = document.getElementById('usuario_password_hint');

        function abrirNuevoUsuario() {
            usuarioForm.reset();
            usuarioForm.action = "{{ route('usuarios.store') }}";
            usuarioMethodField.innerHTML = '';
            usuarioFormTitle.textContent = 'Nuevo usuario';
            usuarioPasswordInput.required = true;
            usuarioPasswordHint.textContent = 'Mínimo 8 caracteres.';
            document.getElementById('usuario_editing_id').value = '';
            actualizarPermisosEquipos();
        }

        function abrirEditarUsuario(usuario) {
            usuarioForm.reset();
            usuarioForm.action = @json(url('/usuarios')) + '/' + usuario.id;
            usuarioMethodField.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            usuarioFormTitle.textContent = 'Editar usuario';
            document.getElementById('usuario_name').value = usuario.name ?? '';
            document.getElementById('usuario_email').value = usuario.email ?? '';
            document.getElementById('usuario_can_crear').checked = !!usuario.can_crear;
            document.getElementById('usuario_can_editar').checked = !!usuario.can_editar;
            document.getElementById('usuario_can_eliminar').checked = !!usuario.can_eliminar;
            document.getElementById('usuario_can_manage_hr').checked = !!usuario.can_manage_hr;
            document.getElementById('usuario_can_manage_equipment').checked = !!usuario.can_manage_equipment;
            document.getElementById('usuario_editing_id').value = usuario.id;
            usuarioPasswordInput.required = false;
            usuarioPasswordHint.textContent = 'Deja en blanco para mantener la contraseña actual.';
            actualizarPermisosEquipos();
        }

        function actualizarPermisosEquipos() {
            document.getElementById('usuario_equipment_permissions').disabled = !document.getElementById('usuario_can_manage_equipment').checked;
        }

        @if($errors->any())
            @php($previousInput = collect(session()->getOldInput())->only(['name', 'email', 'can_crear', 'can_editar', 'can_eliminar', 'can_manage_hr', 'can_manage_equipment', '_editing_user_id'])->all())
            const previousInput = @json($previousInput);
            if (previousInput._editing_user_id) {
                abrirEditarUsuario({ ...previousInput, id: previousInput._editing_user_id });
            } else {
                abrirNuevoUsuario();
                document.getElementById('usuario_name').value = previousInput.name ?? '';
                document.getElementById('usuario_email').value = previousInput.email ?? '';
            }
            for (const permission of ['can_crear', 'can_editar', 'can_eliminar', 'can_manage_hr', 'can_manage_equipment']) {
                document.getElementById('usuario_' + permission).checked = String(previousInput[permission] ?? '0') === '1';
            }
            actualizarPermisosEquipos();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('usuarioFormModal')).show();
        @endif
    </script>
</body>
</html>
