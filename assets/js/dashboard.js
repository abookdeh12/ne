function showExpenseModal() {
    document.getElementById('expenseModal').style.display = 'block';
}

function closeExpenseModal() {
    document.getElementById('expenseModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('expenseModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

function exportToExcel() {
    try {
        // Create a temporary link to trigger download
        const link = document.createElement('a');
        link.href = 'exports/export_dashboard.php';
        link.download = ''; // Let server set filename
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } catch (error) {
        // Fallback to direct navigation
        window.location.href = 'exports/export_dashboard.php';
    }
}

// Auto-refresh dashboard data every 30 seconds
setInterval(function() {
    // You can implement AJAX refresh here if needed
}, 30000);
