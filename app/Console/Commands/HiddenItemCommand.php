<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RuntimeException;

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

    public function handle(): int
    {
        [$startRow, $startColumn] = $this->findStartingPosition();

        $probableLocations = $this->findProbableLocations(
            $startRow,
            $startColumn
        );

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

        $this->displayGrid(
            $this->markProbableLocations($probableLocations)
        );

        return self::SUCCESS;
    }

    /**
     * Locate X inside the grid.
     *
     * @return array{0: int, 1: int}
     */
    private function findStartingPosition(): array
    {
        foreach ($this->grid as $rowIndex => $row) {
            $columnIndex = strpos($row, 'X');

            if ($columnIndex !== false) {
                return [$rowIndex, $columnIndex];
            }
        }

        throw new RuntimeException(
            'The grid does not contain a player starting position.'
        );
    }

    /**
     * Try every valid combination where A, B, and C are at least one.
     *
     * @return array<int, array{
     *     row: int,
     *     column: int,
     *     a: int,
     *     b: int,
     *     c: int
     * }>
     */
    private function findProbableLocations(
        int $startRow,
        int $startColumn
    ): array {
        $locations = [];

        $northPositions = $this->reachablePositions(
            $startRow,
            $startColumn,
            -1,
            0
        );

        foreach ($northPositions as $northPosition) {
            $eastPositions = $this->reachablePositions(
                $northPosition['row'],
                $northPosition['column'],
                0,
                1
            );

            foreach ($eastPositions as $eastPosition) {
                $southPositions = $this->reachablePositions(
                    $eastPosition['row'],
                    $eastPosition['column'],
                    1,
                    0
                );

                foreach ($southPositions as $southPosition) {
                    $key = "{$southPosition['row']},{$southPosition['column']}";

                    /*
                     * The same endpoint could theoretically be reached by
                     * multiple step combinations. The coordinate key keeps
                     * each probable location unique.
                     */
                    $locations[$key] ??= [
                        'row' => $southPosition['row'],
                        'column' => $southPosition['column'],
                        'a' => $northPosition['steps'],
                        'b' => $eastPosition['steps'],
                        'c' => $southPosition['steps'],
                    ];
                }
            }
        }

        $locations = array_values($locations);

        usort(
            $locations,
            fn (array $first, array $second): int =>
                [$first['row'], $first['column']]
                <=>
                [$second['row'], $second['column']]
        );

        return $locations;
    }

    /**
     * Return every position reachable in one direction until blocked.
     *
     * @return array<int, array{row: int, column: int, steps: int}>
     */
    private function reachablePositions(
        int $startRow,
        int $startColumn,
        int $rowDirection,
        int $columnDirection
    ): array {
        $positions = [];
        $row = $startRow;
        $column = $startColumn;
        $steps = 0;

        while (true) {
            $row += $rowDirection;
            $column += $columnDirection;
            $steps++;

            if (!$this->isClearPath($row, $column)) {
                break;
            }

            $positions[] = [
                'row' => $row,
                'column' => $column,
                'steps' => $steps,
            ];
        }

        return $positions;
    }

    private function isClearPath(int $row, int $column): bool
    {
        if (
            $row < 0 ||
            $row >= count($this->grid) ||
            $column < 0 ||
            $column >= strlen($this->grid[$row])
        ) {
            return false;
        }

        return $this->grid[$row][$column] !== '#';
    }

    /**
     * Replace probable clear paths with $.
     *
     * @param array<int, array{
     *     row: int,
     *     column: int,
     *     a: int,
     *     b: int,
     *     c: int
     * }> $locations
     *
     * @return array<int, string>
     */
    private function markProbableLocations(array $locations): array
    {
        $markedGrid = $this->grid;

        foreach ($locations as $location) {
            $row = $location['row'];
            $column = $location['column'];

            if ($markedGrid[$row][$column] === '.') {
                $markedGrid[$row][$column] = '$';
            }
        }

        return $markedGrid;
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