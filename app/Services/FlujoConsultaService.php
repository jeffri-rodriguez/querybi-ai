<?php

namespace App\Services;

use App\Models\Usuario;
use DomainException;

class FlujoConsultaService
{
    public function __construct(private ConsultasService $consultas, private FuentesService $fuentes,
        private LecturaService $lecturas, private GeneracionConsultaService $generacion,
        private ValidadorConsultaService $validador) {}

    public function iaDisponible(): bool
    {
        return $this->generacion->disponible();
    }

    public function registrar(Usuario $usuario, int $fuenteId, string $pregunta): ?int
    {
        $fuente = $this->fuentes->buscar($usuario, $fuenteId);
        if ($fuente === null || !$fuente['habilitada']) {
            return null;
        }
        if ($this->iaDisponible()) {
            return $this->generacion->registrar($usuario, $fuenteId, $pregunta);
        }
        $ejemplo = $fuenteId === ConsultasService::FUENTE_EJEMPLOS
            ? $this->lecturas->reconocer($pregunta, $this->lecturas->preguntasDisponibles()) : null;
        return $ejemplo === null ? $this->consultas->guardar($usuario, $fuenteId, $pregunta)
            : $this->lecturas->ejecutar($usuario, $ejemplo, $pregunta);
    }

    public function abrir(Usuario $usuario, int $id): array
    {
        return $this->consultas->buscar($usuario, $id)
            ?? throw new DomainException('La consulta solicitada no está disponible en tu historial.', 404);
    }

    public function validarPendiente(Usuario $usuario, int $id): void
    {
        $fila = $this->abrir($usuario, $id);
        if ($fila['metodo_ia'] === null || $fila['sql_generado'] === null
            || $fila['estado'] !== 'Pendiente' || $fila['estado_validacion'] !== 'Pendiente') {
            throw new DomainException('Esta consulta no tiene una validación de IA pendiente.', 409);
        }
        $validacion = $this->validador->validar($usuario, (int) $fila['fuente_id'], $fila['sql_generado']);
        if (!$this->consultas->actualizarValidacion($usuario, $id, $fila['sql_generado'], $validacion)) {
            throw new DomainException('La consulta cambió durante la validación. Vuelve a abrir su detalle.', 409);
        }
    }
}
