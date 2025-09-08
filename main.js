// Main JavaScript file for NepalCart
// This file contains shared functionality across the website

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('NepalCart main.js loaded');
    
    // Initialize any global functionality here
    initializeGlobalFeatures();
});

function initializeGlobalFeatures() {
    // Add any global initialization code here
    console.log('Global features initialized');
}

// Export for use in other scripts
window.NepalCart = {
    initialized: true,
    version: '1.0.0'
};
