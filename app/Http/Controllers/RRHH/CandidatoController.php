<?php

namespace App\Http\Controllers\RRHH;

use App\Exports\CandidatosExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\FiltrarCandidatosRequest;
use App\Jobs\ProcesarCv;
use App\Models\Candidato;
use App\Models\CargoPostulacion;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class CandidatoController extends Controller
{
    public function index(FiltrarCandidatosRequest $request)
    {
        $filters = $request->filters();
        $search = $filters['search'] ?? '';
        $candidatos = Candidato::query()->with('cargo')->filtrar($filters)->latest()->orderByDesc('id')->paginate(10)->withQueryString();
        $positions = CargoPostulacion::query()->orderBy('id')->get();
        $positionOptions = $positions->pluck('name', 'code')->all();
        // Los totales por cargo respetan los demás filtros y abarcan todas las páginas.
        $positionCounts = Candidato::query()->filtrar(\Illuminate\Support\Arr::except($filters, ['applied_position']))
            ->selectRaw('applied_position, COUNT(*) as total')->groupBy('applied_position')
            ->get()->mapWithKeys(fn ($row) => [$row->applied_position ?? 'sin_cargo' => (int) $row->total])->all();
        $chartPeriod = $request->chartPeriod();
        [$chartData, $chartMeta] = $this->postulacionesChart($chartPeriod);

        $groups = Candidato::query()->selectRaw('status, cv_processing_status, COUNT(*) as total')
            ->groupBy('status', 'cv_processing_status')->get();
        $hrSummary = [
            'total' => (int) $groups->sum('total'),
            'statuses' => collect(Candidato::ESTADOS)->map(fn ($label, $status) => (int) $groups->where('status', $status)->sum('total'))->all(),
            'processing' => collect(['pending', 'processing', 'completed', 'failed'])
                ->mapWithKeys(fn ($status) => [$status => (int) $groups->where('cv_processing_status', $status)->sum('total')])->all(),
        ];

        return view('rrhh.index', compact('candidatos', 'chartData', 'chartPeriod', 'chartMeta', 'search', 'filters', 'hrSummary', 'positionCounts', 'positions', 'positionOptions'));
    }

    private function postulacionesChart(string $period): array
    {
        $now = CarbonImmutable::now();
        [$inicio, $unit, $length, $keyFormat, $labelFormat, $title, $unitLabel, $tableLabel] = match ($period) {
            'day' => [$now->startOfDay()->subDays(29), 'day', 30, 'Y-m-d', 'd/m/Y', 'Postulaciones de los últimos 30 días', 'Día', 'Ver datos diarios'],
            'year' => [$now->startOfYear()->subYears(4), 'year', 5, 'Y', 'Y', 'Postulaciones de los últimos 5 años', 'Año', 'Ver datos anuales'],
            default => [$now->startOfMonth()->subMonths(5), 'month', 6, 'Y-m', 'M Y', 'Postulaciones de los últimos 6 meses', 'Mes', 'Ver datos mensuales'],
        };
        $fin = $inicio->add($unit, $length);
        $conteos = Candidato::where('created_at', '>=', $inicio)->where('created_at', '<', $fin)
            ->pluck('created_at')->countBy(fn ($fecha) => $fecha->format($keyFormat));
        $data = ['labels' => [], 'values' => []];
        for ($i = 0; $i < $length; $i++) {
            $fecha = $inicio->add($unit, $i);
            $data['labels'][] = $fecha->locale('es')->translatedFormat($labelFormat);
            $data['values'][] = $conteos->get($fecha->format($keyFormat), 0);
        }

        return [$data, ['title' => $title, 'unit' => $unitLabel, 'table_label' => $tableLabel]];
    }

    public function export(FiltrarCandidatosRequest $request)
    {
        $filters = $request->filters();
        $search = $filters['search'] ?? null;

        return Excel::download(new CandidatosExport($search, $filters), 'candidatos.xlsx');
    }

    public function progress(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:20'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $items = Candidato::with('cargo')->whereKey($data['ids'])->get()->mapWithKeys(function (Candidato $candidato) {
            $snapshot = $candidato->processingSnapshot();
            if (in_array($snapshot['status'], ['completed', 'failed'])) {
                $snapshot['row_html'] = view('rrhh._candidate-card', compact('candidato'))->render();
            }

            return [$candidato->id => $snapshot];
        });

        return response()->json(['candidates' => $items])->header('Cache-Control', 'private, no-store');
    }

    public function postular()
    {
        return view('rrhh.postular', ['availablePositions' => CargoPostulacion::opciones(true)]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'applied_position' => ['required', 'string', Rule::exists('cargos_postulacion', 'code')->where('is_active', true)],
            'cv' => ['bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:2048',
                function ($attribute, $file, $fail) {
                    // Check bytes as well as the upload metadata and extension.
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
                    if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                        $fail('El contenido del archivo no corresponde a un PDF, JPG o PNG válido.');
                        return;
                    }
                    if ($mime === 'application/pdf' && file_get_contents($file->getRealPath(), false, null, 0, 5) !== '%PDF-') {
                        $fail('El archivo no tiene una cabecera PDF válida.');
                        return;
                    }
                    if (in_array($file->getMimeType(), ['image/jpeg', 'image/png'], true)) {
                        $size = @getimagesize($file->getRealPath());
                        if (! $size || $size[0] > 12000 || $size[1] > 12000 || $size[0] * $size[1] > 40000000) {
                            $fail('La imagen no es válida o es demasiado grande. Usa un JPG o PNG de hasta 40 megapíxeles y 12 000 píxeles por lado.');
                        }
                    }
                }],
        ], [
            'applied_position.required' => 'Elige el cargo al que quieres postular.',
            'applied_position.in' => 'Selecciona uno de los cargos disponibles.',
            'applied_position.exists' => 'Este cargo ya no está disponible. Selecciona otro cargo del listado.',
            'applied_position.string' => 'Selecciona un cargo válido.',
            'cv.required' => 'Selecciona tu currículum en PDF, JPG o PNG.',
            'cv.mimes' => 'El CV debe ser un archivo PDF, JPG o PNG válido.',
            'cv.mimetypes' => 'El contenido del archivo debe corresponder a un PDF, JPG o PNG.',
            'cv.max' => 'El CV no debe superar los 2 MB.',
        ]);

        $path = null;
        try {
            $path = $request->file('cv')->store('cvs', 'local');
            if (! $path) {
                throw new \RuntimeException('No se pudo guardar el CV.');
            }

            // El candidato y el trabajo se guardan juntos; la petición no llama a Gemini.
            DB::transaction(function () use ($request, $path) {
                $candidato = Candidato::create([
                    'user_id' => $request->user()?->id, 'cv_file_path' => $path,
                    'applied_position' => $request->input('applied_position'),
                    'status' => 'nuevo', 'cv_processing_status' => 'pending',
                    'cv_processing_stage' => 'queued', 'cv_processing_progress' => 5,
                ]);
                Bus::dispatch(new ProcesarCv($candidato->id));
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            Log::warning('No se pudo registrar una postulación.', ['stage' => 'upload', 'exception_type' => $exception::class]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => ['cv' => ['No pudimos guardar tu CV. Inténtalo nuevamente más tarde.']],
                ], 500);
            }

            return back()->withErrors(['cv' => 'No pudimos guardar tu CV. Inténtalo nuevamente más tarde.']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Recibimos tu CV correctamente. Nuestro equipo revisará tu postulación.',
            ], 201);
        }

        return back()->with('success', 'Recibimos tu CV correctamente. Nuestro equipo revisará tu postulación.');
    }

    public function retryProcessing(Candidato $candidato)
    {
        DB::transaction(function () use ($candidato) {
            $candidato = Candidato::whereKey($candidato->id)->lockForUpdate()->firstOrFail();
            if ($candidato->cv_processing_status !== 'failed'
                    && ! ($candidato->cv_processing_status === 'completed' && ($candidato->necesitaClasificacion() || $candidato->necesitaCalculoExperiencia() || $candidato->necesitaRevisionFormacion()))) {
                return;
            }
            $candidato->update([
                'cv_processing_status' => 'pending', 'cv_processing_error' => null,
                'cv_processing_progress' => 5, 'cv_processing_stage' => 'queued', 'cv_processing_attempt' => 0,
                'cv_processing_error_code' => null, 'cv_processing_error_hint' => null,
            ]);
            Bus::dispatch(new ProcesarCv($candidato->id));
        });

        return back()->with('status', 'Se programó un nuevo intento de extracción. El CV sigue disponible.');
    }

    public function updateStatus(Request $request, Candidato $candidato)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Candidato::ESTADOS))]]);
        $candidato->update($data);

        return response()->json(['success' => true]);
    }

    public function destroy(Candidato $candidato)
    {
        $path = $candidato->cv_file_path;
        if (! str_starts_with($path, 'cvs/') || str_contains($path, '..')) {
            Log::error('Se rechazó eliminar un CV con una ruta inválida.', ['candidato_id' => $candidato->id]);

            return back()->withErrors(['candidato' => 'No se pudo eliminar esta postulación porque su archivo no es válido.']);
        }

        try {
            DB::transaction(function () use ($candidato, $path) {
                $storage = Storage::disk('local');
                if ($storage->exists($path) && ! $storage->delete($path)) {
                    throw new \RuntimeException('No se pudo eliminar el archivo del CV.');
                }

                $candidato->delete();
            });
        } catch (Throwable $exception) {
            Log::error('No se pudo eliminar una postulación.', [
                'candidato_id' => $candidato->id,
                'exception_type' => $exception::class,
            ]);

            return back()->withErrors(['candidato' => 'No se pudo eliminar la postulación. Inténtalo nuevamente.']);
        }

        return back()->with('status', 'La postulación y su CV fueron eliminados.');
    }

    public function details(Candidato $candidato)
    {
        $candidato->loadMissing('cargo');
        return response()->view('rrhh._candidate-details', compact('candidato'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Candidato $candidato)
    {
        $path = $candidato->cv_file_path;
        abort_unless(str_starts_with($path, 'cvs/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $fullPath = Storage::disk('local')->path($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fullPath);
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'none'",
        ])->setPrivate();
    }
}
