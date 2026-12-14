<?php

use SPC\Enum\PTY;

?>
<div class="page-header">
    <h5><i class="fa-solid fa-radio"></i> Programa «<?= $programa ?>»</h5>
</div>

<div class="content-card">
    <div class="row">
        <div class="col-md-9">
            <table class="view-table">
                <tr>
                    <th>Producción</th>
                    <td><?= $programa->produccion ?></td>
                </tr>
                <tr>
                    <th>Conducción</th>
                    <td>
                        <?= $programa->conduccion ?>
                    </td>
                </tr>
                <tr>
                    <th>Categoría</th>
                    <td>
                        <i class="<?= $programa->categoria->icon ?>"></i> <?= $programa->categoria->name ?>
                    </td>
                </tr>
                <tr>
                    <th>Productor coordinador</th>
                    <td><?= $programa->hasValue('coordinador') ? $programa->coordinador->name : 'Sin productor asignado' ?></td>
                </tr>
                <tr>
                    <th>PTY (Program Type)</th>
                    <td><strong><?= PTY::from($programa->pty)->value . ' - ' . PTY::from($programa->pty)->name ?></strong><br />Se muestra en algunos autoestéreos con RDS/RBDS.
                        <?= $this->Html->link('<i class="fa-solid fa-up-right-from-square"></i>', $info_rbds_link, ['escape' => false, 'target' => '_blank', 'class' => 'btn btn-xs btn-link']) ?></td>
                </tr>
                <tr>
                    <th>PTN (Program Type Name)</th>
                    <td><strong><?= h($programa->ptn) ?: '—' ?></strong><br />Se muestra en algunos autoestéreos con RDS/RBDS para sobreescribir el PTY.
                        <?= $this->Html->link('<i class="fa-solid fa-up-right-from-square"></i>', $info_rbds_link, ['escape' => false, 'target' => '_blank', 'class' => 'btn btn-xs btn-link']) ?></td>
                </tr>
                <tr>
                    <th>Horario</th>
                    <td><strong><?= $programa->horaInicio ?> <i class="fa-solid fa-arrow-right-long"></i> <?= $programa->horaFin ?></strong></td>
                </tr>
                <tr>
                    <th>Días</th>
                    <td>
                        <ul>
                            <?php foreach ($programa->dias as $dias): ?>
                                <li><?= $dias->name ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </td>
                </tr>
            </table>
        </div>
        <div class="col-md-3">
            <?php if ($programa->image_url): ?>
                <div style="text-align:center">
                    <img src="<?= h($programa->image_url) ?>" alt="<?= $programa->name ?>" style="max-width:100%;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.3)">
                </div>
            <?php else: ?>
                <div style="text-align:center;padding:40px 0;color:var(--color-faded-silver);border:2px dashed var(--color-border-muted);border-radius:8px">
                    <i class="fa-solid fa-image" style="font-size:3rem;display:block;margin-bottom:8px"></i>
                    Sin imagen
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($programa->reportable): ?>
        <div class="page-subheader">
            <h5><i class="fa-solid fa-chart-simple"></i> Estadísticas del
                <?= $fechaInicial->i18nFormat("d 'de' MMMM 'de' YYYY") ?> a la fecha (<?= $diff ?>)</h5>
        </div>

        <div class="stats-grid">
            <div class="stats-text">
                <p><i class="fa-regular fa-circle-play"></i> Se han registrado <?= $totalReportes ?> emisiones de este programa en las bitácoras de cabina.</p>

                <?php if ($totalReportes > 0): ?>
                    <p><i class="fa-regular fa-circle-check"></i> Este programa tiene un cumplimiento del:
                        <strong><?= $this->Number->toPercentage(($ocurrences['V'] + $ocurrences['G'] + $ocurrences['S']) / $totalReportes, 1, ['multiply' => true]) ?></strong>.
                        El cumplimiento abarca todas las emisiones en vivo, grabadas o justificadamente suspendidas por la Dirección.
                    </p>
                    <p><i class="fa-regular fa-circle-xmark"></i> Solo existen <strong><?= $ocurrences['X'] ?> (<?= $xToWord ?>)</strong> faltas registradas en todo el período.</p>
                <?php endif; ?>
            </div>
            <div>
                <div id="main-chart" class="chart-container"></div>
            </div>
        </div>

        <?php if ($totalReportes > 0): ?>
            <?= $this->Html->script('https://www.gstatic.com/charts/loader.js') ?>
            <script type="text/javascript">
                google.charts.load("current", {
                    packages: ["corechart"]
                });
                google.charts.setOnLoadCallback(drawChart);

                function drawChart() {
                    var data = google.visualization.arrayToDataTable([
                        ["Reporte de programa", "Incidencias en el período"],
                        <?php foreach ($ocurrences as $status => $count): ?>["<?= $statusLongText[$status] ?>", <?= $count ?>],
                        <?php endforeach; ?>
                    ]);

                    var options = {
                        title: "Desglose de reportes del programa",
                        is3D: true,
                        colors: ['#5fed83', 'orange', '#8dd6ff', '#fca5a5'],
                        sliceVisibilityThreshold: 0,
                        backgroundColor: 'transparent',
                        titleTextStyle: {
                            color: '<?= $this->request->getCookie('Theme', 'midday') === 'midnight' ? '#f0f6fc' : '#1f2328' ?>'
                        },
                        legendTextStyle: {
                            color: '<?= $this->request->getCookie('Theme', 'midday') === 'midnight' ? '#f0f6fc' : '#57606a' ?>'
                        }
                    };

                    let chart = new google.visualization.PieChart(document.getElementById("main-chart"));
                    chart.draw(data, options);
                }
            </script>
        <?php endif; ?>
    <?php endif; ?>

</div>