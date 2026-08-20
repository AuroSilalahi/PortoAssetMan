<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Rental;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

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

                'status' => 'active'

            ])
        ) {

            Rental::syncStatuses();

            $request
                ->session()
                ->regenerate();

            return redirect()
                ->route('dashboard');

        }

        return back()
            ->withErrors([

                'email' => 'Email atau Password salah.'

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
