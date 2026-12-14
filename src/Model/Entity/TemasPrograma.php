<?php
declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\ORM\Entity;


class TemasPrograma extends Entity implements \Stringable
{
    protected array $_accessible = [
        'ProgramaID' => true,
        'fecha' => true,
        'tema' => true,
        'invitados' => true,
        'cargo_invitado' => true,
        'tags' => true,
        'observaciones' => true,
        'created' => true,
        'modified' => true,
        'programa' => true,
    ];

    public function __toString(): string
    {
        return $this->get('tema');
    }
}
