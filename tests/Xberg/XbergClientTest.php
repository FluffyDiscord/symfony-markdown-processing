<?php

namespace FluffyDiscord\MarkdownProcessing\Tests\Xberg;

use FluffyDiscord\MarkdownProcessing\Xberg\StaticXbergUrlResolver;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergClient;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergExtractionException;
use FluffyDiscord\MarkdownProcessing\Xberg\XbergUnavailableException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\PropertyInfo\Extractor\PhpDocExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\NameConverter\CamelCaseToSnakeCaseNameConverter;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

class XbergClientTest extends TestCase
{
    private string $recordedMethod = '';

    private string $recordedUrl = '';

    private string $recordedBody = '';

    private string $recordedContentType = '';

    private mixed $recordedMaxDuration = null;

    public function testTheFirstResultBecomesTheExtraction(): void
    {
        $client = $this->createClient(['results' => [['content' => '# Terms and conditions']]]);

        $extraction = $client->extractFile($this->createStream('%PDF-1.7'), 'terms.pdf', 'application/pdf');

        self::assertSame('# Terms and conditions', $extraction->content);
    }

    public function testTheFileIsStreamedToTheExtractRouteAsMultipartWithTheMarkdownOutputFormat(): void
    {
        $client = $this->createClient(['results' => [['content' => '# x']]]);

        $client->extractFile($this->createStream('%PDF-1.7 body'), 'terms.pdf', 'application/pdf');

        self::assertSame('POST', $this->recordedMethod);
        self::assertSame('http://xberg:8000/extract', $this->recordedUrl);
        self::assertStringStartsWith('multipart/form-data; boundary=', $this->recordedContentType);
        self::assertStringContainsString('name="files"; filename="terms.pdf"', $this->recordedBody);
        self::assertStringContainsString('Content-Type: application/pdf', $this->recordedBody);
        self::assertStringContainsString('%PDF-1.7 body', $this->recordedBody);
        self::assertStringContainsString('name="config"', $this->recordedBody);
        self::assertStringContainsString('{"output_format":"markdown"}', $this->recordedBody);
        self::assertEquals(600, $this->recordedMaxDuration);
    }

