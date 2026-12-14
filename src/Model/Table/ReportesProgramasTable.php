<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Query\UnhydratedSelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\Event\EventInterface;
use Cake\Datasource\EntityInterface;
use Cake\I18n\DateTime;
use ArrayObject;
use Cake\Database\Expression\QueryExpression;
use SPC\Model\Entity\ReportesPrograma;


class ReportesProgramasTable extends Table
{

	public function initialize(array $config): void
	{
		parent::initialize($config);

		$this->setTable('reportes_programas');
		$this->setDisplayField('ID');
		$this->setPrimaryKey('ID');

		$this->belongsTo('ReportesCabinas')
			->setForeignKey('ReporteCabinaID')
			->setProperty('reporte');

		$this->belongsTo('Programas')
			->setForeignKey('programaID');
	}

	/**
	 * Normaliza el status vacío o null a 'V' (en vivo) antes de persistir.
	 */
	public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
	{
		if (empty($data['status'])) {
			$data['status'] = ReportesPrograma::DEFAULT_STATUS;
		}
	}

	/**
	 * Cuenta los reportes de un programa agrupados por status dentro de un rango de fechas.
	 *
	 * La agregación se resuelve en SQL (GROUP BY status); no se hidratan entidades.
	 * El total incluye cualquier status fuera de V/G/S/X, para conservar paridad con el conteo previo en PHP.
	 *
	 * @return array{counts: array<string, int>, total: int}
	 */
	public function getStatusCounts(int $programaID, DateTime $from, DateTime $to): array
	{
		$query = $this->baseStatusCountsQuery($from, $to);
		$query->where(['ReportesProgramas.programaID' => $programaID]);

		return $this->mergeStatusCounts($query->all());
	}

	/**
	 * Cuenta los reportes de todos los programas reportables por status en un rango de fechas.
	 *
	 * Los status vacíos se excluyen, igual que en el reporte por periodo previo.
	 *
	 * @return array{counts: array<string, int>, total: int}
	 */
	public function getPeriodStatusCounts(DateTime $from, DateTime $to): array
	{
		$query = $this->baseStatusCountsQuery($from, $to);
		$query
			->matching('Programas', fn(SelectQuery $q): SelectQuery => $q->where(['Programas.reportable' => true]))
			->where(['ReportesProgramas.status !=' => '']);

		return $this->mergeStatusCounts($query->all());
	}

	/**
	 * Cuenta los reportes de los programas reportables agrupados por programa y status.
	 *
	 * @return array<int, array{counts: array<string, int>, total: int}>
	 */
	public function getStatusCountsByProgram(DateTime $from, DateTime $to): array
	{
		$query = $this->unhydratedFind();
		$query
			->select([
				'programaID' => 'ReportesProgramas.programaID',
				'status' => 'ReportesProgramas.status',
				'total' => $query->func()->count('*'),
			])
			->matching('Programas', fn(SelectQuery $q): SelectQuery => $q->where(['Programas.reportable' => true]))
			->matching('ReportesCabinas.BitacoraCabina', function (SelectQuery $query) use ($from, $to): SelectQuery {
				return $query->where(function (QueryExpression $exp) use ($from, $to): QueryExpression {
					return $exp->between('BitacoraCabina.fecha', $from, $to);
				});
			})
			->where(['ReportesProgramas.status !=' => ''])
			->groupBy(['ReportesProgramas.programaID', 'ReportesProgramas.status']);

		$grouped = [];
		foreach ($query->all() as $row) {
			$grouped[(int)$row['programaID']][] = $row;
		}

		$countsByProgram = [];
		foreach ($grouped as $programaID => $rows) {
			$countsByProgram[$programaID] = $this->mergeStatusCounts($rows);
		}

		return $countsByProgram;
	}

	private function baseStatusCountsQuery(DateTime $from, DateTime $to): UnhydratedSelectQuery
	{
		$query = $this->unhydratedFind()
			->matching('ReportesCabinas.BitacoraCabina', function (SelectQuery $query) use ($from, $to): SelectQuery {
				return $query->where(function (QueryExpression $exp) use ($from, $to): QueryExpression {
					return $exp->between('BitacoraCabina.fecha', $from, $to);
				});
			})
			->groupBy(['ReportesProgramas.status']);

		$query->select([
			'status' => 'ReportesProgramas.status',
			'total' => $query->func()->count('*'),
		]);

		return $query;
	}

	/**
	 * Normaliza filas de conteo por status aplicando los defaults V/G/S/X y sumando el total.
	 *
	 * @param iterable<array<string, mixed>> $rows Filas con claves status y total.
	 * @return array{counts: array<string, int>, total: int}
	 */
	private function mergeStatusCounts(iterable $rows): array
	{
		$counts = ['V' => 0, 'G' => 0, 'S' => 0, 'X' => 0];
		$total = 0;
		foreach ($rows as $row) {
			$status = (string)$row['status'];
			$rowTotal = (int)$row['total'];
			$total += $rowTotal;
			if (array_key_exists($status, $counts)) {
				$counts[$status] += $rowTotal;
			}
		}

		return ['counts' => $counts, 'total' => $total];
	}

	public function findOrphans(SelectQuery $query, array $options = []): SelectQuery
	{
		return $query->where(['ReportesProgramas.ReporteCabinaID IS NOT' => null])
			->leftJoinWith('ReportesCabinas')
			->where(['ReportesCabinas.ID IS' => null]);
	}

	public function validationDefault(Validator $validator): Validator
	{
		$validator
			->integer('ReporteCabinaID')
			->notEmptyString('ReporteCabinaID');

		$validator
			->integer('programaID')
			->notEmptyString('programaID');

		$validator
			->scalar('status')
			->allowEmptyString('status');

		return $validator;
	}

	public function buildRules(RulesChecker $rules): RulesChecker
	{
		$rules->add($rules->existsIn(['ReporteCabinaID'], 'ReportesCabinas'), ['errorField' => 'ReporteCabinaID']);
		$rules->add($rules->existsIn(['programaID'], 'Programas'), ['errorField' => 'programaID']);

		return $rules;
	}
}
