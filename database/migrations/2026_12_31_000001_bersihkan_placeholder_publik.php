<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $whatsapp = DB::table('settings')->where('key', 'whatsapp')->value('value');

        if ($whatsapp !== null) {
            $digits = preg_replace('/\D/', '', (string) $whatsapp);

            if ($digits === '62000000000' || preg_match('/^0+$/', $digits)) {
                DB::table('settings')->where('key', 'whatsapp')->update([
                    'value' => '',
                    'updated_at' => now(),
                ]);
                Cache::forget('setting.whatsapp');
            }
        }

        DB::table('information')
            ->where('action_url', 'like', '%contohFormOprec%')
            ->update([
                'action_url' => '',
                'updated_at' => now(),
            ]);

        Cache::forget('chatbot.hipmi_context');
    }

    public function down(): void
    {
        // Pembersihan data placeholder tidak dikembalikan.
    }
};
