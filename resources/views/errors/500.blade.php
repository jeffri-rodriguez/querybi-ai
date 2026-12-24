@include('compartido.error', [
    'titulo' => 'Error inesperado',
    'mensaje' => 'No se pudo completar la solicitud. Intenta nuevamente en unos minutos.',
    'destino' => 'presentacion/index.html',
    'textoRegreso' => 'Volver al inicio',
])
