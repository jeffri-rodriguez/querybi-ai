<?php

namespace App\Services;

use DomainException;

/** Analizador de un subconjunto explícito de SELECT de MySQL y MariaDB. */
class AnalizadorSqlLectura
{
    private const PALABRAS_RESERVADAS = [
        'SELECT', 'DISTINCT', 'FROM', 'AS', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'OUTER', 'CROSS', 'NATURAL', 'STRAIGHT_JOIN',
        'ON', 'USING', 'WHERE', 'GROUP', 'BY', 'HAVING', 'ORDER', 'ASC', 'DESC', 'LIMIT', 'OFFSET',
        'AND', 'OR', 'XOR', 'NOT', 'IS', 'NULL', 'TRUE', 'FALSE', 'LIKE', 'IN', 'BETWEEN', 'DIV', 'MOD',
        'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'INTERVAL', 'DAY', 'WEEK', 'MONTH', 'QUARTER', 'YEAR', 'HOUR', 'MINUTE', 'SECOND',
        'UNION', 'INTERSECT', 'EXCEPT', 'WITH', 'RECURSIVE', 'OVER', 'WINDOW', 'INTO', 'OUTFILE', 'DUMPFILE',
        'FOR', 'UPDATE', 'LOCK', 'SHARE', 'PROCEDURE', 'INSERT', 'DELETE', 'REPLACE', 'DROP', 'ALTER',
        'CREATE', 'TRUNCATE', 'CALL', 'SET', 'SHOW', 'EXPLAIN', 'USE', 'GRANT', 'REVOKE', 'ALL',
        'DISTINCTROW', 'LOW_PRIORITY', 'HIGH_PRIORITY', 'SQL_CALC_FOUND_ROWS', 'SQL_SMALL_RESULT', 'SQL_BIG_RESULT',
        'SQL_BUFFER_RESULT', 'SQL_NO_CACHE', 'SQL_CACHE', 'PARTITION', 'INDEX', 'KEY', 'FORCE', 'IGNORE',
        'CURRENT_USER', 'SESSION_USER', 'SYSTEM_USER', 'CURRENT_DATE', 'CURRENT_TIME', 'CURRENT_TIMESTAMP',
        'LOCALTIME', 'LOCALTIMESTAMP', 'DEFAULT', 'VALUES',
    ];

    // Solo funciones incorporadas de cálculo, agregación, fecha y texto.
    // El par indica los números mínimo y máximo de argumentos.
    private const FUNCIONES = [
        'COUNT' => [1, 64], 'SUM' => [1, 1], 'AVG' => [1, 1], 'MIN' => [1, 1], 'MAX' => [1, 1],
        'STDDEV_POP' => [1, 1], 'STDDEV_SAMP' => [1, 1], 'VAR_POP' => [1, 1], 'VAR_SAMP' => [1, 1],
        'ABS' => [1, 1], 'ROUND' => [1, 2], 'TRUNCATE' => [2, 2], 'CEIL' => [1, 1], 'CEILING' => [1, 1],
        'FLOOR' => [1, 1], 'MOD' => [2, 2], 'POWER' => [2, 2], 'SQRT' => [1, 1],
        'GREATEST' => [2, 64], 'LEAST' => [2, 64], 'COALESCE' => [1, 64], 'IFNULL' => [2, 2],
        'NULLIF' => [2, 2], 'IF' => [3, 3], 'CONCAT' => [1, 64], 'CONCAT_WS' => [2, 64],
        'LOWER' => [1, 1], 'UPPER' => [1, 1], 'TRIM' => [1, 1], 'LTRIM' => [1, 1], 'RTRIM' => [1, 1],
        'LENGTH' => [1, 1], 'CHAR_LENGTH' => [1, 1], 'LEFT' => [2, 2], 'RIGHT' => [2, 2],
        'SUBSTRING' => [2, 3], 'REPLACE' => [3, 3],
        'DATE' => [1, 1], 'YEAR' => [1, 1], 'MONTH' => [1, 1], 'DAY' => [1, 1], 'DAYOFMONTH' => [1, 1],
        'DAYOFWEEK' => [1, 1], 'WEEKDAY' => [1, 1], 'DAYNAME' => [1, 1], 'MONTHNAME' => [1, 1],
        'QUARTER' => [1, 1], 'WEEK' => [1, 2], 'YEARWEEK' => [1, 2], 'DATE_FORMAT' => [2, 2],
        'DATEDIFF' => [2, 2], 'DATE_ADD' => [2, 2], 'DATE_SUB' => [2, 2], 'LAST_DAY' => [1, 1],
        'CURDATE' => [0, 0], 'CURRENT_DATE' => [0, 0], 'NOW' => [0, 1], 'CURRENT_TIMESTAMP' => [0, 1],
    ];

