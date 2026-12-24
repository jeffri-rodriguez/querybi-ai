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
        return $this->registrarConTraza($usuario, $fuenteId, $pregunta, GeminiSqlService::METODO)['id'];
    }

    public function registrarConTraza(Usuario $usuario, int $fuenteId, string $pregunta, string $metodo): array
    {
        if (!isset(GeminiSqlService::METODOS[$metodo])) {
            throw new DomainException('La estrategia de IA no es válida.', 422);
        }
        $contexto = $this->esquemas->contextoConsulta($usuario, $fuenteId);
        if ($contexto === null) {
            return ['id' => null, 'solicitud' => null];
        }
        $registro = ['metodo_ia' => $metodo];
        if (!$contexto['tablas']) {
            $registro += ['estado' => 'Rechazada', 'validacion' => 'No aplica',
                'mensaje' => 'La fuente no tiene tablas y campos autorizados. Solicita al administrador que configure su esquema.'];
            return ['id' => $this->consultas->guardar($usuario, $fuenteId, $pregunta, ejecucion: $registro), 'solicitud' => null];
        }

        $solicitud = $this->gemini->preparar($pregunta, $contexto, $metodo);
        $registro['modelo_ia'] = $solicitud['modelo'];
        $inicio = hrtime(true);
        try {
            $resultado = $this->gemini->generarPreparada($solicitud);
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
        return ['id' => $id, 'solicitud' => $solicitud];
    }
}
