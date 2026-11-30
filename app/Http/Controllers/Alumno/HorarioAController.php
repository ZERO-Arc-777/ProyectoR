<?php

namespace App\Http\Controllers\Alumno;

use App\Models\Alumno;
use App\Models\Configuracion;
use App\Models\Horario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class HorarioAController
{
    public function index()
    {
        $datos = $this->obtenerDatosHorarioAlumno();

        return view('alumno.horarios.index', $datos);
    }

    public function descargarHorario()
    {
        $datos = $this->obtenerDatosHorarioAlumno();

        if (!$datos['alumno']) {
            return redirect()
                ->route('alumno.horario')
                ->withErrors(['horario' => 'No se encontró un expediente de alumno vinculado a tu cuenta.']);
        }

        if ($datos['totalBloques'] === 0) {
            return redirect()
                ->route('alumno.horario')
                ->withErrors(['horario' => 'Tu grupo aún no tiene clases registradas en el horario del periodo actual.']);
        }

        $logoPath = public_path('img/logo-prepa5.png');
        $logoBase64 = null;

        if (extension_loaded('gd') && is_file($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('alumno.horario.horarioPDF', array_merge($datos, [
            'logoBase64'   => $logoBase64,
            'fechaEmision' => $this->fechaActualEnEspanol(),
        ]))->setPaper('letter', 'landscape');

        $matricula = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($datos['alumno']->matricula ?? 'Alumno'));
        $nombreArchivo = "Horario_{$matricula}_{$datos['alumno']->semestre}{$datos['alumno']->grupo}.pdf";

        return $pdf->download($nombreArchivo);
    }

    private function obtenerDatosHorarioAlumno(): array
    {
        $idUsuario = Auth::user()->id_usuario ?? Auth::id();
        $alumno = Alumno::where('id_usuario', $idUsuario)->first();
        $periodoActual = trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));

        $mapaHorarios = [];
        $resumenMaterias = collect();
        $totalBloques = 0;

        if ($alumno && $periodoActual !== '' && $alumno->semestre && $alumno->grupo) {
            $horarios = Horario::with(['asignacion.materia', 'asignacion.docente'])
                ->whereHas('asignacion', function ($q) use ($alumno, $periodoActual) {
                    $q->where('periodo', $periodoActual)
                        ->where('grupo', strtoupper((string) $alumno->grupo))
                        ->whereHas('materia', fn ($m) => $m->where('semestre', (int) $alumno->semestre));
                })
                ->orderBy('dia_semana')
                ->orderBy('bloque')
                ->get();

            $totalBloques = $horarios->count();

            foreach ($horarios as $horario) {
                $mapaHorarios[$horario->dia_semana . '-' . $horario->bloque] = $horario;
            }

            $resumenMaterias = $horarios
                ->groupBy('id_asignacion')
                ->map(function ($grupoBloques) {
                    $primero = $grupoBloques->first();
                    $doc = $primero->asignacion?->docente;
                    $nombreDoc = $doc
                        ? trim("{$doc->nombres} {$doc->apellido_paterno} {$doc->apellido_materno}")
                        : 'Por asignar';

                    return [
                        'materia' => $primero->asignacion?->materia?->nombre ?? 'Sin materia',
                        'docente' => $nombreDoc,
                        'horas'   => $grupoBloques->count(),
                    ];
                })
                ->sortBy('materia')
                ->values();
        }

        return [
            'alumno'          => $alumno,
            'periodoActual'   => $periodoActual,
            'mapaHorarios'    => $mapaHorarios,
            'resumenMaterias' => $resumenMaterias,
            'totalBloques'    => $totalBloques,
            'dias'            => Horario::DIAS,
            'bloques'         => Horario::BLOQUES,
            'receso'          => Horario::RECESO,
        ];
    }

    private function fechaActualEnEspanol(): string
    {
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];

        $ahora = now();
        $mes = $meses[(int) $ahora->format('n')] ?? $ahora->format('F');

        return $ahora->format('d') . ' de ' . $mes . ' de ' . $ahora->format('Y');
    }
}
