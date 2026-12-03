<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #111827; background: #f3f4f6; padding: 24px;">
    <div style="max-width: 480px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 24px;">
        <h2 style="margin-top: 0; color: #4f46e5;">{{ config('app.name') }}</h2>
        <p>Hola {{ $usuario->nombre }},</p>
        <p>Usa este código para terminar de iniciar sesión:</p>
        <p style="font-size: 32px; font-weight: bold; letter-spacing: 8px; text-align: center; margin: 24px 0;">{{ $codigo }}</p>
        <p>El código expira en <strong>{{ $minutos }} minutos</strong> y solo puede usarse una vez.</p>
        <p style="color: #6b7280; font-size: 13px;">Si no fuiste tú quien intentó entrar, ignora este mensaje y cambia tu contraseña.</p>
    </div>
</body>
</html>