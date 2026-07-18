<?php

namespace App\Console\Commands;

use App\Services\HiddenItemFinder;
use Illuminate\Console\Command;

class HiddenItemCommand extends Command
{
    protected $signature = 'hidden-item';

    protected $description = 'Find probable hidden item locations in the grid';

    /**
     * # = obstacle
     * . = clear path
     * X = starting position
     */
    private array $grid = [
        '########',
        '#......#',
        '#.###..#',
        '#...#.##',
        '#X#....#',
        '########',
    ];

    public function handle(HiddenItemFinder $finder): int
    {
        $probableLocations = $finder->find($this->grid);

        $this->info('Original grid:');
        $this->newLine();
        $this->displayGrid($this->grid);

        $this->newLine();
        $this->info('Probable item coordinates:');

        if ($probableLocations === []) {
            $this->warn('No valid probable locations were found.');

            return self::SUCCESS;
        }

        $this->table(
            ['Row', 'Column', 'North (A)', 'East (B)', 'South (C)'],
            array_map(
                fn (array $location): array => [
                    $location['row'] + 1,
                    $location['column'] + 1,
                    $location['a'],
                    $location['b'],
                    $location['c'],
                ],
                $probableLocations
            )
        );

        $this->newLine();
        $this->info('Grid with probable locations marked as $:');
        $this->newLine();

        $markedGrid = $finder->markLocations(
            $this->grid,
            $probableLocations
        );

        $this->displayGrid($markedGrid);

        return self::SUCCESS;
    }

    /**
     * @param array<int, string> $grid
     */
    private function displayGrid(array $grid): void
    {
        foreach ($grid as $row) {
            $this->line($row);
        }
    }
}