    private const PRIORIDADES = [
        'OR' => 1, 'AND' => 2, '=' => 3, '<>' => 3, '!=' => 3, '<' => 3, '>' => 3, '<=' => 3, '>=' => 3,
        '<=>' => 3, 'LIKE' => 3, 'IN' => 3, 'BETWEEN' => 3, 'IS' => 3,
        '+' => 4, '-' => 4, '*' => 5, '/' => 5, '%' => 5, 'DIV' => 5, 'MOD' => 5,
    ];

    private array $tokens = [];
    private int $posicion = 0;
    private int $profundidad = 0;

    public function analizar(string $sql): array
    {
        $this->tokens = $this->tokenizar($sql);
        $this->posicion = 0;
        $this->profundidad = 0;
        if (!$this->aceptar('SELECT')) {
            throw new DomainException('Solo se permiten consultas SELECT de lectura.');
        }
        $this->aceptar('DISTINCT');
        $seleccion = [];
        do {
            $seleccion[] = ['expresion' => $this->expresion(), 'alias' => $this->alias()];
        } while ($this->aceptar(','));
        $this->exigir('FROM');
        $origen = $this->tabla();
        $uniones = [];
        while ($this->es('JOIN') || $this->es('INNER') || $this->es('LEFT') || $this->es('RIGHT')) {
            if ($this->aceptar('LEFT') || $this->aceptar('RIGHT')) {
                $this->aceptar('OUTER');
            } else {
                $this->aceptar('INNER');
            }
            $this->exigir('JOIN');
            $tabla = $this->tabla();
            $this->exigir('ON');
            $uniones[] = ['tabla' => $tabla, 'condicion' => $this->expresion()];
        }
        $donde = $this->aceptar('WHERE') ? $this->expresion() : null;
        $grupos = [];
        if ($this->aceptar('GROUP')) {
            $this->exigir('BY');
            $grupos = $this->listaExpresiones();
        }
        $habiendo = $this->aceptar('HAVING') ? $this->expresion() : null;
        $orden = [];
        if ($this->aceptar('ORDER')) {
            $this->exigir('BY');
            do {
                $orden[] = $this->expresion();
                $this->aceptar('ASC') || $this->aceptar('DESC');
            } while ($this->aceptar(','));
        }
        $limite = null;
        if ($this->aceptar('LIMIT')) {
            $limite = $this->limite();
            if ($this->aceptar(',')) {
                // LIMIT desplazamiento, cantidad
                $limite = $this->limite();
            } elseif ($this->aceptar('OFFSET')) {
                $this->limite();
            }
        }
        $fin = $this->tokens[$this->posicion - 1]['fin'];
        $this->aceptar(';');
        if ($this->actual() !== null) {
            throw new DomainException('La consulta contiene una sentencia, cláusula o construcción no permitida.');
        }
        return compact('seleccion', 'origen', 'uniones', 'donde', 'grupos', 'habiendo', 'orden', 'limite', 'fin');
    }

    private function tokenizar(string $sql): array
    {
        if ($sql === '' || strlen($sql) > 60000 || preg_match('//u', $sql) !== 1) {
            throw new DomainException('El SQL está vacío, supera el tamaño permitido o contiene caracteres no válidos.');
        }
        // Se permite una sola forma de literal textual: comillas simples y comillas duplicadas como escape.
        // Así su interpretación no depende de los modos ANSI_QUOTES o NO_BACKSLASH_ESCAPES.
        $patron = <<<'REGEX'
            ~\G(?:(?<espacio>[\x20\t\r\n]+)|(?<cadena>'(?:''|[^'\\\x00-\x1F\x7F])*')|(?<identificador>`(?:``|[^`\\\x00-\x1F\x7F])+`)|(?<numero>(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?)|(?<palabra>[\p{L}_][\p{L}\p{N}_$]*)|(?<simbolo><=>|<>|!=|<=|>=|[(),.;=<>+*/%\-]))~u
            REGEX;
        $tokens = [];
        $offset = 0;
        $tipos = ['espacio', 'cadena', 'identificador', 'numero', 'palabra', 'simbolo'];
        while ($offset < strlen($sql)) {
            if (in_array(substr($sql, $offset, 2), ['--', '/*'], true) || $sql[$offset] === '#') {
                throw new DomainException('No se permiten comentarios ni directivas en el SQL.');
            }
            if (preg_match($patron, $sql, $coincidencia, PREG_UNMATCHED_AS_NULL, $offset) !== 1) {
                throw new DomainException('El SQL contiene caracteres o construcciones no permitidos.');
            }
            $inicio = $offset;
            $offset += strlen($coincidencia[0]);
            foreach ($tipos as $tipo) {
                if ($coincidencia[$tipo] === null) {
                    continue;
                }
                if ($tipo === 'numero' && preg_match('/\G[\p{L}\p{N}_$\.]/u', $sql, $resto, 0, $offset) === 1) {
                    throw new DomainException('El SQL contiene un literal numérico ambiguo.');
                }
                if ($tipo !== 'espacio') {
                    $tokens[] = ['tipo' => $tipo, 'valor' => $coincidencia[0], 'inicio' => $inicio, 'fin' => $offset];
                }
                break;
            }
            if (count($tokens) > 3000) {
                throw new DomainException('La consulta supera la complejidad permitida.');
            }
        }
        return $tokens;
    }

