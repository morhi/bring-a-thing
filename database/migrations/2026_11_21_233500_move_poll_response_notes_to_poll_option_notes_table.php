<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Notes get their own table so a note can stand on an option without an
     * answer, while poll_responses keeps meaning "answered" everywhere (F-06).
     */
    public function up(): void
    {
        Schema::create('poll_option_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('note', 200);
            $table->timestamps();

            $table->unique(['poll_option_id', 'user_id']);
        });

        DB::table('poll_option_notes')->insertUsing(
            ['poll_option_id', 'user_id', 'note', 'created_at', 'updated_at'],
            DB::table('poll_responses')
                ->whereNotNull('note')
                ->select(['poll_option_id', 'user_id', 'note', 'created_at', 'updated_at']),
        );

        Schema::table('poll_responses', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Notes without an answer have no response row to return to and are lost.
     */
    public function down(): void
    {
        Schema::table('poll_responses', function (Blueprint $table) {
            $table->string('note', 200)->nullable();
        });

        DB::table('poll_option_notes')->orderBy('id')->each(function (object $row) {
            DB::table('poll_responses')
                ->where('poll_option_id', $row->poll_option_id)
                ->where('user_id', $row->user_id)
                ->update(['note' => $row->note]);
        });

        Schema::dropIfExists('poll_option_notes');
    }
};
