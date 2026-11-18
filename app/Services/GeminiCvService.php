<?php

namespace App\Services;

use App\Exceptions\CvExtractionValidationException;
use App\Exceptions\CvProcessingException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Sleep;

class GeminiCvService
{
    /** Reconocimiento visual sin inferir perfiles: la extracción se valida después. */
    public function transcribirCv(string $path, ?int $expectedPages = null): string
    {
        $key = config('services.gemini.key');
        $model = config('services.gemini.model');
        if (! $key || ! $model) {
            throw new CvProcessingException('Falta configurar el reconocimiento del CV.', 'configuration', 'Revisa la clave y el modelo de Gemini en el servidor.');
        }
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 2097152) {
            throw new CvProcessingException('No se puede leer el archivo original del CV.', 'ocr_file', 'Comprueba que el CV siga disponible y no supere los 2 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw new CvProcessingException('El formato del CV no admite reconocimiento.', 'ocr_file', 'Sube un PDF, JPG o PNG válido.');
        }
        if ($mime !== 'application/pdf') {
            $expectedPages = 1;
        }
        if ($expectedPages !== null && ($expectedPages < 1 || $expectedPages > 20)) {
            throw new CvProcessingException('El CV escaneado supera las 20 páginas permitidas.', 'ocr_pages', 'Envía un CV de hasta 20 páginas para poder reconocer todo su contenido.');
        }
        $properties = [
            'page_count' => ['type' => 'INTEGER'],
            'is_complete' => ['type' => 'BOOLEAN'],
            'pages' => ['type' => 'ARRAY', 'items' => ['type' => 'OBJECT', 'properties' => [
                'page' => ['type' => 'INTEGER'], 'text' => ['type' => 'STRING'],
            ], 'required' => ['page', 'text']]],
        ];
        $deadline = microtime(true) + max(1, min(25, (int) config('services.gemini.timeout', 25)));
        try {
            $response = $this->requestGemini($key, $model, [
                'systemInstruction' => ['parts' => [['text' => file_get_contents(resource_path('prompts/rrhh/cv-ocr.txt'))]]],
                'contents' => [['role' => 'user', 'parts' => [
                    ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode(file_get_contents($path))]],
                    ['text' => 'Transcribe el documento adjunto completo.'.($expectedPages !== null ? ' Tiene '.$expectedPages.' página(s).' : '')],
                ]]],
                'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0,
                    'maxOutputTokens' => 16384,
                    'responseSchema' => ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)]],
            ], $deadline, true);
        } catch (ConnectionException) {
            throw new CvProcessingException('Gemini no terminó el reconocimiento a tiempo.', 'provider_timeout', 'El CV sigue guardado. Reintenta el reconocimiento cuando se restablezca la conexión.', true, 408);
        }
        $this->assertProviderResponse($response);
        if ($response->json('candidates.0.finishReason') !== 'STOP') {
            throw new CvProcessingException('No se reconoció el documento completo.', 'ocr_incomplete', 'El reconocimiento se interrumpió. Reintenta o envía un documento más nítido y de hasta 20 páginas.', true);
        }
        $output = collect($response->json('candidates.0.content.parts', []))
            ->filter(fn ($part) => is_array($part) && ! ($part['thought'] ?? false) && is_string($part['text'] ?? null))
            ->pluck('text')->implode('');
        try {
            $data = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $data = null;
        }
        $validator = Validator::make(is_array($data) ? $data : [], [
            'page_count' => ['required', 'integer', 'min:1', 'max:20'],
            'is_complete' => ['required', 'boolean'],
            'pages' => ['required', 'array', 'min:1', 'max:20', 'list'],
            'pages.*' => ['required', 'array:page,text'],
            'pages.*.page' => ['required', 'integer', 'min:1', 'max:20', 'distinct'],
            'pages.*.text' => ['present', 'string', 'max:100000'],
        ]);
        if ($validator->fails()) {
            throw new CvProcessingException('No se pudo leer la respuesta del reconocimiento.', 'ocr_format', 'Reintenta el reconocimiento. El CV original permanece guardado.', true);
        }
        $data = $validator->validated();
        if ($data['is_complete'] !== true || count($data['pages']) !== $data['page_count']
            || array_column($data['pages'], 'page') !== range(1, $data['page_count'])
            || ($expectedPages !== null && $expectedPages !== $data['page_count'])) {
            throw new CvProcessingException('No se reconocieron todas las páginas del CV.', 'ocr_incomplete', 'Reintenta con todas las páginas visibles, completas y en orden. No se guardó un perfil parcial.', true);
        }
        $text = implode("\n\n", array_column($data['pages'], 'text'));
        if (mb_strlen($text) > 100000) {
            throw new CvProcessingException('El CV reconocido supera el límite de texto.', 'ocr_length', 'Reduce la extensión del documento y vuelve a enviarlo.');
        }
        $readable = str_replace('[ilegible]', '', mb_strtolower($text));
        if (preg_match_all('/[\p{L}\p{N}]/u', $readable) < 40) {
            throw new CvProcessingException('No se encontró suficiente texto legible en el CV.', 'ocr_unreadable', 'Sube una foto nítida, sin sombras, con la página completa y el texto enfocado. También puedes enviar el PDF original.');
        }

        return $text;
    }

    public function procesarCv(string $texto, ?callable $onProgress = null, ?callable $readEmploymentText = null): array
    {
        $key = config('services.gemini.key');
        $model = config('services.gemini.model');

        if (! $key || ! $model) {
            throw new CvProcessingException('Falta configurar el servicio de extracción de CV.', 'configuration', 'Revisa la clave y el modelo de Gemini en la configuración del servidor.');
        }

        if (trim($texto) === '' || mb_strlen($texto) > 100000) {
            throw new CvProcessingException('El texto del CV está vacío o supera el límite permitido.', 'invalid_text', 'Usa un PDF con texto seleccionable y una extensión que permita extraer el contenido completo.');
        }

        $today = CarbonImmutable::now()->toDateString();
        $prompt = app(CvExtractionPrompt::class)->build($today);
        $deadline = microtime(true) + max(1, min(25, (int) config('services.gemini.timeout', 25)));
        $payload = [
            'systemInstruction' => ['parts' => [['text' => $prompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $texto]]]],
            'generationConfig' => [
                'response_mime_type' => 'application/json',
                'temperature' => 0.1,
                'maxOutputTokens' => 8192,
                'responseSchema' => $this->responseSchema(),
            ],
        ];
        $readingOrderText = null;
        $alternateRead = false;
        $progressReported = false;
        $confirmedJobs = [];
        // Una sola lectura alternativa por trabajo, también al validar la corrección.
        $readAlternate = function () use ($readEmploymentText, &$readingOrderText, &$alternateRead): ?string {
            if (! $alternateRead) {
                $alternateRead = true;
                $candidate = $readEmploymentText ? $readEmploymentText() : null;
                if (is_string($candidate) && trim($candidate) !== '' && mb_strlen($candidate) <= 100000) {
                    $readingOrderText = $candidate;
                }
            }

            return $readingOrderText;
        };

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $response = $this->requestGemini($key, $model, $payload, $deadline, $attempt === 0);
            } catch (ConnectionException) {
                throw new CvProcessingException('Gemini no respondió dentro del tiempo permitido.', 'provider_timeout', 'La conexión con Gemini agotó el tiempo de espera. Reintenta la extracción si se agotan los intentos automáticos.', true, 408);
            }
            $this->assertProviderResponse($response);
            // Los bloques de razonamiento no forman parte del JSON del candidato.
            $text = collect($response->json('candidates.0.content.parts', []))
                ->filter(fn ($part) => is_array($part) && ! ($part['thought'] ?? false) && is_string($part['text'] ?? null))
                ->pluck('text')->implode('');

            try {
                $finish = $response->json('candidates.0.finishReason');
                if ($finish === 'MAX_TOKENS') {
                    throw new CvExtractionValidationException('La extracción del CV no se completó.', 'incomplete_response', 'Gemini interrumpió la respuesta antes de terminar. Reintenta la extracción; si persiste, revisa la longitud del CV.', [['field' => '$', 'rule' => 'output_limit']]);
                }
                if ($finish !== 'STOP') {
                    throw new CvProcessingException('La extracción del CV no se completó.', 'incomplete_response', 'Gemini no entregó una respuesta completa. Revisa el documento o vuelve a intentar la extracción.', true);
                }
                if (! $progressReported && $onProgress) {
                    $onProgress('validating', 75);
                    $progressReported = true;
                }

                $validated = $this->validateExtraction($text, $texto, $readAlternate);
                foreach ($confirmedJobs as $index => $confirmed) {
                    $identity = array_intersect_key($confirmed, array_flip(['role', 'employer', 'start_date', 'end_date', 'is_current']));
                    $retained = collect($validated['work_experience'])->contains(fn ($job) => collect($identity)->every(fn ($value, $field) => $job[$field] === $value));
                    if (! $retained) {
                        throw new CvExtractionValidationException('La corrección omitió experiencia ya comprobada.', 'employment_evidence', 'No se pudo conservar toda la experiencia respaldada. Reintenta la extracción o revisa el CV original.', [['field' => 'work_experience.'.$index, 'rule' => 'confirmed_job_missing']]);
                    }
                }

                return $validated;
            } catch (CvExtractionValidationException $exception) {
                // Nunca repetir indefinidamente ni reiniciar el presupuesto de 25 s.
                if ($attempt === 1 || $deadline - microtime(true) < 3) {
                    throw $exception;
                }
                if ($exception->errorKey === 'employment_evidence') {
                    // Los empleos sin incidencias ya pasaron la comprobación local.
                    // Una corrección no puede hacerlos desaparecer para aprobar.
                    $original = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
                    $failed = [];
                    foreach ($exception->issues as $issue) {
                        if (preg_match('/^work_experience\.(\d+)\./', $issue['field'], $match)) {
                            $failed[(int) $match[1]] = true;
                        }
                    }
                    $confirmedJobs = array_diff_key($original['work_experience'], $failed);
                }
                Log::info('Se solicita una corrección de extracción de CV.', [
                    'error_code' => $exception->errorKey,
                    'issue_count' => count($exception->issues),
                ]);
                $payload['systemInstruction']['parts'][0]['text'] = $prompt."\n".app(CvExtractionPrompt::class)->repair($exception);
                // El documento y la respuesta anterior siguen siendo datos no confiables,
                // separados de las instrucciones. Nunca se registran en logs.
                $payload['contents'][0]['parts'][0]['text'] = json_encode([
                    'cv_original' => $texto,
                    'cv_lectura_alternativa' => $readingOrderText,
                    'respuesta_anterior' => mb_strlen($text) <= 64000 ? $text : null,
                ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
            }
        }
    }

    private function assertProviderResponse(Response $response): void
    {
        // No propagar el cuerpo de error del proveedor: puede contener datos del CV.
        if (! $response->successful()) {
            $status = $response->status();
            $hint = match (true) {
                $status === 429 => 'Gemini limitó las solicitudes o la cuota disponible. Revisa la cuota y espera antes de volver a intentar.',
                in_array($status, [401, 403]) => 'Gemini rechazó el acceso. Revisa la clave de API, sus permisos y el proyecto configurado.',
                $status === 404 => 'El modelo de Gemini configurado no está disponible. Revisa GEMINI_MODEL.',
                $status >= 500 => 'Gemini no está disponible temporalmente. El CV permanece guardado y se puede reintentar.',
                default => 'Gemini rechazó la solicitud. Revisa el modelo y la configuración del servicio.',
            };
            throw new CvProcessingException('El proveedor de IA respondió con HTTP '.$status.'.', 'provider_http_'.$status, $hint, $status === 408 || $status === 429 || $status >= 500, $status);
        }

    }

    private function validateExtraction(string $text, string $texto, callable $readAlternate): array
    {
        try {
            $data = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new CvExtractionValidationException('La IA no devolvió un JSON válido.', 'invalid_json', 'La respuesta de Gemini no se pudo leer. Reintenta la extracción.', [['field' => '$', 'rule' => 'json']]);
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new CvExtractionValidationException('La IA no devolvió un objeto de candidato.', 'invalid_response', 'Gemini devolvió una estructura de datos inesperada. Reintenta la extracción.', [['field' => '$', 'rule' => 'object']]);
        }

        $rules = [
            'first_name' => ['present', 'nullable', 'string', 'max:255'],
            'last_name' => ['present', 'nullable', 'string', 'max:255'],
            'email' => ['present', 'nullable', 'email', 'max:255'],
            'phone' => ['present', 'nullable', 'string', 'max:255'],
            'years_of_experience' => ['present', 'nullable', 'integer', 'min:0', 'max:100'],
            'technical_skills' => ['present', 'array', 'max:100'],
            'technical_skills.*' => ['required', 'string', 'max:255'],
            'soft_skills' => ['present', 'array', 'max:100'],
            'soft_skills.*' => ['required', 'string', 'max:255'],
            'certifications' => ['present', 'array', 'max:50'],
            'certifications.*' => ['required', 'string', 'max:255'],
            'education_level' => ['present', 'nullable', 'string', 'max:255'],
            'driver_license' => ['present', 'nullable', 'boolean'],
        ];
        $rules += [
            'work_experience' => ['sometimes', 'array', 'max:100'],
            'work_experience.*' => ['array:role,employer,start_date,end_date,is_current,source'],
            'work_experience.*.role' => ['present', 'nullable', 'string', 'max:255'],
            'work_experience.*.employer' => ['present', 'nullable', 'string', 'max:255'],
            'work_experience.*.start_date' => ['present', 'nullable', 'string', 'regex:/^(19\d{2}|20\d{2})(?:-(0[1-9]|1[0-2]))?$/D'],
            'work_experience.*.end_date' => ['present', 'nullable', 'string', 'regex:/^(19\d{2}|20\d{2})(?:-(0[1-9]|1[0-2]))?$/D'],
            'work_experience.*.is_current' => ['required', 'boolean'],
            'work_experience.*.source' => ['required', 'string', 'max:1500'],
            'declared_experience_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1200'],
        ];
        $validator = Validator::make($data, $rules);
        if ($validator->fails()) {
            $issues = [];
            foreach ($validator->failed() as $field => $failures) {
                // No copiar claves arbitrarias que pudieran venir de la respuesta de IA.
                $safeField = preg_match('/^(?:first_name|last_name|email|phone|years_of_experience|education_level|driver_license|declared_experience_months|(?:technical_skills|soft_skills|certifications)(?:\.\d+)?|work_experience(?:\.\d+(?:\.(?:role|employer|start_date|end_date|is_current|source))?)?)$/D', $field) ? $field : '$';
                foreach (array_keys($failures) as $rule) {
                    $issues[] = ['field' => $safeField, 'rule' => strtolower($rule)];
                }
            }
            throw new CvExtractionValidationException('La IA devolvió datos con un formato inesperado.', 'invalid_fields', 'Uno o más campos devueltos por Gemini no cumplen el formato requerido. Reintenta la extracción.', array_slice($issues, 0, 100));
        }

        $validated = $validator->validated();
        foreach (['technical_skills', 'soft_skills', 'certifications'] as $field) {
            if (! array_is_list($validated[$field])) {
                throw new CvExtractionValidationException('La IA devolvió datos con un formato inesperado.', 'invalid_fields', 'Gemini devolvió una lista de habilidades con un formato incorrecto. Reintenta la extracción.', [['field' => $field, 'rule' => 'list']]);
            }
            $unique = [];
            foreach ($validated[$field] as $value) {
                $value = trim($value);
                if ($value !== '') {
                    $unique[mb_strtolower($value)] ??= $value;
                }
            }
            $validated[$field] = array_values($unique);
        }
        // Mantiene compatibles los consumidores antiguos del campo skills.
        $validated['skills'] = array_values(array_unique(array_merge($validated['technical_skills'], $validated['soft_skills'])));

        $jobs = $validated['work_experience'] ?? [];
        if (! array_is_list($jobs)) {
            throw new CvExtractionValidationException('La IA devolvió una lista de empleos inválida.', 'invalid_employment', 'La experiencia laboral no tiene el formato esperado. Reintenta la extracción.', [['field' => 'work_experience', 'rule' => 'list']]);
        }
        $evidence = app(CvEmploymentEvidence::class);
        try {
            $jobs = $evidence->verify($jobs, $texto);
        } catch (CvExtractionValidationException $exception) {
            // Los PDF en columnas pueden intercalar información ajena al empleo.
            // Reutiliza la misma respuesta de Gemini y contrasta otra lectura del mismo PDF.
            $readingOrderText = $readAlternate();
            if ($readingOrderText === null) {
                throw $exception;
            }
            $jobs = $evidence->verify($jobs, $texto, $readingOrderText);
        }
        $validated['education_level'] = app(CvEducationResolver::class)->resolve($validated['education_level'], $texto);
        $declared = $validated['declared_experience_months'] ??
            (isset($validated['years_of_experience']) ? $validated['years_of_experience'] * 12 : null);
        $experience = app(CvExperienceCalculator::class)->calculate($jobs, $declared);
        $validated = array_merge($validated, $experience, ['work_experience' => $jobs]);
        $validated['years_of_experience'] = $experience['experience_months'] !== null ? intdiv($experience['experience_months'], 12) : null;
        unset($validated['declared_experience_months']);

        return $validated;
    }

    private function requestGemini(string $key, string $model, array $payload, float $deadline, bool $retryTransient): Response
    {
        $send = fn (float $timeout) => Http::acceptJson()
            ->withoutRedirecting()
            ->withHeaders(['x-goog-api-key' => $key])
            ->connectTimeout(min(5, $timeout))
            ->timeout($timeout)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', $payload);

        $remaining = $deadline - microtime(true);
        if ($remaining <= 0) {
            throw new ConnectionException;
        }
        $response = $send($remaining);
        if (! $retryTransient || ! in_array($response->status(), [500, 502, 503, 504], true)) {
            return $response;
        }

        // Una recuperación breve antes de liberar el trabajo a la cola. Ambos envíos
        // comparten el límite original; no duplicar el timeout de 25 segundos.
        $delay = random_int(750, 1250);
        if ($deadline - microtime(true) - $delay / 1000 < 3) {
            return $response;
        }
        Sleep::for($delay)->milliseconds();

        return $send(max(0.1, $deadline - microtime(true)));
    }

    private function responseSchema(): array
    {
        $string = ['type' => 'STRING', 'nullable' => true];
        $list = ['type' => 'ARRAY', 'items' => ['type' => 'STRING']];
        $properties = [
            'first_name' => $string, 'last_name' => $string, 'email' => $string,
            'phone' => $string, 'years_of_experience' => ['type' => 'INTEGER', 'nullable' => true],
            'technical_skills' => $list, 'soft_skills' => $list, 'certifications' => $list,
            'education_level' => $string, 'driver_license' => ['type' => 'BOOLEAN', 'nullable' => true],
            'work_experience' => ['type' => 'ARRAY', 'items' => [
                'type' => 'OBJECT',
                'properties' => ['role' => $string, 'employer' => $string, 'start_date' => $string,
                    'end_date' => $string, 'is_current' => ['type' => 'BOOLEAN'], 'source' => ['type' => 'STRING']],
                'required' => ['role', 'employer', 'start_date', 'end_date', 'is_current', 'source'],
            ]],
            'declared_experience_months' => ['type' => 'INTEGER', 'nullable' => true],
        ];

        return ['type' => 'OBJECT', 'properties' => $properties, 'required' => array_keys($properties)];
    }
}
