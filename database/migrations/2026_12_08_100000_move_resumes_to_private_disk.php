<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Move resumes uploaded before this release from the public disk to the
     * private disk and give them random names.
     */
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        DB::table('applications')->whereNotNull('resume_path')->orderBy('id')->each(function (object $row) use ($public, $private) {
            if (! $public->exists($row->resume_path)) {
                return;
            }

            $extension = pathinfo($row->resume_path, PATHINFO_EXTENSION) ?: 'pdf';
            $path = 'resumes/'.Str::random(40).'.'.$extension;

            $private->put($path, (string) $public->get($row->resume_path));
            DB::table('applications')->where('id', $row->id)->update(['resume_path' => $path]);
            $public->delete($row->resume_path);
        });
    }

    public function down(): void
    {
        //
    }
};
