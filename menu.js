let cartIcon = document.querySelector('#cart-icon');
let cart = document.querySelector('.cart');
let closeCart = document.querySelector('#close-cart');

if (cartIcon) {
    cartIcon.onclick = () => {
        cart.classList.add("active");
    };
}

if (closeCart) {
    closeCart.onclick = () => {
        cart.classList.remove("active");
    };
}

// ==========================================
// 2. INITIALIZATION LOOPS
// ==========================================
if (document.readyState == "loading") {
    document.addEventListener("DOMContentLoaded", ready);
} else {
    ready();
}

function ready() {
    // remove item //
    var removeCartButtons = document.getElementsByClassName("cart-remove");
    for (var i = 0; i < removeCartButtons.length; i++) {
        var button = removeCartButtons[i];
        button.addEventListener('click', removeCartItem);
    }
    
    // quantity change //
    var quantityInputs = document.getElementsByClassName("cart-quantity");
    for (var i = 0; i < quantityInputs.length; i++) {
        var input = quantityInputs[i];
        input.addEventListener("change", quantityChanged);
    }

    // add to cart //
    var addCart = document.getElementsByClassName("add-cart");
    for (var i = 0; i < addCart.length; i++) {
        var button = addCart[i];
        button.addEventListener("click", addCartClicked);
    }

    // Direct listener on the document body to handle button click safely
    document.body.addEventListener("click", function(event) {
        if (event.target && event.target.classList.contains("btn-buy")) {
            event.preventDefault();
            event.stopPropagation();
            buyButtonClicked(event);
        }
    });
}

// ==========================================
// 3. CORE CART FUNCTIONS
// ==========================================
function removeCartItem(event) {
    var buttonClicked = event.target;
    buttonClicked.parentElement.remove();
    updatetotal(); 
}

function quantityChanged(event) {
    var input = event.target;
    if (isNaN(input.value) || input.value <= 0) {
        input.value = 1;
    }
    updatetotal();
}

function addCartClicked(event) {
    var button = event.target;
    
    // FIX: Extract clean data values directly out of the icon attributes 
    // instead of trying to parse string properties out of text nodes.
    var id = button.getAttribute("data-id");
    var title = button.getAttribute("data-name");
    var price = button.getAttribute("data-price");
    var productImg = button.getAttribute("data-image");
    
    // Pass the parsed data off to the validator
    addProductToCart(id, title, price, productImg);
    updatetotal();
}

function addProductToCart(id, title, price, productImg) {
    var cartShopBox = document.createElement("div");
    cartShopBox.classList.add("cart-box");
    
    // Store the ID as an attribute on the cart item wrapper for backend tracking
    cartShopBox.setAttribute("data-id", id);
    
    var cartItems = document.getElementsByClassName("cart-content")[0];
    var cartItemsNames = cartItems.getElementsByClassName("cart-food-title");
    
    // BULLETPROOF DUPLICATION CHECK
    for (var i = 0; i < cartItemsNames.length; i++) {
        if (cartItemsNames[i].innerText.trim().toLowerCase() === title.trim().toLowerCase()) {
            alert("You have already added this food to your cart!");
            return; 
        }
    }

    // Format display cleanly 
    var displayPrice = parseFloat(price);
    if(isNaN(displayPrice)) displayPrice = 0;

    var cartBoxContent = `
        <img src="${productImg}" alt="" class="cart-img">
        <div class="detail-box">
            <div class="cart-food-title">${title}</div>
            <div class="cart-price" data-raw-price="${price}">₱${displayPrice.toFixed(2)}</div>
            <input type="number" value="1" class="cart-quantity">
        </div>
        <i class='bx bx-trash-alt cart-remove'></i>`;

    cartShopBox.innerHTML = cartBoxContent;
    cartItems.append(cartShopBox);
    
    cartShopBox.getElementsByClassName("cart-remove")[0].addEventListener("click", removeCartItem);
    cartShopBox.getElementsByClassName("cart-quantity")[0].addEventListener("change", quantityChanged);
}

