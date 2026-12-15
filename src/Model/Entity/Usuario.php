<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\Cache\Cache;
use Cake\Collection\Collection;
use Cake\Utility\Security;
use SPC\Model\Entity\Permiso;

class Usuario extends Worker
{
	private Collection $permisosCollection;

	private static string $layout;

	private const CACHE_CONFIG = '_USER_SESSION';

	private bool $isAdministrator = false;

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

	public function getLayout(): string
	{
		if (Cache::read('layout-userID-' . $this->ID, self::CACHE_CONFIG) !== null)
			return Cache::read('layout-userID-' . $this->ID, self::CACHE_CONFIG);

		$this->setPermisos();

		if ($this->permisosCollection->contains(Permiso::ADMINISTRATOR))
			self::$layout = strtolower(Permiso::ADMINISTRATOR);
		elseif ($this->permisosCollection->contains(Permiso::PRODUCTOR))
			self::$layout = strtolower(Permiso::PRODUCTOR);
		elseif ($this->permisosCollection->contains(Permiso::COLABORADOR))
			self::$layout = strtolower(Permiso::COLABORADOR);
		elseif ($this->permisosCollection->contains(Permiso::CAPTURISTA))
			self::$layout = strtolower(Permiso::CAPTURISTA);
		elseif ($this->permisosCollection->contains(Permiso::FONOTECARIO))
			self::$layout = strtolower(Permiso::FONOTECARIO);
		else
			self::$layout = 'default';

		Cache::write('layout-userID-' . $this->ID, self::$layout, self::CACHE_CONFIG);

		return self::$layout;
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
