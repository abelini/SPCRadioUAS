<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\Database\Type\EnumType;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Query\UnhydratedSelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;
use Cake\Event\EventInterface;
use SPC\Enum\PTY;
use SPC\Model\Entity\Permiso;
use SPC\Model\Entity\Usuario;
use ArrayObject;

class ProgramasTable extends Table
{
	public function initialize(array $config): void
	{
		parent::initialize($config);

		$this->setTable('programas');
		$this->setDisplayField('name');
		$this->setPrimaryKey('ID');

		$this->hasMany('TemasProgramas', [
			'foreignKey' => 'ProgramaID',
			'sort' => [
				'fecha' => 'DESC',
				'ID' => 'DESC',
			],
		])
			->setFinder('limited')
			->setProperty('temas')
			->setDependent(true);

		$this->hasOne('Keywords')
			->setForeignKey('ProgramaID')
			->setProperty('keyword')
			->setDependent(true);

		$this->belongsTo('CategoriasProgramas')
			->setForeignKey('categoryID')
			->setProperty('categoria');

		$this->belongsTo('Coordinadores', [
			'className' => 'Productores',
			'foreignKey' => 'productorID',
		])
			->setProperty('coordinador');

		$this->hasMany('ReportesProgramas')
			->setForeignKey('programaID')
			->setProperty('reportes')
			->setDependent(true);

		$this->belongsToMany('Dias', [
			'foreignKey' => 'programaID',
			'targetForeignKey' => 'diaID',
			'joinTable' => 'DiasProgramas',
		]);

		$this->belongsToMany('Productores', [
			'foreignKey' => 'programaID',
			'targetForeignKey' => 'productorID',
			'joinTable' => 'coord_prod_programas',
			'saveStrategy' => 'replace',
		]);

		$this->belongsToMany('Colaboradores', [
			'foreignKey' => 'programaID',
			'targetForeignKey' => 'productorID',
			'joinTable' => 'coord_prod_programas',
			'saveStrategy' => 'replace',
		]);

		$this->getSchema()->setColumnType('pty', EnumType::from(PTY::class));
	}

	/**
	 * Aplica el filtro outOfAir por defecto en todas las queries públicas.
	 * Se omite cuando la query trae la opción 'admin' => true,
	 * 		$query->find('all', admin:true);
	 * o cuando ya trae explícitamente un filtro sobre outOfAir via opción 'filterOutOfAir' => false.
	 */
	public function beforeFind(EventInterface $event, SelectQuery $query, ArrayObject $options): void
	{
		$options = $query->getOptions();

		if (!empty($options['admin'])) {
			return;
		}

		if (!empty($options['filterOutOfAir']) && $options['filterOutOfAir'] === false) {
			return;
		}

		$query->where(['Programas.outOfAir' => false]);
	}

	#[\Override]
	public function findList(SelectQuery $query, \Closure|array|string|null $keyField = null, \Closure|array|string|null $valueField = null, \Closure|array|string|null $g = null, string $s = ';'): SelectQuery
	{
		$query->select(['ID', 'name'])
			->where([
				'Programas.outOfAir' => false,
				'Programas.reportable' => true
			])
			->orderByAsc('name');

		return parent::findList(
			$query,
			keyField: $keyField ?? 'ID',
			valueField: $valueField ?? 'name'
		);
	}

	/**
	 * Programas que un usuario puede modificar: todos si es administrador,
	 * o los asignados en coord_prod_programas en caso contrario.
	 * Regresa el listado ID => name de los programas reportables y al aire.
	 */
	public function findEditable(SelectQuery $query, Usuario $user): SelectQuery
	{
		$query->select(['ID', 'name'])
			->where(['Programas.reportable' => true])
			->orderByAsc('name');

		if (!$user->isAdministrator()) {
			$asignados = $query->getConnection()->selectQuery('programaID', 'coord_prod_programas')
				->where(['productorID' => (int)$user->ID]);

			$query->where(['Programas.ID IN' => $asignados]);
		}

		return parent::findList(
			$query,
			keyField: 'ID',
			valueField: 'name'
		);
	}

	public function findOwned(SelectQuery $query, int $userID, string $userType): SelectQuery
	{
		return $query->find('all')
			->matching($userType, fn(SelectQuery $q) => $q->where([$userType . '.ID' => $userID]))
			->contain('TemasProgramas');
	}

