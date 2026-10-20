<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('published_ad_pickup_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->string('contact_name')->nullable();
            $table->string('city');
            $table->string('street')->nullable();
            $table->text('address_line');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['city']);
            $table->index(['street']);
            $table->index(['published_ad_id', 'sort_order']);
        });

        Schema::create('published_ad_destination_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->string('recipient_name')->nullable();
            $table->string('city');
            $table->string('street')->nullable();
            $table->text('address_line');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['city']);
            $table->index(['street']);
            $table->index(['published_ad_id', 'sort_order']);
        });

        $this->backfillLocations();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('published_ad_destination_locations');
        Schema::dropIfExists('published_ad_pickup_locations');
    }

    private function backfillLocations(): void
    {
        DB::table('published_ads')
            ->orderBy('id')
            ->select(['id', 'pickup_address', 'destination_address', 'destinations'])
            ->each(function (object $ad): void {
                if (filled($ad->pickup_address)) {
                    DB::table('published_ad_pickup_locations')->insert([
                        'published_ad_id' => $ad->id,
                        'sort_order' => 1,
                        'city' => $this->cityFromAddress((string) $ad->pickup_address),
                        'street' => $this->streetFromAddress((string) $ad->pickup_address),
                        'address_line' => (string) $ad->pickup_address,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $destinations = collect(json_decode((string) $ad->destinations, true))
                    ->filter(fn (mixed $destination): bool => is_array($destination) && filled($destination['address'] ?? null))
                    ->values();

                if ($destinations->isEmpty() && filled($ad->destination_address)) {
                    $destinations = collect([
                        [
                            'address' => (string) $ad->destination_address,
                            'recipient_name' => null,
                            'notes' => null,
                        ],
                    ]);
                }

                $destinations
                    ->take(5)
                    ->each(function (array $destination, int $index) use ($ad): void {
                        $address = (string) $destination['address'];

                        DB::table('published_ad_destination_locations')->insert([
                            'published_ad_id' => $ad->id,
                            'sort_order' => $index + 1,
                            'recipient_name' => $destination['recipient_name'] ?? null,
                            'city' => $this->cityFromAddress($address),
                            'street' => $this->streetFromAddress($address),
                            'address_line' => $address,
                            'notes' => $destination['notes'] ?? null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    });
            });
    }

    private function cityFromAddress(string $address): string
    {
        $parts = array_map('trim', explode(',', $address));

        return end($parts) ?: $address;
    }

    private function streetFromAddress(string $address): ?string
    {
        $parts = array_map('trim', explode(',', $address));

        return $parts[0] ?? null;
    }
};
