#!/usr/bin/env python3
"""
AI Recommendation System Demo for NepalCart
Demonstrates various recommendation algorithms using demo product data
"""

import json
import numpy as np
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import StandardScaler
import random
from typing import List, Dict, Any, Tuple

class NepalCartRecommendationEngine:
    def __init__(self, products_file: str = "demo_products_dataset.json"):
        """Initialize the recommendation engine with product data"""
        with open(products_file, 'r', encoding='utf-8') as f:
            self.data = json.load(f)
        
        self.products = pd.DataFrame(self.data['products'])
        self.categories = self.data['categories']
        
        # Prepare features for ML
        self._prepare_features()
        
        # Simulate user interaction data
        self._generate_user_data()
    
    def _prepare_features(self):
        """Prepare product features for recommendation algorithms"""
        # Create feature vectors
        self.products['tags_text'] = self.products['tags'].apply(lambda x: ' '.join(x))
        self.products['full_text'] = (
            self.products['name'] + ' ' + 
            self.products['description'] + ' ' + 
            self.products['tags_text']
        )
        
        # TF-IDF for text features
        self.tfidf = TfidfVectorizer(max_features=1000, stop_words='english')
        self.tfidf_matrix = self.tfidf.fit_transform(self.products['full_text'])
        
        # Numerical features
        numerical_features = ['price', 'rating', 'review_count', 'popularity_score']
        self.numerical_data = self.products[numerical_features].fillna(0)
        
        # Normalize numerical features
        self.scaler = StandardScaler()
        self.normalized_numerical = self.scaler.fit_transform(self.numerical_data)
    
    def _generate_user_data(self):
        """Generate simulated user interaction data for collaborative filtering"""
        num_users = 100
        num_products = len(self.products)
        
        # Create user-item interaction matrix
        self.user_item_matrix = np.zeros((num_users, num_products))
        
        # Simulate user preferences based on categories and price tiers
        for user_id in range(num_users):
            # Each user has preferred categories
            preferred_categories = random.sample(
                [cat['name'] for cat in self.categories], 
                random.randint(1, 3)
            )
            
            # Price sensitivity
            price_preference = random.choice(['budget', 'mid-range', 'premium', 'luxury'])
            
            for idx, product in self.products.iterrows():
                # Higher probability for preferred categories
                if product['category'] in preferred_categories:
                    interaction_prob = 0.3
                else:
                    interaction_prob = 0.05
                
                # Adjust for price preference
                if product['ai_features']['price_tier'] == price_preference:
                    interaction_prob *= 2
                
                # Simulate rating (1-5) if user interacted
                if random.random() < interaction_prob:
                    rating = np.random.normal(
                        product['ai_features']['rating'], 0.5
                    )
                    rating = max(1, min(5, rating))  # Clamp to 1-5
                    self.user_item_matrix[user_id, idx] = rating
    
    def content_based_recommendations(self, product_id: int, num_recommendations: int = 5) -> List[Dict]:
        """Generate recommendations based on product content similarity"""
        if product_id >= len(self.products):
            return []
        
        # Calculate similarity based on text features
        text_similarities = cosine_similarity(
            self.tfidf_matrix[product_id:product_id+1], 
            self.tfidf_matrix
        ).flatten()
        
        # Calculate similarity based on numerical features
        numerical_similarities = cosine_similarity(
            self.normalized_numerical[product_id:product_id+1], 
            self.normalized_numerical
        ).flatten()
        
        # Combine similarities (weighted)
        combined_similarity = 0.7 * text_similarities + 0.3 * numerical_similarities
        
        # Get top similar products (excluding the product itself)
        similar_indices = combined_similarity.argsort()[::-1][1:num_recommendations+1]
        
        recommendations = []
        for idx in similar_indices:
            product = self.products.iloc[idx]
            recommendations.append({
                'product_id': int(product['id']),
                'name': product['name'],
                'category': product['category'],
                'price': product['price'],
                'rating': product['ai_features']['rating'],
                'similarity_score': float(combined_similarity[idx]),
                'reason': self._get_similarity_reason(product_id, idx)
            })
        
        return recommendations
    
    def collaborative_filtering_recommendations(self, user_id: int, num_recommendations: int = 5) -> List[Dict]:
        """Generate recommendations using collaborative filtering"""
        if user_id >= len(self.user_item_matrix):
            return []
        
        # Calculate user similarities
        user_similarities = cosine_similarity(
            self.user_item_matrix[user_id:user_id+1], 
            self.user_item_matrix
        ).flatten()
        
        # Find similar users (excluding the user themselves)
        similar_users = user_similarities.argsort()[::-1][1:11]  # Top 10 similar users
        
        # Get products rated highly by similar users but not rated by current user
        user_ratings = self.user_item_matrix[user_id]
        unrated_products = np.where(user_ratings == 0)[0]
        
        product_scores = {}
        for product_idx in unrated_products:
            score = 0
            weight_sum = 0
            
            for similar_user in similar_users:
                if self.user_item_matrix[similar_user, product_idx] > 0:
                    score += (user_similarities[similar_user] * 
                             self.user_item_matrix[similar_user, product_idx])
                    weight_sum += user_similarities[similar_user]
            
            if weight_sum > 0:
                product_scores[product_idx] = score / weight_sum
        
        # Sort by predicted rating
        sorted_products = sorted(product_scores.items(), key=lambda x: x[1], reverse=True)
        
        recommendations = []
        for product_idx, predicted_rating in sorted_products[:num_recommendations]:
            product = self.products.iloc[product_idx]
            recommendations.append({
                'product_id': int(product['id']),
                'name': product['name'],
                'category': product['category'],
                'price': product['price'],
                'rating': product['ai_features']['rating'],
                'predicted_rating': float(predicted_rating),
                'reason': 'Users with similar preferences also liked this'
            })
        
        return recommendations
    
    def hybrid_recommendations(self, user_id: int = None, product_id: int = None, 
                             num_recommendations: int = 5) -> List[Dict]:
        """Generate hybrid recommendations combining multiple approaches"""
        recommendations = []
        
        # Content-based recommendations
        if product_id is not None:
            content_recs = self.content_based_recommendations(product_id, num_recommendations)
            for rec in content_recs:
                rec['method'] = 'content_based'
                rec['weight'] = 0.4
            recommendations.extend(content_recs)
        
        # Collaborative filtering recommendations
        if user_id is not None:
            collab_recs = self.collaborative_filtering_recommendations(user_id, num_recommendations)
            for rec in collab_recs:
                rec['method'] = 'collaborative_filtering'
                rec['weight'] = 0.6
            recommendations.extend(collab_recs)
        
        # Trending products (popularity-based)
        trending_recs = self.get_trending_products(num_recommendations)
        for rec in trending_recs:
            rec['method'] = 'trending'
            rec['weight'] = 0.2
        recommendations.extend(trending_recs)
        
        # Remove duplicates and combine scores
        unique_recs = {}
        for rec in recommendations:
            product_id = rec['product_id']
            if product_id not in unique_recs:
                unique_recs[product_id] = rec
            else:
                # Combine scores from different methods
                existing = unique_recs[product_id]
                existing['combined_score'] = existing.get('combined_score', 0) + rec['weight']
                existing['methods'] = existing.get('methods', []) + [rec['method']]
        
        # Sort by combined score
        final_recs = sorted(
            unique_recs.values(), 
            key=lambda x: x.get('combined_score', x.get('similarity_score', x.get('predicted_rating', 0))), 
            reverse=True
        )
        
        return final_recs[:num_recommendations]
    
    def get_trending_products(self, num_recommendations: int = 5) -> List[Dict]:
        """Get trending products based on popularity score"""
        trending = self.products.nlargest(num_recommendations, 'ai_features.popularity_score')
        
        recommendations = []
        for _, product in trending.iterrows():
            recommendations.append({
                'product_id': int(product['id']),
                'name': product['name'],
                'category': product['category'],
                'price': product['price'],
                'rating': product['ai_features']['rating'],
                'popularity_score': product['ai_features']['popularity_score'],
                'reason': 'Trending product with high popularity'
            })
        
        return recommendations
    
    def category_based_recommendations(self, category: str, num_recommendations: int = 5) -> List[Dict]:
        """Get recommendations within a specific category"""
        category_products = self.products[self.products['category'] == category]
        
        if len(category_products) == 0:
            return []
        
        # Sort by rating and popularity
        sorted_products = category_products.sort_values(
            ['ai_features.rating', 'ai_features.popularity_score'], 
            ascending=False
        )
        
        recommendations = []
        for _, product in sorted_products.head(num_recommendations).iterrows():
            recommendations.append({
                'product_id': int(product['id']),
                'name': product['name'],
                'category': product['category'],
                'price': product['price'],
                'rating': product['ai_features']['rating'],
                'reason': f'Top rated product in {category}'
            })
        
        return recommendations
    
    def _get_similarity_reason(self, product_id1: int, product_id2: int) -> str:
        """Generate explanation for why products are similar"""
        product1 = self.products.iloc[product_id1]
        product2 = self.products.iloc[product_id2]
        
        reasons = []
        
        if product1['category'] == product2['category']:
            reasons.append(f"same category ({product1['category']})")
        
        if product1['brand'] == product2['brand']:
            reasons.append(f"same brand ({product1['brand']})")
        
        common_tags = set(product1['tags']) & set(product2['tags'])
        if common_tags:
            reasons.append(f"similar features ({', '.join(list(common_tags)[:2])})")
        
        price_diff = abs(product1['price'] - product2['price']) / max(product1['price'], product2['price'])
        if price_diff < 0.3:
            reasons.append("similar price range")
        
        return "Similar due to: " + ", ".join(reasons) if reasons else "Similar product characteristics"

