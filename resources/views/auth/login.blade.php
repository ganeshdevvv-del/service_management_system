@extends('layouts.auth')

@section('title', 'Login')

@section('content')

    <h2 class="mb-6 text-center text-xl font-semibold text-gray-900">Login to your account</h2>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('login.submit') }}" method="POST" class="space-y-4">
        @csrf

        <label class="block text-sm font-medium text-gray-700">
            Email
            <input
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2
                focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
            >
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Password
            <input
                type="password"
                name="password"
                autocomplete="current-password"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2
                focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
            >
        </label>

        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">
            Log in
        </button>
    </form>
@endsection
