<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $titre }}</title>
    <style>
        @page { margin: 28px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1d273b; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        .sous-titre { color: #5f6b7c; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { text-align: left; background: #e9ecf1; font-weight: bold; padding: 4px 5px; border: 1px solid #c9d0da; }
        td { padding: 3px 5px; border: 1px solid #dadfe5; vertical-align: top; }
        tbody tr:nth-child(even) td { background: #f6f8fb; }
        .vide { padding: 14px; text-align: center; color: #5f6b7c; }
    </style>
</head>
<body>
    <h1>{{ $titre }}</h1>
    <p class="sous-titre">
        @if($periode){{ ucfirst($periode) }} · @endif{{ count($lignes) }} ligne{{ count($lignes) > 1 ? 's' : '' }} · édité le {{ $genere }}
    </p>
    <table>
        <thead>
            <tr>@foreach($entetes as $e)<th>{{ $e }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse($lignes as $l)
                <tr>@foreach($l as $v)<td>{{ $v }}</td>@endforeach</tr>
            @empty
                <tr><td class="vide" colspan="{{ max(1, count($entetes)) }}">Aucune donnée sur cette période.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
