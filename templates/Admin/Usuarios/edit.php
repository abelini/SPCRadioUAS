<div class="page-header">
    <h5><i class="fa-solid fa-users"></i> Modificar usuario</h5>
</div>

<div class="form-container">
    <?= $this->Form->create($usuario) ?>

    <div class="form-group">
        <?= $this->Form->label('empleado', 'Número de empleado') ?>
        <?= $this->Form->control('empleado', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('username', 'Nombre de usuario') ?>
        <?= $this->Form->control('username', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('name', 'Nombre') ?>
        <?= $this->Form->control('name', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('fullname', 'Nombre completo') ?>
        <?= $this->Form->control('fullname', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('email', 'Correo electrónico') ?>
        <?= $this->Form->control('email', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('base', 'Base') ?>
        <?= $this->Form->control('base', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('photo', 'Foto') ?>
        <?= $this->Form->control('photo', ['label' => false, 'class' => 'form-control']) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->label('permisos._ids', 'Permisos') ?>
        <?= $this->Form->control('permisos._ids', ['options' => $permisos, 'label' => false, 'class' => 'form-control', 'size' => count($permisos)]) ?>
    </div>

    <?php $permisoIds = []; ?>
    <?php foreach ($usuario->permisos as $permiso): ?>
        <?php $permisoIds[] = (int)$permiso->ID; ?>
    <?php endforeach; ?>

    <div class="actions-bar">
        <?= $this->Form->button('<i class="fa-solid fa-check"></i> Guardar', ['escapeTitle' => false]) ?>
        <?php if (in_array(\SPC\Model\Entity\Permiso::COLABORADORES, $permisoIds, true) || in_array(\SPC\Model\Entity\Permiso::PRODUCTORES, $permisoIds, true)): ?>
            <?= $this->Html->link('<i class="fa-solid fa-tv"></i> Asignar programas', ['controller' => 'Programas', 'action' => 'assignCoordination', $usuario->ID], ['class' => 'btn btn-outlined', 'escapeTitle' => false]) ?>
        <?php endif; ?>
        <?= $this->Html->link('<i class="fa-solid fa-xmark"></i> Cancelar', ['action' => 'index'], ['class' => 'btn btn-outlined', 'escapeTitle' => false]) ?>
    </div>

    <?= $this->Form->end() ?>
</div>