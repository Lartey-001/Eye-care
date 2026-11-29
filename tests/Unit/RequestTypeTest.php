<?php

namespace Tests\Unit;

use App\Enums\OrganisationType;
use App\Enums\RequestType;
use PHPUnit\Framework\TestCase;

class RequestTypeTest extends TestCase
{
    public function test_the_eight_request_types_from_the_client_document_exist(): void
    {
        $this->assertSame(
            ['individual', 'school', 'company', 'organisation', 'church', 'ngo', 'community', 'other'],
            array_column(RequestType::cases(), 'value'),
        );
    }

    public function test_only_individual_requests_are_not_group_requests(): void
    {
        foreach (RequestType::cases() as $type) {
            $this->assertSame($type !== RequestType::Individual, $type->isGroup());
        }
    }

    public function test_every_group_request_type_maps_to_an_organisation_type(): void
    {
        $this->assertNull(RequestType::Individual->organisationType());
        $this->assertSame(OrganisationType::Ngo, RequestType::Ngo->organisationType());

        foreach (RequestType::cases() as $type) {
            if ($type->isGroup()) {
                $this->assertInstanceOf(OrganisationType::class, $type->organisationType());
            }
        }
    }

    public function test_options_are_keyed_by_value_for_select_fields(): void
    {
        $options = RequestType::options();

        $this->assertSame('Individual', $options['individual']);
        $this->assertSame('NGO', $options['ngo']);
        $this->assertCount(8, $options);
    }
}
