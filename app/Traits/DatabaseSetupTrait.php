<?php

namespace App\Traits;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

trait DatabaseSetupTrait
{
    public function runLoginSetup(): void
    {
        $this->createTransactionTableIfNotExists('transaction_eur');
        $this->createTransactionTableIfNotExists('transaction_gbp');
        $this->createTransactionTableIfNotExists('transaction_cny');
        $this->createTransactionTableIfNotExists('transaction_aed');
        $this->createTransactionTableIfNotExists('transaction_inr');
        $this->createTransactionTableIfNotExists('transaction_usd');
        $this->createTransactionTableIfNotExists('transaction_hkd');
        $this->createWebhookDataTableIfNotExists();
        $this->createCronSettingTableIfNotExists();
        $this->createPasswordResetsTableIfNotExists();
        $this->createCacheLocksTableIfNotExists();
        $this->createCacheTableIfNotExists();

        $this->addOrModifyColumn(
            'party',
            'chat_id',
            "`chat_id` BIGINT NULL AFTER `party_name`"
        );

        $this->addOrModifyColumn(
            'party',
            'whatsapp_chat_id',
            "`whatsapp_chat_id` VARCHAR(255) NULL AFTER `chat_id`"
        );

        $this->addOrModifyColumn(
            'groups',
            'chat_id',
            "`chat_id` VARCHAR(255) NULL AFTER `group_name`"
        );

        $this->addOrModifyColumn(
            'groups',
            'whatsapp_chat_id',
            "`whatsapp_chat_id` VARCHAR(255) NULL AFTER `chat_id`"
        );

        $this->addOrModifyColumn(
            'users',
            'telegram_user_id',
            "`telegram_user_id` BIGINT NULL AFTER `id`"
        );

        $this->addOrModifyColumn(
            'users',
            'whatsapp_user_id',
            "`whatsapp_user_id` VARCHAR(255) NULL AFTER `telegram_user_id`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'source_type',
            "`source_type` TINYINT(4) NOT NULL DEFAULT '2' COMMENT '0=telegram,1=whatsapp,2=default' AFTER `receiver_message`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'chat_id',
            "`chat_id` VARCHAR(255) NULL AFTER `group_name`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'group_id',
            "`group_id` VARCHAR(255) NULL DEFAULT NULL AFTER `chat_id`"
        );

        $this->addOrModifyColumn(
            'cron_settings',
            'cron_enabled',
            "`cron_enabled` TINYINT(1) NULL DEFAULT '0' COMMENT '0=disable, 1=enable ' AFTER `image`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'instance_id',
            "`instance_id` VARCHAR(255) NULL AFTER `file`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'source_account',
            "`source_account` VARCHAR(255) NULL AFTER `instance_id`"
        );

        $this->addOrModifyColumn(
            'webhook_data',
            'unique_message_id',
            "`unique_message_id` VARCHAR(255) NULL AFTER `source_account`"
        );

        $this->addOrModifyColumn(
            'party',
            'email',
            "`email` VARCHAR(255) NULL AFTER `whatsapp_chat_id`"
        );

        $this->addOrModifyColumn(
            'party',
            'whatsapp_no',
            "`whatsapp_no` VARCHAR(255) NULL AFTER `email`"
        );

        $this->addOrModifyColumn(
            'party',
            'password',
            "`password` VARCHAR(255) NULL AFTER `whatsapp_no`"
        );

        $this->addOrModifyColumn(
            'party',
            'otp',
            "`otp` VARCHAR(255) NULL AFTER `whatsapp_no`"
        );

        $this->addOrModifyColumn(
            'party',
            'twofa_method',
            "`twofa_method` JSON NULL COMMENT '1: Email, 2: SMS, 3: WhatsApp, 4: Google Authenticator' AFTER `whatsapp_no`"
        );

        $this->addOrModifyColumn(
            'party',
            'updated_at',
            "`updated_at` TIMESTAMP NULL DEFAULT NULL AFTER `group_id`"
        );

        $this->addOrModifyColumn(
            'party',
            'google2fa_secret',
            "`google2fa_secret` VARCHAR(255) NULL COMMENT 'Google Authenticator Secret Key' AFTER `twofa_method`"
        );

        $this->addOrModifyColumn(
            'party',
            'is_2fa_verified',
            "`is_2fa_verified` VARCHAR(255) NULL AFTER `google2fa_secret`"
        );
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
                // $table->string('instance_id')->default(env('WHATSAPP_INSTANCE_ID', '52043'));
                // $table->string('source_account')->default(env('WHATSAPP_ACCOUNT_LABEL', 'wappi_wp_acc_1'));
                $table->string('instance_id')->nullable();
                $table->string('source_account')->nullable();
                $table->string('unique_message_id')->nullable();
                $table->longText('data')->collation('utf8mb4_bin')->nullable();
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
                    `note` VARCHAR(255) NOT NULL,
                    `dr_party_balance` INT NOT NULL,
                    `cr_party_balance` INT NOT NULL,
                    `info` TINYINT(1) NOT NULL DEFAULT 0,
                    `actual_rate` DECIMAL(10,2) NULL,
                    `map` VARCHAR(30) NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
            ");
        }

        $this->addOrModifyColumn(
            $tableName,
            'attachment',
            "`attachment` VARCHAR(255) NULL AFTER `map`"
        );

        $this->addOrModifyColumn(
            $tableName,
            'note',
            "`note` LONGTEXT"
        );

        $this->addOrModifyColumn(
            $tableName,
            'long_note',
            "`long_note` LONGTEXT NULL AFTER `note`"
        );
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
        if (!Schema::hasTable('password_resets')) {
            Schema::create('password_resets', function (Blueprint $table) {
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

    private function createCacheLocksTableIfNotExists(): void
    {
        if (!Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->bigInteger('expiration');
            });
        }
    }

    private function createCacheTableIfNotExists(): void
    {
        if (!Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key', 255)->primary();
                $table->longText('value');
                $table->bigInteger('expiration')->nullable();
            });
        }
    }
}