    private function actual(int $adelanto = 0): ?array
    {
        return $this->tokens[$this->posicion + $adelanto] ?? null;
    }

    private function es(string $valor, int $adelanto = 0): bool
    {
        $token = $this->actual($adelanto);
        return $token !== null && in_array($token['tipo'], ['palabra', 'simbolo'], true)
            && strtoupper($token['valor']) === $valor;
    }

    private function aceptar(string $valor): bool
    {
        if (!$this->es($valor)) {
            return false;
        }
        $this->posicion++;
        return true;
    }

    private function exigir(string $valor): void
    {
        if (!$this->aceptar($valor)) {
            throw new DomainException('La estructura de la consulta SELECT no es válida o incluye una cláusula no permitida.');
        }
    }

    private function puedeSerIdentificador(): bool
    {
        $token = $this->actual();
        return $token !== null && ($token['tipo'] === 'identificador' || ($token['tipo'] === 'palabra'
            && !in_array(strtoupper($token['valor']), self::PALABRAS_RESERVADAS, true)));
    }

    private function identificador(): string
    {
        if (!$this->puedeSerIdentificador()) {
            throw new DomainException('Se esperaba un nombre de tabla, campo o alias permitido.');
        }
        $token = $this->tokens[$this->posicion++];
        $nombre = $token['tipo'] === 'identificador' ? str_replace('``', '`', substr($token['valor'], 1, -1)) : $token['valor'];
        if ($nombre === '' || mb_strlen($nombre) > 64) {
            throw new DomainException('El SQL contiene un identificador no válido.');
        }
        return $nombre;
    }

    private function alias(): ?string
    {
        return $this->aceptar('AS') || $this->puedeSerIdentificador() ? $this->identificador() : null;
    }

    private function tabla(): array
    {
        $nombre = $this->identificador();
        if ($this->es('.')) {
            throw new DomainException('No se permite consultar nombres de bases de datos ni esquemas externos.');
        }
        return ['nombre' => $nombre, 'alias' => $this->alias() ?? $nombre];
    }

    private function limite(): array
    {
        $token = $this->actual();
        if ($token === null || $token['tipo'] !== 'numero' || !ctype_digit($token['valor']) || strlen($token['valor']) > 18) {
            throw new DomainException('LIMIT y OFFSET deben ser enteros no negativos.');
        }
        $this->posicion++;
        return $token;
    }

    private function listaExpresiones(): array
    {
        $lista = [];
        do {
            $lista[] = $this->expresion();
        } while ($this->aceptar(','));
        return $lista;
    }

    private function operador(): ?array
    {
        if ($this->es('NOT') && ($this->es('IN', 1) || $this->es('LIKE', 1) || $this->es('BETWEEN', 1))) {
            return ['nombre' => 'NOT ' . strtoupper($this->actual(1)['valor']), 'prioridad' => 3, 'tokens' => 2];
        }
        $token = $this->actual();
        if ($token === null || !in_array($token['tipo'], ['palabra', 'simbolo'], true)) {
            return null;
        }
        $nombre = strtoupper($token['valor']);
        return isset(self::PRIORIDADES[$nombre]) ? ['nombre' => $nombre, 'prioridad' => self::PRIORIDADES[$nombre], 'tokens' => 1] : null;
    }

