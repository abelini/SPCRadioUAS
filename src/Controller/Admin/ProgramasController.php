<?php

declare(strict_types=1);

namespace SPC\Controller\Admin;

use SPC\Controller\AppController;
use SPC\Model\Entity\Permiso;
use SPC\Model\Entity\Programa;
use SPC\Model\Entity\ReportesPrograma;
use Cake\Cache\Cache;
use Cake\Http\Response;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;


class ProgramasController extends AppController
{
	private const INFO_RBDS_LINK = 'https://www.electronics-notes.com/articles/audio-video/broadcast-audio/rds-radio-data-system-pty-codes.php';

	public function index()
	{
		$query = $this->Programas->find(admin: true)
			->contain(['CategoriasProgramas', 'Coordinadores'])
			->orderByAsc('Programas.name');
		$programas = $this->paginate($query, ['limit' => 100, 'maxLimit' => 100]);

		$this->set(compact('programas'));
	}
	public function view($id = null)
	{
		$programa = $this->Programas->get(
			$id,
			admin: true,
			contain: [
				'Dias',
				'CategoriasProgramas',
				'Coordinadores',
			]
		);
		$this->set('info_rbds_link', self::INFO_RBDS_LINK);
		$this->set($this->_prepareReportData($programa));
	}

	/**
	 * Agrega los conteos de reportes por status desde SQL y los metadatos de rango para la vista.
	 */
	protected function _prepareReportData(Programa $programa): array
	{
		$fechaInicial = new DateTime(ReportesPrograma::REPORTING_START_DATE);
		$fechaFinal = DateTime::now();

		$ocurrences = ['V' => 0, 'G' => 0, 'S' => 0, 'X' => 0];
		$totalReportes = 0;
		if ($programa->reportable) {
			$stats = $this->Programas->ReportesProgramas->getStatusCounts((int)$programa->ID, $fechaInicial, $fechaFinal);
			$ocurrences = $stats['counts'];
			$totalReportes = $stats['total'];
		}

		return [
			'programa' => $programa,
			'ocurrences' => $ocurrences,
			'totalReportes' => $totalReportes,
			'xToWord' => ReportesPrograma::countAbsencesToWords($ocurrences['X']),
			'statusLongText' => ReportesPrograma::STATUS_LONGTEXT_FOR_1P,
			'fechaInicial' => $fechaInicial,
			'diff' => $this->getDateDiffString($fechaFinal->diff($fechaInicial)),
		];
	}
	protected function getDateDiffString(\DateInterval $diff): string
	{
		return $diff->y . ' años, ' . $diff->m . ' meses y ' . $diff->d . ' días';
	}

	public function switchOnAirStatus(): Response
	{
		$this->request->allowMethod(['post']);
		$ids = $this->request->getData('ids');
		$target = $this->request->getData('target');

		if (empty($ids) || !is_array($ids) || !in_array($target, ['true', 'false'], true)) {
			$this->Flash->error('Parámetros inválidos.');
			return $this->redirect(['action' => 'index']);
		}

		$count = $this->Programas->updateAll(
			['outOfAir' => $target === 'true'],
			['ID IN' => $ids]
		);

		$action = $target === 'true' ? 'Sacados del aire' : 'Enviados al aire';
		$this->Flash->success("{$action}: {$count} programa(s).");
		return $this->redirect(['action' => 'index']);
	}

	public function add()
	{
		$programa = $this->Programas->newEmptyEntity();
		if ($this->request->is('post')) {
			$programa = $this->Programas->patchEntity($programa, $this->request->getData());

			if ($this->Programas->save($programa)) {
				$this->Flash->success(__('The programa has been saved.'));

				return $this->redirect(['action' => 'index']);
			}
			$this->Flash->error(__('The programa could not be saved. Please, try again.'));
		}
		$dias = $this->Programas->Dias->find('list', limit: 200)->all();
		$categorias = $this->Programas->CategoriasProgramas->find('list')->all();
		$productores = $this->productoresCoordinadores();
		$this->set(compact('programa', 'dias', 'categorias', 'productores'));
	}

