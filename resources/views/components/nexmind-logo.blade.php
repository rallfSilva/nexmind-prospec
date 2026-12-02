@props(['height' => 20, 'alt' => 'NexMind', 'onDark' => false])
{{-- Logo NexMind: versão escura em fundos claros, versão clara em fundos escuros e no tema escuro. --}}
@if ($onDark)
    <img src="{{ asset('img/nexmind-logo.png') }}" alt="{{ $alt }}" height="{{ $height }}" {{ $attributes->merge(['class' => 'nx-logo']) }}>
@else
    <img src="{{ asset('img/nexmind-logo-escura.png') }}" alt="{{ $alt }}" height="{{ $height }}" {{ $attributes->merge(['class' => 'nx-logo nx-logo-light-bg']) }}>
    <img src="{{ asset('img/nexmind-logo.png') }}" alt="" aria-hidden="true" height="{{ $height }}" {{ $attributes->merge(['class' => 'nx-logo nx-logo-dark-bg']) }}>
@endif
