<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SystemStatusSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {

        // $credential = $request->validated();

        if (
            Auth::attempt([

                'email' => $request->email,

                'password' => $request->password,

                'status' => 'active',

            ])
        ) {

            if (Auth::user()->hasGlobalAccess()) {
                app(SystemStatusSynchronizer::class)->sync();
            }

            $request
                ->session()
                ->regenerate();

            return redirect()
                ->route('dashboard');

        }

        return back()
            ->withErrors([

                'email' => 'Email atau Password salah.',

            ]);
    }

    public function logout(Request $request)
    {

        Auth::logout();

        $request
            ->session()
            ->invalidate();

        $request
            ->session()
            ->regenerateToken();

        return redirect()
            ->route('login');

    }
}
