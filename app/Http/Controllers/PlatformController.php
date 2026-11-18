<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        $homeRoute = $request->user()->rutaDeInicio();

        return $homeRoute === 'plataformas.index'
            ? view('platforms.index', ['user' => $request->user()])
            : redirect()->route($homeRoute);
    }
}
