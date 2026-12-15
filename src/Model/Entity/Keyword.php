<?php

declare(strict_types=1);

namespace SPC\Model\Entity;

use Cake\ORM\Entity;

class Keyword extends Entity implements \Stringable
{
    protected array $_accessible = [
        'ProgramaID' => true,
        'keywords' => true,
        'created' => true,
        'modified' => true,
        'programa' => true,
    ];

    public function __toString(): string
    {
        return (string)$this->get('keywords');
    }
}
