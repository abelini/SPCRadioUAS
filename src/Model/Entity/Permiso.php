<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\ORM\Entity;


class Permiso extends Entity
{

	public const string ADMINISTRATOR = 'Administrador';

	public const string CAPTURISTA = 'Capturista';

	public const string FONOTECARIO = 'Programador';

	public const string COLABORADOR = 'Colaboradores';

	public const string PRODUCTOR = 'Productores';

	public const int PRODUCTORES_TECNICOS = 3;

	public const int CORRESPONSALES = 5;

	public const int PROGRAMADOR = 8;

	public const int VIGILANTE = 9;

	public const int LOCUTOR = 10;

	public const int COLABORADORES = 12;

	public const int PRODUCTORES = 13;

	protected array $_accessible = [
		'name' => true,
		'plural' => true,
		'singular' => true,
		'icon' => true,
		'usuarios' => true,
	];
}
