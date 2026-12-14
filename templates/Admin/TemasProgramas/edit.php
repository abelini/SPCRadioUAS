<div class="content">

    <div class="page-header">
        <h5><i class="fa-solid fa-table-list"></i> Editar tema del programa <?= $temasPrograma->programa ?></h5>
    </div>

    <div class="form-container">
        <?= $this->Form->create($temasPrograma) ?>

        <?= $this->Form->label('Programa') ?>
        <?= $this->Form->control('ProgramaID', ['options' => $programas, 'label' => false]) ?>

        <?= $this->Form->label('Fecha del episodio') ?>
        <?= $this->Form->control('fecha', ['label' => false, 'type' => 'date']) ?>

        <?= $this->Form->label('Tema') ?>
        <?= $this->Form->control('tema', ['label' => false]) ?>

        <?= $this->Form->label('Invitados') ?>
        <?= $this->Form->control('invitados', ['label' => false]) ?>

        <?= $this->Form->label('Cargo del invitado') ?>
        <?= $this->Form->control('cargo_invitado', ['label' => false]) ?>

        <?= $this->Form->label('Palabras clave') ?>
        <?= $this->Form->control('tags', ['label' => false]) ?>

        <?= $this->Form->label('Observaciones') ?>
        <?= $this->Form->control('observaciones', ['label' => false, 'type' => 'textarea']) ?>

        <?= $this->Form->button(__('Actualizar'), ['class' => 'btn']) ?>

        <?= $this->Form->end() ?>
    </div>

</div>

<script>
    const fechasSiguientesEpisodios = <?= json_encode($nextEpisodeDates) ?>;
    const programaSelect = document.querySelector('select[name="ProgramaID"]');
    const fechaInput = document.querySelector('input[name="fecha"]');

    function precargarFecha() {
        const fecha = fechasSiguientesEpisodios[programaSelect.value];

        if (fecha) {
            fechaInput.value = fecha;
        }
    }

    programaSelect.addEventListener('change', precargarFecha);

    if (!fechaInput.value) {
        precargarFecha();
    }
</script>