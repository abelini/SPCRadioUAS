<?php
/**
 * Reporte PDF de estadísticas de streaming.
 *
 * @var \Cake\I18n\DateTime $from
 * @var \Cake\I18n\DateTime $to
 * @var array<string, mixed> $report
 */

$this->assign('title', 'Estadísticas del Streaming');

$period = $from->i18nFormat("d 'de' MMMM 'de' yyyy") . ' a ' . $to->i18nFormat("d 'de' MMMM 'de' yyyy");

$sections = [
    [
        'title' => 'Dominios principales',
        'note' => 'Los dominios listados son servicios externos que utilizan el stream de Radio UAS para difusión a través de sus propios sitios web.',
        'label' => 'Dominio',
        'rows' => array_map(
            fn (array $row): array => ['name' => (string)$row['referer'], 'total' => (int)$row['total']],
            $report['topDomains']
        ),
    ],
    [
        'title' => 'Aplicaciones principales',
        'note' => 'Las aplicaciones listadas son servicios externos que utilizan el stream de Radio UAS para difusión a través de sus propias aplicaciones. Esto incluye la aplicación móvil de Radio UAS para Android®.',
        'label' => 'Aplicación',
        'rows' => array_map(
            fn (array $row): array => ['name' => (string)$row['identified'], 'total' => (int)$row['total']],
            $report['topApps']
        ),
    ],
    [
        'title' => 'Ciudades en México',
        'note' => '',
        'label' => 'Ciudad',
        'rows' => array_map(
            fn (array $row): array => ['name' => (string)$row['city'], 'total' => (int)$row['total']],
            $report['topCities']
        ),
    ],
    [
        'title' => 'Países con más conexiones',
        'note' => '',
        'label' => 'País',
        'rows' => array_map(
            fn (array $row): array => ['name' => (string)$row['country'], 'total' => (int)$row['total']],
            $report['topCountries']
        ),
    ],
];
?>
<h1 class="report-title">Estadísticas del Streaming de Radio UAS</h1>
<p class="report-period">Reporte correspondiente a <?= $period ?></p>
<hr class="rule">

<div class="intro">
    <p>Las cantidades mostradas son el total de conexiones realizadas al stream de Radio UAS en el periodo indicado.</p>
    <p>Este número representa el total de veces que el stream fue solicitado por los usuarios utilizando el reproductor de Radio UAS, o algún otro servicio externo como TuneIn®, Alexa®, etc.</p>
    <p>Las cantidades incluyen las conexiones a las diferentes frecuencias FM (Audio MP3) y al canal de TV (Video HLS).</p>
</div>

<table class="kpi-strip">
    <tr>
        <td>
            <span class="kpi-label">Total conexiones</span>
            <span class="kpi-value"><?= number_format((int)$report['totals']['total']) ?></span>
        </td>
        <td>
            <span class="kpi-label">Audio MP3</span>
            <span class="kpi-value"><?= number_format((int)$report['totals']['audio']) ?></span>
        </td>
        <td>
            <span class="kpi-label">Video HLS</span>
            <span class="kpi-value"><?= number_format((int)$report['totals']['video']) ?></span>
        </td>
    </tr>
</table>

<table class="cards">
    <?php foreach (array_chunk($sections, 2) as $pair): ?>
        <tr>
            <?php foreach ($pair as $section): ?>
                <td>
                    <div class="card">
                        <h3 class="card-title"><?= $section['title'] ?></h3>
                        <?php if ($section['note'] !== ''): ?>
                            <p class="card-note"><?= $section['note'] ?></p>
                        <?php endif; ?>
                        <table class="data">
                            <thead>
                                <tr>
                                    <th class="idx">#</th>
                                    <th><?= $section['label'] ?></th>
                                    <th class="num">Conexiones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($section['rows'] === []): ?>
                                    <tr>
                                        <td colspan="3" class="empty">Sin datos en el período</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($section['rows'] as $index => $row): ?>
                                        <tr>
                                            <td class="idx"><?= $index + 1 ?></td>
                                            <td><?= $row['name'] ?></td>
                                            <td class="num"><?= number_format($row['total']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
</table>
