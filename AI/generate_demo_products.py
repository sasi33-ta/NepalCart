#!/usr/bin/env python3
"""
Demo Product Generator for AI Recommendation System
Generates diverse product data suitable for testing recommendation algorithms
"""

import json
import random
import uuid
from datetime import datetime, timedelta
from typing import List, Dict, Any

class DemoProductGenerator:
    def __init__(self):
        self.categories = {
            "Electronics": {
                "subcategories": ["Smartphones", "Laptops", "Audio", "Cameras", "Gaming", "Accessories"],
                "price_range": (5000, 300000),
                "brands": ["Samsung", "Apple", "Sony", "Canon", "Dell", "HP", "Asus", "Xiaomi"]
            },
            "Clothing & Fashion": {
                "subcategories": ["Men's Clothing", "Women's Clothing", "Shoes", "Accessories", "Watches"],
                "price_range": (500, 50000),
                "brands": ["Nike", "Adidas", "Zara", "H&M", "Levi's", "Puma", "Under Armour"]
            },
            "Home & Garden": {
                "subcategories": ["Furniture", "Kitchen", "Decor", "Garden Tools", "Lighting"],
                "price_range": (1000, 100000),
                "brands": ["IKEA", "Philips", "Black & Decker", "KitchenAid", "Bosch"]
            },
            "Sports & Outdoors": {
                "subcategories": ["Fitness", "Outdoor Gear", "Sports Equipment", "Cycling"],
                "price_range": (1500, 80000),
                "brands": ["Nike", "Adidas", "The North Face", "Decathlon", "Trek", "Specialized"]
            },
            "Health & Beauty": {
                "subcategories": ["Skincare", "Makeup", "Hair Care", "Personal Care", "Supplements"],
                "price_range": (800, 15000),
                "brands": ["L'Oreal", "Nivea", "Olay", "Garnier", "Maybelline", "Himalaya"]
            },
            "Food & Beverages": {
                "subcategories": ["Organic Foods", "Beverages", "Snacks", "Spices", "Health Foods"],
                "price_range": (200, 5000),
                "brands": ["Organic Valley", "Himalayan", "Local Farms", "Pure Foods"]
            },
            "Books & Media": {
                "subcategories": ["Fiction", "Non-Fiction", "Educational", "Comics", "Digital Media"],
                "price_range": (300, 3000),
                "brands": ["Penguin", "Oxford", "Cambridge", "Local Publishers"]
            },
            "Toys & Games": {
                "subcategories": ["Educational Toys", "Board Games", "Action Figures", "Puzzles"],
                "price_range": (500, 25000),
                "brands": ["LEGO", "Hasbro", "Mattel", "Fisher-Price", "Ravensburger"]
            }
        }
        
        self.product_templates = {
            "Electronics": [
                "Premium {brand} {subcategory}",
                "Latest {brand} {subcategory} Pro",
                "Professional {brand} {subcategory}",
                "{brand} {subcategory} Ultra",
                "Smart {brand} {subcategory}"
            ],
            "Clothing & Fashion": [
                "Premium {brand} {subcategory}",
                "Designer {brand} {subcategory}",
                "Casual {brand} {subcategory}",
                "Sport {brand} {subcategory}",
                "Luxury {brand} {subcategory}"
            ],
            "Home & Garden": [
                "Modern {brand} {subcategory}",
                "Smart {brand} {subcategory}",
                "Premium {brand} {subcategory}",
                "Eco-friendly {brand} {subcategory}",
                "Designer {brand} {subcategory}"
            ]
        }

    def generate_product_name(self, category: str, subcategory: str, brand: str) -> str:
        """Generate a realistic product name"""
        templates = self.product_templates.get(category, [
            "{brand} {subcategory}",
            "Premium {brand} {subcategory}",
            "Professional {brand} {subcategory}"
        ])
        
        template = random.choice(templates)
        return template.format(brand=brand, subcategory=subcategory)

    def generate_description(self, name: str, category: str) -> tuple:
        """Generate product description and short description"""
        features = {
            "Electronics": [
                "advanced technology", "high performance", "energy efficient", 
                "user-friendly interface", "premium build quality", "latest features"
            ],
            "Clothing & Fashion": [
                "comfortable fit", "premium materials", "stylish design", 
                "durable construction", "versatile styling", "modern look"
            ],
            "Home & Garden": [
                "space-saving design", "easy to use", "durable materials", 
                "modern aesthetics", "functional design", "quality construction"
            ]
        }
        
        category_features = features.get(category, ["high quality", "reliable", "well-designed"])
        selected_features = random.sample(category_features, min(3, len(category_features)))
        
        short_desc = f"{name} with {', '.join(selected_features[:2])}"
        full_desc = f"Experience the perfect blend of {', '.join(selected_features)} in this {name.lower()}. " \
                   f"Designed for those who appreciate quality and performance, this product offers " \
                   f"exceptional value and reliability for everyday use."
        
        return full_desc, short_desc

    def generate_price(self, category: str) -> tuple:
        """Generate price and optional sale price"""
        price_range = self.categories[category]["price_range"]
        base_price = random.randint(price_range[0], price_range[1])
        
        # 30% chance of having a sale price
        if random.random() < 0.3:
            discount = random.uniform(0.1, 0.4)  # 10-40% discount
            sale_price = int(base_price * (1 - discount))
            return base_price, sale_price
        
        return base_price, None

    def generate_single_product(self, seller_id: int = 1) -> Dict[str, Any]:
        """Generate a single product"""
        category = random.choice(list(self.categories.keys()))
        category_data = self.categories[category]
        
        subcategory = random.choice(category_data["subcategories"])
        brand = random.choice(category_data["brands"])
        
        name = self.generate_product_name(category, subcategory, brand)
        description, short_description = self.generate_description(name, category)
        price, sale_price = self.generate_price(category)
        
        # Generate realistic stock quantities
        stock_quantity = random.randint(5, 150)
        
        # 20% chance of being featured
        featured = random.random() < 0.2
        
        # Generate SKU
        sku = f"{category[:3].upper()}-{brand[:3].upper()}-{random.randint(1000, 9999)}"
        
        # Generate slug
        slug = name.lower().replace(" ", "-").replace("&", "and") + f"-{random.randint(100, 999)}"
        
        return {
            "seller_id": seller_id,
            "category_name": category,
            "subcategory": subcategory,
            "brand": brand,
            "name": name,
            "description": description,
            "short_description": short_description,
            "price": float(price),
            "sale_price": float(sale_price) if sale_price else None,
            "stock_quantity": stock_quantity,
            "featured": featured,
            "sku": sku,
            "slug": slug,
            "status": "published",
            "visibility": "visible",
            "stock_status": "in_stock",
            "image": f"Images/{slug}.jpg",
            "created_at": datetime.now().isoformat(),
            # AI recommendation attributes
            "ai_attributes": {
                "category_id": hash(category) % 1000,
                "brand_id": hash(brand) % 1000,
                "price_tier": self.get_price_tier(price),
                "popularity_score": random.uniform(0.1, 1.0),
                "rating": round(random.uniform(3.5, 5.0), 1),
                "review_count": random.randint(5, 500),
                "tags": self.generate_tags(category, subcategory, brand)
            }
        }

    def get_price_tier(self, price: float) -> str:
        """Categorize price into tiers for AI recommendations"""
        if price < 2000:
            return "budget"
        elif price < 10000:
            return "mid-range"
        elif price < 50000:
            return "premium"
        else:
            return "luxury"

    def generate_tags(self, category: str, subcategory: str, brand: str) -> List[str]:
        """Generate tags for AI recommendation matching"""
        base_tags = [category.lower(), subcategory.lower(), brand.lower()]
        
        additional_tags = {
            "Electronics": ["tech", "gadget", "digital", "smart"],
            "Clothing & Fashion": ["style", "fashion", "trendy", "comfortable"],
            "Home & Garden": ["home", "decor", "functional", "modern"],
            "Sports & Outdoors": ["fitness", "active", "outdoor", "sport"],
            "Health & Beauty": ["wellness", "care", "beauty", "health"],
            "Food & Beverages": ["organic", "natural", "healthy", "gourmet"]
        }
        
        category_tags = additional_tags.get(category, [])
        selected_additional = random.sample(category_tags, min(2, len(category_tags)))
        
        return base_tags + selected_additional

    def generate_products(self, count: int = 50, seller_id: int = 1) -> List[Dict[str, Any]]:
        """Generate multiple products"""
        products = []
        
        # Ensure we have products from each category
        categories = list(self.categories.keys())
        products_per_category = count // len(categories)
        remaining = count % len(categories)
        
        for i, category in enumerate(categories):
            category_count = products_per_category + (1 if i < remaining else 0)
            
            for _ in range(category_count):
                # Temporarily set category to ensure distribution
                original_categories = list(self.categories.keys())
                self.categories = {category: self.categories[category]}
                
                product = self.generate_single_product(seller_id)
                products.append(product)
                
                # Restore original categories
                self.categories = {cat: self.categories.get(cat, data) 
                                 for cat, data in zip(original_categories, 
                                 [self.categories[category] if cat == category 
                                  else self.categories.get(cat, {}) for cat in original_categories])}
        
        # Restore original categories structure
        self.__init__()
        
        return products

    def export_to_json(self, products: List[Dict[str, Any]], filename: str = "demo_products.json"):
        """Export products to JSON file"""
        with open(filename, 'w', encoding='utf-8') as f:
            json.dump(products, f, indent=2, ensure_ascii=False)
        print(f"Exported {len(products)} products to {filename}")

    def export_to_sql(self, products: List[Dict[str, Any]], filename: str = "demo_products.sql"):
        """Export products to SQL file for direct database import"""
        sql_statements = []
        
        for product in products:
            # Escape single quotes in strings
            def escape_sql(value):
                if isinstance(value, str):
                    return value.replace("'", "''")
                return value
            
            sql = f"""
INSERT INTO products (
    seller_id, category_id, name, description, short_description, sku, slug,
    price, sale_price, stock_quantity, stock_status, status, visibility, featured
) VALUES (
    {product['seller_id']},
    (SELECT id FROM product_categories WHERE name = '{escape_sql(product['category_name'])}'),
    '{escape_sql(product['name'])}',
    '{escape_sql(product['description'])}',
    '{escape_sql(product['short_description'])}',
    '{product['sku']}',
    '{product['slug']}',
    {product['price']},
    {product['sale_price'] if product['sale_price'] else 'NULL'},
    {product['stock_quantity']},
    '{product['stock_status']}',
    '{product['status']}',
    '{product['visibility']}',
    {1 if product['featured'] else 0}
);"""
            sql_statements.append(sql)
        
        with open(filename, 'w', encoding='utf-8') as f:
            f.write("-- Demo Products for AI Recommendation System\n")
            f.write("-- Generated on: " + datetime.now().isoformat() + "\n\n")
            f.write('\n'.join(sql_statements))
        
        print(f"Exported {len(products)} products to {filename}")

