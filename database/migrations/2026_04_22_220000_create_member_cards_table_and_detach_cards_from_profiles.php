<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_cards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('cardable');
            $table->string('card_number')->unique();
            $table->string('card_uid')->nullable()->unique();
            $table->timestamps();

            $table->unique(['cardable_type', 'cardable_id']);
        });

        $now = now();

        $staffCards = DB::table('staff_profiles')
            ->select(['id', 'card_number', 'card_uid'])
            ->whereNotNull('card_number')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (string) str()->uuid(),
                'cardable_type' => 'staff',
                'cardable_id' => $record->id,
                'card_number' => $record->card_number,
                'card_uid' => $record->card_uid,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($staffCards !== []) {
            DB::table('member_cards')->insert($staffCards);
        }

        $teacherCards = DB::table('teachers')
            ->select(['id', 'card_number', 'card_uid'])
            ->whereNotNull('card_number')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (string) str()->uuid(),
                'cardable_type' => 'teacher',
                'cardable_id' => $record->id,
                'card_number' => $record->card_number,
                'card_uid' => $record->card_uid,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($teacherCards !== []) {
            DB::table('member_cards')->insert($teacherCards);
        }

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->dropUnique('staff_profiles_card_number_unique');
            $table->dropUnique('staff_profiles_card_uid_unique');
            $table->dropColumn(['card_number', 'card_uid']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropUnique('teachers_card_number_unique');
            $table->dropUnique('teachers_card_uid_unique');
            $table->dropColumn(['card_number', 'card_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->string('card_number')->nullable()->unique()->after('staff_type_id');
            $table->string('card_uid')->nullable()->unique()->after('card_number');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->string('card_number')->nullable()->unique()->after('teacher_type_id');
            $table->string('card_uid')->nullable()->unique()->after('card_number');
        });

        $staffCards = DB::table('member_cards')
            ->select(['cardable_id', 'card_number', 'card_uid'])
            ->where('cardable_type', 'staff')
            ->get();

        foreach ($staffCards as $card) {
            DB::table('staff_profiles')
                ->where('id', $card->cardable_id)
                ->update([
                    'card_number' => $card->card_number,
                    'card_uid' => $card->card_uid,
                ]);
        }

        $teacherCards = DB::table('member_cards')
            ->select(['cardable_id', 'card_number', 'card_uid'])
            ->where('cardable_type', 'teacher')
            ->get();

        foreach ($teacherCards as $card) {
            DB::table('teachers')
                ->where('id', $card->cardable_id)
                ->update([
                    'card_number' => $card->card_number,
                    'card_uid' => $card->card_uid,
                ]);
        }

        Schema::dropIfExists('member_cards');
    }
};
