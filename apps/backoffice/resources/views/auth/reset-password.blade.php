@extends('auth.layout', ['title' => __('auth.reset_password')])

@section('content')
    <h1>{{ __('auth.reset_password') }}</h1>
    <form method="post" action="{{ url('/reset-password') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">דוא״ל</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username">
        @error('email')<p class="err">{{ $message }}</p>@enderror
        <label for="password">{{ __('auth.new_password') }}</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')<p class="err">{{ $message }}</p>@enderror
        <label for="password_confirmation">{{ __('auth.confirm_password') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        <button type="submit">שמירה</button>
    </form>
@endsection
