<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class HiddenItemCommandTest extends TestCase
{
    public function test_it_finds_and_displays_probable_hidden_item_locations(): void
    {
        $exitCode = Artisan::call('hidden-item');

        $output = Artisan::output();

        $this->assertSame(0, $exitCode);

        $this->assertStringContainsString(
            'Probable item coordinates:',
            $output
        );

        $this->assertStringContainsString(
            'Grid with probable locations marked as $:',
            $output
        );

        $expectedCoordinates = [
            ['3', '6', '3', '4', '1'],
            ['3', '7', '3', '5', '1'],
            ['4', '6', '3', '4', '2'],
            ['5', '4', '1', '2', '1'],
            ['5', '6', '3', '4', '3'],
        ];

        foreach ($expectedCoordinates as $coordinate) {
            foreach ($coordinate as $value) {
                $this->assertStringContainsString($value, $output);
            }
        }

        $this->assertStringContainsString('#.###$$#', $output);
        $this->assertStringContainsString('#...#$##', $output);
        $this->assertStringContainsString('#X#$.$.#', $output);
    }
}