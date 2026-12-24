<div id="{{ $idVisualizacion }}" class="visualizacion-resultado" data-visualizacion="{{ $idVisualizacion }}-datos" hidden></div>
@php
    // JavaScript no puede representar con exactitud enteros mayores a 2^53 - 1.
    $filasVisualizacion = array_map(fn (array $fila) => array_map(
        fn ($valor) => is_int($valor) && ($valor > 9007199254740991 || $valor < -9007199254740991) ? (string) $valor : $valor,
        $fila
    ), $datosVisualizacion['filas']);
@endphp
<script type="application/json" id="{{ $idVisualizacion }}-datos">{!! json_encode([
    'columnas' => $datosVisualizacion['columnas'],
    'filas' => $filasVisualizacion,
    'truncado' => (bool) $datosVisualizacion['truncado'],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
