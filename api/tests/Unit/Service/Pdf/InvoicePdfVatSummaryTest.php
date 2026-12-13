<?php

declare(strict_types=1);

namespace MyInvoice\Tests\Unit\Service\Pdf;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class InvoicePdfVatSummaryTest extends TestCase
{
    public function testCreditNotePrintsNegativeVatInBothCurrenciesAndOmitsZeroVat(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 4) . '/templates/invoice'));
        $twig->addFunction(new TwigFunction('t', static fn (string $cs, string $en): string => $cs));
        $twig->addFunction(new TwigFunction('meta_rows', \MyInvoice\Service\Pdf\MetaGridLayout::rows(...)));

        $html = $twig->render('invoice.twig', [
            'invoice' => [
                'invoice_type' => 'credit_note',
                'currency' => 'EUR',
                'items' => [],
                'totals' => ['without_vat' => -1100, 'vat' => -210, 'with_vat' => -1310],
                'vat_breakdown' => [
                    ['rate' => 21, 'base' => -1000, 'vat' => -210],
                    ['rate' => 0, 'base' => -100, 'vat' => 0],
                ],
                'czk_recap' => [
                    'rate' => 25,
                    'rate_date' => '2026-12-01',
                    'total_without_vat_czk' => -27500,
                    'total_vat_czk' => -5250,
                    'total_with_vat_czk' => -32750,
                    'breakdown' => [
                        ['rate' => 21, 'base_czk' => -25000, 'vat_czk' => -5250],
                        ['rate' => 0, 'base_czk' => -2500, 'vat_czk' => 0],
                    ],
                ],
            ],
            'supplier' => ['company_name' => 'Syntetická firma', 'is_vat_payer' => true],
            'decimal_sep' => ',',
            'thousand_sep' => ' ',
        ]);

        // Fork: achromatický layout dokladu sází rekapitulaci do `recap-value`
        // (měna u částky jen v přepočtu do CZK), viz api/templates/invoice/invoice.twig.
        self::assertMatchesRegularExpression('~>DPH 21&nbsp;%</td>\s*<td class="recap-value">-210,00</td>~u', $html);
        self::assertMatchesRegularExpression('~>DPH 21&nbsp;%</td>\s*<td class="recap-value">-5[ \x{00A0}]250,00&nbsp;CZK</td>~u', $html);
        self::assertStringNotContainsString('DPH 0&nbsp;%', $html);
    }
}
