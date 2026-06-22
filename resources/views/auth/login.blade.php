@extends('layouts.guest')

@section('title','Login')

@section('content')

<div class="min-h-screen flex items-center justify-center">

    <div class="w-full max-w-md bg-white rounded-xl shadow-lg p-8">

        <h1 class="text-3xl font-bold text-center">

            Asset Management

        </h1>

        <p class="text-center text-gray-500 mt-2">

            Sign in to continue

        </p>

        <form
            action="{{ route('login') }}"
            method="POST"
            class="mt-8 space-y-5">

            @csrf

            <div>

                <label class="block mb-2">

                    Email

                </label>

                <input
                    type="email"
                    name="email"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2">

            </div>

            <div>

                <label class="block mb-2">

                    Password

                </label>

                <input
                    type="password"
                    name="password"
                    class="w-full rounded-lg border border-gray-300 px-4 py-2">

            </div>

            <button
                class="w-full bg-blue-600 hover:bg-blue-700 text-white rounded-lg py-3">

                Login

            </button>

        </form>

    </div>

</div>

@endsection