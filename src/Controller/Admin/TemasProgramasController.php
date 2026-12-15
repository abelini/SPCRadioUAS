<?php

declare(strict_types=1);

namespace SPC\Controller\Admin;

use SPC\Controller\AppController;
use Cake\Core\Configure;
use SPC\Service\GeminiService;
use Cake\Http\Response;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Database\Exception\DatabaseException;
use Cake\ORM\Query\SelectQuery;

class TemasProgramasController extends AppController
{

    public function index()
    {
        $query = $this->TemasProgramas->find()
            ->contain(['Programas'])
            ->orderBy(['TemasProgramas.fecha' => 'DESC', 'Programas.name' => 'ASC']);

        if (!$this->user->isAdministrator()) {
            $asignados = $this->TemasProgramas->getConnection()->selectQuery('programaID', 'coord_prod_programas')
                ->where(['productorID' => (int) $this->user->ID]);

            $query->where(['TemasProgramas.ProgramaID IN' => $asignados]);
        }

        $temasProgramas = $this->paginate($query);

        $this->set(compact('temasProgramas'));
    }


    public function executePrompt($id = null): Response
    {
        $this->request->allowMethod(['post', 'ajax']);

        $prompt = Configure::read('Prompts.live_show');

        $tema = $this->getTableLocator()->get('TemasProgramas')
            ->find()
            ->where(['TemasProgramas.ID' => $id])
            ->contain(['Programas' => fn (SelectQuery $q): SelectQuery => $q->contain('Keywords', fn (SelectQuery $q2): SelectQuery => $q2->select(['ID', 'ProgramaID', 'keywords']))])
            ->first();

        $programa = 'Programa: ' . $tema->programa->name;
        $conduccion = 'Conductor/a: ' . $tema->programa->conduccion;
        $invitados = $tema->invitados ? 'Invitado(s): ' . $tema->invitados : '';
        $keywords = $tema->programa->keyword?->keywords ? 'Palabras clave/Estilo: ' . $tema->programa->keyword->keywords : '';
        $tema = $tema->tema ? 'Tema del día: ' . $tema->tema : '';

        $prompt = str_replace(
            ['%programa%', '%conduccion%', '%invitados%', '%tema%', '%keywords%'],
            [$programa, $conduccion, $invitados, $tema, $keywords],
            $prompt
        );

        $gemini = new GeminiService();
        $respuesta = $gemini->generateText($prompt);

        return $this->response->withStringBody($respuesta);
    }

    public function generateSocialContent($id = null): Response
    {
        $prompt = Configure::read('Prompts.live_show');

        $tema = $this->TemasProgramas->find()
            ->where(['TemasProgramas.ID' => $id])
            ->contain(['Programas' => fn (SelectQuery $q): SelectQuery => $q->contain('Keywords', fn (SelectQuery $q2): SelectQuery => $q2->select(['ID', 'ProgramaID', 'keywords']))])
            ->first();

        $programa = $tema->programa->name;
        $conduccion = $tema->programa->conduccion;
        $invitados = $tema->invitados ? 'Invitado(s): ' . $tema->invitados : '';
        $keywords = $tema->programa->keyword?->keywords ? 'Palabras clave/Estilo: ' . $tema->programa->keyword->keywords : '';
        $tema = $tema->tema ? 'Tema del día: ' . $tema->tema : '';

        $prompt = str_replace(
            ['%programa%', '%conduccion%', '%invitados%', '%tema%', '%keywords%'],
            [$programa, $conduccion, $invitados, $tema, $keywords],
            $prompt
        );

        $gemini = new GeminiService();
        $respuesta = $gemini->generateText($prompt);
        $this->set('prompt', $respuesta);

        return $this->render();
    }

    public function view($id = null)
    {
        $temasPrograma = $this->TemasProgramas->get($id, contain: ['Programas']);

        if (!$this->userCanEditPrograma((int) $temasPrograma->ProgramaID)) {
            $this->Flash->error(__('No tienes permiso para ver la información solicitada.'));

            return $this->redirect(['action' => 'index']);
        }

        $this->set(compact('temasPrograma'));
    }