    public function testAWorkbookBecomesOneSheetPerPageWithHiddenSheetsMarked(): void
    {
        $client = $this->createClient([
            'results' => [[
                'content' => "## Price list\n\n| a |",
                'metadata' => [
                    'format' => ['format_type' => 'excel', 'sheet_names' => ['Price list', 'Old, archived', 'Old']],
                    'additional' => ['hidden_sheets' => 'Old, archived'],
                ],
                'pages' => [
                    ['page_number' => 1, 'sheet_name' => 'Price list', 'tables' => [['cells' => [['Name', 'Price'], ['Widget', 450]]]]],
                    ['page_number' => 2, 'sheet_name' => 'Old, archived', 'tables' => [['cells' => [['x']]]]],
                    ['page_number' => 3, 'sheet_name' => 'Old', 'tables' => []],
                ],
            ]],
        ]);

        $sheets = $client->extractFile($this->createStream('PK'), 'prices.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->sheets;

        self::assertSame(['Price list', 'Old, archived', 'Old'], array_map(static fn($sheet) => $sheet->name, $sheets));
        self::assertSame([false, true, false], array_map(static fn($sheet) => $sheet->hidden, $sheets));
        self::assertSame([[['Name', 'Price'], ['Widget', '450']]], $sheets[0]->tables);
        self::assertSame([], $sheets[2]->tables);
    }

    public function testAHiddenSheetWithoutAPageDoesNotUnhideTheSheetsListedAfterIt(): void
    {
        $client = $this->createClient([
            'results' => [[
                'content' => '## Price list',
                'metadata' => [
                    'format' => ['format_type' => 'excel'],
                    'additional' => ['hidden_sheets' => 'Empty, Internal'],
                ],
                'pages' => [
                    ['page_number' => 1, 'sheet_name' => 'Price list', 'tables' => []],
                    ['page_number' => 2, 'sheet_name' => 'Internal', 'tables' => []],
                ],
            ]],
        ]);

        $sheets = $client->extractFile($this->createStream('PK'), 'prices.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->sheets;

        self::assertSame([false, true], array_map(static fn($sheet) => $sheet->hidden, $sheets));
    }

    public function testACsvBecomesOneUnnamedSheetAndADocumentHasNoSheets(): void
    {
        $csvClient = $this->createClient([
            'results' => [[
                'content' => '| Name |',
                'metadata' => ['format' => ['format_type' => 'csv', 'delimiter' => ';']],
                'tables' => [['cells' => [['Name', 'Colour'], ['Widget', 'Blue']], 'page_number' => 1]],
            ]],
        ]);
        $pdfClient = $this->createClient([
            'results' => [[
                'content' => '# Terms',
                'metadata' => ['format' => ['format_type' => 'pdf']],
                'pages' => [['page_number' => 1, 'tables' => [['cells' => [['a']]]]]],
            ]],
        ]);

        $csvSheets = $csvClient->extractFile($this->createStream('a;b'), 'colours.csv', 'text/csv')->sheets;
        $pdfSheets = $pdfClient->extractFile($this->createStream('%PDF-1.7'), 'terms.pdf', 'application/pdf')->sheets;

        self::assertCount(1, $csvSheets);
        self::assertNull($csvSheets[0]->name);
        self::assertFalse($csvSheets[0]->hidden);
        self::assertSame([[['Name', 'Colour'], ['Widget', 'Blue']]], $csvSheets[0]->tables);
        self::assertSame([], $pdfSheets);
    }

    public function testAResultWithOnlyWhitespaceIsRefused(): void
    {
        $client = $this->createClient(['results' => [['content' => "  \n "]]]);

        $this->expectException(XbergExtractionException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    public function testAnEmptyResultListIsRefused(): void
    {
        $client = $this->createClient(['results' => []]);

        $this->expectException(XbergExtractionException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    public function testAFileXbergRejectsIsAnExtractionFailure(): void
    {
        $client = $this->createClient(['error_type' => 'ValidationError'], 400);

        $this->expectException(XbergExtractionException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function provideRetryableClientStatusCodes(): iterable
    {
        yield 'too many requests' => [429];
    }

    #[DataProvider('provideRetryableClientStatusCodes')]
    public function testARetryableClientErrorMeansXbergIsUnavailable(int $statusCode): void
    {
        $client = $this->createClient(['error_type' => 'Busy'], $statusCode);

        $this->expectException(XbergUnavailableException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    public function testAServerErrorMeansXbergIsUnavailable(): void
    {
        $client = $this->createClient(['error_type' => 'Internal'], 503);

        $this->expectException(XbergUnavailableException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    public function testAConnectionFailureMeansXbergIsUnavailable(): void
    {
        $httpClient = new MockHttpClient(new MockResponse('', ['error' => 'Connection refused']), 'http://xberg:8000');
        $client = new XbergClient($httpClient, new StaticXbergUrlResolver('http://xberg:8000'), $this->createSerializer());

        $this->expectException(XbergUnavailableException::class);

        $client->extractFile($this->createStream('%PDF-1.7'), 'scan.pdf', 'application/pdf');
    }

    /**
     * @return resource
     */
    private function createStream(string $contents)
    {
        $stream = fopen('php://memory', 'r+b');
        self::assertIsResource($stream);
        fwrite($stream, $contents);
        rewind($stream);

        return $stream;
    }

    /**
     * @param array<array-key, mixed> $body
     */
    private function createClient(array $body, int $statusCode = 200): XbergClient
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR);
        $handler = function (string $method, string $url, array $options) use ($json, $statusCode): MockResponse {
            $this->recordedMethod = $method;
            $this->recordedUrl = $url;
            $this->recordedBody = $this->readBody($options['body'] ?? '');
            $this->recordedContentType = $this->readContentType($options['headers'] ?? []);
            $this->recordedMaxDuration = $options['max_duration'] ?? null;

            return new MockResponse($json, [
                'http_code' => $statusCode,
                'response_headers' => ['content-type' => 'application/json'],
            ]);
        };
        $httpClient = new MockHttpClient($handler, 'http://xberg:8000');

        return new XbergClient($httpClient, new StaticXbergUrlResolver('http://xberg:8000'), $this->createSerializer());
    }

    private function createSerializer(): Serializer
    {
        $typeExtractor = new PropertyInfoExtractor(
            typeExtractors: [new PhpDocExtractor(), new ReflectionExtractor()],
        );

        return new Serializer([
            new ArrayDenormalizer(),
            new ObjectNormalizer(
                nameConverter: new CamelCaseToSnakeCaseNameConverter(),
                propertyTypeExtractor: $typeExtractor,
            ),
        ]);
    }

    private function readBody(mixed $body): string
    {
        if (is_string($body)) {
            return $body;
        }

        if (!is_callable($body)) {
            return '';
        }

        $contents = '';
        $chunk = $body(8192);

        while ($chunk !== '') {
            $contents .= $chunk;
            $chunk = $body(8192);
        }

        return $contents;
    }

    /**
     * @param array<array-key, mixed> $headers
     */
    private function readContentType(array $headers): string
    {
        foreach ($headers as $header) {
            if (!is_string($header)) {
                continue;
            }

            $isContentType = str_starts_with(strtolower($header), 'content-type:');

            if ($isContentType) {
                return trim(substr($header, strlen('content-type:')));
            }
        }

        return '';
    }
}