    private function expresion(int $minima = 1): array
    {
        if (++$this->profundidad > 48) {
            throw new DomainException('La consulta supera la profundidad de expresiones permitida.');
        }
        try {
            $izquierda = $this->primaria();
            while (($operador = $this->operador()) !== null && $operador['prioridad'] >= $minima) {
                $this->posicion += $operador['tokens'];
                $nombre = $operador['nombre'];
                $siguiente = $operador['prioridad'] + 1;
                $hijos = [$izquierda];
                if ($nombre === 'IS') {
                    $nombre .= $this->aceptar('NOT') ? ' NOT' : '';
                    if (!$this->aceptar('NULL') && !$this->aceptar('TRUE') && !$this->aceptar('FALSE')) {
                        throw new DomainException('IS solo admite NULL, TRUE o FALSE.');
                    }
                } elseif ($nombre === 'BETWEEN' || $nombre === 'NOT BETWEEN') {
                    $hijos[] = $this->expresion($siguiente);
                    $this->exigir('AND');
                    $hijos[] = $this->expresion($siguiente);
                } elseif ($nombre === 'IN' || $nombre === 'NOT IN') {
                    $this->exigir('(');
                    $hijos = array_merge($hijos, $this->listaExpresiones());
                    $this->exigir(')');
                } else {
                    $hijos[] = $this->expresion($siguiente);
                }
                $izquierda = ['tipo' => 'operador', 'nombre' => $nombre, 'hijos' => $hijos];
            }
            return $izquierda;
        } finally {
            $this->profundidad--;
        }
    }

    private function primaria(): array
    {
        if ($this->aceptar('(')) {
            $expresion = $this->expresion();
            $this->exigir(')');
            return $expresion;
        }
        if ($this->es('+') || $this->es('-') || $this->es('NOT')) {
            $nombre = strtoupper($this->tokens[$this->posicion++]['valor']);
            return ['tipo' => 'operador', 'nombre' => $nombre, 'hijos' => [$this->expresion($nombre === 'NOT' ? 3 : 6)]];
        }
        if ($this->aceptar('CASE')) {
            $hijos = $this->es('WHEN') ? [] : [$this->expresion()];
            $this->exigir('WHEN');
            do {
                $hijos[] = $this->expresion();
                $this->exigir('THEN');
                $hijos[] = $this->expresion();
            } while ($this->aceptar('WHEN'));
            if ($this->aceptar('ELSE')) {
                $hijos[] = $this->expresion();
            }
            $this->exigir('END');
            return ['tipo' => 'case', 'hijos' => $hijos];
        }
        if ($this->aceptar('INTERVAL')) {
            $expresion = $this->expresion(6);
            if (!$this->aceptar('SECOND') && !$this->aceptar('MINUTE') && !$this->aceptar('HOUR')
                && !$this->aceptar('DAY') && !$this->aceptar('WEEK') && !$this->aceptar('MONTH')
                && !$this->aceptar('QUARTER') && !$this->aceptar('YEAR')) {
                throw new DomainException('La unidad de INTERVAL no está permitida.');
            }
            return ['tipo' => 'intervalo', 'hijos' => [$expresion]];
        }
        if ($this->aceptar('NULL') || $this->aceptar('TRUE') || $this->aceptar('FALSE')) {
            return ['tipo' => 'literal'];
        }
        $token = $this->actual();
        if ($token !== null && in_array($token['tipo'], ['numero', 'cadena'], true)) {
            $this->posicion++;
            return ['tipo' => 'literal'];
        }
        if ($token !== null && $token['tipo'] === 'palabra' && $this->es('(', 1)) {
            return $this->funcion();
        }
        if ($this->es('*')) {
            throw new DomainException('Enumera los campos autorizados. Solo se admite el comodín en COUNT(*).');
        }
        $nombre = $this->identificador();
        $tabla = null;
        if ($this->aceptar('.')) {
            $tabla = $nombre;
            $nombre = $this->identificador();
        }
        return ['tipo' => 'columna', 'tabla' => $tabla, 'nombre' => $nombre];
    }

    private function funcion(): array
    {
        $token = $this->tokens[$this->posicion++];
        $nombre = strtoupper($token['valor']);
        if (!isset(self::FUNCIONES[$nombre]) || $token['fin'] !== $this->actual()['inicio']) {
            throw new DomainException('Se detectó una función SQL no autorizada o una invocación ambigua.');
        }
        $this->exigir('(');
        $distinta = $this->aceptar('DISTINCT');
        if ($distinta && !in_array($nombre, ['COUNT', 'SUM', 'AVG', 'MIN', 'MAX'], true)) {
            throw new DomainException('DISTINCT no está permitido en esta función.');
        }
        if (!$distinta && $nombre === 'COUNT' && $this->aceptar('*')) {
            $this->exigir(')');
            return ['tipo' => 'funcion', 'hijos' => []];
        }
        $argumentos = $this->es(')') ? [] : $this->listaExpresiones();
        $this->exigir(')');
        [$minimo, $maximo] = self::FUNCIONES[$nombre];
        if ($nombre === 'COUNT' && !$distinta) {
            $maximo = 1;
        }
        if (count($argumentos) < $minimo || count($argumentos) > $maximo) {
            throw new DomainException('El número de argumentos de una función SQL no es válido.');
        }
        return ['tipo' => 'funcion', 'hijos' => $argumentos];
    }
}
