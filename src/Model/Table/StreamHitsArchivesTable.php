<?php
declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * StreamHitsArchives Table
 *
 * Resumen mensual de hits de streaming, guardado antes de purgar las filas
 * crudas de stream_hits.
 */
class StreamHitsArchivesTable extends Table
{
    /**
     * @param array<string, mixed> $config Configuración de la tabla.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('stream_hits_archives');
        $this->setDisplayField('period');
        $this->setPrimaryKey('ID');

        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->date('period')
            ->requirePresence('period', 'create')
            ->notEmptyDate('period');

        $validator
            ->nonNegativeInteger('totalHits')
            ->nonNegativeInteger('audioHits')
            ->nonNegativeInteger('videoHits');

        return $validator;
    }
}
