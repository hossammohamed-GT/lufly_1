<?php declare(strict_types=1);

namespace Database\Schema;

use Core\Database\Schema\Blueprint;
use Core\Database\Schema\SchemaDefinition;

class AnnouncementsSchema extends SchemaDefinition
{
    protected string $table = 'announcements';

    public function define(Blueprint $table): void
    {
        $table->id();
        $table->string_50('placement')->default('topbar')->index();
        $table->string_50('style')->default('promo')->index();
        $table->string_255('link_url')->nullable();

        // Home promotional cards and the independent delayed popup.
        $table->string_255('image_path')->nullable();
        $table->integer('image_width')->nullable();
        $table->integer('image_height')->nullable();
        $table->string('target_type', 20)->nullable();
        $table->bigInteger('target_id')->nullable();
        $table->integer('delay_ms')->nullable();
        $table->integer('duration_ms')->nullable();

        $table->boolean('is_active')->default(1)->index();
        $table->dateTime('starts_at')->nullable();
        $table->dateTime('ends_at')->nullable();
        $table->integer('sort_order')->default(0);
        $table->timestamps();
        $table->soft_delete();
    }
}
