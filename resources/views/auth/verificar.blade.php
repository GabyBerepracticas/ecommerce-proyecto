@extends('layouts.guest')

@section('titulo', 'Verificación en dos pasos')

@section('contenido')
    <h1 class="text-xl font-semibold mb-1">Verificación en dos pasos</h1>
    <p class="text-sm text-gray-500 mb-4">
        Paso 2 de 2. Enviamos un código de 6 dígitos a
        <strong>{{ \Illuminate\Support\Str::mask($correo, '*', 2, max(strpos($correo, '@') - 2, 0)) }}</strong>.
        Expira en {{ $minutos }} minutos.
    </p>

    <div class="mb-4">@include('partials.mensajes')</div>

    <form method="POST" action="{{ route('verificacion.comprobar') }}">
        @csrf

        <x-campo name="codigo" label="Código de verificación" required autofocus
                 inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"
                 placeholder="123456" />

        <button type="submit" class="w-full px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Verificar y entrar</button>
    </form>

    <div class="mt-4 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('verificacion.reenviar') }}">
            @csrf
            <button type="submit" class="text-indigo-600 hover:underline">Reenviar código</button>
        </form>
        <a href="{{ route('login') }}" class="text-gray-600 hover:underline">Volver al inicio de sesión</a>
    </div>
@endsection