<div class="content">

    <div class="page-header">
        <h5><i class="fa-solid fa-table-list"></i> Agregar un tema para programa</h5>
    </div>

    <div class="form-container">
        <?= $this->Form->create($temasPrograma) ?>

        <?= $this->Form->control('ProgramaID', ['options' => $programas, 'label' => 'Programa']) ?>

        <?= $this->Form->control('fecha', ['label' => 'Fecha del episodio', 'type' => 'date']) ?>

        <?= $this->Form->control('tema', ['label' => 'Tema']) ?>

        <?= $this->Form->control('invitados', ['label' => 'Invitados']) ?>

        <?= $this->Form->control('cargo_invitado', ['label' => 'Cargo del invitado']) ?>

        <?= $this->Form->control('tags', ['label' => 'Palabras clave']) ?>

        <?= $this->Form->control('observaciones', ['label' => 'Observaciones', 'type' => 'textarea']) ?>

        <?= $this->Form->button(__('Agregar'), ['class' => 'btn']) ?>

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