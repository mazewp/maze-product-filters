<?php
/**
 * Creates `mazewp_mpf_presets`: one row per filter preset, with its live definition, its working draft and its
 * placement rules (RM 13.4).
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use Illuminate\MazeProductFilters\Database\Migrations\Migration;
use Illuminate\MazeProductFilters\Database\Schema\Blueprint;
use Illuminate\MazeProductFilters\Support\Facades\Schema;

return new class extends Migration
{
    protected string $tableName = 'mazewp_mpf_presets';

    protected string $action = 'create';

    protected string $plugin = 'maze-product-filters';

    protected string $version = '1.0.0';

    public function up(): void
    {
        Schema::create('mazewp_mpf_presets', function (Blueprint $table) {
            $table->id();
            $table->string('uuid', 36)->unique();
            $table->string('slug', 100)->unique();
            $table->string('name', 191)->default('');
            $table->string('status', 16)->default('draft')->index();
            $table->integer('priority')->default(10);
            $table->smallInteger('schema_version')->default(1);
            $table->longText('definition_json')->nullable();
            $table->longText('draft_json')->nullable();
            $table->string('draft_digest', 64)->default('');
            $table->longText('placement_json')->nullable();
            $table->unsignedBigInteger('updated_by')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mazewp_mpf_presets');
    }
};
