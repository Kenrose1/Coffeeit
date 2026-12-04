<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Delivery-address limits: the composed snapshot must fit its column.
 *
 * @internal
 */
final class DeliveryLimitsTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('catalog');
    }

    public function testEveryComponentFitsItsColumn(): void
    {
        $expected = [
            'delivery_house'    => 30,
            'delivery_street'   => 150,
            'delivery_barangay' => 100,
            'delivery_city'     => 100,
            'delivery_landmark' => 150,
        ];

        $this->assertSame($expected, deliveryFieldLimits());
    }

    public function testMaximalValidAddressFitsFlatColumn(): void
    {
        $limits = deliveryFieldLimits();

        // formatDeliveryAddress() joins house, street, barangay and city with
        // ", ". Building each at its limit must still fit delivery_address.
        $composed = mb_strlen(str_repeat('a', $limits['delivery_house']))
            + mb_strlen(', ')
            + mb_strlen(str_repeat('b', $limits['delivery_street']))
            + mb_strlen(', ')
            + mb_strlen(str_repeat('c', $limits['delivery_barangay']))
            + mb_strlen(', ')
            + mb_strlen(str_repeat('d', $limits['delivery_city']));

        $this->assertSame(386, $composed);
        $this->assertLessThan(deliveryFlatAddressLimit(), $composed);
    }

    public function testStructuredValuesAreJoinedInOrder(): void
    {
        $address = [
            'delivery_house'    => '12B',
            'delivery_street'   => 'Sampaguita St',
            'delivery_barangay' => 'Poblacion',
            'delivery_city'     => 'Mandaue',
        ];

        $this->assertSame(
            '12B, Sampaguita St, Poblacion, Mandaue',
            formatDeliveryAddress($address)
        );
    }

    public function testLegacyFlatAddressStillWorks(): void
    {
        $this->assertSame(
            'Old one-line address',
            formatDeliveryAddress(['delivery_address' => 'Old one-line address'])
        );
    }
}
