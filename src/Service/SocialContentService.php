<?php

declare(strict_types=1);

namespace SPC\Service;

use Cake\Core\Configure;
use Cake\I18n\Date;
use Cake\ORM\Locator\LocatorAwareTrait;
use SPC\Service\GeminiService;

class SocialContentService
{
    use LocatorAwareTrait;

    /**
     * Genera contenido social para un programa buscando por su nombre.
     *
     * @param string $nombrePrograma Nombre del programa
     * @return string Respuesta generada por Gemini
     */
    public function generateForProgramName(string $nombrePrograma): string
    {
        $programasTable = $this->getTableLocator()->get('Programas');
        $programa = $programasTable
            ->find()
            ->select(['ID', 'name', 'conduccion'])
            ->where(['name' => $nombrePrograma])
            ->first();

        $nombre = $programa ? (string)$programa->get('name') : $nombrePrograma;
        $conduccion = $programa ? (string)$programa->get('conduccion') : '';
        $temaEntity = $programa ? $this->getTableLocator()->get('TemasProgramas')->getForDate((int)$programa->get('ID'), new Date()) : null;
        $tema = $temaEntity ? (string)$temaEntity->get('tema') : '';
        $invitados = $temaEntity ? (string)$temaEntity->get('invitados') : '';
        $keywordEntity = $programa ? $this->getTableLocator()->get('Keywords')->find()->where(['ProgramaID' => (int)$programa->get('ID')])->first() : null;
        $keywords = $keywordEntity ? (string)$keywordEntity->get('keywords') : '';

        return $this->buildAndGenerate('live_show', [
            '%programa%' => 'Programa: ' . $nombre,
            '%conduccion%' => 'Conductor/a: ' . $conduccion,
            '%invitados%' => $invitados !== '' ? 'Invitado(s): ' . $invitados : '',
            '%tema%' => $tema !== '' ? 'Tema del día: ' . $tema : '',
            '%keywords%' => $keywords !== '' ? 'Palabras clave/Estilo: ' . $keywords : '',
        ]);
    }

    /**
     * Genera contenido social buscando por ID de programa.
     *
     * @param int $programaID ID del programa
     * @return string Respuesta generada por Gemini
     */
    public function generateForProgramaID(int $programaID): string
    {
        $programasTable = $this->getTableLocator()->get('Programas');
        $programa = $programasTable
            ->find()
            ->select(['ID', 'name', 'conduccion'])
            ->where(['Programas.ID' => $programaID])
            ->first();

        $nombre = $programa ? (string)$programa->get('name') : '';
        $conduccion = $programa ? (string)$programa->get('conduccion') : '';
        $temaEntity = $programa ? $this->getTableLocator()->get('TemasProgramas')->getForDate((int)$programa->get('ID'), new Date()) : null;
        $tema = $temaEntity ? (string)$temaEntity->get('tema') : '';
        $invitados = $temaEntity ? (string)$temaEntity->get('invitados') : '';
        $keywordEntity = $programa ? $this->getTableLocator()->get('Keywords')->find()->where(['ProgramaID' => (int)$programa->get('ID')])->first() : null;
        $keywords = $keywordEntity ? (string)$keywordEntity->get('keywords') : '';

        return $this->buildAndGenerate('live_show', [
            '%programa%' => 'Programa: ' . $nombre,
            '%conduccion%' => 'Conductor/a: ' . $conduccion,
            '%invitados%' => $invitados !== '' ? 'Invitado(s): ' . $invitados : '',
            '%tema%' => $tema !== '' ? 'Tema del día: ' . $tema : '',
            '%keywords%' => $keywords !== '' ? 'Palabras clave/Estilo: ' . $keywords : '',
        ]);
    }

    /**
     * Genera contenido social buscando por ID de TemasProgramas.
     *
     * @param int $temasProgramaID ID del registro en temas_programas
     * @return string Respuesta generada por Gemini
     */
    public function generateForTemasProgramaID(int $temasProgramaID): string
    {
        $temasTable = $this->getTableLocator()->get('TemasProgramas');
        $temaRow = $temasTable
            ->find()
            ->contain(['Programas' => fn($q) => $q->select(['ID', 'name', 'conduccion'])->contain('Keywords', fn($q2) => $q2->select(['ID', 'ProgramaID', 'keywords']))])
            ->where(['TemasProgramas.ID' => $temasProgramaID])
            ->first();

        $programa = $temaRow ? $temaRow->get('programa') : null;
        $nombre = $programa ? (string)$programa->get('name') : '';
        $conduccion = $programa ? (string)$programa->get('conduccion') : '';
        $tema = $temaRow ? (string)$temaRow->get('tema') : '';
        $invitados = $temaRow ? (string)$temaRow->get('invitados') : '';
        $keywordEntity = $programa ? $programa->get('keyword') : null;
        $keywords = $keywordEntity ? (string)$keywordEntity->get('keywords') : '';

        return $this->buildAndGenerate('live_show', [
            '%programa%' => 'Programa: ' . $nombre,
            '%conduccion%' => 'Conductor/a: ' . $conduccion,
            '%invitados%' => $invitados !== '' ? 'Invitado(s): ' . $invitados : '',
            '%tema%' => $tema !== '' ? 'Tema del día: ' . $tema : '',
            '%keywords%' => $keywords !== '' ? 'Palabras clave/Estilo: ' . $keywords : '',
        ]);
    }

    /**
     * Construye el prompt y ejecuta GeminiService.
     *
     * @param string $type Tipo de prompt configurado en app_local.php
     * @param array<string, string> $replacements Mapa de reemplazos
     * @return string Respuesta generada
     */
    protected function buildAndGenerate(string $type, array $replacements): string
    {
        $prompt = Configure::read('Prompts.' . $type);

        $search = array_keys($replacements);
        $replace = array_values($replacements);

        $finalPrompt = str_replace($search, $replace, $prompt);

        try {
            $gemini = new GeminiService();

            return $gemini->generateText($finalPrompt);
        } catch (\Throwable) {
            return GeminiService::buildPromptFallback($finalPrompt);
        }
    }
}
