<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('entries')->where('kind', 'product')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $data = json_decode($row->data, true);
                $dimensions = json_decode($row->product_dimensions ?? '{}', true);
                if (($data['category'] ?? null) === 'bracelet' && !empty($dimensions['bangle'])) {
                    $data['category'] = 'bangle';
                    DB::table('entries')->where('id', $row->id)->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve explicit category choices and product history.
    }
};
