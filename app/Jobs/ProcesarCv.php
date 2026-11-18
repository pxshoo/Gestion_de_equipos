<?php

namespace App\Jobs;

use App\Exceptions\CvProcessingException;
use App\Models\Candidato;
use App\Services\CvDocumentReader;
use App\Services\GeminiCvService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\PdfToText\Pdf;
use Throwable;

class ProcesarCv implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 75;

    public bool $failOnTimeout = true;

    public function __construct(public int $candidatoId)
    {
        $this->onConnection('database');
        $this->onQueue('rrhh');
    }

    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(GeminiCvService $gemini): void
    {
        $candidato = Candidato::find($this->candidatoId);
        if (! $candidato || $candidato->cv_processing_status === 'completed') {
            return;
        }

        $started = microtime(true);
        $stage = 'pdf';
        $candidato->update([
            'cv_processing_status' => 'processing', 'cv_processing_error' => null,
            'cv_processing_progress' => 15, 'cv_processing_stage' => 'extracting',
            'cv_processing_attempt' => max(1, $this->attempts()),
            'cv_processing_error_code' => null, 'cv_processing_error_hint' => null,
        ]);

        try {
            $document = app(CvDocumentReader::class)->read(Storage::disk('local')->path($candidato->cv_file_path), $gemini, function () use ($candidato, &$stage) {
                $stage = 'ocr';
                $candidato->update(['cv_processing_stage' => 'recognizing', 'cv_processing_progress' => 25]);
            });
            $texto = $document['text'];

            $stage = 'gemini';
            $candidato->update(['cv_processing_stage' => 'analyzing', 'cv_processing_progress' => 40]);
            $data = Arr::only($gemini->procesarCv($texto, function (string $nextStage, int $progress) use ($candidato, &$stage) {
                $stage = 'validation';
                $candidato->update(['cv_processing_stage' => $nextStage, 'cv_processing_progress' => $progress]);
            }, $document['ocr'] ? null : function () use ($candidato) {
                try {
                    return app(Pdf::class)
                        ->setPdf(Storage::disk('local')->path($candidato->cv_file_path))
                        ->setOptions(['enc UTF-8'])->setTimeout(5)->text();
                } catch (Throwable) {
                    throw new CvProcessingException(
                        'No se pudo comprobar la experiencia en la segunda lectura del PDF.',
                        'pdf_reading_order',
                        'La lectura por columnas no se completó. Revisa el PDF original y vuelve a intentar la extracción.',
                    );
                }
            }), [
                'first_name', 'last_name', 'email', 'phone', 'years_of_experience',
                'skills', 'education_level', 'driver_license',
                'technical_skills', 'soft_skills', 'certifications',
                'experience_months', 'experience_source', 'work_experience',
            ]);
            $stage = 'database';
            $candidato->update(['cv_processing_stage' => 'saving', 'cv_processing_progress' => 90]);
            $candidato->update(array_merge($data, [
                'cv_processing_status' => 'completed', 'cv_processing_error' => null,
                'cv_processing_stage' => 'completed', 'cv_processing_progress' => 100,
                'cv_processing_error_code' => null, 'cv_processing_error_hint' => null,
            ]));

            Log::info('Extracción de CV completada.', [
                'candidato_id' => $this->candidatoId,
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            ]);
        } catch (Throwable $exception) {
            // Solo mensajes controlados del servicio; nunca texto del CV o excepciones SQL.
            $controlled = $exception instanceof CvProcessingException;
            $reason = $controlled ? mb_substr($exception->getMessage(), 0, 255) : match ($stage) {
                'pdf' => 'No se pudo extraer texto del PDF. Revisa el archivo y el ejecutable.',
                'ocr' => 'No se pudo reconocer el texto del CV.',
                'gemini', 'validation' => 'No se pudo interpretar el contenido del CV.',
                default => 'No se pudieron guardar los datos extraídos.',
            };
            $hint = $controlled ? $exception->hint : match ($stage) {
                'pdf' => 'Comprueba que el PDF no esté protegido y que Poppler esté instalado y configurado en el servidor.',
                'ocr' => 'Reintenta con una imagen nítida o con el PDF original. El archivo sigue guardado.',
                'gemini', 'validation' => 'Reintenta la extracción y revisa el CV original si el problema continúa.',
                default => 'Verifica la conexión y las migraciones de la base de datos. El CV original sigue guardado.',
            };
            $retry = $controlled && $exception->retryable && $this->attempts() < $this->tries;
            $candidato->update([
                'cv_processing_status' => $retry ? 'pending' : 'failed',
                'cv_processing_error' => $reason,
                'cv_processing_error_code' => $controlled ? $exception->errorKey : match ($stage) {
                    'pdf' => 'pdf_extraction', 'ocr' => 'ocr', 'gemini', 'validation' => 'extraction', default => 'database',
                },
                'cv_processing_error_hint' => $hint,
            ]);
            Log::warning('Falló la extracción de un CV recibido.', [
                'candidato_id' => $this->candidatoId, 'stage' => $stage,
                'reason' => $reason, 'exception_type' => $exception::class,
                'attempt' => $this->attempts(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            ]);

            if ($retry) {
                // Error sanitizado: el worker no registra credenciales ni contenido del documento.
                throw new RuntimeException($reason);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        Candidato::whereKey($this->candidatoId)->where('cv_processing_status', '!=', 'completed')->update([
            'cv_processing_status' => 'failed',
            'cv_processing_error' => 'La extracción no terminó. El CV sigue disponible para revisión y reintento.',
            'cv_processing_error_code' => 'interrupted',
            'cv_processing_error_hint' => 'El proceso se detuvo o agotó su tiempo máximo. Reintenta la extracción y revisa que el procesador de la cola esté activo.',
        ]);
    }
}
