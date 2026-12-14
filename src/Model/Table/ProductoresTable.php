<?php

declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use SPC\Model\Entity\Permiso;

class ProductoresTable extends Table
{

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('usuarios');
        $this->setDisplayField('name');
        $this->setPrimaryKey('ID');

        $this->belongsToMany('Permisos', [
            'foreignKey' => 'usuarioID',
            'targetForeignKey' => 'permisoID',
            'joinTable' => 'permisos_usuarios',
        ]);

        $this->belongsToMany('Programas', [
            'foreignKey' => 'productorID',
            'targetForeignKey' => 'programaID',
            'joinTable' => 'coord_prod_programas',
            'saveStrategy' => 'replace',
        ]);
    }

    #[\Override]
    public function findAll(SelectQuery $query): SelectQuery
    {
        $permisos = $query->getConnection()->selectQuery('usuarioID', 'permisos_usuarios')
            ->where(['permisoID' => Permiso::PRODUCTORES]);

        return $query
            ->selectAllExcept($this, ['password'])
            ->orderByAsc('fullname')
            ->where([$this->aliasField('ID') . ' IN' => $permisos]);
    }

    #[\Override]
    public function findList(SelectQuery $query, \Closure|array|string|null $keyField = null, \Closure|array|string|null $valueField = null, \Closure|array|string|null $g = null, string $s = ';'): SelectQuery
    {
        $finder = $query->select(['ID', 'name'])
            ->matching('Permisos', function (SelectQuery $query) {
                return $query->where(['Permisos.ID' => Permiso::PRODUCTORES]);
            });
        return parent::findList($finder, keyField: $keyField, valueField: $valueField);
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
