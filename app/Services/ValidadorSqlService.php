<?php

namespace App\Services;

use DomainException;

class ValidadorSqlService
{
    public function validar(string $sql, array $contexto): array
    {
        $consulta = (new AnalizadorSqlLectura())->analizar($sql);
        $permitidas = array_column($contexto['tablas'], null, 'nombre');
        $tablas = [];
        $this->registrarTabla($consulta['origen'], $permitidas, $tablas);
        foreach ($consulta['uniones'] as $union) {
            $this->registrarTabla($union['tabla'], $permitidas, $tablas);
            $this->validarUnion($union['condicion'], $union['tabla']['alias'], $tablas, $contexto['relaciones']);
        }

        $aliases = [];
        foreach ($consulta['seleccion'] as $seleccion) {
            $this->validarExpresion($seleccion['expresion'], $tablas);
            if ($seleccion['alias'] !== null) {
                $alias = strtolower($seleccion['alias']);
                if (isset($aliases[$alias])) {
                    throw new DomainException('La consulta contiene alias de resultados repetidos.');
                }
                $aliases[$alias] = true;
            }
        }
        foreach ([$consulta['donde'], $consulta['habiendo'], ...$consulta['grupos']] as $expresion) {
            if ($expresion !== null) {
                $this->validarExpresion($expresion, $tablas);
            }
        }
        foreach ($consulta['orden'] as $expresion) {
            // ORDER BY resuelve un alias directo de SELECT antes que las columnas físicas.
            // En otras cláusulas se exigen los campos o las expresiones originales.
            if ($expresion['tipo'] === 'columna' && $expresion['tabla'] === null && isset($aliases[strtolower($expresion['nombre'])])) {
                continue;
            }
            $this->validarExpresion($expresion, $tablas);
        }
        return ['limite' => $consulta['limite'], 'fin' => $consulta['fin']];
    }

    /** Autoriza el SQL y conserva su orden y desplazamiento, limitando las filas obtenidas. */
    public function limitar(string $sql, array $contexto, int $maxFilas): string
    {
        $estructura = $this->validar($sql, $contexto);
        $sentencia = substr($sql, 0, $estructura['fin']);
        $limite = $estructura['limite'];
        $cantidad = $maxFilas + 1;
        if ($limite === null) {
            return $sentencia . ' LIMIT ' . $cantidad;
        }
        if ((int) $limite['valor'] > $cantidad) {
            return substr_replace($sentencia, (string) $cantidad, $limite['inicio'], $limite['fin'] - $limite['inicio']);
        }
        return $sentencia;
    }

    private function registrarTabla(array $tabla, array $permitidas, array &$tablas): void
    {
        $nombre = $tabla['nombre'];
        $alias = $tabla['alias'];
        if (!isset($permitidas[$nombre])) {
            throw new DomainException('La consulta hace referencia a una tabla que no está autorizada en la fuente.');
        }
        foreach (array_keys($tablas) as $actual) {
            if (strtolower((string) $actual) === strtolower($alias)) {
                throw new DomainException('Cada tabla de la consulta requiere un alias único.');
            }
        }
        $columnas = array_map('strtolower', array_column($permitidas[$nombre]['columnas'], 'nombre'));
        $tablas[$alias] = ['nombre' => $nombre, 'columnas' => array_fill_keys($columnas, true)];
    }

    private function resolverColumna(array $expresion, array $tablas): array
    {
        $alias = $expresion['tabla'];
        if ($alias === null) {
            if (count($tablas) !== 1) {
                throw new DomainException('Califica cada campo con el nombre o alias de su tabla cuando consultas varias tablas.');
            }
            $alias = (string) array_key_first($tablas);
        }
        $columna = strtolower($expresion['nombre']);
        if (!isset($tablas[$alias]['columnas'][$columna])) {
            throw new DomainException('La consulta contiene un campo o alias de tabla que no está autorizado.');
        }
        return ['alias' => $alias, 'tabla' => $tablas[$alias]['nombre'], 'columna' => $columna];
    }

    private function validarExpresion(array $expresion, array $tablas): void
    {
        $pendientes = [$expresion];
        while ($pendientes) {
            $nodo = array_pop($pendientes);
            if ($nodo['tipo'] === 'columna') {
                $this->resolverColumna($nodo, $tablas);
            }
            foreach ($nodo['hijos'] ?? [] as $hijo) {
                $pendientes[] = $hijo;
            }
        }
    }

    private function validarUnion(array $condicion, string $nuevo, array $tablas, array $relaciones): void
    {
        $pares = [];
        $anterior = null;
        $pendientes = [$condicion];
        while ($pendientes) {
            $nodo = array_pop($pendientes);
            if ($nodo['tipo'] === 'operador' && $nodo['nombre'] === 'AND') {
                foreach ($nodo['hijos'] as $hijo) {
                    $pendientes[] = $hijo;
                }
                continue;
            }
            if ($nodo['tipo'] !== 'operador' || $nodo['nombre'] !== '=' || count($nodo['hijos']) !== 2
                || $nodo['hijos'][0]['tipo'] !== 'columna' || $nodo['hijos'][1]['tipo'] !== 'columna') {
                throw new DomainException('Cada JOIN debe utilizar igualdades entre los campos de una relación autorizada.');
            }
            $izquierda = $this->resolverColumna($nodo['hijos'][0], $tablas);
            $derecha = $this->resolverColumna($nodo['hijos'][1], $tablas);
            if ($izquierda['alias'] === $nuevo) {
                [$izquierda, $derecha] = [$derecha, $izquierda];
            }
            if ($derecha['alias'] !== $nuevo || $izquierda['alias'] === $nuevo
                || ($anterior !== null && $anterior !== $izquierda['alias'])) {
                throw new DomainException('El JOIN debe vincular la tabla nueva con una única tabla previamente incorporada.');
            }
            $anterior = $izquierda['alias'];
            $pares[] = [$izquierda['columna'], $derecha['columna']];
        }
        sort($pares, SORT_REGULAR);
        foreach ($relaciones as $relacion) {
            foreach (['referencia', 'foranea'] as $ladoAnterior) {
                $ladoNuevo = $ladoAnterior === 'referencia' ? 'foranea' : 'referencia';
                $esperados = [];
                foreach ($relacion['pares'] as $par) {
                    if ($par[$ladoAnterior]['tabla'] !== $tablas[$anterior]['nombre'] || $par[$ladoNuevo]['tabla'] !== $tablas[$nuevo]['nombre']) {
                        $esperados = [];
                        break;
                    }
                    $esperados[] = [strtolower($par[$ladoAnterior]['columna']), strtolower($par[$ladoNuevo]['columna'])];
                }
                sort($esperados, SORT_REGULAR);
                if ($esperados && $esperados === $pares) {
                    return;
                }
            }
        }
        throw new DomainException('El JOIN no coincide con una relación autorizada completa de la fuente.');
    }
}
