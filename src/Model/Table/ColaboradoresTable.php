<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;


class ColaboradoresTable extends Table
{

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('usuarios');
        $this->setDisplayField('name');
        $this->setPrimaryKey('ID');

        $this->belongsToMany('Permisos', [
            'foreignKey' => 'usuario_id',
            'targetForeignKey' => 'permiso_id',
            'joinTable' => 'permisos_usuarios',
        ]);

        $this->belongsToMany('Programas', [
            'foreignKey' => 'productorID',
            'targetForeignKey' => 'programaID',
            'joinTable' => 'coord_prod_programas',
            'saveStrategy' => 'replace',
        ]);
    }


    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('empleado')
            ->requirePresence('empleado', 'create')
            ->notEmptyString('empleado');

        $validator
            ->scalar('username')
            ->maxLength('username', 30)
            ->notEmptyString('username');

        $validator
            ->scalar('password')
            ->maxLength('password', 255)
            ->notEmptyString('password');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->notEmptyString('name');

        $validator
            ->scalar('fullname')
            ->maxLength('fullname', 255)
            ->requirePresence('fullname', 'create')
            ->notEmptyString('fullname');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email');

        $validator
            ->boolean('base')
            ->notEmptyString('base');

        $validator
            ->scalar('photo')
            ->maxLength('photo', 255)
            ->allowEmptyString('photo');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['username']), ['errorField' => 'username']);

        return $rules;
    }
}
