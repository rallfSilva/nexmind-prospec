@props(['onDark' => false])
<div {{ $attributes->merge(['class' => 'devby']) }}>
    <span>Desenvolvido por</span>
    <a href="https://nexmind.net.br/" target="_blank" rel="noopener" aria-label="NexMind (abre em nova aba)">
        <x-nexmind-logo :height="22" alt="" :on-dark="$onDark" />
    </a>
</div>
