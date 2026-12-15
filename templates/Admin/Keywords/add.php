<div class="content">

    <div class="page-header">
        <h5><i class="fa-solid fa-key"></i> Agregar palabras clave</h5>
    </div>

    <div class="form-container">
        <?= $this->Form->create($keyword) ?>

        <?= $this->Form->control('ProgramaID', ['options' => $programas, 'label' => 'Programa']) ?>

        <?= $this->Form->control('keywords', ['label' => 'Palabras clave (separadas por coma)', 'type' => 'textarea']) ?>

        <?= $this->Form->button(__('Agregar'), ['class' => 'btn']) ?>

        <?= $this->Form->end() ?>
    </div>
</div>
