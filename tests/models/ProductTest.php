<?php

declare(strict_types=1);

namespace OFFLINE\Mall\Tests\Models;

use OFFLINE\Mall\Models\CustomField;
use OFFLINE\Mall\Models\Product;
use OFFLINE\Mall\Models\Service;
use OFFLINE\Mall\Tests\PluginTestCase;

class ProductTest extends PluginTestCase
{
    /**
     * Setup the test environment.
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test custom field relationship
     * @return void
     */
    public function test_custom_field_relationship()
    {
        $product = Product::first();
        $field   = CustomField::first();

        $product->custom_fields()->save($field);

        $this->assertEquals('Test', $product->fresh()->custom_fields->first()->name);
    }

    /**
     * Test price accessors
     * @return void
     */
    public function test_price_accessors()
    {
        $price          = ['CHF' => 20.50, 'EUR' => 80.50];
        $priceFormatted = ['CHF' => 'CHF 20.50', 'EUR' => '80.50€'];

        $product        = Product::first();
        $product->save();
        $product->price = $price;

        $product        = Product::first();

        $this->assertEquals($priceFormatted['CHF'], $product->price()->string);
        $this->assertEquals(80.50, $product->price('EUR')->decimal);
        $this->assertEquals(20.50, $product->price()->decimal);
        $this->assertEquals(2050, $product->price('CHF')->integer);
    }

    /**
     * Custom fields and services keep their own order on every product.
     * @return void
     */
    public function test_it_sorts_custom_fields_and_services_per_product()
    {
        $products = Product::take(2)->get();

        foreach (['custom_fields' => CustomField::class, 'services' => Service::class] as $relation => $class) {
            $ids = collect(['A', 'B', 'C'])->map(function ($name) use ($class) {
                $record       = new $class();
                $record->name = $name;

                if ($class === CustomField::class) {
                    $record->type = 'text';
                }
                $record->save();

                return $record->id;
            })->all();

            foreach ($products as $product) {
                $product->{$relation}()->detach();

                foreach ($ids as $id) {
                    $product->{$relation}()->attach($id);
                }
            }

            $reversed = array_reverse($ids);
            $products[0]->setSortableRelationOrder($relation, $reversed, true);

            $this->assertEquals($reversed, $products[0]->fresh()->{$relation}->pluck('id')->all());
            $this->assertEquals($ids, $products[1]->fresh()->{$relation}->pluck('id')->all());
        }
    }

    /**
     * A product that is attached from the service side gets the service as its last one.
     * @return void
     */
    public function test_it_appends_services_attached_from_the_service_side()
    {
        $product = Product::first();
        $product->services()->detach();

        $ids = collect(['A', 'B', 'C'])->map(function ($name) {
            $service       = new Service();
            $service->name = $name;
            $service->save();

            return $service->id;
        })->all();

        $product->services()->attach($ids[0]);
        $product->services()->attach($ids[1]);
        Service::find($ids[2])->products()->attach($product->id, ['required' => true]);

        $services = $product->fresh()->services;
        $this->assertEquals($ids, $services->pluck('id')->all());
        $this->assertEquals(1, $services->last()->pivot->required);
    }
}
