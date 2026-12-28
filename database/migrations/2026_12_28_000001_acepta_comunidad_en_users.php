<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consentimiento opcional para formar parte de la comunidad AD+50 y recibir correos
 * informativos e invitaciones a eventos y webinars. Es independiente del consentimiento
 * de la Ley 21.719 para procesos de selección: se pide aparte y nunca viene marcado.
 *
 * La fecha queda como respaldo de cuándo se otorgó; las cuentas que ya existían no lo
 * dieron, así que parten en false.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('acepta_comunidad')->default(false)->after('acepta_ley_21719');
            $t->timestamp('acepta_comunidad_at')->nullable()->after('acepta_comunidad');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['acepta_comunidad', 'acepta_comunidad_at']);
        });
    }
};
