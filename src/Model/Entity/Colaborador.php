<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Stringable;

class Colaborador extends Worker implements Stringable
{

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
        'programas' => true,
    ];

    protected array $_hidden = [
        'password',
    ];

    public function __toString(): string
    {
        return $this->name;
    }
}
