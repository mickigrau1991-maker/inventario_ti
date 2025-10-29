<?php
require_once '../templates/header.php';

// --- LÓGICA PARA CONSTRUIR LA CONSULTA SQL DINÁMICAMENTE ---
$id_sucursal_usuario = $_SESSION['user_sucursal_id'];

$sql_select = "SELECT 
                    e.id, e.codigo_inventario, e.numero_serie, e.estado, e.fecha_adquisicion,
                    t.nombre AS tipo_nombre, 
                    ma.nombre AS marca_nombre, 
                    mo.nombre AS modelo_nombre, 
                    s.nombre AS sucursal_nombre 
               FROM equipos e 
               JOIN tipos_equipo t ON e.id_tipo_equipo = t.id 
               JOIN marcas ma ON e.id_marca = ma.id 
               JOIN modelos mo ON e.id_modelo = mo.id 
               JOIN sucursales s ON e.id_sucursal = s.id";

$where_clauses = [];
$params = [];
$types = "";

if ($id_sucursal_usuario !== null) {
    $where_clauses[] = "e.id_sucursal = ?";
    $types .= "i";
    $params[] = $id_sucursal_usuario;
}

// Aplicar filtros del formulario GET
$filtro_sucursal = $_GET['sucursal'] ?? '';
$filtro_tipo = $_GET['tipo'] ?? '';
$filtro_marca = $_GET['marca'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
$filtro_codigo = $_GET['codigo_inventario'] ?? ''; // <-- NUEVO
$filtro_serie = $_GET['numero_serie'] ?? ''; // <-- NUEVO

if (!empty($filtro_sucursal) && $id_sucursal_usuario === null) {
    $where_clauses[] = "e.id_sucursal = ?"; $types .= "i"; $params[] = $filtro_sucursal;
}
if (!empty($filtro_tipo)) {
    $where_clauses[] = "e.id_tipo_equipo = ?"; $types .= "i"; $params[] = $filtro_tipo;
}
if (!empty($filtro_marca)) {
    $where_clauses[] = "e.id_marca = ?"; $types .= "i"; $params[] = $filtro_marca;
}
if (!empty($filtro_estado)) {
    $where_clauses[] = "e.estado = ?"; $types .= "s"; $params[] = $filtro_estado;
}
if (!empty($filtro_fecha_desde)) {
    $where_clauses[] = "e.fecha_adquisicion >= ?"; $types .= "s"; $params[] = $filtro_fecha_desde;
}
if (!empty($filtro_fecha_hasta)) {
    $where_clauses[] = "e.fecha_adquisicion <= ?"; $types .= "s"; $params[] = $filtro_fecha_hasta;
}
// --- INICIO: LÓGICA PARA NUEVOS FILTROS ---
if (!empty($filtro_codigo)) {
    $where_clauses[] = "e.codigo_inventario LIKE ?"; $types .= "s"; $params[] = "%" . $filtro_codigo . "%";
}
if (!empty($filtro_serie)) {
    $where_clauses[] = "e.numero_serie LIKE ?"; $types .= "s"; $params[] = "%" . $filtro_serie . "%";
}
// --- FIN: LÓGICA PARA NUEVOS FILTROS ---

if (!empty($where_clauses)) {
    $sql_select .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql_select .= " ORDER BY e.id DESC";

$stmt = $conexion->prepare($sql_select);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();

// Cargar catálogos para los dropdowns de filtros
$sucursales = $conexion->query("SELECT * FROM sucursales WHERE estado = 'Activo' ORDER BY nombre");
$tipos = $conexion->query("SELECT * FROM tipos_equipo WHERE estado = 'Activo' ORDER BY nombre");
$marcas = $conexion->query("SELECT * FROM marcas WHERE estado = 'Activo' ORDER BY nombre");
?>

<h1 class="h2 mb-3">Gestión de Equipos</h1>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-funnel-fill"></i> Filtros y Reportes</div>
    <div class="card-body">
        <form action="equipos.php" method="GET">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Código de Inventario</label>
                    <input type="text" class="form-control form-control-sm" name="codigo_inventario" value="<?php echo htmlspecialchars($filtro_codigo); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Número de Serie</label>
                    <input type="text" class="form-control form-control-sm" name="numero_serie" value="<?php echo htmlspecialchars($filtro_serie); ?>">
                </div>
                <?php if ($id_sucursal_usuario === null): ?>
                <div class="col-md-3"><label class="form-label">Sucursal</label><select class="form-select form-select-sm" name="sucursal"><option value="">Todas</option><?php while($s = $sucursales->fetch_assoc()) { echo "<option value='{$s['id']}' ".($filtro_sucursal == $s['id'] ? 'selected' : '').">".htmlspecialchars($s['nombre'])."</option>"; } ?></select></div>
                <?php endif; ?>
                <div class="col-md-3"><label class="form-label">Tipo de Equipo</label><select class="form-select form-select-sm" name="tipo"><option value="">Todos</option><?php while($t = $tipos->fetch_assoc()) { echo "<option value='{$t['id']}' ".($filtro_tipo == $t['id'] ? 'selected' : '').">".htmlspecialchars($t['nombre'])."</option>"; } ?></select></div>
                <div class="col-md-3"><label class="form-label">Marca</label><select class="form-select form-select-sm" name="marca"><option value="">Todas</option><?php while($m = $marcas->fetch_assoc()) { echo "<option value='{$m['id']}' ".($filtro_marca == $m['id'] ? 'selected' : '').">".htmlspecialchars($m['nombre'])."</option>"; } ?></select></div>
                <div class="col-md-3"><label class="form-label">Estado</label><select class="form-select form-select-sm" name="estado"><option value="">Todos</option><option value="Disponible" <?php if($filtro_estado == 'Disponible') echo 'selected'; ?>>Disponible</option><option value="Asignado" <?php if($filtro_estado == 'Asignado') echo 'selected'; ?>>Asignado</option><option value="En Reparacion" <?php if($filtro_estado == 'En Reparacion') echo 'selected'; ?>>En Reparación</option><option value="De Baja" <?php if($filtro_estado == 'De Baja') echo 'selected'; ?>>De Baja</option></select></div>
                <div class="col-md-3"><label class="form-label">Fecha Adquisición (Desde)</label><input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?php echo htmlspecialchars($filtro_fecha_desde); ?>"></div>
                <div class="col-md-3"><label class="form-label">Fecha Adquisición (Hasta)</label><input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?php echo htmlspecialchars($filtro_fecha_hasta); ?>"></div>
                
                <div class="col-md-12 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm me-2">Filtrar</button>
                    <a href="equipos.php" class="btn btn-secondary btn-sm">Limpiar</a>
                </div>
            </div>
        </form>
        <hr>
        <div class="d-flex gap-2">
            <button id="export-excel" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Excel</button>
            <button id="export-pdf" class="btn btn-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
            <button id="export-print" class="btn btn-info"><i class="bi bi-printer"></i> Imprimir</button>
        </div>
    </div>
</div>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4">Inventario Actual</h2>
    <a href="equipo_agregar.php" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Registrar Nuevo Equipo</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tabla-equipos" class="table table-striped table-hover" style="width:100%">
                <thead>
                    <tr>
                        <?php if ($id_sucursal_usuario === null) echo '<th>Sucursal</th>'; ?>
                        <th>Código</th><th>Tipo</th><th>Marca / Modelo</th><th>N/S</th><th>Fecha Adquisición</th><th>Estado</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado && $resultado->num_rows > 0): ?>
                        <?php while ($equipo = $resultado->fetch_assoc()): ?>
                            <tr>
                                <?php if ($id_sucursal_usuario === null) echo '<td>' . htmlspecialchars($equipo['sucursal_nombre']) . '</td>'; ?>
                                <td><?php echo htmlspecialchars($equipo['codigo_inventario']); ?></td>
                                <td><?php echo htmlspecialchars($equipo['tipo_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($equipo['marca_nombre'] . ' ' . $equipo['modelo_nombre']); ?></td>
                                <td><?php echo htmlspecialchars($equipo['numero_serie']); ?></td>
                                <td><?php echo $equipo['fecha_adquisicion'] ? date('d/m/Y', strtotime($equipo['fecha_adquisicion'])) : 'N/A'; ?></td>
                                <td><span class="badge bg-<?php echo ($equipo['estado'] == 'Disponible' ? 'success' : ($equipo['estado'] == 'Asignado' ? 'warning text-dark' : 'info text-dark')); ?>"><?php echo htmlspecialchars($equipo['estado']); ?></span></td>
                                <td><a href="equipo_editar.php?id=<?php echo $equipo['id']; ?>" class="btn btn-warning btn-sm" title="Editar"><i class="bi bi-pencil"></i></a></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var table = $('#tabla-equipos').DataTable({
        "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" },
        "dom": 'rt<"d-flex justify-content-between"ip>',
        "buttons": [ 'excelHtml5', 'pdfHtml5', 'print' ]
    });
    $('#export-excel').on('click', function() { table.button('.buttons-excel').trigger(); });
    $('#export-pdf').on('click', function() { table.button('.buttons-pdf').trigger(); });
    $('#export-print').on('click', function() { table.button('.buttons-print').trigger(); });
});
</script>

<?php require_once '../templates/footer.php'; ?>