<div class="content">
    <div class="page-header">
        <h5>Palabras clave por programa</h5>
    </div>

    <div class="content-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Programa</th>
                    <th>Palabras clave</th>
                    <th class="actions">Acciones</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($keywords as $keyword): ?>
                    <tr>
                        <td><?= $keyword->hasValue('programa') ? $this->Html->link($keyword->programa->name, ['action' => 'edit', $keyword->ID]) : '' ?></td>
                        <td><?= $keyword->keywords ?></td>
                        <td class="actions">
                            <?= $this->Html->link('<i class="fa-solid fa-pen-to-square"></i>', ['action' => 'edit', $keyword->ID], ['escape' => false]) ?>
                            <?= $this->Form->postLink('<i class="fa-solid fa-trash-can"></i>', ['action' => 'delete', $keyword->ID], ['escape' => false, 'class' => 'action-delete', 'confirm' => '¿Eliminar estas palabras clave?']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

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

        <?= $this->Html->link('<i class="fa-solid fa-plus"></i>', ['action' => 'add'], ['class' => 'btn-circle', 'escape' => false]) ?>
    </div>
</div>
