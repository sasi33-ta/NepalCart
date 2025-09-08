<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Approval System - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-vial mr-3 text-blue-600"></i>
                Test Approval System
            </h1>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <h2 class="text-lg font-semibold text-blue-800 mb-2">🧪 Test Instructions</h2>
                <p class="text-blue-700">This page tests the automatic approval system that sends messages and creates seller accounts.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <button onclick="testApproval()" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                    <i class="fas fa-check mr-2"></i>Test Approval
                </button>
                
                <button onclick="testRejection()" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                    <i class="fas fa-times mr-2"></i>Test Rejection
                </button>
                
                <button onclick="testSuspension()" class="bg-yellow-600 hover:bg-yellow-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                    <i class="fas fa-pause mr-2"></i>Test Suspension
                </button>
            </div>

            <div id="test-results" class="space-y-4"></div>

            <div class="mt-8 bg-gray-50 border border-gray-200 rounded-lg p-4">
                <h3 class="font-semibold text-gray-800 mb-2">Quick Links:</h3>
                <div class="space-x-4">
                    <a href="../../index.html" class="text-blue-600 hover:underline">Main Page (Check Messages)</a>
                    <a href="admin_dashboard.html" class="text-blue-600 hover:underline">Admin Dashboard</a>
                    <a href="system_verification.php" class="text-blue-600 hover:underline">System Status</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        async function testApproval() {
            await testStatusUpdate('approved', 'Test approval - all requirements met for testing purposes');
        }

        async function testRejection() {
            await testStatusUpdate('rejected', 'Test rejection - incomplete documentation for testing purposes');
        }

        async function testSuspension() {
            await testStatusUpdate('suspended', 'Test suspension - pending additional review for testing purposes');
        }

        async function testStatusUpdate(status, message) {
            const resultsDiv = document.getElementById('test-results');
            
            // Add loading indicator
            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'bg-blue-50 border border-blue-200 rounded-lg p-4';
            loadingDiv.innerHTML = `
                <div class="flex items-center text-blue-700">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    Testing ${status} process...
                </div>
            `;
            resultsDiv.appendChild(loadingDiv);

            try {
                // Set up admin session
                await fetch('setup_admin_session.php', { method: 'POST' });

                // Test the approval system
                const response = await fetch('improved_seller_status_update.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        application_id: 1,
                        new_status: status,
                        admin_message: message
                    })
                });

                const data = await response.json();
                
                // Remove loading indicator
                resultsDiv.removeChild(loadingDiv);

                // Show results
                const resultDiv = document.createElement('div');
                if (data.success) {
                    resultDiv.className = 'bg-green-50 border border-green-200 rounded-lg p-4';
                    resultDiv.innerHTML = `
                        <h3 class="font-semibold text-green-800 mb-2">✅ ${status.charAt(0).toUpperCase() + status.slice(1)} Test Successful!</h3>
                        <div class="text-green-700 space-y-1 text-sm">
                            <div>• Status updated from "${data.data.old_status}" to "${data.data.new_status}"</div>
                            <div>• Message sent: ${data.message_sent ? 'Yes' : 'No'}</div>
                            ${data.seller_account ? `<div>• Seller account: ${data.seller_account.already_existed ? 'Already existed' : 'Created'} (ID: ${data.seller_account.seller_id})</div>` : ''}
                            ${data.seller_account && !data.seller_account.already_existed ? `<div>• Login: ${data.seller_account.email} / ${data.seller_account.password}</div>` : ''}
                            <div>• Updated by: ${data.data.updated_by}</div>
                        </div>
                    `;
                } else {
                    resultDiv.className = 'bg-red-50 border border-red-200 rounded-lg p-4';
                    resultDiv.innerHTML = `
                        <h3 class="font-semibold text-red-800 mb-2">❌ ${status.charAt(0).toUpperCase() + status.slice(1)} Test Failed</h3>
                        <div class="text-red-700 text-sm">Error: ${data.message}</div>
                    `;
                }
                
                resultsDiv.appendChild(resultDiv);

            } catch (error) {
                // Remove loading indicator
                resultsDiv.removeChild(loadingDiv);
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'bg-red-50 border border-red-200 rounded-lg p-4';
                errorDiv.innerHTML = `
                    <h3 class="font-semibold text-red-800 mb-2">❌ Test Error</h3>
                    <div class="text-red-700 text-sm">Error: ${error.message}</div>
                `;
                resultsDiv.appendChild(errorDiv);
            }
        }
    </script>
</body>
</html>
