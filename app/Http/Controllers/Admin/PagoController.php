<?php

namespace App\Http\Controllers\Admin;

use App\Models\Servicio;
use App\Models\Solicitud;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PagoController
{
    private const MAX_DIAS_REPORTE = 180;

    public function index(Request $request)
    {
        $filtros = $request->validate(
            [
                'buscar'       => ['nullable', 'string', 'max:100'],
                'estado'       => ['nullable', Rule::in(['PENDIENTE', 'PAGADA', 'CANCELADA', 'TODAS'])],
                'tipo_fecha'   => ['nullable', Rule::in(['created_at', 'fecha_pago'])],
                'fecha_inicio' => ['nullable', 'date'],
                'fecha_fin'    => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            ],
            [
                'fecha_inicio.date'        => 'La fecha inicial no tiene un formato válido.',
                'fecha_fin.date'           => 'La fecha final no tiene un formato válido.',
                'fecha_fin.after_or_equal' => 'La fecha final debe ser igual o posterior a la fecha inicial.',
            ]
        );

        $buscar = trim((string) ($filtros['buscar'] ?? ''));
        $estadoFiltro = $filtros['estado'] ?? 'PENDIENTE';
        $tipoFecha = $filtros['tipo_fecha'] ?? 'created_at';
        $fechaInicio = $filtros['fecha_inicio'] ?? '';
        $fechaFin = $filtros['fecha_fin'] ?? '';

        // Si se consulta PENDIENTE o CANCELADA no existe fecha_pago; usar created_at automáticamente
        if (in_array($estadoFiltro, ['PENDIENTE', 'CANCELADA'], true) && $tipoFecha === 'fecha_pago') {
            $tipoFecha = 'created_at';
        }

        $queryBase = Solicitud::with(['alumno', 'detalles.servicio'])
            ->when($estadoFiltro !== 'TODAS', function ($query) use ($estadoFiltro) {
                $query->where('estado', $estadoFiltro);
            })
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('folio', 'LIKE', "%{$buscar}%")
                        ->orWhereHas('alumno', function ($alumno) use ($buscar) {
                            $alumno->where(function ($datos) use ($buscar) {
                                $datos->where('matricula', 'LIKE', "%{$buscar}%")
                                    ->orWhere('nombres', 'LIKE', "%{$buscar}%")
                                    ->orWhere('apellido_paterno', 'LIKE', "%{$buscar}%")
                                    ->orWhere('apellido_materno', 'LIKE', "%{$buscar}%");
                            });
                        });
                });
            })
            ->when($fechaInicio !== '', function ($query) use ($tipoFecha, $fechaInicio) {
                $query->where($tipoFecha, '>=', Carbon::parse($fechaInicio)->startOfDay());
            })
            ->when($fechaFin !== '', function ($query) use ($tipoFecha, $fechaFin) {
                $query->where($tipoFecha, '<=', Carbon::parse($fechaFin)->endOfDay());
            });

        // Resumen contable completo del rango filtrado (antes de paginar)
        $resumen = [
            'registros' => (clone $queryBase)->count(),
            'monto'     => (float) (clone $queryBase)->sum('total_pagar'),
            'pagado'    => (float) (clone $queryBase)->where('estado', 'PAGADA')->sum('total_pagar'),
            'pendiente' => (float) (clone $queryBase)->where('estado', 'PENDIENTE')->sum('total_pagar'),
        ];

        $solicitudes = $queryBase
            ->when($tipoFecha === 'fecha_pago', function ($query) {
                $query->orderByDesc('fecha_pago')->orderByDesc('created_at');
            }, function ($query) {
                $query->orderByDesc('created_at');
            })
            ->paginate(10)
            ->withQueryString();

        // Metadatos para el modal de Reporte Administrativo de Ingresos (PDF)
        $serviciosCatalogo = Servicio::orderBy('id_servicio', 'asc')
            ->get(['id_servicio', 'articulo', 'concepto']);

        $hoyStr = now()->toDateString();
        $primerPagoRaw = Solicitud::where('estado', 'PAGADA')
            ->whereNotNull('fecha_pago')
            ->min('fecha_pago');

        $hayPagosAcreditados = !is_null($primerPagoRaw);
        $fechaMinimaReporte = $hayPagosAcreditados
            ? min(Carbon::parse($primerPagoRaw)->toDateString(), $hoyStr)
            : $hoyStr;

        $configsPeriodo = DB::table('configuraciones')
            ->whereIn('clave', ['periodo_actual', 'periodo_apertura_fecha'])
            ->pluck('valor', 'clave');

        $periodoActualReporte = trim((string) ($configsPeriodo['periodo_actual'] ?? ''));
        $fechaInicioCicloReporte = null;

        if (!empty($configsPeriodo['periodo_apertura_fecha'])) {
            try {
                $aperturaStr = Carbon::parse($configsPeriodo['periodo_apertura_fecha'])->toDateString();
                $limite180Str = now()->subDays(self::MAX_DIAS_REPORTE - 1)->toDateString();
                $fechaInicioCicloReporte = min(
                    max($aperturaStr, $fechaMinimaReporte, $limite180Str),
                    $hoyStr
                );
            } catch (\Throwable $e) {
                $fechaInicioCicloReporte = null;
            }
        }

        return view('admin.pagos.index', compact(
            'solicitudes',
            'buscar',
            'estadoFiltro',
            'tipoFecha',
            'fechaInicio',
            'fechaFin',
            'resumen',
            'serviciosCatalogo',
            'hayPagosAcreditados',
            'fechaMinimaReporte',
            'fechaInicioCicloReporte',
            'periodoActualReporte'
        ));
    }

    public function updateEstado(Request $request, $id_solicitud)
    {
        $request->validate([
            'estado' => 'required|in:PENDIENTE,PAGADA,CANCELADA',
        ]);

        $solicitud = Solicitud::findOrFail($id_solicitud);
        $nuevoEstado = $request->estado;

        $datosActualizar = ['estado' => $nuevoEstado];

        if ($nuevoEstado === 'PAGADA') {
            if ($solicitud->estado !== 'PAGADA' || is_null($solicitud->fecha_pago)) {
                $datosActualizar['fecha_pago'] = now();
            }
        } else {
            $datosActualizar['fecha_pago'] = null;
        }

        $solicitud->update($datosActualizar);

        return redirect()->back()
            ->with('success', 'El estado del folio ' . $solicitud->folio . ' ha sido actualizado a ' . $nuevoEstado . '.');
    }

    // ==========================================
    // REPORTE ADMINISTRATIVO DE INGRESOS (PDF)
    // ==========================================

    public function descargarReporteIngresos(Request $request)
    {
        $primerPagoRaw = Solicitud::where('estado', 'PAGADA')
            ->whereNotNull('fecha_pago')
            ->min('fecha_pago');

        if (is_null($primerPagoRaw)) {
            return redirect()
                ->route('admin.pagos')
                ->with('error', 'Aún no existen pagos acreditados para generar el Reporte Administrativo de Ingresos.');
        }

        $hoyStr = now()->toDateString();
        $fechaMinima = min(Carbon::parse($primerPagoRaw)->toDateString(), $hoyStr);
        $fechaMinimaFormateada = Carbon::parse($fechaMinima)->format('d/m/Y');

        $validator = Validator::make(
            $request->all(),
            [
                'reporte_fecha_inicio' => ['required', 'date', "after_or_equal:{$fechaMinima}", 'before_or_equal:today'],
                'reporte_fecha_fin'    => ['required', 'date', 'after_or_equal:reporte_fecha_inicio', 'before_or_equal:today'],
                'reporte_id_servicio'  => ['nullable', 'integer', 'exists:servicios,id_servicio'],
            ],
            [
                'reporte_fecha_inicio.required'       => 'Selecciona la fecha inicial del reporte.',
                'reporte_fecha_inicio.date'           => 'La fecha inicial del reporte no es válida.',
                'reporte_fecha_inicio.after_or_equal' => "La fecha inicial no puede ser anterior al primer pago registrado ({$fechaMinimaFormateada}).",
                'reporte_fecha_inicio.before_or_equal'=> 'La fecha inicial no puede ser posterior al día de hoy.',
                'reporte_fecha_fin.required'          => 'Selecciona la fecha final del reporte.',
                'reporte_fecha_fin.date'              => 'La fecha final del reporte no es válida.',
                'reporte_fecha_fin.after_or_equal'    => 'La fecha final debe ser igual o posterior a la fecha inicial.',
                'reporte_fecha_fin.before_or_equal'   => 'La fecha final no puede ser posterior al día de hoy.',
                'reporte_id_servicio.integer'         => 'El servicio seleccionado no es válido.',
                'reporte_id_servicio.exists'          => 'El servicio seleccionado no existe en el catálogo.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'reportePdf')
                ->withInput();
        }

        $datos = $validator->validated();
        $inicio = Carbon::parse($datos['reporte_fecha_inicio'])->startOfDay();
        $fin = Carbon::parse($datos['reporte_fecha_fin'])->endOfDay();

        // Intervalo máximo estricto de 180 días naturales (inclusive)
        $diasCalendario = (int) $inicio->copy()->startOfDay()->diffInDays($fin->copy()->startOfDay(), false) + 1;
        if ($diasCalendario > self::MAX_DIAS_REPORTE) {
            return redirect()
                ->back()
                ->withErrors([
                    'reporte_fecha_fin' => 'El intervalo seleccionado (' . $diasCalendario . ' días) supera el máximo permitido de ' . self::MAX_DIAS_REPORTE . ' días por reporte.',
                ], 'reportePdf')
                ->withInput();
        }

        $idServicio = !empty($datos['reporte_id_servicio']) ? (int) $datos['reporte_id_servicio'] : null;
        $servicioFiltrado = $idServicio !== null ? Servicio::find($idServicio) : null;

        $solicitudes = Solicitud::with([
            'alumno',
            'detalles' => function ($query) use ($idServicio) {
                if ($idServicio !== null) {
                    $query->where('id_servicio', $idServicio);
                }
                $query->with('servicio');
            },
        ])
            ->where('estado', 'PAGADA')
            ->whereNotNull('fecha_pago')
            ->whereBetween('fecha_pago', [$inicio, $fin])
            ->when($idServicio !== null, function ($query) use ($idServicio) {
                $query->whereHas('detalles', function ($det) use ($idServicio) {
                    $det->where('id_servicio', $idServicio);
                });
            })
            ->orderBy('fecha_pago', 'asc')
            ->orderBy('id_solicitud', 'asc')
            ->get();

        if ($solicitudes->isEmpty()) {
            return redirect()
                ->back()
                ->withErrors([
                    'reporte_vacio' => 'No se encontraron pagos acreditados entre el '
                        . $inicio->format('d/m/Y') . ' y el ' . $fin->format('d/m/Y')
                        . ($servicioFiltrado ? ' para el servicio seleccionado.' : '.'),
                ], 'reportePdf')
                ->withInput();
        }

        // Construir desglose de filas y resumen agrupado por concepto sin duplicar montos
        $resumenServicios = [];
        $filasDetalle = [];
        $totalRecaudado = 0.0;
        $totalConceptos = 0;

        foreach ($solicitudes as $solicitud) {
            $detallesAplicables = $solicitud->detalles;
            $montoSolicitud = $detallesAplicables->isNotEmpty()
                ? (float) $detallesAplicables->sum('precio_cobrado')
                : (float) $solicitud->total_pagar;

            $totalRecaudado += $montoSolicitud;

            $conceptosTexto = [];
            foreach ($detallesAplicables as $detalle) {
                $totalConceptos++;
                $claveServicio = $detalle->id_servicio ?? 0;
                $articulo = $detalle->servicio->articulo ?? 'S/A';
                $concepto = $detalle->servicio->concepto ?? 'Servicio no disponible';
                $precio = (float) $detalle->precio_cobrado;

                if (!isset($resumenServicios[$claveServicio])) {
                    $resumenServicios[$claveServicio] = [
                        'articulo' => $articulo,
                        'concepto' => $concepto,
                        'cantidad' => 0,
                        'subtotal' => 0.0,
                    ];
                }

                $resumenServicios[$claveServicio]['cantidad']++;
                $resumenServicios[$claveServicio]['subtotal'] += $precio;

                $conceptosTexto[] = [
                    'articulo' => $articulo,
                    'concepto' => $concepto,
                    'precio'   => $precio,
                ];
            }

            $nombreAlumno = $solicitud->alumno
                ? trim(implode(' ', array_filter([
                    $solicitud->alumno->apellido_paterno,
                    $solicitud->alumno->apellido_materno,
                    $solicitud->alumno->nombres,
                ])))
                : 'Alumno no disponible';

            $filasDetalle[] = [
                'folio'      => $solicitud->folio,
                'fecha_pago' => $solicitud->fecha_pago,
                'matricula'  => $solicitud->alumno->matricula ?? 'N/D',
                'alumno'     => $nombreAlumno,
                'conceptos'  => $conceptosTexto,
                'total'      => $montoSolicitud,
            ];
        }

        usort($resumenServicios, static fn (array $a, array $b): int => $b['subtotal'] <=> $a['subtotal']);

        $periodoActual = trim((string) (DB::table('configuraciones')->where('clave', 'periodo_actual')->value('valor') ?? ''));
        $emitidoPor = Auth::user()->nombre ?? 'Administrador';

        $pdf = Pdf::loadView('admin.pagos.reporte_ingresos_pdf', [
            'inicio'           => $inicio,
            'fin'              => $fin,
            'diasCalendario'   => $diasCalendario,
            'servicioFiltrado' => $servicioFiltrado,
            'periodoActual'    => $periodoActual,
            'emitidoPor'       => $emitidoPor,
            'fechaEmision'     => now(),
            'totalRecaudado'   => round($totalRecaudado, 2),
            'totalSolicitudes' => count($filasDetalle),
            'totalConceptos'   => $totalConceptos,
            'resumenServicios' => $resumenServicios,
            'filasDetalle'     => $filasDetalle,
        ])->setPaper('letter', 'landscape');

        $sufijoServicio = $servicioFiltrado ? '_srv' . $servicioFiltrado->id_servicio : '';
        $nombreArchivo = 'reporte_ingresos_'
            . $inicio->format('Ymd')
            . '_a_'
            . $fin->format('Ymd')
            . $sufijoServicio
            . '.pdf';

        return $pdf->download($nombreArchivo);
    }

    // ==========================================
    // CATÁLOGO DE PAGOS (SERVICIOS)
    // ==========================================

    public function catalogo(Request $request)
    {
        $buscar = trim((string) $request->get('buscar', ''));
        $editarId = $request->get('editar');
        $servicioEditar = is_numeric($editarId) ? Servicio::find((int) $editarId) : null;

        $servicios = Servicio::withCount('detalles')
            ->when($buscar !== '', function ($query) use ($buscar) {
                return $query->where(function ($q) use ($buscar) {
                    $q->where('articulo', 'LIKE', "%{$buscar}%")
                        ->orWhere('concepto', 'LIKE', "%{$buscar}%");
                });
            })
            ->orderBy('id_servicio', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.pagos.editorP', compact('servicios', 'buscar', 'servicioEditar'));
    }

    public function storeServicio(Request $request)
    {
        $datos = $this->validarDatosServicio($request);

        if ($datos['total'] > 999999.99) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['total' => 'La suma de costo del servicio y derechos no puede superar $999,999.99.']);
        }

        Servicio::create($datos);

        return redirect()->route('admin.pagos.catalogo')
            ->with('success', 'Concepto agregado correctamente al catálogo de pagos.');
    }

    public function updateServicio(Request $request, $id_servicio)
    {
        $servicio = Servicio::findOrFail($id_servicio);
        $datos = $this->validarDatosServicio($request);

        if ($datos['total'] > 999999.99) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['total' => 'La suma de costo del servicio y derechos no puede superar $999,999.99.']);
        }

        $servicio->update($datos);

        return redirect()->route('admin.pagos.catalogo')
            ->with('success', 'El concepto "' . $servicio->concepto . '" ha sido actualizado.');
    }

    public function destroyServicio($id_servicio)
    {
        $servicio = Servicio::findOrFail($id_servicio);

        if ($servicio->detalles()->exists()) {
            return redirect()->route('admin.pagos.catalogo')
                ->with('error', 'No se puede eliminar "' . $servicio->concepto . '" porque ya tiene solicitudes registradas. Puedes editar sus datos si necesitas actualizarlo.');
        }

        $concepto = $servicio->concepto;
        $servicio->delete();

        return redirect()->route('admin.pagos.catalogo')
            ->with('success', 'El concepto "' . $concepto . '" fue eliminado del catálogo.');
    }

    private function validarDatosServicio(Request $request): array
    {
        $validated = $request->validate(
            [
                'articulo' => 'nullable|string|max:50',
                'concepto' => 'required|string|max:255',
                'costo_servicio' => 'required|numeric|min:0|max:999999.99',
                'derechos' => 'required|numeric|min:0|max:999999.99',
            ],
            [
                'articulo.max' => 'El campo artículo no puede exceder los 50 caracteres.',
                'concepto.required' => 'El concepto es obligatorio.',
                'concepto.max' => 'El concepto no puede exceder los 255 caracteres.',
                'costo_servicio.required' => 'El costo del servicio es obligatorio.',
                'costo_servicio.numeric' => 'El costo del servicio debe ser un número válido.',
                'costo_servicio.min' => 'El costo del servicio no puede ser negativo.',
                'costo_servicio.max' => 'El costo del servicio excede el límite permitido.',
                'derechos.required' => 'El monto de derechos es obligatorio.',
                'derechos.numeric' => 'El monto de derechos debe ser un número válido.',
                'derechos.min' => 'El monto de derechos no puede ser negativo.',
                'derechos.max' => 'El monto de derechos excede el límite permitido.',
            ]
        );

        $articulo = trim((string) ($validated['articulo'] ?? ''));
        $costoServicio = round((float) $validated['costo_servicio'], 2);
        $derechos = round((float) $validated['derechos'], 2);

        return [
            'articulo' => $articulo !== '' ? $articulo : null,
            'concepto' => trim($validated['concepto']),
            'costo_servicio' => $costoServicio,
            'derechos' => $derechos,
            'total' => round($costoServicio + $derechos, 2),
        ];
    }
}
