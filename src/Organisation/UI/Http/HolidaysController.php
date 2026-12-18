<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Application\OrganisationPermissions;
use App\Organisation\Application\Structure\HolidayCalendars;
use App\Organisation\Domain\Holiday\CompanyDay;
use App\Organisation\Domain\Holiday\CompanyDayId;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\UI\Http\Request\CompanyDayRequest;
use DateTimeImmutable;
use OpenApi\Attributes as OA;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Holiday calendars per location and company days (S03-B14). Every member may read the calendar. */
final readonly class HolidaysController
{
    public function __construct(
        private HolidayCalendars $calendars,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/v1/organisation/holiday-calendars/{id}', name: 'api_organisation_holiday_calendar', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[OA\Get(description: 'The calendar ID is the location ID.', summary: 'Holidays of a location in a year', tags: ['Organisation'])]
    #[OA\Parameter(name: 'year', in: 'query', required: false, schema: new OA\Schema(type: 'integer', maximum: 2035, minimum: 2024))]
    #[OA\Response(response: 200, description: 'Statutory holidays and company days, sorted by date.', content: new OA\JsonContent(required: ['locationId', 'year', 'items'], properties: [
        new OA\Property(property: 'locationId', type: 'string', format: 'uuid'),
        new OA\Property(property: 'year', type: 'integer'),
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/HolidayEntry')),
    ]))]
    #[OA\Response(response: 404, description: 'Not a location of the current tenant.')]
    #[OA\Response(response: 422, description: '`holiday-year-out-of-range`.')]
    public function calendar(string $id, #[MapQueryParameter] ?int $year = null): JsonResponse
    {
        $year ??= (int) $this->clock->now()->format('Y');
        $items = [];
        foreach ($this->calendars->calendar(LocationId::fromString($id), $year) as $entry) {
            $items[] = [
                'date' => $entry['holiday']->date->format('Y-m-d'),
                'key' => $entry['holiday']->key,
                'kind' => $entry['holiday']->kind,
                'name' => $entry['holiday']->name,
                'companyDayId' => $entry['companyDayId'],
                'locationId' => $entry['locationId'],
            ];
        }

        return new JsonResponse(['locationId' => $id, 'year' => $year, 'items' => $items]);
    }

    #[Route('/api/v1/organisation/company-days', name: 'api_organisation_company_days', methods: ['GET'])]
    #[IsGranted(OrganisationPermissions::HOLIDAY_CALENDAR_MANAGE)]
    #[OA\Get(summary: 'Company days of a year', tags: ['Organisation'])]
    #[OA\Parameter(name: 'year', in: 'query', required: false, schema: new OA\Schema(type: 'integer', maximum: 2035, minimum: 2024))]
    #[OA\Response(response: 200, description: 'Sorted by date.', content: new OA\JsonContent(required: ['items'], properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/CompanyDay')),
    ]))]
    #[OA\Response(response: 422, description: '`holiday-year-out-of-range`.')]
    public function companyDays(#[MapQueryParameter] ?int $year = null): JsonResponse
    {
        return new JsonResponse(['items' => array_map(self::companyDay(...), $this->calendars->companyDays($year ?? (int) $this->clock->now()->format('Y')))]);
    }

    #[Route('/api/v1/organisation/company-days', name: 'api_organisation_company_day_add', methods: ['POST'])]
    #[IsGranted(OrganisationPermissions::HOLIDAY_CALENDAR_MANAGE)]
    #[OA\Post(description: 'Without `locationId` the day applies to every location.', summary: 'Add a company day off', tags: ['Organisation'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['date', 'name'], properties: [
        new OA\Property(property: 'date', type: 'string', format: 'date'),
        new OA\Property(property: 'name', type: 'string', maxLength: 80),
        new OA\Property(property: 'locationId', type: 'string', format: 'uuid', nullable: true),
    ]))]
    #[OA\Response(response: 201, description: 'Added.', content: new OA\JsonContent(ref: '#/components/schemas/CompanyDay'))]
    #[OA\Response(response: 404, description: 'Not a location of the current tenant.')]
    #[OA\Response(response: 409, description: '`company-day-taken`.')]
    #[OA\Response(response: 422, description: 'Invalid field or `holiday-year-out-of-range`.')]
    public function add(#[MapRequestPayload] CompanyDayRequest $payload): JsonResponse
    {
        $day = $this->calendars->add(
            new DateTimeImmutable($payload->date),
            trim($payload->name),
            null === $payload->locationId ? null : LocationId::fromString($payload->locationId),
        );

        return new JsonResponse(self::companyDay($day), Response::HTTP_CREATED);
    }

    #[Route('/api/v1/organisation/company-days/{id}', name: 'api_organisation_company_day_remove', requirements: ['id' => Requirement::UUID], methods: ['DELETE'])]
    #[IsGranted(OrganisationPermissions::HOLIDAY_CALENDAR_MANAGE)]
    #[OA\Delete(summary: 'Remove a company day off', tags: ['Organisation'])]
    #[OA\Response(response: 204, description: 'Removed.')]
    #[OA\Response(response: 404, description: 'Not a company day of the current tenant.')]
    public function remove(string $id): Response
    {
        $this->calendars->remove(CompanyDayId::fromString($id));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private static function companyDay(CompanyDay $day): array
    {
        return ['id' => $day->id()->toString(), 'date' => $day->day()->format('Y-m-d'), 'name' => $day->name(), 'locationId' => $day->locationId()?->toString()];
    }
}
