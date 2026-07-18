<?php

namespace App\Services;

use RuntimeException;

class HiddenItemFinder
{
    /**
     * @param array<int, string> $grid
     *
     * @return array<int, array{
     *     row: int,
     *     column: int,
     *     a: int,
     *     b: int,
     *     c: int
     * }>
     */
    public function find(array $grid): array
    {
        [$startRow, $startColumn] = $this->findStartingPosition($grid);

        $locations = [];

        $northPositions = $this->reachablePositions(
            $grid,
            $startRow,
            $startColumn,
            -1,
            0
        );

        foreach ($northPositions as $northPosition) {
            $eastPositions = $this->reachablePositions(
                $grid,
                $northPosition['row'],
                $northPosition['column'],
                0,
                1
            );

            foreach ($eastPositions as $eastPosition) {
                $southPositions = $this->reachablePositions(
                    $grid,
                    $eastPosition['row'],
                    $eastPosition['column'],
                    1,
                    0
                );

                foreach ($southPositions as $southPosition) {
                    $key = "{$southPosition['row']},{$southPosition['column']}";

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
     * @param array<int, string> $grid
     *
     * @return array<int, string>
     */
    public function markLocations(array $grid, array $locations): array
    {
        foreach ($locations as $location) {
            $row = $location['row'];
            $column = $location['column'];

            if ($grid[$row][$column] === '.') {
                $grid[$row][$column] = '$';
            }
        }

        return $grid;
    }

    /**
     * @param array<int, string> $grid
     *
     * @return array{0: int, 1: int}
     */
    private function findStartingPosition(array $grid): array
    {
        foreach ($grid as $rowIndex => $row) {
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
     * @param array<int, string> $grid
     *
     * @return array<int, array{
     *     row: int,
     *     column: int,
     *     steps: int
     * }>
     */
    private function reachablePositions(
        array $grid,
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

            if (!$this->isClearPath($grid, $row, $column)) {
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

    /**
     * @param array<int, string> $grid
     */
    private function isClearPath(
        array $grid,
        int $row,
        int $column
    ): bool {
        if (
            $row < 0 ||
            $row >= count($grid) ||
            $column < 0 ||
            $column >= strlen($grid[$row])
        ) {
            return false;
        }

        return $grid[$row][$column] !== '#';
    }
}