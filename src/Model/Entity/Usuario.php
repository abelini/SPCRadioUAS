<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\Collection\Collection;
use Cake\Utility\Security;

class Usuario extends Worker
{
	private Collection $permisosCollection;

	protected array $_accessible = [
		'empleado' => true,
		'username' => true,
		'password' => true,
		'name' => true,
		'fullname' => true,
		'email' => true,
		'base' => true,
		'photo' => true,
		'permisos' => true,
	];

	public function setPermisos(): void
	{
		$permisos = new Collection($this->permisos);
		$this->permisosCollection = $permisos->extract('name');
	}

	public function getProfilePicture(): string
	{
		return parent::getProfilePictureUrl();
	}

	protected function _setPassword($password)
	{
		return password_hash($password, PASSWORD_DEFAULT);
	}

	public function isAdministrator(): bool
	{
		$this->setPermisos();
		return $this->permisosCollection->contains(Permiso::ADMINISTRATOR);
	}

	public function isColaborator(): bool
	{
		$this->setPermisos();
		return $this->permisosCollection->contains(Permiso::COLABORADOR);
	}

	public function isProducer(): bool
	{
		$this->setPermisos();
		return $this->permisosCollection->contains(Permiso::PRODUCTOR);
	}

	public function isCapturist(): bool
	{
		$this->setPermisos();
		return $this->permisosCollection->contains(Permiso::CAPTURISTA);
	}

	/**
	 * Genera un string random de 18 caracteres, lo hashea y lo guarda en el Usuario
	 *
	 * @return string
	 */
	public function generateAndSetPassword(): string
	{
		$password = Security::randomString(18);
		$this->set('password', $password);
		return $password;
	}
}