	public function findAllForSchedule(SelectQuery $query): SelectQuery
	{
		return
			$query->select([
				'Programas.ID',
				'Programas.name',
				'Programas.horaInicio',
				'Programas.horaFin',
				'Programas.produccion',
				'Programas.conduccion',
				'Programas.image',
				'Programas.musical',
			])
			->contain('Dias', fn(SelectQuery $query): SelectQuery => $query->select(['Dias.ID']))
			->orderByAsc('Programas.horaInicio');
	}

	public function findAllForDay(SelectQuery $query, int $day): SelectQuery
	{
		return
			$query->select([
				'ID',
				'name',
				'horaInicio',
				'horaFin',
				'produccion',
				'conduccion',
				'image',
				'musical',
				'pty',
				'ptn',
			])
			->contain('CategoriasProgramas', fn(SelectQuery $query): SelectQuery => $query->select(['ID', 'slug', 'icon']))
			->matching('Dias', fn(SelectQuery $query): SelectQuery => $query->where(['Dias.ID' => $day]))
			->orderByAsc('horaInicio');
	}


	public function findStats(SelectQuery $query): UnhydratedSelectQuery
	{
		$q = $this->unhydratedSelectQuery();
		return
			$q->select([
				'total' => $query->func()->count('*'),
				'musical' => $query->func()->count(
					$query->expr()->case()->when(['musical' => true, 'outOfAir' => false])->then(1)
				),
				'spoken' => $query->func()->count(
					$query->expr()->case()->when(['musical' => false, 'outOfAir' => false])->then(1)
				),
				'outOfAir' => $query->func()->count(
					$query->expr()->case()->when(['outOfAir' => true])->then(1)
				),
			]);
	}

	public function validationDefault(Validator $validator): Validator
	{
		$validator
			->allowEmptyString('ID', 'update')
			->add('ID', 'valid', ['rule' => 'numeric']);

		$validator
			->scalar('name')
			->maxLength('name', 255)
			->requirePresence('name', 'create')
			->notEmptyString('name');

		$validator
			->time('horaInicio')
			->requirePresence('horaInicio', 'create')
			->notEmptyTime('horaInicio');

		$validator
			->time('horaFin')
			->requirePresence('horaFin', 'create')
			->notEmptyTime('horaFin');

		$validator
			->scalar('produccion')
			->maxLength('produccion', 255)
			->requirePresence('produccion', 'create')
			->notEmptyString('produccion');

		$validator
			->allowEmptyString('conduccion', 'update')
			->scalar('conduccion')
			->maxLength('conduccion', 255);

		$validator
			->integer('productorID')
			->allowEmptyString('productorID');

		$validator
			->boolean('musical')
			->requirePresence('musical', 'create')
			->notEmptyString('musical');

		$validator->add('horaFin', 'afterStart', [
			'rule' => $this->validateEndTimeAfterStart(...),
			'message' => 'La hora de fin no puede ser menor o igual a la hora de inicio.',
		]);

		$validator->add('dias', 'atLeastOne', [
			'rule' => $this->validateAtLeastOneDay(...),
			'message' => 'Debes seleccionar al menos un día de transmisión para el programa.',
		]);

		return $validator;
	}

	public function buildRules(RulesChecker $rules): RulesChecker
	{
		$rules->add(function (EntityInterface $programa, array $options): bool {
			if (empty($programa->productorID)) {
				return true;
			}
			$coordinador = TableRegistry::getTableLocator()->get('Usuarios')
				->find()
				->matching('Permisos', fn (SelectQuery $q): SelectQuery => $q->where(['Permisos.ID' => Permiso::PRODUCTORES]))
				->where(['Usuarios.ID' => $programa->productorID])
				->count();

			return $coordinador > 0;
		}, 'productorID', ['message' => 'El productor coordinador indicado no es un productor registrado.']);

		return $rules;
	}

	/**
	 * Valida que horaFin sea posterior a horaInicio, excepto cuando es medianoche (00:00:00).
	 */
	private function validateEndTimeAfterStart(mixed $value, array $context): bool
	{
		if ($value === '00:00:00') {
			return true;
		}
		return !isset($context['data']['horaInicio']) || $value > $context['data']['horaInicio'];
	}

	/**
	 * Valida que se haya seleccionado al menos un día de transmisión.
	 */
	private function validateAtLeastOneDay(mixed $value, array $context): bool
	{
		return !empty($value) && isset($value['_ids']) && !empty($value['_ids']);
	}
}
