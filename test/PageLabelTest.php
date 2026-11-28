<?php

/**
 * PageLabelTest.php
 *
 * @since     2026-11-28
 * @category  Library
 * @package   PdfPage
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2011-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf-page
 *
 * This file is part of tc-lib-pdf-page software library.
 */

namespace Test;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Page label data.
 *
 * @since     2026-11-28
 * @category  Library
 * @package   PdfPage
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2011-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf-page
 */
class PageLabelTest extends TestUtil
{
    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function getTestObject(): \Com\Tecnick\Pdf\Page\Page
    {
        $pdf = new \Com\Tecnick\Color\Pdf();
        $encrypt = $this->getEncryptObject();
        return new \Com\Tecnick\Pdf\Page\Page('mm', $pdf, $encrypt, false, true, false);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testPageWithoutLabelHasNoLabelKey(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $page->add(['format' => 'A4', 'label' => []]);

        $this->assertArrayNotHasKey('label', $page->getPage(0));
        $this->assertArrayNotHasKey('label', $page->getPage(1));
    }

    /**
     * @return array<string, array{0: array{'style'?: string, 'prefix'?: string, 'start'?: int}, 1: array{'style': string, 'prefix': string, 'start': int}}>
     */
    public static function labelProvider(): array
    {
        return [
            'defaults' => [['prefix' => 'A-'], ['style' => 'D', 'prefix' => 'A-', 'start' => 1]],
            'decimal start' => [['start' => 3], ['style' => 'D', 'prefix' => '', 'start' => 3]],
            'upper roman' => [['style' => 'R'], ['style' => 'R', 'prefix' => '', 'start' => 1]],
            'lower roman' => [['style' => 'r', 'start' => 4], ['style' => 'r', 'prefix' => '', 'start' => 4]],
            'upper letters' => [['style' => 'A'], ['style' => 'A', 'prefix' => '', 'start' => 1]],
            'lower letters' => [['style' => 'a'], ['style' => 'a', 'prefix' => '', 'start' => 1]],
            'prefix only' => [['style' => '', 'prefix' => 'Cover'], ['style' => '', 'prefix' => 'Cover', 'start' => 1]],
            'start below one' => [['start' => -5], ['style' => 'D', 'prefix' => '', 'start' => 1]],
        ];
    }

    /**
     * @param array{'style'?: string, 'prefix'?: string, 'start'?: int} $label
     * @param array{'style': string, 'prefix': string, 'start': int} $expected
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    #[DataProvider('labelProvider')]
    public function testLabelIsCompleted(array $label, array $expected): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4', 'label' => $label]);
        $this->assertSame($expected, $page->getPage(0)['label'] ?? null);

        $page->add(['format' => 'A4']);
        $page->setLabel($label);
        $this->assertSame($expected, $page->getPage(1)['label'] ?? null);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testInvalidStyleThrows(): void
    {
        $page = $this->getTestObject();
        $this->bcExpectException(\Com\Tecnick\Pdf\Page\Exception::class);
        $page->add(['format' => 'A4', 'label' => ['style' => 'X']]);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testLabelValuesAreCast(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4', 'label' => ['prefix' => 5, 'start' => '3']]);
        $this->assertSame(['style' => 'D', 'prefix' => '5', 'start' => 3], $page->getPage(0)['label'] ?? null);

        $page->add(['format' => 'A4']);
        $page->setLabel(['start' => 2.5]);
        $this->assertSame(2, $page->getPage(1)['label']['start'] ?? 0);
    }

    /**
     * @return array<string, array{0: int|float|string, 1: int}>
     */
    public static function startProvider(): array
    {
        return [
            'largest integer' => [2_147_483_647, 2_147_483_647],
            'integer above the limit' => [2_147_483_648, 2_147_483_647],
            'largest PHP integer' => [\PHP_INT_MAX, 2_147_483_647],
            'smallest PHP integer' => [\PHP_INT_MIN, 1],
            'zero' => [0, 1],
            'float above the PHP integer range' => [1e20, 2_147_483_647],
            'float below the PHP integer range' => [-1e20, 1],
            'fractional float' => [2.9, 2],
            'positive infinity' => [\INF, 1],
            'negative infinity' => [-\INF, 1],
            'not a number' => [\NAN, 1],
            'integer string' => ['3', 3],
            'exponent string' => ['1e3', 1000],
            'string with spaces' => [' 7 ', 7],
            'string above the limit' => ['99999999999999999999', 2_147_483_647],
            'negative string' => ['-4', 1],
        ];
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    #[DataProvider('startProvider')]
    public function testStartIsLimitedToThePdfIntegerRange(int|float|string $start, int $expected): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4', 'label' => ['start' => $start]]);
        $this->assertSame($expected, $page->getPage(0)['label']['start'] ?? 0);

        $page->setLabel(['start' => $start]);
        $this->assertSame($expected, $page->getPage(0)['label']['start'] ?? 0);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidStartProvider(): array
    {
        return [
            'trailing text' => ['3abc'],
            'text' => ['abc'],
            'empty' => [''],
        ];
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    #[DataProvider('invalidStartProvider')]
    public function testNonNumericStartThrows(string $start): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $this->bcExpectException(\Com\Tecnick\Pdf\Page\Exception::class);
        $page->setLabel(['start' => $start]);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testSetLabelWithInvalidStyleThrows(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $this->bcExpectException(\Com\Tecnick\Pdf\Page\Exception::class);
        $page->setLabel(['style' => 'd']);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testSetLabelOnMissingPageThrows(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $this->bcExpectException(\Com\Tecnick\Pdf\Page\Exception::class);
        $page->setLabel(['start' => 2], 5);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testClonedPageDoesNotInheritTheLabel(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4', 'label' => ['style' => 'r']]);
        $page->add();

        $this->assertSame('r', $page->getPage(0)['label']['style'] ?? '');
        $this->assertArrayNotHasKey('label', $page->getPage(1));
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testSetLabelTargetsThePageAndAnEmptyLabelRemovesIt(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $page->add(['format' => 'A4']);

        $page->setLabel(['start' => 7], 0);
        $this->assertSame(7, $page->getPage(0)['label']['start'] ?? 0);
        $this->assertArrayNotHasKey('label', $page->getPage(1));

        $page->setLabel([], 0);
        $this->assertArrayNotHasKey('label', $page->getPage(0));
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testLabelMovesWithItsPage(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $page->add(['format' => 'A4']);
        $page->add(['format' => 'A4', 'label' => ['prefix' => 'X-']]);

        $page->move(2, 0);

        $labels = [];
        foreach ($page->getPages() as $data) {
            $labels[] = $data['label']['prefix'] ?? null;
        }

        $this->assertSame(['X-', null, null], $labels);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    public function testLabelIsRemovedWithItsPage(): void
    {
        $page = $this->getTestObject();
        $page->add(['format' => 'A4']);
        $page->add(['format' => 'A4', 'label' => ['start' => 5]]);

        $res = $page->delete(1);

        $this->assertSame(5, $res['label']['start'] ?? 0);
        foreach ($page->getPages() as $data) {
            $this->assertArrayNotHasKey('label', $data);
        }
    }
}
