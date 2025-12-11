<?php

namespace App\Traits;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

trait DatabaseSetupTrait
{
    public function runLoginSetup(): void
    {
        $this->createCronSettingTableIfNotExists();
        $this->createGroupTableIfNotExists();
        $this->createPartyTableIfNotExists();
        $this->createTransactionTableIfNotExists('transaction_aed');
        $this->createTransactionTableIfNotExists('transaction_cny');
        $this->createTransactionTableIfNotExists('transaction_eur');
        $this->createTransactionTableIfNotExists('transaction_gbp');
        $this->createTransactionTableIfNotExists('transaction_hkd');
        $this->createTransactionTableIfNotExists('transaction_inr');
        $this->createTransactionTableIfNotExists('transaction_usd');
        $this->createWebhookDataTableIfNotExists();
        $this->createPasswordResetsTableIfNotExists();
        $this->createCacheLocksTableIfNotExists();
        $this->createCacheTableIfNotExists();
        $this->createUsersTableIfNotExists();
        $this->createSessionsTableIfNotExists();
        $this->createPendingTransactionsTableIfNotExists();

        $this->addOrModifyColumn(
            'pending_transactions',
            'info',
            "`info` TINYINT(1) DEFAULT 0 AFTER `include_attachment`"
        );

        $this->addOrModifyColumn(
            'pending_transactions',
            'actual_rate',
            "`actual_rate` DECIMAL(10,2) NULL AFTER `info`"
        );



        $this->addOrModifyColumn(
            'pending_transactions',
            'map',
            "`map` VARCHAR(30) NULL AFTER `actual_rate`"
        );

        $this->addOrModifyColumn(
            'pending_transactions',
            'p_tran_id',
            "`p_tran_id` VARCHAR(50) NULL AFTER `map`"
        );

        $this->addOrModifyColumn(
            'pending_transactions',
            'tran_type',
            "`tran_type` VARCHAR(100) NULL AFTER `p_tran_id`"
        );

        $this->addOrModifyColumn(
            'party',
            'update_log',
            "`update_log` LONGTEXT NULL AFTER `group_id`"
        );
    }


