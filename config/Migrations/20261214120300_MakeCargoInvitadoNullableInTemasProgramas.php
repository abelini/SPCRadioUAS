<?php

declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Hace `cargo_invitado` nullable en temas_programas.
 *
 * Igual que `invitados`, el cargo del invitado es un dato opcional por
 * emisión: puede no registrarse.
 */
class MakeCargoInvitadoNullableInTemasProgramas extends BaseMigration
{
    /**
     * Cambia `cargo_invitado` a nullable.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasColumn('cargo_invitado')) {
            $table
                ->changeColumn('cargo_invitado', 'string', [
                    'limit' => 255,
                    'null' => true,
                    'default' => null,
                ])
                ->update();
        }
    }

    /**
     * Regresa `cargo_invitado` a NOT NULL con default vacío.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('temas_programas');

        if ($table->hasColumn('cargo_invitado')) {
            $table
                ->changeColumn('cargo_invitado', 'string', [
                    'limit' => 255,
                    'null' => false,
                    'default' => '',
                ])
                ->update();
        }
    }
}
