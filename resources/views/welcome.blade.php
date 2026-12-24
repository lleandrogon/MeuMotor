<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8f8f6">
    <title>{{ config('app.name', 'MeuMotor') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/minha-logo.png') }}">
    @fluxAppearance
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/welcome.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components/dark-mode.css') }}">
</head>
<body class="welcome-page">
    <div class="shell">
        <header class="topbar">
            <a class="brand" href="{{ url('/') }}" aria-label="{{ config('app.name', 'MeuMotor') }} - início">
                <img src="{{ asset('images/minha-logo.png') }}" alt="">
                <span>Meu<em>Motor</em></span>
            </a>

            <nav class="nav" aria-label="Navegação principal">
                @auth
                    <a class="nav-link" href="{{ url('/dashboard') }}">Painel</a>
                    <a class="button" href="{{ url('/dashboard') }}">Acessar painel <span aria-hidden="true">→</span></a>
                @else
                    @if (Route::has('login'))
                        <a class="nav-link" href="{{ route('login') }}">Entrar</a>
                    @endif
                    @if (Route::has('register'))
                        <a class="button" href="{{ route('register') }}">Criar minha conta <span aria-hidden="true">→</span></a>
                    @endif
                @endauth
            </nav>
        </header>

        <main class="hero">
            <section>
                <div class="eyebrow">Seu cuidado automotivo</div>
                <h1>Mais cuidado.<br>Mais estrada<span>.</span></h1>
                <p class="intro">
                    Seu veículo faz parte de cada caminho. Tenha um lugar simples para acompanhar os cuidados e seguir viagem com mais tranquilidade.
                </p>

                <div class="actions">
                    @auth
                        <a class="button" href="{{ url('/dashboard') }}">Ir para meu painel <span aria-hidden="true">→</span></a>
                    @else
                        @if (Route::has('register'))
                            <a class="button" href="{{ route('register') }}">Começar agora <span aria-hidden="true">→</span></a>
                        @endif
                        @if (Route::has('login'))
                            <a class="button secondary" href="{{ route('login') }}">Já tenho uma conta</a>
                        @endif
                    @endauth
                </div>
                <p class="note">Uma experiência feita para quem gosta de cuidar bem do próprio veículo.</p>
            </section>

            <div class="visual" aria-label="Logo MeuMotor: carro esportivo dentro de um escudo">
                <img class="car-logo" src="{{ asset('images/minha-logo.png') }}" alt="Carro esportivo preto e vermelho dentro de um escudo">
                <div class="badge">
                    <span class="badge-mark" aria-hidden="true">✓</span>
                    <span><strong>Seu veículo, bem cuidado</strong><small>O próximo passo começa aqui</small></span>
                </div>
            </div>
        </main>

        <footer class="bottom">
            <span><strong>MeuMotor</strong> · Cuidado que acompanha você.</span>
            <span>Feito para seguir em frente <span aria-hidden="true">↗</span></span>
        </footer>
    </div>
@fluxScripts
</body>
</html>
