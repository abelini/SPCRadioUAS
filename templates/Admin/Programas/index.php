<?php

use SPC\Enum\PTY;

/**
 * @var ResultSet<Programa> $programas
 */

?>
<div class="page-header">
    <h5><i class="fa-solid fa-radio"></i> Programas</h5>
</div>

<?= $this->Form->create(null, ['url' => ['action' => 'switchOnAirStatus'], 'type' => 'post']) ?>

<div class="content-card">
    <div class="toolbar" style="margin-bottom: 12px">
        <?= $this->Form->button(
            '<i class="fa-solid fa-toggle-off"></i> Selecciona programas',
            ['name' => 'target', 'value' => '', 'id' => 'toggle-btn', 'class' => 'btn btn-sm', 'disabled' => true, 'escapeTitle' => false]
        ) ?>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th><input type="checkbox" id="select-all"></th>
                <th>ID</th>
                <th>Nombre</th>
                <th>Logo</th>
                <th>Categoría</th>
                <th>PTY</th>
                <th>PTN</th>
                <th>Horario</th>
                <th>Conducción</th>
                <th>Producción</th>
                <th>Productor coordinador</th>
                <th>Reportable</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($programas as $programa): ?>
                <tr>
                    <td><?= $this->Form->checkbox('ids[]', [
                            'value' => $programa->ID,
                            'class' => 'programa-checkbox',
                            'data-out-of-air' => $programa->outOfAir ? 'true' : 'false',
                            'label' => false,
                            'hiddenField' => false,
                        ]) ?></td>
                    <td><?= $programa->ID ?></td>
                    <td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background-color:<?= $programa->outOfAir ? '#e74c3c' : '#2ecc71' ?>;margin-right:6px" title="<?= $programa->outOfAir ? 'Fuera del aire' : 'Al aire' ?>"></span><?= $this->Html->link($programa->name, ['action' => 'edit', $programa->ID]) ?></td>
                    <td><?= $programa->image ? '<i class="fa-regular fa-image"></i>' : '' ?></td>
                    <td><?= $programa->hasValue('categoria') ? $programa->categoria->name : 'Sin categoría' ?></td>
                    <td><?= PTY::tryFrom($programa->pty)->name ?></td>
                    <td><?= $programa->ptn ?? '—' ?></td>
                    <td><?= $programa->horaInicio ?> <i class="fa-solid fa-arrow-right-long"></i> <?= $programa->horaFin ?>
                    </td>
                    <td><?= $programa->conduccion ?></td>
                    <td><?= $programa->produccion ?></td>
                    <td><?= $programa->hasValue('coordinador') ? $programa->coordinador->name : '—' ?></td>
                    <td><?= $programa->isReportable() ? 'Sí' : 'No' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?= $this->Form->end() ?>

    <div class="pagination-counter">
        <?= $this->Paginator->counter('Página {{page}} de {{pages}}. Mostrando {{current}} resultados de un total de {{count}}') ?>
    </div>

    <div class="pagination">
        <?= $this->Paginator->first('<i class="fa-solid fa-angles-left"></i>', ['escape' => false]) ?>
        <?= $this->Paginator->prev('<i class="fa-solid fa-angle-left"></i>', ['escape' => false]) ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next('<i class="fa-solid fa-angle-right"></i>', ['escape' => false]) ?>
        <?= $this->Paginator->last('<i class="fa-solid fa-angles-right"></i>', ['escape' => false]) ?>
    </div>
</div>

<?= $this->Html->link('<i class="fa-solid fa-plus"></i>', ['action' => 'add'], ['class' => 'btn-circle', 'escape' => false]) ?>

<script>
    function updateToggleBtn() {
        var checked = document.querySelectorAll('.programa-checkbox:checked');
        var btn = document.getElementById('toggle-btn');
        if (checked.length === 0) {
            btn.disabled = true;
            btn.value = '';
            btn.innerHTML = '<i class="fa-solid fa-toggle-off"></i> Selecciona programas';
            return;
        }
        btn.disabled = false;
        var out = checked[0].getAttribute('data-out-of-air') === 'true';
        btn.value = out ? 'false' : 'true';
        btn.innerHTML = out ?
            '<i class="fa-solid fa-arrow-up"></i> Enviar al aire' :
            '<i class="fa-solid fa-arrow-down"></i> Sacar del aire';
    }
    document.getElementById('select-all').addEventListener('change', function() {
        document.querySelectorAll('.programa-checkbox').forEach(function(cb) {
            cb.checked = this.checked;
        }, this);
        updateToggleBtn();
    });
    document.querySelector('.content-card').addEventListener('change', function(e) {
        if (e.target.classList.contains('programa-checkbox')) updateToggleBtn();
    });
</script>