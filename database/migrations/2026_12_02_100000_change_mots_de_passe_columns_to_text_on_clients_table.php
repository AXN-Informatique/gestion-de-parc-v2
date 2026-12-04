<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les mots de passe extranet passent du cast `hashed` (bcrypt, 60 caractères) au cast `encrypted`
 * (réversible, comme AccessManager dans Savane) pour que le support puisse les relire. La charge
 * chiffrée Laravel dépasse 255 caractères dès une vingtaine de caractères : passage en `text`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->text('mot_de_passe')->nullable()->change();
            $table->text('mot_de_passe_administrateur')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('mot_de_passe')->nullable()->change();
            $table->string('mot_de_passe_administrateur')->nullable()->change();
        });
    }
};
