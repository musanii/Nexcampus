<?php

namespace App\Support;

use App\Models\Campus;
use Illuminate\Support\Facades\DB;

/**
 * Hands out gap-free numbers such as MAIN-INV-000001, one sequence per campus and document type.
 */
final class DocumentNumber
{
    private const PREFIXES = [
        'invoice' => 'INV',
        'receipt' => 'RCT',
        'admission' => 'ADM',
    ];

    public static function next(int $campusId, string $name): string
    {
        $number = DB::transaction(function () use ($campusId, $name): int {
            $row = DB::table('document_sequences')
                ->where('campus_id', $campusId)
                ->where('name', $name)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::table('document_sequences')->insert([
                    'campus_id' => $campusId,
                    'name' => $name,
                    'last_number' => 1,
                ]);

                return 1;
            }

            $next = $row->last_number + 1;

            DB::table('document_sequences')->where('id', $row->id)->update(['last_number' => $next]);

            return $next;
        });

        $code = Campus::findOrFail($campusId)->code;

        return sprintf('%s-%s-%06d', $code, self::PREFIXES[$name], $number);
    }
}
