<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create gift_occasions table (Story 2)
        Schema::create('gift_occasions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('label_translation_key')->nullable();
            $table->integer('position')->nullable();
            $table->timestamps();
        });

        // Create gift_states table (Story 2)
        Schema::create('gift_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('label')->nullable();
            $table->string('label_translation_key')->nullable();
            $table->integer('position')->nullable();
            $table->timestamps();
        });

        // Create gifts table (Story 1)
        Schema::create('gifts', function (Blueprint $table) {
            $table->id();
            $table->uuid('contact_id');
            $table->uuid('giver_contact_id')->nullable();
            $table->uuid('recipient_contact_id')->nullable();
            $table->unsignedBigInteger('life_event_id')->nullable();
            $table->unsignedBigInteger('gift_occasion_id')->nullable();
            $table->unsignedBigInteger('gift_state_id')->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->string('type'); // 'received' or 'given'
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('estimated_price')->nullable(); // Stored in cents
            $table->string('url')->nullable(); // Product/link URL
            $table->string('photo_url')->nullable();
            $table->boolean('is_an_idea')->default(false);
            $table->boolean('thank_you_sent')->default(false);
            $table->date('thank_you_sent_at')->nullable();
            $table->text('thank_you_note')->nullable();
            $table->date('received_at')->nullable();
            $table->date('given_at')->nullable();
            $table->date('bought_at')->nullable();
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('contact_id')
                ->references('id')
                ->on('contacts')
                ->onDelete('cascade');

            $table->foreign('giver_contact_id')
                ->references('id')
                ->on('contacts')
                ->onDelete('set null');

            $table->foreign('recipient_contact_id')
                ->references('id')
                ->on('contacts')
                ->onDelete('set null');

            $table->foreign('life_event_id')
                ->references('id')
                ->on('life_events')
                ->onDelete('set null');

            // Note: Foreign keys for gift_occasion_id and gift_state_id will be added
            // in Story 2 migration after those tables are created

            $table->foreign('currency_id')
                ->references('id')
                ->on('currencies')
                ->onDelete('set null');

            // Indexes for performance
            $table->index('contact_id', 'idx_gifts_contact');
            $table->index('giver_contact_id', 'idx_gifts_giver');
            $table->index('recipient_contact_id', 'idx_gifts_recipient');
            $table->index('life_event_id', 'idx_gifts_event');
            $table->index(['contact_id', 'type'], 'idx_gifts_contact_type');
            $table->index(['contact_id', 'gift_occasion_id'], 'idx_gifts_contact_occasion');
            $table->index(['type', 'thank_you_sent'], 'idx_gifts_thank_you_pending');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gifts');
        Schema::dropIfExists('gift_states');
        Schema::dropIfExists('gift_occasions');
    }
};
