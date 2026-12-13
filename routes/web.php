<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {

    Route::get('dashboard', function () {
        $user = auth()->user();

        if ($user->esAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->esDocente()) {
            return redirect()->route('docente.dashboard');
        }

        if ($user->esEstudiante()) {
            return redirect()->route('estudiante.dashboard');
        }

        if ($user->esAcudiente()) {
            return redirect()->route('acudiente.dashboard');
        }

        abort(403, 'Rol no autorizado.');
    })->name('dashboard');

    Route::redirect('settings', 'settings/profile');
    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');

    // Administrador (id_rol = 4)
    Route::middleware(['role:4'])->group(function () {
        Volt::route('admin/dashboard', 'admin.dashboard')->name('admin.dashboard');
        Volt::route('roles', 'roles.index')->name('roles.index');
        Volt::route('personas', 'personas.index')->name('personas.index');
        Volt::route('usuarios', 'usuarios.index')->name('usuarios.index');
    });

    // Docente (id_rol = 2)
    Route::middleware(['role:2'])->group(function () {
        Volt::route('docente/dashboard', 'dashboard-docente')->name('docente.dashboard');
        Volt::route('docente/actividades', 'actividades.index')->name('docente.actividades.index');
        Volt::route('docente/estudiantes', 'docente.estudiantes.index')->name('docente.estudiantes.index');
    });

    // Estudiante (id_rol = 1)
    Route::middleware(['role:1'])->group(function () {
        Volt::route('estudiante/dashboard', 'estudiante.dashboard')->name('estudiante.dashboard');
        Volt::route('estudiante/actividades', 'estudiante.actividades')->name('estudiante.actividades');
        Volt::route('estudiante/logros', 'estudiante.logros') ->name('estudiante.logros');
    });

    // Acudiente (id_rol = 3)
    Route::middleware(['role:3'])->group(function () {
        Volt::route('acudiente/dashboard', 'acudiente.dashboard')->name('acudiente.dashboard');
    });
});

require __DIR__.'/auth.php';