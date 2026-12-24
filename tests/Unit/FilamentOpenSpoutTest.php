<?php

use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use OpenSpout\Common\Entity\Style\Style;

it('preserves values and styles when Filament builds OpenSpout spreadsheet rows', function (): void {
    $exporter = new class(new Export, [], []) extends Exporter
    {
        public static function getColumns(): array
        {
            return [];
        }

        public static function getCompletedNotificationBody(Export $export): string
        {
            return '';
        }
    };

    $style = new Style(fontBold: true);
    $header = $exporter->makeXlsxHeaderRow(['Product', 'Quantity'], $style);
    $row = $exporter->makeXlsxRow(['Book', 2]);

    expect($header->toArray())->toBe(['Product', 'Quantity'])
        ->and($header->cells[0]->style)->toBe($style)
        ->and($header->cells[1]->style)->toBe($style)
        ->and($row->toArray())->toBe(['Book', 2]);
});
