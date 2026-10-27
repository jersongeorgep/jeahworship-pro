<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalogue schema for the product marketplace.
     *
     * The legacy `products` table (created 2026_02_21) only carried a free
     * text category and a three value status enum. The marketplace needs a
     * proper category tree, product variations, richer media handling,
     * approval/publication state and a review + report trail.
     *
     * Columns and constraints are added defensively so the migration can be
     * re-run on a database that a previous attempt only half upgraded.
     */
    public function up(): void
    {
        if (! Schema::hasTable('marketplace_categories')) {
            Schema::create('marketplace_categories', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('parent_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('icon')->nullable();
                $table->string('image')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['parent_id', 'position'], 'marketplace_categories_parent_position_index');
            });
        }

        $this->addForeign('marketplace_categories', ['parent_id'], 'marketplace_categories', ['id'], 'set null');

        $this->addColumn('products', 'slug', fn (Blueprint $t) => $t->string('slug')->nullable());
        $this->addColumn('products', 'marketplace_category_id', fn (Blueprint $t) => $t->unsignedBigInteger('marketplace_category_id')->nullable());
        $this->addColumn('products', 'subcategory_id', fn (Blueprint $t) => $t->unsignedBigInteger('subcategory_id')->nullable());
        $this->addColumn('products', 'sku', fn (Blueprint $t) => $t->string('sku', 100)->nullable());
        $this->addColumn('products', 'brand', fn (Blueprint $t) => $t->string('brand')->nullable());
        $this->addColumn('products', 'condition', fn (Blueprint $t) => $t->enum('condition', ['new', 'used', 'refurbished'])->default('new'));
        $this->addColumn('products', 'condition_notes', fn (Blueprint $t) => $t->text('condition_notes')->nullable());
        $this->addColumn('products', 'is_active', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
        $this->addColumn('products', 'is_published', fn (Blueprint $t) => $t->boolean('is_published')->default(false));
        $this->addColumn('products', 'shipping_fee', fn (Blueprint $t) => $t->decimal('shipping_fee', 10, 2)->default(0));
        $this->addColumn('products', 'free_shipping_threshold', fn (Blueprint $t) => $t->decimal('free_shipping_threshold', 10, 2)->nullable());
        $this->addColumn('products', 'is_returnable', fn (Blueprint $t) => $t->boolean('is_returnable')->default(true));
        $this->addColumn('products', 'return_window_days', fn (Blueprint $t) => $t->unsignedSmallInteger('return_window_days')->default(7));
        $this->addColumn('products', 'weight_kg', fn (Blueprint $t) => $t->decimal('weight_kg', 8, 2)->nullable());
        $this->addColumn('products', 'approved_at', fn (Blueprint $t) => $t->timestamp('approved_at')->nullable());
        $this->addColumn('products', 'approved_by', fn (Blueprint $t) => $t->unsignedBigInteger('approved_by')->nullable());
        $this->addColumn('products', 'rejection_reason', fn (Blueprint $t) => $t->text('rejection_reason')->nullable());
        $this->addColumn('products', 'suspended_at', fn (Blueprint $t) => $t->timestamp('suspended_at')->nullable());
        $this->addColumn('products', 'rating_average', fn (Blueprint $t) => $t->decimal('rating_average', 3, 2)->default(0));
        $this->addColumn('products', 'rating_count', fn (Blueprint $t) => $t->unsignedInteger('rating_count')->default(0));
        $this->addColumn('products', 'sold_count', fn (Blueprint $t) => $t->unsignedInteger('sold_count')->default(0));
        $this->addColumn('products', 'views', fn (Blueprint $t) => $t->unsignedInteger('views')->default(0));

        $this->addForeign('products', ['marketplace_category_id'], 'marketplace_categories', ['id'], 'set null');
        $this->addForeign('products', ['subcategory_id'], 'marketplace_categories', ['id'], 'set null');
        $this->addForeign('products', ['approved_by'], 'users', ['id'], 'set null');

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasIndex('products', 'products_vendor_status_index')) {
                $table->index(['vendor_id', 'status'], 'products_vendor_status_index');
            }
            if (! Schema::hasIndex('products', 'products_category_status_index')) {
                $table->index(['marketplace_category_id', 'status'], 'products_category_status_index');
            }
            if (! Schema::hasIndex('products', 'products_slug_index')) {
                $table->index('slug', 'products_slug_index');
            }
        });

        // `status` gains "suspended" so an administrator can pull a live
        // listing back without deleting it. MySQL cannot widen an enum with
        // the schema builder alone, so the column is redefined directly.
        DB::statement(
            "ALTER TABLE `products` MODIFY `status` ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending'"
        );

        $this->addColumn('product_media', 'disk', fn (Blueprint $t) => $t->string('disk')->default('public'));
        $this->addColumn('product_media', 'mime_type', fn (Blueprint $t) => $t->string('mime_type')->nullable());
        $this->addColumn('product_media', 'size', fn (Blueprint $t) => $t->unsignedInteger('size')->nullable());
        $this->addColumn('product_media', 'position', fn (Blueprint $t) => $t->unsignedInteger('position')->default(0));
        $this->addColumn('product_media', 'alt_text', fn (Blueprint $t) => $t->string('alt_text')->nullable());

        Schema::table('product_media', function (Blueprint $table) {
            if (! Schema::hasIndex('product_media', 'product_media_product_position_index')) {
                $table->index(['product_id', 'position'], 'product_media_product_position_index');
            }
        });

        Schema::create('product_variations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->string('value');
            $table->string('sku', 100)->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'position'], 'product_variations_product_position_index');
        });

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();

            $table->unique(['product_id', 'user_id', 'order_id'], 'product_reviews_product_user_order_unique');
            $table->index(['product_id', 'status'], 'product_reviews_product_status_index');
        });

        Schema::create('product_reports', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason');
            $table->text('details')->nullable();
            $table->enum('status', ['open', 'reviewing', 'resolved', 'dismissed'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'product_reports_status_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reports');
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('product_variations');

        Schema::table('product_media', function (Blueprint $table) {
            $table->dropIndex('product_media_product_position_index');
            $table->dropColumn(['disk', 'mime_type', 'size', 'position', 'alt_text']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_vendor_status_index');
            $table->dropIndex('products_category_status_index');
            $table->dropIndex('products_slug_index');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('subcategory_id');
            $table->dropConstrainedForeignId('marketplace_category_id');
            $table->dropColumn([
                'slug', 'sku', 'brand', 'condition', 'condition_notes', 'is_active', 'is_published',
                'shipping_fee', 'free_shipping_threshold', 'is_returnable', 'return_window_days',
                'weight_kg', 'approved_at', 'rejection_reason', 'suspended_at',
                'rating_average', 'rating_count', 'sold_count', 'views',
            ]);
        });

        DB::statement(
            "ALTER TABLE `products` MODIFY `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'"
        );

        Schema::dropIfExists('marketplace_categories');
    }

    /**
     * Add a single column when it is not already present.
     */
    private function addColumn(string $table, string $column, callable $definition): void
    {
        if (Schema::hasColumn($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($definition) {
            $definition($blueprint);
        });
    }

    /**
     * Add a foreign key constraint when the column set is not already
     * constrained.
     */
    private function addForeign(string $table, array $columns, string $refTable, array $refColumns, string $onDelete): void
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $existing = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $columns[0]]
        );

        if ($existing !== []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $columns, $refTable, $refColumns, $onDelete) {
            $blueprint->foreign($columns, $this->foreignName($table, $columns))
                ->references($refColumns)
                ->on($refTable)
                ->onDelete($onDelete);
        });
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function foreignName(string $table, array $columns): string
    {
        $base = $table.'_'.implode('_', $columns).'_foreign';

        return strlen($base) > 64 ? substr($base, 0, 61).'_fk' : $base;
    }
};
