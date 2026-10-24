@extends('auth.layout', ['title' => __('auth.forgot_password')])

@section('content')
    <h1>{{ __('auth.forgot_password') }}</h1>
    @if (session('status'))
        <p class="ok">{{ session('status') }}</p>
    @endif
    <form method="post" action="{{ url('/forgot-password') }}">
        @csrf
        <label for="email">דוא״ל</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
        @error('email')<p class="err">{{ $message }}</p>@enderror
        <button type="submit">שליחת קישור</button>
    </form>
    <p style="margin-top:16px;font-size:.875rem;"><a href="{{ url('/admin/login') }}">חזרה להתחברות</a></p>
@endsection
