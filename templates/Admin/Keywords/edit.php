<div class="content">

    <div class="page-header">
        <h5><i class="fa-solid fa-key"></i> Editar palabras clave de <?= $keyword->programa->name ?></h5>
    </div>

    <div class="form-container">
        <?= $this->Form->create($keyword) ?>

        <?= $this->Form->label('Programa') ?>
        <?= $this->Form->control('ProgramaID', ['options' => $programas, 'label' => false]) ?>

        <?= $this->Form->label('Palabras clave (separadas por coma)') ?>
        <?= $this->Form->control('keywords', ['label' => false, 'type' => 'textarea']) ?>

        <?= $this->Form->button(__('Actualizar'), ['class' => 'btn']) ?>

        <?= $this->Form->end() ?>
    </div>
</div>
