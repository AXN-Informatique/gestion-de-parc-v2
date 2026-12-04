<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les éléments télécom ne s'archivent plus : on les ajoute et on les supprime
 * (suppression définitive) depuis la fiche client.
 *
 * Les éléments déjà archivés et que plus aucune demande d'intervention ne
 * référence sont supprimés. Ceux qu'une demande référence encore sont conservés
 * (et redeviennent visibles) pour ne pas laisser de demande sans son élément.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('elements_telecom')
            ->whereNotNull('deleted_at')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('demandes_interventions')
                    ->whereColumn('demandes_interventions.elementable_id', 'elements_telecom.id')
                    ->where('demandes_interventions.elementable_type', 'App\\Models\\ElementTelecom');
            })
            ->delete();

        Schema::table('elements_telecom', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('elements_telecom', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }
};
