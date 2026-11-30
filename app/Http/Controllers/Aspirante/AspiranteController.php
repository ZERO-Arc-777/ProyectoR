<?php

namespace App\Http\Controllers\Aspirante;

use App\Models\Alumno;
use App\Models\Aspirante;
use App\Models\Configuracion;
use App\Models\Servicio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AspiranteController
{
    public function portal()
    {
        $estadoRegistro = $this->obtenerEstadoConvocatoria();
        $servicioInscripcion = $this->obtenerServicioInscripcion();

        return view('aspirante.portal', compact('estadoRegistro', 'servicioInscripcion'));
    }

    public function create()
    {
        $estadoRegistro = $this->obtenerEstadoConvocatoria();

        if (!$estadoRegistro['disponible']) {
            return redirect()
                ->route('aspirante.portal')
                ->withErrors(['convocatoria' => $estadoRegistro['motivo']]);
        }

        $servicioInscripcion = $this->obtenerServicioInscripcion();

        return view('aspirante.registro', compact('estadoRegistro', 'servicioInscripcion'));
    }

    public function store(Request $request)
    {
        // 1. Campo trampa anti-bots (Honeypot): los humanos nunca lo llenan
        if ($request->filled('website_hp')) {
            return redirect()
                ->route('aspirante.portal')
                ->with('info', 'Solicitud procesada.');
        }

        // 2. Validar que el ciclo escolar, la convocatoria y el cupo de 55 fichas estén disponibles
        $estadoRegistro = $this->obtenerEstadoConvocatoria();
        if (!$estadoRegistro['disponible']) {
            return redirect()
                ->route('aspirante.portal')
                ->withErrors(['convocatoria' => $estadoRegistro['motivo']]);
        }

        $periodoActual = $estadoRegistro['periodo'];

        // 3. Normalizar entradas antes de validar
        $request->merge([
            'curp'   => strtoupper(trim((string) $request->input('curp', ''))),
            'correo' => strtolower(trim((string) $request->input('correo', ''))),
        ]);

        $datos = $request->validate([
            'nombres'           => ['required', 'string', 'max:100'],
            'apellido_paterno'  => ['required', 'string', 'max:100'],
            'apellido_materno'  => ['nullable', 'string', 'max:100'],
            'curp'              => ['required', 'string', 'size:18', 'regex:' . Aspirante::REGEX_CURP],
            'correo'            => ['required', 'email', 'max:100'],
            'telefono'          => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9\s\-\+\(\)]+$/'],
            'domicilio'         => ['required', 'string', 'min:10', 'max:255'],
            'tipo_ingreso'      => ['required', Rule::in(['NUEVO_INGRESO', 'TRASLADO'])],
            'semestre_aspirado' => ['required', 'integer', 'between:1,6'],
            'tutor_nombre'      => ['required', 'string', 'max:150'],
            'tutor_telefono'    => ['required', 'string', 'min:10', 'max:20', 'regex:/^[0-9\s\-\+\(\)]+$/'],
            'tutor_parentesco'  => ['required', 'string', 'max:60'],
        ], [
            'curp.size'            => 'La CURP debe contener exactamente 18 caracteres.',
            'curp.regex'           => 'El formato de la CURP no es válido.',
            'correo.email'         => 'Ingresa un correo electrónico con formato válido.',
            'telefono.regex'       => 'El teléfono solo puede incluir dígitos, espacios, paréntesis o guiones.',
            'tutor_telefono.regex' => 'El teléfono del tutor solo puede incluir dígitos, espacios, paréntesis o guiones.',
            'domicilio.min'        => 'Escribe tu domicilio completo (calle, número y colonia).',
        ], [
            'nombres'           => 'nombre(s)',
            'apellido_paterno'  => 'apellido paterno',
            'apellido_materno'  => 'apellido materno',
            'curp'              => 'CURP',
            'correo'            => 'correo electrónico',
            'telefono'          => 'teléfono',
            'domicilio'         => 'domicilio',
            'tipo_ingreso'      => 'tipo de ingreso',
            'semestre_aspirado' => 'semestre al que aspira',
            'tutor_nombre'      => 'nombre del tutor',
            'tutor_telefono'    => 'teléfono del tutor',
            'tutor_parentesco'  => 'parentesco del tutor',
        ]);

        // 4. Coherencia entre tipo de ingreso y semestre
        $semestreAspirado = $datos['tipo_ingreso'] === 'NUEVO_INGRESO'
            ? 1
            : (int) $datos['semestre_aspirado'];

        if ($datos['tipo_ingreso'] === 'TRASLADO' && $semestreAspirado < 2) {
            return back()
                ->withInput()
                ->withErrors(['semestre_aspirado' => 'Para traslado o equivalencia selecciona un semestre entre 2° y 6°.']);
        }

        // 5. Extraer y validar la fecha de nacimiento real desde la CURP
        $fechaNacimiento = Aspirante::extraerFechaNacimientoDesdeCurp($datos['curp']);
        if (!$fechaNacimiento) {
            return back()
                ->withInput()
                ->withErrors(['curp' => 'La fecha de nacimiento contenida en tu CURP no es válida. Verifica los dígitos y el carácter 17.']);
        }

        // 6. Bloquear si ya es un alumno ACTIVO en la institución
        $esAlumnoActivo = Alumno::where('curp', $datos['curp'])
            ->where('estado', 'ACTIVO')
            ->exists();

        if ($esAlumnoActivo) {
            return back()
                ->withInput()
                ->withErrors(['curp' => 'Esta CURP ya pertenece a un alumno activo de Prepa 5. Ingresa desde el perfil Estudiante.']);
        }

        // 7. Verificar si ya existe una solicitud con la misma CURP en el periodo actual
        $registroExistente = Aspirante::where('curp', $datos['curp'])
            ->where('periodo', $periodoActual)
            ->first();

        if ($registroExistente) {
            if ($registroExistente->estado === Aspirante::ESTADO_DESCARTADO) {
                return back()
                    ->withInput()
                    ->withErrors(['curp' => 'Ya existe una solicitud cerrada/descartada con esta CURP en el periodo actual. Comunícate con Control Escolar para aclaraciones.']);
            }

            return redirect()
                ->route('aspirante.consultar')
                ->withInput(['curp' => $datos['curp']])
                ->withErrors(['curp' => 'Ya tienes un pre-registro activo en este periodo. Consulta tu estatus aquí usando tu Folio y CURP.']);
        }

        // 8. Calcular edad y crear ficha dentro de transacción bloqueada para respetar el tope de 55
        $edadRegistro = $fechaNacimiento->age;
        $superaVeinte = Aspirante::superaVeinteAnios($fechaNacimiento);

        $aspirante = DB::transaction(function () use (
            $periodoActual,
            $datos,
            $fechaNacimiento,
            $edadRegistro,
            $superaVeinte,
            $semestreAspirado
        ) {
            // Bloquear fila de configuración para serializar altas simultáneas y no rebasar 55 fichas
            DB::table('configuraciones')
                ->where('clave', 'periodo_actual')
                ->lockForUpdate()
                ->first();

            if (Aspirante::contarFichasEnPeriodo($periodoActual) >= Aspirante::LIMITE_FICHAS_POR_PERIODO) {
                return null;
            }

            do {
                $token = Str::random(48);
            } while (Aspirante::where('token_acceso', $token)->exists());

            return Aspirante::create([
                'folio'             => Aspirante::generarFolio(),
                'token_acceso'      => $token,
                'periodo'           => $periodoActual,
                'nombres'           => trim($datos['nombres']),
                'apellido_paterno'  => trim($datos['apellido_paterno']),
                'apellido_materno'  => isset($datos['apellido_materno']) && trim($datos['apellido_materno']) !== ''
                    ? trim($datos['apellido_materno'])
                    : null,
                'curp'              => $datos['curp'],
                'fecha_nacimiento'  => $fechaNacimiento->toDateString(),
                'edad_registro'     => $edadRegistro,
                'alerta_mayor_20'   => $superaVeinte,
                'alerta_revisada'   => false,
                'correo'            => $datos['correo'],
                'telefono'          => trim($datos['telefono']),
                'domicilio'         => trim($datos['domicilio']),
                'tipo_ingreso'      => $datos['tipo_ingreso'],
                'semestre_aspirado' => $semestreAspirado,
                'tutor_nombre'      => trim($datos['tutor_nombre']),
                'tutor_telefono'    => trim($datos['tutor_telefono']),
                'tutor_parentesco'  => trim($datos['tutor_parentesco']),
                'fecha_registro'    => now()->toDateString(),
                'estado'            => Aspirante::ESTADO_ESPERANDO_PAGO,
            ]);
        });

        if (!$aspirante) {
            return redirect()
                ->route('aspirante.portal')
                ->withErrors([
                    'convocatoria' => 'Se ha alcanzado el límite máximo de ' . Aspirante::LIMITE_FICHAS_POR_PERIODO . " fichas para el periodo {$periodoActual}. Si ya te registraste, aún puedes consultar tu estatus.",
                ]);
        }

        return redirect()
            ->route('aspirante.seguimiento', $aspirante->token_acceso)
            ->with('registro_exitoso', '¡Pre-registro enviado correctamente! Guarda tu folio y descarga tu Ficha PDF para realizar el pago y volver a subir tu comprobante.');
    }

    public function mostrarConsulta()
    {
        return view('aspirante.consultar');
    }

    public function buscarEstatus(Request $request)
    {
        $request->merge([
            'folio' => strtoupper(trim((string) $request->input('folio', ''))),
            'curp'  => strtoupper(trim((string) $request->input('curp', ''))),
        ]);

        $datos = $request->validate([
            'folio' => ['required', 'string', 'max:30'],
            'curp'  => ['required', 'string', 'size:18', 'regex:' . Aspirante::REGEX_CURP],
        ], [
            'folio.required' => 'Ingresa tu folio de aspirante (ejemplo: ASP-2026-0001).',
            'curp.size'      => 'La CURP debe tener exactamente 18 caracteres.',
            'curp.regex'     => 'El formato de la CURP no es válido.',
        ]);

        $aspirante = Aspirante::where('folio', $datos['folio'])
            ->where('curp', $datos['curp'])
            ->first();

        if (!$aspirante) {
            return back()
                ->withInput()
                ->withErrors(['consulta' => 'No se encontró ninguna solicitud que coincida con ese Folio y CURP. Verifica los datos de tu Ficha PDF.']);
        }

        return redirect()->route('aspirante.seguimiento', $aspirante->token_acceso);
    }

    public function seguimiento(string $token)
    {
        $aspirante = Aspirante::with('alumno')
            ->where('token_acceso', $token)
            ->firstOrFail();

        $servicioInscripcion = $this->obtenerServicioInscripcion();
        $enlaceSeguimiento = route('aspirante.seguimiento', $aspirante->token_acceso);

        return view('aspirante.seguimiento', compact(
            'aspirante',
            'servicioInscripcion',
            'enlaceSeguimiento'
        ));
    }

    public function subirComprobante(Request $request, string $token)
    {
        $aspirante = Aspirante::where('token_acceso', $token)->firstOrFail();

        $estadosPermitidos = [
            Aspirante::ESTADO_ESPERANDO_PAGO,
            Aspirante::ESTADO_COMPROBANTE_RECHAZADO,
        ];

        if (!in_array($aspirante->estado, $estadosPermitidos, true)) {
            return redirect()
                ->route('aspirante.seguimiento', $aspirante->token_acceso)
                ->withErrors(['comprobante' => 'Tu solicitud no permite cargar comprobantes en el estado actual.']);
        }

        $request->validate([
            'comprobante' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'comprobante.required' => 'Selecciona tu archivo de comprobante antes de enviar.',
            'comprobante.mimes'    => 'El comprobante debe ser un archivo PDF o una imagen (JPG, JPEG o PNG).',
            'comprobante.max'      => 'El archivo no debe pesar más de 5 MB.',
        ]);

        // Reemplazar archivo anterior en disco si fue rechazado previamente
        if ($aspirante->comprobante_ruta && Storage::disk('public')->exists($aspirante->comprobante_ruta)) {
            Storage::disk('public')->delete($aspirante->comprobante_ruta);
        }

        $ruta = $request->file('comprobante')->store("aspirantes/{$aspirante->folio}", 'public');

        $aspirante->update([
            'comprobante_ruta'  => $ruta,
            'metodo_pago'       => 'COMPROBANTE',
            'estado'            => Aspirante::ESTADO_COMPROBANTE_SUBIDO,
            'observacion_admin' => null,
        ]);

        return redirect()
            ->route('aspirante.seguimiento', $aspirante->token_acceso)
            ->with('success', 'Comprobante enviado correctamente. Control Escolar lo revisará a la brevedad.');
    }

    public function descargarFichaPdf(string $token)
    {
        $aspirante = Aspirante::where('token_acceso', $token)->firstOrFail();
        $servicioInscripcion = $this->obtenerServicioInscripcion();

        $logoPath = public_path('img/logo-prepa5.png');
        $logoBase64 = null;

        if (extension_loaded('gd') && is_file($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $pdf = Pdf::loadView('aspirante.fichaPDF', [
            'aspirante'           => $aspirante,
            'servicioInscripcion' => $servicioInscripcion,
            'logoBase64'          => $logoBase64,
            'urlConsulta'         => route('aspirante.consultar'),
            'fechaEmision'        => $this->fechaActualEnEspanol(),
        ])->setPaper('letter', 'portrait');

        $nombreArchivo = 'Ficha_PreRegistro_' . $aspirante->folio . '.pdf';

        return $pdf->download($nombreArchivo);
    }

    // ==========================================
    // UTILIDADES INTERNAS
    // ==========================================

    private function obtenerEstadoConvocatoria(): array
    {
        $periodoActual = trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));
        $periodoEstado = Configuracion::where('clave', 'periodo_estado')->value('valor')
            ?? ($periodoActual !== '' ? 'ABIERTO' : 'CERRADO');
        $convocatoria = Configuracion::where('clave', 'convocatoria_aspirantes')->value('valor') ?? 'ABIERTA';

        $limiteFichas = Aspirante::LIMITE_FICHAS_POR_PERIODO;
        $fichasEmitidas = $periodoActual !== ''
            ? Aspirante::contarFichasEnPeriodo($periodoActual)
            : 0;
        $fichasDisponibles = max(0, $limiteFichas - $fichasEmitidas);

        if ($periodoActual === '' || $periodoEstado !== 'ABIERTO') {
            return [
                'disponible'         => false,
                'cupo_agotado'       => false,
                'periodo'            => $periodoActual !== '' ? $periodoActual : 'Sin periodo activo',
                'convocatoria'       => $convocatoria,
                'fichas_emitidas'    => $fichasEmitidas,
                'limite_fichas'      => $limiteFichas,
                'fichas_disponibles' => $fichasDisponibles,
                'motivo'             => 'Actualmente no hay un periodo escolar abierto para recibir pre-registros.',
            ];
        }

        if ($convocatoria !== 'ABIERTA') {
            return [
                'disponible'         => false,
                'cupo_agotado'       => false,
                'periodo'            => $periodoActual,
                'convocatoria'       => $convocatoria,
                'fichas_emitidas'    => $fichasEmitidas,
                'limite_fichas'      => $limiteFichas,
                'fichas_disponibles' => $fichasDisponibles,
                'motivo'             => 'La convocatoria de nuevos pre-registros se encuentra cerrada temporalmente. Si ya te registraste, aún puedes consultar tu estatus.',
            ];
        }

        if ($fichasEmitidas >= $limiteFichas) {
            return [
                'disponible'         => false,
                'cupo_agotado'       => true,
                'periodo'            => $periodoActual,
                'convocatoria'       => $convocatoria,
                'fichas_emitidas'    => $fichasEmitidas,
                'limite_fichas'      => $limiteFichas,
                'fichas_disponibles' => 0,
                'motivo'             => "Se ha alcanzado el límite máximo de {$limiteFichas} fichas para el periodo {$periodoActual}. Si ya te registraste, aún puedes consultar tu estatus.",
            ];
        }

        return [
            'disponible'         => true,
            'cupo_agotado'       => false,
            'periodo'            => $periodoActual,
            'convocatoria'       => $convocatoria,
            'fichas_emitidas'    => $fichasEmitidas,
            'limite_fichas'      => $limiteFichas,
            'fichas_disponibles' => $fichasDisponibles,
            'motivo'             => null,
        ];
    }

    private function obtenerServicioInscripcion(): ?Servicio
    {
        $servicio = Servicio::where('concepto', 'LIKE', '%INSCRIPCI%')->first();

        return $servicio ?? Servicio::find(2);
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
