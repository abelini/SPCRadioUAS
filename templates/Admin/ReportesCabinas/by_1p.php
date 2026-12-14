<div class="page-header" style="display:flex; justify-content:space-between; align-items:center;">
	<h5 style="margin:0;"><i class="fa-solid fa-radio"></i> <?= $programa->name ?>
		<span style="display:block; font-size:0.85em; color: var(--color-ghost-white); margin-top: var(--spacing-4);">
			<?= $start->i18nFormat("d 'de' MMMM YYYY") ?> a <?= $end->i18nFormat("d 'de' MMMM YYYY") ?>
		</span>
	</h5>
	<?= $this->Html->link('<i class="fa-solid fa-print"></i>', ['action' => 'download-report', '?' => $this->request->getQuery()], ['escapeTitle' => false, 'class' => 'btn btn-outlined']) ?>
</div>

<div class="row g-3">
	<div class="col-md-3">
		<p style="color: var(--color-faded-silver);"><i class="fa-solid fa-list-check"></i> Hay
			<?= $totalReportes ?> registros en las bitácoras del período.</p>

		<p style="color: var(--color-faded-silver);"><i class="fa-regular fa-circle-check"></i> Este programa tiene un
			cumplimiento del:
			<strong
				style="color: var(--color-ghost-white);"><?= $this->Number->toPercentage($totalReportes > 0 ? ($ocurrences['V'] + $ocurrences['G'] + $ocurrences['S']) / $totalReportes : 0, 1, ['multiply' => true]) ?></strong>.
		</p>

		<p style="color: var(--color-faded-silver);"><i class="fa-regular fa-circle-xmark"></i> <strong
				style="color: var(--color-ghost-white);"><?= $ocurrences['X'] ?>
				(<?= $xToWord ?>)</strong> faltas registradas.</p>
	</div>

	<div class="col-md-9">
		<div id="main-chart" style="width:100%;height:400px;"></div>
	</div>
</div>

<?php if ($totalReportes > 0): ?>
<script type="text/javascript">
	google.charts.load("current", { packages: ["corechart"] });
	google.charts.setOnLoadCallback(drawChart);
	function drawChart() {
		<?php
		$chartData = [["Reporte de programa", "Incidencias en el período"]];
		foreach ($ocurrences as $status => $count) {
			$chartData[] = [$statusLongText[$status], $count];
		}
		?>
		var data = google.visualization.arrayToDataTable(<?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>);

		var options = {
			title: "Desglose de reportes del programa",
			is3D: true,
			backgroundColor: 'transparent',
			titleTextStyle: { color: '<?= $this->request->getCookie('Theme', 'midday') === 'midnight' ? '#f0f6fc' : '#1f2328' ?>' },
			legendTextStyle: { color: '<?= $this->request->getCookie('Theme', 'midday') === 'midnight' ? '#c9d1d9' : '#57606a' ?>' },
			slices: {
				0: { color: '#3fb950' },
				1: { color: '#d29922' },
				2: { color: '#58a6ff' },
				3: { color: '#f85149' }
			}
		};

		let chart = new google.visualization.PieChart(document.getElementById("main-chart"));
		chart.draw(data, options);
	}
</script>
<?php endif; ?>