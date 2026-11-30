<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecuperarContrasenaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreUsuario,
        public string $urlRestablecer,
        public int $minutosExpiracion,
        public string $nombreRol
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Recuperación de contraseña — SGAE Prepa 5',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperar-contrasena',
        );
    }
}
