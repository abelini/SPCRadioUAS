<?php
declare(strict_types=1);

namespace SPC\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Productores Model
 *
 * @property \SPC\Model\Table\PermisosTable&\Cake\ORM\Association\BelongsToMany $Permisos
 *
 * @method \SPC\Model\Entity\Productore newEmptyEntity()
 * @method \SPC\Model\Entity\Productore newEntity(array $data, array $options = [])
 * @method array<\SPC\Model\Entity\Productore> newEntities(array $data, array $options = [])
 * @method \SPC\Model\Entity\Productore get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \SPC\Model\Entity\Productore findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \SPC\Model\Entity\Productore patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\SPC\Model\Entity\Productore> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \SPC\Model\Entity\Productore|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \SPC\Model\Entity\Productore saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\SPC\Model\Entity\Productore>|\Cake\Datasource\ResultSetInterface<\SPC\Model\Entity\Productore>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\SPC\Model\Entity\Productore>|\Cake\Datasource\ResultSetInterface<\SPC\Model\Entity\Productore> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\SPC\Model\Entity\Productore>|\Cake\Datasource\ResultSetInterface<\SPC\Model\Entity\Productore>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\SPC\Model\Entity\Productore>|\Cake\Datasource\ResultSetInterface<\SPC\Model\Entity\Productore> deleteManyOrFail(iterable $entities, array $options = [])
 */
class ProductoresTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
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

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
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

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['username']), ['errorField' => 'username']);

        return $rules;
    }
}
