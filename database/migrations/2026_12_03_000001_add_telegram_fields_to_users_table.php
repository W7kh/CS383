<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bonus feature: Telegram bot.
 *   telegram_chat_id    - the Telegram chat linked to this account (null = not connected)
 *   telegram_link_token - one-time code used in the t.me/<bot>?start=<code> link
 *   telegram_locale     - language for bot replies and notifications ('en' / 'ar')
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegram_chat_id', 32)->nullable()->unique()->after('phone');
            $table->string('telegram_link_token', 64)->nullable()->unique()->after('telegram_chat_id');
            $table->string('telegram_locale', 5)->default('en')->after('telegram_link_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_chat_id']);
            $table->dropUnique(['telegram_link_token']);
            $table->dropColumn(['telegram_chat_id', 'telegram_link_token', 'telegram_locale']);
        });
    }
};