    private function createGroupTableIfNotExists(): void
    {
        if (!Schema::hasTable('groups')) {
            Schema::create('groups', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id')->nullable();
                $table->string('group_name');
                $table->string('chat_id')->nullable();
                $table->string('whatsapp_chat_id')->nullable();
                $table->timestamp('timest')->useCurrent();
            });
        }
    }

    private function createPartyTableIfNotExists(): void
    {
        if (!Schema::hasTable('party')) {
            Schema::create('party', function (Blueprint $table) {
                $table->increments('srn');
                $table->timestamp('timest')->useCurrent();
                $table->integer('user_id');
                $table->text('party_name');
                $table->bigInteger('chat_id')->nullable();
                $table->string('whatsapp_chat_id')->nullable();
                $table->string('email')->nullable();
                $table->string('whatsapp_no')->nullable();
                $table->longText('twofa_method')->nullable()->comment('1: Email, 2: SMS, 3: WhatsApp, 4: Google Authenticator');
                $table->string('google2fa_secret')->nullable()->comment('Google Authenticator Secret Key');
                $table->string('is_2fa_verified')->nullable();
                $table->string('otp')->nullable();
                $table->string('password')->nullable();
                $table->integer('ac_number');
                $table->text('details');
                $table->integer('group_id')->nullable()->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }
    }


    private function createWebhookDataTableIfNotExists(): void
    {
        if (!Schema::hasTable('webhook_data')) {
            Schema::create('webhook_data', function (Blueprint $table) {
                $table->id();
                $table->string('full_name', 250)->nullable();
                $table->string('group_name')->nullable();
                $table->string('chat_id')->nullable();
                $table->string('group_id')->nullable();
                $table->text('message')->nullable();
                $table->text('receiver_message')->nullable();
                $table->tinyInteger('source_type')->default(2)->comment('0=telegram,1=whatsapp,2=default');
                $table->string('image')->nullable();
                $table->string('file')->nullable();
                $table->string('instance_id')->nullable();
                $table->string('source_account')->nullable();
                $table->string('unique_message_id')->nullable();
                $table->longText('data')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    private function createTransactionTableIfNotExists(string $tableName): void
    {
        if (!Schema::hasTable($tableName)) {
            DB::statement("
            CREATE TABLE `{$tableName}` (
                `srn` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `timest` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `user_id` INT NOT NULL,
                `dr_party` INT NOT NULL,
                `cr_party` INT NOT NULL,
                `amount` INT NOT NULL,
                `note` LONGTEXT NOT NULL,
                `long_note` LONGTEXT NULL,
                `dr_party_balance` INT NOT NULL,
                `cr_party_balance` INT NOT NULL,
                `info` TINYINT(1) NOT NULL DEFAULT 0,
                `actual_rate` DECIMAL(10,2) NULL,
                `map` VARCHAR(30) NULL,
                `attachment` VARCHAR(255) NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
        ");
        }
        // else {
        //     if (!Schema::hasColumn($tableName, 'status')) {
        //         DB::statement("ALTER TABLE `{$tableName}` ADD `status` VARCHAR(50) NULL AFTER `attachment`");
        //     }
        // }
    }

    private function createCronSettingTableIfNotExists(): void
    {
        if (!Schema::hasTable('cron_settings')) {
            Schema::create('cron_settings', function (Blueprint $table) {
                $table->id();
                $table->string('cron_balance_time')->nullable();
                $table->string('interval_time')->nullable();
                $table->string('text')->nullable();
                $table->string('image')->nullable();
                $table->tinyInteger('cron_enabled')->default(0)->comment('0=disable,1=enable');
                $table->timestamps();
            });
        }
    }

    private function createPasswordResetsTableIfNotExists(): void
    {
        if (!Schema::hasTable('portal_password_reset_tokens')) {
            Schema::create('portal_password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->index();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    private function addOrModifyColumn(string $table, string $column, string $addDefinition, string $modifyDefinition = null, string $logLabel = ''): void
    {
        if (!Schema::hasColumn($table, $column)) {
            DB::statement("ALTER TABLE `{$table}` ADD {$addDefinition}");
        } else {
            $modifyDefinition = $modifyDefinition ?? $addDefinition;
            DB::statement("ALTER TABLE `{$table}` CHANGE `{$column}` {$modifyDefinition}");
        }
    }

    private function createCacheTableIfNotExists(): void
    {
        if (!Schema::hasTable('book_cache')) {
            Schema::create('book_cache', function (Blueprint $table) {
                $table->string('key', 255)->primary();
                $table->longText('value');
                $table->bigInteger('expiration')->nullable();
            });
        }
    }


    private function createCacheLocksTableIfNotExists(): void
    {
        if (!Schema::hasTable('book_cache_locks')) {
            Schema::create('book_cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->bigInteger('expiration');
            });
        }
    }

    private function createUsersTableIfNotExists(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->increments('id');
                $table->bigInteger('telegram_user_id')->nullable();
                $table->string('whatsapp_user_id')->nullable();
                $table->timestamp('timest')->useCurrent();
                $table->text('user_name');
                $table->text('password');
                $table->tinyInteger('type')->nullable();
            });

            DB::table('users')->insert([
                'user_name' => 'jp',
                'password' => Hash::make('123456'),
                'type' => 1,
                'timest' => now(),
            ]);
        }
    }

    private function createSessionsTableIfNotExists(): void
    {
        if (!Schema::hasTable('book_sessions')) {
            Schema::create('book_sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    private function createPendingTransactionsTableIfNotExists(): void
    {
        if (!Schema::hasTable('pending_transactions')) {
            Schema::create('pending_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('dr_party')->nullable();
                $table->unsignedBigInteger('cr_party')->nullable();
                $table->string('currency', 10)->nullable();
                $table->integer('tr_amount')->nullable();
                $table->string('status', 50)->nullable();
                $table->timestamp('timest')->useCurrent(); // Default current timestamp
                $table->longText('note');
                $table->longText('long_note')->nullable();
                $table->string('attachment', 255)->nullable();
                $table->boolean('include_attachment')->default(false)
                    ->comment('1 = include attachment in notification, 0 = exclude');
                $table->tinyInteger('info')->default(0);
                $table->decimal('actual_rate', 10, 2)->nullable();
                $table->string('map', 30)->nullable();
                $table->timestamps();
            });
        }
    }
}
