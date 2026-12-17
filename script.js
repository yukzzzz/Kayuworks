// script.js
function calculateCustomPrice() {
    // Get values from the form dropdowns
    const sizePrice = parseInt(document.getElementById('custom_size').value) || 0;
    const woodPrice = parseInt(document.getElementById('custom_wood').value) || 0;
    const text = document.getElementById('engraving_text').value || "";
    
    // Calculate engraving price: RM 2 per letter (ignoring spaces)
    const letterCount = text.replace(/\s/g, '').length;
    const letterPrice = letterCount * 2;

    // Calculate Grand Total
    const total = sizePrice + woodPrice + letterPrice;
    
    // Update the UI Display
    document.getElementById('display_price').innerText = total.toFixed(2);
    
    // Update the hidden input so PHP can submit it to the database
    document.getElementById('total_amount').value = total.toFixed(2);
}
