<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'direction' => 'masuk',
            'type' => 'Surat',
            'number' => fake()->numerify('###/SK/XII/2026'),
            'subject' => fake()->sentence(4),
            'sender' => fake()->company(),
            'recipient' => fake()->name(),
            'logged_at' => now(),
            'status' => 'diterima',
        ];
    }

    public function outgoing(): static
    {
        return $this->state(['direction' => 'keluar', 'status' => 'diproses']);
    }
}
