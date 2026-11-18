<?php

namespace App\Http\Controllers\Equipos;

use App\Http\Controllers\Controller;

use App\Models\NotificationEmail;
use Illuminate\Http\Request;

class NotificationEmailController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:notification_emails,email'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'email.unique' => 'Ese correo ya está en la lista de notificaciones.',
        ]);

        NotificationEmail::create($data);

        return redirect()
            ->back()
            ->with('status', 'Correo de notificación agregado correctamente.');
    }

    public function destroy(Request $request, NotificationEmail $notificationEmail)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $notificationEmail->delete();

        return redirect()
            ->back()
            ->with('status', 'Correo de notificación eliminado correctamente.');
    }
}
