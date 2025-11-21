<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Save Card</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }
        .container {
            max-width: 480px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .stripe-element {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        button {
            background: #6772e5;
            color: white;
            padding: 12px;
            border: none;
            width: 100%;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }
        .success { color: green; margin-top: 20px; }
        .error { color: red; margin-top: 20px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Save Your Card</h2>

    <form id="setup-form">
        <div id="card-element" class="stripe-element"></div>
        <button type="submit">Save Card</button>
    </form>

    <p id="success-message" class="success"></p>
    <p id="error-message" class="error"></p>
</div>

<script>
    const stripe = Stripe("{{ env('STRIPE_KEY') }}");

    let elements = stripe.elements();
    let cardElement = elements.create("card");
    cardElement.mount("#card-element");

    async function createSetupIntent() {
        const response = await fetch("/setup-intent", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            }
        });

        return await response.json();
    }

    document.getElementById("setup-form").addEventListener("submit", async (e) => {
        e.preventDefault();

        const { clientSecret } = await createSetupIntent();

        const { error } = await stripe.confirmCardSetup(clientSecret, {
            payment_method: {
                card: cardElement
            }
        });

        if (error) {
            document.getElementById("error-message").textContent = error.message;
        } else {
            document.getElementById("success-message").textContent =
                "Card saved successfully!";
        }
    });
</script>

</body>
</html>