	public function edit($id = null): Response
	{
		$programa = $this->Programas->get($id, admin: true, contain: ['Dias']);
		if ($this->request->is(['patch', 'post', 'put'])) {
			$programa = $this->Programas->patchEntity($programa, $this->request->getData());

			//Borrar cache de la API cuando se edite el programa
			$cacheKey = 'programa_info_' . md5(strtolower(trim($programa->name)));
			Cache::delete($cacheKey, 'programas_api');

			if ($this->Programas->save($programa)) {
				$this->Flash->success(__('The programa has been saved.'));

				return $this->redirect(['action' => 'index']);
			}
			$this->Flash->error(__('The programa could not be saved. Please, try again.'));
		}
		$dias = $this->Programas->Dias->find('list', admin: true)->all();
		$categorias = $this->Programas->CategoriasProgramas->find('list')->all();
		$productores = $this->Programas->Productores->find('list')->all();
		$this->set(compact('programa', 'dias', 'categorias', 'productores'));

		return $this->render();
	}

	/**
	 * Usuarios con permiso de productor, para asignar el coordinador responsable.
	 *
	 * @return array<int, string> Mapa de ID a nombre.
	 */
	private function productoresCoordinadores(): array
	{
		return $this->getTableLocator()->get('Usuarios')
			->find('list')
			->matching('Permisos', fn(SelectQuery $q): SelectQuery => $q->where(['Permisos.ID' => Permiso::PRODUCTORES]))
			->orderByAsc('Usuarios.name')
			->all()
			->toArray();
	}

	/**
	 * Asigna los programas reportables en los que participa un colaborador o productor.
	 *
	 * @param string|null $id ID del usuario colaborador o productor.
	 * @return \Cake\Http\Response|null|void Redirige al listado de usuarios al guardar.
	 */
	public function assignCoordination(int $colaboratorID): Response
	{
		$usuario = $this->getTableLocator()->get('Usuarios')->get($colaboratorID, contain: ['Permisos']);
		$permisoIds = array_map(fn($permiso) => (int)$permiso->ID, $usuario->permisos);

		if (in_array(Permiso::PRODUCTORES, $permisoIds, true)) {
			$personasTable = $this->getTableLocator()->get('Productores');
		} elseif (in_array(Permiso::COLABORADORES, $permisoIds, true)) {
			$personasTable = $this->getTableLocator()->get('Colaboradores');
		} else {
			$this->Flash->error(__('Este usuario no es colaborador ni productor.'));

			return $this->redirect(['controller' => 'Usuarios', 'action' => 'index']);
		}

		$persona = $personasTable->get($colaboratorID, contain: ['Programas']);
		if ($this->request->is(['patch', 'post', 'put'])) {
			$data = $this->request->getData();
			$ids = [];
			if (!empty($data['programas']['_ids']) && is_array($data['programas']['_ids'])) {
				$ids = array_map(fn($programaId) => (int)$programaId, $data['programas']['_ids']);
			}
			$persona = $personasTable->patchEntity($persona, ['programas' => ['_ids' => $ids]]);

			if ($personasTable->save($persona)) {
				$this->Flash->success(__('Los programas se asignaron correctamente.'));

				return $this->redirect(['controller' => 'Usuarios', 'action' => 'index']);
			}
			$this->Flash->error(__('Los programas no se pudieron asignar. Por favor, intentálo de nuevo.'));
		}

		$programas = $this->Programas->find('list', limit: 200)->all();
		$this->set(compact('usuario', 'persona', 'programas'));

		return $this->render();
	}

	public function delete($id = null)
	{
		$this->request->allowMethod(['post', 'delete']);
		$programa = $this->Programas->get($id, admin: true);
		if ($this->Programas->delete($programa)) {
			$this->Flash->success(__('The programa has been deleted.'));
		} else {
			$this->Flash->error(__('The programa could not be deleted. Please, try again.'));
		}

		return $this->redirect(['action' => 'index']);
	}
}
