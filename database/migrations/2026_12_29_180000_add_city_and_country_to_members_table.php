<?php

use App\Services\PostcodeDirectory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Der Ort kam bisher aus tb_city, die nur in alten Installationen gefüllt
     * ist. Jedes Mitglied speichert ihn jetzt selbst, dazu das Land. Die PLZ
     * wird Text, weil deutsche Postleitzahlen mit 0 beginnen können.
     */
    public function up(): void
    {
        $originalSqlMode = $this->allowZeroDates();

        Schema::table('tb_members', function (Blueprint $table) {
            $table->string('zip', 10)->nullable()->change();
            $table->string('city', 100)->nullable()->after('zip');
            $table->string('country', 60)->default(PostcodeDirectory::AUSTRIA)->after('city');
        });

        $this->restoreSqlMode($originalSqlMode);

        Schema::table('tb_member_applications', function (Blueprint $table) {
            $table->string('country', 60)->default(PostcodeDirectory::AUSTRIA)->after('city');
        });

        $this->markGermanAddresses('tb_members');
        $this->markGermanAddresses('tb_member_applications');
        $this->fillCities();
    }

    /**
     * Die PLZ bleibt Text: Zurück auf eine Zahl gingen führende Nullen verloren.
     */
    public function down(): void
    {
        Schema::table('tb_members', fn (Blueprint $table) => $table->dropColumn(['city', 'country']));
        Schema::table('tb_member_applications', fn (Blueprint $table) => $table->dropColumn('country'));
    }

    /**
     * Alte Datensätze können das Leerdatum 0000-00-00 enthalten. MySQL
     * schreibt beim Ändern der PLZ alle Zeilen neu und bräche daran ab.
     */
    private function allowZeroDates(): ?string
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return null;
        }

        $originalSqlMode = DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode;
        $modes = array_diff(explode(',', $originalSqlMode), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE']);

        DB::statement('SET SESSION sql_mode = ?', [implode(',', $modes)]);

        return $originalSqlMode;
    }

    private function restoreSqlMode(?string $sqlMode): void
    {
        if ($sqlMode !== null) {
            DB::statement('SET SESSION sql_mode = ?', [$sqlMode]);
        }
    }

    /**
     * Fünfstellige Postleitzahlen aus dem deutschen Verzeichnis. 39010 bis
     * 39100 gibt es auch in Südtirol, dort wird nichts geraten.
     */
    private function markGermanAddresses(string $table): void
    {
        $directory = new PostcodeDirectory;

        foreach (DB::table($table)->whereNotNull('zip')->distinct()->pluck('zip') as $zip) {
            if (preg_match('/^39(0\d\d|100)$/', (string) $zip) === 1) {
                continue;
            }

            if ($directory->places(PostcodeDirectory::GERMANY, (string) $zip) !== []) {
                DB::table($table)->where('zip', (string) $zip)->update(['country' => PostcodeDirectory::GERMANY]);
            }
        }
    }

    /**
     * Reihenfolge: bisher angezeigter Ort, Angabe aus der Online-Anmeldung,
     * Verzeichnis (nur wenn die PLZ zu einem einzigen Ort gehört).
     */
    private function fillCities(): void
    {
        $directory = new PostcodeDirectory;

        foreach (DB::table('tb_city')->orderByDesc('ID')->get() as $city) {
            DB::table('tb_members')->where('zip', (string) $city->zip)->update(['city' => trim($city->city) ?: null]);
        }

        $applications = DB::table('tb_member_applications')
            ->whereNotNull('memberID')
            ->whereNotNull('zip')
            ->whereNotNull('city')
            ->orderBy('applicationID')
            ->get(['memberID', 'zip', 'city']);

        foreach ($applications as $application) {
            DB::table('tb_members')
                ->where('memberID', $application->memberID)
                ->where('zip', (string) $application->zip)
                ->whereNull('city')
                ->update(['city' => $application->city]);
        }

        $remaining = DB::table('tb_members')
            ->whereNotNull('zip')
            ->whereNull('city')
            ->distinct()
            ->get(['zip', 'country']);

        foreach ($remaining as $address) {
            $place = $directory->uniquePlace($address->country, (string) $address->zip);

            if ($place !== null) {
                DB::table('tb_members')
                    ->where('zip', (string) $address->zip)
                    ->whereNull('city')
                    ->update(['city' => $place]);
            }
        }
    }
};
