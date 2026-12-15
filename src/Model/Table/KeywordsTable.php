<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class KeywordsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('keywords');
        $this->setDisplayField('keywords');
        $this->setPrimaryKey('ID');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Programas', [
            'foreignKey' => 'ProgramaID',
            'joinType' => 'INNER',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('ProgramaID')
            ->requirePresence('ProgramaID', 'create')
            ->notEmptyString('ProgramaID');

        $validator
            ->scalar('keywords')
            ->allowEmptyString('keywords');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['ProgramaID'], 'Programas'));
        $rules->add($rules->isUnique(
            ['ProgramaID'],
            'Este programa ya tiene palabras clave registradas.'
        ));

        return $rules;
    }
}
