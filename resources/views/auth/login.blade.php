
    <p>admin@gmail.com | customer@gmail.com | supplier@gmail.com | manager@gmail.com | employee@gmail.com </br>pass: root</p>

@extends('layouts.auth')

@section('content')

@section('title', 'Login')
    <h4 class="text-center mb-4">Login to Your Account</h4>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('login.submit') }}" method="POST">
        @csrf

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" class="form-control" autocomplete="username" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            Login
        </button>
    </form>


@endsection


