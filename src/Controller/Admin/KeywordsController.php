<?php

declare(strict_types=1);

namespace SPC\Controller\Admin;

use SPC\Controller\AppController;
use Cake\Http\Response;

class KeywordsController extends AppController
{
    public function index()
    {
        $query = $this->Keywords->find()
            ->contain(['Programas'])
            ->orderByAsc('Programas.name');

        if (!$this->user->isAdministrator()) {
            $asignados = $this->Keywords->getConnection()->selectQuery('programaID', 'coord_prod_programas')
                ->where(['productorID' => (int)$this->user->ID]);

            $query->where(['OR' => [
                ['Keywords.ProgramaID IN' => $asignados],
                ['Programas.productorID' => (int)$this->user->ID],
            ]]);
        }

        $keywords = $this->paginate($query);

        $this->set(compact('keywords'));
    }

    public function add()
    {
        $keyword = $this->Keywords->newEmptyEntity();
        if ($this->request->is('post')) {
            $keyword = $this->Keywords->patchEntity($keyword, $this->request->getData());

            if (!empty($keyword->ProgramaID) && !$this->userCanEditPrograma((int)$keyword->ProgramaID)) {
                $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

                return $this->redirect(['action' => 'add']);
            }

            if ($this->Keywords->save($keyword)) {
                $this->Flash->success(__('Las palabras clave se guardaron correctamente.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('Las palabras clave no se pudieron guardar. Inténtalo de nuevo.'));
        }
        $this->set('keyword', $keyword);
        $this->set('programas', $this->programasEditables());
    }

    public function edit($id = null)
    {
        $keyword = $this->Keywords->get($id, contain: ['Programas']);

        if (!$this->userCanEditPrograma((int)$keyword->ProgramaID)) {
            $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->request->is(['patch', 'post', 'put'])) {
            $keyword = $this->Keywords->patchEntity($keyword, $this->request->getData());

            if (!empty($keyword->ProgramaID) && !$this->userCanEditPrograma((int)$keyword->ProgramaID)) {
                $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

                return $this->redirect(['action' => 'index']);
            }

            if ($this->Keywords->save($keyword)) {
                $this->Flash->success(__('Las palabras clave se guardaron correctamente.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('Las palabras clave no se pudieron guardar. Inténtalo de nuevo.'));
        }

        $this->set('keyword', $keyword);
        $this->set('programas', $this->programasEditables());
    }

    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $keyword = $this->Keywords->get($id);

        if (!$this->userCanEditPrograma((int)$keyword->ProgramaID)) {
            $this->Flash->error(__('No tienes permiso para eliminar la información solicitada.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->Keywords->delete($keyword)) {
            $this->Flash->success(__('Las palabras clave se eliminaron correctamente.'));
        } else {
            $this->Flash->error(__('Las palabras clave no se pudieron eliminar. Inténtalo de nuevo.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    private function userCanEditPrograma(int $programaID): bool
    {
        if ($this->user->isAdministrator()) {
            return true;
        }

        $programa = $this->getTableLocator()->get('Programas')->get($programaID);
        if ((int)$programa->productorID === (int)$this->user->ID) {
            return true;
        }

        $asignados = $this->Keywords->getConnection()->selectQuery('programaID', 'coord_prod_programas')
            ->where([
                'productorID' => (int)$this->user->ID,
                'programaID' => $programaID,
            ]);

        return !empty($asignados->execute()->fetch('assoc'));
    }

    /**
     * Programas que el usuario puede coordinar o editar, como lista ID => nombre.
     *
     * @return array<int, string>
     */
    private function programasEditables(): array
    {
        $programas = $this->getTableLocator()->get('Programas');

        if ($this->user->isAdministrator()) {
            return $programas->find('list')->orderByAsc('name')->limit(200)->all()->toArray();
        }

        $asignados = $this->Keywords->getConnection()->selectQuery('programaID', 'coord_prod_programas')
            ->where(['productorID' => (int)$this->user->ID]);

        return $programas->find('list')
            ->where(['OR' => [
                ['Programas.ID IN' => $asignados],
                ['Programas.productorID' => (int)$this->user->ID],
            ]])
            ->orderByAsc('Programas.name')
            ->all()
            ->toArray();
    }
}
