@props(['alt' => 'Logo MeuMotor'])

<img src="{{ asset('images/minha-logo.png') }}" alt="{{ $alt }}" {{ $attributes->except('alt') }}>
