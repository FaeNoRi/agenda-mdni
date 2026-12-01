{{--
    Rond du bouton « Avent » (menu flottant et speed dial). Deux habillages dans le même bouton :
    festif (rouge, neige, guirlande) quand le décor de Noël est actif, sobre sinon (html[data-noel] absent ou « off »).
    La pastille (jour du mois) s'affiche tant que la case du jour attend ([data-avent-attente] sur le bouton).
--}}
@props(['taille' => 52, 'jour' => null])
<span class="avr" style="width: {{ $taille }}px; height: {{ $taille }}px;">
    <span class="avr-festif">
        <svg style="position: absolute; left: {{ -$taille * 4 / 52 }}px; top: {{ -$taille * 7 / 52 }}px;" width="{{ $taille * 60 / 52 }}" height="{{ $taille * 62 / 52 }}" viewBox="0 0 60 62" aria-hidden="true">
            <path d="M9 22C10 9 50 9 51 22C48 20 46 24 42 22C39 25 35 21 31 24C27 21 24 25 20 22C17 24 14 21 12 23Z" fill="#fff"/>
            <rect class="avr-flocon" x="14" y="30" width="2" height="2" fill="#fff"/>
            <rect class="avr-flocon avr-b" x="45" y="28" width="2" height="2" fill="#fff"/>
            <rect class="avr-flocon avr-c" x="40" y="26" width="2" height="2" fill="#fff"/>
            <g transform="translate(20.4 20) scale(.8)" stroke="#ffd43b" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5a2.5 2.5 0 0 1 0 5"/></g>
            <path d="M7 40Q30 56 53 40" stroke="#2b8a3e" stroke-width="2.6" fill="none" stroke-linecap="round"/>
            <circle class="avr-lampe" cx="13.9" cy="44.1" r="2.4" fill="#ffd43b"/>
            <circle class="avr-lampe avr-b" cx="23.1" cy="47.3" r="2.4" fill="#a5d8ff"/>
            <circle class="avr-lampe avr-c" cx="30" cy="48" r="2.4" fill="#fff"/>
            <circle class="avr-lampe" cx="36.9" cy="47.3" r="2.4" fill="#b2f2bb"/>
            <circle class="avr-lampe avr-b" cx="46.1" cy="44.1" r="2.4" fill="#ffd43b"/>
        </svg>
    </span>
    <svg class="avr-sobre" width="{{ round($taille * .46) }}" height="{{ round($taille * .46) }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>
    @if($jour)<span class="avr-pastille" aria-hidden="true">{{ $jour }}</span>@endif
</span>
