<?php

namespace Tests\Feature;

use App\Exceptions\CvProcessingException;
use App\Exports\CandidatosExport;
use App\Jobs\ProcesarCv;
use App\Models\Candidato;
use App\Models\User;
use App\Services\GeminiCvService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Maatwebsite\Excel\Facades\Excel;
use Mockery\MockInterface;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\PdfToText\Pdf;
use Tests\TestCase;

class RrhhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-1.5-flash']);
    }

    public function test_filtros_combinados_exigen_categorias_y_exportan_todas_las_paginas(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $attributes = ['technical_skills' => ['Python', 'SQL'], 'soft_skills' => ['Empatía'], 'certifications' => ['AWS'], 'years_of_experience' => 0, 'status' => 'entrevista', 'cv_processing_status' => 'completed', 'created_at' => '2026-11-13 23:59:59'];
        $ids = collect(range(1, 11))->map(fn () => $this->candidato($attributes)->id);
        $this->candidato(array_merge($attributes, ['technical_skills' => ['Python']]));
        $this->candidato(array_merge($attributes, ['soft_skills' => [], 'skills' => ['Empatía']]));
        $this->candidato(array_merge($attributes, ['years_of_experience' => null]));
        $this->candidato(array_merge($attributes, ['created_at' => '2026-11-14 00:00:00']));
        $this->candidato(array_merge($attributes, ['status' => 'nuevo']));
        $filters = ['technical' => 'pYtHoN, sql', 'soft' => 'empatía', 'certification' => 'aws', 'education' => 'Univers', 'experience_min' => '0', 'experience_max' => '0', 'certifications_state' => 'yes', 'status' => 'entrevista', 'processing' => 'completed', 'date_from' => '2026-11-13', 'date_to' => '2026-11-13'];
        $response = $this->get(route('rrhh.index', $filters))->assertOk();
        $this->assertSame(11, $response->viewData('candidatos')->total());
        $this->assertSame(10, $response->viewData('candidatos')->count());
        parse_str(parse_url($response->viewData('candidatos')->nextPageUrl(), PHP_URL_QUERY), $pagination);
        foreach ($filters as $key => $value) {
            $this->assertSame($value, $pagination[$key]);
        }
        $this->get(route('rrhh.index', array_merge($filters, ['page' => 2])))
            ->assertOk()->assertViewHas('candidatos', fn ($rows) => $rows->count() === 1);
        $this->assertEqualsCanonicalizing($ids->all(), (new CandidatosExport(null, $filters))->query()->pluck('id')->all());
        Excel::fake();
        $this->get(route('rrhh.export', $filters))->assertOk();
        Excel::assertDownloaded('candidatos.xlsx', fn ($export) => $export->query()->count() === 11);
    }

    public function test_certificaciones_no_confunde_ausencia_con_extraccion_pendiente(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $yes = $this->candidato(['certifications' => ['AWS']]);
        $no = $this->candidato(['certifications' => []]);
        $unknown = $this->candidato(['certifications' => null]);
        foreach (['yes' => $yes, 'no' => $no, 'unknown' => $unknown] as $state => $candidate) {
            $filters = ['certifications_state' => $state];
            $this->get(route('rrhh.index', $filters))->assertOk()
                ->assertViewHas('candidatos', fn ($rows) => $rows->pluck('id')->all() === [$candidate->id]);
            $this->assertSame([$candidate->id], (new CandidatosExport(null, $filters))->query()->pluck('id')->all());
        }
    }

    public function test_filtros_invalidos_se_rechazan_en_listado_y_exportacion(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach ([['technical' => ['SQL']], ['status' => 'inventado'], ['processing' => 'inventado'], ['certifications_state' => 'inventado'], ['experience_min' => '-1'], ['experience_min' => 5, 'experience_max' => 2], ['date_from' => '2026-11-13', 'date_to' => '2026-11-12'], ['date_to' => '2026-02-30']] as $filters) {
            foreach (['rrhh.index', 'rrhh.export'] as $route) {
                $this->getJson(route($route, $filters))->assertUnprocessable();
            }
        }
        $this->get(route('rrhh.index', ['technical' => "' OR 1=1 --"]))->assertOk()
            ->assertSee('No se encontraron candidatos con esta combinación de filtros.')
            ->assertViewHas('candidatos', fn ($rows) => $rows->total() === 0);
    }

    private function cvData(array $extra = []): array
    {
        return array_merge([
            'first_name' => 'Ana', 'last_name' => 'Pérez', 'email' => 'ana@example.com',
            'phone' => null, 'years_of_experience' => 5, 'skills' => ['PHP', 'Laravel'],
            'education_level' => 'Universitaria', 'driver_license' => null,
        ], $extra);
    }

    private function candidato(array $extra = []): Candidato
    {
        $candidato = new Candidato;
        $candidato->forceFill(array_merge($this->cvData(), ['cv_file_path' => 'cvs/test.pdf'], $extra))->save();

        return $candidato;
    }

    private function fakeGemini(array $data): void
    {
        $data = array_merge([
            'technical_skills' => is_array($data['skills'] ?? null) ? $data['skills'] : [],
            'soft_skills' => [], 'certifications' => [],
        ], $data);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($data)]]]]],
        ])]);
    }

    private function fakePdf(string $text = 'Ana Pérez. PHP y Laravel. 5 años de experiencia.', ?string $readingOrderText = null): void
    {
        $this->mock(Pdf::class, function (MockInterface $mock) use ($text, $readingOrderText) {
            $reads = $readingOrderText === null ? 1 : 2;
            $mock->shouldReceive('setPdf')->times($reads)->andReturnSelf();
            $mock->shouldReceive('setOptions')->with(['layout', 'enc UTF-8'])->once()->andReturnSelf();
            $mock->shouldReceive('setTimeout')->with(10)->once()->andReturnSelf();
            if ($readingOrderText !== null) {
                $mock->shouldReceive('setOptions')->with(['enc UTF-8'])->once()->andReturnSelf();
                $mock->shouldReceive('setTimeout')->with(5)->once()->andReturnSelf();
            }
            $mock->shouldReceive('text')->times($reads)->andReturn(...($readingOrderText === null ? [$text] : [$text, $readingOrderText]));
        });
    }

    public function test_portal_publico_y_dashboard_protegido(): void
    {
        $this->get(route('rrhh.postular'))->assertOk()->assertSee('Postula a nuestro equipo');
        $this->get(route('rrhh.index'))->assertRedirect(route('login'));
        $user = User::factory()->create();
        $this->assertFalse($user->fresh()->can_manage_hr);
        $this->actingAs($user)->get(route('rrhh.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->get(route('rrhh.index'))->assertOk()->assertSee('postulacionesChart');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]))
            ->get(route('rrhh.index'))->assertOk();
    }

    public function test_rrhh_usa_escanor_y_las_paginas_generales_conservan_pcgeekhub(): void
    {
        config(['app.name' => 'PcgeekHub', 'rrhh.brand_name' => 'Escanor']);
        $this->get(route('rrhh.postular'))->assertOk()
            ->assertSee('Postula a nuestro equipo | Escanor')
            ->assertSee('Logo de Escanor')->assertSee('Escanor · Trabaja con nosotros')
            ->assertDontSee('PcgeekHub');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->get(route('rrhh.index'))->assertOk()
            ->assertSee('Recursos Humanos | Escanor')
            ->assertSee('aria-label="Escanor, inicio"', false)
            ->assertSee('Escanor · Recursos Humanos')->assertDontSee('PcgeekHub');
        $this->get(route('plataformas.index'))->assertOk()
            ->assertSee('Tus plataformas | PcgeekHub')
            ->assertSee('aria-label="PcgeekHub, inicio"', false);
        $this->get(route('profile.edit'))->assertOk()
            ->assertSee('Mi perfil | PcgeekHub')
            ->assertSee('aria-label="PcgeekHub, inicio"', false);
    }

    public function test_dashboard_pagina_y_cuenta_seis_meses_incluido_cambio_de_ano(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-02-28 12:00:00'));
        $this->candidato(['created_at' => '2025-08-31 12:00:00']);
        $this->candidato(['created_at' => '2025-09-01 00:00:00']);
        $this->candidato(['created_at' => '2026-01-15 12:00:00']);
        for ($i = 0; $i < 16; $i++) {
            $this->candidato(['created_at' => '2026-02-28 10:00:00']);
        }
        $this->candidato(['created_at' => '2026-03-01 00:00:00']);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->get(route('rrhh.index'))->assertOk()
            ->assertViewHas('chartData', fn ($data) => count($data['labels']) === 6 && $data['values'] === [1, 0, 0, 0, 1, 16])
            ->assertViewHas('candidatos', fn ($items) => $items->count() === 10 && $items->total() === 20);
    }

    public function test_panorama_de_escanor_cuenta_todas_las_postulaciones_aunque_el_listado_este_filtrado(): void
    {
        $this->candidato(['status' => 'nuevo', 'cv_processing_status' => 'pending']);
        $this->candidato(['status' => 'nuevo', 'cv_processing_status' => 'pending']);
        $this->candidato(['status' => 'entrevista', 'cv_processing_status' => 'completed']);
        $this->candidato(['status' => 'contratado', 'cv_processing_status' => 'completed']);
        $this->candidato(['status' => 'rechazado', 'cv_processing_status' => 'failed']);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index', ['status' => 'entrevista']))->assertOk()
            ->assertViewHas('hrSummary', fn ($summary) => $summary === [
                'total' => 5,
                'statuses' => ['nuevo' => 2, 'entrevista' => 1, 'contratado' => 1, 'rechazado' => 1],
                'processing' => ['pending' => 2, 'processing' => 0, 'completed' => 2, 'failed' => 1],
            ])
            ->assertViewHas('candidatos', fn ($rows) => $rows->total() === 1)
            ->assertSee('Recursos Humanos | '.config('rrhh.brand_name'))->assertDontSee('PC Geek')
            ->assertSee(route('rrhh.index', ['processing' => 'failed']), false);
        $this->get(route('profile.edit'))->assertOk()->assertSee('Mi perfil | '.config('app.name'))->assertDontSee('PC Geek')->assertDontSee('hr-admin-hero');
    }

    public function test_grafico_diario_incluye_bisiesto_y_completa_dias_sin_postulaciones(): void
    {
        $this->travelTo(CarbonImmutable::parse('2028-03-01 12:00:00'));
        $this->candidato(['created_at' => '2028-01-31 23:59:59']);
        $this->candidato(['created_at' => '2028-02-01 00:00:00', 'status' => 'entrevista']);
        $this->candidato(['created_at' => '2028-02-29 23:59:59']);
        $this->candidato(['created_at' => '2028-03-01 00:00:00']);
        $this->candidato(['created_at' => '2028-03-01 10:00:00']);
        $this->candidato(['created_at' => '2028-03-02 00:00:00']);
        $expected = array_fill(0, 30, 0);
        $expected[0] = 1;
        $expected[28] = 1;
        $expected[29] = 2;
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->get(route('rrhh.index', ['chart_period' => 'day', 'status' => 'nuevo']))->assertOk()
            ->assertViewHas('chartPeriod', 'day')
            ->assertViewHas('chartData', fn ($data) => $data['values'] === $expected && $data['labels'][0] === '01/02/2028' && $data['labels'][29] === '01/03/2028')
            ->assertViewHas('filters', ['status' => 'nuevo'])
            ->assertSee('Postulaciones de los últimos 30 días')->assertSee('Ver datos diarios')
            ->assertSee('name="chart_period" value="day"', false)
            ->assertSee(route('rrhh.index', ['status' => 'nuevo', 'chart_period' => 'year']));
    }

    public function test_grafico_anual_limita_cinco_anos_y_conserva_anos_vacios(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-15 12:00:00'));
        foreach (['2021-12-31 23:59:59', '2022-01-01 00:00:00', '2024-02-29 12:00:00', '2024-12-31 23:59:59', '2026-01-01 00:00:00', '2027-01-01 00:00:00'] as $date) {
            $this->candidato(['created_at' => $date]);
        }
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->get(route('rrhh.index', ['chart_period' => 'year']))->assertOk()
            ->assertViewHas('chartData', ['labels' => ['2022', '2023', '2024', '2025', '2026'], 'values' => [1, 0, 2, 0, 1]])
            ->assertViewHas('filters', [])
            ->assertSee('Postulaciones de los últimos 5 años')->assertSee('Ver datos anuales');
    }

    public function test_periodo_del_grafico_se_valida_y_no_modifica_la_exportacion(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach (['week', ['day'], '0'] as $period) {
            $this->getJson(route('rrhh.index', ['chart_period' => $period]))->assertUnprocessable();
        }
        $candidate = $this->candidato(['skills' => [], 'technical_skills' => ['Laravel']]);
        $this->candidato(['skills' => [], 'technical_skills' => ['Python']]);
        Excel::fake();
        $this->get(route('rrhh.export', ['search' => 'Laravel', 'chart_period' => 'year']))->assertOk();
        Excel::assertDownloaded('candidatos.xlsx', fn ($export) => $export->query()->pluck('id')->all() === [$candidate->id]);
    }

    public function test_busqueda_parcial_por_nombre_apellido_educacion_y_habilidades(): void
    {
        $porNombre = $this->candidato(['first_name' => 'Alejandra']);
        $porApellido = $this->candidato(['last_name' => 'Soto']);
        $porEducacion = $this->candidato(['education_level' => 'Tecnico superior']);
        $porHabilidad = $this->candidato(['skills' => ['Python', 'PostgreSQL']]);
        $this->candidato(['skills' => null]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));

        foreach (['aLEJ' => $porNombre, 'sOT' => $porApellido, 'tECN' => $porEducacion, 'yTHo' => $porHabilidad] as $term => $expected) {
            $this->get(route('rrhh.index', ['search' => $term]))->assertOk()
                ->assertViewHas('candidatos', fn ($items) => $items->total() === 1 && $items->first()->is($expected))
                ->assertSee('value="'.$term.'"', false)->assertSee('Limpiar');
        }
    }

    public function test_paginacion_conserva_busqueda_y_no_incluye_otros_candidatos(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->candidato(['skills' => ['Laravel']]);
        }
        $this->candidato(['skills' => ['Python']]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index', ['search' => 'LARA']))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->count() === 10
                && $items->total() === 11 && str_contains($items->url(2), 'search=LARA'));
        $this->get(route('rrhh.index', ['search' => 'LARA', 'page' => 2]))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->count() === 1 && $items->total() === 11);
    }

    public function test_busqueda_vacia_cero_sin_resultados_y_entrada_invalida(): void
    {
        $this->candidato(['skills' => ['ISO 27001']]);
        $this->candidato(['skills' => null]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index', ['search' => '   ']))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->total() === 2);
        $this->get(route('rrhh.index', ['search' => '0']))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->total() === 1);
        $this->get(route('rrhh.index', ['search' => "' OR 1=1 --"]))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->total() === 0)
            ->assertSee('No se encontraron candidatos');
        $this->getJson(route('rrhh.index', ['search' => ['invalido']]))->assertUnprocessable();
    }

    public function test_exportacion_requiere_sesion_y_permiso_rrhh(): void
    {
        Excel::spy();
        $url = route('rrhh.export');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        Excel::shouldNotHaveReceived('download');
        Excel::fake();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]))->get($url)->assertOk();
        Excel::assertDownloaded('candidatos.xlsx');
    }

    public function test_excel_y_listado_comparten_filtros_y_exporta_todas_las_paginas(): void
    {
        Excel::fake();
        $porNombre = $this->candidato(['first_name' => 'Alejandra', 'skills' => ['Python']]);
        $porApellido = $this->candidato(['last_name' => 'Soto', 'skills' => null]);
        $porEducacion = $this->candidato(['education_level' => 'Tecnico superior', 'skills' => ['Java']]);
        $coincidentes = [];
        for ($i = 0; $i < 11; $i++) {
            $coincidentes[] = $this->candidato(['skills' => ['Laravel']])->id;
        }
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));

        foreach (['aLEJ' => [$porNombre->id], 'sOT' => [$porApellido->id], 'tECN' => [$porEducacion->id], 'LARA' => $coincidentes] as $term => $expectedIds) {
            $this->get(route('rrhh.export', ['search' => $term, 'page' => 2]))->assertOk();
            Excel::assertDownloaded('candidatos.xlsx', fn (CandidatosExport $export) => $export->query()->pluck('id')->sort()->values()->all() === $expectedIds);
        }

        $this->get(route('rrhh.index', ['search' => 'LARA', 'page' => 2]))->assertOk()
            ->assertSee(route('rrhh.export', ['search' => 'LARA']), false)
            ->assertSee('Exportar a Excel');

        $this->get(route('rrhh.export'))->assertOk();
        Excel::assertDownloaded('candidatos.xlsx', fn ($export) => $export->query()->count() === 14);
        $this->get(route('rrhh.export', ['search' => 'sin-coincidencias']))->assertOk();
        Excel::assertDownloaded('candidatos.xlsx', fn ($export) => $export->query()->count() === 0);
    }

    public function test_excel_real_contiene_columnas_habilidades_y_valores_correctos(): void
    {
        $nombre = '=HYPERLINK("https://example.com", "perfil")';
        $this->candidato([
            'first_name' => $nombre, 'phone' => '001234567', 'years_of_experience' => 0,
            'technical_skills' => ['PHP', 'Laravel'], 'soft_skills' => ['Comunicación'],
            'certifications' => ['Certificación de prueba'],
        ]);
        $this->candidato(['skills' => ['Python']]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $response = $this->get(route('rrhh.export', ['search' => 'Laravel']));
        $response->assertOk()->assertDownload('candidatos.xlsx');

        $path = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = null;
        $previousBinder = Cell::getValueBinder();
        try {
            // El lector no debe reutilizar el binder global instalado por el exportador.
            Cell::setValueBinder(new DefaultValueBinder);
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame(10, $sheet->getHighestRow());
            $this->assertSame('Postulantes', $sheet->getTitle());
            $this->assertSame(config('rrhh.brand_name').' | Recursos Humanos', $sheet->getCell('B1')->getValue());
            $this->assertSame('1 postulación', $sheet->getCell('I1')->getValue());
            $this->assertSame('Filtros aplicados · Búsqueda: Laravel', $sheet->getCell('E2')->getValue());
            $this->assertSame('CANDIDATO Y CONTACTO', $sheet->getCell('A8')->getValue());
            $this->assertSame('HABILIDADES TÉCNICAS', $sheet->getCell('F8')->getValue());
            $this->assertSame('HABILIDADES BLANDAS', $sheet->getCell('G8')->getValue());
            $this->assertSame('CERTIFICACIONES', $sheet->getCell('H8')->getValue());
            $this->assertArrayHasKey('B1:D2', $sheet->getMergeCells());
            $this->assertArrayNotHasKey('B1:H2', $sheet->getMergeCells());
            $this->assertSame('Nuevo · 1', $sheet->getCell('A6')->getValue());
            $this->assertSame('Entrevista · 0', $sheet->getCell('D6')->getValue());
            $this->assertSame(
                ['Nombre', 'Apellidos', 'Correo', 'Teléfono', 'Experiencia', 'Habilidades técnicas', 'Habilidades blandas', 'Certificaciones', 'Educación', 'Estado', 'Fecha de postulación', 'Procesamiento del CV', 'Cargo de postulación'],
                $sheet->rangeToArray('A9:M9')[0],
            );
            $this->assertSame($nombre, $sheet->getCell('A10')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A10')->getDataType());
            $this->assertSame('001234567', $sheet->getCell('D10')->getValue());
            $this->assertEquals(0, $sheet->getCell('E10')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('E10')->getDataType());
            $this->assertSame("PHP\nLaravel", $sheet->getCell('F10')->getValue());
            $this->assertSame('Comunicación', $sheet->getCell('G10')->getValue());
            $this->assertSame('Certificación de prueba', $sheet->getCell('H10')->getValue());
            $this->assertSame('Nuevo', $sheet->getCell('J10')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('K10')->getDataType());
            $this->assertSame('dd/mm/yyyy hh:mm', $sheet->getStyle('K10')->getNumberFormat()->getFormatCode());
            $this->assertNull($sheet->getFreezePane());
            $this->assertSame('A9:M10', $sheet->getAutoFilter()->getRange());
            $this->assertSame('06488F', $sheet->getStyle('B1')->getFill()->getStartColor()->getRGB());
            $this->assertSame(21.0, $sheet->getStyle('B1')->getFont()->getSize());
            $this->assertSame(26.0, $sheet->getRowDimension(2)->getRowHeight());
            $this->assertSame(18.0, $sheet->getColumnDimension('A')->getWidth());
            $this->assertSame(30.0, $sheet->getColumnDimension('F')->getWidth());
            $this->assertTrue($sheet->getStyle('F10')->getAlignment()->getWrapText());
            // El lector de esta versión restaura las cuadrículas desde printOptions.
            // Comprobar la vista guardada en el XLSX, que es la que recibe Excel.
            $zip = new \ZipArchive;
            $zip->open($path);
            try {
                $this->assertStringContainsString('showGridLines="false"', $zip->getFromName('xl/worksheets/sheet1.xml'));
            } finally {
                $zip->close();
            }
            $this->assertCount(1, $sheet->getDrawingCollection());
        } finally {
            Cell::setValueBinder($previousBinder);
            $spreadsheet?->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_excel_sin_resultados_conserva_secciones_y_explica_filtros_activos(): void
    {
        $this->candidato(['status' => 'nuevo']);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $response = $this->get(route('rrhh.export', ['status' => 'rechazado', 'experience_min' => '0']));
        $response->assertOk()->assertDownload('candidatos.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $previousBinder = Cell::getValueBinder();
        $spreadsheet = null;
        try {
            Cell::setValueBinder(new DefaultValueBinder);
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('0 postulaciones', $sheet->getCell('I1')->getValue());
            $this->assertStringContainsString('Estado: Rechazado', $sheet->getCell('E2')->getValue());
            $this->assertStringContainsString('Años mínimos: 0', $sheet->getCell('E2')->getValue());
            $this->assertSame('CV: 0 listos · 0 en espera o proceso · 0 con error', $sheet->getCell('A4')->getValue());
            $this->assertSame('No se encontraron postulaciones con los filtros seleccionados.', $sheet->getCell('A10')->getValue());
            $this->assertSame('A9:M9', $sheet->getAutoFilter()->getRange());
        } finally {
            Cell::setValueBinder($previousBinder);
            $spreadsheet?->disconnectWorksheets();
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_exportacion_valida_busqueda_y_admite_habilidades_nulas(): void
    {
        Excel::spy();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->getJson(route('rrhh.export', ['search' => ['invalido']]))->assertUnprocessable();
        $this->getJson(route('rrhh.export', ['search' => str_repeat('x', 256)]))->assertUnprocessable();
        Excel::shouldNotHaveReceived('download');
        $this->assertSame('Pendiente de clasificación', (new CandidatosExport)->map($this->candidato(['skills' => null]))[5]);
    }

    public function test_subida_publica_procesa_cv_y_guarda_archivo_privado(): void
    {
        Storage::fake('local');
        $this->fakePdf();
        $this->fakeGemini($this->cvData(['status' => 'contratado', 'user_id' => 999, 'cv_file_path' => 'injected', 'applied_position' => 'electricidad']));
        $this->from(route('rrhh.postular'))->post(route('rrhh.upload'), [
            'applied_position' => 'informatica',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
            'status' => 'contratado', 'user_id' => 999,
        ])->assertRedirect(route('rrhh.postular'))->assertSessionHasNoErrors()->assertSessionHas('success');
        $candidato = Candidato::firstOrFail();
        $this->assertNull($candidato->user_id);
        $this->assertSame('nuevo', $candidato->status);
        $this->assertSame('pending', $candidato->cv_processing_status);
        $this->assertSame(5, $candidato->cv_processing_progress);
        Http::assertNothingSent();
        Queue::assertPushed(ProcesarCv::class, fn ($job) => $job->candidatoId === $candidato->id
            && $job->queue === 'rrhh' && $job->connection === 'database');
        (new ProcesarCv($candidato->id))->handle(app(GeminiCvService::class));
        $candidato->refresh();
        $this->assertSame('completed', $candidato->cv_processing_status);
        $this->assertSame(100, $candidato->cv_processing_progress);
        $this->assertSame('completed', $candidato->cv_processing_stage);
        $this->assertSame('informatica', $candidato->applied_position);
        $this->assertSame(['PHP', 'Laravel'], $candidato->technical_skills);
        $this->assertSame([], $candidato->soft_skills);
        $this->assertSame([], $candidato->certifications);
        $this->assertSame(['PHP', 'Laravel'], $candidato->skills);
        $this->assertSame('nuevo', $candidato->status);
        $this->assertNull($candidato->user_id);
        $this->assertStringStartsWith('cvs/', $candidato->cv_file_path);
        Storage::disk('local')->assertExists($candidato->cv_file_path);
        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key')
            && $request['generationConfig']['response_mime_type'] === 'application/json'
            && $request['generationConfig']['temperature'] === 0.1);
    }

    public function test_pdf_invalido_o_mayor_a_dos_mb_no_se_procesa(): void
    {
        Storage::fake('local');
        foreach ([UploadedFile::fake()->create('cv.txt', 10, 'text/plain'), UploadedFile::fake()->create('cv.pdf', 2049, 'application/pdf')] as $file) {
            $this->post(route('rrhh.upload'), ['applied_position' => 'informatica', 'cv' => $file])->assertSessionHasErrors('cv');
        }
        $this->assertDatabaseCount('candidatos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();
    }

    public function test_subida_asincrona_confirma_solo_despues_de_guardar_y_encolar(): void
    {
        Storage::fake('local');
        $this->post(route('rrhh.upload'), [
            'applied_position' => 'informatica',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
            'status' => 'contratado', 'user_id' => 999,
        ], ['Accept' => 'application/json'])->assertCreated()->assertExactJson([
            'success' => true,
            'message' => 'Recibimos tu CV correctamente. Nuestro equipo revisará tu postulación.',
        ])->assertSessionMissing('success');

        $this->assertDatabaseCount('candidatos', 1);
        $candidate = Candidato::firstOrFail();
        $this->assertNull($candidate->user_id);
        $this->assertSame('nuevo', $candidate->status);
        $this->assertSame('pending', $candidate->cv_processing_status);
        Storage::disk('local')->assertExists($candidate->cv_file_path);
        Queue::assertPushed(ProcesarCv::class, fn ($job) => $job->candidatoId === $candidate->id && $job->queue === 'rrhh');
        Http::assertNothingSent();
    }

    public function test_subida_asincrona_invalida_devuelve_422_sin_guardar_ni_encolar(): void
    {
        Storage::fake('local');
        foreach ([null, UploadedFile::fake()->create('cv.txt', 10, 'text/plain'), UploadedFile::fake()->create('cv.pdf', 2049, 'application/pdf')] as $file) {
            $this->post(route('rrhh.upload'), $file ? ['cv' => $file] : [], ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('cv');
        }
        $this->assertDatabaseCount('candidatos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_subida_asincrona_fallida_revierte_datos_y_devuelve_error_controlado(): void
    {
        Storage::fake('local');
        Bus::shouldReceive('dispatch')->once()
            ->andThrow(new \RuntimeException('Detalle interno que no debe mostrarse.'));

        $this->post(route('rrhh.upload'), [
            'applied_position' => 'informatica',
            'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF"),
        ], ['Accept' => 'application/json'])->assertStatus(500)->assertExactJson([
            'success' => false,
            'errors' => ['cv' => ['No pudimos guardar tu CV. Inténtalo nuevamente más tarde.']],
        ]);
        $this->assertDatabaseCount('candidatos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        Http::assertNothingSent();
    }

    public function test_fallo_de_ia_conserva_pdf_y_postulacion_para_reintento(): void
    {
        Storage::fake('local');
        $this->fakePdf();
        Http::fake(['*' => Http::response([], 503)]);
        $this->post(route('rrhh.upload'), ['applied_position' => 'informatica', 'cv' => UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF")])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        Http::assertNothingSent();
        $candidato = Candidato::firstOrFail();
        try {
            (new ProcesarCv($candidato->id))->handle(app(GeminiCvService::class));
            $this->fail('El trabajo debe permitir reintentar el error de Gemini.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('503', $exception->getMessage());
        }
        $this->assertDatabaseCount('candidatos', 1);
        $this->assertSame('pending', $candidato->fresh()->cv_processing_status);
        Storage::disk('local')->assertExists($candidato->cv_file_path);
    }

    public function test_pdf_sin_texto_se_reconoce_antes_de_extraer_el_perfil(): void
    {
        Storage::fake('local');
        $this->fakePdf('');
        $this->partialMock(GeminiCvService::class, function ($mock) {
            $mock->shouldReceive('transcribirCv')->once()->andReturn('Ana Pérez. Experiencia en desarrollo de aplicaciones PHP y Laravel.');
        });
        $this->fakeGemini($this->cvData());
        $this->post(route('rrhh.upload'), ['applied_position' => 'informatica', 'cv' => UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF")])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $candidato = Candidato::firstOrFail();
        (new ProcesarCv($candidato->id))->handle(app(GeminiCvService::class));
        $this->assertSame('completed', $candidato->fresh()->cv_processing_status);
        Storage::disk('local')->assertExists($candidato->cv_file_path);
        Http::assertSentCount(1);
    }

    public function test_reintento_manual_requiere_permiso_y_no_duplica_trabajos(): void
    {
        $candidato = $this->candidato(['cv_processing_status' => 'failed']);
        $url = route('rrhh.candidatos.procesar', $candidato);
        $this->post($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        Queue::assertNothingPushed();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->post($url)->assertRedirect();
        $this->assertSame('pending', $candidato->fresh()->cv_processing_status);
        $this->post($url)->assertRedirect();
        Queue::assertPushed(ProcesarCv::class, 1);
    }

    public function test_ultimo_fallo_marca_extraccion_y_mantiene_cv_disponible(): void
    {
        Storage::fake('local');
        $candidato = $this->candidato(['cv_processing_status' => 'pending']);
        Storage::disk('local')->put($candidato->cv_file_path, '%PDF-1.4');
        $this->fakePdf();
        Http::fake(['*' => Http::response([], 503)]);
        $job = new ProcesarCv($candidato->id);
        $job->tries = 1;
        $job->handle(app(GeminiCvService::class));
        $this->assertSame('failed', $candidato->fresh()->cv_processing_status);
        $this->assertStringContainsString('503', $candidato->fresh()->cv_processing_error);
        Storage::disk('local')->assertExists($candidato->cv_file_path);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))->get(route('rrhh.index'))
            ->assertOk()->assertSee('Reintentar extracción');
    }

    public function test_un_503_se_recupera_con_un_reintento_breve_sin_repetir_la_validacion(): void
    {
        Sleep::fake();
        try {
            $data = $this->cvData(['technical_skills' => ['PHP'], 'soft_skills' => [], 'certifications' => []]);
            Http::fakeSequence()->push(['secret' => 'detalle privado'], 503)->push([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($data)]]]]],
            ]);
            $stages = [];
            $result = app(GeminiCvService::class)->procesarCv('CV de prueba.', function ($stage, $progress) use (&$stages) {
                $stages[] = [$stage, $progress];
            });
            $this->assertSame('Ana', $result['first_name']);
            $this->assertSame([['validating', 75]], $stages);
            Http::assertSentCount(2);
            $requests = Http::recorded()->map(fn ($pair) => $pair[0]->data());
            $this->assertSame($requests[0], $requests[1]);
            Sleep::assertSleptTimes(1);
        } finally {
            Sleep::fake(false);
        }
    }

    public function test_no_reintenta_en_linea_si_el_presupuesto_de_tiempo_es_insuficiente(): void
    {
        config(['services.gemini.timeout' => 1]);
        Http::fake(['*' => Http::response([], 503)]);
        try {
            app(GeminiCvService::class)->procesarCv('CV de prueba.');
            $this->fail('Debe devolverse el error controlado para el reintento de la cola.');
        } catch (CvProcessingException $error) {
            $this->assertSame('provider_http_503', $error->errorKey);
        }
        Http::assertSentCount(1);
    }

    public function test_un_error_de_acceso_no_genera_reintentos_rapidos(): void
    {
        Http::fake(['*' => Http::response(['secret' => 'detalle privado'], 403)]);
        try {
            app(GeminiCvService::class)->procesarCv('CV de prueba.');
            $this->fail('Debe devolverse el error de acceso.');
        } catch (CvProcessingException $error) {
            $this->assertSame('provider_http_403', $error->errorKey);
            $this->assertFalse($error->retryable);
        }
        Http::assertSentCount(1);
    }

    public function test_timeout_se_registra_sin_exponer_datos_del_proveedor(): void
    {
        Http::fake(fn () => throw new ConnectionException('Detalle privado de la petición.'));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gemini no respondió dentro del tiempo permitido.');
        app(GeminiCvService::class)->procesarCv('CV ficticio');
    }

    public function test_estados_requieren_permiso_y_solo_admiten_catalogo(): void
    {
        $candidato = $this->candidato();
        $url = route('rrhh.candidatos.update', $candidato);
        $this->patchJson($url, ['status' => 'entrevista'])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->patchJson($url, ['status' => 'entrevista'])->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->patchJson($url, ['status' => 'invalido'])->assertUnprocessable();
        $this->patchJson($url, ['status' => 'entrevista', 'first_name' => 'Inyectado'])
            ->assertOk()->assertExactJson(['success' => true]);
        $this->assertSame('entrevista', $candidato->fresh()->status);
        $this->assertSame('Ana', $candidato->fresh()->first_name);
    }

    public function test_rrhh_puede_eliminar_la_postulacion_y_su_cv(): void
    {
        Storage::fake('local');
        $candidato = $this->candidato();
        Storage::disk('local')->put($candidato->cv_file_path, '%PDF-1.4 test');

        $this->delete(route('rrhh.candidatos.destroy', $candidato))
            ->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->delete(route('rrhh.candidatos.destroy', $candidato))
            ->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->delete(route('rrhh.candidatos.destroy', $candidato))
            ->assertRedirect()
            ->assertSessionHas('status', 'La postulación y su CV fueron eliminados.');

        $this->assertDatabaseMissing('candidatos', ['id' => $candidato->id]);
        Storage::disk('local')->assertMissing($candidato->cv_file_path);
    }

    public function test_ficha_completa_es_privada_y_muestra_todas_las_habilidades_y_empleos(): void
    {
        $candidate = $this->candidato([
            'first_name' => '<script>alert("cv")</script>',
            'education_level' => 'Ing. Informático',
            'technical_skills' => ['PHP', 'SQL', 'Python', 'Docker', 'Kubernetes'],
            'soft_skills' => ['Empatía', 'Colaboración'],
            'certifications' => ['AWS', 'AZ-900', 'Certificación adicional'],
            'skills' => ['PHP', 'Habilidad antigua'],
            'driver_license' => false,
            'experience_months' => 60,
            'experience_source' => 'dates',
            'work_experience' => [
                ['role' => 'Analista', 'employer' => 'Empresa de prueba', 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => 'Analista en Empresa de prueba 2020-2025'],
            ],
            'cv_processing_status' => 'completed',
        ]);
        $url = route('rrhh.candidatos.details', $candidate);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get($url)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('<script>alert("cv")</script>')
            ->assertDontSee('<script>alert("cv")</script>', false)
            ->assertSee('Kubernetes')->assertSee('Certificación adicional')
            ->assertSee('Habilidad antigua')->assertSee('Habilidades sin clasificar')
            ->assertSee('Analista en Empresa de prueba 2020-2025')
            ->assertSee('5 años')->assertSee('No, según el CV')
            ->assertDontSee($candidate->cv_file_path);
        $this->get(route('rrhh.index'))->assertOk()->assertSee('Ver detalles')
            ->assertSee('candidate-details-'.$candidate->id)->assertSee('candidate-details-dialog');
        $this->get(route('rrhh.candidatos.details', 999999))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_ficha_distingue_datos_pendientes_y_muestra_el_error_de_extraccion(): void
    {
        $candidate = $this->candidato([
            'first_name' => null, 'last_name' => null, 'email' => null,
            'education_level' => null, 'years_of_experience' => null,
            'skills' => [], 'technical_skills' => null, 'soft_skills' => [], 'certifications' => null,
            'cv_processing_status' => 'failed', 'cv_processing_progress' => 40,
            'cv_processing_stage' => 'analyzing', 'cv_processing_attempt' => 3,
            'cv_processing_error' => 'El proveedor de IA respondió con HTTP 503.',
            'cv_processing_error_code' => 'provider_http_503',
        ]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->get(route('rrhh.candidatos.details', $candidate))->assertOk()
            ->assertSee('Sin nombre informado')->assertSee('No informada')
            ->assertSee('Pendiente de extracción o clasificación.')
            ->assertSee('No informadas en el CV.')
            ->assertSee('40%')->assertSee('Intento 3 de 3')
            ->assertSee('Error al consultar Gemini')->assertSee('HTTP 503.')
            ->assertSee('provider_http_503');
        Http::assertNothingSent();
    }

    public function test_cv_solo_puede_consultarlo_rrhh_y_debe_existir(): void
    {
        Storage::fake('local');
        $candidato = $this->candidato();
        Storage::disk('local')->put($candidato->cv_file_path, '%PDF-1.4 test');
        $url = route('rrhh.candidatos.show', $candidato);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))->get($url)
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        Storage::disk('local')->delete($candidato->cv_file_path);
        $this->get($url)->assertNotFound();
    }

    public function test_ia_admite_datos_ausentes(): void
    {
        $this->fakeGemini(array_fill_keys(array_keys($this->cvData()), null));
        $data = app(GeminiCvService::class)->procesarCv('Currículum sin datos de contacto.');
        $this->assertSame([], $data['skills']);
        $this->assertSame([], $data['certifications']);
    }

    public function test_ia_rechaza_respuestas_invalidas(): void
    {
        $this->fakeGemini($this->cvData(['technical_skills' => 'PHP, Laravel']));
        $this->expectException(\RuntimeException::class);
        app(GeminiCvService::class)->procesarCv('Texto');
    }

    public function test_procesamiento_calcula_y_persiste_experiencia_en_meses_y_evidencia(): void
    {
        Storage::fake('local');
        $text = 'Ana. Analista 2020-2025. Soporte enero 2025 a marzo 2025. Python, SQL. Empatía.';
        $jobs = [
            ['role' => 'Analista', 'employer' => null, 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => 'Analista 2020-2025'],
            ['role' => 'Soporte', 'employer' => null, 'start_date' => '2025-01', 'end_date' => '2025-03', 'is_current' => false, 'source' => 'Soporte enero 2025 a marzo 2025'],
        ];
        $this->fakePdf($text);
        $this->fakeGemini($this->cvData(['years_of_experience' => null, 'work_experience' => $jobs, 'declared_experience_months' => null]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);
        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));
        $candidate->refresh();
        $this->assertSame('completed', $candidate->cv_processing_status);
        $this->assertSame(63, $candidate->experience_months);
        $this->assertSame(5, $candidate->years_of_experience);
        $this->assertSame('dates', $candidate->experience_source);
        $this->assertSame($jobs, $candidate->work_experience);
        $this->assertSame('5 años y 3 meses', $candidate->experienciaTexto());
        $this->assertSame('5 años y 3 meses', (new CandidatosExport)->map($candidate)[4]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index', ['experience_min' => 5]))->assertOk()->assertSee('5 años y 3 meses');
        $this->get(route('rrhh.index', ['experience_max' => 5]))->assertOk()
            ->assertViewHas('candidatos', fn ($rows) => $rows->total() === 0);
        Http::assertSent(fn ($request) => isset($request['generationConfig']['responseSchema']['properties']['work_experience'])
            && str_contains($request['systemInstruction']['parts'][0]['text'], 'EXPERIENCIA LABORAL:'));
    }

    public function test_ia_no_acepta_evidencia_laboral_que_no_aparece_en_el_cv(): void
    {
        $this->fakeGemini($this->cvData(['work_experience' => [
            ['role' => 'Analista', 'employer' => null, 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => 'Un empleo inventado'],
        ]]));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No se pudo vincular un empleo con el texto del CV.');
        app(GeminiCvService::class)->procesarCv('CV sin ese empleo.');
    }

    public function test_correccion_guiada_guarda_solo_el_perfil_validado_y_conserva_el_cv(): void
    {
        Storage::fake('local');
        $source = 'Analista Empresa Ejemplo Ene-Mar 2026';
        $this->fakePdf($source, $source);
        $valid = $this->cvData(['years_of_experience' => null, 'technical_skills' => ['SQL'], 'soft_skills' => [], 'certifications' => [], 'work_experience' => [
            ['role' => 'Analista', 'employer' => 'Empresa Ejemplo', 'start_date' => '2026-01', 'end_date' => '2026-03', 'is_current' => false, 'source' => $source],
        ]]);
        $bad = $valid;
        $bad['work_experience'][0]['start_date'] = '2026-02';
        $response = fn ($data) => ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($data)]]]]]];
        Http::fakeSequence()->push($response($bad))->push($response($valid));
        $candidate = $this->candidato(['cv_processing_status' => 'pending', 'status' => 'entrevista']);
        Storage::disk('local')->put($candidate->cv_file_path, 'CV original conservado');

        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));

        $candidate->refresh();
        $this->assertSame('completed', $candidate->cv_processing_status);
        $this->assertSame(100, $candidate->cv_processing_progress);
        $this->assertSame(3, $candidate->experience_months);
        $this->assertSame('2026-01', $candidate->work_experience[0]['start_date']);
        $this->assertNull($candidate->cv_processing_error_code);
        $this->assertSame('entrevista', $candidate->status);
        Storage::disk('local')->assertExists($candidate->cv_file_path);
        Http::assertSentCount(2);
    }

    public function test_correccion_invalida_no_guarda_datos_parciales_ni_marca_completado(): void
    {
        Storage::fake('local');
        $source = 'Analista Empresa Ejemplo Ene-Mar 2026';
        $this->fakePdf($source, $source);
        $this->fakeGemini($this->cvData(['work_experience' => [
            ['role' => 'Analista', 'employer' => 'Empresa Ejemplo', 'start_date' => '2026-02', 'end_date' => '2026-03', 'is_current' => false, 'source' => $source],
        ]]));
        $candidate = $this->candidato(['first_name' => null, 'last_name' => null, 'email' => null, 'years_of_experience' => null, 'experience_months' => null, 'work_experience' => null, 'cv_processing_status' => 'pending']);
        Storage::disk('local')->put($candidate->cv_file_path, 'CV original conservado');
        $queuedJob = \Mockery::mock(Job::class);
        $queuedJob->shouldReceive('attempts')->andReturn(3);
        $job = new ProcesarCv($candidate->id);
        $job->setJob($queuedJob);

        $job->handle(app(GeminiCvService::class));

        $candidate->refresh();
        $this->assertSame('failed', $candidate->cv_processing_status);
        $this->assertSame(75, $candidate->cv_processing_progress);
        $this->assertSame('employment_evidence', $candidate->cv_processing_error_code);
        $this->assertNull($candidate->first_name);
        $this->assertNull($candidate->experience_months);
        $this->assertNull($candidate->work_experience);
        Storage::disk('local')->assertExists($candidate->cv_file_path);
        Http::assertSentCount(2);
    }

    public function test_empleos_con_meses_abreviados_y_ano_compartido_se_guardan_y_suman(): void
    {
        Storage::fake('local');
        $first = 'Analista Empresa Ejemplo Ene-Mar 2026';
        $second = 'Ayudante Empresa Técnica Sep-Nov 2025';
        $this->fakePdf("EXPERIENCIA LABORAL\n".$first."\n".$second);
        $this->fakeGemini($this->cvData(['years_of_experience' => null, 'work_experience' => [
            ['role' => 'Analista', 'employer' => 'Empresa Ejemplo', 'start_date' => '2026-01', 'end_date' => '2026-03', 'is_current' => false, 'source' => $first],
            ['role' => 'Ayudante', 'employer' => 'Empresa Técnica', 'start_date' => '2025-09', 'end_date' => '2025-11', 'is_current' => false, 'source' => $second],
        ]]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);

        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));

        $this->assertSame('completed', $candidate->fresh()->cv_processing_status);
        $this->assertSame(6, $candidate->fresh()->experience_months);
        $this->assertSame([$first, $second], array_column($candidate->fresh()->work_experience, 'source'));
    }

    public function test_pdf_con_fechas_en_otra_columna_guarda_perfil_y_no_duplica_empleos_actuales(): void
    {
        Storage::fake('local');
        CarbonImmutable::setTestNow('2026-11-13');
        $first = "PRÁCTICA PROFESIONAL ÁREA ELÉCTRICA          Oct 2026 – Actual\nINGENIERÍA ELÉCTRICA EJEMPLO";
        $second = "Encargado de Shopping          Abr 2016 – Actual\nCOMERCIO EJEMPLO";
        $this->fakePdf("EXPERIENCIA LABORAL\n".$first."\nIngeniero / Proyectista Eléctrico\n".$second."\nAnalista Comercial\nFORMACIÓN ACADÉMICA\n2019 – 2025");
        $this->fakeGemini($this->cvData(['years_of_experience' => null, 'work_experience' => [
            ['role' => 'Ingeniero / Proyectista Eléctrico', 'employer' => 'INGENIERÍA ELÉCTRICA EJEMPLO', 'start_date' => '2026-10', 'end_date' => null, 'is_current' => true, 'source' => 'PRÁCTICA PROFESIONAL ÁREA ELÉCTRICA INGENIERÍA ELÉCTRICA EJEMPLO Oct 2026 – Actual'],
            ['role' => 'Encargado de Shopping / Analista Comercial', 'employer' => 'COMERCIO EJEMPLO', 'start_date' => '2016-04', 'end_date' => null, 'is_current' => true, 'source' => 'Encargado de Shopping COMERCIO EJEMPLO Abr 2016 – Actual'],
        ]]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);

        try {
            (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));
            $candidate->refresh();
            $this->assertSame('completed', $candidate->cv_processing_status);
            $this->assertSame(100, $candidate->cv_processing_progress);
            $this->assertSame('Ana', $candidate->first_name);
            $this->assertSame(128, $candidate->experience_months);
            $this->assertSame(10, $candidate->years_of_experience);
            $this->assertSame([$first, $second], array_column($candidate->work_experience, 'source'));
            $this->assertNull($candidate->cv_processing_error);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_columnas_intercaladas_se_recuperan_con_una_sola_consulta_a_gemini(): void
    {
        Storage::fake('local');
        $first = "Ayudante de gasfiter\nInstalaciones Ejemplo\nfeb. 2021 – abr. 2021";
        $second = "Electromecánico\nEmpresa Técnica Ejemplo\njul. 2022 – dic. 2022";
        $practice = "Técnico en Electricidad\nIngeniería Ejemplo\n2019 – 2020";
        $layout = "Contacto de otra columna       Ayudante de gasfiter\n".str_repeat('Información de la columna izquierda ', 10)."Instalaciones Ejemplo\nDatos del perfil personal         feb. 2021 – abr. 2021\n".$second."\nPRÁCTICA PROFESIONAL\n".$practice;
        $ordered = "Información del perfil personal\nEXPERIENCIA LABORAL\n".$first."\n".$second."\nEDUCACIÓN\nIngeniería 2023 – Presente\nPRÁCTICA PROFESIONAL\n".$practice;
        $this->fakePdf($layout, $ordered);
        $this->fakeGemini($this->cvData(['years_of_experience' => null, 'work_experience' => [
            ['role' => 'Ayudante de gasfiter', 'employer' => 'Instalaciones Ejemplo', 'start_date' => '2021-02', 'end_date' => '2021-04', 'is_current' => false, 'source' => str_replace("\n", ' ', $first)],
            ['role' => 'Electromecánico', 'employer' => 'Empresa Técnica Ejemplo', 'start_date' => '2022-07', 'end_date' => '2022-12', 'is_current' => false, 'source' => str_replace("\n", ' ', $second)],
            ['role' => 'Técnico en Electricidad', 'employer' => 'Ingeniería Ejemplo', 'start_date' => '2019', 'end_date' => '2020', 'is_current' => false, 'source' => str_replace("\n", ' ', $practice)],
        ]]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending', 'status' => 'entrevista']);

        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));

        $candidate->refresh();
        $this->assertSame('completed', $candidate->cv_processing_status);
        $this->assertSame(100, $candidate->cv_processing_progress);
        $this->assertSame('Ana', $candidate->first_name);
        $this->assertSame('entrevista', $candidate->status);
        $this->assertSame(21, $candidate->experience_months);
        $this->assertSame('1 año y 9 meses', $candidate->experienciaTexto());
        $this->assertSame([$first, $second, $practice], array_column($candidate->work_experience, 'source'));
        $this->assertNull($candidate->cv_processing_error);
        Http::assertSentCount(1);
    }

    public function test_endpoint_de_progreso_requiere_permiso_y_no_expone_rutas_privadas(): void
    {
        $candidate = $this->candidato(['cv_processing_status' => 'processing', 'cv_processing_stage' => 'analyzing', 'cv_processing_progress' => 40, 'cv_processing_attempt' => 1]);
        $url = route('rrhh.progress', ['ids' => [$candidate->id]]);
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->getJson($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('candidates.'.$candidate->id.'.progress', 40)
            ->assertJsonPath('candidates.'.$candidate->id.'.label', 'Analizando el CV con Gemini')
            ->assertDontSee('cvs/test.pdf')->assertDontSee('test-key');
        $candidate->update(['first_name' => '<script>alert(1)</script>', 'cv_processing_status' => 'completed', 'cv_processing_progress' => 100]);
        $response = $this->getJson($url)->assertOk()->assertJsonPath('candidates.'.$candidate->id.'.progress', 100);
        $html = $response->json('candidates.'.$candidate->id.'.row_html');
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        foreach ([['ids' => range(1, 21)], ['ids' => ['sql']], ['ids' => [$candidate->id, $candidate->id]], ['ids' => []]] as $query) {
            $this->getJson(route('rrhh.progress', $query))->assertUnprocessable();
        }
    }

    public function test_correo_renderizado_no_muestra_directivas_blade_ni_aviso_de_ausencia_si_existe(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach (['postulante+prueba@example.com', null] as $email) {
            $candidate = $this->candidato(['email' => $email, 'cv_processing_status' => 'completed']);
            $response = $this->getJson(route('rrhh.progress', ['ids' => [$candidate->id]]))->assertOk();
            $html = $response->json('candidates.'.$candidate->id.'.row_html');
            $document = new \DOMDocument;
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $paragraph = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " hr-candidate-contact ")]/p[1]')->item(0);
            $this->assertNotNull($paragraph);
            $this->assertSame($email ?? 'Sin correo informado', trim($paragraph->textContent));
            $this->assertStringNotContainsString('@else', $html);
            $this->assertStringNotContainsString('@endif', $html);
        }
    }

    public function test_extrae_la_carrera_completa_aunque_gemini_devuelva_solo_el_nivel(): void
    {
        Storage::fake('local');
        $this->fakePdf("EDUCACIÓN                           Desarrollo de aplicaciones\nIngenieria en Informatica (Titulado)    Gestión de bases de datos\nUniversidad Ejemplo                    Soporte técnico\nAnalista Programador (Titulado)        Atención a usuarios\n2020-2022");
        $this->fakeGemini($this->cvData(['education_level' => 'Ingeniería', 'work_experience' => []]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);
        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));
        $candidate->refresh();
        $this->assertSame('completed', $candidate->cv_processing_status);
        $this->assertSame(100, $candidate->cv_processing_progress);
        $this->assertSame('Ingeniería en Informática (Titulado)', $candidate->education_level);
        $this->assertSame('Ingeniería en Informática (Titulado)', (new CandidatosExport)->map($candidate)[8]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index', ['education' => 'Ingeniero en Informática']))->assertOk()
            ->assertViewHas('candidatos', fn ($items) => $items->pluck('id')->all() === [$candidate->id])
            ->assertSee('Ingeniería en Informática (Titulado)');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['systemInstruction']['parts'][0]['text'], 'FORMACIÓN ACADÉMICA Y CARRERA:'));
    }

    public function test_permite_actualizar_formacion_generica_sin_duplicar_el_procesamiento(): void
    {
        $candidate = $this->candidato(['education_level' => 'Técnico de Nivel Superior', 'technical_skills' => [], 'soft_skills' => [], 'certifications' => [], 'work_experience' => [], 'cv_processing_status' => 'completed']);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index'))->assertOk()->assertSee('Actualizar formación');
        $this->post(route('rrhh.candidatos.procesar', $candidate))->assertRedirect();
        $this->post(route('rrhh.candidatos.procesar', $candidate))->assertRedirect();
        $this->assertSame('pending', $candidate->fresh()->cv_processing_status);
        Queue::assertPushed(ProcesarCv::class, 1);
    }

    public function test_titulos_normalizados_se_muestran_y_buscan_sin_modificar_los_originales(): void
    {
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $originals = ['Ing. informático', 'Ingeniero Informático', 'ingenieria en informatica', 'Ing informático (Estudiante)'];
        $candidates = collect($originals)->map(fn ($education) => $this->candidato(['education_level' => $education]));
        $this->candidato(['education_level' => 'Ingeniería Civil en Informática']);
        $this->candidato(['education_level' => 'Técnico en Informática']);
        foreach (['Ingeniería en Informática', 'ing informatico', 'ING. INFORMÁTICO'] as $term) {
            $response = $this->get(route('rrhh.index', ['education' => $term]))->assertOk();
            $this->assertEqualsCanonicalizing($candidates->pluck('id')->all(), $response->viewData('candidatos')->pluck('id')->all());
            $this->assertEqualsCanonicalizing($candidates->pluck('id')->all(), (new CandidatosExport(null, ['education' => $term]))->query()->pluck('id')->all());
        }
        foreach ($candidates as $index => $candidate) {
            $expected = 'Ingeniería en Informática'.($index === 3 ? ' (Estudiante)' : '');
            $this->assertSame($expected, $candidate->formacionNormalizada());
            $this->assertSame($expected, (new CandidatosExport)->map($candidate)[8]);
            $this->assertSame($originals[$index], $candidate->fresh()->education_level);
        }
        $role = 'ING. INFORMÁTICO';
        $source = 'Ing. informático Empresa Ejemplo 2020-2025';
        $job = ['role' => $role, 'employer' => 'Empresa Ejemplo', 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => $source];
        $employee = $this->candidato(['education_level' => 'Universitaria', 'work_experience' => [$job], 'cv_processing_status' => 'completed']);
        $response = $this->get(route('rrhh.index', ['search' => 'Ingeniero en Informática']))->assertOk()
            ->assertSee('Ingeniero en Informática')->assertSee('Ingeniería en Informática (Estudiante)');
        $expectedIds = [...$candidates->pluck('id')->all(), $employee->id];
        $this->assertEqualsCanonicalizing($expectedIds, $response->viewData('candidatos')->pluck('id')->all());
        $this->assertEqualsCanonicalizing($expectedIds, (new CandidatosExport('Ingeniero en Informática'))->query()->pluck('id')->all());
        $this->assertSame([$job], $employee->fresh()->work_experience);
        $response = $this->getJson(route('rrhh.progress', ['ids' => [$employee->id]]))->assertOk();
        $html = $response->json('candidates.'.$employee->id.'.row_html');
        $this->assertStringContainsString('Ingeniero en Informática', $html);
        $this->assertStringContainsString($source, $html);
    }

    public function test_error_de_validacion_conserva_75_por_ciento_y_explica_la_causa(): void
    {
        Storage::fake('local');
        $this->fakePdf('CV sin la experiencia que inventó la IA.', 'CV sin la experiencia que inventó la IA.');
        $this->fakeGemini($this->cvData(['work_experience' => [
            ['role' => 'Analista', 'employer' => null, 'start_date' => '2020', 'end_date' => '2025', 'is_current' => false, 'source' => 'Cita laboral que no aparece'],
        ]]));
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);
        $job = new ProcesarCv($candidate->id);
        $job->tries = 1;
        $job->handle(app(GeminiCvService::class));
        $candidate->refresh();
        $this->assertSame('failed', $candidate->cv_processing_status);
        $this->assertSame(75, $candidate->cv_processing_progress);
        $this->assertSame('validating', $candidate->cv_processing_stage);
        $this->assertSame('employment_evidence', $candidate->cv_processing_error_code);
        $this->assertStringContainsString('no coincide', $candidate->cv_processing_error_hint);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $response = $this->getJson(route('rrhh.progress', ['ids' => [$candidate->id]]))->assertOk()
            ->assertJsonPath('candidates.'.$candidate->id.'.error_title', 'Error al validar los datos');
        $this->assertStringContainsString('Reintentar extracción', $response->json('candidates.'.$candidate->id.'.row_html'));
        $this->post(route('rrhh.candidatos.procesar', $candidate))->assertRedirect();
        $candidate->refresh();
        $this->assertSame(5, $candidate->cv_processing_progress);
        $this->assertSame(0, $candidate->cv_processing_attempt);
        $this->assertNull($candidate->cv_processing_error_code);
        $this->assertNull($candidate->cv_processing_error_hint);
    }

    public function test_proveedor_temporalmente_caido_conserva_avance_y_programa_reintento(): void
    {
        Storage::fake('local');
        $this->fakePdf();
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);
        Http::fake(function () use ($candidate) {
            $this->assertSame(40, $candidate->fresh()->cv_processing_progress);
            $this->assertSame('analyzing', $candidate->fresh()->cv_processing_stage);

            return Http::response(['secret' => 'respuesta privada del proveedor'], 503);
        });
        try {
            (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));
            $this->fail('Debe programarse el reintento.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('503', $exception->getMessage());
        }
        $candidate->refresh();
        $this->assertSame(40, $candidate->cv_processing_progress);
        $this->assertSame('pending', $candidate->cv_processing_status);
        $this->assertSame('provider_http_503', $candidate->cv_processing_error_code);
        $this->assertStringNotContainsString('respuesta privada', $candidate->cv_processing_error);
        $this->assertSame('Reintento automático programado', $candidate->processingSnapshot()['label']);
    }

    public function test_pdf_ilegible_informa_error_en_reconocimiento_y_no_alcanza_100(): void
    {
        Storage::fake('local');
        $this->fakePdf('');
        $this->partialMock(GeminiCvService::class, function ($mock) {
            $mock->shouldReceive('transcribirCv')->once()->andThrow(new CvProcessingException('No se encontró suficiente texto legible en el CV.', 'ocr_unreadable', 'Sube una foto nítida.'));
        });
        $candidate = $this->candidato(['cv_processing_status' => 'pending']);
        (new ProcesarCv($candidate->id))->handle(app(GeminiCvService::class));
        $candidate->refresh();
        $this->assertSame(25, $candidate->cv_processing_progress);
        $this->assertSame('ocr_unreadable', $candidate->cv_processing_error_code);
        $this->assertSame('Error al reconocer el texto del CV', $candidate->processingSnapshot()['error_title']);
        Http::assertNothingSent();
    }

    public function test_cv_clasificado_anterior_puede_recalcular_experiencia(): void
    {
        $candidate = $this->candidato(['cv_processing_status' => 'completed', 'technical_skills' => [], 'soft_skills' => [], 'certifications' => []]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        $this->get(route('rrhh.index'))->assertOk()->assertSee('Recalcular experiencia');
        $this->post(route('rrhh.candidatos.procesar', $candidate))->assertRedirect();
        Queue::assertPushed(ProcesarCv::class, 1);
        $this->assertSame('pending', $candidate->fresh()->cv_processing_status);
    }

    public function test_ia_separa_habilidades_y_certificaciones_y_elimina_duplicados(): void
    {
        $this->fakeGemini($this->cvData([
            'technical_skills' => ['PHP', ' PHP ', 'SQL'],
            'soft_skills' => ['Comunicación', 'Trabajo en equipo'],
            'certifications' => ['Certificado de prueba - Institución de prueba'],
        ]));
        $data = app(GeminiCvService::class)->procesarCv('CV ficticio con habilidades y una certificación explícita.');
        $this->assertSame(['PHP', 'SQL'], $data['technical_skills']);
        $this->assertSame(['Comunicación', 'Trabajo en equipo'], $data['soft_skills']);
        $this->assertSame(['Certificado de prueba - Institución de prueba'], $data['certifications']);
        $this->assertSame(['PHP', 'SQL', 'Comunicación', 'Trabajo en equipo'], $data['skills']);
    }

    public function test_busqueda_y_excel_incluyen_categorias_y_certificaciones_sin_inventar_ausencias(): void
    {
        $candidato = $this->candidato([
            'skills' => [], 'technical_skills' => ['Docker'],
            'soft_skills' => ['Liderazgo'], 'certifications' => ['AZ-900'],
        ]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));
        foreach (['dock', 'lider', 'az-900'] as $term) {
            $this->get(route('rrhh.index', ['search' => $term]))->assertOk()
                ->assertViewHas('candidatos', fn ($items) => $items->total() === 1 && $items->first()->is($candidato));
        }
        $row = (new CandidatosExport)->map($this->candidato([
            'technical_skills' => [], 'soft_skills' => [], 'certifications' => [],
        ]));
        $this->assertSame(['No informadas', 'No informadas', 'No informadas'], array_slice($row, 5, 3));
    }

    public function test_busqueda_encuentra_habilidades_sin_importar_mayusculas_y_con_tildes(): void
    {
        $candidato = $this->candidato([
            'skills' => [], 'technical_skills' => ['Python', 'Power BI'],
            'soft_skills' => ['Empatía', 'Colaboración'], 'certifications' => [],
        ]);
        $this->candidato(['skills' => [], 'technical_skills' => ['Java'], 'soft_skills' => null]);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]));

        foreach (['pYtHoN', 'power bi', 'EMPATÍA', 'colaboración', 'colabora'] as $term) {
            $this->get(route('rrhh.index', ['search' => $term]))->assertOk()
                ->assertViewHas('candidatos', fn ($items) => $items->total() === 1 && $items->first()->is($candidato));
            $this->assertSame([$candidato->id], (new CandidatosExport($term))->query()->pluck('id')->all());
        }
    }

    public function test_candidato_antiguo_puede_reclasificarse_sin_cambiar_estado_de_seleccion(): void
    {
        $candidato = $this->candidato(['status' => 'entrevista', 'cv_processing_status' => 'completed']);
        $this->actingAs(User::factory()->create(['can_manage_hr' => true]))
            ->post(route('rrhh.candidatos.procesar', $candidato))->assertRedirect();
        $this->assertSame('pending', $candidato->fresh()->cv_processing_status);
        $this->assertSame('entrevista', $candidato->fresh()->status);
        Queue::assertPushed(ProcesarCv::class, 1);
    }

    public function test_ia_rechaza_json_truncado(): void
    {
        Http::fake(['*' => Http::response(['candidates' => [['finishReason' => 'MAX_TOKENS', 'content' => ['parts' => [['text' => '{']]]]]])]);
        $this->expectException(\RuntimeException::class);
        app(GeminiCvService::class)->procesarCv('Texto');
    }

    public function test_superadmin_puede_asignar_y_revocar_permiso_rrhh(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['is_super_admin' => true]));
        $this->post(route('usuarios.store'), [
            'name' => 'Gestora RRHH', 'email' => 'rrhh@example.com', 'password' => 'password123', 'can_manage_hr' => 1,
        ])->assertSessionHasNoErrors();
        $usuario = User::where('email', 'rrhh@example.com')->firstOrFail();
        $this->assertTrue($usuario->puedeGestionarRRHH());
        $this->put(route('usuarios.update', $usuario), ['name' => $usuario->name, 'email' => $usuario->email])
            ->assertSessionHasNoErrors();
        $this->assertFalse($usuario->fresh()->puedeGestionarRRHH());
    }
}
