<!DOCTYPE html>
<html>

<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->fetch('title') ?></title>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
    <style>
        @page {
            size: Letter;
            margin: 10mm 12mm 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            font-weight: 400;
            color: #1f2328;
            line-height: 1.45;
        }

        .report-logo {
            display: block;
            margin: 0 auto 10px;
            max-width: 20%;
            min-width: 110px;
        }

        .report-title {
            margin: 0;
            text-align: center;
            color: #0c417eff;
            font-size: 16pt;
            font-weight: 700;
        }

        .report-period {
            margin: 2px 0 8px;
            text-align: center;
            font-size: 10pt;
            color: #656d76;
        }

        .rule {
            border: 0;
            border-top: 2px solid #0c417eff;
            margin: 0 0 14px;
        }

        .intro p {
            margin: 0 0 7px;
            font-size: 8.6pt;
            color: #424a53;
        }

        .kpi-strip {
            width: 100%;
            margin: 12px 0 16px;
            border: 1px solid #d8dee4;
            border-radius: 8px;
            border-collapse: separate;
        }

        .kpi-strip td {
            width: 33.33%;
            padding: 10px 8px;
            text-align: center;
        }

        .kpi-strip td+td {
            border-left: 1px solid #d8dee4;
        }

        .kpi-label {
            display: block;
            margin-bottom: 2px;
            font-size: 7.5pt;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #656d76;
        }

        .kpi-value {
            display: block;
            font-size: 16pt;
            font-weight: 700;
            line-height: 1.1;
            color: #0c417eff;
        }

        .cards {
            width: 100%;
            border-collapse: collapse;
        }

        .cards>tbody>tr>td {
            width: 50%;
            padding: 0 0 10px;
            vertical-align: top;
        }

        .cards>tbody>tr>td:first-child {
            padding-right: 5px;
        }

        .cards>tbody>tr>td+td {
            padding-left: 5px;
        }

        .card {
            border: 1px solid #d8dee4;
            border-radius: 8px;
            padding: 10px 12px;
            page-break-inside: avoid;
        }

        .card-title {
            margin: 0 0 6px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eaeef2;
            font-size: 8.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
            color: #1f2328;
        }

        .card-note {
            margin: 0 0 6px;
            font-size: 7.6pt;
            color: #656d76;
        }

        .data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.3pt;
        }

        .data th {
            padding: 3px 2px;
            border-bottom: 1px solid #d8dee4;
            text-align: left;
            font-weight: 700;
        }

        .data td {
            padding: 3px 2px;
            border-bottom: 1px solid #eaeef2;
        }

        .data tr:last-child td {
            border-bottom: 0;
        }

        .data .idx {
            width: 18px;
            color: #656d76;
        }

        .data .num {
            text-align: right;
        }

        .data .empty {
            text-align: center;
            color: #656d76;
            font-style: italic;
        }

        .report-footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #d8dee4;
            text-align: center;
            font-size: 7.5pt;
            color: #656d76;
        }
    </style>
</head>

<body>
    <header>
        <?= $this->Html->image('LogoRolCabinaPDF.png', ['class' => 'report-logo', 'fullBase' => true]) ?>
    </header>
    <main>
        <?= $this->fetch('content') ?>
    </main>
    <footer class="report-footer">
        Generado automáticamente por SPC/StreamManager v<?= $AppVersion ?> &copy; <?= $to->format('Y') ?>
    </footer>
</body>

</html>