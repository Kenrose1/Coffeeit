<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Roast levels are stored as stable lowercase slugs; the display label
        // and its CSS class are derived in catalog_helper so the vocabulary
        // lives in exactly one place.
        $this->db->table('products')->insertBatch([
            [
                'name' => 'Signature House Blend',
                'slug' => 'signature-house-blend',
                'description' => 'Dark Chocolate & Almond',
                'price' => 430.00,
                'image' => 'signature-house-blend.webp',
                'roast' => 'medium-dark',
                'badge' => 'Best Seller',
                'origin' => null,
                'brew' => null,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Ethiopian Yirgacheffe G1',
                'slug' => 'ethiopian-yirgacheffe-g1',
                'description' => 'Jasmine, Wild Strawberry & Bergamot',
                'price' => 520.00,
                'image' => 'ethiopian-yirgacheffe-g1.webp',
                'roast' => 'light',
                'badge' => 'Top Pick',
                'origin' => 'Ethiopia',
                'brew' => null,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Highland Drip Bag Bundle',
                'slug' => 'highland-drip-bag-bundle',
                'description' => 'Caramel, Milk Chocolate & Dried Raisins',
                'price' => 380.00,
                'image' => 'highland-drip-bag-bundle.webp',
                'roast' => 'medium',
                'badge' => 'New Arrival',
                'origin' => null,
                'brew' => 'Drip bag',
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Benguet Highland Typica',
                'slug' => 'benguet-highland-typica',
                'description' => 'Honey Blossom, Citrus Zest & Peach',
                'price' => 480.00,
                'image' => 'benguet-highland-typica.webp',
                'roast' => 'light',
                'badge' => null,
                'origin' => 'Benguet',
                'brew' => null,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'French Dark Roast',
                'slug' => 'french-dark-roast',
                'description' => 'Smoky Cocoa, Toasted Walnut & Molasses',
                'price' => 390.00,
                'image' => 'french-dark-roast.webp',
                'roast' => 'dark',
                'badge' => null,
                'origin' => null,
                'brew' => null,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Midnight Espresso Blend',
                'slug' => 'midnight-espresso-blend',
                'description' => 'Dark Fudge, Cedar & Black Cherry',
                'price' => 410.00,
                'image' => 'midnight-espresso-blend.webp',
                'roast' => 'dark',
                'badge' => null,
                'origin' => null,
                'brew' => 'Espresso',
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Mt. Apo Peaberry Reserve',
                'slug' => 'mt-apo-peaberry-reserve',
                'description' => 'Cocoa Nibs, Spiced Plum & Brown Butter',
                'price' => 490.00,
                'image' => 'mt-apo-peaberry-reserve.webp',
                'roast' => 'medium-dark',
                'badge' => null,
                'origin' => 'Mt. Apo',
                'brew' => null,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
            [
                'name' => 'Smooth Velvet Cold Brew Blend',
                'slug' => 'smooth-velvet-cold-brew-blend',
                'description' => 'Dutch Cocoa, Vanilla Bean & Creamy Caramel',
                'price' => 430.00,
                'image' => 'smooth-velvet-cold-brew-blend.webp',
                'roast' => 'medium',
                'badge' => null,
                'origin' => null,
                'brew' => 'Cold brew',
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => null,
            ],
        ]);
    }
}
