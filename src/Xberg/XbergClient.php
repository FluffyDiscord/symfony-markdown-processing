<?php

namespace FluffyDiscord\MarkdownProcessing\Xberg;

use FluffyDiscord\MarkdownProcessing\Xberg\Response\ExtractResponse;
use FluffyDiscord\MarkdownProcessing\Xberg\Response\ExtractResult;
use FluffyDiscord\MarkdownProcessing\Xberg\Response\ResultPage;
use FluffyDiscord\MarkdownProcessing\Xberg\Response\ResultTable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Component\Serializer\Exception\ExceptionInterface as SerializerExceptionInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class XbergClient
{
    private const string HIDDEN_SHEET_SEPARATOR = ', ';

    public function __construct(
        private readonly HttpClientInterface       $httpClient,
        private readonly XbergUrlResolverInterface $urlResolver,
        private readonly DenormalizerInterface     $denormalizer,
    ) {}

    /**
     * @param resource $contents
     *
     * @throws XbergExtractionException
     * @throws XbergUnavailableException
     */
    public function extractFile($contents, string $fileName, string $mimeType): XbergExtraction
    {
        $formData = new FormDataPart([
            'files' => new DataPart($contents, $fileName, $mimeType),
            'config' => '{"output_format":"markdown"}',
        ]);

        try {
            $response = $this->httpClient->request(Request::METHOD_POST, '/extract', [
                'base_uri' => $this->urlResolver->resolve(),
                'headers' => $formData->getPreparedHeaders()->toArray(),
                'body' => $formData->bodyToIterable(),
                'timeout' => 30,
                'max_duration' => 600,
            ]);
            $body = $response->toArray();
        } catch (ClientExceptionInterface $exception) {
            $statusCode = $exception->getResponse()->getStatusCode();
            $isRetryable = in_array($statusCode, [Response::HTTP_REQUEST_TIMEOUT, Response::HTTP_TOO_MANY_REQUESTS], true);

            throw $isRetryable ? XbergUnavailableException::forFile($fileName, $exception) : XbergExtractionException::forRefusedFile($fileName, $exception);
        } catch (HttpExceptionInterface $exception) {
            throw XbergUnavailableException::forFile($fileName, $exception);
        }

        try {
            $extractResponse = $this->denormalizer->denormalize($body, ExtractResponse::class);
        } catch (SerializerExceptionInterface $exception) {
            throw XbergExtractionException::forRefusedFile($fileName, $exception);
        }

        $result = $extractResponse->results[0] ?? new ExtractResult();
        $trimmedContent = trim($result->content);

        if ($trimmedContent === '') {
            throw new XbergExtractionException(sprintf('Xberg found no text in "%s".', $fileName));
        }

        return new XbergExtraction(
            content: $result->content,
            sheets: $this->createSheets($result),
        );
    }

    /**
     * @return list<XbergSheet>
     */
    private function createSheets(ExtractResult $result): array
    {
        $isSpreadsheet = in_array($result->metadata->format->formatType, ['excel', 'csv'], true);

        if (!$isSpreadsheet) {
            return [];
        }

        if ($result->pages === []) {
            return [new XbergSheet(
                name: null,
                hidden: false,
                tables: $this->createTables($result->tables),
            )];
        }

        $sheetNames = array_values(array_filter(array_map(static fn(ResultPage $page): ?string => $page->sheetName, $result->pages), is_string(...)));
        $hiddenNames = $this->splitHiddenSheetNames($result->metadata->additional->hiddenSheets ?? '', $sheetNames);
        $sheets = [];

        foreach ($result->pages as $page) {
            $sheets[] = new XbergSheet(
                name: $page->sheetName,
                hidden: in_array($page->sheetName, $hiddenNames, true),
                tables: $this->createTables($page->tables),
            );
        }

        return $sheets;
    }

    /**
     * @param list<string> $sheetNames
     *
     * @return list<string>
     */
    private function splitHiddenSheetNames(string $joinedHiddenNames, array $sheetNames): array
    {
        $longestFirst = $sheetNames;
        usort($longestFirst, static fn(string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));
        $remaining = $joinedHiddenNames;
        $hiddenNames = [];

        while ($remaining !== '') {
            $separatorPosition = strpos($remaining, self::HIDDEN_SHEET_SEPARATOR);
            $nameUpToSeparator = $separatorPosition === false ? $remaining : substr($remaining, 0, $separatorPosition);
            $hiddenName = $this->findLeadingSheetName($remaining, $longestFirst) ?? $nameUpToSeparator;
            $hiddenNames[] = $hiddenName;
            $remaining = substr($remaining, strlen($hiddenName . self::HIDDEN_SHEET_SEPARATOR));
        }

        return $hiddenNames;
    }

    /**
     * @param list<string> $longestFirst
     */
    private function findLeadingSheetName(string $joinedHiddenNames, array $longestFirst): ?string
    {
        foreach ($longestFirst as $name) {
            $isWholeRemainder = $joinedHiddenNames === $name;
            $isFollowedBySeparator = str_starts_with($joinedHiddenNames, $name . self::HIDDEN_SHEET_SEPARATOR);
            $isLeadingName = $isWholeRemainder || $isFollowedBySeparator;

            if ($isLeadingName) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @param list<ResultTable> $tables
     *
     * @return list<list<list<string>>>
     */
    private function createTables(array $tables): array
    {
        $createdTables = [];

        foreach ($tables as $table) {
            $rows = [];

            foreach ($table->cells as $cells) {
                $rows[] = array_map(static fn(mixed $cell): string => (string) $cell, $cells);
            }

            $createdTables[] = $rows;
        }

        return $createdTables;
    }
}