function updatetotal() {
    var cartContent = document.getElementsByClassName("cart-content")[0];
    var cartBoxes = cartContent.getElementsByClassName("cart-box");
    var total = 0;
    
    for (var i = 0; i < cartBoxes.length; i++) {
        var cartBox = cartBoxes[i];
        var priceElement = cartBox.getElementsByClassName("cart-price")[0];
        var quantityElement = cartBox.getElementsByClassName("cart-quantity")[0];
        
        // FIX: Extract the raw numeric data attribute safely without needing to strip out currency symbols
        var priceAttr = priceElement.getAttribute("data-raw-price");
        var price = parseFloat(priceAttr ? priceAttr : priceElement.innerText.replace("₱", "").replace(/,/g, ""));
        var quantity = parseInt(quantityElement.value);
        
        if (!isNaN(price) && !isNaN(quantity)) {
            total = total + (price * quantity);
        }
    }
    total = Math.round(total * 100) / 100;
    document.getElementsByClassName("total-price")[0].innerText = "₱" + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

let currentOrderData = null; 

// Initializing DOM references for our new popup window UI
const paymentModal = document.getElementById("payment-modal");
const closePaymentModal = document.getElementById("close-payment-modal");
const confirmPaymentBtn = document.getElementById("confirm-payment-btn");

if (closePaymentModal) {
    closePaymentModal.onclick = () => {
        paymentModal.style.display = "none";
    };
}

// Close modal instantly if they click anywhere outside the white container background box
window.onclick = (event) => {
    if (event.target == paymentModal) {
        paymentModal.style.display = "none";
    }
};

function buyButtonClicked(event) {
    if (event) event.preventDefault();

    var cartContent = document.getElementsByClassName("cart-content")[0];
    var cartBoxes = cartContent.getElementsByClassName("cart-box");
    
    if (cartBoxes.length === 0) {
        alert("Your cart is empty! Add some pizzas before checking out.");
        return;
    }

    var cartItems = [];

    for (var i = 0; i < cartBoxes.length; i++) {
        var cartBox = cartBoxes[i];
        var id = cartBox.getAttribute("data-id");
        var titleElement = cartBox.getElementsByClassName("cart-food-title")[0];
        var priceElement = cartBox.getElementsByClassName("cart-price")[0];
        var quantityElement = cartBox.getElementsByClassName("cart-quantity")[0];

        var pizzaName = titleElement.innerText;
        var priceAttr = priceElement.getAttribute("data-raw-price");
        var price = parseFloat(priceAttr ? priceAttr : priceElement.innerText.replace("₱", "").replace(/,/g, ""));
        var quantity = parseInt(quantityElement.value);

        cartItems.push({
            id: id,
            name: pizzaName,
            price: price,
            quantity: quantity
        });
    }

    var totalText = document.getElementsByClassName("total-price")[0].innerText;
    var totalPrice = parseFloat(totalText.replace("₱", "").replace(/,/g, ""));

    // Save data temporarily to the global cache instance structure layout
    currentOrderData = {
        totalPrice: totalPrice,
        cartItems: cartItems
    };

    // Open payment processing modal popup view element onto layout screen frame wrapper
    paymentModal.style.display = "flex";
}

// Listener callback execution handler routine firing once payment modal confirmation finishes
if (confirmPaymentBtn) {
    confirmPaymentBtn.onclick = () => {
        if (!currentOrderData) return;

        // Extract selected payment radio form element value reference safely
        const selectedRadio = document.querySelector('input[name="payment_method"]:checked');
        const paymentMethod = selectedRadio ? selectedRadio.value : "COD";

        // Append chosen delivery payment selection directly onto structural data stream payload array objects
        currentOrderData.paymentMethod = paymentMethod;

        // Close the modal layout block view window display instantly
        paymentModal.style.display = "none";

        var cartContent = document.getElementsByClassName("cart-content")[0];

        // Submitting unified payload data stream directly over to backend system script controller engine
        fetch("checkout.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(currentOrderData)
            
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success" || data.success === true) {
                alert(data.message ? data.message : "Order placed successfully!");
                
                // Clear out current basket nodes visually from interface display frame wrapper
                while (cartContent.hasChildNodes()) {
                    cartContent.removeChild(cartContent.firstChild);
                }
                updatetotal();
                document.querySelector('.cart').classList.remove("active");
                
                // Clear localized dynamic temporary global execution caching variables instances
                currentOrderData = null;
                
                // Redirect user path location matrix instantly out to destination confirmation landing page
                window.location.href = "contact.html"; 
                
            } else {
                alert("Checkout Error: " + data.message);
            }
        })
        .catch(error => {
            console.error("Error sending order data:", error);
            alert("Something went wrong connecting to the server.");
        });
    };
}
