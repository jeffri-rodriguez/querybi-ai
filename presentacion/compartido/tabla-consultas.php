<?php
if (!defined('QBI_SERVIDOR') || !isset($registros, $leyenda, $vacio)) {
    http_response_code(403);
    exit;
}
?>
<?php if (!$registros): ?>
    <p><?= qbi_texto($vacio) ?></p>
<?php else: ?>
    <div class="tabla-contenedor espacio-superior">
        <table>
            <caption><?= qbi_texto($leyenda) ?></caption>
            <thead>
                <tr>
                    <th scope="col">Pregunta</th>
                    <th scope="col">Fuente</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Detalle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registros as $registro): ?>
                    <tr>
                        <td class="pregunta-registrada"><?= qbi_texto($registro['pregunta_usuario']) ?></td>
                        <td><?= qbi_texto($registro['fuente']) ?></td>
                        <td><?= $registro['tipo'] === 'ejemplo'
                            ? ($registro['estado_validacion'] === 'No aplica' ? 'Ejemplo' : 'Lectura') : 'Pregunta' ?></td>
                        <td><?= qbi_texto(qbi_consultas_etiqueta_estado($registro)) ?></td>
                        <td><?= qbi_consultas_fecha($registro['fecha_consulta']) ?></td>
                        <td><a href="detalle-consulta.php?consulta=<?= (int) $registro['id'] ?>">Ver detalle</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
