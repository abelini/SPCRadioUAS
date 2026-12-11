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
            ->orderByAsc('Programas.name');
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
            ->contain('Programas')
            ->first();

        $programa = 'Programa: ' . $tema->programa->name;
        $conduccion = 'Conductor/a: ' . $tema->programa->conduccion;
        $invitados = $tema->invitados ? 'Invitado(s): ' . $tema->invitados : '';
        $keywords = $tema->tags ? 'Palabras clave/Estilo: ' . $tema->tags : '';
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
            ->where(['TemasProgramas.programaID' => $id])
            ->contain('Programas')
            ->first();

        $programa = $tema->programa->name;
        $conduccion = $tema->programa->conduccion;
        $invitados = $tema->invitados ? 'Invitado(s): ' . $tema->invitados : '';
        $keywords = $tema->tags ? 'Palabras clave/Estilo: ' . $tema->tags : '';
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
        $this->set(compact('temasPrograma'));
    }

    public function add(): Response
    {
        $temasPrograma = $this->TemasProgramas->newEmptyEntity();
        if ($this->request->is('post')) {
            $temasPrograma = $this->TemasProgramas->patchEntity($temasPrograma, $this->request->getData());
            if ($this->TemasProgramas->save($temasPrograma)) {
                $this->Flash->success(__('The temas programa has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The temas programa could not be saved. Please, try again.'));
        }
        $editableProgramsIDs = [];
        if ($this->request->getQuery('ColaborationID')) {
            try {
                $userID = (int) $this->request->getQuery('ColaborationID', 0);

                if ($userID != $this->user->ID) throw new DatabaseException('Error. No tienes permisos para modificar la información solicitada.');

                $persona = $this->getTableLocator()->get('Colaboradores')->get($userID, contain: ['Programas']);

                $editableProgramsIDs = array_map(fn($programa) => $programa->ID, $persona->programas);

                $programas = $this->TemasProgramas->Programas->find('list', limit: 200)->where(['Programas.ID IN' => $editableProgramsIDs])->all();
            } catch (RecordNotFoundException | DatabaseException $e) {
                $this->Flash->error(__('Error. ' . $e->getMessage()));
                return $this->redirect(['controller' => 'TemasProgramas', 'action' => 'add', '?' => ['ColaborationID' => $this->user->ID]]);
            }
        } else {
            $programas = $this->TemasProgramas->Programas->find('list')->all();
        }

        $programaIds = array_map(fn($programaId) => (int)$programaId, array_keys($programas->toArray()));
        $nextEpisodeDates = $this->nextEpisodeDates($programaIds);

        $this->set(compact('temasPrograma', 'programas', 'nextEpisodeDates'));

        return $this->render();
    }

    public function edit($id = null)
    {
        $temasPrograma = $this->TemasProgramas->get($id, contain: []);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $temasPrograma = $this->TemasProgramas->patchEntity($temasPrograma, $this->request->getData());
            if ($this->TemasProgramas->save($temasPrograma)) {
                $this->Flash->success(__('The temas programa has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The temas programa could not be saved. Please, try again.'));
        }

        $programas = $this->TemasProgramas->Programas->find('list', limit: 200)->all();

        $programaIds = array_map(fn($programaId) => (int)$programaId, array_keys($programas->toArray()));
        $nextEpisodeDates = $this->nextEpisodeDates($programaIds);

        $this->set(compact('temasPrograma', 'programas', 'nextEpisodeDates'));
    }

    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $temasPrograma = $this->TemasProgramas->get($id);
        if ($this->TemasProgramas->delete($temasPrograma)) {
            $this->Flash->success(__('The temas programa has been deleted.'));
        } else {
            $this->Flash->error(__('The temas programa could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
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
                $nextEpisodeDates[(int)$programa->ID] = $programa->nextEpisodeDate($now);
            }
        }

        return $nextEpisodeDates;
    }
}
