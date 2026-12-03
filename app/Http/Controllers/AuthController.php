<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Http\Requests\VerificarCodigoRequest;
use App\Models\Usuario;
use App\Services\DobleFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Login manual con autenticación de dos factores (2FA):
 *   1) usuario/correo + contraseña  ->  se envía un código OTP al correo
 *   2) código OTP (6 dígitos, expira en 5 min)  ->  se inicia la sesión
 */
class AuthController extends Controller
{
    private const SESION_2FA = 'dos_factores';

    public function __construct(private DobleFactor $dobleFactor)
    {
    }

    public function showLogin(Request $request): View
    {
        // Si el usuario regresa al login, se cancela cualquier verificación pendiente.
        $request->session()->forget(self::SESION_2FA);

        return view('auth.login');
    }

    /** Paso 1: validar usuario y contraseña. Todavía NO se inicia sesión. */
    public function login(LoginRequest $request): RedirectResponse
    {
        $identificador = $request->input('usuario');

        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        // BITÁCORA: login fallido porque NO SE ENCONTRÓ al usuario
        if (! $usuario) {
            Log::channel('autenticacion')->warning('Login fallido: usuario no encontrado', [
                'usuario' => $identificador,
                'ip' => $request->ip(),
            ]);

            return $this->credencialesIncorrectas();
        }

        // BITÁCORA: login fallido porque la CONTRASEÑA no es la del usuario
        if (! Hash::check($request->input('clave'), $usuario->clave)) {
            Log::channel('autenticacion')->warning('Login fallido: contraseña incorrecta', [
                'usuario_id' => $usuario->id,
                'usuario' => $identificador,
                'ip' => $request->ip(),
            ]);

            return $this->credencialesIncorrectas();
        }

        try {
            $this->dobleFactor->enviarCodigo($usuario);
        } catch (Throwable $e) {
            Log::channel('autenticacion')->error('No se pudo enviar el código 2FA', [
                'usuario_id' => $usuario->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withErrors(['usuario' => 'No pudimos enviar el código de verificación. Intenta de nuevo más tarde.'])
                ->onlyInput('usuario');
        }

        $request->session()->put(self::SESION_2FA, [
            'usuario_id' => $usuario->id,
            'recordar' => $request->boolean('recordar'),
        ]);

        Log::channel('autenticacion')->info('Credenciales correctas, código 2FA enviado', [
            'usuario_id' => $usuario->id,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('verificacion');
    }

    /** Pantalla donde se captura el código recibido por correo. */
    public function showVerificacion(Request $request): View|RedirectResponse
    {
        $usuario = $this->usuarioPendiente($request);

        if (! $usuario) {
            return redirect()->route('login');
        }

        return view('auth.verificar', [
            'correo' => $usuario->correo,
            'minutos' => DobleFactor::EXPIRA_MINUTOS,
        ]);
    }

    /** Paso 2: comprobar el código y, si es correcto, iniciar la sesión. */
    public function verificar(VerificarCodigoRequest $request): RedirectResponse
    {
        $usuario = $this->usuarioPendiente($request);

        if (! $usuario) {
            return redirect()->route('login')
                ->withErrors(['usuario' => 'Tu verificación expiró. Inicia sesión de nuevo.']);
        }

        $resultado = $this->dobleFactor->verificar($usuario, $request->input('codigo'));

        if ($resultado === DobleFactor::OK) {
            $recordar = (bool) $request->session()->get(self::SESION_2FA.'.recordar', false);

            $request->session()->forget(self::SESION_2FA);
            Auth::login($usuario, $recordar);
            $request->session()->regenerate();

            // BITÁCORA: login CORRECTO (credenciales + código 2FA válidos)
            Log::channel('autenticacion')->info('Login correcto', [
                'usuario_id' => $usuario->id,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol,
                'ip' => $request->ip(),
            ]);

            return redirect()->intended(route('dashboard'));
        }

        // BITÁCORA: login fallido por token (código 2FA) EXPIRADO o INVÁLIDO
        $mensajeLog = match ($resultado) {
            DobleFactor::EXPIRADO => 'Login fallido: token expirado',
            DobleFactor::BLOQUEADO => 'Login fallido: token inválido (se agotaron los intentos)',
            default => 'Login fallido: token inválido',
        };

        Log::channel('autenticacion')->warning($mensajeLog, [
            'usuario_id' => $usuario->id,
            'ip' => $request->ip(),
        ]);

        if ($resultado === DobleFactor::BLOQUEADO) {
            $request->session()->forget(self::SESION_2FA);

            return redirect()->route('login')
                ->withErrors(['usuario' => 'Demasiados intentos fallidos. Inicia sesión de nuevo para recibir otro código.']);
        }

        $mensaje = $resultado === DobleFactor::EXPIRADO
            ? 'El código expiró. Solicita uno nuevo.'
            : 'El código es incorrecto.';

        return back()->withErrors(['codigo' => $mensaje]);
    }

    /** Genera y envía un código nuevo (el anterior deja de servir). */
    public function reenviar(Request $request): RedirectResponse
    {
        $usuario = $this->usuarioPendiente($request);

        if (! $usuario) {
            return redirect()->route('login');
        }

        try {
            $this->dobleFactor->enviarCodigo($usuario);
        } catch (Throwable $e) {
            Log::channel('autenticacion')->error('No se pudo reenviar el código 2FA', [
                'usuario_id' => $usuario->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'No pudimos enviar el código. Intenta de nuevo.');
        }

        return back()->with('exito', 'Te enviamos un código nuevo.');
    }

    public function showRegistro(): View
    {
        return view('auth.registro');
    }

    /**
     * Registro público: siempre crea un usuario con rol cliente.
     * No inicia sesión automáticamente: el primer acceso también pasa por el 2FA.
     */
    public function registro(RegistroRequest $request): RedirectResponse
    {
        $usuario = Usuario::create([
            ...$request->safe()->only(['nombre', 'apellidos', 'usuario', 'correo', 'clave']),
            'rol' => Usuario::ROL_CLIENTE,
        ]);

        Log::channel('autenticacion')->info('Registro de cliente', [
            'usuario_id' => $usuario->id,
            'correo' => $usuario->correo,
            'ip' => $request->ip(),
        ]);

        return redirect()->route('login')
            ->with('exito', 'Cuenta creada. Inicia sesión; te enviaremos un código de verificación por correo.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $usuario = Auth::user();

        Log::channel('autenticacion')->info('Logout', [
            'usuario_id' => $usuario?->id,
            'correo' => $usuario?->correo,
            'ip' => $request->ip(),
        ]);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio');
    }

    /**
     * Mismo mensaje para "usuario no existe" y "contraseña incorrecta": así quien intenta
     * entrar no puede averiguar qué usuarios existen. La diferencia solo queda en la bitácora.
     */
    private function credencialesIncorrectas(): RedirectResponse
    {
        return back()
            ->withErrors(['usuario' => 'Las credenciales no coinciden con nuestros registros.'])
            ->onlyInput('usuario');
    }

    /** Usuario que ya pasó el paso 1 y espera capturar su código. */
    private function usuarioPendiente(Request $request): ?Usuario
    {
        $id = $request->session()->get(self::SESION_2FA.'.usuario_id');

        return $id ? Usuario::find($id) : null;
    }
}