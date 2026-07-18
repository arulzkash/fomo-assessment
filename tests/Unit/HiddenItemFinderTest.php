<?php

namespace Tests\Unit;

use App\Services\HiddenItemFinder;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class HiddenItemFinderTest extends TestCase
{
    private array $grid = [
        '########',
        '#......#',
        '#.###..#',
        '#...#.##',
        '#X#....#',
        '########',
    ];

    public function test_it_returns_the_exact_probable_locations(): void
    {
        $finder = new HiddenItemFinder();

        $locations = $finder->find($this->grid);

        $this->assertSame([
            [
                'row' => 2,
                'column' => 5,
                'a' => 3,
                'b' => 4,
                'c' => 1,
            ],
            [
                'row' => 2,
                'column' => 6,
                'a' => 3,
                'b' => 5,
                'c' => 1,
            ],
            [
                'row' => 3,
                'column' => 5,
                'a' => 3,
                'b' => 4,
                'c' => 2,
            ],
            [
                'row' => 4,
                'column' => 3,
                'a' => 1,
                'b' => 2,
                'c' => 1,
            ],
            [
                'row' => 4,
                'column' => 5,
                'a' => 3,
                'b' => 4,
                'c' => 3,
            ],
        ], $locations);
    }

    public function test_it_marks_probable_locations_on_the_grid(): void
    {
        $finder = new HiddenItemFinder();

        $locations = $finder->find($this->grid);
        $markedGrid = $finder->markLocations($this->grid, $locations);

        $this->assertSame([
            '########',
            '#......#',
            '#.###$$#',
            '#...#$##',
            '#X#$.$.#',
            '########',
        ], $markedGrid);
    }

    public function test_it_throws_an_exception_when_starting_position_is_missing(): void
    {
        $finder = new HiddenItemFinder();

        $gridWithoutPlayer = [
            '#####',
            '#...#',
            '#...#',
            '#####',
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The grid does not contain a player starting position.'
        );

        $finder->find($gridWithoutPlayer);
    }
}