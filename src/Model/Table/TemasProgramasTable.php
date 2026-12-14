<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\ORM\Query\SelectQuery;
use Cake\Datasource\EntityInterface;
use Cake\I18n\Date;
use ArrayObject;
use SPC\Model\Entity\TemasPrograma;

class TemasProgramasTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('temas_programas');
        $this->setDisplayField('tema');
        $this->setPrimaryKey('ID');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Programas', [
            'foreignKey' => 'ProgramaID',
            'joinType' => 'INNER',
        ]);
    }

    public function findLimited(SelectQuery $query, int $limit = 10): SelectQuery
    {
        return $query->limit($limit);
    }

    /**
     * Obtiene el tema de un programa para una fecha de emisión específica.
     */
    public function getForDate(int $programaID, Date $fecha): ?TemasPrograma
    {
        return $this->find()
            ->where(['ProgramaID' => $programaID, 'fecha' => $fecha])
            ->first();
    }
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('ProgramaID')
            ->requirePresence('ProgramaID', 'create')
            ->notEmptyString('ProgramaID');

        $validator
            ->date('fecha')
            ->requirePresence('fecha', 'create')
            ->notEmptyDate('fecha');

        $validator
            ->scalar('tema')
            ->maxLength('tema', 255)
            ->allowEmptyString('tema');

        $validator
            ->scalar('invitados')
            ->maxLength('invitados', 255)
            ->allowEmptyString('invitados');

        $validator
            ->scalar('cargo_invitado')
            ->maxLength('cargo_invitado', 255)
            ->allowEmptyString('cargo_invitado');

        $validator
            ->scalar('observaciones')
            ->allowEmptyString('observaciones');

        return $validator;
    }


    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(
            ['ProgramaID', 'fecha'],
            'Ya existe un tema registrado para este programa en la fecha indicada.'
        ));

        return $rules;
    }
}
