<div class="page-header">
    <h5><i class="fa-solid fa-tv"></i> Programas de <?= $persona->fullname ?></h5>
</div>

<div class="form-container">
    <?= $this->Form->create($persona) ?>

    <div class="form-group">
        <?= $this->Form->label('programas._ids', 'Programas en los que participa') ?>
        <?= $this->Form->control('programas._ids', ['options' => $programas, 'label' => false, 'class' => 'form-control', 'size' => $programas->count()]) ?>
    </div>

    <div class="actions-bar">
        <?= $this->Form->button('<i class="fa-solid fa-check"></i> Guardar', ['escapeTitle' => false]) ?>
        <?= $this->Html->link('<i class="fa-solid fa-forward"></i> Omitir por ahora', ['controller' => 'Usuarios', 'action' => 'index'], ['class' => 'btn btn-outlined', 'escapeTitle' => false]) ?>
    </div>

    <?= $this->Form->end() ?>
</div>