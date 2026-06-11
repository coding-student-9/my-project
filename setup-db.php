<?php
// setup-db.php
header('Content-Type: text/plain');

echo "UrbanLook Database Setup Started...\n";

// Include DB config - this handles creating the DB and selecting it.
require_once __DIR__ . '/includes/db.php';

try {
    // 1. Read and execute schema.sql
    echo "Importing schema.sql...\n";
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if (!$schema) {
        throw new Exception("Could not read schema.sql");
    }
    
    // We can run the entire schema file using PDO exec (it supports multiple queries)
    $pdo->exec($schema);
    echo "Schema imported successfully.\n";

    // 2. Seed Categories
    echo "Seeding categories...\n";
    $categories = [
        ['category_name' => 'Men', 'category_slug' => 'men'],
        ['category_name' => 'Women', 'category_slug' => 'women'],
        ['category_name' => 'Kids', 'category_slug' => 'kids'],
        ['category_name' => 'Electronics', 'category_slug' => 'electronics'],
        ['category_name' => 'Grocery', 'category_slug' => 'grocery'],
        ['category_name' => 'Accessories', 'category_slug' => 'accessories'],
        ['category_name' => 'Footwear', 'category_slug' => 'footwear'],
        ['category_name' => 'Beauty', 'category_slug' => 'beauty']
    ];

    $checkCat = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($checkCat == 0) {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, category_slug) VALUES (:category_name, :category_slug)");
        foreach ($categories as $cat) {
            $stmt->execute($cat);
        }
        echo "Seeded " . count($categories) . " categories.\n";
    } else {
        echo "Categories already exist. Skipping.\n";
    }

    // 3. Seed Admin and Customer Users
    echo "Seeding users...\n";
    $checkUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($checkUsers == 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (:name, :email, :phone, :password, :role)");
        
        // Admin
        $stmt->execute([
            'name' => 'UrbanLook Admin',
            'email' => 'admin@urbanlook.com',
            'phone' => '1234567890',
            'password' => password_hash('AdminPassword123', PASSWORD_DEFAULT),
            'role' => 'admin'
        ]);
        
        // Customer
        $stmt->execute([
            'name' => 'John Doe',
            'email' => 'customer@urbanlook.com',
            'phone' => '9876543210',
            'password' => password_hash('CustomerPassword123', PASSWORD_DEFAULT),
            'role' => 'customer'
        ]);
        
        echo "Seeded default users (admin@urbanlook.com / Customer: customer@urbanlook.com).\n";
    } else {
        echo "Users already exist. Skipping.\n";
    }

    // Fetch Category IDs mapping
    $catMap = [];
    $stmt = $pdo->query("SELECT id, category_slug FROM categories");
    while ($row = $stmt->fetch()) {
        $catMap[$row['category_slug']] = $row['id'];
    }

    // 4. Seed Products
    echo "Seeding products...\n";
    $checkProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    if ($checkProducts == 0) {
        $products = [
            // Men
            [
                'title' => 'Slim Fit Denim Jacket',
                'description' => 'A premium slim-fit washed denim jacket crafted from durable, breathable cotton denim. Featuring metal buttons, chest flap pockets, and adjustable waist tabs for a classic, stylish look.',
                'category_id' => $catMap['men'],
                'brand' => 'UrbanWear',
                'price' => 1899.00,
                'discount' => 15.00,
                'image' => 'assets/images/products/men_jacket.jpg',
                'stock' => 45,
                'is_featured' => 1,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Classic Crewneck White Tee',
                'description' => '100% premium combed organic cotton white t-shirt. Double-stitched seams and pre-shrunk fabric to maintain perfect fit and softness over multiple washes.',
                'category_id' => $catMap['men'],
                'brand' => 'BasicLine',
                'price' => 499.00,
                'discount' => 0.00,
                'image' => 'assets/images/products/men_tee.jpg',
                'stock' => 120,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Urban Cargo Utility Pants',
                'description' => 'Rugged yet comfortable cargo pants featuring multiple utility pockets, reinforced knee stitching, and adjustable cuffs. Made with stretch cotton twill for flexible daily wear.',
                'category_id' => $catMap['men'],
                'brand' => 'Roadsters',
                'price' => 1599.00,
                'discount' => 20.00,
                'image' => 'assets/images/products/men_cargo.jpg',
                'stock' => 30,
                'is_featured' => 0,
                'is_trending' => 0,
                'is_flash_sale' => 1
            ],
            // Women
            [
                'title' => 'Floral A-Line Maxi Dress',
                'description' => 'Flowing and breathable georgette maxi dress featuring a custom botanical floral print, tie-up neckline, and elastic waist casing. Ideal for summer outings and beach days.',
                'category_id' => $catMap['women'],
                'brand' => 'ZaraPlus',
                'price' => 2299.00,
                'discount' => 25.00,
                'image' => 'assets/images/products/women_dress.jpg',
                'stock' => 25,
                'is_featured' => 1,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Cropped Ribbed Knit Cardigan',
                'description' => 'Super soft cropped ribbed cardigan with balloon sleeves and tortoise-shell button closures. Perfect layering piece for chilly days.',
                'category_id' => $catMap['women'],
                'brand' => 'DivaLook',
                'price' => 1199.00,
                'discount' => 10.00,
                'image' => 'assets/images/products/women_cardigan.jpg',
                'stock' => 35,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'High-Waist Wide Leg Jeans',
                'description' => 'Retro-inspired wide leg jeans with authentic five-pocket design, high rise, and medium wash finish. Non-stretch denim relaxes with wear for a custom fit.',
                'category_id' => $catMap['women'],
                'brand' => 'DenimCo',
                'price' => 1799.00,
                'discount' => 15.00,
                'image' => 'assets/images/products/women_jeans.jpg',
                'stock' => 50,
                'is_featured' => 0,
                'is_trending' => 0,
                'is_flash_sale' => 1
            ],
            // Kids
            [
                'title' => 'Kids Organic Cotton Dungaree Set',
                'description' => 'A sweet two-piece dungaree set including an adjustable denim dungaree and a soft knit striped inner t-shirt. Hypoallergenic dye and flatlock seams for baby safety.',
                'category_id' => $catMap['kids'],
                'brand' => 'TinyTots',
                'price' => 899.00,
                'discount' => 10.00,
                'image' => 'assets/images/products/kids_dungaree.jpg',
                'stock' => 20,
                'is_featured' => 1,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Superhero Printed Graphic Hoodie',
                'description' => 'Cozy fleece-lined hoodie with colorful screen-printed superhero graphics. Front kangaroo pocket and ribbed cuffs to trap body warmth.',
                'category_id' => $catMap['kids'],
                'brand' => 'MarvelKids',
                'price' => 699.00,
                'discount' => 5.00,
                'image' => 'assets/images/products/kids_hoodie.jpg',
                'stock' => 40,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            // Electronics
            [
                'title' => 'Pro Wireless ANC Headphones',
                'description' => 'Premium over-ear headphones with advanced active noise cancellation, high-resolution audio codecs support, and 40-hour battery life. Extra plush memory foam earcups.',
                'category_id' => $catMap['electronics'],
                'brand' => 'SoundWave',
                'price' => 4999.00,
                'discount' => 30.00,
                'image' => 'assets/images/products/elec_headphones.jpg',
                'stock' => 15,
                'is_featured' => 1,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Smart Watch Fitness Tracker Pro',
                'description' => 'AMOLED screen smart watch equipped with real-time heart rate monitor, SPO2, sleep tracking, GPS navigation, and 5ATM water resistance. 14 days standby.',
                'category_id' => $catMap['electronics'],
                'brand' => 'TechFit',
                'price' => 3299.00,
                'discount' => 12.00,
                'image' => 'assets/images/products/elec_watch.jpg',
                'stock' => 35,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 1
            ],
            [
                'title' => '10000mAh Dual Port Powerbank',
                'description' => 'Ultra-slim lightweight battery back with 18W fast charging capability. Dual output slots allow charging two devices simultaneously.',
                'category_id' => $catMap['electronics'],
                'brand' => 'TechFit',
                'price' => 1299.00,
                'discount' => 8.00,
                'image' => 'assets/images/products/elec_powerbank.jpg',
                'stock' => 80,
                'is_featured' => 0,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ],
            // Grocery
            [
                'title' => 'Premium California Almonds 500g',
                'description' => '100% natural, raw, premium grade California almonds. Packed in vacuum pouches to preserve taste, texture, and nutritional value.',
                'category_id' => $catMap['grocery'],
                'brand' => 'NutriPure',
                'price' => 649.00,
                'discount' => 10.00,
                'image' => 'assets/images/products/groc_almonds.jpg',
                'stock' => 100,
                'is_featured' => 1,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Organic Cold-Pressed Honey 250g',
                'description' => 'Wild forest honey sourced from natural hives, extracted cold to preserve vitamins, raw enzymes, and antioxidant properties.',
                'category_id' => $catMap['grocery'],
                'brand' => 'PureNature',
                'price' => 299.00,
                'discount' => 5.00,
                'image' => 'assets/images/products/groc_honey.jpg',
                'stock' => 60,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            // Accessories
            [
                'title' => 'Full-Grain Leather Wallet',
                'description' => 'Minimalist leather bi-fold wallet containing RFID blocking insulation layer. Six credit card pockets, double bill section, and dedicated window ID flap.',
                'category_id' => $catMap['accessories'],
                'brand' => 'HideSkin',
                'price' => 1199.00,
                'discount' => 15.00,
                'image' => 'assets/images/products/acc_wallet.jpg',
                'stock' => 40,
                'is_featured' => 1,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Classic Aviator Sunglasses',
                'description' => 'Retro golden metal aviator shades with polarization filter. 100% UV400 rays eye protection, shatterproof glass lenses, and comfortable silicone nose cushions.',
                'category_id' => $catMap['accessories'],
                'brand' => 'RayBan',
                'price' => 2499.00,
                'discount' => 20.00,
                'image' => 'assets/images/products/acc_shades.jpg',
                'stock' => 25,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            // Footwear
            [
                'title' => 'CloudStride Mesh Running Shoes',
                'description' => 'Ergonomic athletic runners made of ultra-breathable engineered knit upper and response foam midsoles for supreme cushions and bounce energy return.',
                'category_id' => $catMap['footwear'],
                'brand' => 'FitRun',
                'price' => 2999.00,
                'discount' => 25.00,
                'image' => 'assets/images/products/foot_shoes.jpg',
                'stock' => 30,
                'is_featured' => 0,
                'is_trending' => 1,
                'is_flash_sale' => 1
            ],
            [
                'title' => 'Casual Suede Leather Loafers',
                'description' => 'Soft genuine suede leather loafers featuring custom whipstitch detailing and slip-resistant rubber pod outsoles. Extremely comfortable lightweight loafers.',
                'category_id' => $catMap['footwear'],
                'brand' => 'SoleMate',
                'price' => 1999.00,
                'discount' => 15.00,
                'image' => 'assets/images/products/foot_loafers.jpg',
                'stock' => 35,
                'is_featured' => 1,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ],
            // Beauty
            [
                'title' => 'Hydrating Hyaluronic Acid Serum',
                'description' => 'Deep replenishing face serum containing pure 2% Hyaluronic Acid and Vitamin B5. Locks moisture in outer skin cells, reducing fine dehydration lines.',
                'category_id' => $catMap['beauty'],
                'brand' => 'GlowSkin',
                'price' => 599.00,
                'discount' => 10.00,
                'image' => 'assets/images/products/beau_serum.jpg',
                'stock' => 60,
                'is_featured' => 1,
                'is_trending' => 1,
                'is_flash_sale' => 0
            ],
            [
                'title' => 'Organic Lip & Cheek Tint',
                'description' => '2-in-1 multi-active pigment tint rich in rosehip oil and shea butter. Blends seamlessly to provide long-lasting natural flush color.',
                'category_id' => $catMap['beauty'],
                'brand' => 'GlamUp',
                'price' => 399.00,
                'discount' => 5.00,
                'image' => 'assets/images/products/beau_tint.jpg',
                'stock' => 50,
                'is_featured' => 0,
                'is_trending' => 0,
                'is_flash_sale' => 0
            ]
        ];

        $stmt = $pdo->prepare("INSERT INTO products (title, description, category_id, brand, price, discount, image, stock, is_featured, is_trending, is_flash_sale) 
                               VALUES (:title, :description, :category_id, :brand, :price, :discount, :image, :stock, :is_featured, :is_trending, :is_flash_sale)");
        foreach ($products as $p) {
            $stmt->execute($p);
        }
        echo "Seeded " . count($products) . " mock products.\n";
    } else {
        echo "Products already exist. Skipping.\n";
    }

    // 5. Seed Coupons
    echo "Seeding coupons...\n";
    $checkCoupons = $pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
    if ($checkCoupons == 0) {
        $stmt = $pdo->prepare("INSERT INTO coupons (code, discount_value, discount_type, min_cart_value, expiry_date, status) VALUES (:code, :discount_value, :discount_type, :min_cart_value, :expiry_date, :status)");
        
        $stmt->execute([
            'code' => 'WELCOME10',
            'discount_value' => 10.00,
            'discount_type' => 'percentage',
            'min_cart_value' => 499.00,
            'expiry_date' => '2028-12-31',
            'status' => 1
        ]);
        
        $stmt->execute([
            'code' => 'SAVE100',
            'discount_value' => 100.00,
            'discount_type' => 'flat',
            'min_cart_value' => 999.00,
            'expiry_date' => '2028-12-31',
            'status' => 1
        ]);
        
        echo "Seeded discount coupons (WELCOME10 and SAVE100).\n";
    } else {
        echo "Coupons already exist. Skipping.\n";
    }

    // 6. Seed some mock reviews
    echo "Seeding reviews...\n";
    $checkReviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    if ($checkReviews == 0) {
        // Fetch first product id
        $pid = $pdo->query("SELECT id FROM products ORDER BY id ASC LIMIT 1")->fetchColumn();
        // Fetch customer user id
        $uid = $pdo->query("SELECT id FROM users WHERE role = 'customer' LIMIT 1")->fetchColumn();
        
        if ($pid && $uid) {
            $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, review) VALUES (:user_id, :product_id, :rating, :review)");
            $stmt->execute([
                'user_id' => $uid,
                'product_id' => $pid,
                'rating' => 5,
                'review' => 'Excellent quality jacket! Fits perfectly and looks very premium. Strongly recommend this!'
            ]);
            
            // Add a second review for variation
            $stmt->execute([
                'user_id' => $uid,
                'product_id' => $pid + 3, // another item
                'rating' => 4,
                'review' => 'Very pretty dress, fabric is nice and breathable. Colors are vibrant. Fast delivery.'
            ]);
            echo "Seeded mock reviews.\n";
        }
    } else {
        echo "Reviews already exist. Skipping.\n";
    }

    echo "Database initialization complete! UrbanLook store is ready.\n";

} catch (Exception $e) {
    echo "SETUP ERROR: " . $e->getMessage() . "\n";
}
?>
