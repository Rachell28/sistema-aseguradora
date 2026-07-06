<div class="col-md-4">
    <label class="form-label">Cedula *</label>
    <input name="cedula" class="form-control" required value="<?php echo e($a['cedula']); ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Nombre *</label>
    <input name="nombre" class="form-control" required value="<?php echo e($a['nombre']); ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Apellido *</label>
    <input name="apellido" class="form-control" required value="<?php echo e($a['apellido']); ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Fecha nacimiento *</label>
    <input type="date" name="fecha_nacimiento" class="form-control" required value="<?php echo e($a['fecha_nacimiento']); ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Correo *</label>
    <input type="email" name="email" class="form-control" required value="<?php echo e($a['email']); ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Telefono</label>
    <input name="telefono" class="form-control" value="<?php echo e($a['telefono']); ?>">
</div>
<div class="col-12"><label class="form-label">Direccion</label><textarea name="direccion" class="form-control"><?php echo e($a['direccion']); ?></textarea></div>