<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperación de contraseña — SGAE Prepa 5</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family:'Segoe UI', Arial, sans-serif; color:#212529;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px; background-color:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #dee2e6;">

                    {{-- ENCABEZADO --}}
                    <tr>
                        <td style="background-color:#212529; padding:26px 28px; text-align:center;">
                            <div style="color:#ffffff; font-size:18px; font-weight:800; letter-spacing:1px;">
                                SGAE PREPA 5
                            </div>
                            <div style="color:#adb5bd; font-size:12px; margin-top:4px;">
                                Escuela Preparatoria Número 5 del Estado
                            </div>
                        </td>
                    </tr>

                    {{-- CUERPO --}}
                    <tr>
                        <td style="padding:32px 28px;">
                            <p style="margin:0 0 14px 0; font-size:15px;">
                                Hola, <strong>{{ $nombreUsuario }}</strong>:
                            </p>

                            <p style="margin:0 0 16px 0; font-size:14px; line-height:1.6; color:#495057;">
                                Recibimos una solicitud para restablecer la contraseña de tu cuenta de
                                <strong>{{ $nombreRol }}</strong> en el Sistema de Gestión Administrativa Escolar.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:26px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $urlRestablecer }}"
                                           style="display:inline-block; background-color:#198754; color:#ffffff; text-decoration:none; font-weight:700; font-size:14px; padding:13px 28px; border-radius:10px;">
                                            Restablecer mi contraseña
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 14px 0; font-size:13px; line-height:1.6; color:#495057;">
                                Por tu seguridad, este enlace es de un solo uso y caducará en
                                <strong>{{ $minutosExpiracion }} minutos</strong>.
                            </p>

                            <p style="margin:0 0 18px 0; font-size:13px; line-height:1.6; color:#6c757d;">
                                Si tú no solicitaste este cambio, puedes ignorar este mensaje y tu contraseña actual seguirá intacta.
                            </p>

                            <hr style="border:none; border-top:1px solid #e9ecef; margin:20px 0;">

                            <p style="margin:0; font-size:11.5px; line-height:1.5; color:#6c757d; word-break:break-all;">
                                Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:<br>
                                <a href="{{ $urlRestablecer }}" style="color:#198754;">{{ $urlRestablecer }}</a>
                            </p>
                        </td>
                    </tr>

                    {{-- PIE --}}
                    <tr>
                        <td style="background-color:#f8f9fa; padding:16px 28px; text-align:center; font-size:11px; color:#6c757d; border-top:1px solid #e9ecef;">
                            Educar con Conciencia, Democracia y Libertad &middot; Clave: 07EBH0019D
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>