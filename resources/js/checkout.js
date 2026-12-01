
document.addEventListener('DOMContentLoaded', function () {

    // ========================================
    // 1. GET CHECKOUT ELEMENTS
    // ========================================

    const form = document.getElementById('checkoutForm');
    const container = document.getElementById('deliveryDetails');

    if (!form || !container) return;

    const savedPanel = document.getElementById('savedAddressPanel');
    const newPanel = document.getElementById('newAddressPanel');

    const addressInput = document.getElementById('delivery_address');
    const phoneInput = document.getElementById('delivery_phone');

    const newAddressInput = document.getElementById('new_delivery_address');
    const newPhoneInput = document.getElementById('new_delivery_phone');

    const postcodeInput = document.getElementById('delivery_postcode');
    const postcodeMessage = document.getElementById('postcodeMessage');

    const feeDisplay = document.getElementById('deliveryFeeDisplay');
    const totalDisplay = document.getElementById('grandTotalDisplay');
    const placeOrderButton = document.getElementById('placeOrderButton');

    const qrAmountDisplay = document.getElementById('qrAmountDisplay');
    const codTotalDisplay = document.getElementById('codTotalDisplay');
    const codDepositDisplay = document.getElementById('codDepositDisplay');
    const codBalanceDisplay = document.getElementById('codBalanceDisplay');
    const codDepositInstruction = document.getElementById('codDepositInstruction');

    const summaryMethod = document.getElementById('summaryPaymentMethod');
    const summaryAmount = document.getElementById('summaryAmountDue');

    const qrPanel = document.getElementById('qrPaymentPanel');
    const codPanel = document.getElementById('codPaymentPanel');

    const qrProof = document.getElementById('payment_proof');
    const codProof = document.getElementById('cod_payment_proof');

    const profileAddress = container.dataset.profileAddress || '';
    const profilePhone = container.dataset.profilePhone || '';

    const subtotal = Number(form.dataset.subtotal || 0);
    const deliveryFeeUrl = form.dataset.deliveryFeeUrl;

    let deliveryFee = null;
    let feeConfirmed = false;
    let requestNumber = 0;
    let postcodeTimer = null;

    // ========================================
    // 2. FORMAT MONEY
    // ========================================

    function money(amount) {
        return 'RM ' + Number(amount).toFixed(2);
    }

    function getPaymentMethod() {
        return document.querySelector(
            'input[name="payment_method"]:checked'
        )?.value || 'qr';
    }

    function getGrandTotal() {
        return subtotal + (deliveryFee ?? 0);
    }

    function getDeposit() {
        return Math.round((getGrandTotal() * 0.5 + Number.EPSILON) * 100) / 100;
    }

    // ========================================
    // 3. EXTRACT MALAYSIAN POSTCODE
    // ========================================

    function extractPostcode(address) {
        // Find five-digit numbers in the address.
        // Use the last match to reduce the chance of selecting a
        // house/building number instead of the postcode.
        const matches = String(address || '').match(/\b\d{5}\b/g);

        return matches ? matches[matches.length - 1] : '';
    }

    // ========================================
    // 4. UPDATE TOTALS AND PAYMENT AMOUNTS
    // ========================================

    function updateAmounts() {
        const grandTotal = getGrandTotal();
        const deposit = getDeposit();
        const balance = Math.round(
            (grandTotal - deposit + Number.EPSILON) * 100
        ) / 100;

        if (totalDisplay) {
            totalDisplay.textContent = money(grandTotal);
        }

        if (qrAmountDisplay) {
            qrAmountDisplay.textContent = money(grandTotal);
        }

        if (codTotalDisplay) {
            codTotalDisplay.textContent = money(grandTotal);
        }

        if (codDepositDisplay) {
            codDepositDisplay.textContent = money(deposit);
        }

        if (codBalanceDisplay) {
            codBalanceDisplay.textContent = money(balance);
        }

        if (codDepositInstruction) {
            codDepositInstruction.textContent = money(deposit);
        }

        if (summaryAmount) {
            summaryAmount.textContent = money(
                getPaymentMethod() === 'qr' ? grandTotal : deposit
            );
        }
    }

    // ========================================
    // 5. CHECK WHETHER THE ORDER CAN BE PLACED
    // ========================================

    function updatePlaceOrderButton() {
        const hasAddress = addressInput.value.trim() !== '';
        const hasPhone = phoneInput.value.trim() !== '';
        const hasPostcode = /^\d{5}$/.test(postcodeInput.value.trim());

        placeOrderButton.disabled = !(
            feeConfirmed &&
            deliveryFee !== null &&
            hasAddress &&
            hasPhone &&
            hasPostcode
        );
    }

    // ========================================
    // 6. CALCULATE DELIVERY FEE
    // ========================================

    async function calculateDeliveryFee() {
        const postcode = postcodeInput.value.trim();
        const currentRequest = ++requestNumber;

        feeConfirmed = false;
        deliveryFee = null;

        if (feeDisplay) {
            feeDisplay.textContent = 'Calculating...';
        }

        if (totalDisplay) {
            totalDisplay.textContent = 'Calculating...';
        }

        if (postcodeMessage) {
            postcodeMessage.textContent = '';
        }

        updateAmounts();
        updatePlaceOrderButton();

        if (!/^\d{5}$/.test(postcode)) {
            if (feeDisplay) {
                feeDisplay.textContent = 'Enter a valid postcode';
            }

            if (postcodeMessage) {
                postcodeMessage.textContent =
                    'Please enter a valid 5-digit postcode.';
            }

            return;
        }

        if (!deliveryFeeUrl) {
            if (postcodeMessage) {
                postcodeMessage.textContent =
                    'Delivery calculation URL is missing.';
            }

            if (feeDisplay) {
                feeDisplay.textContent = 'Unable to calculate';
            }

            return;
        }

        try {
            const url = new URL(deliveryFeeUrl, window.location.origin);
            url.searchParams.set('postcode', postcode);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            // Ignore an old response if the customer has changed
            // their postcode while the request was running.
            if (currentRequest !== requestNumber) return;

            if (!response.ok || data.success !== true) {
                throw new Error(
                    data.message || 'This postcode is not covered.'
                );
            }

            const fee = Number(data.delivery_fee);

            if (!Number.isFinite(fee) || fee < 0) {
                throw new Error('Invalid delivery fee returned by server.');
            }

            deliveryFee = fee;
            feeConfirmed = true;

            if (feeDisplay) {
                feeDisplay.textContent = money(fee);
            }

            if (postcodeMessage) {
                postcodeMessage.textContent =
                    'Delivery zone: ' + (data.zone_name || 'Confirmed');
            }

            updateAmounts();
            updatePlaceOrderButton();

        } catch (error) {
            if (currentRequest !== requestNumber) return;

            feeConfirmed = false;
            deliveryFee = null;

            if (feeDisplay) {
                feeDisplay.textContent = 'Unavailable';
            }

            if (postcodeMessage) {
                postcodeMessage.textContent =
                    error.message || 'Unable to calculate delivery fee.';
            }

            updateAmounts();
            updatePlaceOrderButton();
        }
    }

    function scheduleDeliveryCalculation() {
        clearTimeout(postcodeTimer);

        postcodeTimer = setTimeout(function () {
            calculateDeliveryFee();
        }, 300);
    }

    // ========================================
    // 7. SWITCH BETWEEN SAVED AND NEW ADDRESS
    // ========================================

    function updateAddressChoice() {
        const selected = document.querySelector(
            'input[name="delivery_choice"]:checked'
        );

        if (!selected) return;

        const useNewAddress = selected.value === 'new';

        savedPanel.hidden = useNewAddress;
        newPanel.hidden = !useNewAddress;

        if (useNewAddress) {
            addressInput.value = newAddressInput.value.trim();
            phoneInput.value = newPhoneInput.value.trim();

            newAddressInput.required = true;
            newPhoneInput.required = true;

            // Automatically extract postcode from the new address.
            const extracted = extractPostcode(newAddressInput.value);

            if (extracted) {
                postcodeInput.value = extracted;
                scheduleDeliveryCalculation();
            } else {
                // Do not use the previous address's postcode.
                postcodeInput.value = '';
                scheduleDeliveryCalculation();

                if (postcodeMessage) {
                    postcodeMessage.textContent =
                        'Include the 5-digit postcode in your new address, ' +
                        'or enter it in the postcode field below.';
                }
            }

        } else {
            addressInput.value = profileAddress.trim();
            phoneInput.value = profilePhone.trim();

            newAddressInput.required = false;
            newPhoneInput.required = false;

            // Get postcode from the saved profile address.
            const extracted = extractPostcode(profileAddress);

            postcodeInput.value = extracted;
            scheduleDeliveryCalculation();

            if (!extracted && postcodeMessage) {
                postcodeMessage.textContent =
                    'No postcode found in your saved address. ' +
                    'Please enter it below or update your profile address.';
            }
        }

        updatePlaceOrderButton();
    }

    newAddressInput.addEventListener('input', function () {
        addressInput.value = newAddressInput.value.trim();

        const extracted = extractPostcode(newAddressInput.value);

        // Automatically update when the address contains a postcode.
        if (extracted) {
            postcodeInput.value = extracted;
            scheduleDeliveryCalculation();
        } else {
            // Clear a previously extracted postcode so an old postcode
            // cannot be used with a different address.
            postcodeInput.value = '';
            scheduleDeliveryCalculation();

            if (postcodeMessage) {
                postcodeMessage.textContent =
                    'Enter a 5-digit postcode in your address or postcode field.';
            }
        }

        updatePlaceOrderButton();
    });

    newPhoneInput.addEventListener('input', function () {
        phoneInput.value = newPhoneInput.value.trim();
        updatePlaceOrderButton();
    });

    document.querySelectorAll(
        'input[name="delivery_choice"]'
    ).forEach(function (radio) {
        radio.addEventListener('change', updateAddressChoice);
    });

    // Manual postcode entry remains available.
    postcodeInput.addEventListener('input', function () {
        // Only calculate when the user is entering a new postcode
        // manually, or when the postcode is already complete.
        scheduleDeliveryCalculation();
    });

    addressInput.addEventListener('input', updatePlaceOrderButton);
    phoneInput.addEventListener('input', updatePlaceOrderButton);

    // ========================================
    // 8. SWITCH BETWEEN QR AND COD
    // ========================================

    function updatePaymentMethod() {
        const isQR = getPaymentMethod() === 'qr';

        qrPanel.hidden = !isQR;
        codPanel.hidden = isQR;

        qrProof.disabled = !isQR;
        qrProof.required = isQR;

        codProof.disabled = isQR;
        codProof.required = !isQR;

        document.querySelectorAll('.payment-tab').forEach(function (tab) {
            const radio = tab.querySelector(
                'input[name="payment_method"]'
            );

            tab.classList.toggle('active', radio.checked);
        });

        if (summaryMethod) {
            summaryMethod.textContent = isQR ? 'QR Payment' : 'COD';
        }

        updateAmounts();
    }

    document.querySelectorAll(
        'input[name="payment_method"]'
    ).forEach(function (radio) {
        radio.addEventListener('change', updatePaymentMethod);
    });

    // ========================================
    // 9. PREVENT ORDER SUBMISSION WITH
    //    AN UNCONFIRMED DELIVERY FEE
    // ========================================

    form.addEventListener('submit', function (event) {
        if (!feeConfirmed || deliveryFee === null) {
            event.preventDefault();

            if (postcodeMessage) {
                postcodeMessage.textContent =
                    'Please enter a valid postcode and wait for delivery calculation.';
            }

            postcodeInput.focus();
        }
    });

    // ========================================
    // 10. INITIALISE CHECKOUT
    // ========================================

    updatePaymentMethod();
    updateAddressChoice();

});