def demo_recommendations():
    """Demonstrate the recommendation system"""
    print("🤖 NepalCart AI Recommendation System Demo")
    print("=" * 50)
    
    # Initialize the recommendation engine
    engine = NepalCartRecommendationEngine()
    
    print(f"📊 Loaded {len(engine.products)} products across {len(engine.categories)} categories")
    print(f"👥 Simulated {len(engine.user_item_matrix)} users with interaction data")
    
    # Demo 1: Content-based recommendations
    print("\n🔍 Content-Based Recommendations")
    print("-" * 30)
    product_id = 0  # Samsung Galaxy S24 Ultra
    content_recs = engine.content_based_recommendations(product_id, 3)
    
    base_product = engine.products.iloc[product_id]
    print(f"Based on: {base_product['name']}")
    
    for i, rec in enumerate(content_recs, 1):
        print(f"{i}. {rec['name']} (Score: {rec['similarity_score']:.3f})")
        print(f"   {rec['reason']}")
    
    # Demo 2: Collaborative filtering
    print("\n👥 Collaborative Filtering Recommendations")
    print("-" * 40)
    user_id = 5
    collab_recs = engine.collaborative_filtering_recommendations(user_id, 3)
    
    print(f"For User #{user_id}:")
    for i, rec in enumerate(collab_recs, 1):
        print(f"{i}. {rec['name']} (Predicted Rating: {rec['predicted_rating']:.2f})")
        print(f"   {rec['reason']}")
    
    # Demo 3: Hybrid recommendations
    print("\n🔄 Hybrid Recommendations")
    print("-" * 25)
    hybrid_recs = engine.hybrid_recommendations(user_id=user_id, product_id=product_id, num_recommendations=3)
    
    for i, rec in enumerate(hybrid_recs, 1):
        methods = rec.get('methods', [rec.get('method', 'unknown')])
        print(f"{i}. {rec['name']} (Methods: {', '.join(methods)})")
    
    # Demo 4: Category-based recommendations
    print("\n📱 Category-Based Recommendations: Electronics")
    print("-" * 45)
    category_recs = engine.category_based_recommendations("Electronics", 3)
    
    for i, rec in enumerate(category_recs, 1):
        print(f"{i}. {rec['name']} (Rating: {rec['rating']}/5)")
    
    print("\n✅ Demo completed! The recommendation system is ready for integration.")

if __name__ == "__main__":
    demo_recommendations()
