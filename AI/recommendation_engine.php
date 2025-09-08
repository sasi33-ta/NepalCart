<?php
/**
 * NepalCart AI Recommendation Engine
 * PHP implementation for product recommendations
 */

class NepalCartRecommendationEngine {
    private $pdo;
    private $products;
    private $categories;
    
    public function __construct($database_connection) {
        $this->pdo = $database_connection;
        $this->loadProductData();
    }
    
    private function loadProductData() {
        // Load products with AI features
        $stmt = $this->pdo->query("
            SELECT p.*, pc.name as category_name, s.business_name as seller_name,
                   (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE p.status = 'published' AND p.visibility = 'visible'
        ");
        $this->products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Load categories
        $stmt = $this->pdo->query("SELECT * FROM product_categories WHERE is_active = 1");
        $this->categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get content-based recommendations
     */
    public function getContentBasedRecommendations($productId, $limit = 5) {
        $baseProduct = $this->getProductById($productId);
        if (!$baseProduct) {
            return [];
        }
        
        $recommendations = [];
        
        foreach ($this->products as $product) {
            if ($product['id'] == $productId) continue;
            
            $similarity = $this->calculateProductSimilarity($baseProduct, $product);
            
            if ($similarity > 0.1) { // Minimum similarity threshold
                $recommendations[] = [
                    'product' => $product,
                    'similarity_score' => $similarity,
                    'reason' => $this->getSimilarityReason($baseProduct, $product)
                ];
            }
        }
        
        // Sort by similarity score
        usort($recommendations, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });
        
        return array_slice($recommendations, 0, $limit);
    }
    
    /**
     * Get trending products based on popularity
     */
    public function getTrendingProducts($limit = 5) {
        // Calculate popularity based on recent activity, ratings, and sales
        $stmt = $this->pdo->prepare("
            SELECT p.*, pc.name as category_name, s.business_name as seller_name,
                   (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
                   (p.featured * 0.3 + (p.stock_quantity > 0) * 0.2 + 
                    CASE WHEN p.sale_price IS NOT NULL THEN 0.2 ELSE 0 END +
                    (DATEDIFF(NOW(), p.created_at) < 30) * 0.3) as popularity_score
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE p.status = 'published' AND p.visibility = 'visible'
            ORDER BY popularity_score DESC, p.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get category-based recommendations
     */
    public function getCategoryRecommendations($categoryId, $limit = 5, $excludeProductId = null) {
        $sql = "
            SELECT p.*, pc.name as category_name, s.business_name as seller_name,
                   (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE p.category_id = ? AND p.status = 'published' AND p.visibility = 'visible'
        ";
        
        $params = [$categoryId];
        
        if ($excludeProductId) {
            $sql .= " AND p.id != ?";
            $params[] = $excludeProductId;
        }
        
        $sql .= " ORDER BY p.featured DESC, p.created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get price-based recommendations (similar price range)
     */
    public function getPriceBasedRecommendations($productId, $limit = 5) {
        $baseProduct = $this->getProductById($productId);
        if (!$baseProduct) {
            return [];
        }
        
        $basePrice = $baseProduct['sale_price'] ?: $baseProduct['price'];
        $priceRange = $basePrice * 0.3; // 30% price range
        
        $stmt = $this->pdo->prepare("
            SELECT p.*, pc.name as category_name, s.business_name as seller_name,
                   (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image,
                   ABS(COALESCE(p.sale_price, p.price) - ?) as price_diff
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.id
            LEFT JOIN sellers s ON p.seller_id = s.id
            WHERE p.id != ? 
            AND p.status = 'published' 
            AND p.visibility = 'visible'
            AND ABS(COALESCE(p.sale_price, p.price) - ?) <= ?
            ORDER BY price_diff ASC, p.featured DESC
            LIMIT ?
        ");
        
        $stmt->execute([$basePrice, $productId, $basePrice, $priceRange, $limit]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get hybrid recommendations combining multiple approaches
     */
    public function getHybridRecommendations($productId = null, $categoryId = null, $limit = 8) {
        $recommendations = [];
        
        if ($productId) {
            // Content-based recommendations (40% weight)
            $contentRecs = $this->getContentBasedRecommendations($productId, 4);
            foreach ($contentRecs as $rec) {
                $rec['method'] = 'content_based';
                $rec['weight'] = 0.4;
                $recommendations[] = $rec;
            }
            
            // Price-based recommendations (20% weight)
            $priceRecs = $this->getPriceBasedRecommendations($productId, 2);
            foreach ($priceRecs as $product) {
                $recommendations[] = [
                    'product' => $product,
                    'method' => 'price_based',
                    'weight' => 0.2,
                    'reason' => 'Similar price range'
                ];
            }
        }
        
        if ($categoryId) {
            // Category-based recommendations (30% weight)
            $categoryRecs = $this->getCategoryRecommendations($categoryId, 3, $productId);
            foreach ($categoryRecs as $product) {
                $recommendations[] = [
                    'product' => $product,
                    'method' => 'category_based',
                    'weight' => 0.3,
                    'reason' => 'Same category'
                ];
            }
        }
        
        // Trending products (10% weight)
        $trendingRecs = $this->getTrendingProducts(2);
        foreach ($trendingRecs as $product) {
            $recommendations[] = [
                'product' => $product,
                'method' => 'trending',
                'weight' => 0.1,
                'reason' => 'Trending product'
            ];
        }
        
        // Remove duplicates and combine scores
        $uniqueRecs = [];
        foreach ($recommendations as $rec) {
            $productId = $rec['product']['id'];
            if (!isset($uniqueRecs[$productId])) {
                $uniqueRecs[$productId] = $rec;
                $uniqueRecs[$productId]['combined_score'] = $rec['weight'];
                $uniqueRecs[$productId]['methods'] = [$rec['method']];
            } else {
                $uniqueRecs[$productId]['combined_score'] += $rec['weight'];
                $uniqueRecs[$productId]['methods'][] = $rec['method'];
            }
        }
        
        // Sort by combined score
        uasort($uniqueRecs, function($a, $b) {
            return $b['combined_score'] <=> $a['combined_score'];
        });
        
        return array_slice(array_values($uniqueRecs), 0, $limit);
    }
    
    /**
     * Calculate similarity between two products
     */
    private function calculateProductSimilarity($product1, $product2) {
        $similarity = 0;
        
        // Category similarity (40% weight)
        if ($product1['category_id'] == $product2['category_id']) {
            $similarity += 0.4;
        }
        
        // Price similarity (30% weight)
        $price1 = $product1['sale_price'] ?: $product1['price'];
        $price2 = $product2['sale_price'] ?: $product2['price'];
        $priceDiff = abs($price1 - $price2) / max($price1, $price2);
        $priceSimilarity = max(0, 1 - $priceDiff);
        $similarity += 0.3 * $priceSimilarity;
        
        // Name/description similarity (20% weight)
        $textSimilarity = $this->calculateTextSimilarity(
            $product1['name'] . ' ' . $product1['description'],
            $product2['name'] . ' ' . $product2['description']
        );
        $similarity += 0.2 * $textSimilarity;
        
        // Featured status similarity (10% weight)
        if ($product1['featured'] == $product2['featured']) {
            $similarity += 0.1;
        }
        
        return $similarity;
    }
    
    /**
     * Calculate text similarity using simple word overlap
     */
    private function calculateTextSimilarity($text1, $text2) {
        $words1 = array_unique(str_word_count(strtolower($text1), 1));
        $words2 = array_unique(str_word_count(strtolower($text2), 1));
        
        $intersection = array_intersect($words1, $words2);
        $union = array_unique(array_merge($words1, $words2));
        
        return count($union) > 0 ? count($intersection) / count($union) : 0;
    }
    
    /**
     * Get similarity reason between products
     */
    private function getSimilarityReason($product1, $product2) {
        $reasons = [];
        
        if ($product1['category_id'] == $product2['category_id']) {
            $reasons[] = "same category";
        }
        
        $price1 = $product1['sale_price'] ?: $product1['price'];
        $price2 = $product2['sale_price'] ?: $product2['price'];
        $priceDiff = abs($price1 - $price2) / max($price1, $price2);
        
        if ($priceDiff < 0.3) {
            $reasons[] = "similar price";
        }
        
        if ($product1['featured'] && $product2['featured']) {
            $reasons[] = "both featured";
        }
        
        return !empty($reasons) ? "Similar: " . implode(", ", $reasons) : "Related product";
    }
    
    /**
     * Get product by ID
     */
    private function getProductById($productId) {
        foreach ($this->products as $product) {
            if ($product['id'] == $productId) {
                return $product;
            }
        }
        return null;
    }
    
    /**
     * Get recommendations for API response
     */
    public function getRecommendationsForAPI($productId = null, $categoryId = null, $type = 'hybrid', $limit = 5) {
        switch ($type) {
            case 'content':
                $recs = $this->getContentBasedRecommendations($productId, $limit);
                break;
            case 'category':
                $recs = $this->getCategoryRecommendations($categoryId, $limit, $productId);
                break;
            case 'trending':
                $recs = $this->getTrendingProducts($limit);
                break;
            case 'price':
                $recs = $this->getPriceBasedRecommendations($productId, $limit);
                break;
            default:
                $recs = $this->getHybridRecommendations($productId, $categoryId, $limit);
        }
        
        // Format for API response
        $formatted = [];
        foreach ($recs as $rec) {
            $product = isset($rec['product']) ? $rec['product'] : $rec;
            
            $formatted[] = [
                'id' => (int)$product['id'],
                'name' => $product['name'],
                'price' => (float)$product['price'],
                'sale_price' => $product['sale_price'] ? (float)$product['sale_price'] : null,
                'image' => $product['primary_image'] ?: 'Images/placeholder-product.jpg',
                'category' => $product['category_name'],
                'seller' => $product['seller_name'],
                'featured' => (bool)$product['featured'],
                'recommendation_score' => $rec['similarity_score'] ?? $rec['combined_score'] ?? 1.0,
                'reason' => $rec['reason'] ?? 'Recommended for you'
            ];
        }
        
        return $formatted;
    }
}

// API endpoint for recommendations
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['api'])) {
    header('Content-Type: application/json');
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $engine = new NepalCartRecommendationEngine($pdo);
        
        $productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;
        $categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
        $type = $_GET['type'] ?? 'hybrid';
        $limit = min((int)($_GET['limit'] ?? 5), 20);
        
        $recommendations = $engine->getRecommendationsForAPI($productId, $categoryId, $type, $limit);
        
        echo json_encode([
            'success' => true,
            'data' => $recommendations,
            'count' => count($recommendations),
            'type' => $type
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to get recommendations: ' . $e->getMessage(),
            'data' => []
        ]);
    }
}
?>
