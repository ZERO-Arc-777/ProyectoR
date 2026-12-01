<?php

namespace App\Http\Controllers\Docente;

use App\Models\Alumno;
use App\Models\AsignacionAcademica;
use App\Models\Calificacion;
use App\Models\Configuracion;
use App\Models\Docente;
use App\Models\HistorialGrupo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MateriaDController
{
    private const HOJA_DATOS = 'Calificaciones';
    private const HOJA_META = '_SGAE_META';

    public function index(Request $request)
    {
        $docente = Docente::where('id_usuario', Auth::id())->firstOrFail();
        $periodoActual = Configuracion::where('clave', 'periodo_actual')->value('valor') ?? 'No definido';
        $periodoEstado = $this->obtenerEstadoPeriodo($periodoActual);

        $periodosDisponibles = $this->obtenerPeriodosDocente($docente->id_docente, $periodoActual);
        $periodoSolicitado = trim((string) $request->query('periodo', $periodoActual));

        $periodoSeleccionado = in_array($periodoSolicitado, $periodosDisponibles, true)
            ? $periodoSolicitado
            : $periodoActual;

        $esPeriodoActual = ($periodoSeleccionado === $periodoActual);
        $esEditable = $esPeriodoActual && $periodoEstado === 'ABIERTO';

        $asignaciones = AsignacionAcademica::with('materia')
            ->where('id_docente', $docente->id_docente)
            ->where('periodo', $periodoSeleccionado)
            ->get();

        return view('docente.materias', compact(
            'asignaciones',
            'periodoActual',
            'periodoEstado',
            'periodosDisponibles',
            'periodoSeleccionado',
            'esPeriodoActual',
            'esEditable'
        ));
    }

    public function calificar($id_asignacion)
    {
        $docente = Docente::where('id_usuario', Auth::id())->firstOrFail();
        $periodoActual = Configuracion::where('clave', 'periodo_actual')->value('valor') ?? 'No definido';
        $periodoEstado = $this->obtenerEstadoPeriodo($periodoActual);

        // Permite abrir cualquier asignación propia (vigente o histórica).
        $asignacion = AsignacionAcademica::with('materia')
            ->where('id_asignacion', $id_asignacion)
            ->where('id_docente', $docente->id_docente)
            ->firstOrFail();

        $esPeriodoActual = ($asignacion->periodo === $periodoActual);
        $esSoloLectura = (!$esPeriodoActual || $periodoEstado !== 'ABIERTO');

        if (!$esSoloLectura) {
            $alumnos = Alumno::where('estado', 'ACTIVO')
                ->where('semestre', $asignacion->materia->semestre)
                ->where('grupo', $asignacion->grupo)
                ->orderBy('apellido_paterno')
                ->orderBy('apellido_materno')
                ->orderBy('nombres')
                ->get();

            $calificacionesPrevias = Calificacion::where('id_materia', $asignacion->id_materia)
                ->where('periodo', $periodoActual)
                ->whereIn('id_alumno', $alumnos->pluck('id_alumno'))
                ->get()
                ->keyBy('id_alumno');
        } else {
            // Reconstrucción fiel del ciclo histórico o cerrado.
            $idsHistorial = HistorialGrupo::where('periodo', $asignacion->periodo)
                ->where('semestre', $asignacion->materia->semestre)
                ->where('grupo', $asignacion->grupo)
                ->pluck('id_alumno');

            $calificacionesPrevias = Calificacion::where(function ($q) use ($asignacion, $idsHistorial) {
                $q->where('id_asignacion', $asignacion->id_asignacion);

                if ($idsHistorial->isNotEmpty()) {
                    $q->orWhere(function ($legacy) use ($asignacion, $idsHistorial) {
                        $legacy->whereNull('id_asignacion')
                            ->where('id_materia', $asignacion->id_materia)
                            ->where('periodo', $asignacion->periodo)
                            ->whereIn('id_alumno', $idsHistorial);
                    });
                }
            })
                ->get()
                ->keyBy('id_alumno');

            $idsAlumnos = $idsHistorial
                ->merge($calificacionesPrevias->keys())
                ->unique()
                ->values();

            $alumnos = Alumno::whereIn('id_alumno', $idsAlumnos)
                ->orderBy('apellido_paterno')
                ->orderBy('apellido_materno')
                ->orderBy('nombres')
                ->get();
        }

        return view(
            'docente.calificar',
            compact(
                'asignacion',
                'alumnos',
                'periodoActual',
                'periodoEstado',
                'esPeriodoActual',
                'esSoloLectura',
                'calificacionesPrevias'
            )
        );
    }

    public function descargarPlantillaExcel($id_asignacion)
    {
        $docente = Docente::where('id_usuario', Auth::id())->firstOrFail();
        $periodoActual = Configuracion::where('clave', 'periodo_actual')->value('valor') ?? 'No definido';
        $periodoEstado = $this->obtenerEstadoPeriodo($periodoActual);

        if ($periodoEstado !== 'ABIERTO') {
            return redirect()
                ->route('docente.materias.calificar', $id_asignacion)
                ->withErrors(['periodo' => 'El periodo escolar está cerrado. No se puede descargar plantilla editable.']);
        }

        $asignacion = AsignacionAcademica::with('materia')
            ->where('id_asignacion', $id_asignacion)
            ->where('id_docente', $docente->id_docente)
            ->where('periodo', $periodoActual)
            ->firstOrFail();

        $alumnos = Alumno::where('estado', 'ACTIVO')
            ->where('semestre', $asignacion->materia->semestre)
            ->where('grupo', $asignacion->grupo)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombres')
            ->get();

        if ($alumnos->isEmpty()) {
            return redirect()
                ->route('docente.materias.calificar', $id_asignacion)
                ->withErrors(['excel' => 'No hay alumnos activos en este grupo para generar la plantilla.']);
        }

        $calificacionesPrevias = Calificacion::where('id_materia', $asignacion->id_materia)
            ->where('periodo', $periodoActual)
            ->whereIn('id_alumno', $alumnos->pluck('id_alumno'))
            ->get()
            ->keyBy('id_alumno');

        $spreadsheet = new Spreadsheet();
        $hoja = $spreadsheet->getActiveSheet();
        $hoja->setTitle(self::HOJA_DATOS);

        $nombreDocente = trim(implode(' ', array_filter([
            $docente->nombres,
            $docente->apellido_paterno,
            $docente->apellido_materno,
        ])));

        $areaEtiqueta = $asignacion->materia->etiqueta_area ?? '';
        $detalleGrupo = "{$asignacion->materia->semestre}° {$asignacion->grupo}"
            . ($areaEtiqueta !== '' ? " ({$areaEtiqueta})" : '');

        // ENCABEZADO INSTITUCIONAL
        $hoja->mergeCells('A1:G1');
        $hoja->setCellValue('A1', 'ESCUELA PREPARATORIA NÚMERO 5 DEL ESTADO — PLANTILLA DE CALIFICACIONES');
        $hoja->getStyle('A1:G1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '212529']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension(1)->setRowHeight(28);

        $hoja->mergeCells('A2:G2');
        $hoja->setCellValue(
            'A2',
            "Materia: {$asignacion->materia->nombre}  |  Grupo: {$detalleGrupo}  |  Periodo: {$asignacion->periodo}"
        );
        $hoja->getStyle('A2:G2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '212529']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF3CD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getRowDimension(2)->setRowHeight(22);

        $hoja->mergeCells('A3:G3');
        $hoja->setCellValue(
            'A3',
            "Docente: {$nombreDocente}  |  Solo enteros del 5 al 10 (sin decimales). Las celdas vacías conservan la calificación previa. El promedio se calcula en SGAE."
        );
        $hoja->getStyle('A3:G3')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '495057']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8F9FA']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $hoja->getRowDimension(3)->setRowHeight(24);
        $hoja->getRowDimension(4)->setRowHeight(8);

        // ENCABEZADOS DE LA TABLA (FILA 5)
        $encabezados = [
            'A5' => 'N°',
            'B5' => 'MATRÍCULA',
            'C5' => 'NOMBRE COMPLETO',
            'D5' => 'PARCIAL 1',
            'E5' => 'PARCIAL 2',
            'F5' => 'PARCIAL 3',
            'G5' => 'EVAL. FINAL',
        ];

        foreach ($encabezados as $celda => $texto) {
            $hoja->setCellValue($celda, $texto);
        }

        $hoja->getStyle('A5:G5')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FD7E14']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DEE2E6']]],
        ]);
        $hoja->getRowDimension(5)->setRowHeight(24);

        // LLENADO DE ALUMNOS (DESDE FILA 6)
        $filaActual = 6;
        foreach ($alumnos as $indice => $alumno) {
            $registro = $calificacionesPrevias->get($alumno->id_alumno);
            $nombreAlumno = trim(implode(' ', array_filter([
                $alumno->apellido_paterno,
                $alumno->apellido_materno,
                $alumno->nombres,
            ])));

            $hoja->setCellValue("A{$filaActual}", $indice + 1);
            $hoja->setCellValueExplicit("B{$filaActual}", (string) $alumno->matricula, DataType::TYPE_STRING);
            $hoja->setCellValue("C{$filaActual}", $nombreAlumno);

            if ($registro?->calif_1 !== null) {
                $hoja->setCellValue("D{$filaActual}", (int) $registro->calif_1);
            }
            if ($registro?->calif_2 !== null) {
                $hoja->setCellValue("E{$filaActual}", (int) $registro->calif_2);
            }
            if ($registro?->calif_3 !== null) {
                $hoja->setCellValue("F{$filaActual}", (int) $registro->calif_3);
            }
            if ($registro?->eval_final !== null) {
                $hoja->setCellValue("G{$filaActual}", (int) $registro->eval_final);
            }

            if ($indice % 2 === 1) {
                $hoja->getStyle("A{$filaActual}:G{$filaActual}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8F9FA');
            }

            $hoja->getRowDimension($filaActual)->setRowHeight(21);
            $filaActual++;
        }

        $ultimaFila = $filaActual - 1;

        // BORDES, ALINEACIÓN Y FORMATO ENTERO SIN DECIMALES
        $hoja->getStyle("A6:G{$ultimaFila}")->applyFromArray([
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DEE2E6']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $hoja->getStyle("A6:B{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $hoja->getStyle("D6:G{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $hoja->getStyle("D6:G{$ultimaFila}")->getNumberFormat()->setFormatCode('0');

        // VALIDACIÓN NATIVA EN EXCEL (ENTEROS DEL 5 AL 10)
        $validacion = new DataValidation();
        $validacion->setType(DataValidation::TYPE_WHOLE);
        $validacion->setErrorStyle(DataValidation::STYLE_STOP);
        $validacion->setAllowBlank(true);
        $validacion->setShowInputMessage(true);
        $validacion->setShowErrorMessage(true);
        $validacion->setOperator(DataValidation::OPERATOR_BETWEEN);
        $validacion->setFormula1('5');
        $validacion->setFormula2('10');
        $validacion->setPromptTitle('Calificación válida');
        $validacion->setPrompt('Ingresa únicamente un número entero entre 5 y 10 (sin decimales).');
        $validacion->setErrorTitle('Valor no permitido');
        $validacion->setError('Solo se aceptan calificaciones enteras del 5 al 10, sin decimales.');

        for ($r = 6; $r <= $ultimaFila; $r++) {
            foreach (['D', 'E', 'F', 'G'] as $colLetra) {
                $hoja->getCell("{$colLetra}{$r}")->setDataValidation(clone $validacion);
            }
        }

        // ANCHOS DE COLUMNA Y PANEL CONGELADO
        $hoja->getColumnDimension('A')->setWidth(7);
        $hoja->getColumnDimension('B')->setWidth(18);
        $hoja->getColumnDimension('C')->setWidth(40);
        $hoja->getColumnDimension('D')->setWidth(14);
        $hoja->getColumnDimension('E')->setWidth(14);
        $hoja->getColumnDimension('F')->setWidth(14);
        $hoja->getColumnDimension('G')->setWidth(14);
        $hoja->freezePane('A6');

        // HOJA OCULTA DE METADATOS PARA EVITAR SUBIR EL EXCEL EN OTRA MATERIA O PERIODO
        $meta = $spreadsheet->createSheet();
        $meta->setTitle(self::HOJA_META);
        $meta->setCellValue('A1', 'id_asignacion');
        $meta->setCellValue('B1', (int) $asignacion->id_asignacion);
        $meta->setCellValue('A2', 'materia');
        $meta->setCellValue('B2', (string) $asignacion->materia->nombre);
        $meta->setCellValue('A3', 'semestre');
        $meta->setCellValue('B3', (int) $asignacion->materia->semestre);
        $meta->setCellValue('A4', 'grupo');
        $meta->setCellValue('B4', (string) $asignacion->grupo);
        $meta->setCellValue('A5', 'periodo');
        $meta->setCellValue('B5', (string) $asignacion->periodo);
        $meta->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);

        $spreadsheet->setActiveSheetIndex(0);

        $slugMateria = Str::slug((string) $asignacion->materia->nombre, '_');
        $slugPeriodo = Str::slug((string) $asignacion->periodo, '_');
        $nombreArchivo = "Calificaciones_{$slugMateria}_{$asignacion->materia->semestre}{$asignacion->grupo}_{$slugPeriodo}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importarExcel(Request $request, $id_asignacion)
    {
        $docente = Docente::where('id_usuario', Auth::id())->firstOrFail();
        $periodoActual = Configuracion::where('clave', 'periodo_actual')->value('valor') ?? 'No definido';
        $periodoEstado = $this->obtenerEstadoPeriodo($periodoActual);

        if ($periodoEstado !== 'ABIERTO') {
            return response()->json([
                'ok'      => false,
                'errores' => ['El periodo escolar está cerrado. No es posible cargar calificaciones desde Excel.'],
            ], 422);
        }

        $asignacion = AsignacionAcademica::with('materia')
            ->where('id_asignacion', $id_asignacion)
            ->where('id_docente', $docente->id_docente)
            ->where('periodo', $periodoActual)
            ->firstOrFail();

        $request->validate([
            'archivo_excel' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'archivo_excel.required' => 'Selecciona un archivo Excel (.xlsx) antes de cargar.',
            'archivo_excel.mimes'    => 'El archivo debe estar en formato Excel (.xlsx). Descarga y utiliza la plantilla oficial.',
            'archivo_excel.max'      => 'El archivo Excel no debe superar los 5 MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load($request->file('archivo_excel')->getRealPath());
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'errores' => ['No se pudo leer el archivo Excel. Verifica que sea un archivo .xlsx válido y sin contraseña.'],
            ], 422);
        }

        // 1. Si el archivo proviene de la plantilla oficial, validar que corresponda a esta asignación y periodo.
        $hojaMeta = $spreadsheet->getSheetByName(self::HOJA_META);
        if ($hojaMeta !== null) {
            $metaIdAsignacion = (int) $hojaMeta->getCell('B1')->getValue();
            $metaMateria = (string) $hojaMeta->getCell('B2')->getValue();
            $metaSemestre = (string) $hojaMeta->getCell('B3')->getValue();
            $metaGrupo = (string) $hojaMeta->getCell('B4')->getValue();
            $metaPeriodo = (string) $hojaMeta->getCell('B5')->getValue();

            if ($metaIdAsignacion !== (int) $asignacion->id_asignacion || $metaPeriodo !== (string) $asignacion->periodo) {
                $spreadsheet->disconnectWorksheets();

                return response()->json([
                    'ok'      => false,
                    'errores' => [
                        "Este archivo pertenece a «{$metaMateria}» ({$metaSemestre}° {$metaGrupo}, periodo {$metaPeriodo}) y no coincide con la materia actual ({$asignacion->materia->nombre}, {$asignacion->materia->semestre}° {$asignacion->grupo}).",
                    ],
                ], 422);
            }
        }

        // 2. Localizar la hoja de calificaciones y la fila de encabezados.
        $hoja = $spreadsheet->getSheetByName(self::HOJA_DATOS) ?? $spreadsheet->getSheet(0);
        $ultimaFila = $hoja->getHighestRow();
        $ultimaColumna = Coordinate::columnIndexFromString($hoja->getHighestColumn());

        [$filaEncabezado, $columnas] = $this->detectarColumnasExcel($hoja, min($ultimaFila, 15), min($ultimaColumna, 20));

        if ($filaEncabezado === null || !isset($columnas['matricula'])) {
            $spreadsheet->disconnectWorksheets();

            return response()->json([
                'ok'      => false,
                'errores' => [
                    'No se encontró la columna «MATRÍCULA» en el archivo. Descarga la plantilla oficial desde esta misma pantalla y vuelve a intentarlo.',
                ],
            ], 422);
        }

        $hayAlgunaColumnaNota = isset($columnas['calif_1'])
            || isset($columnas['calif_2'])
            || isset($columnas['calif_3'])
            || isset($columnas['eval_final']);

        if (!$hayAlgunaColumnaNota) {
            $spreadsheet->disconnectWorksheets();

            return response()->json([
                'ok'      => false,
                'errores' => [
                    'No se encontraron columnas de parciales ni evaluación final en el archivo Excel.',
                ],
            ], 422);
        }

        // 3. Cargar catálogo de alumnos activos del grupo y sus calificaciones guardadas en BD.
        $alumnos = Alumno::where('estado', 'ACTIVO')
            ->where('semestre', $asignacion->materia->semestre)
            ->where('grupo', $asignacion->grupo)
            ->get();

        $alumnosPorMatricula = $alumnos->keyBy(fn ($a) => strtoupper(trim((string) $a->matricula)));

        $calificacionesPrevias = Calificacion::where('id_materia', $asignacion->id_materia)
            ->where('periodo', $periodoActual)
            ->whereIn('id_alumno', $alumnos->pluck('id_alumno'))
            ->get()
            ->keyBy('id_alumno');

        $etiquetasCampos = [
            'calif_1'    => 'Parcial 1',
            'calif_2'    => 'Parcial 2',
            'calif_3'    => 'Parcial 3',
            'eval_final' => 'Eval. Final',
        ];

        $errores = [];
        $advertencias = [];
        $datosImportados = [];
        $matriculasVistas = [];
        $totalCeldasCargadas = 0;

        for ($fila = $filaEncabezado + 1; $fila <= $ultimaFila; $fila++) {
            $coordMatricula = Coordinate::stringFromColumnIndex($columnas['matricula']) . $fila;
            $matricula = strtoupper(trim((string) $hoja->getCell($coordMatricula)->getFormattedValue()));

            $notasFilaCrudas = [];
            $tieneAlgunaNotaEnFila = false;

            foreach ($etiquetasCampos as $campo => $etiqueta) {
                if (!isset($columnas[$campo])) {
                    continue;
                }

                $coord = Coordinate::stringFromColumnIndex($columnas[$campo]) . $fila;
                $valorCrudo = $hoja->getCell($coord)->getCalculatedValue();
                $notasFilaCrudas[$campo] = $valorCrudo;

                if ($valorCrudo !== null && trim((string) $valorCrudo) !== '') {
                    $tieneAlgunaNotaEnFila = true;
                }
            }

            // Ignorar filas completamente en blanco.
            if ($matricula === '' && !$tieneAlgunaNotaEnFila) {
                continue;
            }

            if ($matricula === '') {
                $errores[] = "Fila {$fila}: hay calificaciones capturadas pero falta la matrícula del alumno.";
                continue;
            }

            if (isset($matriculasVistas[$matricula])) {
                $errores[] = "Fila {$fila}: la matrícula {$matricula} está duplicada (ya apareció en la fila {$matriculasVistas[$matricula]}).";
                continue;
            }
            $matriculasVistas[$matricula] = $fila;

            $alumno = $alumnosPorMatricula->get($matricula);
            if (!$alumno) {
                $errores[] = "Fila {$fila}: la matrícula {$matricula} no pertenece a ningún alumno activo de {$asignacion->materia->semestre}° {$asignacion->grupo}.";
                continue;
            }

            $notasValidas = [];
            foreach ($notasFilaCrudas as $campo => $valorCrudo) {
                $res = $this->validarNotaExcel($valorCrudo);

                if ($res['estado'] === 'invalido') {
                    $errores[] = "Fila {$fila} ({$matricula} · {$etiquetasCampos[$campo]}): {$res['mensaje']}.";
                } elseif ($res['estado'] === 'valido') {
                    $notasValidas[$campo] = $res['valor'];
                }
            }

            if (empty($notasValidas)) {
                continue;
            }

            // Verificar compatibilidad con la regla de Evaluación Final antes de aplicar eval_final.
            if (array_key_exists('eval_final', $notasValidas)) {
                $registroPrevio = $calificacionesPrevias->get($alumno->id_alumno);
                $p1Previo = $registroPrevio?->calif_1 !== null ? (int) $registroPrevio->calif_1 : null;
                $p2Previo = $registroPrevio?->calif_2 !== null ? (int) $registroPrevio->calif_2 : null;
                $p3Previo = $registroPrevio?->calif_3 !== null ? (int) $registroPrevio->calif_3 : null;

                $requeriaAntes = Calificacion::requiereEvaluacionFinal($p1Previo, $p2Previo, $p3Previo);

                $p1Combinado = $notasValidas['calif_1'] ?? $p1Previo;
                $p2Combinado = $notasValidas['calif_2'] ?? $p2Previo;
                $p3Combinado = $notasValidas['calif_3'] ?? $p3Previo;
                $requiereAhora = Calificacion::requiereEvaluacionFinal($p1Combinado, $p2Combinado, $p3Combinado);

                if (!$requiereAhora) {
                    unset($notasValidas['eval_final']);
                    $advertencias[] = "Fila {$fila} ({$matricula}): se omitió Eval. Final porque el alumno no la requiere según sus parciales.";
                } elseif (!$requeriaAntes) {
                    unset($notasValidas['eval_final']);
                    $advertencias[] = "Fila {$fila} ({$matricula}): se omitió Eval. Final porque primero debes guardar los parciales para habilitar ese campo.";
                }
            }

            if (!empty($notasValidas)) {
                $datosImportados[$alumno->id_alumno] = $notasValidas;
                $totalCeldasCargadas += count($notasValidas);
            }
        }

        $spreadsheet->disconnectWorksheets();

        if (!empty($errores)) {
            return response()->json([
                'ok'      => false,
                'errores' => array_slice($errores, 0, 25),
                'total_errores' => count($errores),
            ], 422);
        }

        if ($totalCeldasCargadas === 0) {
            return response()->json([
                'ok'      => false,
                'errores' => ['El archivo no contiene calificaciones válidas para cargar en pantalla.'],
            ], 422);
        }

        $faltantes = $alumnos->count() - count($matriculasVistas);
        if ($faltantes > 0) {
            $advertencias[] = "{$faltantes} alumno(s) activo(s) del grupo no aparecían en el archivo y conservaron sus datos actuales.";
        }

        return response()->json([
            'ok'           => true,
            'datos'        => $datosImportados,
            'advertencias' => $advertencias,
            'resumen'      => [
                'alumnos_actualizados' => count($datosImportados),
                'celdas_cargadas'      => $totalCeldasCargadas,
            ],
        ]);
    }

    public function guardarCalificaciones(Request $request, $id_asignacion)
    {
        $docente = Docente::where('id_usuario', Auth::id())->firstOrFail();
        $periodoActual = Configuracion::where('clave', 'periodo_actual')->value('valor') ?? 'No definido';
        $periodoEstado = $this->obtenerEstadoPeriodo($periodoActual);

        if ($periodoEstado !== 'ABIERTO') {
            return redirect()
                ->route('docente.materias.calificar', $id_asignacion)
                ->withErrors(['periodo' => 'El periodo escolar está cerrado. No es posible modificar calificaciones.']);
        }

        $asignacion = AsignacionAcademica::with('materia')
            ->where('id_asignacion', $id_asignacion)
            ->where('id_docente', $docente->id_docente)
            ->where('periodo', $periodoActual)
            ->firstOrFail();

        $request->validate([
            'calificaciones'              => ['nullable', 'array'],
            'calificaciones.*.calif_1'    => ['nullable', 'integer', 'min:5', 'max:10'],
            'calificaciones.*.calif_2'    => ['nullable', 'integer', 'min:5', 'max:10'],
            'calificaciones.*.calif_3'    => ['nullable', 'integer', 'min:5', 'max:10'],
            'calificaciones.*.eval_final' => ['nullable', 'integer', 'min:5', 'max:10'],
        ], [
            'calificaciones.*.*.integer' => 'Todas las calificaciones deben ser números enteros sin decimales.',
            'calificaciones.*.*.min'     => 'La calificación mínima permitida es 5.',
            'calificaciones.*.*.max'     => 'La calificación máxima permitida es 10.',
        ]);

        $alumnos = Alumno::where('estado', 'ACTIVO')
            ->where('semestre', $asignacion->materia->semestre)
            ->where('grupo', $asignacion->grupo)
            ->get();

        $previas = Calificacion::where('id_materia', $asignacion->id_materia)
            ->where('periodo', $periodoActual)
            ->whereIn('id_alumno', $alumnos->pluck('id_alumno'))
            ->get()
            ->keyBy('id_alumno');

        $datosEnviados = $request->input('calificaciones', []);

        $normalizarEntero = static function ($valor): ?int {
            if ($valor === null || $valor === '') {
                return null;
            }

            return (int) $valor;
        };

        $nuevosEnEvalFinal = 0;
        $revertidosDeEvalFinal = 0;

        DB::transaction(function () use (
            $alumnos,
            $previas,
            $datosEnviados,
            $normalizarEntero,
            $asignacion,
            $periodoActual,
            &$nuevosEnEvalFinal,
            &$revertidosDeEvalFinal
        ) {
            foreach ($alumnos as $alumno) {
                $notas = $datosEnviados[$alumno->id_alumno] ?? [];
                $registroPrevio = $previas->get($alumno->id_alumno);

                $requeriaAntes = $registroPrevio !== null && Calificacion::requiereEvaluacionFinal(
                    $registroPrevio->calif_1 !== null ? (int) $registroPrevio->calif_1 : null,
                    $registroPrevio->calif_2 !== null ? (int) $registroPrevio->calif_2 : null,
                    $registroPrevio->calif_3 !== null ? (int) $registroPrevio->calif_3 : null
                );

                $calif1    = $normalizarEntero($notas['calif_1'] ?? null);
                $calif2    = $normalizarEntero($notas['calif_2'] ?? null);
                $calif3    = $normalizarEntero($notas['calif_3'] ?? null);
                $evalFinal = $normalizarEntero($notas['eval_final'] ?? null);

                $requiereAhora = Calificacion::requiereEvaluacionFinal($calif1, $calif2, $calif3);

                if (!$requiereAhora) {
                    if ($requeriaAntes) {
                        $revertidosDeEvalFinal++;
                    }
                    $evalFinal = null;
                } elseif (!$requeriaAntes) {
                    $nuevosEnEvalFinal++;
                    $evalFinal = null;
                }

                $hayDatos = $calif1 !== null || $calif2 !== null || $calif3 !== null || $evalFinal !== null;

                if ($hayDatos) {
                    $promedioFinal = Calificacion::calcularPromedioFinal($calif1, $calif2, $calif3, $evalFinal);

                    Calificacion::updateOrCreate(
                        [
                            'id_alumno'  => $alumno->id_alumno,
                            'id_materia' => $asignacion->id_materia,
                            'periodo'    => $periodoActual,
                        ],
                        [
                            'id_asignacion' => $asignacion->id_asignacion,
                            'calif_1'       => $calif1,
                            'calif_2'       => $calif2,
                            'calif_3'       => $calif3,
                            'eval_final'    => $evalFinal,
                            'calificacion'  => $promedioFinal,
                        ]
                    );
                } elseif ($registroPrevio !== null) {
                    $registroPrevio->update([
                        'id_asignacion' => $asignacion->id_asignacion,
                        'calif_1'       => null,
                        'calif_2'       => null,
                        'calif_3'       => null,
                        'eval_final'    => null,
                        'calificacion'  => null,
                    ]);
                }
            }
        });

        $mensaje = 'Calificaciones registradas correctamente.';
        if ($nuevosEnEvalFinal > 0) {
            $mensaje .= " Se habilitó Evaluación Final para {$nuevosEnEvalFinal} alumno(s).";
        }
        if ($revertidosDeEvalFinal > 0) {
            $mensaje .= " Se revirtió Evaluación Final para {$revertidosDeEvalFinal} alumno(s).";
        }

        return redirect()
            ->route('docente.materias.calificar', $asignacion->id_asignacion)
            ->with('success', $mensaje);
    }

    private function detectarColumnasExcel(Worksheet $hoja, int $maxFila, int $maxCol): array
    {
        for ($fila = 1; $fila <= $maxFila; $fila++) {
            $mapa = [];

            for ($col = 1; $col <= $maxCol; $col++) {
                $coord = Coordinate::stringFromColumnIndex($col) . $fila;
                $texto = $this->normalizarEncabezado((string) $hoja->getCell($coord)->getFormattedValue());

                if ($texto === '') {
                    continue;
                }

                if (str_contains($texto, 'matricula')) {
                    $mapa['matricula'] = $col;
                } elseif (preg_match('/(parcial\s*1|1\s*parcial|primer\s*parcial)/', $texto) === 1) {
                    $mapa['calif_1'] = $col;
                } elseif (preg_match('/(parcial\s*2|2\s*parcial|segundo\s*parcial)/', $texto) === 1) {
                    $mapa['calif_2'] = $col;
                } elseif (preg_match('/(parcial\s*3|3\s*parcial|tercer\s*parcial)/', $texto) === 1) {
                    $mapa['calif_3'] = $col;
                } elseif (preg_match('/(eval.*final|evaluacion\s*final)/', $texto) === 1) {
                    $mapa['eval_final'] = $col;
                }
            }

            if (isset($mapa['matricula'])) {
                return [$fila, $mapa];
            }
        }

        return [null, []];
    }

    private function normalizarEncabezado(string $texto): string
    {
        $limpio = Str::ascii(mb_strtolower(trim($texto), 'UTF-8'));
        $limpio = str_replace(['°', 'º', '.', '_', '-'], ' ', $limpio);

        return trim((string) preg_replace('/\s+/', ' ', $limpio));
    }

    private function validarNotaExcel(mixed $valor): array
    {
        if ($valor === null) {
            return ['estado' => 'vacio', 'valor' => null, 'mensaje' => null];
        }

        if (is_bool($valor)) {
            return ['estado' => 'invalido', 'valor' => null, 'mensaje' => 'valor no válido'];
        }

        if (is_int($valor)) {
            if ($valor < 5 || $valor > 10) {
                return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor {$valor} está fuera del rango permitido (5 a 10)"];
            }

            return ['estado' => 'valido', 'valor' => $valor, 'mensaje' => null];
        }

        if (is_float($valor)) {
            if (is_nan($valor) || is_infinite($valor)) {
                return ['estado' => 'invalido', 'valor' => null, 'mensaje' => 'valor numérico no válido'];
            }

            if (abs($valor - round($valor)) > 1e-9) {
                return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor {$valor} contiene decimales y solo se permiten enteros del 5 al 10"];
            }

            $entero = (int) round($valor);
            if ($entero < 5 || $entero > 10) {
                return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor {$entero} está fuera del rango permitido (5 a 10)"];
            }

            return ['estado' => 'valido', 'valor' => $entero, 'mensaje' => null];
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return ['estado' => 'vacio', 'valor' => null, 'mensaje' => null];
        }

        if (preg_match('/^-?\d+$/', $texto) === 1) {
            $entero = (int) $texto;
            if ($entero < 5 || $entero > 10) {
                return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor {$entero} está fuera del rango permitido (5 a 10)"];
            }

            return ['estado' => 'valido', 'valor' => $entero, 'mensaje' => null];
        }

        if (preg_match('/^-?\d+[.,]\d+$/', $texto) === 1) {
            return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor \"{$texto}\" contiene decimales y solo se permiten enteros del 5 al 10"];
        }

        return ['estado' => 'invalido', 'valor' => null, 'mensaje' => "el valor \"{$texto}\" no es un número entero válido del 5 al 10"];
    }

    private function obtenerPeriodosDocente(int $idDocente, string $periodoActual): array
    {
        $historicos = AsignacionAcademica::where('id_docente', $idDocente)
            ->select('periodo', DB::raw('MAX(id_asignacion) as orden'))
            ->groupBy('periodo')
            ->orderByDesc('orden')
            ->pluck('periodo')
            ->all();

        $lista = [];
        if ($periodoActual !== '' && $periodoActual !== 'No definido') {
            $lista[] = $periodoActual;
        }

        foreach ($historicos as $p) {
            if ($p !== '' && !in_array($p, $lista, true)) {
                $lista[] = $p;
            }
        }

        return $lista;
    }

    private function obtenerEstadoPeriodo(string $periodoActual): string
    {
        $estado = Configuracion::where('clave', 'periodo_estado')->value('valor');

        if ($estado === 'ABIERTO' || $estado === 'CERRADO') {
            return $estado;
        }

        return ($periodoActual !== '' && $periodoActual !== 'No definido') ? 'ABIERTO' : 'CERRADO';
    }
}
