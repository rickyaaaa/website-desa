<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profil, statistik, dan kontak desa sebelumnya disimpan sebagai satu baris (id = 1).
 * Migration ini mengubahnya menjadi satu baris per tahun (kolom `year`, unik) dengan id auto-increment.
 * Data lama mendapat tahun dari updated_at (atau tahun berjalan bila kosong).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->tables() as $table => $columns) {
            $this->rebuild($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->id();
                $blueprint->unsignedSmallInteger('year')->unique();
                $columns($blueprint);
                $blueprint->timestamps();
            }, function (array $rows): array {
                $byYear = [];
                foreach ($rows as $row) {
                    $row['year'] = $row['updated_at'] ? Carbon::parse($row['updated_at'])->year : (int) now()->year;
                    unset($row['id']);
                    $byYear[$row['year']] = $row;
                }

                return array_values($byYear);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as $table => $columns) {
            $this->rebuild($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->unsignedTinyInteger('id')->primary();
                $columns($blueprint);
                $blueprint->timestamps();
            }, function (array $rows): array {
                usort($rows, fn ($a, $b) => $b['year'] <=> $a['year']);
                if ($rows === []) {
                    return [];
                }
                $latest = $rows[0];
                unset($latest['year']);
                $latest['id'] = 1;

                return [$latest];
            });
        }
    }

    private function rebuild(string $table, Closure $schema, Closure $transform): void
    {
        $legacy = $table.'_legacy';
        Schema::rename($table, $legacy);
        Schema::create($table, $schema);

        $rows = DB::table($legacy)->get()->map(fn ($row) => (array) $row)->all();
        foreach ($transform($rows) as $row) {
            DB::table($table)->insert($row);
        }

        Schema::drop($legacy);
    }

    /** @return array<string, Closure(Blueprint): void> */
    private function tables(): array
    {
        return [
            'village_profiles' => function (Blueprint $table): void {
                $table->string('name', 160);
                $table->string('head_name', 160)->nullable();
                $table->string('postal_code', 5)->nullable();
                $table->string('address', 255)->nullable();
                $table->text('vision_mission')->nullable();
                $table->text('history')->nullable();
                $table->string('photo_path')->nullable();
                $table->string('head_photo_path')->nullable();
                $table->text('welcome_message')->nullable();
                $table->json('boundaries')->nullable();
            },
            'village_statistics' => function (Blueprint $table): void {
                $table->unsignedInteger('population')->default(0);
                $table->decimal('area_hectares', 12, 2)->default(0);
                $table->unsignedInteger('households')->default(0);
                $table->unsignedInteger('hamlets')->default(0);
                $table->unsignedInteger('rt')->default(0);
                $table->unsignedInteger('rw')->default(0);
                $table->unsignedInteger('male')->default(0);
                $table->unsignedInteger('female')->default(0);
                $table->json('age_breakdown')->nullable();
                $table->json('occupation_breakdown')->nullable();
            },
            'contact_settings' => function (Blueprint $table): void {
                $table->json('office_hours')->nullable();
                $table->string('email', 254)->nullable();
                $table->string('phone', 24)->nullable();
                $table->string('whatsapp', 24)->nullable();
                $table->text('facebook_url')->nullable();
                $table->text('instagram_url')->nullable();
                $table->text('youtube_url')->nullable();
            },
        ];
    }
};