    public function add(): Response
    {
        $temasPrograma = $this->TemasProgramas->newEmptyEntity();
        if ($this->request->is('post')) {
            $temasPrograma = $this->TemasProgramas->patchEntity($temasPrograma, $this->request->getData());

            if (!empty($temasPrograma->ProgramaID) && !$this->userCanEditPrograma((int) $temasPrograma->ProgramaID)) {
                $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

                return $this->redirect(['action' => 'add', '?' => ['ColaborationID' => $this->user->ID]]);
            }

            if ($this->TemasProgramas->save($temasPrograma)) {
                $this->Flash->success(__('The temas programa has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The temas programa could not be saved. Please, try again.'));
        }
        $editableProgramsIDs = [];
        if (!$this->user->isAdministrator()) {
            try {
                $persona = $this->getTableLocator()->get('Colaboradores')->get($this->user->ID, contain: ['Programas']);

                $editableProgramsIDs = array_map(fn($programa) => $programa->ID, $persona->programas);

                $programas = $this->TemasProgramas->Programas->find('list', limit: 200)->where(['Programas.ID IN' => $editableProgramsIDs])->all();
            } catch (RecordNotFoundException | DatabaseException $e) {
                $this->Flash->error(__('Error. ' . $e->getMessage()));
                return $this->redirect(['controller' => 'TemasProgramas', 'action' => 'add', '?' => ['ColaborationID' => $this->user->ID]]);
            }
        } else {
            $programas = $this->TemasProgramas->Programas->find('list')->all();
        }

        $programaIds = array_map(fn($programaId) => (int) $programaId, array_keys($programas->toArray()));
        $nextEpisodeDates = $this->nextEpisodeDates($programaIds);

        $this->set(compact('temasPrograma', 'programas', 'nextEpisodeDates'));

        return $this->render();
    }

    public function edit($id = null)
    {
        $temasPrograma = $this->TemasProgramas->get($id, contain: []);

        if (!$this->userCanEditPrograma((int) $temasPrograma->ProgramaID)) {
            $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->request->is(['patch', 'post', 'put'])) {
            $temasPrograma = $this->TemasProgramas->patchEntity($temasPrograma, $this->request->getData());

            if (!empty($temasPrograma->ProgramaID) && !$this->userCanEditPrograma((int) $temasPrograma->ProgramaID)) {
                $this->Flash->error(__('No tienes permiso para modificar la información solicitada.'));

                return $this->redirect(['action' => 'index']);
            }

            if ($this->TemasProgramas->save($temasPrograma)) {
                $this->Flash->success(__('The temas programa has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The temas programa could not be saved. Please, try again.'));
        }

        $programas = $this->TemasProgramas->Programas->find('editable', user: $this->user)->all();

        $programaIds = array_map(fn($programaId) => (int) $programaId, array_keys($programas->toArray()));
        $nextEpisodeDates = $this->nextEpisodeDates($programaIds);

        $this->set(compact('temasPrograma', 'programas', 'nextEpisodeDates'));
    }

    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $temasPrograma = $this->TemasProgramas->get($id);

        if (!$this->userCanEditPrograma((int) $temasPrograma->ProgramaID)) {
            $this->Flash->error(__('No tienes permiso para eliminar la información solicitada.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->TemasProgramas->delete($temasPrograma)) {
            $this->Flash->success(__('The temas programa has been deleted.'));
        } else {
            $this->Flash->error(__('The temas programa could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    private function userCanEditPrograma(int $programaID): bool
    {
        if ($this->user->isAdministrator()) {
            return true;
        }

        $asignados = $this->TemasProgramas->getConnection()->selectQuery('programaID', 'coord_prod_programas')
            ->where([
                'productorID' => (int) $this->user->ID,
                'programaID' => $programaID,
            ]);

        return !empty($asignados->execute()->fetch('assoc'));
    }
    /**
     * Calcula la fecha del siguiente episodio para cada programa indicado.
     *
     * @param array<int> $programaIds IDs de programas.
     * @return array<int, \Cake\I18n\Date> Mapa de programaID a fecha del siguiente episodio.
     */
    private function nextEpisodeDates(array $programaIds): array
    {
        if (empty($programaIds)) {
            return [];
        }

        $programasConDias = $this->TemasProgramas->Programas->find()
            ->select(['Programas.ID', 'Programas.horaInicio'])
            ->where(['Programas.ID IN' => $programaIds])
            ->contain('Dias', fn(SelectQuery $query): SelectQuery => $query->select(['Dias.ID']))
            ->all();

        $now = parent::getDateNow();
        $nextEpisodeDates = [];
        foreach ($programasConDias as $programa) {
            if (!empty($programa->dias)) {
                $nextEpisodeDates[(int) $programa->ID] = $programa->nextEpisodeDate($now);
            }
        }

        return $nextEpisodeDates;
    }
}
