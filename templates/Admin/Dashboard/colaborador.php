<div class="page-header">
    <h5><i class="fa-solid fa-radio"></i> Mis programas</h5>
</div>

<div class="content-card">
    <?php if ($programas->count() > 0): ?>
        <div class="row">
            <?php foreach ($programas as $programa): ?>
                <div class="col-md-2">
                    <article class="programa-card">
                        <?= $this->Html->link(
                            $this->Html->image($programa->image_url, [
                                'class' => 'programa-card-image',
                                'alt' => $programa->name,
                            ]),
                            ['controller' => 'Programas', 'action' => 'view', $programa->ID],
                            ['escape' => false]
                        ) ?>
                        <h4 class="programa-card-title">
                            <?= $this->Html->link($programa->name, ['controller' => 'Programas', 'action' => 'view', $programa->ID]) ?>
                        </h4>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <p><i class="fa-solid fa-circle-info"></i> No tienes programas asignados. Contacta a la administración si crees que falta alguno.</p>
        </div>
    <?php endif; ?>
</div>

<?php if ($programas->count() > 0): ?>
    <div class="page-header">
        <h5><i class="fa-solid fa-table-list"></i> Registro de temas/invitados</h5>
    </div>

    <div class="content-card">
        <?php foreach ($programas as $programa): ?>
            <div class="table-responsive temas-tabla">
                <h5><?= $programa->name ?></h5>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tema</th>
                            <th>Invitados</th>
                            <th>Cargo invitado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($programa->temas)): ?>
                            <?php foreach ($programa->temas as $tema): ?>
                                <tr>
                                    <td><?= $tema->fecha?->i18nFormat("d 'de' MMMM 'de' YYYY") ?></td>
                                    <td><?= $tema->tema ?></td>
                                    <td><?= $tema->invitados ?></td>
                                    <td><?= $tema->cargo_invitado ?></td>
                                    <td class="actions">
                                        <?= $this->Html->link('<i class="fa-solid fa-pen-to-square"></i>', ['controller' => 'TemasProgramas', 'action' => 'edit', $tema->ID], ['escape' => false, 'title' => 'Editar tema']) ?>
                                        <?= $this->Form->postLink('<i class="fa-solid fa-trash-can"></i>', ['controller' => 'TemasProgramas', 'action' => 'delete', $tema->ID], ['escape' => false, 'class' => 'action-delete', 'title' => 'Eliminar tema', 'confirm' => '¿Eliminar este tema?']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">Sin temas registrados.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