def main():
    """Main function to generate demo products"""
    generator = DemoProductGenerator()
    
    print("🛍️  Generating Demo Products for AI Recommendation System")
    print("=" * 60)
    
    # Generate products
    products = generator.generate_products(count=75, seller_id=1)
    
    # Display summary
    categories = {}
    featured_count = 0
    sale_count = 0
    
    for product in products:
        category = product['category_name']
        categories[category] = categories.get(category, 0) + 1
        if product['featured']:
            featured_count += 1
        if product['sale_price']:
            sale_count += 1
    
    print(f"✅ Generated {len(products)} products")
    print(f"📊 Category distribution:")
    for category, count in categories.items():
        print(f"   • {category}: {count} products")
    print(f"⭐ Featured products: {featured_count}")
    print(f"💰 Products on sale: {sale_count}")
    
    # Export to different formats
    generator.export_to_json(products, "demo_products_ai.json")
    generator.export_to_sql(products, "demo_products_ai.sql")
    
    print("\n🎯 AI Recommendation Features:")
    print("   • Price tier categorization (budget/mid-range/premium/luxury)")
    print("   • Brand and category clustering")
    print("   • Tag-based similarity matching")
    print("   • Popularity and rating scores")
    print("   • Diverse product attributes for collaborative filtering")
    
    print("\n🚀 Ready for AI recommendation testing!")

if __name__ == "__main__":
    main()
