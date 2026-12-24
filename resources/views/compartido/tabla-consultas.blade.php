@if(!$registros)
    <p>{{ $vacio }}</p>
@else
    <div class="tabla-contenedor espacio-superior">
        <table>
            <caption>{{ $leyenda }}</caption>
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
                @foreach($registros as $registro)
                    <tr>
                        <td class="pregunta-registrada">{{ $registro['pregunta_usuario'] }}</td>
                        <td>{{ $registro['fuente'] }}</td>
                        <td>{!! $registro['tipo'] === 'ejemplo'
                            ? ($registro['estado_validacion'] === 'No aplica' ? 'Ejemplo' : 'Lectura') : 'Pregunta' !!}</td>
                        <td>{{ \App\Services\ConsultasService::etiquetaEstado($registro) }}</td>
                        <td>{!! \App\Services\ConsultasService::fecha($registro['fecha_consulta']) !!}</td>
                        <td><a href="detalle-consulta.php?consulta={!! (int) $registro['id'] !!}">Ver detalle</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
