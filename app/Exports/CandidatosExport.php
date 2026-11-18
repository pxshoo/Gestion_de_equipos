<?php

namespace App\Exports;

use App\Models\Candidato;
use App\Models\CargoPostulacion;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class CandidatosExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithColumnWidths, WithCustomStartCell, WithCustomValueBinder, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithTitle
{
    private const HEADING_ROW = 9;

    private const PROCESSING_LABELS = ['completed' => 'Listo para revisión', 'pending' => 'En espera', 'processing' => 'En proceso', 'failed' => 'Requiere atención'];

    public function __construct(private ?string $search = null, private array $filters = []) {}

    public function query(): Builder
    {
        // Comparte el filtro del listado, sin aplicar paginación.
        return Candidato::query()->with('cargo')->filtrar(array_merge($this->filters, $this->search !== null ? ['search' => $this->search] : []))->latest()->orderByDesc('id');
    }

    public function headings(): array
    {
        return ['Nombre', 'Apellidos', 'Correo', 'Teléfono', 'Experiencia', 'Habilidades técnicas', 'Habilidades blandas', 'Certificaciones', 'Educación', 'Estado', 'Fecha de postulación', 'Procesamiento del CV', 'Cargo de postulación'];
    }

    public function map($candidato): array
    {
        return [
            $candidato->first_name,
            $candidato->last_name,
            $candidato->email,
            $candidato->phone,
            $candidato->experience_months !== null ? $candidato->experienciaTexto() : $candidato->years_of_experience,
            $candidato->technical_skills === null ? 'Pendiente de clasificación' : (implode("\n", $candidato->technical_skills) ?: 'No informadas'),
            $candidato->soft_skills === null ? 'Pendiente de clasificación' : (implode("\n", $candidato->soft_skills) ?: 'No informadas'),
            $candidato->certifications === null ? 'Pendiente de extracción' : (implode("\n", $candidato->certifications) ?: 'No informadas'),
            $candidato->formacionNormalizada(),
            Candidato::ESTADOS[$candidato->status] ?? $candidato->status,
            $candidato->created_at ? Date::dateTimeToExcel($candidato->created_at) : null,
            self::PROCESSING_LABELS[$candidato->cv_processing_status] ?? 'Sin información',
            $candidato->cargoPostulacion(),
        ];
    }

    public function title(): string
    {
        return 'Postulantes';
    }

    public function startCell(): string
    {
        return 'A'.self::HEADING_ROW;
    }

    public function columnWidths(): array
    {
        // Anchos limitados: las listas largas se ajustan dentro de la celda.
        return ['A' => 18, 'B' => 22, 'C' => 30, 'D' => 18, 'E' => 20, 'F' => 30, 'G' => 26, 'H' => 30, 'I' => 30, 'J' => 16, 'K' => 22, 'L' => 22, 'M' => 30];
    }

    public function columnFormats(): array
    {
        return ['K' => 'dd/mm/yyyy hh:mm'];
    }

    public function drawings(): array
    {
        $path = public_path('images/rrhh/grupo-avanze-isotipo.png');
        if (! is_file($path)) {
            return [];
        }

        $logo = new Drawing;
        $logo->setName(config('rrhh.brand_name', 'Escanor'));
        $logo->setDescription('Isotipo de '.config('rrhh.brand_name', 'Escanor'));
        $logo->setPath($path);
        $logo->setHeight(64);
        $logo->setCoordinates('A1');
        $logo->setOffsetX(16);
        $logo->setOffsetY(10);

        return [$logo];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => [$this, 'formatSheet']];
    }

    public function formatSheet(AfterSheet $event): void
    {
        $sheet = $event->sheet->getDelegate();
        $lastRow = $sheet->getHighestRow();
        $firstDataRow = self::HEADING_ROW + 1;
        $count = max(0, $lastRow - self::HEADING_ROW);
        $ready = 0;
        $attention = 0;
        $waiting = 0;
        $statusCounts = array_fill_keys(array_values(Candidato::ESTADOS), 0);
        $sheet->getParent()->getDefaultStyle()->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 11, 'color' => ['rgb' => '15294C']],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
        ]);
        $sheet->setShowGridlines(false);
        $sheet->getSheetView()->setZoomScale(85);
        $sheet->getTabColor()->setRGB('06488F');

        foreach (['A1:A3', 'B1:D2', 'B3:D3', 'E1:H1', 'E2:H3', 'I1:M2', 'I3:M3', 'A4:M4', 'A5:M5', 'A6:C6', 'D6:F6', 'G6:I6', 'J6:M6', 'A8:D8', 'J8:L8'] as $range) {
            $sheet->mergeCells($range);
        }
        $sheet->setCellValue('B1', config('rrhh.brand_name', 'Escanor').' | Recursos Humanos');
        $sheet->setCellValue('B3', 'Reporte de candidatos');
        $sheet->setCellValue('E1', 'FILTROS APLICADOS');
        $sheet->setCellValue('E2', $this->filterSummary());
        $sheet->setCellValue('I1', $count.' '.($count === 1 ? 'postulación' : 'postulaciones'));
        $sheet->setCellValue('I3', 'Generado el '.now()->format('d/m/Y H:i').' · '.config('app.timezone'));
        $sheet->setCellValue('A5', 'Uso interno y confidencial. Todos los resultados filtrados; datos extraídos y certificaciones declaradas sujetos a revisión humana.');
        $sheet->getStyle('A1:A3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFFF');
        $sheet->getStyle('B1:D3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '06488F']],
            'font' => ['color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getStyle('B1:D2')->getFont()->setSize(21)->setBold(true);
        $sheet->getStyle('B3:D3')->getFont()->setSize(10);
        $sheet->getStyle('E1:H3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF8E6']],
            'font' => ['size' => 10],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getStyle('E1:H1')->getFont()->setBold(true)->getColor()->setRGB('795400');
        $sheet->getStyle('I1:M3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'font' => ['size' => 10],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getStyle('I1:M2')->getFont()->setSize(21)->setBold(true);
        $sheet->getStyle('A5:M5')->getFont()->setSize(10)->getColor()->setRGB('64748B');
        $sheet->getStyle('A4:M4')->applyFromArray([
            'font' => ['size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        foreach ([1 => 24, 2 => 26, 3 => 24, 4 => 44, 5 => 24, 6 => 36, 7 => 12, 8 => 28, 9 => 36] as $row => $height) {
            $sheet->getRowDimension($row)->setRowHeight($height);
        }
        // Los filtros extensos pueden crecer sin cortar su contenido.
        $filterLines = array_sum(array_map(fn ($line) => max(1, (int) ceil(mb_strwidth($line) / 90)), preg_split('/\R/u', $this->filterSummary())));
        $sheet->getRowDimension(2)->setRowHeight(max(26, $filterLines * 13 + 8 - 24));

        foreach (['A8:D8' => ['CANDIDATO Y CONTACTO', '06488F'], 'E8' => ['EXPERIENCIA', '06488F'], 'F8' => ['HABILIDADES TÉCNICAS', '6B408E'], 'G8' => ['HABILIDADES BLANDAS', '06488F'], 'H8' => ['CERTIFICACIONES', '795400'], 'I8' => ['FORMACIÓN', '06488F'], 'J8:L8' => ['SEGUIMIENTO', '06488F'], 'M8' => ['POSTULACIÓN', '06488F']] as $range => [$label, $color]) {
            $sheet->setCellValue(explode(':', $range)[0], $label);
            $sheet->getStyle($range)->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            ]);
        }
        $sheet->getStyle('A9:M9')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F0FC']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        foreach (['F9' => ['EEE7F6', '613681'], 'G9' => ['E8F0FC', '06488F'], 'H9' => ['FFF2C7', '795400']] as $cell => [$background, $text]) {
            $this->tintCell($sheet->getStyle($cell), $background, $text);
        }

        $statusColors = ['Nuevo' => ['E8F0FC', '06488F'], 'Entrevista' => ['EEE7F6', '613681'], 'Contratado' => ['FFF2C7', '795400'], 'Rechazado' => ['FFF0F1', '8D202D']];
        $processingColors = ['Listo para revisión' => ['E8F0FC', '06488F'], 'En espera' => ['FFF2C7', '795400'], 'En proceso' => ['EEE7F6', '613681'], 'Requiere atención' => ['FFF0F1', '8D202D']];
        for ($row = $firstDataRow; $row <= $lastRow; $row++) {
            $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $row % 2 === 0 ? 'FFFFFF' : 'F8FAFC']],
                'alignment' => ['indent' => 1, 'vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            ]);
            $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
            $sheet->getStyle("C{$row}:D{$row}")->getFont()->getColor()->setRGB('475569');
            $maxLines = 1;
            foreach ($this->columnWidths() as $column => $width) {
                $value = (string) $sheet->getCell($column.$row)->getValue();
                $lines = array_sum(array_map(fn ($line) => max(1, (int) ceil(mb_strwidth($line) / ($width - 4))), explode("\n", $value)));
                $maxLines = max($maxLines, $lines);
            }
            $sheet->getRowDimension($row)->setRowHeight(min(409, max(42, $maxLines * 15 + 16)));
            foreach (['J' => $statusColors, 'L' => $processingColors] as $column => $colors) {
                $value = $sheet->getCell($column.$row)->getValue();
                if (isset($colors[$value])) {
                    $this->tintCell($sheet->getStyle($column.$row), ...$colors[$value]);
                    $sheet->getStyle($column.$row)->getFont()->setBold(true);
                }
            }
            $processing = $sheet->getCell('L'.$row)->getValue();
            $status = $sheet->getCell('J'.$row)->getValue();
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }
            $ready += (int) ($processing === 'Listo para revisión');
            $attention += (int) ($processing === 'Requiere atención');
            $waiting += (int) in_array($processing, ['En espera', 'En proceso'], true);
        }
        $unknown = $count - $ready - $attention - $waiting;
        $sheet->setCellValue('A4', 'CV: '.$ready.' listos · '.$waiting.' en espera o proceso · '.$attention.' con error'.($unknown ? ' · '.$unknown.' sin información' : ''));
        foreach (['A6:C6' => 'Nuevo', 'D6:F6' => 'Entrevista', 'G6:I6' => 'Contratado', 'J6:M6' => 'Rechazado'] as $range => $status) {
            [$background, $text] = $statusColors[$status];
            $sheet->setCellValue(explode(':', $range)[0], $status.' · '.$statusCounts[$status]);
            $this->tintCell($sheet->getStyle($range), $background, $text);
            $sheet->getStyle($range)->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
        }
        if ($count === 0) {
            $sheet->mergeCells("A{$firstDataRow}:M{$firstDataRow}")->setCellValue('A'.$firstDataRow, 'No se encontraron postulaciones con los filtros seleccionados.');
            $sheet->getRowDimension($firstDataRow)->setRowHeight(40);
        }
        $sheet->setAutoFilter('A'.self::HEADING_ROW.':M'.max(self::HEADING_ROW, $lastRow));
        $sheet->setSelectedCell('A1');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A3)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(8, self::HEADING_ROW)->setPrintArea('A1:M'.max($firstDataRow, $lastRow));
        $sheet->getHeaderFooter()->setOddFooter('&L'.config('rrhh.brand_name', 'Escanor').' · RRHH · Confidencial&R&P / &N');
    }

    private function tintCell(Style $style, string $background, string $text): void
    {
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($background);
        $style->getFont()->getColor()->setRGB($text);
    }

    private function filterSummary(): string
    {
        $labels = ['search' => 'Búsqueda', 'technical' => 'Técnicas', 'soft' => 'Blandas', 'certification' => 'Certificación', 'education' => 'Formación', 'experience_min' => 'Años mínimos', 'experience_max' => 'Años máximos', 'certifications_state' => 'Certificaciones', 'status' => 'Estado', 'processing' => 'Extracción', 'date_from' => 'Desde', 'date_to' => 'Hasta'];
        $values = ['status' => Candidato::ESTADOS, 'processing' => self::PROCESSING_LABELS, 'certifications_state' => ['yes' => 'Con certificaciones', 'no' => 'Sin certificaciones informadas', 'unknown' => 'Pendiente de extracción']];
        $labels['applied_position'] = 'Cargo';
        $values['applied_position'] = CargoPostulacion::opciones() + ['sin_cargo' => 'Sin cargo indicado'];
        $parts = [];
        foreach (array_merge($this->filters, $this->search !== null ? ['search' => $this->search] : []) as $key => $value) {
            if (isset($labels[$key]) && $value !== null && $value !== '') {
                $parts[] = $labels[$key].': '.($values[$key][$value] ?? $value);
            }
        }

        return $parts ? 'Filtros aplicados · '.implode('  |  ', $parts) : 'Alcance · Todas las postulaciones, sin filtros';
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            // Conserva teléfonos y trata los datos del CV como texto, no como fórmulas.
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
