<?php

namespace App\Services;

use App\Models\Usuario;
use DomainException;

class GeneracionConsultaService
{
    public function __construct(private GeminiSqlService $gemini, private EsquemaService $esquemas,
        private ConsultasService $consultas, private ValidadorConsultaService $validador,
        private EjecucionConsultaService $ejecucion) {}

    public function disponible(): bool
    {
        return $this->gemini->disponible();
    }

    public function registrar(Usuario $usuario, int $fuenteId, string $pregunta): ?int
    {
        $contexto = $this->esquemas->contextoConsulta($usuario, $fuenteId);
        if ($contexto === null) {
            return null;
        }
        $registro = ['metodo_ia' => GeminiSqlService::METODO];
        if (!$contexto['tablas']) {
            $registro += ['estado' => 'Rechazada', 'validacion' => 'No aplica',
                'mensaje' => 'La fuente no tiene tablas y campos autorizados. Solicita al administrador que configure su esquema.'];
            return $this->consultas->guardar($usuario, $fuenteId, $pregunta, ejecucion: $registro);
        }

        $registro['modelo_ia'] = $this->gemini->modelo();
        $inicio = hrtime(true);
        try {
            $resultado = $this->gemini->generar($pregunta, $contexto);
            $registro['modelo_ia'] = $resultado['modelo'];
            $registro['sql'] = $resultado['sql'];
            $registro['estado'] = $resultado['sql'] !== null ? 'Pendiente' : 'Rechazada';
            $registro['validacion'] = $resultado['sql'] !== null ? 'Pendiente' : 'No aplica';
            $registro['mensaje'] = $resultado['motivo'];
        } catch (DomainException $error) {
            $registro += ['estado' => 'Error', 'validacion' => 'No aplica', 'mensaje' => $error->getMessage()];
        }
        $registro['duracion_generacion_ms'] = (int) round((hrtime(true) - $inicio) / 1000000);
        if (isset($registro['sql'])) {
            $registro = array_replace($registro, $this->validador->validar($usuario, $fuenteId, $registro['sql']));
        }

        // La consulta se conserva antes de ejecutar. Si la ejecución se interrumpe, puede reanudarse desde el historial.
        $id = $this->consultas->guardar($usuario, $fuenteId, $pregunta, ejecucion: $registro);
        if ($id !== null && $registro['validacion'] === 'Valida') {
            $this->ejecucion->ejecutar($usuario, $id);
        }
        return $id;
    }
}
